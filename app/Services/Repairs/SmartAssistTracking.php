<?php
declare(strict_types=1);

namespace App\Services\Repairs;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/** Public status only. The Store and its operator credentials remain outside this application. */
final class SmartAssistTracking
{
    private const MAX_BYTES = 16384;
    private const ATTEMPTS = 6;
    public const WINDOW = 600;
    private const STATES = [100, 200, 300, 400, 450, 500, 600, 700, 900];

    /** @param ?Closure(array):array{0:int,1:string} $transport Offline test double. */
    public function __construct(
        private array $options,
        private string $key,
        private string $limitFile,
        private ?Closure $transport = null,
    ) {}

    public function available(): bool
    {
        $url = $this->options['endpoint'] ?? '';
        if (($this->options['enabled'] ?? false) !== true || strlen($this->key) < 32
            || (!$this->transport && !function_exists('curl_init')) || !is_string($url)
            || !preg_match('~\Ahttps://([a-z0-9.-]+\.[a-z]{2,63})/smartassist/api/track\z~', $url, $parts)
            || !filter_var($parts[1], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || preg_match('/\.(?:internal|localhost|local|lan|home|localdomain)$/', $parts[1])) return false;
        $id = $this->options['access_client_id'] ?? '';
        $secret = $this->options['access_client_secret'] ?? '';
        return is_string($id) && is_string($secret) && (($id === '' && $secret === '')
            || (preg_match('/\A[!-~]{1,256}\z/', $id) && preg_match('/\A[!-~]{1,512}\z/', $secret)));
    }

    /** @return array{result:string,state?:int,created?:?string,updated?:?string} */
    public function lookup(string $code, string $phone, string $ip): array
    {
        $offline = ['result'=>'unavailable'];
        $invalid = ['result'=>'invalid'];
        if (!$this->available()) return $offline;
        try {
            if (!$this->allow($ip)) return ['result'=>'limited'];
            $code = trim($code);
            if (!preg_match('/\A[A-Za-z0-9._\/+-]{6,100}\z/', $code)) return $invalid;
            $request = ['code'=>$code];
            // Imported receipts can look like new aliases. Only the Store can distinguish them.
            if ($phone !== '' && !preg_match('/\ABTR-[A-Za-z0-9_-]{43}\z/', $code)) {
                if (!preg_match('/\A\+?[0-9 ()-]{8,28}\z/', $phone)) return $invalid;
                $digits = preg_replace('/\D/', '', $phone);
                if (strlen($digits) < 8 || strlen($digits) > 18) return $invalid;
                $request['phone'] = $digits;
            }
            [$status, $body] = $this->transport ? ($this->transport)($request) : $this->send($request);
            if ($status === 429) return ['result'=>'limited'];
            if (in_array($status, [400, 404, 422], true)) return $invalid;
            if ($status !== 200 || !is_string($body) || strlen($body) > self::MAX_BYTES) return $offline;
            $response = json_decode($body, true, 12, JSON_THROW_ON_ERROR);
            $returned = $response['tracking_code'] ?? null;
            if (!is_string($returned) || !in_array($response['state_id'] ?? null, self::STATES, true)) return $offline;
            $alias = preg_match('/\A[A-HJ-NP-Z2-9]{15}\z/i', $code);
            if (!hash_equals($code, $returned) && !($alias && hash_equals(strtoupper($code), strtoupper($returned)))) return $offline;
            // Do not forward the service's free text, identifiers, device, amounts or contact data.
            return ['result'=>'ok', 'state'=>$response['state_id'],
                'created'=>self::day($response['created_at'] ?? null), 'updated'=>self::day($response['updated_at'] ?? null)];
        } catch (Throwable) {
            return $offline;
        }
    }

    private static function day(mixed $value): ?string
    {
        if (!is_string($value) || !preg_match('/\A\d{4}-\d\d-\d\d(?:[ T]\d\d:\d\d:\d\d(?:\.\d{1,9})?(?:Z|[+-]\d\d:\d\d)?)?\z/', $value)) return null;
        try {
            $rome = new DateTimeZone('Europe/Rome');
            $date = new DateTimeImmutable($value, $rome);
            if (DateTimeImmutable::getLastErrors() !== false) return null;
            return $date->setTimezone($rome)->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }

    /** Shared sliding window, including anonymous users switching sessions. No raw address or request body on disk. */
    private function allow(string $ip): bool
    {
        $binary = @inet_pton($ip);
        if ($binary === false) return false;
        $bucket = hash_hmac('sha256', 'repairs:' . $binary, $this->key);
        $fp = @fopen($this->limitFile, 'c+b');
        if (!$fp) throw new \RuntimeException('Rate limit unavailable');
        try {
            if (!flock($fp, LOCK_EX)) throw new \RuntimeException('Rate limit unavailable');
            $now = time();
            $raw = stream_get_contents($fp, 262145);
            if ($raw === false || strlen($raw) > 262144) throw new \RuntimeException('Rate limit unavailable');
            $records = $raw === '' ? [] : json_decode($raw, true, 4, JSON_THROW_ON_ERROR);
            if (!is_array($records)) throw new \RuntimeException('Rate limit unavailable');
            foreach ($records as $key=>$hits) {
                $active = array_filter($hits, static fn(int $at): bool => $at > $now - self::WINDOW);
                if ($active) $records[$key] = array_values($active);
                else unset($records[$key]);
            }
            if (count($records[$bucket] ?? []) >= self::ATTEMPTS || (!isset($records[$bucket]) && count($records) >= 1024)) return false;
            $records[$bucket][] = $now;
            $json = json_encode($records, JSON_THROW_ON_ERROR);
            if (!rewind($fp) || !ftruncate($fp, 0) || fwrite($fp, $json) !== strlen($json) || !fflush($fp)) {
                throw new \RuntimeException('Rate limit unavailable');
            }
            return true;
        } finally {
            fclose($fp);
        }
    }

    /** @return array{0:int,1:string} */
    private function send(array $payload): array
    {
        $url = $this->options['endpoint'];
        $host = parse_url($url, PHP_URL_HOST);
        // Keep TLS hostname verification while binding this one transfer to a checked public address.
        $addresses = @gethostbynamel($host);
        if (!$addresses) return [0, ''];
        foreach ($addresses as $address) {
            if (!filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)) return [0, ''];
        }
        $headers = ['Content-Type: application/json', 'Accept: application/json', 'Cache-Control: no-store'];
        if (($this->options['access_client_id'] ?? '') !== '') {
            $headers[] = 'CF-Access-Client-Id: ' . $this->options['access_client_id'];
            $headers[] = 'CF-Access-Client-Secret: ' . $this->options['access_client_secret'];
        }
        $body = '';
        $ch = curl_init($url);
        if (!$ch || !curl_setopt_array($ch, [
            CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>json_encode($payload, JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER=>$headers, CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS, CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_MAXREDIRS=>0, CURLOPT_SSL_VERIFYPEER=>true, CURLOPT_SSL_VERIFYHOST=>2,
            CURLOPT_RESOLVE=>[$host . ':443:' . $addresses[0]], CURLOPT_PROXY=>'',
            CURLOPT_CONNECTTIMEOUT_MS=>1800, CURLOPT_TIMEOUT_MS=>5000, CURLOPT_NOSIGNAL=>true,
            CURLOPT_WRITEFUNCTION=>static function ($handle, string $chunk) use (&$body): int {
                if (strlen($body) + strlen($chunk) > self::MAX_BYTES) return 0;
                $body .= $chunk;
                return strlen($chunk);
            },
        ])) return [0, ''];
        if (curl_exec($ch) === false) return [0, ''];
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if ($status === 200 && !preg_match('~^application/json(?:\s*;|$)~i', (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE))) return [0, ''];
        return [$status, $body];
    }
}
