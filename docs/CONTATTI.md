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

## Interpretazione della coda

- `pending` attende l’elaborazione, `running` indica un tentativo in corso e `retry` un nuovo tentativo programmato. Le date della coda sono UTC.
- `sent` indica accettazione da parte del trasporto email o risposta del servizio Calendar. La consegna finale di un messaggio di posta richiede la verifica presso il gestore.
- `skipped` indica un’attività superata, per esempio una richiesta di conferma dopo la revoca.
- Dopo cinque esiti negativi la notifica passa a `failed`. Gli intervalli fra i tentativi sono 5, 10, 20 e 40 minuti. Un’interruzione durante l’invio email richiede riconciliazione manuale. Verificare il Message-ID nel registro del gestore prima di premere **Riprova invio**. Il worker evita un secondo invio automatico quando il primo potrebbe essere già riuscito.
- Il worker usa un lock per database. In caso di timeout di Calendar riusa l’identificativo già assegnato. L’annullamento registra il riferimento dell’evento da eliminare nella coda stessa.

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
- `node scripts/dev/smoke-contact-flow.mjs` è riservato al laboratorio sintetico `bisped_refactor` su `127.0.0.1:18090`. Inserisce dati fittizi, richiede il file INI del laboratorio e ripristina il contatore antispam locale al termine. Eseguire senza altri client sullo stesso laboratorio.
- Nel medesimo laboratorio `node scripts/dev/smoke-admin-flow.mjs` esegue il login di amministratore e commesso, verifica le pratiche di entrambi e il ciclo bozza, approvazione e ritiro. Controlla che l’ingestione resti in coda senza avviare il processo. La prova inserisce record sintetici e richiede che il worker editoriale sia spento.
- Prima del ritorno a una release precedente sospendere il worker e verificare le attività in corso. Conservare le quattro tabelle e le pratiche già raccolte. Riconciliare la coda prima di riprendere gli invii. La vecchia release potrebbe inviare le email direttamente.
