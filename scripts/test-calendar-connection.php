<?php
declare(strict_types=1);

use App\Core\Container;
use App\Services\Calendar\CalendarConnection;
use App\Services\Calendar\GoogleCalendarClient;

if (PHP_SAPI !== 'cli') exit(1);
define('BISPED_SKIP_DB_BOOTSTRAP', true);
require dirname(__DIR__) . '/app/bootstrap.php';
if (config('app.env') !== 'local') exit(2);
$dir = BASE_PATH . '/.local/test-calendar-' . bin2hex(random_bytes(12));
$file = $dir . '/primary.bin';
$connection = new CalendarConnection($dir);
$passed = 0;
function verifyCalendar(bool $ok, string $test): void
{
    global $passed;
    if (!$ok) throw new RuntimeException($test);
    $passed++;
}

$account = 'admin@example.invalid';
$settings = [
    'app' => ['env' => 'production', 'key' => bin2hex(random_bytes(32))],
    'calendar' => ['enabled' => true],
    'google' => ['client_id' => 'local-client', 'client_secret' => bin2hex(random_bytes(16)),
        'redirect_uri' => 'https://example.invalid/auth/google/callback', 'admin_emails' => [$account]],
];
$scope = 'https://www.googleapis.com/auth/calendar.events.owned';
$response = ['refresh_token' => bin2hex(random_bytes(32)), 'scope' => 'openid email ' . $scope];
$_SESSION = ['google_oauth_state' => 'independent'];
try {
    verifyCalendar(!$connection->canConnect(), 'active only in production');
    Container::set('config', $settings);
    verifyCalendar(!$connection->canConnect(), 'anonymous');
    $_SESSION += ['user_email' => $account, 'user_role' => 'commesso', 'admin_id' => 1];
    verifyCalendar(!$connection->canConnect(), 'staff');
    $_SESSION['user_role'] = 'admin';
    $_SESSION['user_email'] = 'second@example.invalid';
    verifyCalendar(!$connection->canConnect(), 'wrong identity');
    $_SESSION['user_email'] = $account;
    verifyCalendar($connection->canConnect(), 'admin');
    $authorize = static function () use ($connection): array {
        parse_str(parse_url($connection->authorize(), PHP_URL_QUERY), $params);
        return $params;
    };
    $query = $authorize();
    verifyCalendar($query['scope'] === 'openid email ' . $scope && $query['access_type'] === 'offline'
        && str_starts_with($query['state'], 'cal.'), 'request');
    verifyCalendar(!$connection->consume('cal.invalid') && !$connection->consume($query['state']), 'invalid state');
    $state = $authorize()['state'];
    $_SESSION['calendar_authorization']['expires'] = time() - 1;
    verifyCalendar(!$connection->consume($state), 'expired');
    $state = $authorize()['state'];
    $_SESSION['admin_id'] = 2;
    verifyCalendar(!$connection->consume($state), 'different session owner');
    $state = $authorize()['state'];
    verifyCalendar($connection->consume($state) && !$connection->consume($state), 'one use');
    verifyCalendar($_SESSION['google_oauth_state'] === 'independent', 'login state untouched');
    foreach ([['other@example.invalid', $response], [$account, ['scope'=>'email'] + $response],
        [$account, ['refresh_token'=>''] + $response]] as [$identity, $token]) {
        try {
            $connection->save($identity, $token);
            throw new RuntimeException('Invalid token accepted');
        } catch (DomainException) {
            verifyCalendar(!file_exists($file), 'no invalid writes');
        }
    }
    $connection->save($account, $response);
    $content = file_get_contents($file);
    verifyCalendar(!str_contains($content, $response['refresh_token']), 'no plaintext');
    verifyCalendar($connection->refreshToken() === $response['refresh_token'], 'round trip');
    $response['refresh_token'] = bin2hex(random_bytes(32));
    $connection->save($account, $response);
    verifyCalendar($connection->refreshToken() === $response['refresh_token'], 'rotation');
    $settings['google']['client_id'] = 'another-client';
    Container::set('config', $settings);
    verifyCalendar($connection->refreshToken() === '', 'bound to client');
    $settings['google']['client_id'] = 'local-client';
    Container::set('config', $settings);
    file_put_contents($file, $content . 'x');
    verifyCalendar($connection->refreshToken() === '', 'damaged file');
    $settings['calendar']['google_refresh_token'] = $response['refresh_token'];
    Container::set('config', $settings);
    verifyCalendar(!$connection->canConnect() && GoogleCalendarClient::configuredClient()->isConfigured(), 'explicit config wins');
    echo "Calendar OAuth: {$passed} PASS\n";
} finally {
    if (is_file($file)) unlink($file);
    if (is_dir($dir)) rmdir($dir);
}
