<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Services\Auth\CmsAccess;
use App\Services\Auth\SessionGuard;
use App\Services\Security\Csrf;
use Closure;

final class RequireAdmin
{
    public function __invoke(array $params, Closure $next): mixed
    {
        $guard = new SessionGuard();
        if (!$guard->check()) {
            header('Location: /login');
            return null;
        }

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $action = $_POST['action'] ?? null;
        if (!CmsAccess::allows($_SERVER['REQUEST_URI'] ?? '', $method, is_string($action) ? $action : null)) {
            http_response_code(403);
            echo 'Sezione riservata. <a href="/admin/dashboard">Torna al pannello</a>';
            return null;
        }
        if (strtoupper($method) === 'POST' && !Csrf::valid($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'Modulo scaduto. Ricarica la pagina e riprova.';
            return null;
        }
        return $next($params);
    }
}
