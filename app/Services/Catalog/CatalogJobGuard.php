<?php
declare(strict_types=1);

namespace App\Services\Catalog;

use DateTimeImmutable;
use DateTimeZone;
use PDO;
use RuntimeException;

final class CatalogJobGuard
{
    /** Held on one DB connection for the entire import or PC generation. */
    public static function acquire(PDO $db, string $supplier): string
    {
        $key = 'bisped-job-' . substr(hash('sha256', $db->query('SELECT DATABASE()')->fetchColumn() . ':' . $supplier), 0, 32);
        $lock = $db->prepare('SELECT GET_LOCK(?,0)');
        $lock->execute([$key]);
        if ((int)$lock->fetchColumn() !== 1) throw new RuntimeException('Aggiornamento catalogo o generazione PC già in corso.');
        return $key;
    }

    public static function release(PDO $db, string $key): void
    {
        $db->prepare('SELECT RELEASE_LOCK(?)')->execute([$key]);
    }

    public static function requireFreshFull(PDO $db, array $catalog): void
    {
        $last = $db->query("SELECT mode,status,started_at,completed_at,input_count,stats_json
            FROM catalog_sync_runs WHERE supplier_key='runner' ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $profile = CatalogPricing::configuration($db, $catalog);
        if (!self::eligible($last ?: [], time(), (int)($profile['max_age_seconds'] ?? 7200))) {
            throw new RuntimeException('Generazione PC sospesa. Richiesto ultimo ciclo Runner completo e riuscito dalle 04:15, entro 45 minuti.');
        }
    }

    /** The scheduler runs at 04:15 Europe/Rome. Stored timestamps use UTC. */
    public static function eligible(array $last, int $now, int $maxAge): bool
    {
        $scheduled = (new DateTimeImmutable('@' . $now))->setTimezone(new DateTimeZone('Europe/Rome'))->setTime(4, 15);
        $started = !empty($last['started_at']) ? strtotime($last['started_at'] . ' UTC') : false;
        $finished = !empty($last['completed_at']) ? strtotime($last['completed_at'] . ' UTC') : false;
        $stats = json_decode((string)($last['stats_json'] ?? ''), true);
        if (!is_array($stats) || ($stats['errors'] ?? null) !== 0 || ($last['mode'] ?? '') !== 'full') return false;
        $count = (int)($last['input_count'] ?? 0);
        $status = $last['status'] ?? '';
        $complete = $status === 'success' && ($stats['image_errors'] ?? null) === 0;
        // Keep image transport failures visible in monitoring. Only a fully processed
        // and validated commercial feed can still supply components on a degraded run.
        $imagesOnly = $status === 'degraded' && ($stats['commercial_complete'] ?? false) === true
            && ($stats['image_errors'] ?? 0) > 0 && ($stats['coverage']['articles'] ?? 0) === $count
            && ($stats['coverage']['matched_skus'] ?? 0) >= $count * 0.7;
        $snapshot = isset($stats['snapshot_utc']) ? strtotime($stats['snapshot_utc'] . ' UTC') : $started;
        $earliest = max($scheduled->getTimestamp(), $now - min(2700, $maxAge));
        return ($complete || $imagesOnly) && $count > 0
            && $started && $finished && $started >= $earliest
            && $snapshot && $snapshot >= $earliest && $snapshot <= $finished
            && $finished >= $started && $finished <= $now;
    }
}
