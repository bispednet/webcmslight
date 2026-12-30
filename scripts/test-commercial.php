<?php
declare(strict_types=1);

use App\Core\Database;
use App\Services\Ai\ConciergeOrchestrator;
use App\Services\Ai\ConversationalAnalyzer;
use App\Services\Ai\VerifiedKnowledge;
use App\Services\Analytics\ProductMetricsService;
use App\Services\Commercial\CaseQueue;
use App\Services\Operations\JobHealth;

if (PHP_SAPI!=='cli') exit(1);
require dirname(__DIR__).'/app/bootstrap.php';
if (config('app.env')!=='local'||config('database.host')!=='127.0.0.1'||config('database.database')!=='bisped_refactor') throw new RuntimeException('Solo nel laboratorio isolato.');
$db=Database::connection();
$check=static function(bool $ok,string $label): void {
    if (!$ok) throw new RuntimeException("FAIL $label");
    echo "OK $label\n";
};
$db->beginTransaction();
try {
    $kb=new VerifiedKnowledge($db);
    $topic='prova'.bin2hex(random_bytes(6));
    $doc=['title'=>$topic,'origin'=>'offer','locale'=>'it','sector'=>'tlc','keywords'=>$topic,
        'url'=>'https://example.org/'.$topic,'content'=>'Piano di prova per clienti idonei a 9 euro al mese.',
        'valid_from'=>date('Y-m-d\TH:i',time()+3600),'valid_until'=>date('Y-m-d\TH:i',time()+7200)];
    $id=$kb->draft($doc);
    $ask=fn()=>str_contains((string)$kb->answer("offerte $topic",'it'),$topic);
    $hash=fn()=>$db->query("SELECT content_hash FROM ai_knowledge_sources WHERE id=$id")->fetchColumn();
    $check(!$ask() && $kb->draft($doc)===$id,'Bozza identica ignorata e invisibile');
    $kb->review($id,$hash(),1,true);
    $check(!$ask(),'Prima della validità');
    $db->exec("UPDATE knowledge_reviews SET valid_from=NOW()-INTERVAL 1 HOUR WHERE source_id=$id");
    $check($ask() && !str_contains($kb->answer("offers $topic",'en'),$topic),'Fonte approvata con lingua corretta');
    $db->exec("UPDATE knowledge_reviews SET valid_until=NOW() WHERE source_id=$id");
    $check(!$ask(),'Scadenza esclusiva');
    $doc['valid_from']=date('Y-m-d\TH:i',time()-3600);
    $old=$hash();
    $kb->draft($doc);
    $check(!$ask() && $old!==$hash(),'Nuovo contenuto richiede approvazione');
    try { $kb->review($id,$old,1,true); $ok=false; } catch (InvalidArgumentException) { $ok=true; }
    $check($ok,'Rifiuto della revisione obsoleta');
    $kb->review($id,$hash(),1,true);
    $id2=$kb->draft(array_replace($doc,['title'=>'Documento differente','content'=>'Prezzo di prova 18 euro']));
    $hash2=$db->query("SELECT content_hash FROM ai_knowledge_sources WHERE id=$id2")->fetchColumn();
    $kb->review($id2,$hash2,1,true);
    $check(!$ask(),'Fonti discordanti senza quotazione');
    $kb->review($id2,$hash2,1,false);
    $check($ask(),'Ritiro di una fonte');
    $chat=new ConciergeOrchestrator($db,['whatsapp'=>['phone_number'=>'390000000000']]);
    $session=bin2hex(random_bytes(16));
    $cid=$chat->bootstrap($session,'it',['entry_url'=>'https://example.org/test?private=yes'])['conversation_id'];
    $res=$chat->advance($cid,$session,"Offerte $topic",null);
    $check(str_contains($res['reply'],$topic) && str_contains($res['reply'],$doc['content']) && !str_contains($res['reply'],'example.org'),
        'Chat con fonte verificata senza esporre il link esterno');
    $kb->review($id,$hash(),1,false);
    $check(!$ask(),'Ritiro di tutte le fonti');
    $chat->advance($cid,$session,'fibra 3331234567 primo@example.invalid',null);
    $chat->handoff($cid,$session);
    $read=fn()=>$db->query("SELECT c.id,c.entry_url,c.consent_privacy,c.customer_email,l.email,l.id AS lid,l.status
        FROM ai_conversations c JOIN ai_leads l ON l.conversation_id=c.id WHERE c.public_id=".$db->quote($cid))->fetch();
    $row=$read();
    $check(!$row['consent_privacy'] && $row['entry_url']==='/test' && $row['email']==='primo@example.invalid','Numero senza consenso e senza query string');
    $db->exec("UPDATE ai_leads SET status='won' WHERE id=".(int)$row['lid']);
    $chat->advance($cid,$session,'correggo in secondo@example.invalid',null,true);
    $chat->handoff($cid,$session);
    $next=$read();
    $check($next['customer_email']==='secondo@example.invalid' && $next['email']===$next['customer_email'] && $next['consent_privacy']
        && $row['lid']===$next['lid'] && $next['status']==='won','Correzione e consenso esplicito, stesso lead e stato preservato');
    $check(!preg_match('/333|@/',ConversationalAnalyzer::minimize('3331234567 test@example.invalid')),'Minimizzazione recapiti');
    $topic='case'.bin2hex(random_bytes(6));
    $queue=new CaseQueue($db);
    foreach (['fibra','cambio operatore','energia'] as $i=>$sector) {
        $db->prepare('INSERT INTO contact_messages(name,email,message) VALUES (?,?,?)')->execute([$topic,'prova@example.invalid',$sector]);
        $refs[]='contact-'.$db->lastInsertId();
        $data=['ref'=>$refs[$i],'stage'=>'won','owner'=>'Prova','sector'=>$i===2?'energia':'tlc','minutes_spent'=>30,'margin'=>'10.00'];
        $queue->save($data,1);
        $queue->save($data,1);
    }
    $stats=$queue->page($topic,'','won',1)['stats'];
    $check((int)$stats['total']===3 && (float)$stats['hourly']===20.0,'Fibra, cambio operatore ed energia senza duplicati, margine e tempi');
    $queue->save($data+['parent_ref'=>$refs[0]],1);
    $check($queue->page($topic,'','won',1)['stats']['total']==2,'Pratica collegata contata una sola volta');
    $db->exec("INSERT INTO products(name,slug,sku,description,icon_key,stock_status,stock_qty,price)
        VALUES ('Test','$topic','$topic','Test','desktop','disponibile',2,27.50)");
    $pid=(int)$db->lastInsertId();
    $check(str_contains($kb->answer("SKU $topic",'it'),'27,50'),'Prezzo da SKU');
    $db->exec("UPDATE products SET stock_qty=0 WHERE id=$pid");
    $check(!str_contains($kb->answer("SKU $topic",'it'),'27,50'),'SKU esaurito senza prezzo');
    $db->exec("INSERT INTO product_metric_daily(product_id,metric_date,views) VALUES ($pid,CURRENT_DATE,1),($pid,CURRENT_DATE-INTERVAL 29 DAY,2),($pid,CURRENT_DATE-INTERVAL 30 DAY,4)");
    $db->exec("INSERT INTO product_metrics(product_id,views_total,views_30d) VALUES ($pid,7,7)");
    $metrics=new ProductMetricsService($db);
    $metrics->refreshWindow();
    $check((int)$db->query("SELECT views_30d FROM product_metrics WHERE product_id=$pid")->fetchColumn()===3 && $metrics->refreshWindow()===0,'Finestra mobile di 30 date e ripetibilità');
    $check(!in_array('Verificare le migrazioni e lo stato dei processi.',JobHealth::warnings($db),true),'Lettura stato job');
} finally { $db->rollBack(); }
