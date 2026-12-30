// HTTP regression for the synthetic refactor runner. No production settings, shell jobs or external requests.
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { randomBytes } from 'node:crypto';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const base = 'http://127.0.0.1:18090';
const database = (sql, args=[], mode='rows') => {
    const code = String.raw`require 'app/bootstrap.php';
    if (config('app.env') !== 'local' || config('database.host') !== '127.0.0.1'
        || config('database.database') !== 'bisped_refactor' || config('app.url') !== 'http://127.0.0.1:18090') exit(2);
    $db = \App\Core\Database::connection();
    [$sql,$data,$mode]=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
    if ($mode==='staff') $data[1]=password_hash($data[1],PASSWORD_DEFAULT);
    $stmt=$db->prepare($sql);$stmt->execute($data);
    echo json_encode($mode==='rows'?$stmt->fetchAll():$db->lastInsertId());`;
    const run = spawnSync(process.env.BISPED_TEST_PHP || path.resolve(root, '../../runtime/php/php.exe'),
        ['-c','.local/php.ini','-r',code],{cwd:root,windowsHide:true,encoding:'utf8',input:JSON.stringify([sql,args,mode])});
    assert.equal(run.status,0,'Synthetic database required');
    return JSON.parse(run.stdout);
};
database('SELECT 1');
const adminPass = JSON.parse(fs.readFileSync(path.join(root,'.local/environment.json'),'utf8')).test_admin;
assert.ok(typeof adminPass==='string' && adminPass.length>0);
const runId = randomBytes(8).toString('hex');
const staffEmail = 'sales-'+runId+'@example.invalid';
const staffPass = randomBytes(32).toString('hex');
const field = (tag,name) => tag.match(new RegExp('\\b'+name+'="([^"]*)"','i'))?.[1]??'';
function form(html, marker) {
    const match = [...html.matchAll(/<form\b[\s\S]*?<\/form>/gi)].map(m=>m[0]).find(f=>f.includes(marker));
    assert.ok(match, 'Form not found: '+marker);
    const fields = {};
    for(const [input] of match.matchAll(/<input\b[^>]*>/gi)){
        if (field(input,'type')==='hidden') fields[field(input,'name')]=field(input,'value');
    }
    assert.ok(fields.csrf_token,'Missing CSRF');
    return fields;
}
async function login(email,password) {
    const cookies = new Map();
    const request = async (endpoint,values=null,expected=200) => {
        const response = await fetch(base+endpoint,{
            method:values?'POST':'GET',redirect:'manual',
            headers:{cookie:[...cookies].map(x=>x.join('=')).join('; '),origin:base},
            body:values?new URLSearchParams(values):undefined,
        });
        for (const raw of response.headers.getSetCookie()) {
            const [k,v] = raw.split(';')[0].split('=');
            cookies.set(k,v);
        }
        const text = await response.text();
        assert.equal(response.status,expected,endpoint+' returned '+response.status);
        assert.ok(!/(Fatal error|Uncaught Error|Warning:|Parse error)/i.test(text),'PHP error: '+endpoint);
        return values?response.headers.get('location'):text;
    };
    const fields = form(await request('/login'),'name="password"');
    assert.equal(await request('/login',{...fields,email,password},302),'/admin/dashboard');
    console.log('PASS login',email===staffEmail?'commesso':'admin');
    return request;
}
async function commercial(request, role) {
    const name = 'cliente-'+role+'-'+runId;
    const id = database("INSERT INTO contact_messages(name,email,message) VALUES (?,?,?)",
        [name,name+'@example.invalid','Richiesta fibra sintetica'],'insert');
    const page = '/admin/commercial?q='+name;
    for (const stage of ['qualified','won']) {
        const fields = form(await request(page),'value="contact-'+id+'"');
        const owner = 'prova '+role;
        const values = {...fields,sector:'tlc',stage,owner,priority:'1',minutes_spent:'24',margin:'35,00',
            next_action:'Verificare copertura locale',due_at:'2039-10-10T12:00'};
        assert.equal(await request(page,values,302),'/admin/commercial');
        const rows = database("SELECT c.stage,c.owner,c.margin,c.responded_at,a.email FROM commercial_cases c JOIN admins a ON c.updated_by=a.id WHERE c.source='contact' AND c.source_id=?",[id]);
        assert.equal(rows.length,1,'Case not recorded');
        assert.equal(rows[0].stage,stage);
        assert.equal(rows[0].owner,owner);
        assert.equal(rows[0].email,role==='admin'?'test@example.invalid':staffEmail);
        assert.equal(Number(rows[0].margin),35);
        if(stage==='won') assert.ok(rows[0].responded_at);
        assert.ok((await request(page)).includes('Pratica aggiornata.'));
    }
    console.log('PASS /admin/commercial',role,'create + update');
}
async function knowledge(request) {
    const endpoint = '/admin/knowledge';
    const item = {title:'Fonte '+runId,origin:'manual',locale:'it',sector:'tlc',keywords:'fibra '+runId,
        content:'Testo della fonte di prova.',url:'https://example.invalid/'+runId};
    const query = () => database('SELECT r.source_id,r.state,s.is_active FROM knowledge_reviews r JOIN ai_knowledge_sources s ON s.id=r.source_id WHERE s.title=?',[item.title])[0];
    const draft = form(await request(endpoint),'name="json"');
    assert.equal(await request(endpoint,{...draft,json:JSON.stringify([item])},302),endpoint);
    const row = query();
    assert.equal(row?.state,'draft');
    assert.equal(Number(row.is_active),0);
    for(const [action,state] of [['approve','approved'],['withdraw','withdrawn']]) {
        const fields = form(await request(endpoint),'name="id" value="'+row.source_id+'"');
        assert.ok(fields.hash);
        assert.equal(await request(endpoint,{...fields,action},302),endpoint);
        const found=query();
        assert.equal(found.state,state);
        assert.equal(Number(found.is_active),Number(action==='approve'));
    }
    console.log('PASS /admin/knowledge JSON draft + approve + withdraw');
}
async function queue(request) {
    const endpoint='/admin/ingest';
    const source='energia';
    const list=()=>database("SELECT id,state FROM editorial_runs WHERE source=? AND state IN ('queued','running')",[source]);
    const initial=list();
    assert.ok(initial.length<=1 && initial.every(r=>r.state==='queued'));
    const articles=()=>database('SELECT COUNT(*) AS n FROM blog_posts')[0].n;
    const before=articles();
    for(let i=0;i<2;++i){
        const fields=form(await request(endpoint),'/admin/ingest/run');
        assert.equal(await request(endpoint+'/run',{...fields,category:source},302),endpoint);
        const rows=list();
        assert.equal(rows.length,1);
        assert.equal(rows[0].state,'queued');
        assert.ok((await request(endpoint)).includes(i===0&&!initial.length?'Richiesta in coda':'Richiesta già in coda'));
    }
    assert.equal(articles(),before);
    console.log('PASS /admin/ingest queued once, no articles created');
}
const logout = async request => {
    const fields = form(await request('/admin/appointments'),'/auth/logout');
    await request('/auth/logout',fields,302);
};
const admin=await login('test@example.invalid',adminPass);
try {
    await knowledge(admin);
    await commercial(admin,'admin');
    await queue(admin);
    const appointments = await admin('/admin/appointments');
    assert.ok(!appointments.includes('/calendar/connect'));
    const formToken = form(appointments, '/auth/logout');
    assert.equal(await admin('/admin/appointments/calendar/connect', formToken, 302), '/admin/appointments');
    await admin('/auth/google/callback?state=cal.invalid&code=invalid', null, 302);
    await admin('/admin/appointments');
    console.log('PASS Calendar local disabled and invalid callback denied without losing login');
} finally { await logout(admin); }

const staffId=database("INSERT INTO users (email,password_hash,display_name) VALUES (?,?,'Staff test')",[staffEmail,staffPass],'staff');
try {
    database("INSERT INTO user_roles(user_id,role_key) VALUES (?,'commesso')",[staffId],'insert');
    const staff=await login(staffEmail,staffPass);
    try {
        await staff('/admin/knowledge',null,403);
        console.log('PASS /admin/knowledge commesso denied');
        await commercial(staff,'commesso');
    } finally { await logout(staff); }
} finally {
    database("DELETE FROM users WHERE id=? AND email=?",[staffId,staffEmail],'insert');
}
