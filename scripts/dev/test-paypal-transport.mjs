// Synthetic PayPal peer. No database, site configuration, external account or payment is used.
import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import { createHash } from 'node:crypto';
import { once } from 'node:events';
import { existsSync } from 'node:fs';
import http from 'node:http';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const bundled = path.join(root, 'runtime/php/php.exe');
const php = process.env.BISPED_TEST_PHP || (existsSync(bundled) ? bundled : path.resolve(root, '../../runtime/php/php.exe'));
const loopback = '127.0.0.1';
const ordersPath = '/v2/checkout/orders';

async function test(transport) {
    const orders = new Map(), captures = new Set(), requests = [], errors = [];
    const amount = { currency_code: 'EUR', value: '17.90' };
    const peer = http.createServer(async (req, res) => {
        const reply = (status, data) => {
            res.writeHead(status, { 'Content-Type': 'application/json' });
            res.end(JSON.stringify(data));
        };
        try {
            let body = '';
            for await (const chunk of req) body += chunk;
            const [, scenario] = req.url.split('/');
            const route = req.url.slice(scenario.length + 1);
            requests.push({ scenario, route, method: req.method });
            assert.notEqual(scenario, 'invalid');
            assert.equal(req.headers.accept, 'application/json');
            if (route === '/v1/oauth2/token') {
                assert.equal(req.method, 'POST');
                assert.equal(req.headers['content-type'], 'application/x-www-form-urlencoded');
                assert.equal(req.headers.authorization, 'Basic ' + Buffer.from('fixture-id:fixture-secret').toString('base64'));
                assert.equal(body, 'grant_type=client_credentials');
                if (scenario === 'auth') return reply(401, { error: 'invalid_client' });
                if (scenario === 'empty') return reply(200, {});
                if (scenario === 'token') return reply(200, { access_token: ['malformed'] });
                return reply(200, { access_token: 'fixture-only' });
            }
            assert.equal(req.headers.authorization, 'Bearer fixture-only');
            assert.equal(req.headers['content-type'], 'application/json');
            const requestId = req.headers['paypal-request-id'];
            if (req.method === 'POST') assert.equal(req.headers.prefer, 'return=representation');
            if (route === ordersPath) {
                assert.equal(req.method, 'POST');
                const order = JSON.parse(body);
                assert.equal(order.intent, 'CAPTURE');
                assert.equal(order.purchase_units.length, 1);
                const [unit] = order.purchase_units;
                const shipping = unit.reference_id === 'a'.repeat(32);
                const id = shipping ? 'TEST-SHIPPING' : 'TEST-PICKUP';
                const localId = (shipping ? 'a' : 'b').repeat(32);
                assert.equal(unit.reference_id, localId);
                assert.equal(unit.custom_id, localId);
                assert.equal(requestId, 'ord-' + localId);
                assert.deepEqual(order.application_context, { brand_name: 'Negozio test',
                    shipping_preference: shipping ? 'GET_FROM_FILE' : 'NO_SHIPPING', user_action: 'PAY_NOW' });
                assert.deepEqual(unit.payee, { email_address: 'shop@example.invalid' });
                assert.deepEqual(unit.amount, { ...amount, breakdown: { item_total: amount } });
                assert.equal(unit.description, shipping ? 'Unità portatile 🛠️' : 'à'.repeat(127));
                assert.deepEqual(unit.items, [{ name: unit.description, category: 'PHYSICAL_GOODS', quantity: '1',
                    unit_amount: amount, ...(shipping ? { sku: 'TEST-001' } : {}) }]);
                const existing = orders.has(id);
                if (existing) assert.deepEqual(unit, orders.get(id));
                orders.set(id, unit);
                return reply(existing ? 200 : 201, { id, status: 'CREATED' });
            }
            assert.ok(route.startsWith(ordersPath + '/'));
            const [id] = route.slice(ordersPath.length + 1).split('/');
            assert.ok(orders.has(id));
            if (req.method === 'POST') {
                assert.equal(route, ordersPath + '/' + id + '/capture');
                assert.equal(body, '{}');
                assert.equal(requestId, 'cap-' + createHash('sha256').update(id).digest('hex').slice(0, 32));
                assert.ok(!captures.has(id), 'Duplicate capture');
                captures.add(id);
                if (scenario === 'lost') return res.destroy();
            } else {
                assert.equal(req.method, 'GET');
                assert.equal(route, ordersPath + '/' + id);
                assert.equal(requestId, undefined);
                assert.equal(body, '');
                if (scenario === 'malformed') return res.end('{malformed');
                if (scenario === 'validation') return reply(422, { details: [{ issue: 'TEST_ONLY' }] });
                if (scenario === 'busy') return reply(429, {});
                if (scenario === 'unavailable') return reply(503, {});
                if (scenario === 'redirect') {
                    res.writeHead(302, { Location: '/invalid/redirect-not-allowed' });
                    return res.end();
                }
            }
            const unit = structuredClone(orders.get(id));
            const completed = captures.has(id) && scenario !== 'void';
            if (completed) {
                unit.payments = { captures: [{
                    id: 'CAP-' + id, final_capture: true, status: scenario === 'pending' ? 'PENDING' : 'COMPLETED',
                    amount: { value: scenario === 'amount' ? '18.50' : '17.90',
                        currency_code: scenario === 'currency' ? 'USD' : 'EUR' },
                }] };
            }
            if (scenario === 'reference') unit.reference_id = 'unrelated';
            const status = scenario === 'void' ? 'VOIDED' : completed ? 'COMPLETED' : 'APPROVED';
            return reply(req.method === 'POST' ? 201 : 200, { id, status, purchase_units: [unit] });
        } catch (error) {
            errors.push(error.message);
            reply(500, {});
        }
    });
    try {
        peer.listen(0, loopback);
        await once(peer, 'listening');
        const options = ['extension_dir=' + path.join(path.dirname(php), 'ext'), 'extension=mbstring',
            'default_socket_timeout=3', 'display_errors=stderr', 'zend.exception_ignore_args=1'];
        if (transport === 'curl') options.push('extension=curl', 'allow_url_fopen=0');
        const proxy = 'http://127.0.0.1:1';
        const child = spawn(php, ['-n', ...options.flatMap(s => ['-d', s]), 'scripts/dev/paypal-transport-fixtures.php',
            String(peer.address().port), transport], {
            cwd: root, windowsHide: true, timeout: 45000, stdio: ['ignore', 'inherit', 'inherit'],
            env: { ...process.env, HTTPS_PROXY: proxy, HTTP_PROXY: proxy, ALL_PROXY: proxy, NO_PROXY: loopback },
        });
        const [exit] = await once(child, 'close');
        assert.deepEqual(errors, []);
        assert.equal(exit, 0, 'Fixture PHP ' + transport);
        assert.equal(orders.size, 2);
        assert.equal(captures.size, 2);
        assert.equal(requests.filter(r => r.route === ordersPath).length, 3);
        assert.equal(requests.filter(r => r.route.endsWith('/capture')).length, 2);
        for (const scenario of ['auth', 'empty', 'token']) {
            assert.equal(requests.filter(r => r.scenario === scenario).length, 1);
        }
        console.log('PASS PayPal ' + transport + ' · ' + requests.length + ' richieste HTTP locali, due ordini, due incassi simulati');
    } finally {
        peer.close();
        peer.closeAllConnections();
    }
}

for (const transport of ['curl', 'stream']) await test(transport);
