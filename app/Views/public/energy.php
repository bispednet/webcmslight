<?php
use App\Core\View;
use App\Support\I18n;

$en=$locale==='en';
$canonical='https://bisped.net'.I18n::localizedUrl('/energia',$locale);
$title=$en?'Electricity and gas in Piombino · In-store advice':'Luce e gas a Piombino · Consulenza in negozio';
$metaDescription=$en
    ? 'Bring your bill to Bisped in Via Pascoli 2, Piombino. We can help with energy bills, renewals, switching suppliers and moving home.'
    : 'Porta la bolletta da Bisped in Via Pascoli 2 a Piombino. Ti aiutiamo con luce, gas, rinnovi, cambio fornitore e volture.';
$productSchema=['@context'=>'https://schema.org','@graph'=>[
    ['@type'=>'BreadcrumbList','itemListElement'=>[
        ['@type'=>'ListItem','position'=>1,'name'=>'Bisped','item'=>'https://bisped.net'.($en?'/en/':'/')],
        ['@type'=>'ListItem','position'=>2,'name'=>$en?'Energy':'Energia','item'=>$canonical],
    ]],
    ['@type'=>'Service','name'=>$title,'url'=>$canonical,'description'=>$metaDescription,
        'provider'=>['@type'=>'Organization','name'=>'Bisped','url'=>'https://bisped.net/','telephone'=>'+39056531136'],
        'areaServed'=>['@type'=>'City','name'=>'Piombino']],
]];
View::renderPartial('layouts/main',compact('title','metaDescription','productSchema')+[
    'seoSocialTitle'=>$title,'seoSocialDescription'=>$metaDescription,
    'contentTemplate'=>'public/energy-content','contentData'=>compact('en','locale'),
]);
