import fs from 'node:fs';
import path from 'node:path';
import {execFileSync} from 'node:child_process';
import {createHash} from 'node:crypto';

const root=process.cwd();
const out=path.join(root,'.local','release');
if (fs.existsSync(out)) throw new Error('Pacchetto già esistente. Usare un checkout pulito.');
const files=execFileSync('git',['ls-files','-z','--','.htaccess','app','public','database','scripts'],{encoding:'utf8',maxBuffer:16*1024*1024})
    .split('\0').filter(f=>f && !f.endsWith('/.gitkeep') && !['public/_setup-check.php','public/install.php'].includes(f) && !/^scripts\/(?:dev\/|frontend\/|test-)/.test(f));
if (!['.htaccess','app/bootstrap.php','public/index.php','public/admin.php','scripts/migrate-release.php','database/schema.sql'].every(f=>files.includes(f))) throw Error('Pacchetto incompleto');
// Keep legacy directory entries in the FTPS state without ever copying their contents.
// In particular, storage contains live logs, locks and the server's own working files.
for (const dir of ['storage','deploy/systemd','docs']) fs.mkdirSync(path.join(out,dir),{recursive:true});
const manifest=[];
for (const f of files) {
    if (/(^|\/)(?:\.env[^/]*|\.git[^/]*|node_modules|\.local)(?:\/|$)|\.(?:pem|key|p12|pfx|dump|bak|log|ini|sql\.gz)$/i.test(f) ||
        (f.endsWith('.sql') && f!=='database/schema.sql') || !fs.lstatSync(f).isFile()) throw Error('File inatteso '+f);
    const target=path.join(out,f);
    fs.mkdirSync(path.dirname(target),{recursive:true});
    fs.copyFileSync(f,target,fs.constants.COPYFILE_EXCL);
    manifest.push(createHash('sha256').update(fs.readFileSync(target)).digest('hex')+'  '+f);
}
fs.writeFileSync(path.join(root,'.local','release.sha256'),manifest.join('\n')+'\n');
console.log(manifest.length+' file di rilascio');
