<?php
declare(strict_types=1);

/**
 * Pipeline giornaliera PC configurabili:
 * 1. aggiorna specifiche componenti
 * 2. genera/aggiorna build PC brandizzate
 *
 * Uso:
 *   php scripts/auto-update/generate-pc-catalog.php [--dry-run] [--no-llm] [--rebuild] [--require-fresh-full]
 */

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\Container;
use App\Services\Ai\GeminiClient;
use App\Services\Catalog\PcBuildPlanner;
use App\Services\Catalog\CatalogJobGuard;
use App\Services\Catalog\PcCommercialPolicyService;
use App\Services\Catalog\PcCompatibilityService;
use App\Services\Catalog\PcComponentSpecExtractor;

$opts = getopt('', ['dry-run', 'no-llm', 'rebuild', 'require-fresh-full']);
$dryRun = isset($opts['dry-run']);

$db = Database::connection();
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$key = null;
$failed = false;
$started = microtime(true);
try {
    $key = CatalogJobGuard::acquire($db, 'runner');
    if (isset($opts['require-fresh-full'])) {
        CatalogJobGuard::requireFreshFull($db, (array)config('catalog', []));
    }
    // Expose one complete set of technical data. Release its write locks
    // before waiting for a possible external commercial review.
    if ($dryRun) $db->exec('SET TRANSACTION READ ONLY');
    $db->beginTransaction();
    $specStats = (new PcComponentSpecExtractor($db))->syncCatalog($dryRun);
    if (!$dryRun) $db->commit();
    $llm = $dryRun || isset($opts['no-llm']) ? null : GeminiClient::fromConfig(Container::get('config', []), 'pc_configurator');
    $policy = new PcCommercialPolicyService($db, $llm);
    $buildStats = (new PcBuildPlanner($db, new PcCompatibilityService($db), null, $policy))->generateDailyBuilds($dryRun, isset($opts['rebuild']));
    if ($dryRun) $db->commit();
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    fwrite(STDERR, '[' . date('c') . '] ERRORE PC: ' . $error->getMessage() . PHP_EOL);
    $failed = true;
} finally {
    if ($key !== null) CatalogJobGuard::release($db, $key);
}
if ($failed) exit(1);

fwrite(STDOUT, sprintf(
    "%s[%s] PC catalog: specifiche=%d saltate=%d, build create=%d aggiornate=%d saltate=%d rimosse=%d policy=%s proposte_respinte=%d riconvalidate=%d sospese=%d (%.1fs)\n",
    $dryRun ? '[DRY-RUN] ' : '',
    date('c'),
    $specStats['synced'],
    $specStats['skipped'],
    $buildStats['created'],
    $buildStats['updated'],
    $buildStats['skipped'],
    $buildStats['removed'],
    $buildStats['policy'],
    $buildStats['rejected'],
    $buildStats['revalidated'],
    $buildStats['blocked'],
    microtime(true) - $started
));
