const fs=require('node:fs'),{chromium,webkit,firefox}=require('playwright'),assert=require('node:assert/strict'),axe=require('axe-core');
const root='http://127.0.0.1:18090';
async function run(name) {
const b=await ({chrome:chromium,firefox,webkit})[name].launch(name==='chrome'&&process.env.BISPED_CHROME?{executablePath:process.env.BISPED_CHROME}:{});
try {
const ctx=await b.newContext({baseURL:root,viewport:{width:1380,height:940},reducedMotion:'reduce'});const errors=[],network=[];
await ctx.route('**/*',r=>{const u=new URL(r.request().url());if (u.origin===root){network.push([r.request().method(),u.pathname]);return r.continue()}return r.abort()});
const p=await ctx.newPage();p.on('pageerror',e=>errors.push(e.message.slice(0,120)));
p.setDefaultTimeout(12000);
const go=async path=>{const r=await p.goto(path);assert.equal(r.status(),200,path);assert.equal(new URL(p.url()).pathname,path.split('?')[0])};

const sitemap=await ctx.request.get('/sitemap.xml',{maxRedirects:0});
assert.equal(sitemap.status(),200);
const xml=await sitemap.text();
const bases=['/telefonia','/en/mobile-services'];
const providers=['','/tim','/windtre','/iliad','/kena','/very-mobile','/fastweb','/sky','/vodafone'];
await go('/telefonia');
await p.locator('[data-consent="essential"]').click();
const snap=async (filename,fullPage=false)=>{
    if (name!=='chrome')return;
    await p.evaluate(()=>document.fonts.ready);
    await p.screenshot({path:'.local/'+filename+'.png',fullPage,animations:'disabled'});
};
const audit=async()=>{
    await p.evaluate(axe.source);
    const issues=await p.evaluate(async()=>(await axe.run(document.querySelector('main'),{
        runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21a','wcag21aa']}
    })).violations.map(v=>[v.id,v.nodes[0].target]));
    assert.deepEqual(issues,[]);
};
for(const base of bases){
    const en=base===bases[1];
    for(const suffix of providers){
        const path=base+suffix;
        await go(path);
        assert(xml.includes(path+'</loc>'),path);
        const info=await p.evaluate(()=>({
            canonical:new URL(document.querySelector('link[rel=canonical]').href).pathname,
            paths:['it','en'].map(lang=>new URL(document.querySelector('link[hreflang='+lang+']').href).pathname),
            types:[...document.querySelectorAll('script[type="application/ld+json"]')].flatMap(e=>JSON.parse(e.textContent)['@graph']?.map(obj=>obj['@type'])||[]),
            content:document.querySelector('main').innerText,
            selected:document.querySelector('[name=gestore]').value
        }));
        assert.equal(info.canonical,path);
        assert.deepEqual(info.paths,bases.map(b=>b+suffix));
        assert(info.types.includes('Service')&&info.types.includes('BreadcrumbList'));
        assert.equal(info.selected,suffix.slice(1));
        assert(!/\b(?:linkem|opnet|eolo)\b/i.test(info.content));
        if(!suffix||suffix==='/sky')await audit();
        if(!en&&suffix==='/sky')await snap('scheda-sky');
    }
    const missing=await p.goto(base+'/fornitore-inesistente');
    assert.equal(missing.status(),404);
    await go(base);
    if(!en){
        await snap('telefonia');
        await p.locator('#dispositivi').scrollIntoViewIfNeeded();
        await p.waitForFunction(()=>[...document.querySelectorAll('#dispositivi img')].every(i=>i.complete));
        await p.evaluate(()=>window.scrollTo({top:0,behavior:'instant'}));
        await snap('telefonia-intera',true);
    }
    await p.click('.phone-calc summary');
    const before=network.filter(([method])=>method!=='GET').length;
    const amounts=p.locator('[data-payment]'),extras=p.locator('[data-extras]'),result=p.locator('[data-result]');
    await amounts.first().fill('20');
    await amounts.last().fill('10,50');
    await extras.last().fill('14');
    assert.match(await result.innerText(),/100[,.]00/);
    await p.selectOption('[data-months]','24');
    assert.match(await result.innerText(),/214[,.]00/);
    await extras.last().fill('-14');
    assert.equal(await extras.last().getAttribute('aria-invalid'),'true');
    assert(!/214[,.]00/.test(await result.innerText()));
    assert.equal(network.filter(([method])=>method!=='GET').length,before);
    await p.setViewportSize({width:390,height:844});
    for(const book of [false,true]){
        await go(base);
        for(const v of ['sim','telefono','tv','energia'])await p.check('.phone-picks input[value='+v+']');
        await p.selectOption('[name=attuale]','tim');
        await p.selectOption('[name=gestore]','sky');
        assert(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
        if(!book&&!en){
            await p.evaluate(()=>window.scrollTo({top:0,behavior:'instant'}));
            await snap('telefonia-mobile');
        }
        await Promise.all([p.waitForNavigation(),p.locator('.phone-advisor button').nth(book?0:1).click()]);
        const note=await p.locator(book?'[name=notes]':'[name=message]').first().inputValue();
        for(const word of ['SIM',en?'instalments':'Smartphone','Smart TV','gas','Sky','TIM'])assert(note.includes(word),note);
    }
    await p.setViewportSize({width:1380,height:940});
}
const plain=await b.newContext({javaScriptEnabled:false,baseURL:root});
await plain.route('**/*',r=>new URL(r.request().url()).origin===root?r.continue():r.abort());
const fallback=await plain.newPage();
await fallback.goto('/telefonia');
await fallback.locator('.phone-calc summary').click();
assert((await fallback.locator('.phone-calc').innerText()).includes('Moltiplica'));
assert(await fallback.locator('form.phone-advisor').isVisible());
await plain.close();
assert.deepEqual(errors,[]);console.log('PASS',name);
}finally{await b.close()}}
(async()=>{for(const name of (process.argv.length>2?process.argv.slice(2):['chrome','firefox','webkit']))await run(name)})().catch(err=>{console.error(err.message.slice(0,210),err.stack.split('\n').slice(1,3));process.exitCode=1;});
