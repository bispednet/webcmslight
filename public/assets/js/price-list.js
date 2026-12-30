// Document text stays out of the offer form until the operator explicitly picks fields.
const box=document.getElementById('listino');
const get=attr=>box.querySelector('[data-list-'+attr+']');
const draft=document.querySelector('form[action="/admin/telephony"]:has(input[value="draft"])');
const status=get('status'),file=get('file'),page=get('page'),row=get('row'),text=get('text');
const names={
    operator_slug:'Operatore',code:'Codice',title_it:'Titolo',monthly:'Canone mensile',upfront:'Una tantum',
    months:'Durata in mesi',valid_from:'Dal',valid_until:'Al',description_it:'Cosa comprende',
    requirements_it:'Condizioni',internal_ref:'Riferimento privato del documento'
};
let batch=0,display=0,job=null,doc=null,sheets=null,ref='',worker=null;
const fail=msg=>{status.textContent=msg;status.setAttribute('role','alert')};
function clear(keepFile=false){
    batch++;display++;
    job?.destroy().catch(()=>{});
    worker?.terminate();
    job=null;worker=null;doc=null;sheets=null;ref='';
    get('view').hidden=true;
    get('preview').hidden=true;
    get('fields').replaceChildren();row.replaceChildren();page.replaceChildren();
    if(keepFile!==true)file.value='';
    text.value='';status.textContent='';status.setAttribute('role','status');
}
function readSheet(buffer,csv) {
    return new Promise((resolve,reject)=>{
        const current=new Worker('/assets/js/price-sheet-worker.js?v=2');
        worker=current;
        const timer=setTimeout(()=>{current.terminate();reject(Error())},15000);
        const finish=()=>{clearTimeout(timer);current.terminate()};
        current.onmessage=event=>{finish();resolve(event.data)};
        current.onerror=()=>{finish();reject(Error())};
        current.postMessage({buffer,csv},[buffer]);
    });
}
function contentForRow(){
    const items=sheets[Number(page.value)].rows;
    const values=items[Number(row.value)].line;
    text.value=items[0].line.map((heading,i)=>heading&&values[i]?heading+': '+values[i]:'').filter(Boolean).join('\n');
    get('preview').hidden=true;
    status.textContent='Prima riga usata come intestazione. Le formule non vengono importate.';
}
async function show() {
    const current=++display;
    get('preview').hidden=true;
    get('row-label').hidden=!sheets;
    text.value='';
    if(sheets){
        const items=sheets[Number(page.value)].rows;
        row.replaceChildren(...items.slice(1).map(({pos,line},i)=>new Option(pos+' · '+line.filter(Boolean).join(' · ').slice(0,95),String(i+1))));
        contentForRow();
    }else if(doc){
        status.textContent='Lettura della pagina…';
        try{
            const p=await doc.getPage(Number(page.value));
            const content=await p.getTextContent();
            if(current!==display)return;
            let result='',y;
            for(const item of content.items){
                if(typeof item.str!=='string') continue;
                if(y!==undefined && Math.abs(y-item.transform[5])>3 && !result.endsWith('\n'))result+='\n';
                y=item.transform[5];
                result+=item.str+(item.hasEOL?'\n':' ');
                if(result.length>100000)throw Error();
            }
            p.cleanup();
            text.value=result.trim();
            status.textContent=text.value?'Se ci sono più offerte, evidenzia il testo di una sola prima di analizzare.'
                :'Nessun testo leggibile. Per una scansione compila la bozza a mano oppure usa un PDF con testo selezionabile.';
        }catch{if(current===display) fail('Pagina illeggibile. Prova un’altra pagina o compila a mano.')}
    }
}
file.addEventListener('change',async()=>{
    const source=file.files[0];
    clear(true);
    const id=batch;
    if(!source)return;
    const extension=source.name.split('.').pop().toLowerCase();
    if(source.size===0||source.size>15*1024*1024||!['pdf','xls','xlsx','csv'].includes(extension)){
        fail('Scegli un documento supportato fino a 15 MB.');return;
    }
    status.textContent='Apertura locale…';
    try{
        const bytes=await source.arrayBuffer();
        const fingerprint=await crypto.subtle.digest('SHA-256',bytes);
        if(batch!==id)return;
        ref='DOC-'+Array.from(new Uint8Array(fingerprint).slice(0,10),b=>b.toString(16).padStart(2,'0')).join('');
        if(extension==='pdf'){
            if(new TextDecoder().decode(bytes.slice(0,5))!=='%PDF-')throw Error();
            const lib=await import('/assets/vendor/price-lists/pdf.min.js');
            if(batch!==id)return;
            lib.GlobalWorkerOptions.workerSrc='/assets/vendor/price-lists/pdf.worker.min.js';
            job=lib.getDocument({data:bytes,disableFontFace:true,useSystemFonts:true,useWorkerFetch:false,useWasm:false,
                isEvalSupported:false,enableXfa:false,stopAtErrors:true});
            const pdf=await job.promise;
            if(batch!==id)return;
            if(!pdf.numPages||pdf.numPages>500)throw Error();
            doc=pdf;
            for(let i=1;i<=doc.numPages;i++)page.add(new Option('Pagina '+i+' di '+doc.numPages,String(i)));
        }else{
            const result=await readSheet(bytes,extension==='csv');
            if(batch!==id)return;
            if(!result?.length) throw Error();
            sheets=result;
            for(const [i,sheet] of sheets.entries())page.add(new Option(sheet.name,String(i)));
        }
        get('view').hidden=false;
        await show();
    }catch{
        if(batch===id){clear();fail('File non leggibile. Usa un PDF con testo non protetto o un foglio con intestazioni e fino a 1.000 righe. Puoi sempre compilare la bozza a mano.')}
    }
});
const key=s=>s.toLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu,'').replace(/[^a-z0-9]/g,'');
const aliases={
    operator_slug:['operatore','gestore','brand'],code:['codice','codice offerta','codice promo'],
    title_it:['titolo','offerta','nome offerta','denominazione','nome piano'],
    monthly:['canone','canone mensile','prezzo al mese','rata mensile','mensile','eur/mese'],
    upfront:['una tantum','costo iniziale','costi iniziali','anticipo','attivazione'],
    months:['durata','mesi','durata in mesi','durata mesi'],valid_from:['valida dal','dal','inizio','data inizio','decorrenza'],
    valid_until:['valida fino al','al','scadenza','fine','data fine','valida al'],
    description_it:['descrizione','include','contenuti','cosa comprende'],
    requirements_it:['condizioni','requisiti','vincoli']
};
function normalize(field,value) {
    const plain=value.trim();
    if(!plain)return '';
    if(field==='operator_slug'){
        if(!draft.elements.operator_slug.options)return '';
        const option=Array.from(draft.elements.operator_slug.options).find(o=>o.value&&(key(o.text)===key(plain)||key(o.value)===key(plain)));
        return option?.value||'';
    }
    if(field==='monthly'||field==='upfront'){
        // Never join two prices or turn a discount into a positive charge.
        const amount=plain.match(/^(?:(?:€|eur(?:o)?)\s*)?(\d{1,6}(?:[.,]\d{1,2})?)\s*(?:€|eur(?:o)?)?\s*(\/\s*mese|al\s+mese)?$/i);
        if(!amount||field==='upfront'&&amount[2])return '';
        return amount[1].replace('.',',');
    }
    if(field==='months')return plain.match(/^(\d{1,3})(?:\s*mesi)?$/i)?.[1]||'';
    if(field==='code')return /^[a-z0-9][a-z0-9_-]{0,63}$/i.test(plain)?plain.toLowerCase():'';
    if(field.startsWith('valid_')){
        const match=plain.match(/^(\d\d?)[.\/-](\d\d?)[.\/-](\d{4})$/);
        const iso=match?match[3]+'-'+match[2].padStart(2,'0')+'-'+match[1].padStart(2,'0'):plain;
        if(!/^\d{4}-\d\d-\d\d$/.test(iso))return '';
        const dt=new Date(iso);
        return !Number.isNaN(dt.getTime())&&dt.toISOString().slice(0,10)===iso?iso:'';
    }
    return plain.length<=draft.elements[field].maxLength?plain:'';
}
function extract(input){
    const rows=input.split(/\n/).map(x=>x.trim()).filter(Boolean);
    const candidates={};
    const suggest=(field,val)=>{
        const normalized=normalize(field,val);
        if(normalized)(candidates[field]??=new Set()).add(normalized);
    };
    function fromHeading(label,value) {
        for(const [field,labels] of Object.entries(aliases)){
            if([...labels,field].some(alias=>key(alias)===key(label)))suggest(field,value);
        }
    }
    if(sheets){
        const items=sheets[Number(page.value)].rows;
        const values=items[Number(row.value)].line;
        items[0].line.forEach((heading,i)=>{if(heading&&values[i])fromHeading(heading,values[i])});
        return candidates;
    }
    for(const line of rows){
        const pair=line.match(/^([^:]{1,55}):\s*(.+)$/);
        if(pair)fromHeading(pair[1],pair[2]);
        const duration=line.match(/\bdal\s+(\d{1,2}\/\d{1,2}\/\d{4})\s+al\s+(\d{1,2}\/\d{1,2}\/\d{4})/i);
        if(duration){suggest('valid_from',duration[1]);suggest('valid_until',duration[2])}
        // Free text is only usable when the whole line is one explicit monthly charge.
        if(!pair && /(?:\/\s*mese|al\s+mese)$/i.test(line)){
            suggest('monthly',line.replace(/^(?:canone|rata|prezzo)(?:\s+mensile)?\s+/i,''));
        }
        const months=line.match(/\bper (\d{1,3}) mesi\b/i);
        if(months)suggest('months',months[1]);
    }
    return candidates;
}
get('review').addEventListener('click',()=>{
    status.setAttribute('role','status');
    const selected=text.value.slice(text.selectionStart,text.selectionEnd).trim()||text.value;
    if(!selected){fail('Scegli una pagina con testo o compila a mano.');return}
    const candidates=extract(selected);
    const container=get('fields');container.replaceChildren();
    let ambiguous=0;
    for(const [field,label] of Object.entries(names)){
        if(!draft.elements[field])continue;
        if(field==='internal_ref'){
            const sheet=sheets?.[Number(page.value)];
            const suffix=doc?'P'+page.value:'F'+sheet.number+'-R'+sheet.rows[Number(row.value)].pos;
            candidates[field]=new Set([ref+'-'+suffix]);
        }
        const values=candidates[field];
        if(!values)continue;
        if(values.size!==1){ambiguous++;continue}
        const value=[...values][0];
        const node=document.createElement('label');
        const check=document.createElement('input');check.type='checkbox';check.value=value;check.dataset.target=field;
        const displayValue=field==='operator_slug'?Array.from(draft.elements.operator_slug.options).find(o=>o.value===value).text:value;
        node.append(check,document.createTextNode(' '+label+' · '+displayValue));container.append(node);
    }
    get('preview').hidden=false;
    const found=container.children.length;
    get('apply').disabled=!found;
    status.textContent=(found?'Controlla i suggerimenti e scegli i campi.':'Nessun dato riconosciuto. Compila i campi manualmente.')
        +(ambiguous?' Ignorati i campi con più valori. Seleziona una sola proposta.':'');
});
get('apply').addEventListener('click',()=>{
    const fields=get('fields').querySelectorAll('input:checked');
    if(!fields.length){fail('Scegli almeno un campo da trasferire.');return}
    for(const check of fields)draft.elements[check.dataset.target].value=check.value;
    status.textContent='Campi compilati. Verifica gli importi e riscrivi le condizioni per il pubblico prima di salvare.';
    draft.elements.operator_slug.focus();
});
page.addEventListener('change',show);
row.addEventListener('change',contentForRow);
get('clear').addEventListener('click',clear);
window.addEventListener('pagehide',clear);
box.hidden=false;
