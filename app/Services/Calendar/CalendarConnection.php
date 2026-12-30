<?php
declare(strict_types=1);

namespace App\Services\Calendar;

final class CalendarConnection
{
    private const SCOPE = 'https://www.googleapis.com/auth/calendar.events.owned';
    private const SESSION_KEY = 'calendar_authorization';
    private readonly string $directory;

    public function __construct(?string $directory = null)
    {
        $this->directory = $directory ?? dirname(BASE_PATH) . '/.bisped-calendar';
    }

    private function enabled(): bool
    {
        return config('app.env') === 'production' && config('calendar.enabled', true)
            && config('calendar.calendar_id', 'primary') === 'primary'
            && trim((string)config('calendar.google_refresh_token', '')) === ''
            && strlen((string)config('app.key')) >= 32
            && !empty(config('google.client_id')) && !empty(config('google.client_secret'))
            && extension_loaded('openssl');
    }

    public function canConnect(): bool
    {
        $email = strtolower((string)($_SESSION['user_email'] ?? ''));
        $uri = (string)config('google.redirect_uri');
        return $this->enabled() && ($_SESSION['user_role'] ?? '') === 'admin'
            && (int)($_SESSION['admin_id'] ?? 0) > 0 && filter_var($email, FILTER_VALIDATE_EMAIL)
            && in_array($email, array_map('strtolower', (array)config('google.admin_emails', [])), true)
            && parse_url($uri, PHP_URL_SCHEME) === 'https' && parse_url($uri, PHP_URL_PATH) === '/auth/google/callback';
    }

    public function authorize(): string
    {
        if (!$this->canConnect()) {
            throw new \DomainException('Account non abilitato.');
        }
        $state = 'cal.' . bin2hex(random_bytes(32));
        $_SESSION[self::SESSION_KEY] = [
            'state' => $state,
            'expires' => time() + 600,
            'admin' => $_SESSION['admin_id'],
            'email' => $_SESSION['user_email'],
        ];
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => config('google.client_id'),
            'redirect_uri' => config('google.redirect_uri'),
            'response_type' => 'code',
            'scope' => 'openid email ' . self::SCOPE,
            'login_hint' => $_SESSION['user_email'],
            'access_type' => 'offline',
            'prompt' => 'select_account consent',
            'state' => $state,
        ]);
    }

    public function consume(string $state): bool
    {
        $request = $_SESSION[self::SESSION_KEY] ?? [];
        unset($_SESSION[self::SESSION_KEY]);
        return $this->canConnect() && ($request['expires'] ?? 0) >= time()
            && $request['admin'] === $_SESSION['admin_id'] && $request['email'] === $_SESSION['user_email']
            && hash_equals($request['state'], $state);
    }

    private function key(): string
    {
        return hash_hkdf('sha256', (string)config('app.key'), 32, 'bisped-calendar-v1');
    }

    private function context(): string
    {
        return config('google.client_id') . '|primary|' . implode(',', (array)config('google.admin_emails', []));
    }

    public function save(string $verifiedEmail, array $response): void
    {
        $token = trim((string)($response['refresh_token'] ?? ''));
        if (!$this->canConnect() || strtolower($verifiedEmail) !== strtolower($_SESSION['user_email'])
            || !in_array(self::SCOPE, explode(' ', (string)($response['scope'] ?? '')), true) || $token === '') {
            throw new \DomainException('Verifica account o consenso Calendar.');
        }
        $iv = random_bytes(12);
        $cipher = openssl_encrypt($token, 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, $iv, $tag, $this->context());
        if ($cipher === false || strlen($tag) !== 16) {
            throw new \RuntimeException('Cifratura non disponibile.');
        }
        $path = $this->directory;
        if (is_link($path) || (!is_dir($path) && !@mkdir($path, 0700) && !is_dir($path))) {
            throw new \RuntimeException('Cartella privata non disponibile.');
        }
        $data = $iv . $tag . $cipher;
        $temp = $path . '/' . bin2hex(random_bytes(16)) . '.tmp';
        try {
            if (file_put_contents($temp, $data, LOCK_EX) !== strlen($data)
                || !chmod($temp, 0600) || !rename($temp, $path . '/primary.bin')) {
                throw new \RuntimeException('Impossibile salvare il collegamento.');
            }
        } finally {
            if (is_file($temp)) {
                @unlink($temp);
            }
        }
    }

    public function refreshToken(): string
    {
        $file = $this->directory . '/primary.bin';
        if (!$this->enabled() || !is_file($file) || is_link($file)) {
            return '';
        }
        $data = (string)@file_get_contents($file);
        if (strlen($data) <= 28) {
            return '';
        }
        return (string)openssl_decrypt(substr($data, 28), 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA,
            substr($data, 0, 12), substr($data, 12, 16), $this->context());
    }
}
