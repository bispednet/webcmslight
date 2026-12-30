# CMS Bisped

## Inizio turno

Apri [Panoramica](https://bisped.net/admin/dashboard). Le schede portano alle pratiche, agli appuntamenti in attesa, ai messaggi da leggere e alle bozze. Le copie della chat sono escluse dal contatore dei nuovi messaggi. Se un dato manca, controlla il servizio prima di interpretarlo come zero.

Su computer premi **Ctrl K** o **⌘ K** per cercare una sezione. Scrivi il nome e premi Invio. Sul telefono apri il menu in alto a sinistra. Esc chiude il menu. Il pulsante accanto ad **Apri sito** cambia tema e memorizza la preferenza sul dispositivo.

## Cosa è cambiato

| Problema rilevato | Intervento |
| --- | --- |
| Su telefono mancava il menu completo. Le intestazioni mescolavano italiano e inglese. | Menu mobile e desktop, ricerca da tastiera, sezione attiva, lingua italiana, azioni filtrate per ruolo. |
| La panoramica rendeva poco visibili le attività da seguire. | Conteggi reali, agenda, priorità, andamento di sette giorni e controlli tecnici per gli amministratori. |
| Il catalogo caricava tutte le schede e il blog tutti i testi. | Richieste limitate a 25 record, campi ridotti, ricerca, filtri e pagine navigabili anche senza JavaScript. |
| Messaggi e appuntamenti si fermavano ai 200 più recenti. | Archivio paginato di 25 elementi con filtri per stato, copie della chat e conferme di oggi. |
| La libreria apriva migliaia di elementi insieme e i pulsanti per formato erano inattivi. | 36 schede per pagina, 24 nel selettore, ricerca e filtri. L’indice completo resta in memoria nel browser. |
| Il CRM su telefono richiedeva molto scorrimento. | Riepilogo compatto, pratiche espandibili e codici di origine raggruppati per offerta. |
| In alcune viste mancavano etichette o il contrasto era basso. | Controlli etichettati, focus visibile, due temi e verifiche con tastiera, browser e axe. |
| L’indirizzo inserito in Trasparenza veniva convertito in maiuscolo. | I nuovi salvataggi conservano la grafia. Verificare con la fonte eventuali indirizzi storici già modificati. |

## Flussi di lavoro

- **Messaggi** e **Appuntamenti** permettono di filtrare lo stato. Per gestire più contatti della stessa persona, apri **Pratiche commerciali** e indica la pratica principale.
- **Prodotti** cerca per nome, codice SKU o slug. **Articoli** distingue bozze, pubblicati e generati automaticamente. Usa **Crea post social** per preparare una proposta collegata alla fonte.
- In **Marketing e social** scegli la pagina esatta prima di preparare il testo. L’approvazione abilita la copia e l’esportazione. Dopo la pubblicazione manuale registra il riferimento dell’uscita per evitare duplicati.
- In **Profili e recensioni** controlla attività e indirizzo, poi scarica il QR della scheda corretta. Se cambia una destinazione ristampa il cartello corrispondente. Non inserire token o password nei campi URL.
- Dal menu usa **Esci dal CMS** a fine turno, soprattutto sui dispositivi condivisi. Dopo il rilascio le sessioni amministrative precedenti richiedono un nuovo accesso.

Consulta [accessi e ruoli](CMS-ACCESSI.md), [marketing](MARKETING.md), [report](ATTRIBUZIONE.md) e [assistenza](RIPARAZIONI.md).

## Verifiche ripetibili

Nel laboratorio locale con il database di prova, profili predefiniti e dipendenze Playwright e axe installate, eseguire i controlli documentati in [Accessi](CMS-ACCESSI.md), poi `node scripts/dev/smoke-cms-ui.cjs` e `node scripts/dev/smoke-marketing.cjs chrome`. Ripetere quest’ultimo con `firefox` e `webkit`. Il test marketing salva bozze e preferenze temporanee nel database di prova. Non usare dati di produzione.

Le prove automatiche verificano i flussi specificati. La verifica con tecnologie assistive reali, il consenso OAuth dei fornitori e la pubblicazione effettiva sui canali restano distinti dai test locali.
