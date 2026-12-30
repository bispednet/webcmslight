// npm install --prefix .local/frontend --ignore-scripts --save-exact @fontsource/barlow@6.0.1 @fontsource/montserrat@6.0.1 @fontsource/inter@6.0.1
// node scripts/frontend/build-fonts.cjs
const fs = require('node:fs');
const path = require('node:path');
const root = path.resolve(__dirname, '../..');
const output = path.join(root, 'public/assets/fonts');
fs.mkdirSync(output, {recursive: true});
for (const [sheet, families] of Object.entries({
    public: {barlow: [400, 600, 700, 800, 900], montserrat: [600, 800, 900]},
    admin: {inter: [400, 600, 700]}
})) {
    let css = '';
    for (const [family, weights] of Object.entries(families)) {
        const input = path.join(root, '.local/frontend/node_modules/@fontsource', family);
        if (require(path.join(input, 'package.json')).version !== '6.0.1') throw new Error('Expected Fontsource 6.0.1');
        fs.writeFileSync(path.join(output, family + '-LICENSE.txt'), fs.readFileSync(path.join(input,'LICENSE'),'utf8').replace(/[ \t]+$/gm,''));
        for (const weight of weights) {
            const source = fs.readFileSync(path.join(input, weight + '.css'), 'utf8');
            for (const face of source.match(/@font-face\s*{[^}]+}/g)) {
                const file = face.match(/\.\/files\/([\w-]+\.woff2)/)?.[1];
                if (!file || !file.includes('-latin-')) continue;
                fs.copyFileSync(path.join(input, 'files', file), path.join(output, file));
                css += face.replace('./files/', './') + '\n';
            }
        }
    }
    fs.writeFileSync(path.join(output, sheet + '.css'), css);
}
