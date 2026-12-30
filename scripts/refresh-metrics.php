<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/app/bootstrap.php';
$db=App\Core\Database::connection();
$rows=(new App\Services\Analytics\ProductMetricsService($db))->refreshWindow();
$expired=$db->exec('DELETE FROM pc_quote_snapshots WHERE expires_at<UTC_TIMESTAMP()-INTERVAL 1 DAY');
echo json_encode(['refreshed'=>$rows,'expired_quote_previews'=>$expired], JSON_THROW_ON_ERROR).PHP_EOL;
