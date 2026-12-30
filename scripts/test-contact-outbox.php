<?php
declare(strict_types=1);

use App\Core\Database;
use App\Services\Calendar\CalendarGateway;
use App\Services\Contact\Appointments;
use App\Services\Contact\Delivery;
use App\Services\Contact\Newsletter;
use App\Services\Contact\Outbox;
use App\Services\Contact\Submissions;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('BISPED_SKIP_DB_BOOTSTRAP', true);
require dirname(__DIR__) . '/app/bootstrap.php';
if (config('app.env') !== 'local' || config('database.host') !== '127.0.0.1' || config('database.socket')) {
    throw new RuntimeException('Locale obbligatorio.');
}
$db = Database::connection();
// Shadow all six tables on this connection only. Never drain a pre-existing queue.
foreach (['web_submissions','contact_messages','contact_outbox','appointment_requests','newsletter_subscribers','newsletter_events'] as $table) {
    $ddl = $db->query("SHOW CREATE TABLE {$table}")->fetch(PDO::FETCH_NUM)[1];
    $db->exec(str_replace('CREATE TABLE ', 'CREATE TEMPORARY TABLE ', $ddl));
}
$check = static function (bool $ok, string $test): void {
    if (!$ok) {
        throw new RuntimeException("FAIL {$test}");
    }
    echo "PASS {$test}\n";
};
$calendar = new class implements CalendarGateway {
    public array $created = [];
    public array $deleted = [];
    public bool $timeout = true;
    public ?Closure $duringCreate = null;
    public function isConfigured(): bool { return true; }
    public function createEvent(array $event): array
    {
        $this->created[$event['id']] = $event;
        if ($this->timeout) {
            $this->timeout = false;
            throw new RuntimeException('Simulated lost response');
        }
        if ($this->duringCreate !== null) {
            ($this->duringCreate)();
        }
        return $event + ['hangoutLink'=>'https://example.invalid/meet'];
    }
    public function deleteEvent(string $id): void { $this->deleted[] = $id; }
};
$sent = [];
$reject = true;
$mail = static function ($to,$subject,$text,$headers) use (&$sent,&$reject): bool {
    if ($reject) {
        $reject = false;
        return false;
    }
    $sent[] = compact('to','subject','text','headers');
    return true;
};
$delivery = new Delivery($db,$calendar,$mail);
$cases = new Submissions($db);
$key = bin2hex(random_bytes(32));
$args = ['name'=>'Test', 'email'=>'person@example.invalid', 'message'=>'Windows 11', 'ip'=>null, 'agent'=>'Test'];
$receipt = $cases->create('support', $key, 'it', $args);
$check($cases->create('support', $key, 'it', $args) === $receipt, 'Doppio invio, stessa pratica');
$stats = Outbox::process($db, $delivery);
$check($stats['retry'] === 1 && count($sent) === 1 && $sent[0]['to'] === $args['email'], 'Errore email isolato per destinatario');
$check(str_contains($sent[0]['text'],$receipt) && str_contains($sent[0]['text'],'Windows 11'), 'Riferimento e sistema operativo in ricevuta');
$due = static fn() => $db->exec("UPDATE contact_outbox SET available_at=UTC_TIMESTAMP() WHERE status='retry'");
$due();
Outbox::process($db,$delivery);
$check(count($sent) === 2 && $sent[1]['to'] === config('admin_emails.0','negozio@bisped.net'), 'Retry solo operatore');
$cases->create('withdrawal',bin2hex(random_bytes(32)), 'en', array_replace($args,['message'=>'Recesso con data e ora']));
Outbox::process($db,$delivery);
$check(count($sent) === 4 && str_contains($sent[3]['text'],'Recesso con data e ora'), 'Copia recesso al cliente');
$newsletter = new Newsletter($db,(string)config('app.key'));
$newsletter->request('news@example.invalid','News','en');
$newsletter->request('news@example.invalid','News','en');
Outbox::process($db,$delivery);
$check(count($sent) === 5 && preg_match('~/en/newsletter/confirm\?token=([a-f0-9.]+)~',$sent[4]['text'],$m)===1, 'Iscrizione doppia, una email');
$token = $m[1];
$check(!$newsletter->apply('unsubscribe',$token) && $newsletter->apply('confirm',$token)
    && $newsletter->apply('confirm',$token), 'Conferma idempotente e token separati');
Outbox::process($db,$delivery);
$check(count($sent) === 6 && preg_match('~/en/newsletter/unsubscribe\?token=([a-f0-9.]+)~',$sent[5]['text'],$m)===1
    && $newsletter->apply('unsubscribe',$m[1]) && !$newsletter->apply('confirm',$token), 'Revoca e conferma scaduta');
$check((int)$db->query('SELECT COUNT(*) FROM newsletter_events')->fetchColumn() === 3, 'Tre eventi di consenso');
$db->exec("INSERT INTO appointment_requests (name,email,service_type,meeting_type,starts_at,ends_at)
    VALUES ('Test','person@example.invalid','Assistenza','meet','2039-10-10 11:30:00','2039-10-10 12:00:00')");
$id = (int)$db->lastInsertId();
$appointments = new Appointments($db,$calendar);
$appointments->decide($id,true);
$appointments->decide($id,true);
$stats = Outbox::process($db,$delivery);
$check($stats['retry'] === 1 && count($calendar->created) === 1,'Timeout Calendar dopo inserimento');
$due();
$stats = Outbox::process($db,$delivery);
$event = $db->query('SELECT google_event_id FROM appointment_requests')->fetchColumn();
$check($stats['sent'] === 1 && count($calendar->created) === 1 && isset($calendar->created[$event]), 'Due accettazioni e retry, un evento');
$appointments->decide($id,false);
$appointments->decide($id,false);
Outbox::process($db,$delivery);
$check($calendar->deleted === [$event], 'Annullamento sincronizzato una sola volta');
$appointments->decide($id,true);
$appointments->decide($id,false);
$stats = Outbox::process($db,$delivery);
$check($stats['skipped'] === 1 && count($calendar->created) === 1, 'Annullamento prima del worker');
$calendar->duringCreate = static fn() => $appointments->decide($id, false);
$appointments->decide($id, true);
$stats = Outbox::process($db, $delivery);
$latest = array_key_last($calendar->created);
$check($stats['sent'] === 2 && count(array_keys($calendar->deleted, $latest, true)) === 1
    && $db->query("SELECT status FROM appointment_requests")->fetchColumn() === 'cancelled'
    && $db->query("SELECT google_event_id FROM appointment_requests")->fetchColumn() === null,
    'Annullamento durante la creazione, rimozione evento una sola volta');
$cases->create('contact',bin2hex(random_bytes(32)), 'it', $args);
$db->exec("UPDATE contact_outbox SET status='running' WHERE status='pending'");
$stats = Outbox::process($db,$delivery);
$job = $db->query("SELECT id FROM contact_outbox WHERE status='failed' LIMIT 1")->fetchColumn();
$check($stats['sent']===0 && $stats['failed']===2 && $job && Outbox::retry($db,(int)$job) && !Outbox::retry($db,(int)$job), 'Invio interrotto, riconciliazione manuale');
