// Deliberately limited to the disposable refactor database, never to the development clone.
import fs from 'node:fs';
import path from 'node:path';
import { spawnSync } from 'node:child_process';
import assert from 'node:assert/strict';
import { randomBytes } from 'node:crypto';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const base = 'http://127.0.0.1:18090';
const php = code => {
    const guard = String.raw`require 'app/bootstrap.php';
    if (config('app.env') !== 'local' || config('database.host') !== '127.0.0.1'
        || config('database.database') !== 'bisped_refactor' || config('app.url') !== 'http://127.0.0.1:18090') exit(2);
    $db = \App\Core\Database::connection();`;
    const run = spawnSync(process.env.BISPED_TEST_PHP || path.resolve(root, '../../runtime/php/php.exe'),
        ['-c', '.local/php.ini', '-r', guard + code], { cwd: root, encoding: 'utf8', windowsHide: true });
    assert.equal(run.status, 0, 'Disposable lab required');
    return JSON.parse(run.stdout);
};
php('echo json_encode(true);');
const attr = (tag, name) => tag.match(new RegExp('\\b' + name + '="([^"]*)"','i'))?.[1] ?? '';
const session = async (route, action) => {
    const page = await fetch(base + route, {redirect:'manual'});
    const cookie = page.headers.getSetCookie().map(s=>s.split(';')[0]).join('; ');
    assert.equal(page.status, 200, route.split('?')[0]);
    const html = await page.text();
    const form = [...html.matchAll(/<form\b[\s\S]*?<\/form>/gi)].map(m=>m[0]).find(t=>attr(t,'action')===action);
    assert.ok(form, 'Rendered form for ' + action);
    const body = new URLSearchParams();
    for(const [input] of form.matchAll(/<input\b[^>]*>/gi)){
        if (attr(input,'name')) body.set(attr(input,'name'),attr(input,'value'));
    }
    for (const [,field,options] of form.matchAll(/<select\b[^>]*name="(topic|service_type)"[^>]*>([\s\S]*?)<\/select>/gi)) {
        const selected=options.match(/<option\b[^>]*\bselected\b[^>]*>/i);
        if (selected) body.set(field,attr(selected[0],'value'));
    }
    for (const [,field,text] of form.matchAll(/<textarea\b[^>]*name="(message|notes)"[^>]*>([\s\S]*?)<\/textarea>/gi)) {
        if (text.trim()) body.set(field,text.trim());
    }
    assert.ok(body.get('csrf_token'));
    return {
        body,
        send: async () => {
            const post = await fetch(base + action,{method:'POST',headers:{cookie,origin:base},body,redirect:'manual'});
            if (post.status === 200) return post.text();
            assert.ok([302,303].includes(post.status), action+' HTTP '+post.status);
            const to = new URL(post.headers.get('location'),base);
            assert.equal(to.origin, base);
            const result = await fetch(to,{headers:{cookie},redirect:'manual'});
            assert.equal(result.status, 200);
            return result.text();
        },
    };
};
const prefix = randomBytes(6).toString('hex');
const throttlePath = path.join(root,'storage/cache/spam_throttle.json');
const originalThrottle = fs.existsSync(throttlePath) ? fs.readFileSync(throttlePath) : null;
const reset = () => {
    if (fs.existsSync(throttlePath)) {
        const rows = JSON.parse(fs.readFileSync(throttlePath,'utf8'));
        delete rows['127.0.0.1'];
        fs.writeFileSync(throttlePath,JSON.stringify(rows));
    }
};
const pause = () => new Promise(resolve=>setTimeout(resolve,3500));
const cases = [
    ['/teleassistenza','/contatti','support'],
    ['/en/remote-support','/en/contact','support'],
    ['/','/newsletter','newsletter'],
    ['/en/','/en/newsletter','newsletter'],
    ['/contatti','/contatti','contact'],
    ['/en/contact','/en/contact','contact'],
    ['/recesso','/recesso','withdrawal'],
    ['/en/withdrawal','/en/withdrawal','withdrawal'],
    ['/appuntamenti','/appuntamenti','appointment'],
    ['/en/appointments','/en/appointments','appointment'],
    ['/contatti?service=GM','/contatti','contact',['Preventivo prodotto','PC su misura']],
    ['/contatti?mobile=sim&attuale=tim&gestore=fastweb','/contatti','contact',['Telefonia','TIM','Fastweb']],
    ['/appuntamenti?service=EN&utenza=power&motivo=change','/appuntamenti','appointment',['Energia','Cambiare fornitore']],
    ['/en/contact?service=EN&fornitore=iren&motivo=bill','/en/contact','contact',['Energia','Iren']],
    ['/appuntamenti?service=GM','/appuntamenti','appointment',['Consulenza acquisto']],
    ['/en/appointments?service=AI','/en/appointments','appointment',['AI Agent']],
    ['/en/appointments?mobile=fibra','/en/appointments','appointment',['Connettivita']],
];
try {
    const sessions = await Promise.all(cases.map(([route,action])=>session(route,action)));
    const invalid = await session('/teleassistenza','/contatti');
    await pause();
    for (const [i,[route,action,kind,retail]] of cases.entries()) {
        if (i%5 === 0) reset();
        const {body,send} = sessions[i];
        assert.ok(body.get('form_ts'));
        body.set('name','Prova Locale');
        const email = prefix + i + '@example.invalid';
        body.set('email',email);
        if (retail) {
            assert.equal(body.get(kind==='appointment'?'service_type':'topic'),retail[0]);
            for(const word of retail.slice(1))assert.ok(body.get(kind==='appointment'?'notes':'message')?.includes(word));
        }
        if (kind === 'appointment') {
            if (!retail) body.set('service_type','Assistenza tecnica');
            body.set('meeting_type','negozio');
            body.set('date','2039-10-10');
            body.set('time','11:30');
        } else if (kind !== 'newsletter') {
            if (!retail) body.set('message','Richiesta di prova per il laboratorio.');
            if (kind === 'withdrawal') body.set('contract_ref','TEST-001');
            if (kind === 'support') body.set('operating_system','Windows 11');
        }
        const first = await send();
        const replay = await send();
        if (kind === 'newsletter') {
            const lookup = (action) => php(String.raw`$stmt=$db->prepare("SELECT * FROM newsletter_subscribers WHERE email=?");
                $stmt->execute(['`+email+String.raw`']); $row=$stmt->fetch();
                if (!$row) exit(3);
                $n=new \App\Services\Contact\Newsletter($db,config('app.key'));
                echo json_encode([$row['status'],$n->token('`+action+String.raw`',$row['generation']),
                    (int)$db->query("SELECT COUNT(*) FROM newsletter_events WHERE subscriber_id=".(int)$row['id'])->fetchColumn()]);`);
            let previous='pending';
            for(const [event,status,num] of [['confirm','active',2],['unsubscribe','revoked',3]]) {
                const [current,token,n] = lookup(event);
                assert.equal(current,previous);
                assert.equal(n,num-1);
                const link = action+'/'+event;
                const click = await session(link+'?token='+token,link);
                assert.equal(lookup(event)[0],previous,'GET must not mutate consent');
                await click.send();
                assert.equal(lookup(event)[0],status);
                assert.equal(lookup(event)[2],num);
                previous=status;
            }
        } else {
            const table = kind === 'appointment' ? 'appointment_requests' : 'contact_messages';
            const rows = php(`$q=$db->prepare("SELECT r.*,s.reference,(SELECT COUNT(*) FROM contact_outbox o WHERE o.entity_id=r.id AND o.job_type LIKE ?) jobs
             FROM `+table+` r JOIN web_submissions s ON s.entity_id=r.id AND s.kind=? WHERE r.email=?");
             $q->execute(['`+kind+`.%','`+kind+`','`+email+`']);echo json_encode($q->fetchAll());`);
            assert.equal(rows.length,1, route+' must store one row');
            assert.equal(Number(rows[0].jobs),2);
            if (retail) {
                if(kind==='appointment')assert.equal(rows[0].service_type,retail[0]);
                else assert.equal(rows[0].sector,{'Preventivo prodotto':'it',Telefonia:'tlc',Energia:'energia'}[retail[0]]);
                for(const word of retail.slice(1)){
                    assert.ok((kind==='appointment'?rows[0].notes:rows[0].message).includes(word),route+' store needs');
                }
            }
            if(kind==='support') assert.ok(rows[0].message.includes('Windows 11'));
            assert.ok(first.includes(rows[0].reference), route+' receipt missing');
            assert.ok(replay.includes(rows[0].reference), route+' replay missing receipt');
        }
        console.log('PASS',route,kind);
    }
    invalid.body.set('name','Test');
    invalid.body.set('email','incomplete');
    invalid.body.set('message','Bozza con caratteri < & >.');
    const failed = await invalid.send();
    assert.ok(failed.includes('Bozza con caratteri &lt; &amp; &gt;.'),'Draft on validation failure');
    console.log('PASS escaped draft');
} finally {
    if (originalThrottle) fs.writeFileSync(throttlePath,originalThrottle);
    else if(fs.existsSync(throttlePath)) fs.unlinkSync(throttlePath);
}
