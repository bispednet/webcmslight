// Real PHP mail()/cURL with disposable SMTP and HTTP peers. Windows CLI lab only.
import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import { once } from 'node:events';
import { existsSync } from 'node:fs';
import http from 'node:http';
import net from 'node:net';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const bundled = path.join(root, 'runtime/php/php.exe');
const php = process.env.BISPED_TEST_PHP || (existsSync(bundled) ? bundled : path.resolve(root, '../../runtime/php/php.exe'));
const loopback = '127.0.0.1';
const accepted = [], rejected = [], requests = [], errors = [];
const clients = new Set();

const smtp = net.createServer(socket => {
    let buffer = '', envelope = '', lines = null;
    const respond = reply => socket.write(reply + '\r\n');
    socket.setEncoding('utf8');
    respond('220 lab.invalid ESMTP');
    socket.on('data', chunk => {
        buffer += chunk;
        while (buffer.includes('\r\n')) {
            const line = buffer.slice(0, buffer.indexOf('\r\n'));
            buffer = buffer.slice(line.length + 2);
            if (lines) {
                if (line !== '.') {
                    lines.push(line.startsWith('..') ? line.slice(1) : line);
                    continue;
                }
                accepted.push({ envelope, lines });
                lines = null;
                respond('250 Accepted');
            } else if (/^(EHLO|HELO|MAIL FROM:|RSET)/i.test(line)) {
                respond('250 OK');
            } else if (/^RCPT TO:/i.test(line)) {
                envelope = line.match(/<([^>]+)>/)?.[1];
                if (!envelope?.endsWith('@example.invalid')) {
                    errors.push('Unexpected recipient');
                    respond('550 Rejected');
                } else if (envelope === 'staff@example.invalid' && !rejected.includes(envelope)) {
                    rejected.push(envelope);
                    respond('450 Busy');
                } else if (envelope === 'refused@example.invalid') {
                    rejected.push(envelope);
                    respond('550 Rejected');
                } else {
                    respond('250 OK');
                }
            } else if (line === 'DATA' && envelope) {
                lines = [];
                respond('354 Continue');
            } else if (line === 'QUIT') {
                socket.end('221 Closing\r\n');
            } else {
                errors.push('Unexpected SMTP command');
                respond('500 Unexpected command');
            }
        }
    });
});

const calendarPath = '/calendar/v3/calendars/lab%40example.invalid/events';
const meetLink = 'https://meet.google.com/aaa-bbbb-ccc';
let meetId = '', meetings = 0, deletes = 0;
const api = http.createServer(async (req, res) => {
    const reply = (status, data = {}) => {
        res.writeHead(status, { 'Content-Type': 'application/json' });
        res.end(JSON.stringify(data));
    };
    try {
        let body = '';
        for await (const chunk of req) body += chunk;
        const { pathname, searchParams } = new URL(req.url, 'http://127.0.0.1');
        const [, scenario] = pathname.split('/');
        const route = pathname.slice(scenario.length + 1);
        requests.push({ scenario, route, method: req.method });
        if (route === '/token') {
            assert.equal(req.method, 'POST');
            assert.equal(req.headers['content-type'], 'application/x-www-form-urlencoded');
            assert.deepEqual(Object.fromEntries(new URLSearchParams(body)), {
                client_id: 'fixture', client_secret: 'fixture', refresh_token: 'fixture', grant_type: 'refresh_token',
            });
            if (scenario === 'oauth') return reply(400, { error: 'invalid_grant' });
            if (scenario === 'empty') return reply(200);
            if (scenario === 'token') return reply(200, { access_token: ['malformed'] });
            return reply(200, { access_token: 'test-only' });
        }
        assert.equal(req.headers.authorization, 'Bearer test-only');
        assert.equal(req.headers['content-type'], 'application/json');
        assert.ok(route.startsWith(calendarPath));
        if (req.method === 'DELETE') {
            assert.equal(searchParams.get('sendUpdates'), 'all');
            if (scenario === 'removed') return reply(404);
            if (scenario === 'normal') return reply(204);
            assert.equal(route, calendarPath + '/' + meetId);
            return reply(++deletes === 1 ? 503 : 410);
        }
        if (req.method === 'GET') {
            assert.equal(route, calendarPath + '/' + meetId);
            if (meetings === 2) {
                return reply(200, { id: meetId, conferenceData: { createRequest: { status: { statusCode: 'pending' } } } });
            }
            return reply(200, { id: meetId, conferenceData: { entryPoints: [
                { entryPointType: 'phone', uri: 'tel:000' }, { entryPointType: 'video', uri: meetLink },
            ] } });
        }
        assert.equal(req.method, 'POST');
        assert.equal(route, calendarPath);
        assert.equal(searchParams.get('sendUpdates'), 'all');
        assert.equal(searchParams.get('conferenceDataVersion'), '1');
        const event = JSON.parse(body);
        assert.match(event.id, /^[0-9a-f]{32}$/);
        assert.deepEqual(event.attendees, [{ email: 'book@example.invalid' }]);
        assert.deepEqual(event.start, { dateTime: '2039-10-10T11:30:00+02:00', timeZone: 'Europe/Rome' });
        assert.deepEqual(event.end, { dateTime: '2039-10-10T12:00:00+02:00', timeZone: 'Europe/Rome' });
        if (scenario === 'direct') {
            assert.equal(event.conferenceData.createRequest.requestId, event.id);
            return reply(200, { id: event.id, hangoutLink: meetLink });
        }
        if (scenario === 'meet') {
            meetId ||= event.id;
            assert.equal(event.id, meetId);
            assert.deepEqual(event.conferenceData.createRequest, {
                requestId: meetId, conferenceSolutionKey: { type: 'hangoutsMeet' },
            });
            if (++meetings === 1) return res.destroy(); // successful insert, response lost
            return reply(409, { error: { code: 409 } });
        }
        assert.equal(event.conferenceData, undefined);
        if (scenario === 'throttle') return reply(429);
        if (scenario === 'malformed') return res.end('not-json');
        if (scenario === 'other') return reply(200, { id: 'mismatch' });
        if (scenario === 'cancelled') return reply(200, { id: event.id, status: 'cancelled' });
        assert.equal(scenario, 'normal');
        return reply(200, { id: event.id, status: 'confirmed' });
    } catch (error) {
        errors.push(error.message);
        reply(500);
    }
});

async function listen(server) {
    server.on('connection', socket => {
        clients.add(socket);
        socket.on('error', () => {}).on('close', () => clients.delete(socket));
        socket.setTimeout(8000, () => socket.destroy());
    });
    server.listen(0, loopback);
    await once(server, 'listening');
    return String(server.address().port);
}

function checkMessages() {
    assert.equal(rejected.filter(r => r === 'staff@example.invalid').length, 1);
    assert.equal(rejected.filter(r => r === 'refused@example.invalid').length, 5);
    assert.equal(accepted.length, 9);
    const ids = new Set();
    let confirmations = 0;
    for (const { envelope, lines } of accepted) {
        const separator = lines.indexOf('');
        assert.ok(separator > 0);
        const headers = lines.slice(0, separator).join('\n');
        const body = lines.slice(separator + 1);
        const id = headers.match(/^Message-ID: (<bisped-outbox-\d+@bisped\.net>)$/im)?.[1];
        assert.ok(id && !ids.has(id), 'Each accepted job must have a unique Message-ID');
        ids.add(id);
        assert.match(headers, /^Content-Type: text\/plain; charset=UTF-8$/im);
        assert.match(headers, /^Content-Transfer-Encoding: base64$/im);
        assert.equal(/^Reply-To: \w+@example\.invalid$/im.test(headers), envelope === 'staff@example.invalid');
        assert.ok(body.every(line => line.length <= 76));
        const text = Buffer.from(body.join(''), 'base64').toString('utf8');
        assert.ok(text.includes('\r\n'));
        if (envelope === 'news@example.invalid') {
            if (/\/en\/newsletter\/confirm\?token=[0-9a-f]{32}\.[0-9a-f]{64}/.test(text)) confirmations++;
            assert.match(text, /\/en\/newsletter\/unsubscribe\?token=[0-9a-f]{32}\.[0-9a-f]{64}/);
        } else {
            assert.match(headers, /#([0-9a-f]{16})/i);
        }
        if (envelope === 'visitor@example.invalid') {
            assert.ok(text.includes('più 🛠️\r\n.\r\n.due\r\n' + 'è'.repeat(1500) + '\r\nfine'));
        }
    }
    assert.equal(confirmations, 1);
    assert.equal(accepted.filter(r => r.envelope === 'news@example.invalid').length, 2);
    assert.equal(accepted.filter(r => r.envelope === 'visitor@example.invalid').length, 1);
    console.log('PASS SMTP 9 messaggi MIME distinti, UTF-8, righe estese, punto, Reply-To e 6 rifiuti');
}

try {
    assert.equal(process.platform, 'win32', 'Requires native PHP Windows SMTP');
    const smtpPort = await listen(smtp);
    const apiPort = await listen(api);
    const settings = [
        'extension_dir=' + path.join(path.dirname(php), 'ext'), 'extension=pdo_mysql',
        'extension=curl', 'extension=mbstring', 'SMTP=' + loopback, 'smtp_port=' + smtpPort,
        'sendmail_from=sender@example.invalid', 'allow_url_fopen=0', 'default_socket_timeout=3',
        'display_errors=stderr', 'zend.exception_ignore_args=1',
    ];
    const proxy = 'http://127.0.0.1:1';
    const child = spawn(php, ['-n', ...settings.flatMap(s => ['-d', s]),
        'scripts/dev/contact-transport-fixtures.php', smtpPort, apiPort], {
        cwd: root, windowsHide: true, timeout: 45000, stdio: ['ignore', 'inherit', 'inherit'],
        env: { ...process.env, HTTPS_PROXY: proxy, HTTP_PROXY: proxy, ALL_PROXY: proxy, NO_PROXY: loopback },
    });
    const [exit] = await once(child, 'close');
    assert.deepEqual(errors, []);
    assert.equal(exit, 0, 'Fixture PHP');
    checkMessages();
    assert.equal(meetings, 3);
    assert.equal(deletes, 2);
    assert.equal(requests.filter(r => r.method === 'GET').length, 2);
    for (const scenario of ['oauth', 'empty', 'token']) assert.equal(requests.filter(r => r.scenario === scenario).length, 1);
    console.log('PASS Calendar OAuth, JSON, Meet, recupero 409, cancellazione e guasti · ' + requests.length + ' richieste HTTP locali');
} finally {
    for (const socket of clients) socket.destroy();
    for (const server of [smtp, api]) if (server.listening) server.close();
}
