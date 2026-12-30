# Stato delle riparazioni

Le pagine `/riparazioni` e `/en/repairs` sono indipendenti dal layout del CMS.
Con la configurazione predefinita mostrano il numero del laboratorio di Piombino
e il collegamento agli orari. Finché il laboratorio non ha confermato una
sorgente disponibile, non compare alcun campo per dati del cliente.

## Collegamento a SmartAssist

Il contratto di SmartAssist è documentato in `docs/API.md` del progetto Birdesk,
sezione «Tracking laboratorio pubblico», e implementato da
`smartassist/core/src/api.rs` e `smartassist/core/src/repairs.rs`. Il percorso
`POST /smartassist/api/track` accetta un corpo JSON con `code` e, per le vecchie
ricevute importate, `phone`. La verifica richiede l'archivio del laboratorio.
Il servizio di download e relay di `rd.bisped.net` non fornisce questo archivio.

1. Far verificare al responsabile del laboratorio la disponibilità di una
   sorgente HTTPS autorizzata per **quel solo percorso e il solo metodo POST**.
   Conservare la console, la LAN, il database e tutti gli altri percorsi
   SmartAssist separati dal sito. Non pubblicare lo Store, non aprire le porte
   del negozio e non copiare il database sul server web. Se il collegamento
   ristretto manca, lasciare il servizio disabilitato.
2. Verificare che il server PHP usi PHP 8.3, cURL, TLS con certificati aggiornati
   e risoluzione DNS IPv4. Il processo deve poter scrivere in `storage/logs`
   fuori dalla document root. Usare la chiave privata dell'applicazione già
   configurata in `app.key`, di almeno 32 caratteri. Non ruotarla per questa
   integrazione.
3. Nella configurazione privata del sito aggiungere una voce di primo livello
   come quella sotto. Sostituire il dominio di esempio con la sorgente
   verificata. Se la sorgente esistente è protetta da Cloudflare Access,
   compilare entrambi i campi del servizio con i valori dedicati al solo
   percorso. Non usare account di operatori. Tenere i valori fuori da Git,
   dalla document root, dagli URL e dai log.

```php
'smartassist' => [
    'tracking' => [
        'enabled' => false,
        'endpoint' => 'https://tracking.example.org/smartassist/api/track',
        'access_client_id' => '',
        'access_client_secret' => '',
    ],
],
```

4. Attivare `enabled` in un ambiente di prova con l'origine concordata.
   Il sito accetta un nome DNS HTTPS sulla porta standard, con il percorso
   esatto, senza parametri. Rifiuta indirizzi privati e redirect. L'indirizzo
   risolto viene fissato per il trasferimento mantenendo la verifica TLS del
   nome. Il trasferimento cURL ha limite di cinque secondi e 16 KiB.
5. Con ricevute sintetiche verificare entrambi gli idiomi, uno stato iniziale
   e il ritiro. Controllare anche una vecchia scheda con cellulare registrato,
   un codice inesistente, un'interruzione della sorgente e il limite tentativi.
   Verificare che CDN e monitoraggio escludano entrambe le pagine dalla cache,
   dall'iniezione di script e dalla raccolta di corpi, intestazioni riservate
   e query string. Dopo il collaudo attivare in produzione. Per disattivare
   impostare `enabled` a `false`. Non occorrono migrazioni o nuovi processi.

## Dati e scadenze

- Il codice è accettato soltanto nel corpo del modulo POST. L'eventuale query
  viene rimossa con un reindirizzamento e non attiva la consultazione.
  Non creare link o QR contenenti codici. Le ricevute possono puntare alla
  pagina senza parametri.
- Il primo tentativo non invia il cellulare. Dopo un errore generico è possibile
  ritentare con il recapito per vecchie ricevute, anche se hanno lo stesso
  formato di un codice recente. Decide SmartAssist. Il sito non deduce
  l'esistenza di una pratica dalla forma del codice.
- La risposta deve contenere il campo `tracking_code` corrispondente e uno
  dei valori numerici di `state_id` previsti da SmartAssist. Si visualizzano
  soltanto lo stato tradotto, l'azione suggerita e, se interpretabili, i giorni
  di ingresso e aggiornamento in ora italiana. Nessun testo libero, importo,
  modello o recapito viene inserito nella pagina. Lo stato «Pronto per il ritiro»
  non implica che la riparazione sia riuscita.
- Il modulo ha un token CSRF monouso valido dieci minuti. La sessione tecnica
  conserva solo i dati di validità del modulo per questa funzione. Il risultato
  della verifica resta nella risposta POST, senza essere salvato in sessione.
  Una nuova apertura della pagina richiede una nuova verifica. Il reinvio
  del modulo già usato restituisce HTTP 403. Il browser torna al modulo dopo
  due minuti. Con JavaScript attivo compare un avviso 30 secondi prima della
  chiusura e si può rinnovare il tempo di lettura. Su dispositivi condivisi
  usare subito «Chiudi la consultazione».
- Il limite è di sei tentativi in dieci minuti per indirizzo remoto, anche
  tra più sessioni. In `storage/logs/repair-attempts.json` restano impronte
  HMAC e orari. I tentativi scaduti vengono rimossi alla verifica successiva.
  Con proxy condivisi verificare che il server HTTP valorizzi `REMOTE_ADDR`
  correttamente. L'applicazione non accetta un indirizzo dichiarato dal modulo.
  Se il limitatore non è disponibile, la consultazione si ferma.
- L'unico script è incorporato nella vista del risultato, autorizzato tramite
  nonce e dedicato alla chiusura. Nessuna chat, statistica, risorsa esterna
  o pixel di tracciamento. Le risposte usano `no-store`, `no-referrer` e `noindex`.
  Un eventuale errore di trasporto,
  autorizzazione o formato non mostra il contenuto ricevuto. Resta disponibile
  il contatto diretto con il laboratorio.

## Prove offline

```text
php -n scripts/test-repair-tracking.php
```

Il test esegue controller, vista e servizio con un trasporto simulato, senza
caricare la configurazione privata o collegarsi al database. Usa una cartella
temporanea in `storage` e la rimuove al termine. Non dimostra la raggiungibilità
dell'archivio del negozio o la configurazione dei servizi esterni.

## Integrazione HTTP locale

Avviare una copia locale del sito con la configurazione predefinita e il
servizio disabilitato. Lo script usa Node, Playwright, Chrome e axe-core
dell'ambiente di test frontend. Impostare `NODE_PATH` se i moduli sono
installati fuori dal progetto. Sono supportati `BISPED_PHP` e `BISPED_CHROME`
per i percorsi degli eseguibili e `BISPED_UI_URL` per l'origine HTTP su
127.0.0.1. La porta predefinita è 18090.

```text
node scripts/dev/smoke-repair-tracking.mjs
```

Il test visita le due rotte del sito in sola lettura. Per le prove con
modulo attivo avvia un secondo processo PHP su porta locale temporanea e usa
ricevute sintetiche. Verifica gli header, la rimozione dei parametri URL,
il token monouso, il cellulare per ricevute storiche, gli errori HTTP 403,
429 e 503, il ritorno al modulo, le dimensioni dello schermo e l'accessibilità.
Al termine chiude il processo e cancella le sessioni di prova. Restano sei
schermate in `.local/repair-smoke`.
