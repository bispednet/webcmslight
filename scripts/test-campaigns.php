<?php
declare(strict_types=1);

use App\Core\Database;
use App\Services\Ai\ConciergeOrchestrator;
use App\Services\Commercial\Campaigns;
use App\Services\Commercial\CampaignReport;
use App\Services\Commercial\CaseQueue;
use App\Services\Contact\Submissions;

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BISPED_SKIP_DB_BOOTSTRAP', true);
require dirname(__DIR__) . '/app/bootstrap.php';
if (config('app.env') !== 'local' || config('database.host') !== '127.0.0.1' || config('database.socket')) {
    throw new RuntimeException('Locale obbligatorio.');
}
function check(bool $ok, string $test): void
{
    if (!$ok) throw new RuntimeException("FAIL {$test}");
    echo "PASS {$test}\n";
}
function refused(callable $run): bool
{
    try { $run(); } catch (InvalidArgumentException) { return true; }
    return false;
}
$all = Campaigns::all();
check(count($all)===191 && Campaigns::utm('BB-GD01') === [
    'utm_source'=>'guida','utm_medium'=>'qr','utm_campaign'=>'piombino_stagione','utm_content'=>'gd_01',
], 'Kit social, guida, SmartAssist e CTA interne');
foreach ($all as $code=>$row) {
    if (Campaigns::fromUtm(Campaigns::utm($code)) !== $code) throw new RuntimeException('Codice incoerente.');
}
$utm = Campaigns::utm('PC-IG01');
check(Campaigns::fromUtm(['utm_source'=>['instagram']] + $utm)==='ND'
    && Campaigns::fromUtm(['utm_medium'=>'qr'] + $utm)==='ND'
    && Campaigns::fromUtm(['utm_content'=>'=FORMULA'] + $utm)==='ND'
    && Campaigns::fromUtm(['utm_campaign'=>'piombino_aiuto'])==='ND','UTM parziali, alterati o non scalari ignorati');
$_GET = $utm + ['q'=>'private@example.invalid'];
$path = Campaigns::url('/contatti?topic=Aiuto#richiesta','AI-SN01');
parse_str(parse_url($path, PHP_URL_QUERY), $params);
check(str_ends_with($path,'#richiesta') && $params === ['topic'=>'Aiuto']+$utm
    && Campaigns::carry('/contatti?topic=Aiuto#richiesta') === $path, 'CTA conserva origine nota, tema e frammento senza altri dati');
$ref = ['HTTP_HOST'=>'localhost:8080', 'HTTP_REFERER'=>'http://localhost:8080'.$path];
check(Campaigns::fromReferrer($ref)==='PC-IG01'
    && Campaigns::fromReferrer(['HTTP_HOST'=>'other.invalid']+$ref)==='ND', 'Referrer chat sullo stesso host');
$_GET = [];
check(Campaigns::url('/contatti','SA-SN01')==='/contatti?utm_source=sito&utm_medium=internal&utm_campaign=piombino_smartassist&utm_content=sn_01',
    'CTA interna in assenza di UTM esterni');

$db = Database::connection();
foreach (['contact_messages','web_submissions','appointment_requests','contact_outbox','commercial_cases',
          'campaign_costs','ai_messages','ai_leads','ai_conversations'] as $table) {
    // Temporary tables cannot have foreign keys. Copy schema only on this connection.
    $ddl = $db->query("SHOW CREATE TABLE {$table}")->fetch(PDO::FETCH_NUM)[1];
    $ddl = preg_replace('/,\s*CONSTRAINT [^\n]+/', '', $ddl);
    $db->exec(str_replace('CREATE TABLE ', 'CREATE TEMPORARY TABLE ', $ddl));
}
$db->exec('CREATE TEMPORARY TABLE ai_conversation_reports (
    conversation_id BIGINT UNSIGNED, report_type VARCHAR(80), content TEXT, content_json JSON,
    PRIMARY KEY (conversation_id,report_type))');
$month = (string)$db->query("SELECT DATE_FORMAT(NOW(),'%Y-%m')")->fetchColumn();
$one = static fn(string $sql) => $db->query($sql)->fetchColumn();
$key = static fn() => bin2hex(random_bytes(32));
$submissions = new Submissions($db);
$queue = new CaseQueue($db);
$report = new CampaignReport($db);
$view = static fn() => $report->month($month);
$contact = ['name'=>'=FORBIDDEN', 'email'=>'private@example.invalid','message'=>'=PRIVATE','ip'=>null,'agent'=>null];
$request = $key();
$receipt = $submissions->create('support',$request,'it',$contact,'PC-IG01');
check($submissions->create('support',$request,'it',$contact,'AI-FB01') === $receipt
    && $one('SELECT campaign_code FROM contact_messages')==='PC-IG01', 'Replay senza nuova pratica né cambio attribuzione');
$contactId = $one('SELECT id FROM contact_messages');
$submissions->create('withdrawal',$key(),'it',$contact,'PC-IG01');
$submissions->create('appointment',$key(),'en',[
    'name'=>'Test', 'email'=>'private@example.invalid', 'phone'=>null, 'service'=>'Test','meeting'=>'negozio',
    'starts'=>'2030-01-03 12:00:00','ends'=>'2030-01-03 12:30:00','notes'=>null,
],'BB-GD01');
$appointmentId = $one('SELECT id FROM appointment_requests');
$db->exec("UPDATE appointment_requests SET status='completed'");
$chat = new ConciergeOrchestrator($db, ['whatsapp'=>['phone_number'=>'39000000000']], 'PC-IG01');
$start = $chat->bootstrap('fixture','it',['entry_url'=>$path]);
check($view()['total']['requests']===2 && $one('SELECT entry_url FROM ai_conversations')==='/contatti',
    'Nessun conteggio di aperture chat o recesso e nessun UTM grezzo in conversazione');
$chat->handoff($start['conversation_id'],'fixture');
$chat->handoff($start['conversation_id'],'fixture');
$chatId = $one('SELECT id FROM ai_leads');
check($view()['total']['requests']===3 && $view()['codes']['PC-IG01']['requests']===2
    && $view()['codes']['BB-GD01']['held']===1 && $one('SELECT COUNT(*) FROM contact_messages')===3,
    'Handoff una sola volta, copia chat esclusa, appuntamento svolto');
$save = static fn(array $row) => $queue->save($row + ['sector'=>'it','stage'=>'qualified','owner'=>'+PRIVATE'],1);
$support = ['ref'=>'contact-'.$contactId,'minutes_spent'=>'90'];
$app = ['ref'=>'appointment-'.$appointmentId,'minutes_spent'=>'30','stage'=>'lost'];
$save($support + ['stage'=>'quoted']);
$save($support + ['stage'=>'won','margin'=>'120,00','payment_reconciled'=>'1']);
$save(['ref'=>'chat-'.$chatId,'minutes_spent'=>'30']);
$save($app + ['parent_ref'=>$support['ref']]);
check($view()['total']['requests']===2 && $view()['total']['quoted']===1 && $view()['total']['paid']===1,
    'Pratica collegata esclusa, preventivo conservato dopo acquisizione e incasso esplicito');
$save($app + ['campaign_override'=>'PC-FB01']);
check(!isset($view()['codes']['BB-GD01']) && $view()['codes']['PC-FB01']['lost']===1
    && $view()['total']['hourly']===null && $queue->page('','','',1,'PC-FB01')['stats']['total']===1,
    'Origine manuale prevalente, filtro e costo mancante distinto da zero');
check(refused(fn()=>$save($app + ['campaign_override'=>'=MALFORMED']))
    && refused(fn()=>$save($app + ['payment_reconciled'=>'1']))
    && refused(fn()=>$report->month("2030-01\r\nmalformed"))
    && refused(fn()=>$report->saveCost(['month'=>$month,'cost'=>'-10','campaign'=>'PC-FB01'],1)),
    'Codici, periodo, incasso incompatibile e costi negativi rifiutati');
$cost = static fn(string $campaign, string $amount, string $time) => $report->saveCost([
    'campaign'=>$campaign,'month'=>$month,'cost'=>$amount,'production_minutes'=>$time],1);
$cost('PC-IG01','40','0');
$cost('PC-IG01','20','30');
$cost('PC-FB01','0','0');
$cost('PC-GO01','10','30');
$totals = $view();
check($totals['channels']['Instagram']['hourly']==40 && $totals['campaigns']['piombino_aiuto']['hourly']==25.71
    && $totals['total']['hours']==3.5 && $totals['total']['cost']==30 && $totals['codes']['PC-GO01']['requests']===0,
    'Costo aggiornato, campagna senza lead, rapporto sui totali inclusi lavoro perso e preparazione');
$save($app + ['campaign_override'=>'']);
check(isset($view()['codes']['BB-GD01']), 'Ripristino origine automatica senza perdere quella ricevuta');
$submissions->create('contact',$key(),'it',$contact,'=PRIVATE');
check($view()['codes']['ND']['requests']===1 && $view()['codes']['ND']['hours']===null, 'Origine sconosciuta e tempo mancante');
$csv = $report->csv($month);
check(str_contains($csv,'PC-IG01;') && str_contains($csv,'BB-GD01;') && !preg_match('/PRIVATE|@|FORBIDDEN|=/', $csv)
    && str_starts_with($csv,"\xEF\xBB\xBF"), 'CSV solo aggregati e nessuna formula o informazione personale');
