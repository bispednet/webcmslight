import fs from 'node:fs';
import {spawnSync} from 'node:child_process';
import assert from 'node:assert/strict';
import {randomBytes} from 'node:crypto';

const tag='demo'+randomBytes(8).toString('hex');
const file='.local/'+tag+'.json';
function php(args,code=0){
    const p=spawnSync(process.env.BISPED_TEST_PHP || 'php',['-c','.local/php.ini',...args],{encoding:'utf8',windowsHide:true});
    assert.equal(p.status,code,p.stdout+p.stderr);
    return p.stdout;
}
function query(sql){
    return JSON.parse(php(['-r',String.raw`require "app/bootstrap.php"; if(config("app.env")!=="local" || config("database.host")!=="127.0.0.1" || config("database.database")!=="bisped_refactor") exit(2); echo json_encode(\App\Core\Database::connection()->query($argv[1])->fetchAll(PDO::FETCH_NUM));`,sql]));
}
assert.equal(query('SELECT 1')[0][0],1);
const url='https://example.invalid/'+tag;
const item={title:'Offerta fibra '+tag,summary:'20 euro al mese',link:url,date:'2026-10-10',kind:'offer'};
function run(items,state){
    fs.writeFileSync(file,JSON.stringify({connettivita:[{brand:'Test',enabled:true,type:'scrape',url,items}]}));
    php(['scripts/auto-update/ingest.php','--all','--fixture='+file,'--limit=2'],state==='error'?1:0);
    assert.equal(query('SELECT state FROM editorial_runs ORDER BY id DESC LIMIT 1')[0][0],state);
}
try{
    run([item,item],'drafts');
    run([item],'empty');
    run([{...item,summary:'21 euro al mese'}],'drafts');
    run(undefined,'error');
    const rows=query("SELECT slug,is_published FROM blog_posts WHERE source_url='"+url+"'");
    assert.equal(rows.length,2);
    for(const [slug,published] of rows){
        assert.equal(published,0);
        for (const prefix of ['/blog/','/en/blog/']) {
            const response=await fetch('http://127.0.0.1:18090'+prefix+slug,{redirect:'manual'});
            assert.equal(response.status,404);
        }
    }
    console.log('OK redazione, deduplica, aggiornamento, errore e bozze private IT/EN');
} finally { fs.rmSync(file,{force:true}); }
