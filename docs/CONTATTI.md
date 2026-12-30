# Contatti e notifiche

Il database registra la pratica e le notifiche nella stessa transazione. La conferma
sul sito riporta il riferimento della pratica. Il negozio e il cliente ricevono
messaggi distinti, ciascuno con il proprio esito.

## Attivazione

1. Applicare la migrazione `database/migrations/001-contacts.php` prima di attivare i controller. Su una copia isolata verificare due esecuzioni consecutive. La migrazione crea quattro tabelle additive.
2. Verificare in configurazione `app.url` con l’origine pubblica HTTPS, `app.key` stabile di almeno 32 caratteri, `admin_emails[0]` e il trasporto PHP `mail()`. La rotazione della chiave rende inutilizzabili i collegamenti newsletter già emessi.
3. Per Calendar verificare `calendar.enabled`, calendario di destinazione e credenziali Google. In assenza di configurazione la conferma rimane locale e il pannello chiede all’operatore di avvisare il cliente. Evitare di cambiare il calendario di destinazione prima di riconciliare gli eventi aperti.
4. Pianificare ogni cinque minuti via PHP CLI il comando `php scripts/process-contact-outbox.php` dalla radice della release. Il processo accetta solo `app.env=production`. In produzione usare i percorsi effettivi dell’interprete e del progetto. Non avviare questo comando nei test.
5. Monitorare la coda in **Appuntamenti** e nella tabella `contact_outbox`. Se le pratiche sono presenti ma la coda non avanza, controllare il cron e le uscite del processo.

## Reparti

Applicare anche la migrazione 009 prima di distribuire i file. Il reparto dei nuovi messaggi deriva dalla scelta del modulo e rimane separato dalla campagna. Le assegnazioni manuali nel CMS hanno la precedenza. Per gli appuntamenti in negozio la sede Energia è in Via Pascoli 2.

La casella principale riceve una copia di ogni richiesta. Per le copie aggiuntive di telefonia e fibra (`tlc`) ed energia (`energia`) usare soltanto il file privato `.env.departments.php`, accanto a `.env.php`, con permessi 0600. Deve restituire un array PHP associativo con una lista di indirizzi interni per ciascuna chiave. Non versionare la configurazione e non inserirla nei contenuti pubblici. In assenza del file resta attiva la casella principale.

Ogni destinatario ha un invio distinto. Prima di rimuovere un recapito verificare la coda. Se la destinazione sparisce durante un nuovo tentativo, il processo segnala un errore per quella singola copia. Lo stato `sent` indica accettazione dal trasporto e va distinto dalla conferma nella casella finale. La ricevuta del cliente resta unica. Provare in locale con `scripts/test-departments.php` e `scripts/dev/smoke-contact-flow.mjs`.

## Collegamento Google Calendar

In produzione entrare con l’account Google amministratore autorizzato in
`google.admin_emails` e aprire **Appuntamenti → Collega Google Calendar**.
La destinazione deve essere `primary`, con Calendar attivo e callback HTTPS
registrato su Google. Concedere l’accesso agli eventi dei calendari di proprietà
dell’account. L’app usa quello principale. La verifica iniziale richiede solo il
tipo della risorsa, senza contenuto degli appuntamenti. La sessione di autorizzazione
è monouso, dura dieci minuti ed è separata dal login.

Il worker e il sito leggono il refresh token cifrato in `.bisped-calendar/primary.bin`
nella directory superiore a quella della release. La chiave applicativa e il client
Google devono restare stabili. Una rotazione richiede un nuovo collegamento.
Un token impostato esplicitamente in `calendar.google_refresh_token` ha precedenza.
Per scollegare l’app revocare l’autorizzazione nelle impostazioni Google e rimuovere
il token dal server. Ricontrollare la coda prima di una riconnessione.

Sui server sendmail il mittente di busta è fisso a `negozio@bisped.net`.
L’indirizzo inserito dal cliente è separato nel campo Reply-To.

## Interpretazione della coda

- `pending` attende l’elaborazione, `running` indica un tentativo in corso e `retry` un nuovo tentativo programmato. Le date della coda sono UTC.
- `sent` indica accettazione da parte del trasporto email o risposta del servizio Calendar. La consegna finale di un messaggio di posta richiede la verifica presso il gestore.
- `skipped` indica un’attività superata, per esempio una richiesta di conferma dopo la revoca.
- Dopo cinque esiti negativi la notifica passa a `failed`. Gli intervalli fra i tentativi sono 5, 10, 20 e 40 minuti. Un’interruzione durante l’invio email richiede riconciliazione manuale. Verificare il Message-ID nel registro del gestore prima di premere **Riprova invio**. Il worker evita un secondo invio automatico quando il primo potrebbe essere già riuscito.
- Il worker usa un lock per database. In caso di timeout di Calendar riusa l’identificativo già assegnato. Per le conferenze Meet attende un collegamento video valido. Se la risposta è ancora in preparazione, il tentativo successivo recupera lo stesso evento. L’annullamento registra il riferimento dell’evento da eliminare nella coda stessa.

## Newsletter

Il modulo raccoglie una richiesta esplicita e manda un link di conferma valido
48 ore. L’apertura del link presenta un pulsante. Per confermare o revocare serve
l’invio del modulo. Solo lo stato `active` con evento `confirmed` della stessa
generazione abilita la newsletter. Per una nuova richiesta viene emessa una nuova
generazione. Il registro conserva lingua, versione del testo e data di ogni passaggio.

La conferma e il benvenuto includono il link di revoca. Per qualunque invio editoriale
successivo generare il link con `Newsletter::token('unsubscribe', $generation)` sul
percorso locale della lingua e verificare lo stato immediatamente prima dell’invio.
Il modulo gestisce adesione e revoca. La pianificazione di campagne resta separata.

## Prove e ripristino

- `php scripts/test-contact-outbox.php` usa tabelle temporanee sulla sola connessione locale con trasporti simulati. Verifica retry, consenso, conferma, revoca, annullamento e timeout.
- `node scripts/dev/test-contact-transports.mjs` richiede Windows, PHP portatile con cURL, mbstring e pdo_mysql, configurazione locale e MySQL del laboratorio `bisped_refactor` su `127.0.0.1:3307`. Per un interprete esterno indicare il percorso in `BISPED_TEST_PHP`. Non richiede il server web. Usa tabelle temporanee e avvia due server effimeri vincolati al solo loopback. Il server SMTP riceve i messaggi prodotti da `mail()` nativo e verifica contenuto MIME, righe estese, UTF-8, risposte 450 e 550. Il server HTTP simula OAuth e Calendar con risposta persa, recupero 409, Meet in attesa, annullamento e risposte non valide. La prova verifica anche interruzioni e blocco del worker concorrente. Non invia nulla ai provider e non misura la consegna in casella.
- `node scripts/dev/smoke-contact-flow.mjs` è riservato al laboratorio sintetico `bisped_refactor` su `127.0.0.1:18090`. Inserisce dati fittizi, richiede il file INI del laboratorio e ripristina il contatore antispam locale al termine. Eseguire senza altri client sullo stesso laboratorio.
- Nel medesimo laboratorio `node scripts/dev/smoke-admin-flow.mjs` esegue il login di amministratore e commesso, verifica le pratiche di entrambi e il ciclo bozza, approvazione e ritiro. Controlla che l’ingestione resti in coda senza avviare il processo. La prova inserisce record sintetici e richiede che il worker editoriale sia spento.
- Prima del ritorno a una release precedente sospendere il worker e verificare le attività in corso. Conservare le quattro tabelle e le pratiche già raccolte. Riconciliare la coda prima di riprendere gli invii. La vecchia release potrebbe inviare le email direttamente.
