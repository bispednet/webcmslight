// Isolate the CLI under a synthetic app bootstrap. No real profile or provider code is loaded.
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const bundled = path.join(root, 'runtime/php/php.exe');
const php = process.env.BISPED_TEST_PHP || (fs.existsSync(bundled) ? bundled : path.resolve(root, '../../runtime/php/php.exe'));
const local = path.join(root, '.local');
fs.mkdirSync(local, { recursive: true });
assert.equal(fs.realpathSync(local), local);
const temp = fs.mkdtempSync(path.join(local, 'paypal-guards-'));
const cwd = path.join(temp, '.local/refactor');
const script = 'scripts/dev/test-paypal-sandbox.php';
const profile = path.join(temp, '.local/paypal-sandbox.json');
const state = path.join(cwd, '.local/paypal-sandbox-test');
const synthetic = { environment: 'sandbox', client_id: 'test-fixture-id', client_secret: 'test-fixture-secret' };

const fixture = String.raw`<?php
namespace App\Services\Payments;
final class PayPalClient
{
    public function isConfigured(): bool
    {
        return config('paypal.environment') === 'sandbox' && config('paypal.currency') === 'EUR'
            && config('paypal.payee_email') === null && config('paypal.client_id') === 'test-fixture-id';
    }
    public function publicConfig(): array { return ['environment'=>config('paypal.environment')]; }
    public function createOrder(array $product, string $amount, string $delivery, string $ref): array
    {
        if ($amount !== '1.00' || $delivery !== 'pickup' || !preg_match('/^[a-f0-9]{32}$/D', $ref)) {
            throw new \LogicException('unexpected order');
        }
        file_put_contents('reference.txt', $ref);
        return ['id'=>'TEST-ORDER'];
    }
    public function lookupOrder(string $id): array
    {
        $scenario = getenv('FIXTURE_MODE');
        $ref = file_get_contents('reference.txt');
        $amount = ['currency_code'=>'EUR', 'value'=>$scenario === 'wrong' ? '2.00' : '1.00'];
        $unit = ['reference_id'=>$ref, 'custom_id'=>$ref, 'amount'=>$amount];
        $status = in_array($scenario, ['pending','bad-link'], true) ? 'CREATED' : 'APPROVED';
        if (is_file('captured.txt') && $scenario !== 'stale') {
            $status = 'COMPLETED';
            $unit['payments']['captures'] = [['id'=>'FAKE-CAPTURE','status'=>'COMPLETED','amount'=>$amount]];
        }
        $host = $scenario === 'bad-link' ? 'example.invalid' : 'www.sandbox.paypal.com';
        return ['id'=>$id, 'status'=>$status, 'intent'=>'CAPTURE', 'purchase_units'=>[$unit],
            'links'=>[['rel'=>'approve','href'=>'https://' . $host . '/checkoutnow?token=' . $id]]];
    }
    public function captureOrder(string $id): array
    {
        file_put_contents('captured.txt', 'x', FILE_APPEND);
        if (getenv('FIXTURE_MODE') === 'lost') throw new \RuntimeException('test-fixture-secret');
        return ['id'=>$id];
    }
}
`;

function run(label, args, expected, message, mode = 'pending', env = 'local') {
    fs.writeFileSync(path.join(cwd, '.env.php'),
        "<?php return ['app'=>['env'=>'" + env + "'], 'paypal'=>['environment'=>'live','payee_email'=>'shop@example.invalid']];");
    const result = spawnSync(php, ['-n', '-d', 'allow_url_fopen=0', '-d', 'disable_functions=curl_init,fsockopen,stream_socket_client',
        script, ...args], { cwd, windowsHide: true, timeout: 5000, encoding: 'utf8', env: { ...process.env, FIXTURE_MODE: mode } });
    const output = result.stdout + result.stderr;
    assert.ok(!/test-fixture|TEST-ORDER|FAKE-CAPTURE|token=|https?:|Stack trace|Warning|Fatal error/i.test(output),
        'Unexpected diagnostic or private value in output');
    assert.equal(result.status, expected, label);
    assert.ok(output.includes(message), label + ' unexpected response');
    console.log('PASS ' + label);
}

try {
    for (const file of [script, 'app/bootstrap.php','app/Core/Autoloader.php', 'app/Core/Container.php',
        'app/Core/Logger.php', 'app/Support/icons.php', 'app/Services/Payments/CaptureLedger.php']) {
        const to = path.join(cwd, file);
        fs.mkdirSync(path.dirname(to), { recursive: true });
        fs.copyFileSync(path.join(root, file), to);
    }
    fs.mkdirSync(path.join(cwd, '.local'));
    fs.writeFileSync(path.join(cwd, 'app/Services/Payments/PayPalClient.php'), fixture);
    run('Azione obbligatoria', [], 2, 'Uso');
    run('Profilo assente', ['create'], 2, 'Profilo sandbox assente');
    run('Fuori cartella locale', ['create', '../../profile.json'], 2, 'fuori dalla cartella');
    for (const [label, change, reason] of [
        ['Profilo live rifiutato', { environment: 'live' }, 'solo PayPal sandbox'],
        ['URL personalizzato rifiutato', { url: 'https://example.invalid' }, 'solo PayPal sandbox'],
        ['Segreto mancante', { client_secret: '' }, 'Credenziali sandbox'],
    ]) {
        fs.writeFileSync(profile, JSON.stringify({ ...synthetic, ...change }));
        run(label, ['create'], 2, reason);
    }
    const original = JSON.stringify(synthetic);
    fs.writeFileSync(profile, original);
    fs.writeFileSync(path.join(cwd, '.local/profile.json'), '\ufeff' + original);
    run('App di produzione rifiutata', ['create'], 2, 'Ambiente locale', 'pending', 'production');
    run('Assenza ordine', ['lookup'], 2, 'Nessuna prova');
    run('Creazione sintetica e GET', ['create'], 0, 'CREATED');
    assert.equal(fs.readFileSync(path.join(state, 'approval.txt'), 'utf8').trim(),
        'https://www.sandbox.paypal.com/checkoutnow?token=TEST-ORDER');
    run('Profilo personalizzato e development', ['lookup','.local/profile.json'], 0, 'CREATED', 'pending', 'development');
    run('Seconda creazione rifiutata', ['create'], 2, 'Esiste già');
    run('Link non ufficiale rifiutato', ['lookup'], 2, 'non verificato', 'bad-link');
    run('Conferma esplicita obbligatoria', ['capture'], 2, 'Uso', 'approved');
    const capture = ['capture','--confirm-capture'];
    run('Approvazione del pagatore obbligatoria', capture, 2, 'Incasso non consentito');
    run('Importo inatteso', capture, 2, 'importo incoerente', 'wrong');
    assert.ok(!fs.existsSync(path.join(cwd, 'captured.txt')));
    run('Risposta persa dopo incasso simulato', capture, 2, 'usare lookup', 'lost');
    run('Nessuna replica su GET obsoleto', capture, 2, 'Incasso non consentito', 'stale');
    run('Lettura di riconciliazione', ['lookup'], 0, 'COMPLETED');
    assert.equal(fs.readFileSync(path.join(cwd, 'captured.txt'), 'utf8'), 'x');
    fs.renameSync(state, path.join(cwd, '.local/archive'));
    fs.renameSync(path.join(cwd, 'captured.txt'), path.join(cwd, 'archived.txt'));
    run('Seconda prova dopo archiviazione', ['create','../paypal-sandbox.json'], 0, 'CREATED');
    run('Approvazione e incasso simulato verificato', capture, 0, 'COMPLETED', 'approved');
    assert.equal(fs.readFileSync(profile, 'utf8'), original);
} finally {
    const target = fs.realpathSync(temp);
    assert.equal(path.dirname(target), local);
    assert.ok(path.basename(target).startsWith('paypal-guards-'));
    fs.rmSync(target, { recursive: true });
}
