import fs from 'node:fs';
import {spawnSync} from 'node:child_process';
import assert from 'node:assert/strict';
import {randomBytes} from 'node:crypto';
import {createRequire} from 'node:module';
import path from 'node:path';

const tag='demo'+randomBytes(8).toString('hex');
const file='.local/'+tag+'.json';
const base='http://127.0.0.1:18090';
const url='https://example.invalid/'+tag;
const guard=String.raw`require "app/bootstrap.php";
if(config("app.env")!=="local" || config("database.host")!=="127.0.0.1" || config("database.database")!=="bisped_refactor") exit(2);
$db=\App\Core\Database::connection();`;

function php(args,code=0){
    const p=spawnSync(process.env.BISPED_TEST_PHP || 'php',['-c',process.env.BISPED_TEST_PHP_INI || '.local/php.ini',...args],{encoding:'utf8',windowsHide:true});
    assert.equal(p.status,code,p.stdout+p.stderr);
    return p.stdout;
}
function query(sql){
    return JSON.parse(php(['-r',guard+'echo json_encode($db->query($argv[1])->fetchAll(PDO::FETCH_NUM));',sql]));
}

// Exercise only the pure generation functions with canned responses. Never load the cron or a provider.
const ingest=fs.readFileSync('scripts/auto-update/ingest.php','utf8');
const functions=ingest.slice(ingest.indexOf('function clean_text('),ingest.indexOf('function canonical_source_url('))
    +ingest.slice(ingest.indexOf('function editorial_html_prompt('),ingest.indexOf('function fallback_editorial('));
assert(functions.includes('function generate_editorial('));
assert(!/function llm_generate\(|\brequire\b|\$pdo\b|GeminiClient/.test(functions));
const codes=php(['-r',String.raw`
    require 'app/Services/Cms/EditorialEvidence.php';
    require 'app/Support/HtmlSanitizer.php';
    use App\Services\Cms\EditorialEvidence;
    use App\Support\HtmlSanitizer;
    function llm_generate(...$args) {return array_shift($GLOBALS['answers']);}
    `+functions+String.raw`
    $item=['title'=>'fixture','summary'=>'test','link'=>'https://example.invalid/private-marker'];
    $valid='<h2>Fixture</h2>'.str_repeat('<p>'.str_repeat('Sample text. ',30).'</p>',5);
    $unsafe=$valid.'<p>We often see people in our shop.</p>';
    $results=[];
    foreach ([[null],['<h2>private-marker</h2>'],[$unsafe],[$valid,' '],[$valid,'<p>x</p>'],
              [$valid,$unsafe],[$valid,$valid.'<p>99%</p>'],[$valid,$valid]] as $answers) {
        $article=generate_editorial($item,'Demo','test',$reason);
        $results[]=$article ? 'ok' : $reason;
        if ($answers || ($article && $reason!==null)) throw new RuntimeException('Unexpected generation count or stale code');
    }
    echo json_encode($results);
`]);
assert.deepEqual(JSON.parse(codes),['missing_response_it','html_rejected_it','editorial_safety_it',
    'missing_response_en','html_rejected_en','editorial_safety_en','source_evidence_mismatch','ok']);
console.log('OK sette cause editoriali, risposta valida e nessuna richiesta esterna');
if(process.argv.includes('--diagnostics-only')) process.exit(0);

assert.equal(query('SELECT 1')[0][0],1);
// The daily job and the queue share the 05:00 slot. An occupied lock must
// be distinguishable from a successful poll without any queued work.
if (query("SELECT COUNT(*) FROM editorial_runs WHERE state IN ('queued','running')")[0][0] === 0) {
    const empty = JSON.parse(php(['scripts/auto-update/ingest.php','--queued']));
    assert.equal(empty.state, 'empty');
    assert.ok(Date.parse(empty.finished_utc) >= Date.parse(empty.started_utc));
    const busy = JSON.parse(php(['-r', guard + String.raw`
        if (!$db->query("SELECT GET_LOCK('bisped-editorial',0)")->fetchColumn()) exit(3);
        $process = proc_open([PHP_BINARY,'-c','.local/php.ini','scripts/auto-update/ingest.php','--queued'],
            [1=>['pipe','w']],$pipes);
        echo stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        exit(proc_close($process));`]));
    assert.equal(busy.state,'busy');
    assert.equal(busy.job,'editorial_queue');
    console.log('OK Coda editoriale vuota e blocco concorrente distinti');
}
console.log(php(['scripts/dev/test-editorial-covers.php']).trim());
php(['-r',String.raw`
    require 'app/Services/Cms/EditorialEvidence.php';
    use App\Services\Cms\EditorialEvidence as E;
    if (E::excerpt('Già qui. Una seconda frase molto lunga.', 15) !== 'Già qui.'
        || E::excerpt('Sono già disponibili', 12) !== 'Sono già…'
        || E::excerpt('iOS 27.3 è pronto.', 10) !== 'iOS 27.3…'
        || E::excerpt('Un testo breve.') !== 'Un testo breve.'
        || !E::currentNews('2026-12-01', '2026-12-31')
        || E::currentNews('2026-11-30', '2026-12-31')
        || E::currentNews('2027-01-01', '2026-12-31')
        || E::currentNews(null, '2026-12-31')) {
        throw new RuntimeException("Estratti o intervallo delle news errati");
    }
    $intro = "Prima frase. " . str_repeat("testo di prova ", 20);
    $old = ['auto_generated'=>1,'snippet'=>mb_substr($intro, 0, 260),'content_html'=>'<p>'.$intro.'</p>'];
    if (E::lead($old,false) !== "Prima frase."
        || E::lead(['snippet'=>'Riassunto redazionale'] + $old,false) !== "Riassunto redazionale"
        || E::lead(['auto_generated'=>0] + $old,false) !== $old['snippet']) {
        throw new RuntimeException("Estratto aggiornato o manuale alterato");
    }
    foreach (['Stop your medication today.', 'Dal nostro laboratorio osserviamo che il modello funziona.',
              '<p>We often see people in our shop.</p>',
              'Apnea: raccogliete almeno sette notti consecutive.',
              'For sleep apnea, start treatment at home.',
              'I dispositivi sono in preordine e arriveranno ad agosto.',
              'These devices will hit shelves in August.'] as $unsafe) {
        if (E::safeDraft($unsafe, '2026-08-12', '2026-12-31')) {
            throw new RuntimeException("Bozza da riesaminare non scartata");
        }
    }
    if (!E::safeDraft('Il 20 agosto è uscito il telefono. Verifica la compatibilità.', '2026-08-12', '2026-12-31')) {
        throw new RuntimeException("Respinto un riepilogo storico");
    }
    if (!E::supported("€19,00","19 euro","€19.00")
        || !E::supported("1.299,90 €","1299,90€","€1,299.90")
        || !E::supported("€0","0 eur","0 EUR")
        || !E::supported("19%","19 per cento","19 percent")
        || E::supported("100€","90 EUR","90 euros")
        || E::supported("10%","10%","")
        || E::supported("19 euro","19 euro","19 USD")
        || E::supported("Nessuna offerta","Sconto del 50%","50% discount")
        || E::supported("Aggiornamento","Novità","Only &euro;19")
        || E::relevant("Il programma", ["ROG"])
        || !E::relevant("Intel ROG X1", ["rog"])) {
        throw new RuntimeException("Verifica importi e pertinenza fallita");
    }`]);
console.log('OK prezzi e percentuali nelle due lingue, parole chiave e falsi positivi');
const feed={brand:'Apple',enabled:true,type:'rss',url:url+'/feed.xml?key=private-marker',keywords:['iPhone','MACBOOK']};
const offer={brand:'Test',enabled:true,type:'scrape',url,keywords:['fibra']};
function run(sources,state,drafts,errors=0,limit=2){
    fs.writeFileSync(file,JSON.stringify(sources));
    const args=['scripts/auto-update/ingest.php','--all','--fixture='+file,'--limit='+limit,'--verbose'];
    const firstId=query('SELECT COALESCE(MAX(id),0) FROM editorial_runs')[0][0];
    const dry=state==='dry';
    if(dry) args.push('--dry-run');
    const output=php(args,errors?1:0);
    assert.ok(!output.includes('private-marker'),'Secret in output');
    const rows=query('SELECT state,drafts,errors FROM editorial_runs WHERE id>'+firstId);
    assert.deepEqual(rows,dry?[]:[[state,drafts,errors]],output);
    return output;
}
const item={title:'Offerta fibra '+tag,summary:'20 euro al mese',link:url,date:'2026-10-10',kind:'offer'};
function prices(...items){return {connettivita:[{...offer,items}]};}
const genericOffer='Scopri tutte le soluzioni per la fibra, le offerte promozionali per la casa e i vantaggi dedicati ai clienti presso il nostro negozio.';
const html=(text)=>'<html><head><meta content="Fibra '+tag+'" property="og:title"><meta content="'+text+'" name="description"></head></html>';
const first='<item><title>iPhone 16 '+tag+'</title><link>'+url+'/iphone?z=2&amp;utm_source=test&amp;a=1#test</link>'+
    '<content:encoded><![CDATA[<p>Aggiornamento dalla redazione &amp; novità</p>]]></content:encoded>'+
    '<enclosure url="https://example.invalid/no-rights.jpg" type="image/jpeg"/><pubDate>Sat, 10 Oct 2026 10:00:00 GMT</pubDate></item>';
const second='<item><title>MacBook Pro '+tag+'</title><link>macbook</link><description>Caratteristiche del portatile</description></item>';
function rss(entries){
    return {...feed,xml:'<rss xmlns:content="http://purl.org/rss/1.0/modules/content/"><channel>'+entries+'</channel></rss>'};
}
const atom={...feed,xml:'<feed xmlns="http://www.w3.org/2005/Atom"><entry><title>Portatili Apple '+tag+'</title>'+
    '<link rel="self" href="'+url+'/self"/><link rel="alternate" href="/'+tag+'/air"/>'+
    '<content type="html">Nuovo macbook e dettagli</content><published>2026-11-01T10:00:00Z</published></entry></feed>',
    approved_covers:{[url+'/air']:'/media/banners/banner-notebook.jpg'}};
const broken={...feed,xml:'<rss><channel><item>'};

async function checkPrivateCover(slug,cover){
    for(const prefix of ['/blog/','/en/blog/']){
        const response=await fetch(base+prefix+slug,{redirect:'manual'});
        assert.equal(response.status,404);
        await response.arrayBuffer();
    }
    const response=await fetch(base+cover,{redirect:'manual'});
    assert.equal(response.status,200,cover);
    assert.match(response.headers.get('content-type'),/^image\/(jpeg|png|webp)/);
    assert.deepEqual(Buffer.from(await response.arrayBuffer()),fs.readFileSync('public'+cover));
}

function renderViews(slug){
    return php(['-r',guard+String.raw`
        $q=$db->prepare("SELECT * FROM blog_posts WHERE slug=? AND auto_generated=1 AND is_published=0");
        $q->execute([$argv[1]]);
        $post=$q->fetch();
        \App\Core\View::renderPartial("admin/posts/index-content",["posts"=>[$post],"notice"=>null,"error"=>null,"csrfToken"=>""]);
        foreach(["/blog/","/en/blog/"] as $prefix){
            $_SERVER["REQUEST_URI"]=$prefix.$post["slug"];
            \App\Core\View::renderPartial("public/partials/blog-card",compact("post"));
            \App\Core\View::renderPartial("public/blog-post-content",compact("post"));
        }
        $post['published_at']='2026-12-31';
        $post['title']=$post['title_en']='Demo &amp; test';
        $post['content_html']=$post['content_html_en']='<h2><strong>Demo &amp; test</strong></h2><p>Prova.</p><h2>Secondo titolo</h2>';
        foreach(['/blog/'=>'31 dicembre 2026','/en/blog/'=>'31 December 2026'] as $prefix=>$date){
            $_SERVER['REQUEST_URI']=$prefix.$post['slug'];
            ob_start();
            \App\Core\View::renderPartial('public/blog-post-content',compact('post'));
            $view=ob_get_clean();
            if(!str_contains($view,$date)||!str_contains($view,'<h2>Secondo titolo</h2>')||str_contains($view,'<h2><strong>Demo')) {
                throw new RuntimeException("Titolo iniziale o data errati");
            }
        }
        $post['content_html_en']='<h2>Distinct heading</h2>';
        ob_start();
        \App\Core\View::renderPartial('public/blog-post-content',compact('post'));
        if(!str_contains(ob_get_clean(),'<h2>Distinct heading</h2>')) throw new RuntimeException("Perso un titolo diverso");
        `,slug]);
}

function checkMetadata(slug,cover){
    const html=php(['-r',guard+String.raw`
        $q=$db->prepare("SELECT * FROM blog_posts WHERE slug=? AND auto_generated=1 AND is_published=0");
        $q->execute([$argv[1]]);
        $post=$q->fetch();
        foreach(["/blog/","/en/blog/"] as $prefix){
            $_SERVER["REQUEST_URI"]=$prefix.$post["slug"]."?utm_campaign=private-marker";
            ob_start();
            \App\Core\View::renderPartial("public/blog-post",compact("post"));
            $html=ob_get_clean();
            $document=new DOMDocument();
            $document->loadHTML($html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
            $meta=[];
            foreach($document->getElementsByTagName("meta") as $entry) {
                $name=$entry->getAttribute("property") ?: $entry->getAttribute("name");
                if(in_array($name,["og:type","og:url","og:title","og:image","twitter:image","twitter:title"],true)){
                    $meta[$name]=$entry->getAttribute("content");
                }
            }
            $meta["title"]=$prefix==="/blog/" ? $post["title"] : $post["title_en"];
            $out[]=$meta;
        }
        echo json_encode($out, JSON_THROW_ON_ERROR);`,slug]);
    for(const meta of JSON.parse(html)){
        assert.equal(meta['og:type'],'article');
        assert.equal(meta['og:title'],meta.title);
        assert.equal(meta['twitter:title'],meta.title);
        assert.equal(meta['og:image'],meta['twitter:image']);
        assert.equal(new URL(meta['og:image']).pathname,cover);
        assert.ok(!meta['og:url'].includes('private-marker'));
    }
}

// Optional browser check against loopback with templates rendered in memory, never published.
async function checkBrowser(html,cover){
    const {chromium,firefox,webkit}=createRequire(import.meta.url)(path.resolve(process.env.BISPED_TEST_PLAYWRIGHT));
    for (const engine of [chromium,firefox,webkit]){
        const browser=await engine.launch({headless:true,executablePath:engine===chromium?process.env.BISPED_TEST_CHROME:undefined});
        try {
            const page=await browser.newPage({viewport:{width:390,height:844}});
            await page.route('**/*',route=>new URL(route.request().url()).origin===base?route.continue():route.abort());
            await page.route(base+'/preview',route=>route.fulfill({contentType:'text/html',
                body:'<!doctype html><link rel="stylesheet" href="/assets/css/utilities.css">'+
                    '<link rel="stylesheet" href="/assets/css/app.css">'+html}));
            await page.goto(base+'/preview');
            const images=page.locator('img[src="'+cover+'"]');
            assert.equal(await images.count(),5);
            for(const image of await images.all()){
                await image.scrollIntoViewIfNeeded();
                await page.waitForFunction(el=>el.complete && el.naturalWidth>0,await image.elementHandle(),{timeout:8000});
                await image.evaluate(el=>el.decode());
                assert.ok(await image.isVisible());
                assert.ok(await image.evaluate(el=>el.naturalWidth>=320 && el.naturalHeight>=180 && getComputedStyle(el).objectFit==='contain'));
            }
            console.log('OK '+engine.name()+' anteprima amministrativa e copertine IT/EN');
        } finally {await browser.close();}
    }
}

try{
    run(prices(item,item),'drafts',1);
    run(prices(item),'empty',0);
    run(prices({...item,summary:'21 euro al mese'}),'drafts',1);
    run({connettivita:[{...offer,html:html(genericOffer)}]},'empty',0);
    run({connettivita:[{...offer,html:html(genericOffer+' Prezzo 22,90 € al mese.')} ]},'drafts',1);
    run({smartphone:[broken]},'error',0,1);
    const invalid='<item><title>Altro '+tag+'</title><link>'+url+'/other</link></item>'+
        '<item><title>iPhone '+tag+'</title><link>javascript:void(0)</link></item>'+
        '<item><title>iPhone '+tag+'</title><link>http://127.0.0.1/fake</link></item>'+
        '<item><title>iPhone '+tag+'</title><link>'+url+'/bad</link><pubDate>not-a-date</pubDate></item>';
    run({smartphone:[rss(invalid)]},'empty',0);
    assert.match(run({smartphone:[rss(first+second)]},'dry',0,0,1),/Editorial attempts: 1/);
    run({smartphone:[rss(first)]},'drafts',1);
    const duplicate=first.replace('z=2&amp;utm_source=test&amp;a=1#test','a=1&amp;z=2').replace('iPhone 16','iPhone rinominato');
    run({smartphone:[rss(duplicate)]},'empty',0);
    assert.match(run({smartphone:[broken,rss(duplicate+second)]},'partial',1,1,1),/XML/);
    run({smartphone:[atom]},'drafts',1);
    const rows=query("SELECT slug,is_published,image_url,source_url,title_en,content_html,content_html_en FROM blog_posts WHERE source_url LIKE '"+url+"%' AND auto_generated=1");
    assert.equal(rows.length,6);
    for(const [slug,published,cover,source,en,body,bodyEn] of rows){
        assert.equal(published,0);
        assert.ok(en && body && bodyEn);
        await checkPrivateCover(slug,cover);
        if(source===url){
            assert.equal(cover,'/media/banners/banner-teleassistenza.jpg');
        } else if(source===url+'/iphone?a=1&z=2'){
            assert.equal(cover,'/media/products/apple-iphone-16-128gb.jpg');
            assert.match(body,/novità/);
            checkMetadata(slug,cover);
            const html=renderViews(slug);
            assert.equal(html.split('src="'+cover+'"').length-1,5);
            assert.match(html,/Original source/);
            assert.match(html,/Fonte originale/);
            if(process.env.BISPED_TEST_PLAYWRIGHT) await checkBrowser(html,cover);
        } else {
            assert.ok([url+'/air',url+'/macbook'].includes(source),source);
            assert.equal(cover,'/media/banners/banner-notebook.jpg');
        }
    }
    console.log('OK RSS, Atom, offerte, deduplica, errori, limite, copertine HTTP e 6 bozze private IT/EN');
} finally {
    fs.rmSync(file,{force:true});
    // Only our random, unpublished fixture rows in the isolated local database.
    php(['-r',guard+'$db->prepare("DELETE FROM blog_posts WHERE source_url LIKE ? AND auto_generated=1 AND is_published=0")->execute([$argv[1]."%"]);',url]);
}
