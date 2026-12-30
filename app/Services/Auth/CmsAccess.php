<?php
declare(strict_types=1);

namespace App\Services\Auth;

/** Shared by the CMS middleware and views, after SessionGuard has verified the operator. */
final class CmsAccess
{
    private const STAFF_PAGES = [
        '/admin/dashboard', '/admin/commercial', '/admin/marketing',
        '/admin/messages', '/admin/appointments', '/admin/products',
        '/admin/posts', '/admin/media', '/admin/media/list',
    ];

    public static function isAdmin(): bool
    {
        return self::operator() && ($_SESSION['user_role'] ?? '') === 'admin';
    }

    private static function operator(): bool
    {
        return is_int($_SESSION['admin_id'] ?? null) && $_SESSION['admin_id'] > 0;
    }

    public static function allows(string $path, string $method = 'GET', ?string $action = null): bool
    {
        $path = explode('?', $path, 2)[0];
        $method = strtoupper($method);
        if (!str_starts_with($path, '/admin/') || !in_array($method, ['GET','HEAD','POST'], true)) return false;
        if (self::isAdmin()) return true;
        if (!self::operator() || ($_SESSION['user_role'] ?? '') !== 'commesso') return false;
        if ($method !== 'POST') return in_array($path, self::STAFF_PAGES, true);
        return match ($path) {
            '/admin/commercial' => $action !== 'campaign_cost',
            '/admin/marketing' => $action === 'draft',
            default => preg_match('~\A/admin/(?:messages/(?:read|archive)|appointments/(?:accept|reject))/[1-9][0-9]*\z~', $path) === 1,
        };
    }
}
