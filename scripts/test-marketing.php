<?php
declare(strict_types=1);

use App\Core\Database;
use App\Services\Commercial\Campaigns;
use App\Services\Marketing\Content;
use App\Services\Marketing\EditorialDesk;
use App\Services\Marketing\MetaPublisher;
use App\Services\Marketing\Profiles;

if (PHP_SAPI!=='cli') exit(1);
require dirname(__DIR__).'/app/bootstrap.php';
if (config('app.env')!=='local'||config('database.host')!=='127.0.0.1'||config('database.database')!=='bisped_refactor') exit(2);
$db=Database::connection();
foreach (['marketing_posts','blog_posts'] as $table) {
    $ddl=$db->query("SHOW CREATE TABLE $table")->fetchColumn(1);
    $db->exec(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));
}
$count=0;
$check=static function(bool $ok,string $label) use (&$count): void {
    if (!$ok) throw new RuntimeException('FAIL '.$label);
    $count++;
};
$reject=static function(callable $fn) use($check): void {
    try { $fn(); } catch (InvalidArgumentException $e) { $check(true,'rejected');return; }
    throw new RuntimeException('Unexpected acceptance');
};
foreach (['facebook'=>'https://facebook.com/bisped/','linkedin'=>'https://it.linkedin.com/company/bisped','instagram'=>'https://instagram.com/demo_it/','review'=>'https://g.page/r/Ab123/review','maps'=>'https://maps.app.goo.gl/example'] as $name=>$url) {
    $check(Profiles::valid($name,$url)===($name!=='linkedin'),'profile host');
}
foreach (['javascript:alert(1)','https://facebook.com@bad.example/demo','https://facebook.com.bad.example/demo','https://facebook.com/l.php?u=external','https://facebook.com/share','https://facebook.com:444/abc'] as $url) $check(!Profiles::valid('facebook',$url),'invalid URL');
$check(!Profiles::valid('review','https://google.com/maps/search/shop'),'not a direct review URL');
$check(!isset(Profiles::read(['marketing_linkedin'=>''])['linkedin']),'can turn off profile');
$reject(fn()=>Content::imageHash('/media/../../.env.php'));
$profiles=Profiles::read([]);
$check(count($profiles)===21,'eleven social profiles plus five listings and five review links');
foreach (Profiles::locations($profiles) as $place) {
    parse_str(parse_url($place['maps'],PHP_URL_QUERY),$map);
    parse_str(parse_url($place['review'],PHP_URL_QUERY),$review);
    $check($map['query_place_id']===$review['placeid'],'each QR targets its own listing');
}
$check(!Profiles::valid('facebook_wind',$profiles['linkedin']) && !Profiles::valid('linkedin',$profiles['linkedin_sara']),'separate accounts');
$source=new Content($db);
foreach (Content::topics() as $id=>$v) foreach (Content::channels() as $channel=>$name) {
    $code=Content::code($id,$channel);
    $link=Content::link(['campaign_code'=>$code,'landing_path'=>$v['path']]);
    parse_str(parse_url($link,PHP_URL_QUERY),$query);
    $check(Content::outlet($code)===$channel && Campaigns::fromUtm($query)===$code && str_starts_with($link,'https://bisped.net/'),'campaign');
}
$reject(fn()=>$source->source('post',991,'PC'));
$reject(fn()=>$source->source('product',999999,'GM'));
$reject(fn()=>Content::code('PC','XX'));
$profile=['id'=>'555555','token'=>str_repeat('z',40)];
$settings=['enabled'=>true,'FB'=>$profile,'IG'=>$profile];
$calls=[];
$api=new MetaPublisher($settings,static function($url,$params) use (&$calls) {
    $calls[]=$url;
    return ['id'=>'123456789'];
});
$desk=new EditorialDesk($db,$api);
$check(!(new MetaPublisher($settings))->enabled('FB'),'local lock');
$src=$source->source('service',0,'PC');
$data=['theme'=>'PC','channel'=>'FB','type'=>'service','source'=>'0','fingerprint'=>$src['hash'],'body'=>'Test locale',
    'image'=>'','schedule'=>date('Y-m-d\TH:i',time()-60),'expires'=>date('Y-m-d\TH:i',time()+7200)];
$reject(fn()=>$desk->draft(['expires'=>'2000-01-01T10:00']+$data,1));
$reject(fn()=>$desk->draft(['fingerprint'=>'other']+$data,1));
$id=$desk->draft($data,1);
$change=static fn($action,$id,$revision)=>['id'=>$id,'revision'=>$revision,'action'=>$action,'confirm_action'=>'1','target'=>'555555'];
$reject(fn()=>$desk->change($change('schedule',$id,1),2));
$reject(fn()=>$desk->change(['confirm_action'=>'0']+$change('approve',$id,1),2));
$desk->change($change('approve',$id,1),2);
$reject(fn()=>$desk->change($change('approve',$id,1),2));
$check(!$desk->processOne() && !$calls,'review alone never publishes');
$reject(fn()=>$desk->change(['target'=>'444444']+$change('schedule',$id,2),2));
$desk->change($change('schedule',$id,2),2);
$desk->change($change('cancel',$id,3),2);
$check(!$desk->processOne() && !$calls,'cancelled');
$desk->change($change('approve',$id,4),2);
$desk->change($change('schedule',$id,5),2);
$check($desk->processOne() && !$desk->processOne() && count($calls)===1,'only once');
$check($desk->find($id)['provider_id']==='123456789','receipt');
$reject(fn()=>$desk->draft($data+['id'=>$id,'revision'=>7],1));
$reject(fn()=>$api->check(['campaign_code'=>'PC-FB02','image_path'=>'']));
$reject(fn()=>$api->check(['campaign_code'=>'PC-IG01','image_path'=>'']));
$api->publish(['campaign_code'=>'PC-IG01','image_path'=>'/media/bisped/logo-1024x557.jpg','body'=>'Demo','landing_path'=>'/']);
$check(array_slice($calls,1)===['555555/media','555555/media_publish'],'Instagram two-step');
$fail=new EditorialDesk($db,new MetaPublisher($settings,static fn()=>[]));
foreach (['unknown','expired','changed'] as $case) {
    $id=$fail->draft($data,1);
    $fail->change($change('approve',$id,1),1);
    $fail->change($change('schedule',$id,2),1);
    if ($case==='expired') $db->exec("UPDATE marketing_posts SET expires_at='2001-01-01' WHERE id=$id");
    if ($case==='changed') $db->exec("UPDATE marketing_posts SET provider_id='1234' WHERE id=$id");
    $check($fail->processOne() && !$fail->processOne(),'no retry');
    $check($fail->find($id)['state']===($case==='unknown'?'review':'draft'),'uncertain vs failed preflight');
}
// Test the real visibility SQL in a rollback transaction, including checks before dispatch.
$db->beginTransaction();
try {
    $slug='campaign-test-'.bin2hex(random_bytes(6));
    $db->prepare("INSERT INTO products(name,slug,description,icon_key,stock_status,stock_qty,price)
        VALUES ('Test',?,'Test','desktop','disponibile',1,27.50)")->execute([$slug]);
    $pid=(int)$db->lastInsertId();
    $product=$source->source('product',$pid,'GM');
    $id=$desk->draft(['type'=>'product','source'=>$pid,'theme'=>'GM','fingerprint'=>$product['hash']]+$data,1);
    $desk->change($change('approve',$id,1),1);
    $desk->change($change('schedule',$id,2),1);
    $db->exec("UPDATE products SET price=30 WHERE id=$pid");
    $old=count($calls);
    $check($desk->processOne() && $desk->find($id)['state']==='draft' && count($calls)===$old,'changed price');
    $db->exec("UPDATE products SET stock_qty=0 WHERE id=$pid");
    $reject(fn()=>$source->source('product',$pid,'GM'));
} finally {
    $db->rollBack();
}
echo "OK marketing · $count controlli offline\n";
