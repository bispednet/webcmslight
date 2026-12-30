<?php
declare(strict_types=1);

use App\Core\Container;
use App\Services\Payments\CaptureLedger;
use App\Services\Payments\PayPalClient;

// Real PayPal sandbox only. The offline suite uses test-paypal-transport.mjs instead.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
ini_set('display_errors', '0');
ini_set('log_errors', '0');
ini_set('zend.exception_ignore_args', '1');
umask(0077);

function stopSandbox(string $message): never
{
    fwrite(STDERR, $message . PHP_EOL);
    exit(2);
}

function sandboxProfile(string $input): array
{
    // Permit a single JSON file directly in this checkout's ignored .local directory,
    // or in the parent .local directory when running in a nested worktree.
    $locations = ['.local' => BASE_PATH . '/.local'];
    if (basename(dirname(BASE_PATH)) === '.local') {
        $locations['..'] = dirname(BASE_PATH);
    }
    $input = str_replace('\\', '/', $input);
    $filename = basename($input);
    if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]*\.json$/D', $filename)) {
        stopSandbox('Indicare un profilo JSON nella cartella locale ignorata.');
    }
    foreach ($locations as $relative => $directory) {
        $path = $directory . '/' . $filename;
        $absolute = str_replace('\\', '/', $path);
        if (!in_array($input, [$relative . '/' . $filename, './' . $relative . '/' . $filename, $absolute], true)) {
            continue;
        }
        if (is_link($directory) || is_link($path) || !is_file($path) || filesize($path) > 16384
            || str_replace('\\', '/', (string)realpath($path)) !== $absolute) {
            break;
        }
        $json = (string)file_get_contents($path);
        $profile = json_decode(str_starts_with($json, "\xef\xbb\xbf") ? substr($json, 3) : $json, true);
        if (!is_array($profile) || ($profile['environment'] ?? null) !== 'sandbox'
            || array_diff(array_keys($profile), ['environment','client_id','client_secret'])) {
            stopSandbox('Profilo non valido. È ammesso solo PayPal sandbox.');
        }
        foreach (['client_id','client_secret'] as $field) {
            if (!is_string($profile[$field] ?? null) || !preg_match('/^[\x21-\x7e]+$/D', $profile[$field])) {
                stopSandbox('Credenziali sandbox mancanti o non valide.');
            }
        }
        return $profile;
    }
    stopSandbox('Profilo sandbox assente o fuori dalla cartella locale ignorata.');
}

function writePrivateFile(string $path, string $contents): void
{
    $file = fopen($path, 'xb');
    if (!$file || fwrite($file, $contents) !== strlen($contents) || !fflush($file)) {
        stopSandbox('Impossibile salvare lo stato privato. Verificare il conto sandbox prima di riprovare.');
    }
    fclose($file);
}

function verifySandboxOrder(array $response, array $state): string
{
    $units = $response['purchase_units'] ?? [];
    $unit = $units[0] ?? [];
    $status = $response['status'] ?? '';
    if (($response['id'] ?? '') !== $state['paypal_order_id'] || ($response['intent'] ?? '') !== 'CAPTURE'
        || !is_array($units) || count($units) !== 1 || ($unit['reference_id'] ?? '') !== $state['public_id']
        || ($unit['custom_id'] ?? '') !== $state['public_id'] || ($unit['amount']['value'] ?? '') !== '1.00'
        || ($unit['amount']['currency_code'] ?? '') !== 'EUR'
        || !in_array($status, ['CREATED','SAVED','PAYER_ACTION_REQUIRED','APPROVED','COMPLETED','VOIDED'], true)) {
        stopSandbox('Ordine sandbox non riconosciuto o importo incoerente. Operazione interrotta.');
    }
    $expected = ['currency'=>'EUR', 'amount'=>'1.00'] + $state;
    if ($status === 'COMPLETED' && CaptureLedger::decision($expected, $response) !== 'completed') {
        stopSandbox('Incasso sandbox da riconciliare. Usare solo lookup.');
    }
    return $status;
}

function saveSandboxApproval(string $path, array $lookup, array $created): void
{
    $expected = 'https://www.sandbox.paypal.com/checkoutnow?token=' . $lookup['id'];
    foreach ([$lookup, $created] as $response) {
        foreach ($response['links'] ?? [] as $link) {
            if (in_array($link['rel'] ?? '', ['approve', 'payer-action'], true)
                && ($link['method'] ?? 'GET') === 'GET' && ($link['href'] ?? '') === $expected) {
                if (!file_exists($path)) {
                    writePrivateFile($path, $expected . PHP_EOL);
                } elseif (is_link($path) || trim((string)file_get_contents($path)) !== $expected) {
                    stopSandbox('Il collegamento locale non corrisponde all’ordine. Non aprirlo.');
                }
                echo "Approvazione manuale in .local/paypal-sandbox-test/approval.txt\n";
                return;
            }
        }
    }
    stopSandbox('Collegamento di approvazione sandbox non verificato. Usare lookup.');
}

$action = $argv[1] ?? '';
$confirm = $action === 'capture' && ($argv[2] ?? '') === '--confirm-capture';
if (!in_array($action, ['create','lookup','capture'], true) || ($action === 'capture' && !$confirm)
    || $argc > ($confirm ? 4 : 3)) {
    stopSandbox("Uso\n  test-paypal-sandbox.php create|lookup [profilo.json]\n"
        . "  test-paypal-sandbox.php capture --confirm-capture [profilo.json]");
}

try {
    define('BISPED_SKIP_DB_BOOTSTRAP', true);
    require dirname(__DIR__, 2) . '/app/bootstrap.php';
    ini_set('display_errors', '0');
    if (!in_array(config('app.env'), ['local','development'], true)) {
        stopSandbox('Ambiente locale obbligatorio.');
    }
    $default = basename(dirname(BASE_PATH)) === '.local' ? '../paypal-sandbox.json' : '.local/paypal-sandbox.json';
    $profile = sandboxProfile($argv[$confirm ? 3 : 2] ?? $default);
    // PayPalClient maps sandbox exclusively to https://api-m.sandbox.paypal.com.
    // Replace the entire payment configuration so no live payee or option survives.
    Container::set('config', ['paypal' => $profile + ['currency'=>'EUR', 'brand_name'=>'Bisped sandbox']]);
    $client = new PayPalClient();
    if (!$client->isConfigured() || $client->publicConfig()['environment'] !== 'sandbox') {
        stopSandbox('Client PayPal sandbox non disponibile.');
    }
    $local = BASE_PATH . '/.local';
    $dir = $local . '/paypal-sandbox-test';
    foreach ([$local, $dir] as $directory) {
        if (is_link($directory) || (!is_dir($directory) && !mkdir($directory, 0700))
            || str_replace('\\', '/', (string)realpath($directory)) !== str_replace('\\', '/', $directory)) {
            stopSandbox('Cartella privata non disponibile.');
        }
    }
    $statePath = $dir . '/order.json';
    $marker = $dir . '/capture.started';
    if (is_link($dir . '/lock') || is_link($statePath) || is_link($marker)) {
        stopSandbox('Percorso dello stato non valido.');
    }
    $lock = fopen($dir . '/lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
        stopSandbox('Altra verifica sandbox in corso.');
    }
    $fingerprint = hash('sha256', $profile['client_id']);
    $created = [];
    if ($action === 'create') {
        if (file_exists($statePath) || file_exists($marker) || file_exists($dir . '/approval.txt')) {
            stopSandbox('Esiste già una prova. Usare lookup prima di avviarne un’altra.');
        }
        $reference = bin2hex(random_bytes(16));
        $created = $client->createOrder(['name'=>'Bisped sandbox - ritiro', 'sku'=>'TEST-PICKUP'],
            '1.00', 'pickup', $reference);
        if (!is_string($created['id'] ?? null) || !preg_match('/^[A-Z0-9-]{6,64}$/D', $created['id'])) {
            stopSandbox('Creazione non verificata. Controllare il conto sandbox.');
        }
        $state = ['public_id'=>$reference, 'paypal_order_id'=>$created['id'], 'profile'=>$fingerprint];
        writePrivateFile($statePath, json_encode($state, JSON_THROW_ON_ERROR));
    } else {
        $state = is_file($statePath) ? json_decode((string)file_get_contents($statePath), true) : null;
        if (!is_array($state) || ($state['profile'] ?? '') !== $fingerprint
            || !preg_match('/^[a-f0-9]{32}$/D', $state['public_id'] ?? '')
            || !preg_match('/^[A-Z0-9-]{6,64}$/D', $state['paypal_order_id'] ?? '')) {
            stopSandbox('Nessuna prova sandbox valida per questo profilo.');
        }
    }

    $order = $client->lookupOrder($state['paypal_order_id']);
    $status = verifySandboxOrder($order, $state);
    if ($action === 'capture') {
        if ($status !== 'APPROVED' || file_exists($marker) || !empty($order['purchase_units'][0]['payments']['captures'])) {
            stopSandbox('Incasso non consentito. Verificare approvazione e tentativi con lookup.');
        }
        // Persist intent before POST, including for a lost response. Never replay a capture.
        writePrivateFile($marker, gmdate(DATE_ATOM));
        $result = $client->captureOrder($state['paypal_order_id']);
        if (($result['id'] ?? '') !== $state['paypal_order_id']) {
            stopSandbox('Risposta di incasso non riconosciuta. Usare solo lookup.');
        }
        $status = verifySandboxOrder($client->lookupOrder($state['paypal_order_id']), $state);
        if ($status !== 'COMPLETED') {
            stopSandbox('Incasso sandbox non confermato. Usare solo lookup.');
        }
    } elseif (in_array($status, ['CREATED','SAVED','PAYER_ACTION_REQUIRED'], true)) {
        saveSandboxApproval($dir . '/approval.txt', $order, $created);
    }
    if (file_exists($marker) && !in_array($status, ['COMPLETED','VOIDED'], true)) {
        echo "Tentativo già registrato. Verificare l’esito con lookup senza ripetere l’incasso.\n";
    }
    echo "PayPal sandbox · ritiro · 1,00 EUR · {$status}\n";
} catch (Throwable) {
    // No provider messages, keys, order IDs, approval tokens or stack traces in CLI output.
    stopSandbox('Verifica sandbox non conclusa. Controllare la configurazione e usare lookup prima di ripetere operazioni.');
}
