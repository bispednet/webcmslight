// Local integration only. Generates disposable identities, never uses a real operator's credentials.
import assert from 'node:assert/strict';
import {randomBytes} from 'node:crypto';
import {spawnSync} from 'node:child_process';
import path from 'node:path';
import {fileURLToPath} from 'node:url';

const root = fileURLToPath(new URL('../../', import.meta.url));
const php = process.env.BISPED_TEST_PHP || path.resolve(root, '../../runtime/php/php.exe');
const origin = 'http://127.0.0.1:18090';
const run = randomBytes(9).toString('hex');
const identities = Object.fromEntries(['admin','commesso','cliente'].map(role => [role, {
    email:'cms-'+role+'-'+run+'@example.invalid', password:randomBytes(24).toString('hex'),
}]));
function database(sql, args=[], mode='rows') {
    const bootstrap = "define('BISPED_SKIP_DB_BOOTSTRAP', true); require 'app/bootstrap.php';"
        + "if(config('app.env')!=='local'||config('app.url')!=='http://127.0.0.1:18090'"
        + "||config('database.host')!=='127.0.0.1'||(int)config('database.port')!==3307||config('database.socket')"
        + "||config('database.database')!=='bisped_refactor') exit(2);"
        + "$db=\\App\\Core\\Database::connection(); [$sql,$data,$mode]=json_decode(stream_get_contents(STDIN),true);"
        + "if ($mode==='create') $data[1]=password_hash($data[1],PASSWORD_DEFAULT);"
        + "$stmt=$db->prepare($sql); $stmt->execute($data);"
        + "echo json_encode($mode==='rows'?$stmt->fetchAll(PDO::FETCH_COLUMN):$db->lastInsertId());";
    const result = spawnSync(php, ['-c','.local/php.ini','-r',bootstrap], {
        cwd:root, windowsHide:true, input:JSON.stringify([sql,args,mode]), encoding:'utf8',
    });
    assert.equal(result.status, 0, 'Requires synthetic local database and the local PHP CLI.');
    return JSON.parse(result.stdout);
}
function csrf(html, action) {
    const form = (html.match(/<form\b[\s\S]*?<\/form>/gi)||[]).find(f=>f.includes('action="'+action+'"'));
    const token = form?.match(/name="csrf_token"\s+value="([a-f0-9]{64})"/)?.[1];
    assert.ok(token, 'Missing form token for '+action);
    return token;
}
function browser() {
    const cookies = new Map();
    const request = async (route, expected=200, fields=null, type='form') => {
        const headers = {origin, cookie:[...cookies].map(([key,v])=>key+'='+v).join('; ')};
        if (type !== 'form') headers.accept = 'application/json';
        if (type === 'json') headers['content-type'] = 'application/json';
        const response = await fetch(origin+route, {
            method:fields===null?'GET':'POST', redirect:'manual', headers,
            body:fields===null?undefined:type==='json'?JSON.stringify(fields):new URLSearchParams(fields),
        });
        for (const raw of response.headers.getSetCookie()) {
            const [key,v] = raw.split(';')[0].split('=');
            cookies.set(key,v);
        }
        assert.equal(response.status,expected,route+' returned '+response.status);
        if (route.startsWith('/admin/')) assert.match(response.headers.get('cache-control')||'',/no-store/);
        const html = await response.text();
        assert.ok(!/(Fatal error|Uncaught Error|Warning:|Parse error)/i.test(html),'PHP error: '+route);
        if (expected===302) return response.headers.get('location');
        return html;
    };
    const login = async (role) => {
        const token = csrf(await request('/login'), '/login');
        const prior = [...cookies.values()].join('.');
        const where = await request('/login',302,{...identities[role],csrf_token:token});
        assert.equal(where, role==='cliente'?'/area-clienti':'/admin/dashboard');
        assert.ok(prior !== [...cookies.values()].join('.'),'Session was not rotated');
    };
    return {request,login};
}
const {admin,commesso,cliente} = identities;
database('SELECT 1');
try {
    for (const role of ['admin','commesso']) {
        const {email,password} = identities[role];
        const id = database("INSERT INTO users (email,password_hash,display_name) VALUES (?,?,'CMS fixture')",[email,password],'create');
        database('INSERT INTO user_roles(user_id,role_key) VALUES (?,?)',[id,role],'exec');
    }
    const a=browser(), s=browser(), c=browser();
    assert.equal(await a.request('/admin/dashboard',302),'/login');
    await a.request('/admin/api/toggle-mode',403,{enabled:true},'json');
    const signup = async (fields, url) => {
        const token=csrf(await c.request('/register'),'/register');
        assert.equal(await c.request('/register',302,{name:'CMS fixture',csrf_token:token,...fields}),url);
    };
    await signup({...admin, password:cliente.password},'/login');
    await signup(cliente,'/area-clienti');
    await signup({...cliente, password:admin.password},'/login');
    await c.login('cliente');
    assert.equal(await c.request('/admin/dashboard',302),'/login');
    assert.deepEqual(database('SELECT role_key FROM user_roles r JOIN users u ON u.id=r.user_id WHERE u.email=?',[cliente.email]),['cliente']);
    console.log('PASS registration creates only customers and preserves existing passwords');

    await s.login('commesso');
    for (const route of ['dashboard','commercial','marketing','messages','appointments','products','posts']) {
        const html = await s.request('/admin/'+route);
        assert.ok(!/\/admin\/(?:products|posts)\/(?:create|edit|delete)|\/calendar\/connect|\/admin\/notifications\//.test(html),
            'Privileged controls visible on '+route);
    }
    for (const route of ['telephony','settings','payments','knowledge','products/create','posts/create','ingest','ai-concierge']) {
        await s.request('/admin/'+route,403);
    }
    for (const [route,action] of [['telephony','approve'],['telephony','draft'],['marketing','profiles'],['marketing','approve'],['commercial','campaign_cost'],
        ['media/upload',''],['notifications/1/retry',''],['appointments/calendar/connect','']]) {
        await s.request('/admin/'+route,403,{action,csrf_token:csrf(await s.request('/admin/appointments'),'/auth/logout')});
    }
    await s.request('/admin/api/toggle-mode',403,{enabled:true},'json');
    database('DELETE FROM user_roles WHERE user_id=(SELECT id FROM users WHERE email=?)',[commesso.email],'exec');
    assert.equal(await s.request('/admin/dashboard',302),'/login');
    console.log('PASS staff read-only views, restricted actions and immediate role revocation');

    await a.login('admin');
    const appointments = await a.request('/admin/appointments');
    const sessionCount = () => +database('SELECT COUNT(*) FROM admin_sessions s JOIN admins a ON a.id=s.admin_id WHERE a.email=?',[admin.email])[0];
    assert.equal(sessionCount(),1);
    await a.request('/admin/settings',403,{'csrf_token[]':'invalid'});
    await a.request('/auth/logout',403,{});
    await a.request('/admin/dashboard');
    const toggle = '/admin/api/toggle-mode';
    const token = csrf(appointments,'/auth/logout');
    const enabled = JSON.parse(await a.request(toggle,200,{enabled:true,csrf:token},'json'));
    assert.equal(enabled.enabled,true);
    await a.request(toggle,403,{enabled:false,csrf:token},'json');
    const disabled = JSON.parse(await a.request(toggle,200,{enabled:false,csrf:enabled.csrf},'json'));
    assert.equal(disabled.enabled,false);
    await a.request('/admin/api/update-field',403,{csrf:disabled.csrf},'json');
    const upload = '/admin/media/upload';
    const error = JSON.parse(await a.request(upload,422,{csrf_token:disabled.csrf},'ajax'));
    assert.equal(error.ok,false);
    assert.ok(error.csrf && error.csrf!==disabled.csrf);
    await a.request(upload,422,{csrf_token:error.csrf},'ajax');
    assert.equal(await a.request('/auth/logout',302,{csrf_token:csrf(await a.request('/admin/appointments'),'/auth/logout')}),'/login');
    assert.equal(sessionCount(),0);
    console.log('PASS CSRF, inline mode, media token renewal and logout');

    await a.login('admin');
    await a.login('cliente');
    assert.equal(sessionCount(),0);
    assert.equal(await a.request('/admin/dashboard',302),'/login');
    await a.login('admin');
    database('UPDATE admin_sessions s JOIN admins a ON a.id=s.admin_id SET s.expires_at=NOW() WHERE a.email=?',[admin.email],'exec');
    assert.equal(await a.request('/admin/dashboard',302),'/login');
    await a.login('admin');
    database("UPDATE users SET status='disabled' WHERE email=?",[admin.email],'exec');
    assert.equal(await a.request('/admin/dashboard',302),'/login');
    console.log('PASS identity change, expiry and deactivation');
} finally {
    for (const {email} of Object.values(identities)) {
        database('DELETE FROM admins WHERE email=?',[email],'exec');
        database('DELETE FROM users WHERE email=?',[email],'exec');
    }
}
