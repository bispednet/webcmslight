<?php
declare(strict_types=1);

use App\Core\Container;
use App\Services\Auth\CmsAccess;
use App\Services\Auth\SessionGuard;

if (PHP_SAPI !== 'cli') exit(1);
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register();

$checks = 0;
$check = static function (bool $valid, string $test) use (&$checks): void {
    if (!$valid) throw new RuntimeException("FAIL $test");
    $checks++;
};
$routes = file_get_contents(BASE_PATH . '/public/admin.php');
preg_match_all('~^\$router->(get|post)\(\'([^\']+)\'.*?\, \[\$(\w+)\]\);$~m', str_replace("\r", '', $routes), $matches, PREG_SET_ORDER);
$check(count($matches)>0 && count($matches)===substr_count($routes, '$router->get(')+substr_count($routes, '$router->post('), 'Every route must use middleware');
$shared = [
    'get'=>['/admin/dashboard','/admin/commercial','/admin/marketing','/admin/messages',
        '/admin/appointments','/admin/products','/admin/posts','/admin/media','/admin/media/list'],
    'post'=>['/admin/commercial','/admin/marketing','/admin/messages/archive/1','/admin/messages/read/1',
        '/admin/appointments/accept/1','/admin/appointments/reject/1'],
];
foreach ($matches as [, $method, $pattern, $guard]) {
    $path = str_replace('{id}', '1', $pattern);
    $expectedGuard = str_starts_with($path, '/admin/api/') ? 'apiGuard' : 'requireAdmin';
    $check($guard === $expectedGuard, "$method $path guard");
    foreach (['admin', 'commesso', 'cliente', ''] as $role) {
        $_SESSION = ['admin_id'=>1, 'user_role'=>$role];
        $allowed = $role==='admin' || ($role==='commesso' && in_array($path, $shared[$method], true));
        $check(CmsAccess::allows($path.'?page=2', $method, 'draft')===$allowed, "$method $path $role");
        if ($method==='get') $check(CmsAccess::allows($path,'HEAD')===$allowed, "HEAD $path $role");
    }
}
foreach (['', -1, 0, '1', null] as $id) {
    $_SESSION=['admin_id'=>$id,'user_role'=>'admin'];
    $check(!CmsAccess::isAdmin() && !CmsAccess::allows('/admin/settings'), 'Positive operator ID required');
}
$_SESSION=['admin_id'=>1,'user_role'=>'commesso'];
$check(!CmsAccess::allows('/admin/marketing','POST','approve'), 'Manual approval reserved');
$check(!CmsAccess::allows('/admin/commercial','POST','campaign_cost'), 'Campaign costs reserved');
$check(!CmsAccess::allows('/admin/new-module'), 'New modules reserved');
$check(!CmsAccess::allows('/admin/appointments/accept/0','POST'), 'Positive item ID required');

$password = bin2hex(random_bytes(20));
$account = ['email'=>'staff@example.invalid', 'password_hash'=>password_hash($password,PASSWORD_DEFAULT), 'password'=>'obsolete', 'role'=>'commesso'];
Container::set('config', ['auth_users'=>[$account], 'google'=>['admin_emails'=>['Test@example.invalid']]]);
$check(SessionGuard::configuredAccount('staff@example.invalid')===$account, 'Explicit account');
$check(SessionGuard::configuredPassword($account,$password), 'Hashed credential');
$check(!SessionGuard::configuredPassword($account,'obsolete'), 'Hash takes precedence');
$check(!SessionGuard::configuredPassword([],''), 'Reject empty credential');
$check(SessionGuard::configuredPassword(['password'=>$password],$password), 'Existing credentials still work');
$check(SessionGuard::googleAdmin('test@example.invalid') && !SessionGuard::googleAdmin(''), 'Google role');
echo 'PASS '.count($matches)." CMS routes, $checks checks, no database or network\n";
