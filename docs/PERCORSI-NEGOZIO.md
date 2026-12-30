# Vendite e consulenza a Piombino

La home e il menu IT/EN portano a tre reparti. Mantieni i tre accessi visibili anche su telefono. La destinazione commerciale resta Bisped.

| Reparto | Ingresso | Risultato da verificare |
| --- | --- | --- |
| Telefonia | /telefonia · /en/mobile-services | Il cliente può scegliere più esigenze. La rete di provenienza resta distinta da quella desiderata. Le scelte arrivano al contatto o alla prenotazione. |
| Informatica e gaming | /products · /en/products | Il catalogo dà precedenza ai filtri dei PC. Il preventivo PC su misura usa il tema GM. Per componenti e disponibilità fanno fede i controlli del catalogo. |
| Energia | /energia · /en/energy | Il cliente può descrivere l'esigenza oppure indicare chi emette la bolletta. La richiesta va al negozio con tema EN. |

L'eventuale campagna esterna riconosciuta conserva l'attribuzione. Il campo di servizio regola la richiesta al reparto. Il negozio di Piazza Costituzione e il punto di Via Pascoli 2 sono a Piombino.

## Telefonia

La fonte dell'offerta resta disponibile al personale nel CMS, con verifica umana e scadenza automatica. Per una guida operativa vedi [Offerte telefoniche](TELEFONIA-OFFERTE.md). La scheda cliente mostra condizioni, durata e totale di una singola proposta verificata. Per la valutazione si chiede assistenza al negozio.

L'ordine dei primi sette marchi deriva da `Operators::all()`. Le richieste Vodafone confluiscono in Fastweb. I due vecchi percorsi IT/EN reindirizzano in modo permanente. Nessuna scheda Vodafone autonoma in sitemap. Conservare i codici di attribuzione delle pagine social locali. Nel blog il nome dell'editore rimane leggibile senza un collegamento commerciale. Le altre attribuzioni editoriali restano invariate.

## Energia

L'elenco dei fornitori proviene dai nomi degli operatori nel catalogo interno del progetto MIRA, revisione `2929730b486dca1ee766dd72142236ac2a81e36f`, file `data/offers.json`. Serve a identificare la bolletta del cliente. È distinto dalle offerte attivabili in negozio. Il sito non contiene tariffe copiate da MIRA, classifiche, comparatori o collegamenti pubblici a MIRA. Non occorre connettersi a MIRA per visualizzare la pagina. Per aggiornare i soli nominativi delle bollette verificare `Energy::SUPPLIERS`.

## Marchi

Gli originali trasparenti sono serviti dal sito, senza chiamate esterne. Il componente `provider-mark` cerca prima SVG poi PNG o WebP in `public/assets/brands/`, usando lo slug del marchio. Per un futuro operatore del CMS viene mostrato il nome finché manca una risorsa approvata. Verificare che gli SVG siano privi di script, eventi e riferimenti esterni. Sostituire il file se il gestore fornisce una nuova risorsa autorizzata. I marchi restano dei rispettivi titolari.

La tabella documenta soltanto l'origine delle risorse tecniche. Non viene distribuita nel sito.

| Marchio | Risorsa di origine |
| --- | --- |
| tim | [tim.png](https://risorsec.tim.it/content/dam/flytoco-areapubblica-aemfe/tim_it/img/temi/2025/logo_0033A1.png) |
| fastweb | [fastweb.svg](https://upload.wikimedia.org/wikipedia/commons/7/77/Fastweb_logo_%282020-present%29.svg) |
| sky | [sky.png](https://images.contentstack.io/v3/assets/blta6c52b9cd5519be3/blt6d53a02ef6177c05/695f842a703d265f9e622b42/logo_sky_spectrum.png) |
| windtre | [windtre.svg](https://www.windtre.it/content/dam/cma/windtre/resources/components/header/big.svg) |
| iliad | [iliad.png](https://www.iliad.it/assets/images/logo.png) |
| kena | [kena.png](https://www.kenamobile.it/wp-content/uploads/logo_kena-1.png) |
| very-mobile | [very-mobile.svg](https://verymobile.it/content/dam/cma/verymobile/resources/logo.svg) |
| iren | [iren.png](https://www.irenlucegas.it/content/dam/iren/evergreen/icone-e-loghi/loghi/logo_iren_color_2020.png) |
| enel | [enel.svg](https://www.enel.it/content/dam/enel-common-lib/images/original-logo-solid.svg) |
| plenitude | [plenitude.svg](https://eniplenitude.com/content/dam/plenitude-it/immagini/icone/nuovo-menu/new%20logo%20desktop.svg) |
| edison | [edison.svg](https://upload.wikimedia.org/wikipedia/commons/a/a0/Edison_-_logo_%28Italy%2C_2016%29.svg) |
| hera-comm | [hera-comm.webp](https://heracomm.gruppohera.it/o/hera-theme/images/logo_new.webp) |
| acea | [acea.svg](https://www.acea.it/content/dam/acea-corporate/brand/logos/Logo-color.svg) |
| magis | [magis.png](https://www.gruppomagis.it/o/adaptive-media/image/1154153/Thumbnail-300x300/Logo-magis-ENERGIA-colore-sfondo-trasp.png?t=1768211659792) |
| duferco | [duferco.png](https://dufercoenergia.com/wp-content/uploads/2025/03/logo-DE.png) |
| optima | [optima.svg](https://www.optimaitalia.com/wp-content/themes/optima-italia/assets/img/optima_new.svg) |
| octopus | [octopus.svg](https://upload.wikimedia.org/wikipedia/commons/0/0c/Octopus_Energy_logo_%282019%29.svg) |
| a2a | [a2a.png](https://www.a2asmartcity.it/wp-content/uploads/2026/05/a2a-logo.png) |
| sorgenia | [sorgenia.svg](https://www.sorgenia.it/sites/default/themes/sorgenia/assets/images/logo.svg) |

## Controlli locali

Con il laboratorio di sviluppo attivo eseguire le prove commerciali, CMS e front end indicate nel manuale. Il test `scripts/dev/test-storefront.cjs` controlla su tre browser la trasparenza dei diciannove file, l'ordine dei marchi, le scelte in home e l'accesso al preventivo. Il test `scripts/dev/smoke-contact-flow.mjs` invia esclusivamente al laboratorio con identità sintetiche e controlla i dati registrati, l'unicità e la coda simulata.
