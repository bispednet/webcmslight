# Sviluppo locale Windows di Bisped

La copia locale usa PHP 8.3.36 e MySQL 8.0.45 portatili nella cartella `runtime/`.
I programmi ascoltano solo su `127.0.0.1`. Node.js gestisce avvio, arresto,
raccolta delle email e protezione dell'anteprima condivisibile.

## Utilizzo quotidiano

- Aprire `Avvia-Locale.cmd` per avviare l’ambiente offline.
- Sito: <http://127.0.0.1:8080>.
- Catalogo: <http://127.0.0.1:8080/products>.
- Login CMS: <http://127.0.0.1:8080/login>.
- Credenziali di sviluppo: `.local/ACCESSI-LOCALI.txt`.
- Aprire `Arresta-Locale.cmd` per arrestare l'ambiente, incluso MySQL.

Salvare un file e aggiornare il browser per vedere la modifica. I contenuti
modificati dal CMS vengono salvati nel database `bisped_local` del PC.
Il collegamento MySQL per un editor esterno è `127.0.0.1:3307`.
Nome database, utente e password si trovano nel file privato degli accessi.

Per controllare avvio, stato e arresto dal terminale usare questi comandi.

```powershell
node scripts/dev/manage.mjs start --offline
node scripts/dev/manage.mjs status
node scripts/dev/manage.mjs stop
```

## Avvio offline e spostamento del progetto

Il comando `start` senza opzioni usa il profilo `offline`. Il gestore crea
`.local/managed/php.ini` e `.local/managed/mysql.ini` a ogni avvio dai percorsi
correnti del progetto. Anche dopo lo spostamento della cartella, i file INI del
vecchio percorso restano esclusi dall’avvio gestito. Servono il runtime locale,
il caricatore `.env.php` generato da `prepare-local.mjs`, la cartella privata
`.local/` e un database locale già inizializzato. Lo spostamento non richiede
una nuova importazione da produzione. Arrestare i processi prima di spostare i file.

Il profilo offline lascia inattivi proxy, tunnel, import Runner e provider AI.
Il server PHP disattiva le estensioni cURL e FTP, l’apertura di URL come file e
le connessioni via socket PHP. Il browser carica risorse dalla stessa origine.
I link esterni restano destinazioni reali quando si decide di aprirli. Il server
SMTP locale raccoglie i messaggi e il worker di produzione rifiuta l’invio in locale.
Queste impostazioni si applicano ai servizi avviati dal gestore. Gli script di
clonazione, download e verifica staging restano strumenti separati con accesso alla rete.

## Configurazione e dati

`scripts/dev/clone-production.mjs config-db` recupera via SSH il file originale
di configurazione in `.local/production.env.php` e crea un dump privato del DB
in `.local/backups/`. Il dump usa una transazione consistente senza lock delle
tabelle. Le credenziali MySQL non vengono passate nella riga di comando.

`scripts/dev/clone-production.mjs media` scarica l'archivio delle immagini.
Durante il primo setup vengono importati i dati e copiate le immagini mancanti.
Un setup successivo conserva il database locale e i file già presenti.

Il `.env.php` locale è un caricatore. La configurazione completa modificabile è
in `.env.local.php`, copiata dall'hosting e separata dalla produzione.
`scripts/dev/local-config.php` applica inoltre le impostazioni locali di
`.local/environment.json` e le variazioni AI di `.local/ai-overrides.json`:

- Il database viene sostituito integralmente con quello locale.
- Le chiavi dell'applicazione, le sessioni e l'accesso amministratore sono separati.
- In modalità connessa, provider, modelli e parametri AI sono modificabili da `/_dev/ai`, dopo il login
  amministratore. I tre profili indipendenti sono chatbot, news e configuratore PC.
  Le chiamate AI usano le chiavi configurate e possono consumare credito.
- Le email vengono salvate come `.eml` in `.local/mail`, senza consegna esterna.
- PayPal usa sandbox e non riceve le credenziali live.
- Google OAuth, Calendar e invii WhatsApp sono disabilitati; possono richiedere
  credenziali e callback di test dedicati prima di essere verificati.
- In modalità connessa il catalogo Runner viene aggiornato con prezzi e stock all’avvio e poi ogni ora. `auto_catalog_sync=false` nel JSON sospende questo job.
- Analytics e Turnstile sono disattivati nell'anteprima.
- Gli altri cron di produzione non vengono installati sul PC.

La cartella `.local/` contiene dati reali e segreti: conservarla sul PC.
`.local/`, `runtime/`, `.cloudflared/`, `github/`, certificati, dump e contenuti
scaricati sono esclusi da Git. Anche i nuovi file di `.github/` sono ignorati;
il workflow di produzione già versionato resta tracciato e ha esclusioni
aggiuntive per questi file. L'identità Git del repository è `bispednet`.

## Staging con Cloudflare

Solo per la condivisione e le prove con servizi esterni, arrestare l'ambiente e
avviare esplicitamente `node scripts/dev/manage.mjs start --connected`.
Questo profilo abilita il proxy e, se presente la configurazione, il tunnel.
Per tornare alle sole risorse locali usare `stop`, poi `start --offline`.
Il comando `status` mostra il profilo attivo.

Indirizzo: <https://stag.yed1z.ai>. Prima viene richiesta la password del proxy;
poi il login CMS permette di aprire <https://stag.yed1z.ai/_dev/ai>.

Il proxy di anteprima ascolta su `127.0.0.1:8081` e richiede sempre la password
specificata in `.local/ACCESSI-LOCALI.txt`. Imposta anche `noindex` e disabilita
la cache. Questa è la destinazione da esporre con il tunnel, anziché la porta
locale 8080. Il sito condiviso rimane disponibile mentre PC e servizi sono accesi.

Il certificato Cloudflare va in `.cloudflared/cert-yed1z.ai.pem`.
La configurazione è in `.cloudflared/staging.yml` e viene avviata insieme
all'ambiente. Il record DNS `stag.yed1z.ai` è associato al tunnel dedicato.

## Verifiche

```powershell
node scripts/dev/test-runtime-profile.mjs
node scripts/dev/test-paypal-transport.mjs
node scripts/dev/test-paypal-sandbox-guards.mjs
runtime/php/php.exe -c .local/managed/php.ini scripts/dev/check-local.php
node scripts/dev/smoke-local.mjs
node scripts/dev/smoke-checkout.mjs
runtime/php/php.exe -c .local/managed/php.ini scripts/test-catalog-safety.php
runtime/php/php.exe -c .local/managed/php.ini scripts/test-contact-outbox.php
node scripts/dev/check-secrets.mjs --working
```

Il test del profilo funziona senza avviare servizi. Verifica una cartella simulata
con spazi, le porte e l’isolamento.

Il test del trasporto PayPal richiede Node e PHP portatile Windows con cURL e
mbstring. Per un interprete esterno indicare il percorso in `BISPED_TEST_PHP`.
Avvia un server HTTP temporaneo su `127.0.0.1` e prova sia cURL sia gli stream PHP
con il client dell’applicazione. Usa credenziali e ordini fittizi, senza database,
configurazione privata o collegamenti al provider. Verifica OAuth, spedizione e
ritiro, identificativi di richiesta, lettura ordine, incasso simulato, risposta
persa e riconciliazione. Comprende errori HTTP, redirect e dati incongruenti.

Anche `test-paypal-sandbox-guards.mjs` funziona offline. Prepara una copia
temporanea con profili sintetici e un client finto. Verifica le protezioni della
CLI sandbox senza leggere il profilo dell’operatore e senza contattare PayPal.

Le altre prove richiedono l’ambiente predisposto.
Il controllo locale verifica il database con rollback. Lo smoke test verifica home,
catalogo, blog, login, immagini e, nel profilo connesso, il proxy protetto.
`node scripts/dev/smoke-staging.mjs` richiede una connessione esterna.
Per verificare le notifiche su tabelle temporanee applicare prima la migrazione 001.
La procedura è in [CONTATTI.md](CONTATTI.md). I log sono in `.local/logs/`.

Gli hook locali pre-commit e pre-push bloccano file riservati, chiavi API
riconoscibili e segreti presenti nelle configurazioni private. L'insieme dei file
da pubblicare si controlla con `git diff --cached --name-only`.

## Verifica facoltativa con il servizio PayPal sandbox

Questa prova effettua richieste esterne a `https://api-m.sandbox.paypal.com`
e richiede l’autorizzazione dell’operatore. La CLI richiede `app.env` uguale a
`local` o `development` nel bootstrap dell’applicazione. Non apre il database.
Usare PHP CLI con mbstring, cURL e certificati CA funzionanti.

Mettere un profilo JSON privato nella cartella ignorata `.local`. Nel worktree
annidato `.local/refactor` il percorso predefinito è `../paypal-sandbox.json`.
In una copia ordinaria è `.local/paypal-sandbox.json`. Per un altro file nella
stessa cartella passare il percorso come ultimo argomento a ogni comando.
Il profilo viene solo letto. Deve contenere esattamente questi tre campi,
con le credenziali dell’app sandbox al posto delle stringhe vuote.

```json
{"environment":"sandbox","client_id":"","client_secret":""}
```

1. Eseguire `php scripts/dev/test-paypal-sandbox.php create`. La CLI crea un
   singolo ordine di prova da 1,00 EUR con ritiro in negozio, poi legge l’ordine
   e ne verifica identificativi, importo e valuta.
2. Aprire privatamente il collegamento in `.local/paypal-sandbox-test/approval.txt`.
   Approvare con un acquirente sandbox solo se si desidera proseguire.
   Il file e `order.json` sono riservati. Non condividerli né inserirli nei log.
3. Controllare lo stato con `php scripts/dev/test-paypal-sandbox.php lookup`.
   La lettura non esegue incassi.
4. Soltanto dopo approvazione esplicita, per simulare l’incasso in sandbox usare
   `php scripts/dev/test-paypal-sandbox.php capture --confirm-capture`. Prima
   del POST la CLI verifica nuovamente lo stato `APPROVED` e registra
   `capture.started`. Poi verifica l’incasso con una lettura indipendente.

In caso di errore o risposta persa, usare soltanto `lookup` e controllare il
conto sandbox. Il marcatore impedisce la replica dell’incasso. Conservare
l’intera cartella della prova fino alla riconciliazione. Prima di un’altra prova
archiviarla sotto un nuovo nome all’interno di `.local`.
