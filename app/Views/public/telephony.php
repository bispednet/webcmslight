<?php
use App\Core\View;
use App\Services\Telephony\Operators;

$en=$locale==='en';
$hub=Operators::path($locale);
$canonical='https://bisped.net'.Operators::path($locale,$slug);
$topic=$en?'Mobile services in Piombino':'Telefonia a Piombino';
$brand=$slug!==null?$operators[$slug]:null;
$title=$brand?$brand['name'].' a Piombino · '.$guide['services']:$topic.($en?' · SIMs, smartphones and plans':' · SIM, smartphone e tariffe');
if ($brand && $en) $title=$brand['name'].' in Piombino · '.$guide['services'];
$metaDescription=$brand
    ? $guide['question'].' '.$guide['advice']
    : ($en?'Compare phone plans, SIMs, instalments, smartwatches, home internet, streaming and energy with our team in Piombino.'
        :'SIM, cambio gestore, smartphone a rate, smartwatch e accessori. A Piombino confrontiamo anche fibra, Smart TV, streaming e bollette.');
$crumbs=[['name'=>'Bisped','item'=>'https://bisped.net'.($en?'/en/':'/')],['name'=>$topic,'item'=>'https://bisped.net'.$hub]];
if ($brand) $crumbs[]=['name'=>$brand['name'],'item'=>$canonical];
foreach ($crumbs as $i=>&$crumb) $crumb+=['@type'=>'ListItem','position'=>$i+1];
unset($crumb);
$productSchema=['@context'=>'https://schema.org','@graph'=>[
    ['@type'=>'BreadcrumbList','itemListElement'=>$crumbs],
    ['@type'=>'Service','name'=>$title,'url'=>$canonical,'description'=>$metaDescription,
        'provider'=>['@type'=>'ElectronicsStore','name'=>'Bisp&d Informatica','url'=>'https://bisped.net/','telephone'=>'+39056531136'],
        'areaServed'=>['@type'=>'City','name'=>'Piombino']],
]];
View::renderPartial('layouts/main',compact('title','metaDescription','productSchema')+[
    'seoSocialTitle'=>$title,'seoSocialDescription'=>$metaDescription,
    'contentTemplate'=>'public/telephony-content',
    'contentData'=>compact('hub','slug','locale','operators','guide','brand','offers','devices'),
]);
