<?php
declare(strict_types=1);

namespace App\Services\Auth;

use App\Core\Container;
use App\Support\AdminMode;
use App\Support\Session;

final class SessionGuard
{
    public function __construct()
    {
        Session::ensureStarted();
    }

    public function check(): bool
    {
        if (empty($_SESSION['admin_id'])) return false;
        if (!$this->active()) {
            $this->clearIdentity();
            return false;
        }
        return true;
    }

    private function active(): bool
    {
        $role = $_SESSION['user_role'] ?? '';
        $source = $_SESSION['cms_source'] ?? '';
        $wallet = AdminMode::wallet();
        $email = $_SESSION['user_email'] ?? '';
        $id = (int)($_SESSION['cms_user_id'] ?? 0);
        if (!in_array($role, ['admin', 'commesso'], true) || !$wallet || !$source || !is_string($email)) return false;
        $repository = new AdminRepository();
        if (!$repository->sessionActive((int)$_SESSION['admin_id'], session_id(), $wallet, $email)) return false;
        if ($source === 'configured') {
            $account = self::configuredAccount($email);
            return $account && ($account['role'] ?? '') === $role
                && !empty($account['password_hash'] ?? $account['password'] ?? '');
        }
        if ($source === 'password') return $repository->activeUser($id, $email, $role);
        if ($role !== 'admin') return false;
        if ($source === 'legacy') return true; // Explicit wallet entry in admins, checked above.
        if (!$repository->activeUser($id, $email, null)) return false;
        return match ($source) {
            'google' => self::googleAdmin($email),
            'evm', 'solana' => self::walletAdmin($source, $_SESSION['cms_address'] ?? ''),
            default => false,
        };
    }

    public static function configuredAccount(string $email): ?array
    {
        if ($email === '') return null;
        foreach ((array)(Container::get('config', [])['auth_users'] ?? []) as $account) {
            if (is_array($account) && strtolower(trim((string)($account['email'] ?? ''))) === $email) return $account;
        }
        return null;
    }

    public static function googleAdmin(string $email): bool
    {
        $allowed = Container::get('config', [])['google']['admin_emails'] ?? [];
        return $email !== '' && in_array($email, array_map('strtolower', (array)$allowed), true);
    }

    public static function configuredPassword(array $account, string $password): bool
    {
        if ($password === '') return false;
        if (array_key_exists('password_hash', $account)) {
            return is_string($account['password_hash']) && password_verify($password, $account['password_hash']);
        }
        return is_string($account['password'] ?? null) && hash_equals($account['password'], $password);
    }

    public static function walletAdmin(string $chain, string $address): bool
    {
        $wallet = Container::get('config', [])['wallet'] ?? [];
        if ($address === '') return false;
        if ($chain === 'solana') return in_array($address, (array)($wallet['admin_solana_addresses'] ?? []), true);
        $allowed = array_merge((array)($wallet['admin_evm_addresses'] ?? []), (array)($wallet['allowed_addresses'] ?? []));
        return $chain === 'evm' && in_array(strtolower($address), array_map('strtolower', $allowed), true);
    }

    private function clearIdentity(): void
    {
        if (!empty($_SESSION['admin_id'])) (new AdminRepository())->deleteSession(session_id());
        foreach (['admin_id', 'login_time', 'cms_source', 'cms_user_id', 'cms_address', 'admin_wallet',
            '_admin_mode_enabled', '_admin_throttle', 'user_role', 'user_name', 'user_email', 'user_avatar',
            'calendar_authorization', 'google_oauth_state', 'google_oauth_expires', 'login_nonces',
            '_csrf_token', '_flash', 'repair_forms'] as $key) unset($_SESSION[$key]);
    }

    /** Rotate on every successful identity switch, including switching back to a public account. */
    public function login(string $name, string $email, string $role, string $source, int $userId = 0, string $address = ''): void
    {
        $this->clearIdentity();
        if (headers_sent() || !session_regenerate_id(true)) throw new \RuntimeException('Sessione non disponibile.');
        if (in_array($role, ['admin', 'commesso'], true)) {
            $repository = new AdminRepository();
            $admin = match ($source) {
                'configured', 'password' => $repository->ensurePasswordAdmin($name, $email),
                'google' => $repository->ensureBridgeAdmin($name, $email, 'google:' . $email),
                'evm', 'solana' => $repository->ensureBridgeAdmin($name, null, $source . '_wallet:' . $address),
                'legacy' => $repository->findByWallet($address) ?? throw new \RuntimeException('Accesso non disponibile.'),
                default => throw new \InvalidArgumentException('Origine non riconosciuta.'),
            };
            $repository->recordSession((int)$admin['id'], session_id(), $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null, $source === 'legacy' ? 60 : 480);
            $_SESSION['admin_id'] = (int)$admin['id'];
            $_SESSION['cms_source'] = $source;
            $_SESSION['cms_user_id'] = $userId;
            $_SESSION['cms_address'] = $address;
            AdminMode::setWallet((string)$admin['wallet_address']);
            AdminMode::disable();
        }
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
        $_SESSION['user_role'] = $role;
        $_SESSION['login_time'] = time();
    }

    public function logout(): void
    {
        $this->clearIdentity();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
