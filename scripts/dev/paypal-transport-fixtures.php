<?php
declare(strict_types=1);

namespace App\Services\Payments {
    // Replace only the endpoint, leaving serialization, HTTP and response handling in the client.
    function fixtureEndpoint(string $url): string
    {
        if (!preg_match('~^https://api-m\.sandbox\.paypal\.com(/v1/oauth2/token|/v2/checkout/orders(?:/[A-Z0-9-]+(?:/capture)?)?)$~D', $url, $parts)) {
            throw new \LogicException('Unexpected endpoint.');
        }
        return 'http://127.0.0.1:' . PAYPAL_LAB_PORT . '/' . $GLOBALS['scenario'] . $parts[1];
    }

    function curl_init(string $url): \CurlHandle
    {
        $ch = \curl_init(fixtureEndpoint($url));
        curl_setopt_array($ch, [CURLOPT_PROXY => '', CURLOPT_PROTOCOLS => CURLPROTO_HTTP, CURLOPT_CONNECTTIMEOUT => 2]);
        return $ch;
    }

    function fopen(string $url, string $mode, bool $includePath, mixed $context): mixed
    {
        return \fopen(fixtureEndpoint($url), $mode, $includePath, $context);
    }
}

namespace {
    use App\Services\Payments\CaptureLedger;
    use App\Services\Payments\PayPalClient;

    if (PHP_SAPI !== 'cli' || $argc !== 3 || !ctype_digit($argv[1])
        || (int)$argv[1] < 1024 || (int)$argv[1] > 65535
        || $argv[2] !== (extension_loaded('curl') ? 'curl' : 'stream')) {
        exit(2);
    }
    define('PAYPAL_LAB_PORT', (int)$argv[1]);
    define('BASE_PATH', dirname(__DIR__, 2));
    require BASE_PATH . '/app/Core/Autoloader.php';
    App\Core\Autoloader::register();
    if (in_array('https', stream_get_wrappers(), true)) {
        stream_wrapper_unregister('https');
    }
    function config(string $key, mixed $default = null): mixed
    {
        return $key === 'paypal' ? [
            'client_id' => 'fixture-id', 'client_secret' => 'fixture-secret',
            'environment' => 'sandbox', 'currency' => 'eur', 'brand_name' => 'Negozio test',
            'payee_email' => 'shop@example.invalid',
        ] : $default;
    }
    function check(bool $ok, string $name): void
    {
        if (!$ok) {
            fwrite(STDERR, "FAIL {$name}\n");
            exit(1);
        }
        echo "PASS {$name}\n";
    }
    function rejected(callable $run, string $message): bool
    {
        try {
            $run();
        } catch (RuntimeException $error) {
            return str_contains($error->getMessage(), $message);
        }
        return false;
    }

    $client = new PayPalClient();
    check($client->publicConfig() === ['configured'=>true, 'client_id'=>'fixture-id',
        'currency'=>'EUR', 'environment'=>'sandbox'], 'Configurazione pubblica senza segreto');
    $product = ['name'=>'Unità portatile 🛠️', 'sku'=>'TEST-001'];
    $id = str_repeat('a', 32);
    $create = static fn() => $client->createOrder($product, '17.90', 'shipping', $id);
    $scenario = 'normal';
    $created = $create();
    check($created['id'] === 'TEST-SHIPPING' && $create() === $created, 'Creazione con spedizione, doppia richiesta idempotente');
    $local = ['public_id'=>$id, 'paypal_order_id'=>$created['id'], 'amount'=>'17.90', 'currency'=>'EUR'];
    $decision = static fn(array $response) => CaptureLedger::decision($local, $response);
    $lookup = static fn() => $client->lookupOrder($created['id']);
    check($decision($lookup()) === 'approved', 'Lettura ordine approvato');
    check($decision($client->captureOrder($created['id'])) === 'completed', 'Incasso completato');
    check($decision($lookup()) === 'completed', 'Lettura incasso e riconciliazione');
    $pickup = $client->createOrder(['name'=>str_repeat('à', 160)], '17.90', 'pickup', str_repeat('b', 32));
    check($pickup['id'] === 'TEST-PICKUP', 'Ritiro senza spedizione e nome troncato');
    $scenario = 'lost';
    check(rejected(static fn() => $client->captureOrder($pickup['id']), 'PayPal request failed'),
        'Risposta persa dopo incasso');
    $pickupOrder = array_replace($local, ['paypal_order_id'=>$pickup['id'], 'public_id'=>str_repeat('b', 32)]);
    check(CaptureLedger::decision($pickupOrder, $client->lookupOrder($pickup['id'])) === 'completed',
        'Riconciliazione dopo risposta persa, senza nuovo incasso');
    foreach (['pending'=>'approved', 'amount'=>'reconcile', 'currency'=>'reconcile',
        'reference'=>'reconcile', 'void'=>'cancelled'] as $scenario => $expected) {
        check($decision($lookup()) === $expected, 'Risposta ordine · ' . $scenario);
    }
    foreach (['auth'=>'HTTP 401', 'empty'=>'invalid response', 'token'=>'invalid response', 'malformed'=>'HTTP 200',
        'validation'=>'issue=TEST_ONLY', 'busy'=>'HTTP 429', 'unavailable'=>'HTTP 503', 'redirect'=>'HTTP 302'] as $scenario => $message) {
        check(rejected($lookup, $message), 'Errore gestito · ' . $scenario);
    }
    $scenario = 'invalid';
    check(rejected(static fn() => $client->captureOrder(''), 'Invalid PayPal order id')
        && rejected(static fn() => $client->lookupOrder('bad'), 'Invalid PayPal order id'),
        'Riferimenti non validi fermati prima del trasporto');
}
