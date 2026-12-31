<?php
declare(strict_types=1);

use App\Core\Database;
use App\Services\Calendar\GoogleCalendarClient;
use App\Services\Contact\Delivery;
use App\Services\Contact\Outbox;
use App\Services\Contact\PhpMailTransport;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

if (config('app.env') !== 'production') {
    fwrite(STDERR, "Invio reale disattivato. Per le prove locali usa scripts/test-contact-outbox.php.\n");
    exit(2);
}
$startedUtc = gmdate('c');
try {
    $db = Database::connection();
    $deliver = new Delivery($db, GoogleCalendarClient::configuredClient(), PhpMailTransport::send(...));
    $stats = Outbox::process($db, $deliver);
    echo json_encode($stats + ['started_utc'=>$startedUtc, 'finished_utc'=>gmdate('c')], JSON_THROW_ON_ERROR) . PHP_EOL;
    exit($stats['failed'] || $stats['retry'] ? 2 : 0);
} catch (Throwable $e) {
    fwrite(STDERR, gmdate('c') . " Coda notifiche non disponibile. Controllare servizio e configurazione.\n");
    exit(1);
}
