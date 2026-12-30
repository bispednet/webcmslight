<?php
declare(strict_types=1);

namespace App\Services\Operations;

use PDO;

final class JobHealth
{
    public static function warnings(PDO $db): array
    {
        $checks = [
            'Blog senza ciclo completo nelle ultime 26 ore' => "NOT EXISTS(SELECT 1 FROM editorial_runs WHERE source='all' AND state IN ('drafts','empty','partial') AND finished_at>=UTC_TIMESTAMP()-INTERVAL 26 HOUR)",
            'Ultimo ciclo del blog con errori' => "(SELECT errors FROM editorial_runs WHERE finished_at IS NOT NULL ORDER BY finished_at DESC LIMIT 1)>0",
            'Richieste editoriali in ritardo' => "EXISTS(SELECT 1 FROM editorial_runs WHERE state IN ('queued','running') AND created_at<UTC_TIMESTAMP()-INTERVAL 30 MINUTE)",
            'Controllare le notifiche e i tentativi sospesi' => "EXISTS(SELECT 1 FROM contact_outbox WHERE status='failed' OR (status IN ('pending','retry') AND available_at<UTC_TIMESTAMP()-INTERVAL 10 MINUTE) OR (status='running' AND started_at<UTC_TIMESTAMP()-INTERVAL 15 MINUTE))",
            'Controllare gli incassi prima di evadere gli ordini' => "EXISTS(SELECT 1 FROM product_payment_orders WHERE status='reconcile' OR (status='capturing' AND updated_at<NOW()-INTERVAL 15 MINUTE))",
            'Verificare il ciclo completo del catalogo' => "NOT EXISTS(SELECT 1 FROM catalog_sync_runs WHERE supplier_key='runner' AND mode='full' AND status='success' AND completed_at>UTC_TIMESTAMP()-INTERVAL 26 HOUR)",
        ];
        try {
            $result=$db->query('SELECT '.implode(', ',array_values($checks)))->fetch(PDO::FETCH_NUM);
            return array_keys(array_filter(array_combine(array_keys($checks),$result)));
        } catch (\Throwable) {
            return ['Verificare le migrazioni e lo stato dei processi.'];
        }
    }
}
