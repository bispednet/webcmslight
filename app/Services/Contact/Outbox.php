<?php
declare(strict_types=1);

namespace App\Services\Contact;

use PDO;
use Throwable;

final class Outbox
{
    public static function transaction(PDO $db, callable $work): mixed
    {
        $db->beginTransaction();
        try {
            $result = $work();
            $db->commit();
            return $result;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public static function enqueue(PDO $db, string $type, int $id, string $target = ''): void
    {
        if (!$db->inTransaction()) {
            throw new \LogicException('Queue writes require an open transaction.');
        }
        $db->prepare('INSERT INTO contact_outbox (job_type,entity_id,target,available_at,created_at)
            VALUES (?,?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE id=id')
            ->execute([$type, $id, $target]);
    }

    public static function retry(PDO $db, int $job): bool
    {
        $stmt = $db->prepare("UPDATE contact_outbox SET status='pending',attempts=0,last_error=NULL,
            available_at=UTC_TIMESTAMP() WHERE id=? AND status='failed'");
        $stmt->execute([$job]);
        return $stmt->rowCount() === 1;
    }

    // One consumer per database. A crash after sending mail needs manual reconciliation.
    public static function process(PDO $db, callable $deliver, int $limit = 40): array
    {
        $lock = 'bisped_contact_' . substr(hash('sha256', (string)$db->query('SELECT DATABASE()')->fetchColumn()), 0, 32);
        $get = $db->prepare('SELECT GET_LOCK(?,0)');
        $get->execute([$lock]);
        if ((int)$get->fetchColumn() !== 1) {
            throw new \RuntimeException('Worker already active or lock unavailable.');
        }
        $stats = ['sent' => 0, 'skipped' => 0, 'retry' => 0, 'failed' => 0];
        try {
            $stats['failed'] = $db->exec("UPDATE contact_outbox SET status='failed',
                last_error='interrupted_check_delivery',available_at=UTC_TIMESTAMP()
                WHERE status='running' AND (job_type NOT LIKE 'calendar.%' OR attempts>=5)");
            $db->exec("UPDATE contact_outbox SET status='retry',
                last_error='interrupted_check_delivery',available_at=UTC_TIMESTAMP()
                WHERE status='running' AND job_type LIKE 'calendar.%' AND attempts<5");
            $until = microtime(true) + 200;
            for ($i = 0; $i < $limit && microtime(true) < $until; $i++) {
                $job = $db->query("SELECT * FROM contact_outbox WHERE status IN ('pending','retry')
                    AND available_at<=UTC_TIMESTAMP() ORDER BY id LIMIT 1")->fetch(PDO::FETCH_ASSOC);
                if (!$job) {
                    break;
                }
                $db->prepare("UPDATE contact_outbox SET status='running',attempts=attempts+1,started_at=UTC_TIMESTAMP()
                    WHERE id=?")->execute([$job['id']]);
                $delay = 0;
                $error = null;
                try {
                    $status = $deliver($job) ? 'sent' : 'skipped';
                } catch (Throwable $e) {
                    $attempt = (int)$job['attempts'] + 1;
                    $status = $attempt >= 5 ? 'failed' : 'retry';
                    $delay = 5 * (2 ** min(5, $attempt - 1));
                    $error = str_starts_with($job['job_type'], 'calendar.') ? 'calendar_unavailable' : 'mail_not_accepted';
                }
                $db->prepare("UPDATE contact_outbox SET status=?,last_error=?,
                    available_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL {$delay} MINUTE),
                    sent_at=IF(?='sent',UTC_TIMESTAMP(),NULL) WHERE id=?")
                    ->execute([$status, $error, $status, $job['id']]);
                $stats[$status]++;
            }
            return $stats;
        } finally {
            $db->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]);
        }
    }
}
