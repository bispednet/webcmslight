<?php
declare(strict_types=1);

namespace App\Services\Contact;

use App\Services\Commercial\Campaigns;
use PDO;

final class Submissions
{
    public function __construct(private PDO $db)
    {
    }

    public function create(string $kind, string $key, string $locale, array $fields, string $campaign = 'ND'): string
    {
        return Outbox::transaction($this->db, function () use ($kind, $key, $locale, $fields, $campaign) {
            $lookup = $this->db->prepare('SELECT reference FROM web_submissions WHERE request_key=?');
            $lookup->execute([$key]);
            if ($existing = $lookup->fetchColumn()) {
                return $existing;
            }
            $reference = strtoupper(bin2hex(random_bytes(8)));
            $fields['campaign'] = $kind !== 'withdrawal' && isset(Campaigns::all()[$campaign]) ? $campaign : 'ND';
            if ($kind === 'appointment') {
                $sector = Departments::sector($fields['service']);
                $this->db->prepare("INSERT INTO appointment_requests
                    (name,email,phone,service_type,meeting_type,starts_at,ends_at,notes,status,campaign_code)
                    VALUES (:name,:email,:phone,:service,:meeting,:starts,:ends,:notes,'pending',:campaign)")
                    ->execute($fields);
            } else {
                $sector = $fields['sector'] = Departments::sector(match ($kind) {
                    'support' => 'Teleassistenza',
                    'contact' => (string)($fields['topic'] ?? ''),
                    default => 'Altro',
                });
                unset($fields['topic']);
                $fields['message'] = "Pratica #{$reference}\n" . $fields['message'];
                $this->db->prepare("INSERT INTO contact_messages (name,email,message,ip_address,user_agent,status,campaign_code,sector)
                    VALUES (:name,:email,:message,:ip,:agent,'new',:campaign,:sector)")->execute($fields);
            }
            $entity = (int)$this->db->lastInsertId();
            $this->db->prepare('INSERT INTO web_submissions
                (request_key,reference,kind,entity_id,locale,created_at) VALUES (?,?,?,?,?,UTC_TIMESTAMP())')
                ->execute([$key, $reference, $kind, $entity, $locale]);
            foreach (array_keys(Departments::staff($sector)) as $target) {
                Outbox::enqueue($this->db, $kind . '.staff', $entity, $target);
            }
            Outbox::enqueue($this->db, $kind . '.customer', $entity);
            return $reference;
        });
    }
}
