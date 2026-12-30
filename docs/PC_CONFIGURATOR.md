# Configuratore PC: dati e quantita

La capacita viene letta dal titolo del singolo SKU. Il testo promozionale della
famiglia non puo trasformare 8 GB in 64 GB o un SSD da 500 GB in uno da 4 TB.
In assenza di una capacita confermata, il componente non viene proposto.

Per la RAM sono distinti:

- capacita totale della confezione;
- numero di moduli nella confezione e capacita per modulo;
- quantita di confezioni selezionate;
- slot fisici e capacita massima della scheda madre, quando disponibili.

Un kit 2x16 GB occupa due slot e costa una volta il prezzo del kit. Due kit
occupano quattro slot e forniscono 64 GB. Il selettore mostra i banchi reali,
il totale in GB e il prezzo della RAM installata. Sono consentite 1, 2 o 4
confezioni, entro gli slot e lo stock disponibili. Con slot sconosciuti non
viene autorizzata l'espansione multipla. La frequenza effettiva dipende anche
dal controller della CPU, dalla scheda madre e dalla configurazione BIOS.

SO-DIMM, RAM registered/ECC e formati fisici non confermati sono esclusi dai
desktop. L'on-die ECC dei normali moduli DDR5 non equivale a RAM server ECC.
Le informazioni sulla grafica integrata vengono mostrate soltanto per le CPU.

Il disco di sistema deve essere interno. L'estrazione e la selezione controllano
titolo, categoria e interfaccia. Un SSD esterno, USB o portatile resta escluso
anche se il fornitore cita NVMe o se le specifiche salvate in precedenza
indicavano un disco interno. M.2 indica il formato fisico e una dicitura SATA
nel titolo prevale sul solo formato.

I modelli Intel F e KF, compresi i Core Ultra, e i Ryzen F richiedono una
scheda video dedicata. Se la CPU è marcata NO FAN serve un dissipatore
separato. Le sole ventole da case, i supporti per monitor e le docking station
sono esclusi dai dissipatori CPU anche quando il listino li classifica
erroneamente. Un dissipatore completo può invece includere una o più ventole.

## Dati verificati

`database/pc-verified-specs.php` contiene correzioni documentate da fonti del
produttore, vincolate a SKU e titolo. Serve per errori del feed come `2DD54`
nella MSI PRO H610M-E, senza dedurre il numero di slot dal formato ATX.

- [Kingston KF548S38IB-8: singolo modulo SO-DIMM da 8 GB](https://www.kingston.com/datasheets/KF548S38IB-8.pdf).
- [MSI PRO H610M-E: due slot DDR5](https://storage-asset.msi.com/datasheet/mb/global/PRO-H610M-E.pdf).
- [MSI PRO A620AM-B EVO](https://uk.msi.com/Motherboard/PRO-A620AM-B-EVO/Specification).

## Rigenerazione e aggiornamenti

```text
php scripts/auto-update/generate-pc-catalog.php --dry-run --no-llm
php scripts/auto-update/generate-pc-catalog.php --rebuild --no-llm
php scripts/test-pc-configurator.php
node scripts/dev/smoke-pc-configurator.mjs
```

`--no-llm` usa le regole tecniche e commerciali locali. Senza tale opzione il
profilo AI `pc_configurator` resta disponibile per la policy e la revisione.
La simulazione `--dry-run` usa una transazione in sola lettura, senza chiamate
AI o scritture nella cache delle policy. Conta le specifiche riconosciute e
stima le configurazioni usando le specifiche già salvate. Su un database
privo di specifiche occorre prima un ciclo reale per popolare la tabella.
Un rifiuto esplicito della revisione esclude la singola proposta. Una risposta
illeggibile o mancante durante la revisione interrompe la generazione e conserva
le configurazioni precedenti. Nel ciclo incrementale una proposta respinta
non elimina il prodotto già esistente. Prima della conferma si ricontrollano
compatibilità, disponibilità e totale anche sulle distinte conservate.
Il log distingue la provenienza delle soglie, le proposte respinte, i PC riconvalidati
e quelli sospesi. Se la revisione IA respinge tutte le alternative, il ciclo incrementale
può terminare senza nuove proposte soltanto se resta almeno una distinta valida.
Gli ultimi 32 indirizzi di una scheda aggiornata sono memorizzati nei metadati.
Un precedente collegamento senza corrispondenze ambigue porta alla scheda attiva
nella stessa lingua. I preventivi e gli ordini continuano a richiedere i dati correnti.
`--rebuild` sostituisce soltanto le build automatiche `BISBUILD-*` legate a
`pc_builds`. Le configurazioni manuali sono preservate. Si preparano prima tutte
le combinazioni valide; la sostituzione avviene in transazione con lock. Un
errore o nessuna combinazione valida conserva le configurazioni precedenti.

Le configurazioni non fattibili con disponibilita e budget attuali non vengono
ricreate. Titoli, slug, descrizioni e prezzi usano la RAM realmente installata.
Le quantita sono persistite in `pc_build_items.qty`, gia presente nello schema.
Non e necessaria una nuova colonna DB per la scelta dei banchi.

Dopo ogni sincronizzazione commerciale riuscita si aggiornano prezzo, totale
nella descrizione, immagine del case e disponibilità dei PC esistenti. Le liste
pubbliche escludono subito un PC se manca un componente, se i suoi dati sono
scaduti, se la quantità disponibile è insufficiente o se il totale salvato non
corrisponde alla somma dei componenti. Una distinta precedente alla versione
di validazione 2 resta esclusa fino alla rigenerazione.

### Limiti delle richieste IA

Il riepilogo commerciale considera CPU, schede madri, RAM, dischi, schede
video, alimentatori, case e dissipatori disponibili. Per ogni categoria
riporta il numero di modelli e i percentili 10, 50 e 90 dei prezzi di vendita.
Al massimo quattro nomi di esempio illustrano i prezzi mediani. Il modello
può confermare le soglie o motivare singole modifiche a RAM, archiviazione,
potenza minima e massima dell'alimentatore e prezzo minimo del case.
Compatibilità, tipo di disco e requisiti della scheda video restano locali.
Una risposta assente o incoerente attiva le regole locali.

Il client stima il consumo dividendo per quattro i caratteri del messaggio,
arrotondando per eccesso e aggiungendo la risposta massima. Per la richiesta
iniziale il test richiede meno di 9.000 caratteri e la risposta è limitata a
2.200 token. La revisione di ogni proposta riceve soltanto il profilo scelto,
i componenti principali, il costo aggregato delle periferiche e il totale.
La risposta è limitata a 220 token. Il limite di 5.000 token al minuto è
condiviso tra le richieste dello stesso profilo. Il client può quindi attendere
che si liberi quota anche quando ogni singola richiesta rientra nel limite.

### Ciclo pianificato

Il processo delle 04:45 in Europe/Rome usa `--require-fresh-full`. Importazione
e generazione condividono un lock. Il controllo richiede come ultimo ciclo
Runner il full avviato dalle 04:15 dello stesso giorno, concluso e con dati
di età massima 45 minuti o meno se la scadenza commerciale è più breve.
Un ciclo parziale, fallito, interrotto o commerciale successivo blocca la
generazione. Un avviso sulle sole immagini consente la generazione se
`commercial_complete` è vero, l'elaborazione dei dettagli è riuscita e
la copertura verificata è almeno il 70%. Il monitoraggio conserva l'avviso.

### Prova completa su copia locale

Con PHP CLI configurato per MySQL su 127.0.0.1 porta 3307, un clone
`bisped_refactor` e il catalogo immagini locale, predisporre in una cartella
privata sotto `.local` i file `articoli.txt`, `prezzi.txt`, `dispo.txt`,
`immagini.txt` e `descp.txt` dello stesso ciclo.

```text
php -c .local/php.ini scripts/dev/test-pc-catalog-cycle.php --feed=.local/verification-2/runner
```

Il test crea un database temporaneo con le sole tabelle del catalogo, aggiorna
gli orari sulla copia privata del batch e usa le foto già presenti. I comandi
CLI vengono eseguiti senza download e senza IA. Il test copre ciclo completo,
rigenerazione incrementale, ricostruzione, indisponibilità e variazione di
prezzo della RAM, errori dei file e del trasporto immagini. In uscita elimina
la copia e il database temporanei. Non aggiungere al repository i dati del
fornitore, le credenziali o i tracciati.

Il test browser usa Chrome gia installato e Playwright nella cartella privata
`.local/browser-test`, senza usare il profilo personale del browser. Le catture
sono salvate in `.local` e restano escluse da Git.
