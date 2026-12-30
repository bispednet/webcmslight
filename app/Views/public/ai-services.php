<?php
use App\Core\View;
use App\Support\I18n;
$en = I18n::currentLocale() === 'en';
$title = $local ? ($en ? 'Local AI for your business' : 'AI locale per la tua impresa')
                : ($en ? 'AI consulting in Piombino' : 'Consulenza AI a Piombino');
$intro = $local
    ? ($en ? 'Find out which tasks your own computer or server can handle, what hardware you need and when a cloud service may be useful.'
           : 'Valutiamo quali attività puoi eseguire sul tuo PC o server, quanto hardware serve e quando conviene integrare un servizio cloud.')
    : ($en ? 'Bring a task that takes up your time. Together we will test a small example and measure the time saved, the errors and the cost.'
           : 'Portaci un’attività che ti porta via tempo. Proviamo insieme un esempio e misuriamo quanto lavoro risparmi, gli errori e i costi.');
View::renderPartial('layouts/main', ['title'=>$title, 'metaDescription'=>$intro,
    'contentTemplate'=>'public/ai-services-content','contentData'=>compact('en','local','title','intro')]);
