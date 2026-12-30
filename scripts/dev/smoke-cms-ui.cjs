// Disposable loopback database and test account only. No writes other than login and logout.
const assert=require('node:assert/strict');
const fs=require('node:fs');
const {chromium,firefox,webkit}=require('playwright');
const axe=require('axe-core');
const root='http://127.0.0.1:18090';
const engines={chrome:chromium,firefox,webkit};
const password=JSON.parse(fs.readFileSync('.local/environment.json','utf8')).test_admin;

async function exercise(name) {
    const browser=await engines[name].launch(name==='chrome'&&process.env.BISPED_CHROME?{executablePath:process.env.BISPED_CHROME}:{});
    try {
        const ctx=await browser.newContext({baseURL:root,viewport:{width:1440,height:940},reducedMotion:'reduce'});
        await ctx.route('**/*',r=>new URL(r.request().url()).origin===root?r.continue():r.abort());
        const p=await ctx.newPage();
        const problems=[];
        p.on('pageerror',err=>problems.push(err.name));
        p.setDefaultTimeout(9000);
        const go=async path=>{
            const r=await p.goto(path,{timeout:30000});
            assert.equal(r.status(),200,path);
            assert.equal(new URL(p.url()).pathname,path.split('?')[0]);
        };
        await go('/login');
        await p.fill('input[name=email]','test@example.invalid');
        await p.fill('input[name=password]',password);
        await Promise.all([p.waitForNavigation(),p.locator('form:has(input[name=password]) button[type=submit]').first().click()]);
        await go('/admin/dashboard');
        const paths=await p.locator('#cms-nav a').evaluateAll(nodes=>nodes.map(a=>a.pathname));
        assert.equal(new Set(paths).size,25);
        await p.keyboard.press('Control+k');
        assert.equal(await p.evaluate(()=>document.activeElement.id),'cms-search');
        await p.fill('#cms-search','non-esiste');
        assert(await p.isVisible('#cms-nav [role=status]'));
        await p.fill('#cms-search','prodot');
        await Promise.all([p.waitForNavigation(),p.keyboard.press('Enter')]);
        assert.equal(new URL(p.url()).pathname,'/admin/products');
        const list=p.locator('.cms-results tbody tr');
        assert((await list.count())<=25);
        if (await p.locator('.cms-pages a[aria-label="Pagina successiva"]').count()) {
            await Promise.all([p.waitForNavigation(),p.locator('.cms-pages a[aria-label="Pagina successiva"]').first().click()]);
            assert.equal(new URL(p.url()).searchParams.get('page'),'2');
            assert((await list.count())>0 && (await list.count())<=25);
        }
        await p.fill('[name=q]','ricerca-di-prova-non-presente-993372');
        await Promise.all([p.waitForNavigation(),p.locator('form.cms-filter button').click()]);
        assert.equal(await list.count(),0);
        await Promise.all([p.waitForNavigation(),p.locator('form.cms-filter a').click()]);
        assert.equal(await p.inputValue('[name=q]'),'');
        for (const [area,filter] of [['messages','new'],['appointments','pending']]) {
            await go('/admin/'+area+'?filter='+filter);
            assert.equal(await p.inputValue('.cms-filter [name=filter]'),filter);
            assert((await p.locator('main article').count())<=25);
        }
        await go('/admin/posts?filter=draft&page=999999');
        assert.equal(await p.inputValue('[name=filter]'),'draft');
        assert.equal(await p.locator('table a[href*="marketing?post="]').count(),0);
        await p.setViewportSize({width:320,height:640});
        const menu=p.locator('[data-open-menu]');
        await menu.click();
        assert.equal(await menu.getAttribute('aria-expanded'),'true');
        assert(await p.locator('.cms-work').evaluate(el=>el.inert));
        await p.keyboard.press('Escape');
        assert.equal(await menu.getAttribute('aria-expanded'),'false');
        assert(await menu.evaluate(el=>document.activeElement===el));
        await menu.click();
        await Promise.all([p.waitForNavigation(),p.locator('#cms-nav a[href="/admin/marketing"]').click()]);
        assert.equal(new URL(p.url()).pathname,'/admin/marketing');
        await go('/admin/marketing?tab=profiles');
        assert.equal(await p.locator('[data-qr] img').count(),5);
        for(const box of await p.locator('[data-qr]').all()) {
            await box.evaluate(el=>{el.closest('details').open=true});
            const dest=new URL(await box.getAttribute('data-qr'));
            const maps=new URL(await box.locator('..').locator('a[target="_blank"]').getAttribute('href'));
            assert.equal(dest.searchParams.get('placeid'),maps.searchParams.get('query_place_id'));
            if(name==='chrome')await box.locator('img').screenshot({path:'.local/'+await box.getAttribute('data-file')+'.png'});
        }
        await p.click('[data-theme]');
        await go('/admin/dashboard');
        assert.equal(await p.getAttribute('[data-theme]','aria-pressed'),'true');
        paths.push('/admin/commercial?report=campaigns','/admin/marketing?tab=profiles','/admin/marketing?tab=desk','/admin/products/create','/admin/posts/create');
        let checks=0;
        for(const path of paths){
            await go(path);
            await p.evaluate(()=>document.fonts.ready);
            assert.equal(await p.locator('h1').count(),1,path);
            assert.equal(await p.locator('#cms-nav a[aria-current]').count(),1,path);
            assert.equal(await p.locator('form[method="post" i]:not(:has(input[name=csrf_token],input[name=_csrf],input[name=csrf]))').count(),0,path+' form token');
            for(const width of [1440,1024,768,390,320]) {
                await p.setViewportSize({width,height:900});
                const bad=await p.evaluate(()=>{
                    const el=document.querySelector('main');
                    return document.documentElement.scrollWidth>innerWidth || el.scrollWidth>el.clientWidth+1 || /Fatal error|Warning:|Uncaught Error/.test(document.body.innerText);
                });
                if (bad) problems.push([path,width]);
                checks++;
            }
            if(name==='chrome'){
                await p.addScriptTag({content:axe.source});
                for(const width of [320,1440]){
                    await p.setViewportSize({width,height:900});
                    if(width===1440)await p.click('[data-theme]');
                    const errors=await p.evaluate(async()=>(await axe.run(document,{runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']}})).violations.map(v=>[v.id,v.nodes.length,...v.nodes.slice(0,2).map(n=>n.target[0].slice(0,70))]));
                    if(errors.length) problems.push([path,width,errors]);
                }
                await p.click('[data-theme]');
            }
        }
        await p.setViewportSize({width:1280,height:900});
        await Promise.all([p.waitForNavigation(),p.locator('form[action="/auth/logout"] button').click()]);
        await p.goto('/admin/dashboard');
        assert.equal(new URL(p.url()).pathname,'/login');
        if(problems.length)console.log(JSON.stringify(problems).slice(0,1600));
        assert.equal(problems.length,0);
        console.log('OK',name,checks,'CMS layouts, navigation, filters, QR, roles, theme and logout');
    } finally {await browser.close()}
}
(async()=>{for(const name of (process.argv.length>2?process.argv.slice(2):Object.keys(engines)))await exercise(name)})()
.catch(err=>{console.error(err.message.slice(0,220),err.stack.split('\n').filter(l=>l.includes('smoke-cms-ui')).slice(-2));process.exitCode=1});
