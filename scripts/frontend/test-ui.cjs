// Local fixtures only. See README.md for the required catalog, browser and axe-core versions.
const assert = require('node:assert/strict');
const {chromium, firefox, webkit} = require('playwright');
const axe = require('axe-core');
const root = new URL(process.env.BISPED_UI_URL || 'http://127.0.0.1:18090').origin;
const site = new URL(root);
assert.equal(site.hostname, '127.0.0.1');
assert.equal(site.protocol, 'http:');
const engines = {chrome:chromium,firefox,webkit};
const browsers = process.argv.length > 2 ? process.argv.slice(2) : Object.keys(engines);
function chooseBrowser(name) {
    const options = {headless:true};
    if (name==='chrome' && process.env.BISPED_CHROME) options.executablePath=process.env.BISPED_CHROME;
    return engines[name].launch(options);
}
async function open(browser,width,theme='dark',js=true) {
    const context = await browser.newContext({viewport:{width,height:width<600?844:940},baseURL:root,colorScheme:theme,deviceScaleFactor:1,reducedMotion:'reduce',javaScriptEnabled:js});
    await context.route('**/*', route => {
        if (new URL(route.request().url()).origin !== root) return route.abort();
        if (route.request().method() !== 'GET' || route.request().url().includes('/ai/concierge')) return route.abort();
        return route.continue();
    });
    const page = await context.newPage();
    page.setDefaultTimeout(20000);
    page.on('pageerror', e => console.error('JS:', e.message));
    return {page,context};
}
async function inspect(page, name, url, theme, width, runAxe) {
    const res = await page.goto(url, {waitUntil:'load'});
    assert.equal(res.status(),200,url);
    await page.evaluate(()=>document.fonts.ready);
    await page.waitForTimeout(220);
    const metrics = await page.evaluate(()=>{
        const entries=[...performance.getEntriesByType('navigation'),...performance.getEntriesByType('resource')];
        const rect=sel=>document.querySelector(sel)?.getBoundingClientRect();
        const a=rect('.ai-concierge__launcher'), b=rect('#cookie-banner');
        return {width:document.documentElement.scrollWidth,
            h1:document.querySelector('h1')?.textContent.trim().slice(0,55),
            grid:document.querySelectorAll('.product-item').length,
            hero:document.querySelector('picture img')?.currentSrc,
            overlap:a&&b&&b.height>0?Math.round(a.bottom-b.top):null,
            bytes:entries.reduce((sum,e)=>sum+e.encodedBodySize,0),
            top:entries.sort((a,b)=>b.encodedBodySize-a.encodedBodySize).slice(0,4).map(e=>[new URL(e.name).pathname,e.encodedBodySize]),
            edge:[...document.querySelectorAll('body *')].filter(e=>e.getBoundingClientRect().right>innerWidth+3).slice(0,4).map(e=>e.tagName+'.'+e.className).map(x=>x.slice(0,45))
        };
    });
    let violations=[];
    if (runAxe) {
        await page.addScriptTag({content:axe.source});
        violations=await page.evaluate(async ()=>(await axe.run(document,{runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']}})).violations.map(v=>({id:v.id,n:v.nodes.length,examples:v.nodes.slice(0,5).map(n=>({target:n.target,summary:n.failureSummary}))})));
    }
    const result={name,url,theme,width,metrics,violations};

    console.log(JSON.stringify({name,url,theme,width,bytes:metrics.bytes,overlap:metrics.overlap,violations:violations.map(v=>[v.id,v.n])}));
    return result;
}
async function interactivity(browser,name,lang) {
    const {page:p,context} = await open(browser,390,'dark');
    // The visual matrix exercises real images separately. Keep the interaction
    // tests independent of lazy-loading and of the size of the catalog snapshot.
    await p.route('**/media/**',r=>r.fulfill({contentType:'image/svg+xml',body:'<svg xmlns="http://www.w3.org/2000/svg" width="147" height="32"/>'}));
    const sel = s => p.locator(s);
    const home = lang + '/';
    const prefix = lang + '/products';
    let messages;
    const tagCount = () => p.evaluate(()=>window.__tagCount);
    const errors=[];
    p.on('pageerror', e => errors.push(e.message));
    await p.addInitScript(()=>{
        window.BISPED_ANALYTICS={ga4:'G-TEST',metaPixel:'TEST'};
        window.__tags=[];
        window.gtag=(...args)=>window.__tags.push(args);
        window.fbq=(...args)=>window.__tags.push(args);
        window.open=()=>null;
    });
    // Deterministic bootstrap barrier, no timers or external chat traffic.
    await p.addInitScript(()=>{
        const originalFetch = window.fetch.bind(window);
        window.__messages=[];
        window.__starts=0;
        window.fetch=async (url,options)=>{
            if (url==='/ai/concierge/bootstrap') {
                window.__starts++;
                await new Promise(resolve=>{ window.__releaseBootstrap=resolve; });
                return Response.json({reply:'Hello',csrf:'test',conversation_id:'sample'});
            }
            if (url==='/ai/concierge/message') {
                window.__messages.push(JSON.parse(options.body));
                if (window.__messages.length===1) throw new TypeError('Simulated lost reply');
                const ready=window.__messages.length>2;
                return Response.json({reply:ready?'Finish':'Received', csrf:'next',conversation_id:'sample',
                    action:ready?'redirect_whatsapp':null,handoff:ready?{url:'https://wa.me/39000000000?text=demo'}:null});
            }
            return originalFetch(url,options);
        };
    });
    await p.goto(home);
    // Keep consent tests offline, even if an engine blocks analytics by policy.
    await p.evaluate(()=>{
        window.__tagCount=0;
        const append=document.head.appendChild.bind(document.head);
        document.head.appendChild=node=>{
            if(node.tagName==='SCRIPT' && node.src.startsWith('https://www.googletagmanager.com/')){
                window.__tagCount++;
                return node;
            }
            return append(node);
        };
    });
    assert.equal(await sel('#cookie-banner').isVisible(),true);
    assert.equal(await tagCount(),0);
    await sel('[data-consent="essential"]').click();
    assert.equal(await tagCount(),0);
    const phoneClicks=()=>p.evaluate(()=>{
        const a=document.createElement('a');
        a.href='tel:+3900000000';
        a.addEventListener('click',e=>e.preventDefault());
        document.body.append(a);
        a.click();
        a.remove();
        return window.__tags.filter(t=>t[1]==='contact_click' || t[1]==='ContactClick');
    });
    assert.deepEqual(await phoneClicks(),[]);
    await sel('#cookie-preferences').focus();
    await p.keyboard.press('Enter');
    assert.equal(await sel('[data-consent="essential"]').evaluate(e=>e===document.activeElement),true);
    await p.keyboard.press('Shift+Tab');
    assert(await sel('[data-consent="all"]').evaluate(e=>e===document.activeElement));
    await p.keyboard.press('Enter');
    await p.waitForFunction(()=>window.__tags.some(a=>a[0]==='consent' && a[1]==='grant'));
    assert.deepEqual(await phoneClicks(),[['event','contact_click',{contact_method:'phone'}],['trackCustom','ContactClick',{channel:'phone'}]]);
    await sel('#cookie-preferences').click();
    await sel('[data-consent="essential"]').click();
    assert(await p.evaluate(()=>window.__tags.some(a=>a[0]==='consent' && a[1]==='revoke') && window['ga-disable-G-TEST']===true));
    assert.equal((await phoneClicks()).length,2);
    assert.equal(await tagCount(),1);
    await sel('[data-toggle-mobile-nav]').click();
    assert.equal(await sel('[data-toggle-mobile-nav]').getAttribute('aria-expanded'),'true');
    const theme=sel('#mobile-nav [data-theme-toggle]');
    assert((await theme.innerText()).trim().length>0);
    await theme.click();
    assert.equal(await sel('html').getAttribute('data-theme'),'light');
    await p.keyboard.press('Escape');
    assert.equal(await sel('[data-toggle-mobile-nav]').getAttribute('aria-expanded'),'false');
    assert(await sel('[data-toggle-mobile-nav]').evaluate(e=>e===document.activeElement));
    await sel('[data-ai-open]').click();
    const input=sel('[data-ai-form] input');
    await input.fill('Test chat');
    await input.press('Enter');
    assert.equal(await p.evaluate(()=>window.__messages.length),0);
    assert.equal(await input.inputValue(),'Test chat');
    await p.evaluate(()=>window.__releaseBootstrap());
    await p.waitForFunction(()=>!document.querySelector('[data-ai-form] button').disabled);
    await input.press('Enter');
    await sel('[data-ai-status] button').waitFor();
    assert.equal(await input.inputValue(),'Test chat');
    await sel('[data-ai-status] button').click();
    await p.waitForFunction(()=>document.querySelector('[data-ai-form] input').value==='');
    messages=await p.evaluate(()=>window.__messages);
    assert.equal(messages.length,2);
    assert.match(messages[0].request_id,/^[0-9a-f]{32}$/);
    assert.equal(messages[0].request_id,messages[1].request_id);
    assert.equal(messages[0].consent_privacy,false);
    await sel('[name=consent_privacy]').check();
    await input.fill('Second message');
    await input.press('Enter');
    await sel('[data-ai-handoff]').waitFor();
    messages=await p.evaluate(()=>window.__messages);
    assert.notEqual(messages[0].request_id,messages[2].request_id);
    assert.equal(messages[2].consent_privacy,true);
    assert.equal(await p.evaluate(()=>window.__starts),1);
    await p.keyboard.press('Escape');
    assert(await sel('[data-ai-open]').evaluate(e=>e===document.activeElement));
    const filters=[];
    let fail=false;
    await p.route('**/products/load?**',async r=>{
        const url=new URL(r.request().url());
        if(url.pathname!==prefix+'/load') return r.abort();
        filters.push(url.searchParams.get('cat'));
        if(fail){fail=false;return r.fulfill({status:503,body:'retry'});}
        if(url.searchParams.get('cat')==='gaming')await new Promise(resolve=>setTimeout(resolve,450));
        return r.continue().catch(()=>{});
    });
    await p.goto(prefix+'?q=asus');
    assert.equal(await sel('#product-search').inputValue(),'asus');
    assert.equal(filters.length,0);
    assert.equal(await sel('.product-item').count(),30);
    assert((await sel('.product-item').first().getAttribute('href')).startsWith(prefix+'/'));
    const ready=async()=>p.waitForFunction(()=>document.querySelector('#product-grid').getAttribute('aria-busy')==='false');
    await sel('#load-more').click();
    await ready();
    assert.equal(await sel('.product-item').count(),60);
    assert.equal(await sel('.product-item').evaluateAll(nodes=>new Set(nodes.map(x=>x.href)).size),60);
    assert.equal(new URL(p.url()).searchParams.get('page'),'2');
    await p.goBack();
    await ready();
    assert.equal(await sel('.product-item').count(),30);
    assert.equal(await sel('#product-search').inputValue(),'asus');
    await sel('#product-search').fill('');
    await sel('[data-filter=gaming]').evaluate(e=>e.click());
    await sel('[data-filter=smartphone]').evaluate(e=>e.click());
    await ready();
    assert.equal(new URL(p.url()).searchParams.get('cat'),'smartphone');
    assert.equal(await sel('[data-filter=smartphone]').getAttribute('aria-current'),'true');
    assert.equal(await sel('.product-item').count(),30);
    assert((await sel('.product-card__cat').first().textContent()).toLowerCase().includes('smartphone'));
    assert((await sel('a[data-language="en"]').first().getAttribute('href')).includes('cat=smartphone'));
    await sel('#product-sort').selectOption('price_asc');
    await ready();
    assert.equal(new URL(p.url()).searchParams.get('sort'),'price_asc');
    fail=true;
    await sel('[data-filter=all]').evaluate(e=>e.click());
    await sel('#catalog-retry').waitFor();
    await sel('#catalog-retry').click();
    await ready();
    assert.equal(await sel('.product-item').count(),30);
    await sel('#product-search').fill('xyzzzzzzzzzzzzz');
    await sel('#no-results').waitFor();
    assert.equal(await sel('#catalog-error').isVisible(),false);
    await p.goto(prefix+'#gaming');
    await p.waitForFunction(()=>location.search.includes('cat=gaming'));
    await ready();
    assert.equal(await sel('[data-filter=gaming]').getAttribute('aria-current'),'true');
    assert.equal(await sel('.product-item').count(),30);
    assert.deepEqual(errors,[]);
    await context.close();
    const noJS = await open(browser,390,'dark',false);
    await noJS.page.goto(home);
    assert.equal(await noJS.page.locator('h1').isVisible(),true);
    assert.equal(await noJS.page.locator('h1').evaluate(e=>getComputedStyle(e.closest('section')).opacity),'1');
    assert.equal(await noJS.page.locator('.site-header nav:visible').count(),1);
    await noJS.page.goto(prefix+'?q=asus');
    assert.equal(await noJS.page.locator('.product-item').count(),30);
    await noJS.context.close();
    console.log(JSON.stringify({name,lang,interactive:'ok',chat:messages.length,filters}));
}

(async()=>{
    for (const name of browsers) {
        const browser=await chooseBrowser(name);
        try {
            for (const lang of ['', '/en']) await interactivity(browser,name,lang);
            for (const [width,theme] of [[320,'light'],[390,'dark'],[768,'light'],[1440,'dark'],[1440,'light']]) {
                const {page,context}=await open(browser,width,theme);
                for (const url of ['/','/servizi','/en/products','/teleassistenza','/en/']) {
                    const {metrics,violations}=await inspect(page,name,url,theme,width,name==='chrome' || width===390);
                    assert(metrics.overlap !== null && metrics.overlap < 0, 'Cookie controls and chat launcher must not overlap');
                    assert(metrics.width <= width,'Horizontal scroll: ' + JSON.stringify(metrics.edge));
                    assert.deepEqual(violations,[]);
                    if (url==='/' || url==='/en/') {
                        assert.equal(await page.locator('main > section').count(),11);
                        assert(await page.locator('.site-header img').first().evaluate(e=>e.naturalWidth>0 && e.width>0));
                        assert.match(metrics.hero,/\/assets\/storefront\/store-[0-9]+\.webp/);
                        if (width <= 390 && name==='chrome') assert(metrics.bytes<1500000);
                    }
                }
                await context.close();
            }
        } finally {
            await browser.close();
        }
    }
})().catch(err=>{console.error(err);process.exitCode=1;});
