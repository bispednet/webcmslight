<?php
declare(strict_types=1);

namespace App\Services\Contact;

use App\Services\Calendar\CalendarGateway;
use PDO;

final class Delivery
{
    /** @param \Closure(string,string,string,array):bool $mail */
    public function __construct(private PDO $db, private CalendarGateway $calendar, private \Closure $mail)
    {
    }

    public function __invoke(array $job): bool
    {
        [$kind, $recipient] = explode('.', $job['job_type'], 2);
        if ($kind === 'calendar') {
            return (new Appointments($this->db, $this->calendar))->deliver($job);
        }
        if ($kind === 'newsletter') {
            return $this->newsletter($job, $recipient);
        }
        $table = $kind === 'appointment' ? 'appointment_requests' : 'contact_messages';
        $query = $this->db->prepare("SELECT r.*,s.reference,s.locale FROM {$table} r JOIN web_submissions s
            ON s.entity_id=r.id AND s.kind=? WHERE r.id=?");
        $query->execute([$kind, $job['entity_id']]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new \RuntimeException('Missing submission.');
        }
        $reference = '#' . $row['reference'];
        $en = $row['locale'] === 'en';
        $data = $kind === 'appointment'
            ? "{$row['service_type']} – {$row['meeting_type']}\n{$row['starts_at']} (Europe/Rome)\n{$row['phone']}\n{$row['notes']}"
            : $row['message'];
        if ($kind === 'appointment' && $row['meeting_type'] === 'negozio') {
            $data = ($en ? 'Meeting location' : 'Sede appuntamento') . ' · '
                . Appointments::location($row['service_type'], $row['meeting_type']) . "\n" . $data;
        }
        $staff = $recipient === 'staff';
        if ($staff) {
            $sector = match ($kind) {
                'appointment' => Departments::sector($row['service_type']),
                'support' => 'assistenza',
                default => $row['sector'] ?? 'altro',
            };
            $to = Departments::staff($sector)[$job['target'] ?? '']
                ?? throw new \RuntimeException('Department destination no longer configured.');
            $subject = '[' . Departments::label($sector) . '] ' . match ($kind) {
                'support' => 'Teleassistenza', 'contact' => 'Contatto',
                'appointment' => 'Richiesta appuntamento', 'withdrawal' => 'Recesso online',
            };
            $body = "{$row['name']}\n{$row['email']}\n\n{$data}";
        } else {
            $to = $row['email'];
            $subject = match ($kind) {
                'withdrawal' => $en ? 'Withdrawal receipt' : 'Ricevuta di recesso',
                'appointment' => $en ? 'Appointment request' : 'Richiesta di appuntamento',
                default => $en ? 'Request received' : 'Richiesta ricevuta',
            };
            $intro = match ($kind) {
                'withdrawal' => $en ? 'We received the withdrawal declaration below.' : 'Abbiamo ricevuto la seguente dichiarazione di recesso.',
                'appointment' => $en ? 'Your request is pending confirmation.' : 'La richiesta è in attesa di conferma.',
                default => $en ? 'Thank you. We received your request.' : 'Grazie, abbiamo ricevuto la tua richiesta.',
            };
            $address = $kind === 'appointment' ? '' : "Piazza della Costituzione 68, Piombino\n";
            $body = "{$intro}\n{$reference}\n\n{$data}\n\nbisp&d s.r.l.\n{$address}"
                . "+39 0565 31136 · negozio@bisped.net · bisped@pec.it";
        }
        return $this->send((int)$job['id'], $to, $subject . ' ' . $reference, $body, $staff ? $row['email'] : null);
    }

    private function newsletter(array $job, string $action): bool
    {
        $query = $this->db->prepare('SELECT *, requested_at < UTC_TIMESTAMP() - INTERVAL 48 HOUR AS expired
            FROM newsletter_subscribers WHERE id=? AND generation=?');
        $query->execute([$job['entity_id'], $job['target']]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        $confirm = $action === 'confirm';
        if (!$row || $row['status'] !== ($confirm ? 'pending' : 'active') || ($confirm && $row['expired'])) {
            return false;
        }
        $newsletter = new Newsletter($this->db, (string)config('app.key', ''));
        $en = $row['locale'] === 'en';
        $base = rtrim((string)config('app.url', ''), '/');
        if (!filter_var($base, FILTER_VALIDATE_URL) || (config('app.env') === 'production' && !str_starts_with($base, 'https://'))) {
            throw new \RuntimeException('Missing canonical newsletter URL.');
        }
        $base .= $en ? '/en/newsletter/' : '/newsletter/';
        $subject = $en ? 'Newsletter subscription confirmed' : 'Iscrizione alla newsletter confermata';
        $body = $en ? 'You are subscribed to the bisp&d newsletter.' : 'La tua iscrizione alla newsletter bisp&d è attiva.';
        if ($confirm) {
            $subject = $en ? 'Confirm your newsletter subscription' : 'Conferma la tua iscrizione alla newsletter';
            $body = $en
                ? 'Confirm within 48 hours. If you did not sign up, ignore this email.'
                : 'Conferma entro 48 ore. Se non hai chiesto l’iscrizione, ignora questa email.';
            $body .= "\n" . $base . 'confirm?token=' . $newsletter->token('confirm', $job['target']);
        }
        $body .= "\n\n" . ($en ? 'Unsubscribe' : 'Annulla l’iscrizione') . "\n" . $base
            . 'unsubscribe?token=' . $newsletter->token('unsubscribe', $job['target']);
        return $this->send((int)$job['id'], $row['email'], $subject, $body);
    }

    private function send(int $id, string $to, string $subject, string $body, ?string $reply = null): bool
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL) || ($reply !== null && !filter_var($reply, FILTER_VALIDATE_EMAIL))) {
            throw new \RuntimeException('Invalid notification destination.');
        }
        $headers = [
            'From'=>'bisp&d <negozio@bisped.net>',
            'Content-Type'=>'text/plain; charset=UTF-8',
            'MIME-Version'=>'1.0',
            'Message-ID'=>'<bisped-outbox-' . $id . '@bisped.net>',
        ];
        if ($reply !== null) {
            $headers['Reply-To'] = $reply;
        }
        if (!($this->mail)($to, '[bisp&d] ' . $subject, $body, $headers)) {
            throw new \RuntimeException('Mail transport did not accept message.');
        }
        return true;
    }
}
