const fs=require('node:fs'),{chromium,webkit,firefox}=require('playwright'),assert=require('node:assert/strict');
const root='http://127.0.0.1:18090';
const credentials=JSON.parse(fs.readFileSync('.local/environment.json','utf8'));
// Synthetic lists, administrative read-only session, loopback only. No draft is saved.
const launch=()=>chromium.launch(process.env.BISPED_CHROME?{executablePath:process.env.BISPED_CHROME}:{});
async function fixtures(){
    const b=await launch();
    try{
        const page=await b.newPage();
        await page.setContent('<style>pre{font:16px/1.5 monospace}section{break-before:page}</style><pre>Solo per uso interno. NON DIFFONDERE\nOperatore: TIM\nCodice: sim-provvisoria\nTitolo: Esempio locale\nDal 30/12/2026 al 31/01/2027\nCanone: 12,90 EUR al mese\nUna tantum: 9,90 EUR\nDurata: 12 mesi\nDescrizione: Dati e chiamate di prova\nCondizioni: Dati inventati per test locali</pre><section><pre>Piano uno\n10,90 euro al mese\nPiano due\n13,99 euro al mese</pre></section><section><div style="width:2cm;height:2cm;background:#333"></div></section><section><pre>Canone: 10 € 20 €\nSconto: -9,90 €/mese\n-12 €/mese\nCanone: -5,90 euro al mese</pre></section>');
        await page.pdf({path:'.local/test-telefonia-sintetico.pdf',format:'A4',printBackground:true});
    }finally{await b.close()}
    const X=require('../../public/assets/vendor/price-lists/xlsx.full.min.js');
    const data=[['Gestore','Codice','Nome offerta','Canone mensile','Una tantum','Durata in mesi','Dal','Al','Descrizione','Condizioni'],['TIM','sim-a','Bozza A',12.90,9.90,12,'30/12/2026','31/01/2027','Dati di prova','Verifica al banco'],['Fastweb','sim-b','Bozza B',13.99,2.50,24,'30/12/2026','31/12/2027','Solo di prova','Senza impegno']];
    data.push(['TIM','sim-c','Bozza C','10 € 20 €','-2,50',6,'03/04/2027','12/04/2027','Nota\nCanone: 8,30','Controllare sconto di 6 €/mese']);
    const wb=X.utils.book_new();
    X.utils.book_append_sheet(wb,X.utils.aoa_to_sheet(data),'Listino A');
    X.utils.book_append_sheet(wb,X.utils.aoa_to_sheet(data.slice(0,2)),'Listino B');
    const a=wb.Sheets['Listino A'];
    // Excel serial for 2027-04-03, displayed as month/day/year.
    a.G4={t:'n',v:Date.UTC(2027,3,3)/86400000+25569,z:'mm/dd/yyyy'};
    X.utils.book_append_sheet(wb,X.utils.aoa_to_sheet(data.slice(0,2)),'Hidden');
    X.utils.book_set_sheet_visibility(wb,2,1);
    for(const kind of ['xls','xlsx']){
        // The XLS writer flattens formulas to constant numbers. Test formula cells with XLSX.
        if(kind==='xlsx')a.E4={t:'n',v:99,f:'9*11'};
        fs.writeFileSync('.local/test-telefonia-sintetico.'+kind,Buffer.from(X.write(wb,{type:'array',bookType:kind})));
    }
    fs.writeFileSync('.local/test-telefonia-sintetico.csv',data.map(r=>r.map(value=>String(value).includes('\n')?'"'+value+'"':value).join(';').replace(/(\d)\.(\d)/g,'$1,$2')).join('\r\n'));
}
async function run(name) {
const b=await ({chrome:chromium,firefox,webkit})[name].launch(name==='chrome'&&process.env.BISPED_CHROME?{executablePath:process.env.BISPED_CHROME}:{});
try {
const ctx=await b.newContext({baseURL:root,viewport:{width:1380,height:940},reducedMotion:'reduce'});const errors=[],network=[];
await ctx.route('**/*',r=>{const u=new URL(r.request().url());if (u.origin===root){network.push([r.request().method(),u.pathname]);return r.continue()}return r.abort()});
const p=await ctx.newPage();p.on('pageerror',e=>errors.push(e.message.slice(0,120)));
p.setDefaultTimeout(7500);
const go=async path=>{const r=await p.goto(path);assert.equal(r.status(),200,path);assert.equal(new URL(p.url()).pathname,path.split('?')[0])};
await go('/login');await p.fill('input[name=email]','test@example.invalid');await p.fill('input[name=password]',credentials.test_admin);
await Promise.all([p.waitForNavigation(),p.locator('form:has(input[name=password]) button[type=submit]').first().click()]);
await go('/admin/telephony?edit=1');
p.on('console',m=>{if(['warning','error'].includes(m.type()))console.log(m.text().slice(0,120))});
const upload=p.locator('[data-list-file]'),status=p.locator('[data-list-status]'),form=p.locator('form:has([name=monthly])');
network.length=0;
for(const kind of ['pdf','csv','xls','xlsx']){
    await upload.setInputFiles('.local/test-telefonia-sintetico.'+kind);
    await p.waitForFunction(()=>document.querySelector('[data-list-text]').value || document.querySelector('[data-list-status]').getAttribute('role')==='alert',null,{timeout:16000});
    console.log(name,kind,(await status.textContent()).slice(0,40),errors.slice(0,2));
    assert(await p.locator('[data-list-text]').inputValue());
    await p.click('[data-list-review]');
    const inputs=p.locator('[data-list-fields] input');
    const keys=await inputs.evaluateAll(nodes=>nodes.map(el=>el.dataset.target));
    assert(keys.includes('internal_ref'),keys.join(','));
    for (const k of ['monthly','upfront','months','operator_slug','title_it','valid_until'])assert(keys.includes(k),k);
    assert.equal(await p.locator('[data-list-fields] input:checked').count(),0);
    if(kind==='pdf'){
        assert.equal(await form.locator('[name=monthly]').inputValue(),'');
        if(name==='chrome')await p.screenshot({path:'.local/price-preview.png'});
        await p.selectOption('[data-list-page]','2');
        await p.waitForFunction(()=>document.querySelector('[data-list-text]').value.includes('Piano due'));
        await p.click('[data-list-review]');
        assert.equal(await p.locator('[data-target=monthly]').count(),0);
        await p.selectOption('[data-list-page]','4');
        await p.waitForFunction(()=>document.querySelector('[data-list-text]').value.includes('Sconto'));
        await p.click('[data-list-review]');
        assert.equal(await p.locator('[data-target=monthly]').count(),0);
        await p.selectOption('[data-list-page]','3');
        await p.waitForFunction(()=>document.querySelector('[data-list-status]').textContent.includes('scansione'));
        await p.selectOption('[data-list-page]','1');
        await p.waitForFunction(()=>document.querySelector('[data-list-text]').value.includes('TIM'));
        await p.click('[data-list-review]');
    }else{
        await p.selectOption('[data-list-row]','3');
        await p.click('[data-list-review]');
        for(const target of ['monthly','upfront'])assert.equal(await p.locator('[data-target='+target+']').count(),0);
        assert.equal(await p.locator('[data-target=valid_from]').inputValue(),'2027-04-03');
        assert.match(await p.locator('[data-target=internal_ref]').inputValue(),/-F1-R4$/);
        await p.selectOption('[data-list-row]','2');await p.click('[data-list-review]');
        if(kind!=='csv')assert.equal(await p.locator('[data-list-page] option').count(),2);
    }
    for(const field of await inputs.all())await field.check();
    await p.click('[data-list-apply]');
    assert.equal(await form.locator('[name=operator_slug]').inputValue(),kind==='pdf'?'tim':'fastweb');
    assert.equal(await form.locator('[name=monthly]').inputValue(),kind==='pdf'?'12,90':'13,99');
    assert((await form.locator('[name=internal_ref]').inputValue()).startsWith('DOC-'));
    assert(!(await form.innerText()).includes('NON DIFFONDERE'));
    await p.click('[data-list-clear]');
    assert.equal(await p.locator('[data-list-text]').inputValue(),'');
}
assert(!network.some(([method,path])=>method!=='GET'||!path.startsWith('/assets/')&&!path.startsWith('/media/')&&path!=='/favicon.ico'),JSON.stringify(network.slice(-7)));
assert.deepEqual(errors,[]);console.log('PASS',name);
}finally{await b.close()}}
(async()=>{await fixtures();for(const name of (process.argv.length>2?process.argv.slice(2):['chrome','firefox','webkit']))await run(name)})().catch(err=>{console.error(err.message.slice(0,210),err.stack.split('\n').slice(1,3));process.exitCode=1;});
