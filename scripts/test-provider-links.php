<?php
declare(strict_types=1);

use App\Core\Autoloader;
use App\Services\Telephony\ProviderLinks;

if (PHP_SAPI!=='cli') exit(1);
define('BASE_PATH',dirname(__DIR__));
require BASE_PATH.'/app/Core/Autoloader.php';
Autoloader::register();

$count=0;
$check=static function(bool $ok,string $label) use (&$count): void {
    if (!$ok) throw new RuntimeException('FAIL '.$label);
    $count++;
};
$render=static function(string $source,string $body,string $locale='it',string $title='Fixture'): string {
    $_SERVER['REQUEST_URI']=($locale==='en'?'/en':'').'/blog/fixture';
    $post=['title'=>$title,'title_en'=>$title,'content_html'=>$body,'content_html_en'=>$body,
        'published_at'=>'2026-01-15','source_url'=>$source];
    $original=$post;
    $relatedProducts=[['name'=>'Fixture','slug'=>'fixture','price'=>0]];
    ob_start();
    require BASE_PATH.'/app/Views/public/blog-post-content.php';
    if ($post!==$original) throw new RuntimeException('Changed editorial data');
    return ob_get_clean();
};
foreach (['irenlucegas.it','enel.it','eniplenitude.com','edisonenergia.it','heracomm.it','aceaenergia.it',
    'magisenergia.it','dufercoenergia.com','optimaitalia.com','octopusenergy.it','a2aenergia.eu','sorgenia.it',
    'mira.bisped.net','ilportaleofferte.it'] as $domain) {
    $out=$render('https://'.$domain.'/list','<a href="https://'.$domain.'/list"><em>Fonte</em></a>');
    $check(!str_contains($out,$domain) && str_contains($out,'<em>Fonte</em>') && substr_count($out,'href="/energia"')===1,$domain);
}
foreach (['TIM.IT','Fastweb.it','windtre.it'] as $domain) {
    $out=$render('https://www.'.$domain.'/offerte/luce-e-gas','<p>Fornitura domestica</p>','en');
    $check(!str_contains($out,$domain) && str_contains($out,'href="/en/energy"') && !str_contains($out,'/en/mobile-services'),$domain);
    $out=$render('https://energia.'.$domain.'/list','<p>Fornitura domestica</p>');
    $check(str_contains($out,'href="/energia"') && !str_contains($out,'href="/telefonia"'),'dual service subdomain');
}
foreach (['tim.it','fastweb.it','vodafone.it','sky.it','windtre.it','iliad.it','kenamobile.it','verymobile.it'] as $domain) {
    $out=$render('',"<a target='_blank' href='https://promo.$domain/sim'>SIM</a>",'en');
    $check(!str_contains($out,$domain) && str_contains($out,'href="/en/mobile-services"'),'inline '.$domain);
}
$external='<p>Novità &amp; dati <a href="https://www.arera.it/dati">ARERA</a></p>';
$out=$render('https://support.apple.com/it-it/fixture',$external);
$check(str_contains($out,'href="https://support.apple.com/it-it/fixture"') && str_contains($out,'href="https://www.arera.it/dati"')
    && str_contains($out,'href="/contatti"') && str_contains($out,'Novità &amp; dati'),'technology and authority');
$out=$render('https://www.vodafone.it/fixture',$external.'&lt;a href=&quot;https://www.enel.it/sample&quot;&gt;Enel&lt;/a&gt;');
$check(str_contains($out,'Fonte · Vodafone') && !str_contains($out,'vodafone.it') && !str_contains($out,'enel.it')
    && str_contains($out,'href="/energia"') && str_contains($out,'href="/telefonia"')
    && str_contains($out,'https://www.arera.it/dati'),'mixed topics and encoded HTML');
$check(!(new ProviderLinks(''))->publisher('https://tim.it.example.org/a')
    && !(new ProviderLinks(''))->publisher('https://tg24.sky.it/tecnologia'),'unrelated host and news');
$out=$render('javascript:alert(1)','<p>Consulta https://mira.bisped.net/test e www.enel.it.</p>');
$check(!str_contains($out,'javascript:') && !str_contains($out,'mira.bisped.net') && !str_contains($out,'www.enel.it')
    && str_contains($out,'href="/energia"'),'bare links and non-web source');
echo "PASS $count verifiche fonti e consulenza locale nel blog\n";
