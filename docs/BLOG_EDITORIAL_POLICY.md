# Blog editorial policy

Il blog bisp&d deve essere utile anche senza aprire la fonte originale. Il cron prepara esclusivamente bozze private. La pubblicazione richiede la revisione della redazione.

## Regole di pubblicazione

- Ogni articolo deve avere una versione italiana e una inglese complete.
- Ogni versione deve spiegare il fatto, il contesto, l'impatto pratico, cosa verificare e il punto di vista bisp&d.
- Prezzi, date, copertura, disponibilita e specifiche non possono essere inventati.
- Le pagine tariffarie vengono pubblicate solo se il contenuto estratto contiene una novita verificabile e cambia rispetto all'ultima acquisizione.
- URL canonico e fingerprint impediscono duplicati della stessa fonte.
- Il cron prova ad acquisire il testo pubblico della fonte oltre all'estratto RSS, senza accedere a URL locali o privati.
- Ogni bozza richiede una copertina locale verificata. Se manca, la generazione viene saltata e il problema compare nel registro.
- La fonte originale appare in coda all'articolo, in piccolo, e si apre in una nuova scheda.
- Il rendering decodifica le entita HTML prima dell'escape finale per evitare anteprime come `&amp;amp;` o `&#039;`.

## Selezione e verifica delle copertine

Per una fonte del registro `scripts/auto-update/sources.json` è possibile specificare `approved_covers`. Le chiavi sono gli URL canonici degli articoli, privi di frammenti e parametri di tracciamento. Usare esclusivamente materiali per i quali si è documentata l'autorizzazione, verificando corrispondenza con l'articolo, eventuale attribuzione richiesta e scadenza dei diritti. Un esempio con file del negozio già presente è il seguente.

```json
{
  "approved_covers": {
    "https://example.invalid/articolo-notebook": "/media/banners/banner-notebook.jpg"
  }
}
```

Per un file remoto autorizzato, al posto del percorso si può indicare un oggetto con `url` HTTPS e `sha256` di 64 cifre esadecimali minuscole. Solo la generazione reale può procurarsi quel preciso file, senza reindirizzamenti. La copia verificata rimane in `public/media/blog`. Le immagini dichiarate nei feed, nel contenuto HTML e nei metadati social della fonte sono ignorate. Non abilitare interi domini.

In assenza di una scelta esplicita utilizzabile, la redazione cerca fra le foto verificate del catalogo per marca e modello nel titolo, poi seleziona un'immagine illustrativa per argomento. Una notizia sui MacBook può provenire da una fonte dedicata agli smartphone. In assenza di un'illustrazione adatta si usa la vetrina del negozio. Queste immagini non implicano un'offerta commerciale o la disponibilità in negozio.

La copertina deve essere un JPEG, PNG o WebP locale decodificabile con PHP GD, di almeno 320 × 180 pixel, entro 12 megapixel e 5 MiB. Si verificano il percorso pubblico, il formato reale e l'integrità del file. Il controllo si ripete quando si pubblica dal CMS una bozza automatica. Prima della pubblicazione verificare in amministrazione la miniatura, la pertinenza dell'immagine, la fonte e i due testi. Il dettaglio pubblico usa la copertina locale anche per Open Graph e Twitter.

## Fonti e prove locali

Il lettore RSS e Atom valuta fino a 50 risultati pertinenti per fonte, inclusi quelli successivi ai duplicati. Un errore di rete o di formato viene registrato e lascia spazio alle altre fonti. Le pagine tariffarie devono riportare elementi misurabili, per esempio un prezzo o una quantità di dati. Prima di salvare una bozza generata, il sistema confronta prezzi in euro, dollari o sterline e percentuali esplicite nei due testi con la fonte. Il controllo numerico non stabilisce a quale prodotto si riferisca una cifra, né verifica date o condizioni. Anche una variazione verificabile richiede il controllo della redazione. Il limite globale di generazione conta i tentativi editoriali e protegge il budget anche se il modello fallisce.

Per il solo controllo delle foto usare PHP con GD e una cartella `.local` scrivibile.

```bash
php scripts/dev/test-editorial-covers.php
```

La prova integrata richiede il profilo isolato locale `bisped_refactor`, il server HTTP su `127.0.0.1:18090`, `.local/php.ini` e l'eseguibile PHP indicato da `BISPED_TEST_PHP` o già nel PATH.

```bash
node scripts/dev/test-editorial.mjs
```

Le prove usano dati sintetici con `--fixture` e verificano feed, deduplica, errori, copertine locali, anteprime social e risposte 404 per le bozze italiane e inglesi. Le bozze di prova vengono eliminate al termine e le esecuzioni restano nel registro locale. Per verificare anche la decodifica nei tre browser impostare `BISPED_TEST_PLAYWRIGHT` sul percorso del modulo Playwright con i browser già installati ed eventualmente `BISPED_TEST_CHROME` sull'eseguibile Chromium. Le anteprime vengono renderizzate in memoria senza pubblicazione. L'opzione `--dry-run` da sola può leggere fonti reali, mentre `--fixture` esclude sia le richieste esterne sia l'uso del modello.

## Controllo qualità

Il modello editoriale riceve prima un prompt strutturato in italiano. Solo se il testo supera il controllo qualita, una seconda richiesta traduce integralmente lo stesso articolo in inglese. Titolo e anteprima vengono derivati dalla rispettiva versione per evitare contenuti ibridi. Se il modello non è disponibile o restituisce contenuti sotto soglia, il cron scarta la bozza. Il testo di esempio viene usato solo nelle simulazioni tecniche. Gli articoli legacy troppo brevi devono essere rimossi o riscritti prima della pubblicazione.

La redazione usa il profilo editoriale del CMS. Il client applica i limiti impostati sul server. L'esecuzione delle 05:00 prevede tre tentativi e passa alla fonte successiva dopo ogni bozza. Una fonte può non restituire novità o essere scartata. I numeri relativi a prezzi, percentuali e versioni dei sistemi operativi supportati devono corrispondere alla fonte e alla traduzione. Resta necessaria la verifica redazionale di nomi, date, misure e affermazioni, in particolare in ambito sanitario.

Per smartphone Android e orologi connessi il sito dispone di due illustrazioni originali in `public/assets/storefront/editorial-*.png`. Verificare sempre l'anteprima della copertina prima di pubblicare.

Il normalizzatore statico si verifica senza chiamate API con:

```bash
runtime/bin/frankenphp php-cli scripts/test-gemini-normalizer.php
```

Prima del deploy su un database esistente eseguire:

```bash
runtime/bin/frankenphp php-cli scripts/migrate-blog-editorial.php
```
