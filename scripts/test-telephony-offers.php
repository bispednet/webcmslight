<?php
declare(strict_types=1);

use App\Core\Database;
use App\Services\Telephony\Offers;
use App\Services\Telephony\Operators;
use App\Services\Telephony\Guides;

if (PHP_SAPI!=='cli') exit(1);
define('BISPED_SKIP_DB_BOOTSTRAP',true);
require dirname(__DIR__).'/app/bootstrap.php';
if (config('app.env')!=='local' || config('database.host')!=='127.0.0.1' || config('database.socket')
    || (int)config('database.port')!==3307 || config('database.database')!=='bisped_refactor') exit(2);
$db=Database::connection();
$GLOBALS['pdo']=$db;
foreach (['telephony_offers','telephony_operators'] as $table) {
    $ddl=$db->query("SHOW CREATE TABLE $table")->fetchColumn(1);
    $db->exec(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));
}
$service=new Offers($db);
$count=0;
$check=static function(bool $valid,string $label) use (&$count): void {
    if (!$valid) throw new RuntimeException('FAIL '.$label);
    $count++;
};
$reject=static function(callable $fn) use($check): void {
    try { $fn(); } catch (InvalidArgumentException $e) { $check(true,'rejected');return; }
    throw new RuntimeException('Unexpected acceptance');
};
$today=Offers::today();
$tomorrow=(new DateTimeImmutable($today))->modify('+1 day')->format('Y-m-d');
$yesterday=(new DateTimeImmutable($today))->modify('-1 day')->format('Y-m-d');
$base=[
    'operator_slug'=>'tim','code'=>'test-local','version'=>1,'kind'=>'offer',
    'title_it'=>'OFFERTA DI PROVA', 'description_it'=>'Solo laboratorio.', 'requirements_it'=>'Solo dati fittizi.',
    'title_en'=>'TEST ONLY','description_en'=>'Local fixture.','requirements_en'=>'Synthetic only.',
    'months'=>12,'monthly_cents'=>1234,'upfront_cents'=>1234,
    'source_url'=>'https://www.tim.it/fixture','valid_from'=>$today,'valid_until'=>$today,
];
$yes=['in_store'=>'1','verified'=>'1','terms'=>'1'];
$expected=['tim'=>'TIM','fastweb'=>'Fastweb','sky'=>'Sky','windtre'=>'WINDTRE','iliad'=>'iliad','kena'=>'Kena Mobile','very-mobile'=>'Very Mobile'];
$check(array_map(static fn(array $item)=>$item['name'],Operators::all())===$expected,'store order and seven distinct brands');
foreach (['it','en'] as $lang) {
    $check(!Guides::for('vodafone',$lang) && Operators::path($lang,'vodafone')===Operators::path($lang),'no retired brand page');
    foreach (array_keys($expected) as $slug) {
        $guide=Guides::for($slug,$lang);
        $check(str_contains($guide['advice'],'Piombino') && substr_count(implode(' ',array_intersect_key($guide,Operators::FIELDS)),'Vodafone')===($slug==='fastweb'?1:0),
            'local guide and single Fastweb mention');
    }
}
foreach (Operators::all() as $slug=>$brand) {
    foreach ($brand['domains'] as $host) {
        $check(Offers::official($slug,'https://'.$host.'/test') && Offers::official($slug,'https://www.'.$host.'/test'),'official host');
        $check(!Offers::official($slug,'https://no'.$host.'/test'),'domain boundary');
    }
}
$partnerSource='https://www.vodafone.it/fixture';
$check(Offers::official('fastweb',$partnerSource) && !Offers::official('vodafone',$partnerSource)
    && !Offers::official('fastweb','https://vodafone.it.example.org/fixture'),'secondary source bound to Fastweb');
$reject(fn()=> $service->import([['operator_slug'=>'vodafone','source_url'=>$partnerSource]+$base],true));
foreach (['http://www.tim.it/test','https://tim.it/','https://tim.it.other.example/test','https://vodafone.it/test',
    'https://user@tim.it/test','https://tim.it:8443/test'] as $url) $reject(fn()=>Offers::normalize(['source_url'=>$url]+$base));
foreach ([['monthly_cents'=>1.5],['monthly_cents'=>-1],['months'=>0],['months'=>121],['requirements_it'=>''],
    ['description_en'=>''],['valid_from'=>'2027-02-29'],['valid_until'=>$yesterday],['kind'=>'installment','months'=>1],
    ['kind'=>'installment','monthly_cents'=>0],['title_it'=>'<b>Prova</b>'],['operator_slug'=>'unknown'],
    ['description_en'=>'See https://www.tim.it/fixtures'],['title_it'=>'Vodafone']] as $fields) {
    $reject(fn()=>Offers::normalize($fields+$base));
}
$check($service->import([$base])['created']===1 && !$service->listing([])['items'],'dry run');
$reject(fn()=> $service->import([$base,['code'=>'bad','state'=>'approved']+$base],true));
$check(!$service->listing([])['items'],'atomic rollback');
$report=$service->import([$base,$base],true);
$check($report['created']===1 && $report['unchanged']===1 && !$service->current('it'),'only one draft');
$id=(int)$service->listing([])['items'][0]['id'];
$reject(fn()=> $service->decide($id,1,7,'approve',['verified'=>'1']));
$reject(fn()=> $service->decide($id,1,7,'approve',['in_store'=>'1']));
$service->decide($id,1,7,'approve',$yes);
$it=$service->current('it','tim')[0];
$check((bool)preg_match('/\A[0-9a-f]{16}\z/',$it['reference']) && $it['reference']===$service->current('en','tim')[0]['reference'],'stable reference for approved revision');
$check($it['total_cents']===16042 && $it['title']===$base['title_it'] && $it['valid_until']===$today,'inclusive Rome dates and cents');
$check(!array_intersect(['id','code','approved_by','feed_hash','source_url','internal_ref'],array_keys($it))
    && !str_contains(json_encode($it),'tim.it'),'public projection');
$check($service->current('en')[0]['title']===$base['title_en'] && !$service->current('fr')
    && !$service->current('it','sky') && !$service->current('it','unknown'),'language and operator filters');
$reject(fn()=> $service->decide($id,1,7,'withdraw',[]));
$reject(fn()=> $service->import([['monthly_cents'=>999]+$base],true));
$check($service->import([['version'=>2]+$base],true)['unchanged']===1 && count($service->current('it'))===1,'unchanged version');
$check($service->import([$base],true)['older']===1,'old feed skipped');
$changed=['version'=>3,'kind'=>'installment','months'=>24]+$base;
$check($service->import([$changed],true)['changed']===1 && !$service->current('it'),'new terms suspended');
$draft=$service->find($id);
$check($draft['approved_by']===null && $draft['checked_at']===null && $draft['requirements_it']===$base['requirements_it'],'recheck required');
$reject(fn()=> $service->decide($id,3,7,'approve',['in_store'=>'1','verified'=>'1']));
$service->decide($id,3,7,'approve',$yes);
$check($service->current('it','tim')[0]['reference']!==$it['reference'],'new approval invalidates former reference');
$check($service->current('en')[0]['total_cents']===30850,'installment total');
$service->decide($id,4,7,'withdraw',[]);
$service->import([$changed],true);
$check(!$service->current('en') && $service->find($id)['state']==='withdrawn','no reactivation');
$manual=['title_en'=>'','description_en'=>'','requirements_en'=>'','code'=>'manual']+$base;
$mid=$service->draft($manual,7);
$reject(fn()=> $service->import([$manual],true));
$service->decide($mid,1,7,'approve',$yes);
$check(count($service->current('it'))===1 && !$service->current('en'),'no invented translation');
$reject(fn()=> $service->draft($manual,7,$mid,1));
$service->draft(['valid_from'=>$tomorrow,'valid_until'=>$tomorrow]+$manual,7,$mid,2);
$check(!$service->current('it'),'manual edit suspends');
$service->decide($mid,3,7,'approve',$yes);
$check(!$service->current('it') && Offers::label($service->find($mid))==='Programmata','future date hidden');
$db->prepare('UPDATE telephony_offers SET valid_from=?,valid_until=? WHERE id=?')->execute([$yesterday,$yesterday,$mid]);
$check(!$service->current('it') && Offers::label($service->find($mid))==='Scaduta','automatic expiry');
$service->draft(['valid_from'=>$yesterday,'valid_until'=>$yesterday]+$manual,7,$mid,4);
$reject(fn()=> $service->decide($mid,5,7,'approve',$yes));
$brand=[
    'slug'=>'fixture-mobile','name'=>'Fixture Mobile','url'=>'https://www.fixture-mobile.it/',
    'needs'=>['sim','telefono'],'operator_action'=>'draft','operator_revision'=>0,
    'services_it'=>'Telefonia', 'question_it'=>'Quale piano?', 'advice_it'=>'Valuta i costi.', 'bring_it'=>'Porta la bolletta.',
    'services_en'=>'Phones', 'question_en'=>'Which plan?', 'advice_en'=>'Compare prices.', 'bring_en'=>'Bring a bill.',
];
foreach ([['slug'=>'tim'],['slug'=>'bad/name'],['name'=>'Very Mobile'],['url'=>'http://example.org'],
    ['slug'=>'vodafone'],['slug'=>'voda-fone-it'],['name'=>'Vodafone Italia'],['name'=>'VODA FONE'],
    ['url'=>'https://offerte.vodafone.it/'],['services_it'=>'Vodafone'],['advice_en'=>'Visit www.fixture-mobile.it'],
    ['url'=>'https://127.0.0.1/'],['url'=>'https://www.fixture-mobile.it/private'],
    ['url'=>'https://promo.iliad.it/'],['url'=>'https://intranet.lan/'],['needs'=>[]],['needs'=>['bad']],
    ['advice_en'=>''],['question_it'=>'<b>HTML</b>']] as $fields) {
    $reject(fn()=>Operators::save($db,$fields+$brand,7));
}
$key=Operators::save($db,$brand,7);
$check(array_keys(Operators::all())===array_keys($expected) && !Guides::for($key,'it'),'draft hidden');
$live=['operator_action'=>'active','operator_revision'=>1]+$brand;
Operators::save($db,$live,7);
$check(array_keys(Operators::all())===[...array_keys($expected),$key] && Operators::all()[$key]['domains']===['fixture-mobile.it'],'custom operator last');
$check(Guides::for($key,'it')['services']==='Telefonia' && Guides::for($key,'en')['question']==='Which plan?'
    && Guides::for($key,'it')['needs']===['sim','telefono'],'localized guides and needs');
$check(\App\Support\I18n::localizedUrl('/telefonia/'.$key,'en')==='/en/mobile-services/'.$key,'localized path');
$check(Operators::custom($db)[$key]['name']==='Fixture Mobile','admin listing');
$reject(fn()=>Operators::save($db,$live,7));
$reject(fn()=>Operators::save($db,['slug'=>'other-brand','name'=>'Other Brand']+$brand,7));
$check(Offers::official($key,'https://deals.fixture-mobile.it/plan'),'approved operator host');
$private=['operator_slug'=>$key,'code'=>'private-test','internal_ref'=>'LISTINO-76','source_url'=>'']+$base;
foreach ([['internal_ref'=>'listino.pdf'],['source_url'=>[]],['internal_ref'=>[]],['source_url'=>'https://www.fixture-mobile.it/private.pdf'],
    ['description_en'=>'See LISTINO-76'],['requirements_it'=>'Consulta listino.pdf'],['title_it'=>'https://private.example/']] as $fields) {
    $reject(fn()=>Offers::normalize($fields+$private));
}
$service->import([$private],true);
$internal=(int)$db->query("SELECT id FROM telephony_offers WHERE code='private-test'")->fetchColumn();
$reject(fn()=> $service->decide($internal,1,7,'approve',$yes));
$service->decide($internal,1,7,'approve',['document_verified'=>'1']+$yes);
$visible=$service->current('en',$key)[0];
$check($visible['source_kind']==='in_store' && !array_key_exists('source_url',$visible) && !str_contains(json_encode($visible),'fixture-mobile.it')
    && !str_contains(json_encode($visible),'LISTINO-76') && !isset($visible['internal_ref']),'private reference excluded');
Operators::save($db,['operator_action'=>'suspended','operator_revision'=>2]+$brand,7);
$check(array_keys(Operators::all())===array_keys($expected) && !Guides::for($key,'en') && !$service->current('en',$key),'suspension');
Operators::save($db,['operator_revision'=>3]+$live,7);
$check(!$service->current('it',$key) && $service->find($internal)['document_verified_at']===null,'fresh approval required');
$public=['source_url'=>'https://www.fixture-mobile.it/plan','internal_ref'=>'']+$private;
$service->draft($public,7,$internal,3);
$service->decide($internal,4,7,'approve',$yes);
$check($service->current('it',$key)[0]['source_kind']==='website' && $service->find($internal)['internal_ref']==='','switch from document to website');
session_save_path(BASE_PATH.'/storage');
session_start(['use_cookies'=>false]);
try {
    $_SESSION=['admin_id'=>7,'user_role'=>'admin','user_name'=>'Fixture'];
    $_SERVER['REQUEST_URI']='/admin/telephony';
    $controller=new \App\Controllers\Admin\TelephonyController();
    $render=static function(array $query) use ($controller): string {
        $_GET=$query;
        ob_start();
        $controller->index();
        return ob_get_clean();
    };
    $operatorPage=$render(['operators'=>'1','brand'=>$key]);
    $check(str_contains($operatorPage,'Fixture Mobile') && str_contains($operatorPage,'name="needs[]"')
        && str_contains($operatorPage,'Sospendi operatore'),'operator admin page');
    $check(preg_match('~<input\b(?=[^>]*\bname="slug")(?=[^>]*\breadonly\b)(?=[^>]*\bvalue="'.preg_quote($key,'~').'")[^>]*>~i',$operatorPage) === 1,
        'custom operator keeps readonly slug when reopened');
    $editPage=$render(['edit'=>'1']);
    $check(str_contains($editPage,'name="internal_ref"') && str_contains($editPage,'value="fixture-mobile"'),'new offer for added operator');
    $service->draft($private,7,$internal,5);
    $preview=$render(['id'=>$internal]);
    $check(str_contains($preview,'LISTINO-76') && str_contains($preview,'name="document_verified"'),'internal check shown to admin');
    // The test connection resolves both tables to its temporary copies.
    $day=static fn(int $n): string=>(new DateTimeImmutable($today))->modify("+$n days")->format('Y-m-d');
    $fixture=['operator_slug'=>'sky','source_url'=>'https://www.sky.it/fictional']+$base;
    for ($i=0;$i<26;$i++) {
        $oid=$service->draft(['code'=>'list-'.$i,'title_it'=>'Esempio elenco '.$i,'valid_until'=>$day($i===0?0:($i===1?7:10))]+$fixture,7);
        if ($i<3) $service->decide($oid,1,7,'approve',$yes);
    }
    $future=$service->draft(['code'=>'future','valid_from'=>$day(2),'valid_until'=>$day(8)]+$fixture,7);
    $service->decide($future,1,7,'approve',$yes);
    $filter=['operator'=>'sky','state'=>'draft'];
    $first=$service->listing($filter);
    $second=$service->listing($filter+['page'=>999]);
    $check($first['total']===23 && $first['drafts']===23 && $first['expiring']===2,'operator counts cover all pages');
    $check($second['page']===2 && $second['offset']===20 && count($second['items'])===3,'last page clamped');
    $check(!array_intersect(array_column($first['items'],'id'),array_column($second['items'],'id')),'stable tie breaker');
    foreach (['scheduled'=>1,'published'=>3,'expiring'=>2,'withdrawn'=>0,'expired'=>0] as $filterKey=>$expected) {
        $check($service->listing(['operator'=>'sky','state'=>$filterKey])['total']===$expected,'state '.$filterKey);
    }
    $check($service->listing(['state'=>'expired'])['total']===1 && $service->listing(['state'=>'withdrawn'])['total']===1,'old states');
    $check($service->listing(['state'=>['bad'],'operator'=>'missing'])['total']===30,'invalid filters ignored');
    $list=$render($filter);
    $check(str_contains($list,'operator=sky&amp;state=draft&amp;page=2') && str_contains($list,'Pagina 1 di 2')
        && str_contains($list,'Bozze · 23') && str_contains($list,'entro 7 giorni · 2'),'list controls and counts');
    $check(str_contains($render($filter+['page'=>2]),'rel="prev"')
        && str_contains($render(['operator'=>'sky','state'=>'expired']),'Nessuna offerta per questi filtri.'),'second page and empty state');
    $fid=$service->draft(['operator_slug'=>'fastweb','source_url'=>$partnerSource,'valid_until'=>$day(12)]+$base,7);
    $service->decide($fid,1,7,'approve',$yes);
    $check(array_column($service->current('it'),'operator')===['fastweb','sky','sky','sky'],'offer order follows the store, not dates across brands');
    $check($service->find($fid)['source_url']===$partnerSource && !str_contains(json_encode($service->current('en')),'vodafone.it'),
        'secondary source kept only for staff');
    $db->prepare("UPDATE telephony_offers SET operator_slug='vodafone' WHERE id=?")->execute([$fid]);
    $check(!$service->current('it','vodafone') && array_column($service->current('en'),'operator')===['sky','sky','sky'],
        'legacy rows do not create a standalone offer or duplicate');
} finally {
    session_destroy();
}
echo "PASS $count controlli offerte e operatori su tabelle temporanee\n";
