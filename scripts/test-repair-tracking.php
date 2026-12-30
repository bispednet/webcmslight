<?php
declare(strict_types=1);

use App\Controllers\RepairTrackingController;
use App\Services\Repairs\SmartAssistTracking;

if (PHP_SAPI !== 'cli') exit(1);
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register();

// No .env.php, DB, external services or real customer records are used.
$directory = BASE_PATH . '/storage/repair-test-' . bin2hex(random_bytes(6));
if (!mkdir($directory, 0700)) throw new RuntimeException('Cannot create test folder');
$file = $directory . '/limits.json';
session_save_path($directory);
session_start(['use_cookies'=>false]);
$session = $directory . '/sess_' . session_id();
$tests = 0;
$check = static function (bool $ok, string $test) use (&$tests): void {
    if (!$ok) throw new RuntimeException('FAIL ' . $test);
    $tests++;
};
$key = bin2hex(random_bytes(32));
$config = ['enabled'=>true, 'endpoint'=>'https://tracking.example.org/smartassist/api/track'];
$requests = [];
$fixture = [
    'state_id'=>400, 'created_at'=>'2026-03-30 20:30:00.123456789', 'updated_at'=>'2026-04-04T22:30:00.100Z',
    'state_name'=>'PRIVATE-STATE', 'model'=>'PRIVATE-MODEL', 'defect'=>'PRIVATE-NOTES', 'serial'=>'PRIVATE-ID',
    'total_amount'=>9876.54, 'mobile'=>'5550001234',
];
$status = 200;
$body = null;
$transport = static function (array $request) use (&$requests, &$fixture, &$status, &$body): array {
    $requests[] = $request;
    return [$status, $body ?? json_encode($fixture + ['tracking_code'=>$request['code']], JSON_THROW_ON_ERROR)];
};
$new = static fn(array $overrides = []) => new SmartAssistTracking(array_replace($config, $overrides), $key, $file, $transport);
$service = $new();
$code = 'ABCDE23456FGH78';
$page = static function (SmartAssistTracking $source, string $url, ?array $post=null, string $ip='192.0.2.1'): array {
    $_SERVER['REQUEST_METHOD'] = $post === null ? 'GET' : 'POST';
    $_SERVER['REQUEST_URI'] = $url;
    $_SERVER['REMOTE_ADDR'] = $ip;
    $_POST = $post ?? [];
    http_response_code(200);
    ob_start();
    try {
        (new RepairTrackingController($source))->show();
        $html = ob_get_contents();
    } finally {
        ob_end_clean();
    }
    preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $html, $token);
    return [$html, $token[1] ?? '', http_response_code()];
};

try {
    foreach (['http://tracking.example.org/smartassist/api/track', 'https://127.0.0.1/smartassist/api/track',
        'https://localhost/smartassist/api/track', 'https://server.lan/smartassist/api/track',
        'https://user@tracking.example.org/smartassist/api/track', 'https://tracking.example.org/smartassist/api/track?code=x',
        'https://tracking.example.org/smartassist/api/repairs'] as $url) {
        $check(!$new(['endpoint'=>$url])->available(), 'Origine o percorso non autorizzato');
    }
    $check(!$new(['access_client_id'=>'incomplete'])->available(), 'Configurazione Access incompleta');
    foreach (['/riparazioni'=>'it', '/en/repairs'=>'en'] as $url=>$locale) {
        [$offline] = $page($new(['enabled'=>false]), $url);
        $check(str_contains($offline, 'lang="' . $locale . '"') && str_contains($offline, 'tel:+39056531136')
            && !str_contains($offline, '<form'), 'Contatto senza raccolta di dati se il servizio è spento');
        [$form,$csrf] = $page($service, $url);
        $check($csrf !== '' && str_contains($form, 'method="post"') && str_contains($form, 'action="' . $url . '"')
            && !str_contains($form, 'name="phone"') && !str_contains($form, '<script')
            && str_contains($form, 'noindex') && str_contains($form, 'no-referrer'), 'Modulo privato nella lingua richiesta');
    }
    [$empty,, $statusCode] = $page($service, '/riparazioni?code=' . $code);
    $check($empty === '' && $statusCode === 303 && !$requests, 'URL ripulito senza consultazione');
    [,, $statusCode] = $page($service, '/riparazioni', ['code'=>$code]);
    $check($statusCode === 403 && !$requests, 'CSRF obbligatorio');
    $_SESSION['repair_forms'][$csrf]['expires'] = time() - 1;
    [,$csrf,$statusCode] = $page($service, '/riparazioni', ['code'=>$code, 'csrf_token'=>$csrf]);
    $check($statusCode === 403 && !$requests, 'Modulo scaduto respinto');
    [$html,,$statusCode] = $page($service, '/riparazioni', ['code'=>$code, 'phone'=>'5550001234', 'csrf_token'=>$csrf]);
    $check($statusCode === 200 && str_contains($html, 'In attesa di ricambi') && str_contains($html, '30/03/2026')
        && str_contains($html, '05/04/2026') && str_contains($html, 'content="120;url=/riparazioni"'), 'Date locali e chiusura del risultato');
    $check($requests === [['code'=>$code]], 'Nessun telefono nella prima verifica');
    foreach ([$code,'5550001234','9876.54','PRIVATE-', 'tracking_code'] as $private) {
        $check(!str_contains($html . serialize($_SESSION) . file_get_contents($file), $private), 'Dati esclusi da HTML, sessione e limitatore');
    }
    [,, $statusCode] = $page($service, '/riparazioni', ['code'=>$code,'csrf_token'=>$csrf]);
    $check($statusCode === 403 && count($requests) === 1, 'CSRF monouso');
    $status = 404;
    [,$csrf] = $page($service, '/en/repairs');
    [$retry,$csrf] = $page($service, '/en/repairs', ['code'=>$code,'csrf_token'=>$csrf]);
    $check(str_contains($retry, 'name="phone"') && !str_contains($retry, $code), 'Ricevuta importata con formato alias');
    $status = 200;
    $fixture['state_id'] = 600;
    [$html] = $page($service, '/en/repairs', ['code'=>$code,'phone'=>'+39 555 000 1234','csrf_token'=>$csrf]);
    $check(str_contains($html, 'Ready for collection') && $requests[2]['phone'] === '395550001234'
        && !str_contains($html, $code), 'Vecchia ricevuta con cellulare solo sul secondo tentativo');
    $check(!str_contains(file_get_contents($file), '192.0.2.1'), 'IP mai registrato in chiaro');

    foreach ([100,200,300,400,450,500,600,700,900] as $idx=>$state) {
        $fixture['state_id'] = $state;
        [,$csrf] = $page($service, '/en/repairs');
        [$html] = $page($service, '/en/repairs', ['code'=>$code,'csrf_token'=>$csrf], '192.0.2.' . ($idx+10));
        $check(str_contains($html, 'id="status"') && !str_contains($html, 'PRIVATE-'), 'Stato consentito ' . $state);
    }
    $status = 429;
    $check($service->lookup($code, '', '192.0.2.70')['result'] === 'limited', 'Limite SmartAssist rispettato');
    foreach ([[302,'{}'],[500,'{}'],[200,'{'],[200,str_repeat('x', 17000)],
        [200,'{"state_id":600,"tracking_code":"another"}'],[200,'{"state_id":999,"tracking_code":"' . $code . '"}']] as [$status,$body]) {
        $check($service->lookup($code, '', '192.0.2.71')['result'] === 'unavailable', 'Risposta non utilizzabile respinta');
    }
    $body = null;
    $status = 200;
    $fixture['state_id'] = 100;
    for ($i=0; $i<6; $i++) {
        $check($new()->lookup($code,'','192.0.2.80')['result'] === 'ok', 'Tentativo ammesso');
    }
    $before = count($requests);
    [,$csrf] = $page($service, '/riparazioni');
    [,, $statusCode] = $page($service, '/riparazioni', ['csrf_token'=>$csrf,'code'=>$code], '192.0.2.80');
    $check($statusCode === 429 && count($requests) === $before, 'Settimo tentativo bloccato prima della chiamata');
    echo "PASS {$tests} controlli del portale riparazioni senza rete\n";
} finally {
    session_destroy();
    foreach ([$file, $session] as $temporary) if (is_file($temporary)) unlink($temporary);
    rmdir($directory);
}
