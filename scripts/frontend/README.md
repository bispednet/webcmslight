# Frontend Bisped

Il sito usa PHP e file statici precompilati. Il server web non richiede Node, GD o un accesso esterno per acquisire font e fogli di stile. I file generati sono in `public/assets/css/utilities*.css`, `public/assets/fonts/` e `public/assets/storefront/`.

## Rigenerare gli asset

Dalla radice del progetto, installare le dipendenze in una cartella locale esclusa da Git. I comandi npm scaricano pacchetti solo durante la preparazione dell'ambiente.

```powershell
npm.cmd install --prefix .local/frontend --ignore-scripts --save-exact tailwindcss@3.4.17 @fontsource/barlow@6.0.1 @fontsource/montserrat@6.0.1 @fontsource/inter@6.0.1
node scripts/frontend/build-css.cjs
node scripts/frontend/build-fonts.cjs
php scripts/frontend/storefront.php
```

- Ricompilare i CSS dopo modifiche alle classi nei template o in JavaScript. Le classi generate per concatenazione richiedono un elenco esplicito in `tailwind.cjs`. I temi pubblico e amministrativo hanno colori e caratteri diversi.
- Ripubblicare le licenze OFL insieme ai font. Le famiglie sono Barlow e Montserrat per il sito e Inter per il gestionale.
- La conversione offline con GD e WebP usa la foto originale del negozio in `public/media/bisped/fronte_negozio_bisped.png` senza modificarla. Le tre varianti servono solo quella foto. Un'immagine sostitutiva impostata nel CMS mantiene il proprio URL.
- Quando si distribuiscono file nuovi, aggiornare i riferimenti di versione nei layout o invalidare la relativa cache.

## Prove su copia locale già avviata

Usare un database isolato con dati dimostrativi. La prova del catalogo richiede almeno 60 risultati per `asus`, 30 smartphone, 30 prodotti gaming e un reparto `componenti`. Per misurare la home servono i media locali corrispondenti. La suite non avvia né arresta servizi. Richiede un sito HTTP di laboratorio su `127.0.0.1`, intercetta le chiamate ai servizi esterni e simula chat e tracciamento. I dati dei test non vengono inviati ai provider.

```powershell
npm.cmd install --prefix .local/frontend --ignore-scripts --save-exact playwright@1.64.1 axe-core@4.14.1
$env:NODE_PATH = (Resolve-Path .local/frontend/node_modules).Path
$env:PLAYWRIGHT_BROWSERS_PATH = (Join-Path (Get-Location) '.local/pw')
node .local/frontend/node_modules/playwright/cli.js install chromium firefox webkit
$env:BISPED_UI_URL = 'http://127.0.0.1:18090'
node scripts/frontend/test-ui.cjs
```

Con `BISPED_CHROME` si può indicare il percorso di un eseguibile Chrome già installato. Per un controllo mirato, aggiungere `chrome`, `firefox` o `webkit` al comando di test.

La verifica misura la somma di `encodedBodySize` registrata dal browser dopo il caricamento iniziale, con viewport in pixel CSS e DPR 1. La quantità dipende dalle immagini caricate in anticipo dal browser. I risultati di laboratorio sono distinti dai dati sul campo. Le regole axe vengono applicate alle cinque viste in Chrome e alle cinque viste a 390 px anche in Firefox e WebKit. Un controllo manuale con tastiera, zoom e lettore di schermo resta opportuno.
