# Offerte telefoniche

Il menu **Vendite → Offerte telefoniche** apre `/admin/telephony`. Solo gli
amministratori possono consultare e modificare queste schede. La migrazione
additiva `007-telephony.php` crea la tabella vuota con il normale processo di
rilascio. Il sito può mostrare le pagine degli operatori anche senza offerte.
La migrazione `008-telephony-operators.php` aggiunge i marchi personalizzati
e la verifica dei documenti interni. Applicare entrambe per usare il CMS.

## Nuovi marchi

1. Apri **Gestisci operatori**. I marchi di base, in ordine,
   sono TIM, Fastweb, Sky, WINDTRE, iliad, Kena Mobile e Very Mobile.
   Le richieste Vodafone fanno capo a Fastweb. Non creare una scheda dedicata.
   Inserisci nome, percorso univoco dopo `/telefonia/` e pagina iniziale
   ufficiale HTTPS. Il percorso resta fisso. Verifica la titolarità del sito.
   Il sistema accetta come fonti il dominio indicato e i suoi sottodomini.
2. Scegli una o più esigenze e compila per entrambe le lingue servizi,
   domanda, consiglio e cosa portare. Usa **Salva bozza** per la revisione
   interna o **Salva e pubblica** per attivare pagine, sitemap e selezione
   dell'operatore nelle offerte.
3. Per togliere il marchio apri **Modifica** e **Sospendi operatore**.
   La sospensione e la modifica del sito ufficiale riportano le offerte
   pubblicate in bozza. Alla riattivazione serve una nuova approvazione.

## Da PDF, XLS, XLSX o CSV

1. Vai su **Nuova offerta** e scegli un documento del gestore, fino a 15 MiB.
   Il browser lo legge localmente. Il file originale, il suo nome e il testo di
   partenza restano fuori dal modulo di salvataggio. Usa documenti commerciali
   di provenienza verificata e privi di dati cliente.
2. Scegli una pagina del PDF e, se necessario, evidenzia una sola proposta.
   Per Excel e CSV scegli foglio e riga. Servono le intestazioni sulla prima
   riga visibile. Esempi di colonne utili sono Operatore, Codice, Nome offerta,
   Canone mensile, Una tantum, Durata in mesi, Dal, Al, Descrizione e Condizioni.
   Per le date testuali usa giorno/mese/anno o il formato ISO anno-mese-giorno.
3. Premi **Analizza la selezione o la pagina**. Spunta soltanto i valori corretti.
   **Compila i campi selezionati** sovrascrive i campi scelti. Le altre informazioni
   della bozza restano invariate. Controlla in particolare che testi, date e prezzi
   si riferiscano tutti alla stessa proposta.
4. Per il listino interno spunta anche il riferimento privato. È un identificativo
   derivato dal contenuto del documento, seguito dalla pagina o dal foglio e
   dalla riga. Non sostituisce la verifica dell'autenticità del file.
5. Riscrivi per il cliente descrizione e vincoli. Completa eventuali campi mancanti
   e scegli il tipo di proposta. Salva la bozza, poi verifica l'anteprima e
   conferma la vendibilità al banco. Il CMS non recupera allegati dalla posta.

Il lettore aiuta a trascrivere e non garantisce di interpretare i layout dei
singoli gestori. Usa il modulo manuale per scansioni, PDF protetti, tabelle
complesse o valori dubbi. Limiti di lettura di 500 pagine o 24 fogli, 100 colonne
e 1.000 righe dati per foglio. Il lettore ignora formule riconosciute e celle
nascoste. Un'esportazione che le ha già trasformate in numeri conserva soltanto
il risultato. Controlla sempre gli importi sul documento originale.

Nell'elenco filtra per marchio o stato. I contatori di bozze e approvate in
scadenza entro sette giorni seguono il marchio selezionato. Alla scadenza la
scheda sparisce dal pubblico senza attendere il ciclo notturno. Per un rinnovo
occorre rivedere la versione aggiornata e approvarla di nuovo.

## Listino riservato del negozio

Se manca una scheda online, compila il campo del riferimento interno nel CMS
o usa `internal_ref` nel JSON. Scegli un codice identificativo lungo da 4 a
80 caratteri tra lettere, numeri, trattini e trattini bassi. Non scrivere
indirizzi privati, nomi di file o dati personali. Lascia vuoto `source_url`
oppure indica l'esatta pagina iniziale ufficiale. Conserva il documento nel
tuo archivio autorizzato.

Prima di approvare, controlla il listino e i testi pubblici, poi conferma
la verifica del documento. Il CMS memorizza il riferimento e la data della
verifica. Riferimento interno e collegamento alla fonte restano nel CMS,
anche per le tariffe ricavate dal web. Per Fastweb è accettata anche una fonte
Vodafone. La chiave `reference` nel modulo contatti identifica
la revisione pubblica e cambia dopo una nuova approvazione.

## Dalla proposta al negozio

1. Crea una bozza nel CMS o importa un file locale autorizzato. La coppia
   operatore e codice identifica una proposta nel tempo. Non riutilizzare
   lo stesso codice per un altro prodotto.
2. In assenza di listino interno, inserisci il collegamento HTTPS alla pagina specifica o al documento
   ufficiale, senza credenziali o dati del cliente. Il dominio deve appartenere
   all'operatore indicato in `Operators::all()`. Il sito verifica il formato e
   il dominio, senza scaricare pagine esterne. Apri la fonte e verifica i dati.
3. Descrivi cosa è incluso, requisiti, durata, costi obbligatori, condizioni di
   attivazione, vincoli e trattamento alla fine del periodo. Il costo mostrato
   è la spesa iniziale più il costo mensile per il numero di mesi indicati.
   Comprende IVA e oneri obbligatori. Per le rate usa esclusivamente formule
   costanti e tutto incluso. Documenta TAN, TAEG e finanziatore quando
   applicabili. Non pubblicare piani variabili, con costi mancanti o maxi
   rata finale in questo modulo.
4. I tre testi italiani sono obbligatori. Completa anche i tre campi inglesi
   per mostrare la scheda nella pagina inglese. In loro assenza compare
   soltanto in italiano.
5. Salva e controlla la versione riepilogata. Verifica che il punto vendita
   possa effettivamente proporla. Un riferimento sul sito dell'operatore da
   solo non conferma la vendibilità. L'approvazione registra data, ora e
   amministratore. Per le rate serve una conferma aggiuntiva sulle condizioni.
6. Il sito mostra la proposta approvata dal primo all'ultimo giorno inclusi,
   secondo l'ora di Roma. La verifica avviene a ogni lettura, senza cron.
   Per anticipare la chiusura scegli **Ritira dal sito**. Se una scheda cambia,
   il salvataggio la riporta in bozza e annulla l’approvazione precedente.

## File locale autorizzato

Conserva i file fuori dalla cartella pubblica. Usa soltanto dati provenienti
da una fonte di cui è autorizzato l'utilizzo. Il comando richiede un file
locale JSON UTF-8, massimo 2 MiB e 500 righe, senza dati personali.
L'esempio seguente è fittizio e non deve essere pubblicato.

```json
[
  {
    "operator_slug": "tim",
    "code": "esempio-locale",
    "version": 1,
    "kind": "offer",
    "title_it": "Esempio per il laboratorio",
    "description_it": "Simulazione con costo costante.",
    "requirements_it": "Solo per collaudo, non sottoscrivibile.",
    "title_en": "Local example",
    "description_en": "Fixed-price test.",
    "requirements_en": "For testing only. Not available for purchase.",
    "monthly_cents": 1290,
    "upfront_cents": 990,
    "months": 12,
    "valid_from": "2027-01-01",
    "valid_until": "2027-01-07",
    "source_url": "https://www.tim.it/esempio-fittizio"
  }
]
```

- `kind` accetta `offer` o `installment`. La durata di calcolo è da 1 a 120
  mesi, almeno due per le rate. Il periodo di adesione è separato dalla durata.
  Gli importi del file sono interi in centesimi. Nel CMS si scrivono in euro.
- `code` usa fino a 64 caratteri tra minuscole, numeri, trattini e trattini
  bassi. Inizia con una lettera o un numero. `version` è un intero positivo e
  cresce a ogni aggiornamento della stessa proposta.
- Titoli fino a 140 caratteri, descrizioni e requisiti fino a 1.600 caratteri
  ciascuno, solo testo. Il file non accetta campi di approvazione o stato.

```text
php scripts/import-telephony-offers.php --authorized --file=/percorso/privato/offerte.json
php scripts/import-telephony-offers.php --authorized --file=/percorso/privato/offerte.json --apply
```

Il primo comando simula con sole letture. Il secondo applica il lotto in
un'unica transazione. Lo stesso file ripetuto non crea doppioni e non riapre
le proposte ritirate. Le versioni precedenti vengono ignorate. Due versioni
diverse dello stesso codice nel file, dati cambiati a parità di versione o una
collisione con un codice creato manualmente annullano l'intero lotto.

Una nuova versione del file senza variazioni di contenuto aggiorna solo il
numero del feed e conserva eventuali correzioni manuali. Se cambiano le
condizioni, i dati importati sostituiscono la scheda, incluse tali correzioni.
La scheda torna in bozza. L'assenza di un codice da un file non vale come
ritiro. Ritirare manualmente le proposte non più attivabili in negozio.

## Verifica locale

```text
php scripts/test-telephony-offers.php
php -n scripts/test-cms-access.php
```

Il primo test richiede il laboratorio locale MySQL su 127.0.0.1, porta 3307,
database `bisped_refactor` con le migrazioni 007 e 008. Usa tabelle temporanee
e controlla duplicati, condizioni, date, importi, lingue, approvazioni,
visibilità dei nuovi marchi e separazione dei riferimenti interni.
Il secondo verifica le autorizzazioni sulle rotte CMS senza database o rete.

Altre prove sul laboratorio con Playwright, axe-core, Chrome, Firefox e WebKit

```text
php scripts/test-ai-telephony.php
php scripts/dev/test-telephony-devices.php
node scripts/dev/test-telephony-ui.cjs
node scripts/dev/test-storefront.cjs
node scripts/test-ai-links.cjs
php scripts/test-provider-links.php
node scripts/dev/test-price-lists.cjs
```

I documenti sintetici sono generati in `.local/`. La lettura non salva proposte.
Per i test browser è necessario il sito di laboratorio su 127.0.0.1, porta 18090,
con il profilo e l'account di prova usati dai test del CMS.

## Componenti distribuiti con il CMS

Il lettore usa file locali in `public/assets/vendor/price-lists/`. Le librerie
vengono caricate quando si sceglie il formato corrispondente. Non è richiesta
una chiave API. Per riprodurre le copie distribuite, conservare le licenze
annesse e verificare gli hash SHA-256 prima di ogni aggiornamento.

| File | Origine | SHA-256 |
| --- | --- | --- |
| pdf.min.js | [PDF.js](https://mozilla.github.io/pdf.js/getting_started/), pdfjs-dist 6.5.438, legacy/build/pdf.min.mjs | `522ad2c83bc8a0010e7f0cc60d0892b77c8d2bf2c9702dc12288311d94270f42` |
| pdf.worker.min.js | stesso pacchetto, legacy/build/pdf.worker.min.mjs | `b4c8353ded0d88d2e2009574a29eb4e0c3ff7e942ecdf51ef5f71566a9667f31` |
| xlsx.full.min.js | [SheetJS CE](https://docs.sheetjs.com/docs/getting-started/installation/standalone/) 0.20.3, dist/xlsx.full.min.js | `cc015130aa8521e7f088f88898eba949ccdccbfb38df0bd129b44b7273c3a6f41` |
