<?php
declare(strict_types=1);

use App\Core\Autoloader;
use App\Core\View;
use App\Services\Commercial\Campaigns;
use App\Services\Contact\Appointments;

if (PHP_SAPI !== 'cli') exit(1);
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/Autoloader.php';
Autoloader::register();

// Render the actual translated form without site configuration, a database or a calendar connection.
$count = 0;
$check = static function (bool $ok, string $test) use (&$count): void {
    if (!$ok) throw new RuntimeException('FAIL ' . $test);
    $count++;
};
$render = static function (string $path, array $query, array $draft = []): DOMXPath {
    $_GET = $query;
    $_SERVER['REQUEST_URI'] = $path;
    $_SESSION = ['form_drafts'=>['appointment'=>[time(), $draft]]];
    ob_start();
    View::render('public/appointments-content', ['csrfToken'=>'fixture', 'success'=>null, 'error'=>null]);
    $doc = new DOMDocument();
    $doc->loadHTML('<?xml encoding="UTF-8">' . ob_get_clean(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    return new DOMXPath($doc);
};
foreach (['/appuntamenti', '/en/appointments'] as $path) {
    $en = str_starts_with($path, '/en/');
    $selected = '//select[@name="service_type"]/option[@selected]';
    foreach ([
        'GM'=>['Consulenza acquisto', $en ? 'Buying advice' : 'Consulenza acquisto'],
        'AI'=>['AI Agent', $en ? 'Software and AI' : 'Software e AI'],
        'EN'=>['Energia', $en ? 'Energy' : 'Energia'],
        'WF'=>['Connettivita', $en ? 'Connectivity' : 'Connettività'],
        'BB'=>['Soluzioni business', $en ? 'Business solutions' : 'Soluzioni business'],
    ] as $service=>[$value,$label]) {
        $xp = $render($path, ['service'=>$service] + Campaigns::utm('MB-SN01'));
        $check($xp->evaluate('string(//form/@action)') === $path, 'localized form action');
        $check($xp->query($selected)->length === 1 && $xp->evaluate("string($selected/@value)") === $value
            && $xp->evaluate("string($selected)") === $label, 'service and label ' . $path . ' ' . $service);
    }
    $xp = $render($path, ['service'=>'GM', 'service_type'=>'AI Agent']);
    $check($xp->evaluate("string($selected/@value)") === 'AI Agent'
        && !str_contains($xp->evaluate('string(//*[@id="notes-guidance"])'), 'budget'), 'explicit service replaces PC hint');
    $xp = $render($path, ['service'=>'AI', 'service_type'=>'Energia'], ['service_type'=>'Consulenza acquisto']);
    $check($xp->evaluate("string($selected/@value)") === 'Consulenza acquisto', 'form draft wins after validation');
    $xp = $render($path, ['service'=>'GM', 'service_type'=>['invalid']]);
    $check($xp->evaluate("string($selected/@value)") === 'Consulenza acquisto', 'invalid override ignored');
    $xp = $render($path, Campaigns::utm('AI-SN01'));
    $check($xp->evaluate("string($selected/@value)") === 'AI Agent', 'campaign fallback');
}
$check(Appointments::location('Energia', 'negozio') === 'bisp&d, Via Pascoli 2, Piombino', 'energy office');
foreach (['AI Agent','Consulenza acquisto','Telefonia','Assistenza tecnica'] as $service) {
    $check(Appointments::location($service, 'negozio') === 'bisp&d, Piazza della Costituzione 68, Piombino', 'main shop');
}
foreach (['meet','whatsapp'] as $remote) {
    $check(Appointments::location('Energia', $remote) === ucfirst($remote), 'remote location');
}
echo "PASS $count verifiche servizi e sedi appuntamenti senza DB o rete\n";
