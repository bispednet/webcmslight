<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\Repairs\SmartAssistTracking;
use App\Services\Security\Csrf;

final class RepairTrackingController extends Controller
{
    private const FORM_TTL = 600;
    private const DISPLAY_TTL = 120;

    public function __construct(private ?SmartAssistTracking $tracking = null) {}

    public function show(): void
    {
        $nonce = base64_encode(random_bytes(18));
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store, private, max-age=0');
        header('Pragma: no-cache');
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet');
        header('X-Frame-Options: DENY');
        header("Content-Security-Policy: default-src 'none'; style-src 'self' 'nonce-{$nonce}'; script-src 'nonce-{$nonce}'; img-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
        $uri = $_SERVER['REQUEST_URI'] ?? '/riparazioni';
        $en = str_starts_with($uri, '/en/');
        $path = $en ? '/en/repairs' : '/riparazioni';
        if (str_contains($uri, '?')) {
            header('Location: ' . $path, true, 303);
            return;
        }

        $service = $this->tracking ?? new SmartAssistTracking(
            (array)config('smartassist.tracking', []),
            (string)config('app.key', ''),
            BASE_PATH . '/storage/logs/repair-attempts.json'
        );
        $available = $service->available();
        $result = ['result'=>$available ? 'form' : 'offline'];
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $available) {
            $input = static fn(string $name): string => is_string($_POST[$name] ?? null) ? trim($_POST[$name]) : '';
            $token = $input('csrf_token');
            $form = $_SESSION['repair_forms'][$token] ?? [];
            unset($_SESSION['repair_forms'][$token]);
            if (($form['expires'] ?? 0) <= time() || !Csrf::verify($token)) {
                $result = ['result'=>'expired'];
                http_response_code(403);
            } else {
                // A first lookup never submits a phone number. Only offer it on a generic failed lookup.
                $result = $service->lookup($input('code'), !empty($form['phone']) ? $input('phone') : '', $_SERVER['REMOTE_ADDR'] ?? '');
                if ($result['result'] === 'limited') {
                    header('Retry-After: ' . SmartAssistTracking::WINDOW);
                    http_response_code(429);
                } elseif ($result['result'] === 'unavailable') {
                    http_response_code(503);
                }
            }
        }

        $showForm = $available && in_array($result['result'], ['form','expired','invalid'], true);
        $showPhone = $result['result'] === 'invalid';
        if ($showForm) {
            $csrf = Csrf::token();
            $forms = array_filter($_SESSION['repair_forms'] ?? [], static fn(array $f): bool => $f['expires'] > time());
            $forms[$csrf] = ['expires'=>time() + self::FORM_TTL, 'phone'=>$showPhone];
            $_SESSION['repair_forms'] = array_slice($forms, -6, null, true);
        }
        $ttl = self::DISPLAY_TTL;
        require BASE_PATH . '/app/Views/public/repair-tracking.php';
    }
}
