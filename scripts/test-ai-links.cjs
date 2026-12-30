// Playwright on the local laboratory only. Stub all chat activity, including the first greeting.
const assert = require('node:assert/strict');
const {chromium} = require('playwright');
const origin = new URL(process.env.BISPED_UI_URL || 'http://127.0.0.1:18090').origin;
assert.equal(new URL(origin).hostname, '127.0.0.1');
assert.equal(new URL(origin).protocol, 'http:');

async function run(browser, en) {
    const context = await browser.newContext({
        baseURL:origin, viewport: {width:en ? 390 : 1280, height:844}, reducedMotion:'reduce', serviceWorkers:'block'
    });
    try {
        const panel = en ? '/en/mobile-services' : '/telefonia';
        const expected = [panel, panel + '#dispositivi', ...['tim','fastweb','sky','windtre','iliad','kena','very-mobile'].map(s=>panel+'/'+s),
            en ? '/en/energy' : '/energia',
            en ? '/en/contact?topic=Preventivo+prodotto' : '/contatti?topic=Preventivo+prodotto',
            en ? '/en/appointments?service_type=Energia' : '/appuntamenti?service_type=Energia',
            en ? '/en/products/demo-02' : '/products/demo-02'
        ];
        const accepted = expected.map(path=>path.includes('/products/') ? 'https://bisped.net'+path : path);
        const rejected = [
            panel+'/vodafone', panel+'/unknown', panel+'?other=1', panel+'/tim#other',
            'https://example.org'+panel, 'https://bisped.net.example.org'+panel,
            '//example.org/products/demo', '/products/../other', 'https://bisped.net/products/demo?extra=1',
            '/private', '<strong>text</strong>'
        ];
        const user = 'Vorrei informazioni su '+panel+' https://bisped.net/products/demo-02 <strong>text</strong>';
        const reply = accepted.join(' ') + '. ' + rejected.join(' ');
        const sent=[];
        await context.route('**/*', route=>{
            const req=route.request(), url=new URL(req.url());
            if(url.origin!==origin) return route.abort();
            if(url.pathname==='/ai/concierge/bootstrap') {
                return route.fulfill({json:{reply:'Bisped', csrf:'demo', conversation_id:'local'}});
            }
            if(url.pathname==='/ai/concierge/message') {
                sent.push(req.postDataJSON());
                return route.fulfill({json:{reply,csrf:'demo',conversation_id:'local'}});
            }
            if(req.method()!=='GET') return route.abort();
            return route.continue();
        });
        const page=await context.newPage();
        page.setDefaultTimeout(7500);
        const errors=[];
        page.on('pageerror', e=>errors.push(e.message));
        await page.goto(panel,{waitUntil:'domcontentloaded'});
        const essential=page.locator('[data-consent="essential"]');
        if(await essential.isVisible()) await essential.click();
        await page.locator('[data-ai-open]').click();
        await page.locator('[data-ai-form] button').waitFor();
        const field=page.locator('[data-ai-form] input');
        await field.fill(user);
        await page.locator('[data-ai-form] button').click();
        const bot=page.locator('.ai-concierge__message--bot').nth(1);
        await bot.waitFor();
        const visitor=page.locator('.ai-concierge__message--user');
        assert.equal(await visitor.textContent(), user);
        assert.equal(await visitor.locator('*').count(),0);
        assert.equal(sent.length,1);
        assert.equal(sent[0].message,user);
        assert.equal(sent[0].consent_privacy,false);
        assert.match(sent[0].request_id,/^[0-9a-f]{32}$/);
        assert.equal(await bot.locator(':not(a)').count(),0);
        const links=bot.locator('a');
        assert.deepEqual(await links.evaluateAll(ns=>ns.map(n=>n.getAttribute('href'))),expected);
        assert(await links.evaluateAll(ns=>ns.every(n=>n.origin===location.origin && n.textContent.trim() && getComputedStyle(n).textDecorationLine==='underline')));
        const text=await bot.textContent();
        for(const value of rejected) assert(text.includes(value));
        assert(await bot.evaluate(n=>n.scrollWidth<=n.clientWidth+1));
        await links.first().focus();
        assert(await links.first().evaluate(n=>n===document.activeElement));
        await page.keyboard.press('Escape');
        assert(await page.locator('[data-ai-panel]').isHidden());
        assert.deepEqual(errors,[]);
        console.log((en?'EN':'IT')+' · '+expected.length+' local links, '+rejected.length+' plain tokens, unmodified user text.');
    } finally { await context.close(); }
}

(async()=>{
    const browser=await chromium.launch({headless:true,executablePath:process.env.BISPED_CHROME || undefined});
    try {
        await run(browser,false);
        await run(browser,true);
    } finally { await browser.close(); }
})().catch(err=>{console.error(err); process.exitCode=1;});
