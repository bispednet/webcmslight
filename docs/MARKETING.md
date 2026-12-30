# Marketing e social di BISP&D

## Iniziare dal banco

Apri [Marketing e social](https://bisped.net/admin/marketing) con un account amministratore o commesso. Per ciascuno dei dieci temi puoi preparare contenuti per 18 destinazioni. Sono disponibili sette pagine Facebook, due profili LinkedIn, Instagram, TikTok, cinque schede Google, lo Stato WhatsApp e la vetrina. I collegamenti del kit di dicembre restano validi. Il tema SA presenta Birdesk ai laboratori. Per aggiornamenti sulle riparazioni il sito indica soltanto il recapito del negozio.

1. Scegli tema e canale e premi **Prepara testo**. In alternativa usa **Crea post social** dal blog o dal catalogo. Il link è generato dal CMS. Una fonte deve essere pubblica. Il catalogo applica le stesse verifiche delle schede di vendita e ricontrolla prezzi, scorte e distinta dei PC.
2. Adatta il testo, scegli una foto del negozio dalla mediateca, annota data di uscita e scadenza. Salva. La scadenza impedisce di utilizzare materiale superato dal CMS. I post già usciti su un social richiedono una verifica sulla piattaforma.
3. Un amministratore verifica diritti sulle immagini, dati, condizioni, disponibilità e versione salvata. Approva solo materiale verificato. Il commesso può preparare bozze. Un nuovo salvataggio revoca l’approvazione.
4. Per un’uscita manuale usa **Copia testo** o scarica il CSV dei contenuti approvati dalla redazione. Il QR nasce nel browser senza un servizio esterno. Su Instagram il link va aggiunto separatamente al profilo o alla storia. Per Google usa il pulsante del post. Registra l’ID dell’uscita effettuata. Evita di accodare un post già gestito a mano.
5. Il gruppo WhatsApp interno resta separato dai contenuti pubblici. I link aprono bozze per chi richiede assistenza. Non aggiungere automaticamente i clienti a liste promozionali. Verifica consenso, finalità e possibilità di revoca per ciascun canale.
6. In [Pratiche commerciali](https://bisped.net/admin/commercial) identifica l’origine della pratica, collega le copie dopo verifica, assegna responsabile e prossima azione. Conferma l’incasso solo dopo il riscontro contabile. Ogni mese aggiorna spese e minuti di preparazione nei [risultati per campagna](https://bisped.net/admin/commercial?report=campaigns). Vedi [attribuzione e limiti](ATTRIBUZIONE.md).

## Calendario proposto

| Settimana | Primo contenuto | Secondo contenuto | Controllo |
|---|---|---|---|
| 1 | Assistenza Windows con Birdesk Lite | Passaggio al dispositivo nuovo | Interventi conclusi, appuntamenti e margine sul servizio |
| 2 | PC assemblato per il monitor del cliente | Copertura Wi-Fi e qualità della linea | Preventivi accettati e attivazioni concluse |
| 3 | [Guida per strutture ricettive](https://bisped.net/media/bisped/guida-ospitalita.pdf) | Bolletta simulata in negozio | Richieste BB-GD01 e pratiche confermate |
| 4 | Ripristino su un file di prova | Automazione con esempi inventati | Contratti, progetti e ore tecniche |
| Su richiesta | Birdesk per laboratori | Preventivi, ricambi e consegne | Richieste e proposte accettate |

Il venerdì controllare i preventivi fermi e i tempi di prima risposta. Valutare il margine per ora solo dove i dati sono completi. Prima di aumentare la spesa pubblicitaria suggeriamo di avere un esito o un prossimo passo per almeno nove pratiche su dieci.

## Profili e recensioni

Un amministratore usa [Profili e recensioni](https://bisped.net/admin/marketing?tab=profiles). I collegamenti predefiniti sono quelli confermati dal negozio il 30 dicembre 2026. Un campo vuoto nasconde il profilo dopo il salvataggio. La pagina Vodafone mantiene la denominazione attuale. I profili personali e quelli dei singoli operatori sono distinti dall’identità societaria nei dati strutturati. Il piè di pagina mostra i canali principali. Le altre pagine sono in **Dove siamo → Altri profili social**.

Nel pannello **QR per il banco** apri l’attività, verifica la scheda, scarica il QR in formato SVG o copia l’invito. I cinque link di recensione derivano dai Place ID forniti dal negozio. Sono modificabili separatamente dalle mappe. Verifica dal telefono l’apertura del modulo Google prima di stampare in serie. Invito uguale per tutti, senza incentivi. Vedi [guida Google](https://support.google.com/business/answer/16816815?hl=it), [profili social](https://support.google.com/business/answer/13580646?hl=it) e [prenotazioni](https://support.google.com/business/answer/6218037?hl=it).

Gli ID pubblici GA4 e Meta Pixel sono facoltativi. Se presenti nella configurazione del server prevalgono sui campi del CMS. Controllare informativa e consenso prima di attivarli. Gli eventi contact_click e ContactClick indicano solo un clic e la categoria dell’azione. Gli esiti commerciali vengono dal CRM. Per le riparazioni consulta [configurazione SmartAssist](RIPARAZIONI.md). Quella pagina non include chat o analytics.

## Pubblicazione tramite API

La modalità predefinita è manuale. Facebook e Instagram richiedono i permessi delle piattaforme, un’app autorizzata, profili aziendali verificati e credenziali protette. Il connettore usa Graph API v27.0 per una Pagina Facebook e per Instagram professionale collegato tramite Facebook Login. Supporta post con link o foto su Facebook e immagine singola JPEG su Instagram. Per gli altri canali resta disponibile la procedura manuale.

Configurazione facoltativa in un file privato caricato dal server, mai in Git o nelle impostazioni pubbliche. Usare stringhe per gli identificatori. Verificare su account di prova le autorizzazioni e il rinnovo dei token prima di abilitare l’integrazione.

```php
'marketing' => ['meta' => [
    'enabled' => false,
    'FB' => ['id' => getenv('BISPED_FB_PAGE_ID'), 'token' => getenv('BISPED_FB_PAGE_TOKEN')],
    'IG' => ['id' => getenv('BISPED_IG_BUSINESS_ID'), 'token' => getenv('BISPED_IG_TOKEN')],
]],
```

Solo con abilitazione esplicita sul server di produzione, un amministratore può selezionare **Programma tramite Meta** su un post approvato con data. Il ciclo editoriale esistente prende al massimo un post per esecuzione, ogni dieci minuti. Verifica fonte, foto, identità del profilo e scadenza prima del tentativo. Si può annullare finché lo stato è programmato. Gli esiti incerti e gli invii interrotti richiedono riconciliazione manuale dal profilo ufficiale. Nessun reinvio automatico. Se la pubblicazione è avvenuta, registrare il riferimento. Altrimenti, dopo verifica, archiviare e preparare una nuova bozza. Per sospendere le uscite disabilitare il connettore e controllare la coda prima di una futura riattivazione.

Fonti tecniche · [Facebook Pages](https://developers.facebook.com/docs/pages-api/posts/) e [Instagram Content Publishing](https://developers.facebook.com/documentation/instagram-platform/content-publishing).

## Collaudo e rilascio

Eseguire le migrazioni additive 005 e 006 prima di attivare il codice. Il pacchetto contiene la guida PDF e il generatore QR locale qrcode-generator 1.4.4 con licenza MIT. Le suite test-campaigns, test-marketing e test-repair-tracking lavorano su dati di laboratorio. Gli script in scripts/dev per le prove HTTP richiedono un ambiente di prova su loopback. La suite grafica e le simulazioni dei social non inviano contenuti a terzi.

Per rientrare alla versione precedente fermare eventuali uscite pianificate, ripristinare il pacchetto precedente e tenere le colonne e le tabelle aggiunte. Non sostituire i dati successivi al rilascio con il backup iniziale. Verificare form, coda delle notifiche e processi editoriali.
