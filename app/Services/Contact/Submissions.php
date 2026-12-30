<?php
declare(strict_types=1);

namespace App\Services\Contact;

use PDO;

final class Submissions
{
    public function __construct(private PDO $db)
    {
    }

    public function create(string $kind, string $key, string $locale, array $fields): string
    {
        return Outbox::transaction($this->db, function () use ($kind, $key, $locale, $fields) {
            $lookup = $this->db->prepare('SELECT reference FROM web_submissions WHERE request_key=?');
            $lookup->execute([$key]);
            if ($existing = $lookup->fetchColumn()) {
                return $existing;
            }
            $reference = strtoupper(bin2hex(random_bytes(8)));
            if ($kind === 'appointment') {
                $this->db->prepare("INSERT INTO appointment_requests
                    (name,email,phone,service_type,meeting_type,starts_at,ends_at,notes,status)
                    VALUES (:name,:email,:phone,:service,:meeting,:starts,:ends,:notes,'pending')")
                    ->execute($fields);
            } else {
                $fields['message'] = "Pratica #{$reference}\n" . $fields['message'];
                $this->db->prepare("INSERT INTO contact_messages (name,email,message,ip_address,user_agent,status)
                    VALUES (:name,:email,:message,:ip,:agent,'new')")->execute($fields);
            }
            $entity = (int)$this->db->lastInsertId();
            $this->db->prepare('INSERT INTO web_submissions
                (request_key,reference,kind,entity_id,locale,created_at) VALUES (?,?,?,?,?,UTC_TIMESTAMP())')
                ->execute([$key, $reference, $kind, $entity, $locale]);
            foreach (['staff', 'customer'] as $recipient) {
                Outbox::enqueue($this->db, $kind . '.' . $recipient, $entity);
            }
            return $reference;
        });
    }
}
