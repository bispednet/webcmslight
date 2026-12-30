<?php
declare(strict_types=1);

namespace App\Services\Contact;

use PDO;

final class Newsletter
{
    private const POLICY = 'newsletter-v1';

    public function __construct(private PDO $db, private string $secret)
    {
        if (strlen($secret) < 32) {
            throw new \RuntimeException('Newsletter signing key missing.');
        }
    }

    public function request(string $email, string $name, string $locale): void
    {
        $email = strtolower(trim($email));
        Outbox::transaction($this->db, function () use ($email, $name, $locale) {
            $generation = bin2hex(random_bytes(16));
            $this->db->prepare("INSERT INTO newsletter_subscribers (email,name,locale,generation,requested_at)
                VALUES (?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE id=id")
                ->execute([$email, $name, $locale, $generation]);
            $stmt = $this->db->prepare('SELECT *, requested_at > UTC_TIMESTAMP() - INTERVAL 1 HOUR AS recent
                FROM newsletter_subscribers WHERE email=? FOR UPDATE');
            $stmt->execute([$email]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row['generation'] !== $generation) {
                if ($row['status'] === 'active' || ($row['status'] === 'pending' && $row['recent'])) {
                    return;
                }
                $this->db->prepare("UPDATE newsletter_subscribers SET name=?,locale=?,status='pending',generation=?,
                    requested_at=UTC_TIMESTAMP(),confirmed_at=NULL,revoked_at=NULL WHERE id=?")
                    ->execute([$name, $locale, $generation, $row['id']]);
            }
            $this->record((int)$row['id'], $generation, 'requested', $locale);
            Outbox::enqueue($this->db, 'newsletter.confirm', (int)$row['id'], $generation);
        });
    }

    public function token(string $action, string $generation): string
    {
        return $generation . '.' . hash_hmac('sha256', "newsletter/{$action}/{$generation}", $this->secret);
    }

    public function apply(string $action, string $token): bool
    {
        if (!in_array($action, ['confirm', 'unsubscribe'], true)
            || !preg_match('/^([a-f0-9]{32})\.[a-f0-9]{64}$/D', $token, $m)
            || !hash_equals($this->token($action, $m[1]), $token)) {
            return false;
        }
        return Outbox::transaction($this->db, function () use ($action, $m) {
            $stmt = $this->db->prepare('SELECT *,requested_at < UTC_TIMESTAMP() - INTERVAL 48 HOUR AS expired
                FROM newsletter_subscribers WHERE generation=? FOR UPDATE');
            $stmt->execute([$m[1]]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return false;
            }
            $id = (int)$row['id'];
            if ($action === 'confirm') {
                if ($row['status'] === 'active') {
                    return true;
                }
                if ($row['status'] !== 'pending' || $row['expired']) {
                    return false;
                }
                $this->db->prepare("UPDATE newsletter_subscribers SET status='active',confirmed_at=UTC_TIMESTAMP() WHERE id=?")->execute([$id]);
                $this->record($id, $m[1], 'confirmed', $row['locale']);
                Outbox::enqueue($this->db, 'newsletter.welcome', $id, $m[1]);
            } elseif ($row['status'] !== 'revoked') {
                $this->db->prepare("UPDATE newsletter_subscribers SET status='revoked',revoked_at=UTC_TIMESTAMP() WHERE id=?")->execute([$id]);
                $this->record($id, $m[1], 'revoked', $row['locale']);
            }
            return true;
        });
    }

    private function record(int $id, string $generation, string $event, string $locale): void
    {
        $this->db->prepare('INSERT INTO newsletter_events
            (subscriber_id,generation,event_type,policy_version,locale,occurred_at) VALUES (?,?,?,?,?,UTC_TIMESTAMP())')
            ->execute([$id, $generation, $event, self::POLICY, $locale]);
    }
}
