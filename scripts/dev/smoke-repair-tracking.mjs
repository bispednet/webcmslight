// Read-only check of local Bisped routes. All simulated lookups run on a separate loopback-only PHP process.
import assert from 'node:assert/strict';
import {spawn} from 'node:child_process';
import {randomBytes} from 'node:crypto';
import {once} from 'node:events';
import {existsSync} from 'node:fs';
import {mkdir, readFile, readdir, rmdir, unlink} from 'node:fs/promises';
import {createRequire} from 'node:module';
import {createServer} from 'node:net';
import path from 'node:path';
import {fileURLToPath} from 'node:url';
import {setTimeout as delay} from 'node:timers/promises';

const root = fileURLToPath(new URL('../../', import.meta.url));
const require = createRequire(import.meta.url);
const {chromium} = require('playwright');
const axe = require('axe-core');
const lab = new URL(process.env.BISPED_UI_URL || 'http://127.0.0.1:18090');
assert.equal(lab.protocol, 'http:');
assert.equal(lab.hostname, '127.0.0.1');
const routes = ['/riparazioni', '/en/repairs'];
const run = 'repair-http-' + randomBytes(6).toString('hex');
const runtime = path.join(root, '.local', run);
const screenshots = path.join(root, '.local', 'repair-smoke');
const php = process.env.BISPED_PHP || process.env.BISPED_TEST_PHP || 'php';
const server = createServer().listen(0, '127.0.0.1');
await once(server, 'listening');
const addr = '127.0.0.1:' + server.address().port;
const stub = 'http://' + addr;
await new Promise(resolve => server.close(resolve));
await mkdir(screenshots, {recursive:true});
await mkdir(runtime);
const fixture = spawn(php, ['-n', '-S', addr, '-t', 'public', 'scripts/dev/repair-tracking-fixture.php'], {
    env:{...process.env, REPAIR_HTTP_FIXTURE:run}, cwd:root, windowsHide:true, stdio:'ignore',
});
let browser;
let startupError;
fixture.once('error', error => { startupError = error; });
const forbidden = /ABCDE23456FGH78|OLD-TEST-2026|5550001234|BROKEN-TEST|PRIVATE-|tracking\.example\.org/;
const auditResults = [];
function checkHeaders(headers) {
    assert.match(headers['cache-control'], /no-store/);
    assert.match(headers['x-robots-tag'], /noindex/);
    assert.equal(headers['referrer-policy'], 'no-referrer');
    assert.match(headers['content-security-policy'], /default-src 'none'/);
    assert.match(headers['content-security-policy'], /frame-ancestors 'none'/);
}
async function inspect(page, name) {
    const html = await page.content();
    assert.doesNotMatch(html, forbidden);
    assert.doesNotMatch(page.url(), /[?#]/);
    assert.equal(await page.locator('a[href="tel:+39056531136"]').count(), 1);
    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true, name);
    assert.equal(await page.evaluate(() => document.images[0].naturalWidth > 0), true);
    assert.equal(await page.evaluate(() => getComputedStyle(document.documentElement)
        .getPropertyValue('--red') === '#c71721'), true);
    await page.screenshot({path:path.join(screenshots, name + '.png'), fullPage:true});
    await page.evaluate(axe.source);
    const violations = await page.evaluate(async () => (await window.axe.run()).violations.map(v => ({
        rule:v.id, nodes:v.nodes.map(n => n.target.join(' ')),
    })));
    if (violations.length) auditResults.push({name, violations});
}
async function checkPage(origin, route, width, active) {
    const context = await browser.newContext({baseURL:origin, serviceWorkers:'block', viewport:{width, height:844}});
    const rejected = [];
    await context.route('**/*', request => {
        const url = new URL(request.request().url());
        if (url.origin === origin && ((request.request().method() === 'GET' &&
            [route, '/assets/css/aiuto.css', '/media/bisped/bisped_logo.png', '/favicon.ico'].includes(url.pathname)) ||
            (active && request.request().method() === 'POST' && url.pathname === route && !url.search))) return request.continue();
        rejected.push(url.pathname);
        return request.abort();
    });
    try {
        const page = await context.newPage();
        page.setDefaultTimeout(7500);
        page.on('pageerror', e => rejected.push(e.message));
        if (active && route === '/en/repairs') await page.clock.install();
        const first = await page.goto(route);
        assert.equal(first.status(), 200);
        checkHeaders(first.headers());
        const lang = route === '/en/repairs' ? 'en' : 'it';
        const label = lang + '-' + width;
        assert.equal(await page.locator('html').getAttribute('lang'), lang);
        assert.equal(await page.locator('script, iframe').count(), 0);
        assert.equal(await page.locator('form').count(), active ? 1 : 0);
        assert.equal(await page.locator('#phone').count(), 0);
        assert.ok((await context.cookies()).every(c => c.httpOnly && c.sameSite === 'Lax'));
        await inspect(page, (active ? 'form-' : 'fallback-') + label);
        if (active) {
            await page.getByLabel(lang === 'en' ? 'Tracking code' : 'Codice di tracciamento').fill('ABCDE23456FGH78');
            const [response] = await Promise.all([
                page.waitForResponse(r => r.request().method() === 'POST'), page.locator('button[type="submit"]').click(),
            ]);
            assert.equal(response.status(), 200);
            checkHeaders(response.headers());
            assert.equal(await page.locator('#status').innerText(), lang === 'en' ? 'Waiting for parts' : 'In attesa di ricambi');
            await inspect(page, 'status-' + label);
            if (lang === 'en') {
                await page.clock.fastForward(92000);
                assert.match(await page.locator('#notice').innerText(), /about to close/);
                await page.locator('#extend').click();
                await page.clock.fastForward(40000);
                assert.equal(await page.locator('#status').isVisible(), true);
                await page.clock.fastForward(81000);
            } else {
                await page.locator('a.primary').click();
            }
            await page.locator('#code').waitFor();
            assert.equal(await page.locator('#code').inputValue(), '');
            assert.equal(await page.locator('#status').count(), 0);
        }
        assert.deepEqual(rejected, []);
    } finally { await context.close(); }
}

try {
    for (let i=0; i<60; i++) {
        if (startupError) throw startupError;
        if (fixture.exitCode !== null) throw new Error('PHP fixture exited');
        try { await fetch(stub + '/ping', {redirect:'manual'}); break; }
        catch { await delay(50); }
    }

    for (const route of routes) {
        const cleaned = await fetch(stub + route + '?code=TEST', {redirect:'manual'});
        assert.equal(cleaned.status, 303);
        assert.equal(cleaned.headers.get('location'), route);
        checkHeaders(Object.fromEntries(cleaned.headers));
        assert.equal(await cleaned.text(), '');
    }
    const url = stub + routes[0];
    const form = await fetch(url);
    const cookie = form.headers.get('set-cookie').split(';')[0];
    const csrf = html => html.match(/name="csrf_token" value="([a-f0-9]{64})"/)?.[1];
    const post = async (token, code, expected, phone = '') => {
        const reply = await fetch(url, {method:'POST', headers:{cookie}, redirect:'manual',
            body:new URLSearchParams({csrf_token:token, code, phone})});
        checkHeaders(Object.fromEntries(reply.headers));
        assert.equal(reply.status, expected);
        if (expected === 429) assert.equal(reply.headers.get('retry-after'), '600');
        const html = await reply.text();
        assert.doesNotMatch(html, forbidden);
        return html;
    };
    const token = csrf(await form.text());
    assert.ok(token);
    await post('', 'OLD-TEST-2026', 403);
    const retry = await post(token, 'OLD-TEST-2026', 200, '5550001234');
    assert.match(retry, /id="phone"/);
    await post(token, 'OLD-TEST-2026', 403);
    assert.match(await post(csrf(retry), 'OLD-TEST-2026', 200, '5550001234'), /Pronto per il ritiro/);
    const refresh = async () => csrf(await (await fetch(url, {headers:{cookie}})).text());
    assert.match(await post(await refresh(), 'BROKEN-TEST', 503), /tel:\+39056531136/);

    browser = await chromium.launch(process.env.BISPED_CHROME
        ? {headless:true, executablePath:process.env.BISPED_CHROME} : {headless:true, channel:'chrome'});
    for (const [i, route] of routes.entries()) {
        await checkPage(lab.origin, route, i ? 390 : 1280, false);
        await checkPage(stub, route, i ? 390 : 320, true);
    }
    await post(await refresh(), 'UNKNOWN-TEST', 200);
    await post(await refresh(), 'UNKNOWN-TEST', 429);
    for (const name of await readdir(runtime)) assert.doesNotMatch(await readFile(path.join(runtime, name), 'utf8'), forbidden);
    assert.deepEqual(auditResults, []);
    console.log('PASS HTTP IT/EN, fallback, 303, 403, 429, 503, Chrome 320/390/1280, axe-core 6 views');
} finally {
    await browser?.close();
    if (fixture.pid && fixture.exitCode === null) {
        const closed = once(fixture, 'exit');
        fixture.kill();
        await closed;
    }
    assert.equal(path.dirname(runtime), path.join(root, '.local'));
    if (existsSync(runtime)) {
        for (const name of await readdir(runtime)) await unlink(path.join(runtime, name));
        await rmdir(runtime);
    }
}
