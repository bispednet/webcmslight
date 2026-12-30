<?php
declare(strict_types=1);

namespace App\Services\Catalog;

use PDO;

final class CatalogHealth
{
    public static function report(PDO $db, array $configuration): array
    {
        try {
            $config = CatalogPricing::configuration($db, $configuration);
            $visibility = CatalogSaleGuard::visibilitySql($db, $config);
            $last = $db->query("SELECT mode,status,started_at,completed_at,error_message FROM catalog_sync_runs WHERE supplier_key='runner' ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: null;
            $success = $db->query("SELECT completed_at FROM catalog_sync_runs WHERE supplier_key='runner' AND status='success' ORDER BY id DESC LIMIT 1")->fetchColumn();
            $active = $db->query("SHOW COLUMNS FROM products LIKE 'archived_at'")->fetch() ? 'archived_at IS NULL AND ' : '';
            $expired = (int)$db->query("SELECT COUNT(*) FROM products WHERE {$active}supplier_key='runner' AND supplier_status='active' AND NOT {$visibility}")->fetchColumn();
            $retired = (int)$db->query("SELECT COUNT(*) FROM products WHERE supplier_status='retired'")->fetchColumn();
            $lastTime = $success ? strtotime($success . ' UTC') : false;
            $alertAfter = (int)floor(max(60, (int)($config['max_age_seconds'] ?? 7200)) * 0.75);
            $warning = !$lastTime || $lastTime <= time() - $alertAfter || $expired > 0
                || in_array($last['status'] ?? '', ['failed','partial','degraded'], true);
            return ['warning' => $warning, 'last' => $last, 'last_success_utc' => $success ?: null, 'expired' => $expired, 'retired' => $retired, 'schema_ready' => true];
        } catch (\Throwable) {
            return ['warning' => true, 'schema_ready' => false, 'expired' => 0, 'retired' => 0, 'last_success_utc' => null, 'last' => null];
        }
    }
}
