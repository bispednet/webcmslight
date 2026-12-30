// On the disposable loopback test site only. No real provider requests.
const {chromium,firefox,webkit}=require('playwright');
const axe=require('axe-core');
const fs=require('node:fs');
const assert=require('node:assert/strict');
const root='http://127.0.0.1:18090';
const name=process.argv[2]||'chrome';
const password=JSON.parse(fs.readFileSync('.local/environment.json','utf8')).test_admin;
const test=async()=>{
    const browser=await ({chrome:chromium,firefox,webkit})[name].launch(name==='chrome' && process.env.BISPED_CHROME?{executablePath:process.env.BISPED_CHROME}:{});
    try {
        const ctx=await browser.newContext({baseURL:root,viewport:{width:1360,height:940},reducedMotion:'reduce'});
        const errors=[];
        await ctx.route('**/*',r=>new URL(r.request().url()).origin===root?r.continue():r.abort());
        const p=await ctx.newPage();
        p.on('pageerror',err=>errors.push(err.message));
        p.setDefaultTimeout(5000);
        const go=async url=>{
            const r=await p.goto(url);
            assert.equal(r.status(),200,url);
        };
        const submit=async action=>{
            const form=p.locator('form').filter({has:p.locator('input[name=action][value="'+action+'"]')});
            await Promise.all([p.waitForNavigation(),form.locator('button').first().click()]);
            const alert=await p.locator('[role=alert]').first().textContent({timeout:180}).catch(()=>null);
            assert(!alert,alert);
        };
        const check=async route=>{
            if(name==='chrome'){
                await p.addScriptTag({content:axe.source});
                const violations=await p.evaluate(async()=>(await axe.run(document,{runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']}})).violations.map(v=>[v.id,v.nodes.slice(0,2).map(n=>n.target)]));
                if(violations.length) console.log(route,JSON.stringify(violations).slice(0,220));
            }
            for(const w of [320,390,768,1360]){
                await p.setViewportSize({width:w,height:930});
                const width=await p.evaluate(()=>document.documentElement.scrollWidth);
                assert(width<=w,route+' at '+w+'px (found '+width+')');
            }
        };
        await go('/admin/marketing');
        assert.equal(new URL(p.url()).pathname,'/login');
        await p.fill('input[name=email]','test@example.invalid');
        await p.fill('input[name=password]',password);
        await Promise.all([p.waitForNavigation(),p.locator('form:has(input[name=password]) button[type=submit]').first().click()]);
        await go('/admin/marketing?theme=BB&channel=LI');
        await check('editor');
        assert.equal(await p.locator('.mk-topics a').count(),10);
        if(name==='chrome')await p.screenshot({path:'.local/marketing.png',fullPage:true});
        await p.fill('textarea[name=body]','Contenuto sintetico offline, '+name);
        await submit('draft');
        await p.check('input[name=confirm_action]');
        await submit('approve');
        const code=await p.inputValue('#mk-link');
        assert(code.includes('utm_source=linkedin') && code.includes('utm_campaign=piombino_stagione'));
        assert.equal(await p.locator('[data-qr] img').count(),1);
        assert.equal(await p.locator('input[value=schedule]').count(),0);
        if(name==='chrome')await p.locator('[data-qr] img').screenshot({path:'.local/social-qr.png'});
        const csv=await ctx.request.get(root+'/admin/marketing?export=csv');
        assert.match((await csv.body()).toString(),/BB-LI01/);
        await p.fill('input[name=receipt]','test-local');
        await submit('confirm');
        await go('/admin/marketing?tab=desk');
        await check('desk');
        await go('/admin/marketing?tab=profiles');
        await check('profiles');
        const previous=await p.evaluate(()=>['facebook','review'].map(k=>document.querySelector('input[name='+k+']').value));
        await p.fill('input[name=facebook]','https://facebook.com/example');
        await p.fill('input[name=review]','https://g.page/r/localDemo/review');
        await p.check('input[name=verified]');
        await submit('profiles');
        assert.equal(await p.locator('[data-qr] img').count(),5);
        await go('/');
        assert((await p.locator('script[type="application/ld+json"]').first().textContent()).includes('facebook.com/example'));
        await go('/en/find-us');
        assert(await p.locator('a[href="https://g.page/r/localDemo/review"]').count()>=1);
        await go('/admin/marketing?tab=profiles');
        await p.fill('input[name=facebook]','');
        await p.fill('input[name=review]','');
        await p.check('input[name=verified]');
        await submit('profiles');
        await go('/admin/commercial?report=campaigns');
        await check('report');
        await go('/admin/marketing?post=999999');
        assert.equal(await p.locator('input[value=draft]').count(),0);
        await go('/admin/marketing?theme=SA&channel=LI');
        assert((await p.inputValue('#mk-link')).includes('piombino_smartassist'));
        await go('/admin/marketing?tab=profiles');
        assert.equal(await p.locator('[data-file=recensioni-bisped]').count(),0);
        assert.equal(await p.locator('[data-qr]').count(),4);
        await p.fill('input[name=facebook]',previous[0]);
        await p.fill('input[name=review]',previous[1]);
        await p.check('input[name=verified]');
        await submit('profiles');
        await go('/admin/marketing?channel=FB03');
        assert((await p.inputValue('#mk-link')).includes('utm_content=fb_03'));
        assert.equal(await p.locator('main a[href*="Wind3Piombino"]').count(),1);
        await go('/admin/marketing?channel=TT');
        assert((await p.inputValue('#mk-link')).includes('utm_source=tiktok'));
        assert.deepEqual(errors,[]);
        console.log('OK',name,'login, forms, approval, QR, CSV, manual confirmation, settings, report, protected drafts, 4 layouts');
    } finally {await browser.close()}
};
test().catch(err=>{console.error(err.message.slice(0,310),err.stack.split('\n').filter(l=>l.includes('smoke-marketing')).slice(-2));process.exitCode=1});
