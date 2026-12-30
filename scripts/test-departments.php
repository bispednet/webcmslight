<?php
declare(strict_types=1);

use App\Core\Container;
use App\Core\Database;
use App\Services\Calendar\GoogleCalendarClient;
use App\Services\Commercial\CaseQueue;
use App\Services\Contact\Delivery;
use App\Services\Contact\Outbox;
use App\Services\Contact\Submissions;

if (PHP_SAPI !== 'cli') exit(1);
define('BISPED_SKIP_DB_BOOTSTRAP', true);
require dirname(__DIR__) . '/app/bootstrap.php';
if (config('app.env') !== 'local' || config('database.host') !== '127.0.0.1' || config('database.socket')) {
    throw new RuntimeException('Locale obbligatorio.');
}
$db = Database::connection();
foreach (['web_submissions','contact_messages','contact_outbox','appointment_requests','commercial_cases','ai_leads','ai_conversations'] as $table) {
    $ddl = $db->query("SHOW CREATE TABLE {$table}")->fetch(PDO::FETCH_NUM)[1];
    $ddl = preg_replace('/,\s*CONSTRAINT .*?FOREIGN KEY [^\n]*/', '', $ddl);
    $db->exec(str_replace('CREATE TABLE ', 'CREATE TEMPORARY TABLE ', $ddl));
}
$check = static function (bool $ok, string $test): void {
    if (!$ok) throw new RuntimeException("FAIL {$test}");
};
$shop = 'shop@example.invalid';
$group = [$shop, 'one@example.invalid', 'two@example.invalid', 'three@example.invalid'];
$cfg = Container::get('config');
$cfg['admin_emails'] = [$shop];
$cfg['contact']['recipients'] = ['tlc'=>[...$group,'ONE@example.invalid'],'energia'=>$group];
Container::set('config', $cfg);
$queue = new CaseQueue($db);
$cases = new Submissions($db);
$sent = [];
$reject = true;
$transport = static function ($to,$subject,$text,$headers) use (&$sent,&$reject): bool {
    if ($reject && $to === 'two@example.invalid') {
        $reject = false;
        return false;
    }
    $sent[$to][] = compact('subject','text','headers');
    return true;
};
$delivery = new Delivery($db,new GoogleCalendarClient([]),$transport);
$tests = [
    ['contact','Telefonia','tlc','Telefonia e fibra'],
    ['contact','Energia','energia','Energia'],
    ['contact','Connettività','tlc','Telefonia e fibra'],
    ['contact','Preventivo prodotto','it','Informatica'],
    ['contact','Assistenza tecnica','assistenza','Assistenza'],
    ['contact','Soluzioni aziendali','it','Informatica'],
    ['contact','AI Agent','ai','Software e AI'],
    ['support','Energia','assistenza','Assistenza'],
    ['withdrawal','Telefonia','altro','Negozio'],
    ['contact',"Energia\nBcc: other@example.invalid",'altro','Negozio'],
    ['appointment','Energia','energia','Energia'],
    ['appointment','Telefonia','tlc','Telefonia e fibra'],
    ['appointment','Connettivita','tlc','Telefonia e fibra'],
    ['appointment','Consulenza acquisto','it','Informatica'],
    ['appointment','Soluzioni business','it','Informatica'],
    ['appointment','AI Agent','ai','Software e AI'],
    ['appointment','Assistenza tecnica','assistenza','Assistenza'],
];
foreach ($tests as $i => [$kind,$service,$sector,$label]) {
    $sent = [];
    $appointment = $kind === 'appointment';
    $email = "case{$i}@example.invalid";
    $note = "Energia, fibra, AI locale, bolletta\nTipo richiesta: Telefonia";
    $args = ['name'=>'Test', 'email'=>$email] + ($appointment
        ? ['service'=>$service,'meeting'=>'negozio','starts'=>'2039-10-10 10:00:00','ends'=>'2039-10-10 10:30:00','notes'=>$note,'phone'=>'']
        : ['topic'=>$service,'message'=>$note,'ip'=>null,'agent'=>'test']);
    $key = bin2hex(random_bytes(32));
    $ref = $cases->create($kind,$key,'it',$args);
    $check($cases->create($kind,$key,'it',$args) === $ref,'idempotenza');
    $rows = $queue->page($email,$sector,'',1)['rows'];
    $check(count($rows) === 1 && $rows[0]['sector'] === $sector,"CMS {$i}");
    $expected = in_array($sector, ['energia','tlc'], true) ? $group : [$shop];
    $stats = Outbox::process($db,$delivery);
    if ($i === 0) {
        $check($stats['retry'] === 1 && $stats['sent'] === 4,'errore singolo');
        $db->exec("UPDATE contact_outbox SET available_at=UTC_TIMESTAMP() WHERE status='retry'");
        $stats = Outbox::process($db,$delivery);
        $check($stats['sent'] === 1,'ripetizione selettiva');
    }
    $check(count($sent) === count($expected) + 1 && count($sent[$email]) === 1,"ricevuta {$i}");
    foreach ($expected as $to) {
        $check(count($sent[$to]) === 1 && str_contains($sent[$to][0]['subject'],"[$label]")
            && $sent[$to][0]['headers']['Reply-To'] === $email,"notifica {$i}");
    }
    foreach ($sent as $copies) {
        $mail = $copies[0];
        $check(str_contains($mail['subject'],$ref) && !isset($mail['headers']['Cc']) && !isset($mail['headers']['Bcc']),"isolamento {$i}");
        foreach ($group as $private) $check(!str_contains(json_encode($mail),$private),"riservatezza {$i}");
        if ($appointment) {
            $check(str_contains($mail['text'],'Via Pascoli 2') === ($sector === 'energia')
                && str_contains($mail['text'],'Costituzione 68') === ($sector !== 'energia'),"sede {$i}");
        }
    }
    echo "PASS {$i} {$kind} {$sector} " . count($expected) . " + 1\n";
}
$check(!$db->query("SELECT COUNT(*) FROM contact_outbox WHERE target LIKE '%@%' OR status<>'sent'")->fetchColumn(),'coda riservata');
