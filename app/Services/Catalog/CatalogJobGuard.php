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
        return ($last['mode'] ?? '') === 'full' && ($last['status'] ?? '') === 'success'
            && (int)($last['input_count'] ?? 0) > 0 && is_array($stats)
            && (int)($stats['errors'] ?? -1) === 0 && (int)($stats['image_errors'] ?? -1) === 0
            && $started && $finished && $started >= $scheduled->getTimestamp()
            && $started >= $now - min(2700, $maxAge) && $finished >= $started && $finished <= $now;
    }
}
