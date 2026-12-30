// npm install --prefix .local/frontend --ignore-scripts --save-exact tailwindcss@3.4.17
// node scripts/frontend/build-css.cjs
const {spawnSync} = require('node:child_process');
const path = require('node:path');
const root = path.resolve(__dirname, '../..');
const tw = path.join(root, '.local/frontend/node_modules/tailwindcss');
if (require(path.join(tw, 'package.json')).version !== '3.4.17') throw new Error('Expected Tailwind 3.4.17');
for (const theme of ['public', 'admin']) {
    const out = 'public/assets/css/utilities' + (theme === 'admin' ? '-admin' : '') + '.css';
    const result = spawnSync(process.execPath, [path.join(tw, 'lib/cli.js'),
        '-c', 'scripts/frontend/tailwind.cjs', '--minify', '-o', out],
        {cwd: root, env: {...process.env, BISPED_CSS: theme}, stdio: 'inherit'});
    if (result.status !== 0) throw result.error || new Error('Tailwind build failed');
}
