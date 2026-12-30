<?php
declare(strict_types=1);

namespace App\Services\Security;

use App\Support\Session;

final class Csrf
{
    private const SESSION_KEY = '_csrf_token';
    private const MAX_TOKENS = 20;

    public static function token(): string
    {
        Session::ensureStarted();

        $token = bin2hex(random_bytes(32));
        $tokens = $_SESSION[self::SESSION_KEY] ?? [];
        if (!is_array($tokens)) {
            $tokens = $tokens ? [(string)$tokens] : [];
        }

        $tokens[] = $token;
        $_SESSION[self::SESSION_KEY] = array_slice(array_values(array_unique($tokens)), -self::MAX_TOKENS);

        return $token;
    }

    /** A middleware check must not consume the form token before the handler verifies it. */
    public static function valid(mixed $token): bool
    {
        return is_string($token) && self::matches($token, false);
    }

    public static function verify(?string $token): bool
    {
        return self::matches($token, true);
    }

    private static function matches(?string $token, bool $consume): bool
    {
        Session::ensureStarted();

        $stored = $_SESSION[self::SESSION_KEY] ?? [];
        $tokens = is_array($stored) ? $stored : ($stored ? [(string)$stored] : []);

        if (!$tokens || !$token) {
            return false;
        }

        foreach ($tokens as $index => $storedToken) {
            if (is_string($storedToken) && hash_equals($storedToken, $token)) {
                if ($consume) {
                    unset($tokens[$index]);
                    $_SESSION[self::SESSION_KEY] = array_values($tokens);
                }
                return true;
            }
        }

        return false;
    }
}
