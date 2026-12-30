// Run against a disposable local clone with active PC builds. No contact submission.
import assert from 'node:assert/strict';
import path from 'node:path';
import {pathToFileURL} from 'node:url';

const origin = new URL(process.env.BISPED_LOCAL_URL || 'http://127.0.0.1:8080');
assert.equal(origin.protocol, 'http:');
assert.equal(origin.hostname, '127.0.0.1');
const modulePath = path.resolve(process.env.BISPED_PLAYWRIGHT || '.local/browser-test/node_modules/playwright/index.mjs');
const {chromium} = await import(pathToFileURL(modulePath).href);
const browser = await chromium.launch({channel: 'chrome', headless: true});
try {
    for (const prefix of ['', '/en']) {
        const context = await browser.newContext({baseURL: origin.origin, serviceWorkers: 'block', reducedMotion: 'reduce', viewport: {width: 1365, height: 1000}});
        await context.route('**/*', route => {
            const url = new URL(route.request().url());
            if (url.origin !== origin.origin || url.pathname.includes('/ai/concierge')) return route.abort();
            if (route.request().method() === 'GET') return route.continue();
            if (route.request().method() === 'POST' && /^\/(en\/)?products\/[^/]+\/quote$/.test(url.pathname)) return route.continue();
            return route.abort();
        });
        const page = await context.newPage();
        page.setDefaultTimeout(10000);
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        const first = await page.goto(prefix + '/');
        assert.equal(first.status(), 200);
        const consent = page.locator('[data-consent="essential"]');
        if (await consent.isVisible()) await consent.click();
        const slugs = await page.locator('a[href*="/products/pc-"]').evaluateAll(links =>
            [...new Set(links.map(link => new URL(link.href).pathname.split('/').pop()))]
        );
        let candidate;
        for (const slug of slugs) {
            const result = await page.request.get('/products/' + slug + '/configurator-options', {maxRedirects: 0});
            if (result.status() !== 200) continue;
            const data = await result.json();
            if (data.valid && data.selected.gpu && data.options.gpu.length > 1 && data.memory.choices.length >= 2) {
                candidate = {slug, data};
                break;
            }
        }
        assert.ok(candidate, 'Serve una build in home con GPU e due quantità RAM possibili');
        const optionsResponse = () => page.waitForResponse(r => r.url().includes('/configurator-options?'));
        const initial = optionsResponse();
        await page.goto(prefix + '/products/' + candidate.slug);
        await initial;
        const idle = () => page.waitForFunction(() => {
            const status = document.querySelector('.pc-configurator__status');
            return status && !status.textContent.includes('Aggiorno') && document.querySelector('[data-ram-summary]')?.textContent.includes('slot');
        });
        await idle();
        const quantity = candidate.data.memory.choices.find(c => c.quantity !== candidate.data.memory.quantity).quantity;
        const ram = optionsResponse();
        await page.locator('[data-ram-quantity]').selectOption(String(quantity));
        const doubled = await (await ram).json();
        assert.equal(doubled.valid, true);
        assert.equal(doubled.quantities.ram, quantity);
        await idle();
        const gpu = doubled.options.gpu.find(o => o.id !== doubled.selected.gpu);
        await page.locator('[data-trigger-slot="gpu"]').click();
        const graphics = optionsResponse();
        await page.locator('[data-options-slot="gpu"] [data-option-value="' + gpu.id + '"]').click();
        const changed = await (await graphics).json();
        await idle();
        assert.equal(changed.selected.gpu, gpu.id);
        assert.equal(changed.valid, true);
        assert.equal(changed.quantities.ram, quantity);
        const peripheral = ['keyboard', 'mouse', 'headset', 'monitor'].find(slot =>
            !changed.selected[slot] && changed.options[slot]?.length
        );
        assert.ok(peripheral, 'Almeno una periferica disponibile da aggiungere');
        await page.locator('.pc-configurator__add-select').selectOption(peripheral);
        const addition = optionsResponse();
        await page.locator('.pc-configurator__add').click();
        const expanded = await (await addition).json();
        await idle();
        assert.ok(expanded.valid && expanded.selected[peripheral] && expanded.total > changed.total);
        const removal = optionsResponse();
        await page.locator('[data-remove-slot="' + peripheral + '"]').click();
        const trimmed = await (await removal).json();
        await idle();
        assert.deepEqual(trimmed.selected, changed.selected, 'Distinta ripristinata dopo rimozione periferica');
        assert.equal(trimmed.total, changed.total, 'Prezzo ripristinato dopo rimozione periferica');
        assert.equal(trimmed.quantities.ram, quantity);
        const initialRam = changed.options.ram.find(o => o.id === changed.selected.ram);
        const quoteResponse = page.waitForResponse(r => r.request().method() === 'POST' && r.url().endsWith('/quote'));
        await page.locator('[data-pc-quote]').click();
        const quote = await quoteResponse;
        assert.equal(quote.status(), 200, 'Richiesta preventivo');
        await page.waitForURL(url => url.pathname === (prefix ? '/en/contact' : '/contatti') && url.searchParams.has('pc_quote'));
        const id = await page.locator('input[name="pc_quote"]').inputValue();
        assert.match(id, /^[a-f0-9]{32}$/);
        assert.equal(new URL(page.url()).searchParams.get('pc_quote'), id);
        const summary = await page.locator('form [role="status"]').filter({hasText: id}).innerText();
        assert.ok(summary.includes(gpu.name), 'GPU scelta nel preventivo');
        assert.ok(summary.includes(quantity + ' × ' + initialRam.name), 'Quantità RAM corretta nel preventivo');
        const total = summary.trim().match(/€\s*([\d.]+,\d{2})$/);
        assert.ok(total, 'Riga totale nel riepilogo');
        assert.equal(Number(total[1].replaceAll('.', '').replace(',', '.')), changed.total, 'Prezzo verificato nel riepilogo');
        assert.deepEqual(errors, []);
        await context.close();
        console.log('OK ' + (prefix ? 'EN' : 'IT') + ' · RAM, GPU, aggiunta/rimozione periferica, codice e totale trasferiti senza inviare il ticket');
    }
} finally {
    await browser.close();
}
