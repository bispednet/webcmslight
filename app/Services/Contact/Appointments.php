<?php
declare(strict_types=1);

namespace App\Services\Contact;

use App\Services\Calendar\CalendarGateway;
use PDO;

final class Appointments
{
    public function __construct(private PDO $db, private CalendarGateway $calendar)
    {
    }

    public static function location(string $service, string $meeting): string
    {
        if ($meeting !== 'negozio') return ucfirst($meeting);
        return $service === 'Energia'
            ? 'bisp&d, Via Pascoli 2, Piombino'
            : 'bisp&d, Piazza della Costituzione 68, Piombino';
    }

    public function decide(int $id, bool $accept): string
    {
        return Outbox::transaction($this->db, function () use ($id, $accept) {
            $stmt = $this->db->prepare('SELECT * FROM appointment_requests WHERE id=? FOR UPDATE');
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                throw new \DomainException('Appuntamento non trovato.');
            }
            if ($row['status'] === 'completed') {
                throw new \DomainException('Appuntamento già completato.');
            }
            if ($accept && $row['status'] === 'confirmed') {
                return 'Appuntamento già confermato.';
            }
            if (!$accept && $row['status'] === 'cancelled') {
                return 'Appuntamento già annullato.';
            }
            $this->db->prepare('UPDATE appointment_requests SET status=?,google_event_id=NULL,meet_url=NULL WHERE id=?')
                ->execute([$accept ? 'confirmed' : 'cancelled', $id]);
            if ($accept) {
                if (!$this->calendar->isConfigured()) {
                    return 'Appuntamento confermato in sede. Calendar non configurato, avvisa il cliente.';
                }
                // Persist the Google-compatible event ID once, before making any external request.
                Outbox::enqueue($this->db, 'calendar.create', $id, bin2hex(random_bytes(16)));
                return 'Appuntamento confermato. Sincronizzazione Calendar in coda.';
            }
            $target = $row['google_event_id'] ?: $this->latestTarget($id);
            if ($target !== '') {
                Outbox::enqueue($this->db, 'calendar.delete', $id, $target);
                return 'Appuntamento annullato. Rimozione da Calendar in coda.';
            }
            return 'Appuntamento annullato in sede.';
        });
    }

    private function latestTarget(int $id): string
    {
        $stmt = $this->db->prepare("SELECT target FROM contact_outbox WHERE entity_id=? AND job_type='calendar.create'
            ORDER BY id DESC LIMIT 1");
        $stmt->execute([$id]);
        return (string)$stmt->fetchColumn();
    }

    public function deliver(array $job): bool
    {
        $target = (string)$job['target'];
        $id = (int)$job['entity_id'];
        if ($job['job_type'] === 'calendar.delete') {
            $this->calendar->deleteEvent($target);
            return true;
        }
        $stmt = $this->db->prepare('SELECT * FROM appointment_requests WHERE id=?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || $row['status'] !== 'confirmed' || $this->latestTarget($id) !== $target) {
            return false;
        }
        $zone = new \DateTimeZone('Europe/Rome');
        $meeting = $row['meeting_type'];
        $event = $this->calendar->createEvent([
            'id' => $target,
            'summary' => "bisp&d - {$row['service_type']} - {$row['name']}",
            'description' => "Richiesta dal sito bisped.net\nCliente: {$row['name']}\nEmail: {$row['email']}\n"
                . "Telefono: {$row['phone']}\nModalità: {$meeting}\n\nNote:\n{$row['notes']}",
            'start' => (new \DateTimeImmutable($row['starts_at'], $zone))->format(DATE_RFC3339),
            'end' => (new \DateTimeImmutable($row['ends_at'], $zone))->format(DATE_RFC3339),
            'attendee_email' => $row['email'],
            'location' => self::location($row['service_type'], $meeting),
            'meeting_type' => $meeting,
        ]);
        if (($event['id'] ?? '') !== $target || ($event['status'] ?? '') === 'cancelled') {
            throw new \RuntimeException('Calendar event not confirmed.');
        }
        // A cancellation or a second booking may have arrived while Calendar was responding.
        Outbox::transaction($this->db, function () use ($target, $id, $event) {
            $stmt = $this->db->prepare('SELECT status FROM appointment_requests WHERE id=? FOR UPDATE');
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() === 'confirmed' && $this->latestTarget($id) === $target) {
                $this->db->prepare('UPDATE appointment_requests SET google_event_id=?,meet_url=? WHERE id=?')
                    ->execute([$target, $event['hangoutLink'] ?? null, $id]);
            } else {
                Outbox::enqueue($this->db, 'calendar.delete', $id, $target);
            }
        });
        return true;
    }
}
