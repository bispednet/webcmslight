<?php
declare(strict_types=1);

namespace App\Services\Contact;

use App\Services\Security\Csrf;
use App\Services\Security\SpamGuard;
use App\Support\I18n;
use App\Support\Session;

final class PublicForm
{
    public static function text(string $it, string $en): string
    {
        return I18n::currentLocale() === 'en' ? $en : $it;
    }

    public static function input(string $key): string
    {
        return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    }

    public static function key(string $kind): string
    {
        return hash('sha256', $kind . ':' . self::input('csrf_token'));
    }

    // Only an exact replay of a successful request in the same session receives its receipt.
    public static function receipt(string $kind): ?string
    {
        Session::ensureStarted();
        $row = $_SESSION['form_receipts'][self::key($kind)] ?? null;
        return $row && hash_equals($row[0], hash('sha256', serialize($_POST))) ? $row[1] : null;
    }

    public static function completed(string $kind, string $message): void
    {
        $_SESSION['form_receipts'][self::key($kind)] = [hash('sha256', serialize($_POST)), $message];
        $_SESSION['form_receipts'] = array_slice($_SESSION['form_receipts'], -12, null, true);
        $_SESSION['last_' . $kind . '_submit'] = time();
        unset($_SESSION['form_drafts'][$kind]);
    }

    public static function check(string $kind): ?string
    {
        if (!Csrf::verify(self::input('csrf_token'))) {
            return self::text('Sessione scaduta. Riprova.', 'Session expired. Please try again.');
        }
        $post = array_filter($_POST, 'is_string');
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $check = SpamGuard::check($post, $ip);
        if (!$check['ok']) {
            SpamGuard::logBlocked($kind, $check['reason'], $ip, []);
            return self::text(
                'Invio non riuscito. Attendi qualche secondo e riprova oppure chiamaci allo 0565 31136.',
                'We could not save your request. Please try again in a few seconds or call +39 0565 31136.'
            );
        }
        if (time() - (int)($_SESSION['last_' . $kind . '_submit'] ?? 0) < 45) {
            return self::text('Attendi 45 secondi prima di inviare una nuova richiesta.', 'Wait 45 seconds before submitting another request.');
        }
        return null;
    }

    public static function remember(string $kind, array $fields): void
    {
        $draft = [];
        foreach ($fields as $field) {
            $draft[$field] = mb_substr(self::input($field), 0, 4096);
        }
        $_SESSION['form_drafts'][$kind] = [time(), $draft];
    }

    public static function draft(string $kind): array
    {
        [$at, $draft] = $_SESSION['form_drafts'][$kind] ?? [0, []];
        unset($_SESSION['form_drafts'][$kind]);
        return $at + 1200 >= time() ? $draft : [];
    }

    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
