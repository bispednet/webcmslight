const {chromium,webkit,firefox}=require('playwright'),assert=require('node:assert/strict');
const root='http://127.0.0.1:18090';
async function run(name) {
const b=await ({chrome:chromium,firefox,webkit})[name].launch(name==='chrome'&&process.env.BISPED_CHROME?{executablePath:process.env.BISPED_CHROME}:{});
try {
const ctx=await b.newContext({baseURL:root,viewport:{width:1380,height:940},reducedMotion:'reduce'});const errors=[],network=[];
await ctx.route('**/*',r=>{const u=new URL(r.request().url());if (u.origin===root){network.push([r.request().method(),u.pathname]);return r.continue()}return r.abort()});
const p=await ctx.newPage();p.on('pageerror',e=>errors.push(e.message.slice(0,120)));
p.setDefaultTimeout(12000);
const go=async path=>{const r=await p.goto(path);assert.equal(r.status(),200,path);assert.equal(new URL(p.url()).pathname,path.split('?')[0])};


const all=new Set();
const phones=['tim','fastweb','sky','windtre','iliad','kena','very-mobile'];
const marks=async selector=>{
    const icons=await p.locator(selector+' img.provider-mark').evaluateAll(async images=>Promise.all(images.map(async img=>{
        await img.decode();
        const canvas=document.createElement('canvas');
        canvas.width=80;canvas.height=44;
        const context=canvas.getContext('2d');
        context.drawImage(img,0,0,80,44);
        const pixels=context.getImageData(0,0,80,44).data;
        let transparent=0,painted=0;
        for(let i=3;i<pixels.length;i+=4){
            if (pixels[i]<32)transparent++;
            if (pixels[i]>216)painted++;
        }
        return [img.getAttribute('src'),img.alt,transparent,painted];
    })));
    return icons.map(([src,alt,transparent,painted])=>{
        assert(src.startsWith('/assets/brands/') && alt && painted>15 && transparent>160,src);
        all.add(src);
        return src.split('/').pop().split('.')[0];
    });
};
await go('/');await p.locator('[data-consent="essential"]').click();
for(const en of [false,true]){
    const home=en?'/en/':'/',mobile=en?'/en/mobile-services':'/telefonia',energy=en?'/en/energy':'/energia',catalog=en?'/en/products':'/products';
    for (const [url,selector] of [[home,'.shop-choices'],[mobile,'.phone-brands'],[energy,'.energy-brands']]){
        await go(url);
        assert.equal(await p.locator('h1').count(),1);
        assert.equal(await p.locator('a[href*="mira.bisped.net"],a[href*="/telefonia/vodafone"],a[href*="/mobile-services/vodafone"]').count(),0);
        if(url===home){
            assert.deepEqual(await p.locator('.shop-choices a').evaluateAll(ls=>ls.map(a=>a.pathname)),[mobile,catalog,energy]);
            assert.deepEqual((await marks('main')).slice(0,7),phones);
        }else if(url===mobile)assert.deepEqual((await marks(selector)).slice(0,7),phones);
        else assert.equal((await marks(selector)).length,15);
        for(const [width,height] of [[320,568],[390,844],[768,1024],[1440,940]]){
            await p.setViewportSize({width,height});
            for(const theme of ['light','dark']){
                await p.evaluate(async theme=>{document.documentElement.dataset.theme=theme;await document.fonts.ready},theme);
                const ok=await p.evaluate(({selector,hero})=>document.documentElement.scrollWidth<=innerWidth &&
                    [...document.querySelectorAll(selector+' a')].every(a=>{
                        const r=a.getBoundingClientRect();
                        return r.width>0 && r.left>=0 && r.right<=innerWidth+1 && (!hero || r.bottom<=innerHeight+1);
                    }),{selector,hero:url===home});
                assert(ok,url+' '+width+' '+theme);
            }
        }
    }
    await go(catalog);
    const filters=await p.locator('#cat-pills [data-filter]').evaluateAll(ls=>ls.map(l=>l.dataset.filter));
    assert.deepEqual(filters.slice(0,5),['all','pc-custom','pc-assemblati','notebook','gaming']);
    if(!en&&name==='chrome')await p.screenshot({path:'.local/banco-informatica.png',animations:'disabled'});
    await p.locator('main a[href*="service=GM"]').first().click();
    assert.equal(await p.locator('[name=topic]').inputValue(),'Preventivo prodotto');
    assert.match(await p.locator('[name=message]').first().inputValue(),/PC/);
}
assert.equal(all.size,19);
assert.deepEqual(errors,[]);console.log('PASS',name);
}finally{await b.close()}}
(async()=>{for(const name of (process.argv.length>2?process.argv.slice(2):['chrome','firefox','webkit']))await run(name)})().catch(err=>{console.error(err.stack.slice(-360));process.exitCode=1;});
