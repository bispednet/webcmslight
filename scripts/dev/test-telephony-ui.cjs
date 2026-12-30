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
const providers=['','/tim','/fastweb','/sky','/windtre','/iliad','/kena','/very-mobile'];
await go('/telefonia');
await p.locator('[data-consent="essential"]').click();
for(const path of [...bases,'/energia','/en/energy']){
    await go(path);
    await p.evaluate(()=>document.fonts.ready);
    for (const width of [320,360,390,430,520]) {
        await p.setViewportSize({width,height:568});
        const ok=await p.evaluate(()=>{
            const box=sel=>document.querySelector(sel).getBoundingClientRect();
            const chat=box('[data-ai-open]'), menu=box('[data-toggle-mobile-nav]');
            const help=box('.mobile-tools .quick-help'), logo=box('.header-row img');
            return logo.right<=help.left && help.right<=chat.left && chat.right<=menu.left
                && menu.right<=innerWidth && chat.bottom<=box('.site-header').bottom
                && chat.width>=44 && chat.height>=44 && document.documentElement.scrollWidth<=innerWidth;
        });
        assert(ok, name+' '+path+' '+width+' WhatsApp and header controls');
    }
}
await p.setViewportSize({width:1380,height:940});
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
const localOnly=async()=>{
    assert.equal(await p.locator('.phone-calc,[data-use-plan],[data-compare],script[src*="telephony.js"]').count(),0);
    const links=await p.locator('main a[href]').evaluateAll(ls=>ls.filter(l=>/^https?:/.test(l.protocol)&&l.origin!==location.origin).map(l=>l.hostname));
    assert.deepEqual(links,[]);
    const broken=await p.locator('main img.provider-mark').evaluateAll(imgs=>imgs.filter(i=>!i.complete||!i.naturalWidth||!i.alt).map(i=>i.src));
    assert.deepEqual(broken,[]);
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
        await localOnly();
        if(suffix==='/fastweb')assert(info.content.includes('Vodafone'));
        else assert(!info.content.includes('Vodafone'));
        assert.equal(info.canonical,path);
        assert.deepEqual(info.paths,bases.map(b=>b+suffix));
        assert(info.types.includes('Service')&&info.types.includes('BreadcrumbList'));
        assert.equal(info.selected,suffix.slice(1));
        assert(!/\b(?:linkem|opnet|eolo)\b/i.test(info.content));
        if(!suffix||suffix==='/sky')await audit();
        if(!en&&suffix==='/fastweb')await snap('scheda-fastweb');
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
    const logos=await p.locator('.phone-brands a:has(img.provider-mark)').evaluateAll(els=>els.map(a=>a.pathname));
    assert.deepEqual(logos.slice(0,7),providers.slice(1).map(s=>base+s));
    assert(!xml.includes(base+'/vodafone</loc>'));
    const retired=await ctx.request.get(base+'/vodafone',{maxRedirects:0});
    assert.equal(retired.status(),301);
    assert.equal(retired.headers().location,base+'/fastweb');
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
    const energy=en?'/en/energy':'/energia';
    await go(energy);
    await localOnly();
    assert(xml.includes(energy+'</loc>'));
    assert.equal(await p.locator('.energy-brand img').count(),15);
    assert.equal(await p.locator('html').getAttribute('lang'),en?'en':'it');
    await audit();
    if(!en)await snap('energia-mobile');
    await p.setViewportSize({width:1380,height:940});
    if(!en)await snap('energia',true);
    await p.locator('[data-supplier=iren]').click();
    assert((await p.locator('[name=message]').first().inputValue()).includes('Iren'));
    await go(energy);
    await p.check('input[value=power]');
    await p.selectOption('[name=motivo]','change');
    await Promise.all([p.waitForNavigation(),p.locator('.phone-advisor button').first().click()]);
    assert.equal(await p.locator('[name=service_type]').inputValue(),'Energia');
    assert((await p.locator('[name=notes]').inputValue()).includes(en?'Switch supplier':'Cambiare fornitore'));
}
const plain=await b.newContext({javaScriptEnabled:false,baseURL:root});
await plain.route('**/*',r=>new URL(r.request().url()).origin===root?r.continue():r.abort());
const fallback=await plain.newPage();
await fallback.goto('/telefonia');
assert.equal(await fallback.locator('.phone-brands a').count()>=7,true);
assert(await fallback.locator('form.phone-advisor').isVisible());
await plain.close();
assert.deepEqual(errors,[]);console.log('PASS',name);
}finally{await b.close()}}
(async()=>{for(const name of (process.argv.length>2?process.argv.slice(2):['chrome','firefox','webkit']))await run(name)})().catch(err=>{console.error(err.stack.split('\n').slice(-6).join('\n').slice(-460));process.exitCode=1;});
