<?php
declare(strict_types=1);

use App\Core\Container;
use App\Core\Database;
use App\Services\Catalog\CatalogPricing;
use App\Services\Catalog\CatalogJobGuard;
use App\Services\Catalog\PcCompatibilityService;
use App\Services\Catalog\ProductImporter;
use App\Services\Catalog\Suppliers\NexthsAdapter;
use App\Services\Catalog\Suppliers\RunnerAdapter;

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__, 2) . '/app/bootstrap.php';

$opts = getopt('', ['supplier:', 'mode:', 'dry-run', 'verbose', 'limit:']);
$supplier = (string)($opts['supplier'] ?? 'runner');
$mode = (string)($opts['mode'] ?? 'full');
$dryRun = isset($opts['dry-run']);
$limit = max(0, (int)($opts['limit'] ?? 0));
$db = Database::connection();
$catalog = CatalogPricing::configuration($db, (array)(Container::get('config', [])['catalog'] ?? []));
$runId = null;
$key = null;
$exit = 0;
try {
    if (empty($catalog['enabled']) && !$dryRun) throw new RuntimeException('Import disabilitato: catalog.enabled=false');
    if (!in_array($mode, ['full','availability','commercial'], true)) throw new InvalidArgumentException('Modalità non valida');
    $adapter = match ($supplier) {
        'runner' => new RunnerAdapter((array)($catalog['runner'] ?? [])),
        'nexths' => new NexthsAdapter((array)($catalog['nexths'] ?? [])),
        default => throw new InvalidArgumentException('Fornitore non supportato'),
    };
    // Serialize the entire scheduled job, including download and build refresh.
    $key = CatalogJobGuard::acquire($db, $supplier);
    if (!$dryRun) {
        $db->prepare("UPDATE catalog_sync_runs SET status='failed', completed_at=UTC_TIMESTAMP(), error_message='Esecuzione interrotta'
            WHERE supplier_key=? AND status='running' AND started_at < UTC_TIMESTAMP() - INTERVAL 90 MINUTE")->execute([$supplier]);
        $db->prepare("INSERT INTO catalog_sync_runs (supplier_key,mode,status,started_at) VALUES (?,?,'running',UTC_TIMESTAMP())")
            ->execute([$supplier,$mode]);
        $runId = (int)$db->lastInsertId();
    }
    $started = microtime(true);
    $importer = new ProductImporter($db, $catalog);
    if ($mode === 'full') {
        $stats = $importer->import($adapter, $dryRun, $limit);
    } else {
        if (!$adapter instanceof RunnerAdapter) throw new InvalidArgumentException('Sync commerciale supportato solo per Runner');
        $stats = $importer->syncCommercial($adapter, $dryRun);
    }
    if ($adapter instanceof RunnerAdapter) {
        $stats['coverage'] = $adapter->coverage();
        $stats['snapshot_utc'] = gmdate('Y-m-d H:i:s', $adapter->capturedAt());
    }
    if (!$dryRun) $stats['pc_builds'] = (new PcCompatibilityService($db))->refreshBuildProducts();

    $status = $mode === 'full' && $limit > 0 ? 'partial' : 'success';
    $stats['commercial_complete'] = $status === 'success' && !$dryRun && $stats['errors'] === 0;
    $message = null;
    if (!empty($stats['errors']) || !empty($stats['image_errors'])) {
        $status = 'degraded';
        $exit = 2;
        $message = sprintf('Errori dettagli prodotti: %d. Errori immagini: %d.', $stats['errors'], $stats['image_errors']);
    }
    $json = json_encode($stats, JSON_THROW_ON_ERROR);
    if ($runId !== null) {
        $db->prepare("UPDATE catalog_sync_runs SET status=?,completed_at=UTC_TIMESTAMP(),input_count=?,stats_json=?,error_message=? WHERE id=?")
            ->execute([$status, $stats['input_count'] ?? 0, $json, $message, $runId]);
    }
    fwrite(STDOUT, sprintf("%s[%s] Sync %s %s %s: %s (%.1fs)\n", $dryRun ? '[DRY-RUN] ' : '', date('Y-m-d H:i'), $supplier, $mode, $status, $json, microtime(true) - $started));
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    if ($runId !== null) {
        try {
            $db->prepare("UPDATE catalog_sync_runs SET status='failed',completed_at=UTC_TIMESTAMP(),error_message=? WHERE id=?")
                ->execute([mb_substr($error->getMessage(), 0, 500), $runId]);
        } catch (Throwable) {
            fwrite(STDERR, "Impossibile aggiornare il registro delle sincronizzazioni.\n");
        }
    }
    fwrite(STDERR, "ERRORE {$mode} {$supplier}: " . $error->getMessage() . "\n");
    $exit = 1;
} finally {
    if ($key !== null) CatalogJobGuard::release($db, $key);
}
exit($exit);
