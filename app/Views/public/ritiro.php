<?php
use App\Core\View;
use App\Support\I18n;

$english = I18n::currentLocale() === 'en';
$title = $english ? 'Repair and collection terms' : 'Condizioni di assistenza e ritiro';
$description = $english
    ? 'Repair estimates, data, collection notices and uncollected devices at the Bisped workshop in Piombino.'
    : 'Preventivo, dati, avvisi di ritiro e dispositivi non ritirati presso il laboratorio Bisped di Piombino.';

View::renderPartial('layouts/main', [
    'title' => $title,
    'metaDescription' => $description,
    'seoSocialTitle' => $title . ' | Bisped',
    'seoSocialDescription' => $description,
    'contentTemplate' => 'public/ritiro-content',
    'contentData' => compact('title'),
]);
