// Only for the disposable refactor lab, with all outgoing workers disabled.
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { randomBytes } from 'node:crypto';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const base = 'http://127.0.0.1:18090';
const guard = spawnSync(process.env.BISPED_TEST_PHP || path.resolve(root, '../../runtime/php/php.exe'),
    ['-c','.local/php.ini','-r',String.raw`define('BISPED_SKIP_DB_BOOTSTRAP', true); require 'app/bootstrap.php';
    if (config('app.env') !== 'local' || config('database.host') !== '127.0.0.1' || config('database.socket')
        || config('database.database') !== 'bisped_refactor' || config('app.url') !== 'http://127.0.0.1:18090'
        || App\Services\Security\SpamGuard::isEnabled()) exit(2);`],
    { cwd:root, windowsHide:true, encoding:'utf8' });
assert.equal(guard.status,0,'Synthetic environment required');
const cookies = new Map();
async function request(endpoint, fields = null, status = 200) {
    const response = await fetch(base + endpoint, {
        method: fields ? 'POST' : 'GET', redirect:'manual',
        headers:{ cookie: [...cookies].map(x => x.join('=')).join('; '), origin:base },
        body:fields ? new URLSearchParams(fields) : undefined,
    });
    for (const raw of response.headers.getSetCookie()) {
        const [k,v] = raw.split(';')[0].split('=');
        cookies.set(k,v);
    }
    const body = await response.text();
    assert.equal(response.status,status,endpoint);
    assert.ok(!/(Fatal error|Uncaught Error|Warning:|Parse error)/i.test(body),'PHP response');
    return { body, headers: response.headers };
}
function hidden(body, marker) {
    const form = [...body.matchAll(/<form\b[\s\S]*?<\/form>/gi)].map(m=>m[0]).find(f=>f.includes(marker));
    assert.ok(form, 'Form not found');
    const attr = (input, name) => input.match(new RegExp('\\b' + name + '="([^"]*)"','i'))?.[1] ?? '';
    const data = {};
    for (const [input] of form.matchAll(/<input\b[^>]*>/gi)) {
        if (attr(input,'type') === 'hidden') data[attr(input,'name')] = attr(input,'value');
    }
    assert.ok(data.csrf_token,'Missing CSRF');
    return data;
}

const query = '?utm_source=guida&utm_medium=qr&utm_campaign=piombino_stagione&utm_content=gd_01';
const tasks = ['/teleassistenza','/en/remote-support','/appuntamenti','/en/appointments','/en/contact','/contatti'];
let contact;
for (const page of tasks) {
    const { body } = await request(page + query);
    const data = hidden(body,'name="form_ts"');
    for (const [name,value] of new URLSearchParams(query)) assert.equal(data[name],value,page);
    if (page === '/contatti') contact = data;
}
const invalid = hidden((await request('/contatti'+query.replace('guida','unknown'))).body,'name="form_ts"');
assert.equal(invalid.utm_source,undefined);
console.log('PASS 6 moduli IT/EN senza JavaScript, query non ammessa ignorata');
const name = 'campaign-lab-' + randomBytes(6).toString('hex');
await new Promise(resolve=>setTimeout(resolve,3500));
const result = await request('/contatti',{...contact,name,email:name+'@example.invalid',consent_privacy:'1',
    message:'Verifica offline campagna',topic:'Soluzioni aziendali'},302);
assert.equal(result.headers.get('location'),'/contatti');
const login = hidden((await request('/login')).body,'name="password"');
const password = JSON.parse(fs.readFileSync(path.join(root,'.local/environment.json'),'utf8')).test_admin;
assert.ok(typeof password==='string' && password.length>0);
assert.equal((await request('/login',{...login,email:'test@example.invalid',password},302)).headers.get('location'),'/admin/dashboard');
const page = '/admin/commercial?q='+name;
const form = hidden((await request(page+'&campaign=BB-GD01')).body,'name="ref"');
assert.ok(form.ref.startsWith('contact-'));
console.log('PASS Richiesta BB-GD01 in coda, ricerca con filtro origine');
await request('/admin/commercial',{...form,sector:'it',stage:'won',campaign_override:'IT-LI01',owner:'Test',
    minutes_spent:'40',margin:'25,00',was_quoted:'1',payment_reconciled:'1'},302);
assert.ok((await request(page+'&campaign=IT-LI01')).body.includes('value="'+form.ref+'"'));
const report = await request('/admin/commercial?report=campaigns');
assert.ok(report.body.includes('IT-LI01') && report.body.includes('Risultati campagne'));
const cost = hidden(report.body,'value="campaign_cost"');
const campaign = 'SA-SN01';
const month = '2171-09';
const costSave = await request('/admin/commercial',{...cost,campaign,month,cost:'2,50',production_minutes:'15'},302);
assert.equal(costSave.headers.get('location'),'/admin/commercial?report=campaigns&month='+month);
assert.ok((await request('/admin/commercial?report=campaigns&month='+month)).body.includes('2,50'));
console.log('PASS Origine manuale, incasso e costo mensile');
const csv = await request('/admin/commercial?report=csv');
assert.ok(csv.headers.get('content-type').includes('text/csv') && csv.headers.get('cache-control').includes('no-store'));
assert.ok(csv.body.includes('IT-LI01;') && !csv.body.includes('@') && !csv.body.includes(name) && !csv.body.includes('<html'));
await request('/admin/commercial?report=csv&month=bad',null,400);
console.log('PASS CSV aggregato privato senza nominativi o recapiti, mese validato');
