# Origine delle richieste e risultati delle campagne

Il registro comprende 191 combinazioni. Le 180 destinazioni editoriali sono dieci temi per diciotto canali o profili, più dieci richiami interni e una guida. Il suffisso del codice distingue la pagina di destinazione. Ad esempio `WF-FB03` identifica WINDTRE. Il riepilogo per canale accorpa le pagine Facebook, mentre il dettaglio per codice e il CSV consentono di distinguerle. I codici già diffusi restano stabili.

Applicare la migrazione `005-attribution.php` prima di attivare i moduli e il CRM aggiornati. Le pratiche precedenti restano senza attribuzione automatica. La migrazione conserva i dati già presenti.

## Dal link alla pratica

Il catalogo `App\Services\Commercial\Campaigns` contiene le 48 combinazioni del kit social, la guida ospitalità `BB-GD01`, i sei canali social di SmartAssist e nove collegamenti interni con suffisso `SN01`. Per la guida si usano `guida`, `qr`, `piombino_stagione` e `gd_01`. Le quattro UTM devono coincidere con una riga del catalogo. Dati parziali, valori liberi e combinazioni diverse danno `ND`.

- `Campaigns::url($path, $code)` genera un link con i parametri previsti. Per una CTA interna mantiene l’origine esterna ammessa sulla pagina di partenza.
- `Campaigns::carry($path)` trasferisce i soli parametri di campagna riconosciuti. Gli altri dati già presenti nella destinazione, ad esempio un prodotto da preventivare, restano disponibili.
- Contatti, teleassistenza e appuntamenti in italiano e inglese mantengono l’origine nel modulo anche senza JavaScript. Un errore di compilazione conserva il codice nel link di ritorno. Il primo invio registrato stabilisce l’origine automatica.
- Il passaggio della chat al negozio usa la pagina di provenienza sul medesimo host quando il browser la comunica. In assenza di questo dato l’origine è sconosciuta. La copia generata nei contatti non produce una seconda richiesta.
- L’attribuzione registra un codice sulla richiesta esistente. Non crea identificativi di visitatore, cookie, profili, eventi di visualizzazione o di clic. Una navigazione attraverso link privi di UTM può perdere l’origine. Il codice indica la provenienza dichiarata dal link e non prova un acquisto, un invio WhatsApp o un consenso promozionale.

## Al banco

Aprire **Pratiche commerciali**, chiedere al cliente come ha conosciuto il servizio e correggere l’origine solo se necessario. La scelta **Automatica** ripristina il dato del link. Se l’origine è incerta, scegliere **ND**. Riunire le richieste duplicate sulla pratica principale solo dopo verifica, registrando lì il tempo totale e il margine.

Registrare il preventivo quando viene inviato, il lavoro quando acquisito e l’incasso dopo verifica contabile. Le fasi di qualificazione e preventivo rimangono conteggiate dopo il cambio di stato. Un appuntamento conta come svolto dopo la relativa conferma del banco o lo stato completato in agenda. Lasciare in bianco i dati mancanti e indicare zero solo quando il valore è noto.

## Controllo mensile

Da **Risultati campagne**, selezionare il mese in cui la richiesta è entrata. Il risultato segue lo stato aggiornato delle pratiche di quel mese. Sono escluse le pratiche collegate alla principale, quelle archiviate, i recessi e le copie della chat. Le richieste perse restano nel conteggio del lavoro assorbito.

L’amministratore inserisce costi in euro e minuti di preparazione per ogni codice, anche se non ha ricevuto richieste. Ogni salvataggio sostituisce il totale del codice per quel mese. Per le campagne gratuite indicare zero. Evitare di conteggiare due volte il costo delle ore.

**Margine netto orario = (margine dei lavori acquisiti − costo della campagna) ÷ ore complessive.** Il calcolo include preparazione e tempo delle pratiche. Ogni gruppo usa le somme complessive, senza mediare i rapporti dei singoli codici. Se mancano costi, tempi o margini necessari, oppure le ore sono zero, il rapporto resta vuoto. Le origini sconosciute non hanno un costo attribuibile e possono rendere indisponibile il rapporto generale.

Amministratore e commesso consultano il riepilogo per codice, campagna e canale. Il CSV UTF-8 separato da punto e virgola mantiene le prime tredici colonne del registro e aggiunge esiti, tempi e risultati economici. Include solo i codici con richieste o costi registrati. Il file non contiene identificativi di pratica, nomi, recapiti o testi inseriti dagli utenti.

## Prove

- `php scripts/test-campaigns.php` richiede un database locale aggiornato. Usa copie temporanee vuote delle tabelle, simula il passaggio AI senza provider e non elabora notifiche.
- `node scripts/dev/test-campaign-http.mjs` è riservato al laboratorio sintetico `bisped_refactor` su `127.0.0.1:18090` con invii e worker disattivati. Esegue un invio fittizio, accede come amministratore di prova e aggiorna un costo sintetico di settembre 2171. Usa il normale limite antispam del laboratorio.
