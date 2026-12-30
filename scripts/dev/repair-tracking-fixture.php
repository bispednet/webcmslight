<?php
declare(strict_types=1);

use App\Controllers\RepairTrackingController;
use App\Services\Repairs\SmartAssistTracking;

// Router for smoke-repair-tracking.mjs. Never use the site's private configuration or customer data.
$run = getenv('REPAIR_HTTP_FIXTURE') ?: '';
if (PHP_SAPI !== 'cli-server' || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1'
    || !preg_match('/\Arepair-http-[0-9a-f]{12}\z/', $run)) {
    http_response_code(404);
    exit;
}
$path = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
if (in_array($path, ['/assets/css/aiuto.css', '/media/bisped/bisped_logo.png', '/favicon.ico'], true)) return false;
if (!in_array($path, ['/riparazioni', '/en/repairs'], true)) {
    http_response_code(404);
    exit;
}

define('BASE_PATH', dirname(__DIR__, 2));
require BASE_PATH . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register();
$directory = BASE_PATH . '/.local/' . $run;
session_save_path($directory);
session_name('repair_smoke');
session_start(['cookie_httponly'=>true, 'cookie_samesite'=>'Lax']);
$transport = static function (array $request): array {
    $code = $request['code'];
    $state = match ($code) {
        'ABCDE23456FGH78' => 400,
        'OLD-TEST-2026' => ($request['phone'] ?? '') === '5550001234' ? 600 : 0,
        'BROKEN-TEST' => -1,
        default => 0,
    };
    if ($state === 0) return [404, '{}'];
    if ($state < 0) return [503, 'PRIVATE-UPSTREAM'];
    return [200, json_encode([
        'tracking_code'=>$code, 'state_id'=>$state, 'created_at'=>'2026-03-30 20:30:00.123456789',
        'updated_at'=>'2026-04-04T22:30:00.100Z', 'model'=>'PRIVATE-MODEL', 'serial'=>'PRIVATE-ID',
    ], JSON_THROW_ON_ERROR)];
};
$service = new SmartAssistTracking(
    ['enabled'=>true, 'endpoint'=>'https://tracking.example.org/smartassist/api/track'],
    hash('sha256', $run), $directory . '/attempts.json', $transport
);
(new RepairTrackingController($service))->show();
