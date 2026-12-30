<?php
use App\Services\Commercial\Campaigns;
use App\Services\Marketing\Content;
use App\Services\Marketing\EditorialDesk;
use App\Services\Marketing\Profiles;
use App\Services\Security\Csrf;

$e=static fn($s)=>htmlspecialchars((string)$s, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$token=Csrf::token();
$hidden=static function (string $action) use($token,$item,$e): void { ?>
    <input type="hidden" name="csrf_token" value="<?= $e($token) ?>">
    <input type="hidden" name="action" value="<?= $e($action) ?>">
    <input type="hidden" name="id" value="<?= (int)($item['id']??0) ?>">
    <input type="hidden" name="revision" value="<?= (int)($item['revision']??0) ?>">
<?php };
$opts=static function(array $map, string $value) use($e): void {
    foreach ($map as $key=>$label) echo '<option value="'.$e($key).'" '.($key===$value?'selected':'').'>'.$e($label).'</option>';
};
$themes=[];
foreach (Content::topics() as $key=>$topic) $themes[$key]=Campaigns::all()[$key.'-FB01']['theme'];
$label=Campaigns::labels();
$state=$item['state']??null;
$dateValue=static fn($v)=>$v?date('Y-m-d\TH:i',strtotime($v)):'';
?>
<div class="marketing">
    <div class="mk-row">
        <h1 class="text-2xl font-black">Marketing e social</h1>
        <a href="/admin/commercial?report=campaigns">Risultati e margini →</a>
    </div>
    <nav class="mk-nav" aria-label="Sezioni marketing">
        <?php foreach (['editor'=>'Crea contenuto','desk'=>'Redazione · '.array_sum($stats),'profiles'=>'Profili e recensioni'] as $key=>$name): ?>
            <a href="/admin/marketing?tab=<?= $key ?>" <?= $tab===$key?'aria-current="page"':'' ?>><?= $e($name) ?></a>
        <?php endforeach; ?>
    </nav>
    <?php if ($error): ?><p role="alert" class="mk-error"><?= $e($error) ?></p><?php endif ?>
    <?php if ($notice): ?><p role="status" class="mk-ok"><?= $e($notice) ?></p><?php endif ?>
    <?php if (!empty($stats['review'])): ?>
        <p class="mk-error"><a href="/admin/marketing?tab=desk&amp;state=review">Controlla <?= (int)$stats['review'] ?> esiti incerti prima di ripetere una pubblicazione.</a></p>
    <?php endif ?>
    <?php if ($tab==='profiles'): ?>
        <div class="mk-grid">
            <section class="card">
                <h2>Profili ufficiali del negozio</h2>
                <p>Usa soltanto indirizzi HTTPS che hai verificato. Lascia vuoti i canali da nascondere. I collegamenti compaiono nel piè di pagina senza incorporare contenuti esterni.</p>
                <?php if ($admin): ?>
                <form method="post" action="/admin/marketing">
                    <?php $hidden('profiles'); foreach (Profiles::LABELS as $key=>$name): ?>
                        <label><?= $e($name) ?><input name="<?= $key ?>" type="url" maxlength="500" placeholder="https://" value="<?= $e($profiles[$key]??'') ?>"></label>
                    <?php endforeach ?>
                    <h3>Misurazione facoltativa</h3>
                    <p>Solo identificatori pubblici. I valori già configurati sul server hanno precedenza. Gli strumenti si caricano dopo il consenso del visitatore.</p>
                    <label>ID di misurazione GA4<input name="ga4" placeholder="G-…" maxlength="18" value="<?= $e($settings['marketing_ga4']??'') ?>"></label>
                    <label>ID del pixel Meta<input name="pixel" inputmode="numeric" maxlength="22" value="<?= $e($settings['marketing_pixel']??'') ?>"></label>
                    <label class="mk-check"><input type="checkbox" name="verified" value="1" required>Ho verificato titolarità dei profili, destinazioni e impostazioni privacy.</label>
                    <button class="btn-primary">Salva impostazioni</button>
                </form>
                <?php else: ?>
                    <?php foreach ($profiles as $key=>$url): ?><a href="<?= $e($url) ?>" rel="noreferrer"><?= $e(Profiles::LABELS[$key]) ?></a><br><?php endforeach ?>
                    <p>Solo un amministratore può modificare i profili.</p>
                <?php endif ?>
            </section>
            <aside class="card">
                <h2>Recensioni al ritiro</h2>
                <p>Invita tutti i clienti a raccontare la loro esperienza, senza incentivi. Usa il link diretto fornito dal <a href="https://support.google.com/business/answer/16816815?hl=it" rel="noreferrer" target="_blank">Profilo dell’attività Google</a>.</p>
                <?php if (isset($profiles['review'])): ?>
                    <div data-qr="<?= $e($profiles['review']) ?>" data-file="recensioni-bisped"></div>
                    <label>Testo per il banco<textarea id="review-copy" rows="5" readonly><?= $e("Com’è andata da BISP&D? Se vuoi, racconta la tua esperienza su Google. Grazie!\n".$profiles['review']) ?></textarea></label>
                    <button type="button" data-copy="review-copy">Copia invito</button>
                <?php else: ?><p class="mk-note">Il QR sarà disponibile dopo il salvataggio del link per scrivere una recensione.</p><?php endif ?>
                <h3>Pubblicazione tramite Meta</h3>
                <?php foreach (['FB','IG'] as $channelId): ?>
                    <p><?= Content::CHANNELS[$channelId] ?> · <?= $meta->enabled($channelId)?'Configurato sul server':'Esportazione manuale' ?></p>
                <?php endforeach ?>
                <p>Gestisci credenziali e permessi solo sul server. L’attivazione richiede la verifica del profilo e l’abilitazione esplicita della pubblicazione.</p>
                <h3>Controlli locali</h3>
                <p>Confronta periodicamente orari del negozio e degli sportelli. Sul profilo Google verifica collegamenti social e <a href="https://bisped.net/appuntamenti">prenotazioni</a>.</p>
            </aside>
        </div>
    <?php elseif ($tab==='desk'): ?>
        <section class="card">
            <div class="mk-row">
                <h2>Calendario e approvazioni</h2>
                <a href="/admin/marketing?export=csv">Scarica gli approvati validi · CSV</a>
            </div>
            <p>L’esportazione include solo gli approvati per uso manuale, con dati ancora validi. Orari di Roma. I contenuti in coda API restano separati.</p>
            <form method="get" class="mk-row">
                <input type="hidden" name="tab" value="desk">
                <label>Stato<select name="state"><option value="">Tutti</option><?php foreach (EditorialDesk::STATES as $key=>$title) $opts([$key=>$title.' · '.(int)($stats[$key]??0)],$filter); ?></select></label>
                <button>Filtra</button>
            </form>
            <?php if (!$items): ?><p class="mk-note">Nessun contenuto in questa vista. Parti da un servizio, da un articolo pubblicato o da un prodotto disponibile.</p><?php endif ?>
            <?php foreach (array_slice($items,0,15) as $entry): ?>
                <a class="mk-item" href="/admin/marketing?id=<?= (int)$entry['id'] ?>">
                    <span><b><?= $e($label[$entry['campaign_code']]??'') ?></b><br><?= $e(mb_strimwidth($entry['body'],0,100,'…')) ?></span>
                    <span><?= $e(EditorialDesk::STATES[$entry['state']]) ?><br><?= $e($entry['scheduled_at']?:'Senza data') ?><?= $entry['expires_at']<=date('Y-m-d H:i:s')?' · Scaduto':'' ?></span>
                </a>
            <?php endforeach; ?>
            <div class="mk-row">
                <?php foreach ([-1=>'← Precedenti',1=>'Successivi →'] as $d=>$name) if ($d<0?$page>1:count($items)>15): ?>
                    <a href="/admin/marketing?tab=desk&amp;state=<?= $e($filter) ?>&amp;page=<?= $page+$d ?>"><?= $name ?></a>
                <?php endif ?>
            </div>
        </section>
    <?php else: ?>
        <?php if (!$item): ?>
            <section class="card">
                <h2>Da dove partiamo?</h2>
                <form class="mk-row" method="get">
                    <label>Tema<select name="theme"><?php $opts($themes,$theme) ?></select></label>
                    <label>Canale<select name="channel"><?php $opts(Content::CHANNELS,$channel) ?></select></label>
                    <?php if ($type==='product'): ?>
                        <input type="hidden" name="product" value="<?= (int)$sourceId ?>">
                    <?php else: ?>
                        <label>Fonte<select name="post"><option value="">Servizio del negozio</option>
                            <?php foreach ($recent as $article): ?><option value="<?= (int)$article['id'] ?>" <?= $type==='post' && $sourceId===(int)$article['id']?'selected':'' ?>><?= $e(mb_strimwidth($article['title'],0,45,'…')) ?></option><?php endforeach ?>
                            <?php if ($type==='post' && !in_array($sourceId,array_map('intval',array_column($recent,'id')),true)): ?><option value="<?= $sourceId ?>" selected>Articolo #<?= $sourceId ?></option><?php endif ?>
                        </select></label>
                    <?php endif ?>
                    <button>Prepara testo</button>
                </form>
                <p>Trovi «Crea post social» anche in <a href="/admin/products">Catalogo</a> e <a href="/admin/posts">Blog</a>. Cambiando fonte o canale riparti dal testo suggerito.</p>
            </section>
        <?php endif ?>
        <?php if ($src || $item):
            $topic=Content::topics()[$theme];
            $row=$item??['campaign_code'=>Content::code($theme,$channel),'landing_path'=>$src['path'],'body'=>$src['text'],'image_path'=>$src['photo']];
            $link=Content::link($row);
            $preview=$item && $state==='approved' && $valid;
            $editable=$src && (!$item || in_array($state,['draft','approved'],true));
            $selected=$row['campaign_code'];
        ?>
        <div class="mk-grid">
            <section class="card">
                <div class="mk-row"><h2><?= $e($label[$selected]) ?></h2><strong><?= $e(EditorialDesk::STATES[$state]??'Proposta') ?></strong></div>
                <?php if ($item && $item['last_result']): ?><p class="mk-note"><?= $e($item['last_result']) ?></p><?php endif ?>
                <?php if ($src && $type!=='service'): ?><p>Fonte · <?= $e($src['title']) ?><?= $src['price']!==null?' · '.number_format($src['price'],2,',','.').' €':'' ?></p><?php endif ?>
                <?php if ($editable): ?>
                <form method="post" action="/admin/marketing">
                    <?php $hidden('draft') ?>
                    <input type="hidden" name="type" value="<?= $e($type) ?>">
                    <input type="hidden" name="source" value="<?= (int)$sourceId ?>">
                    <input type="hidden" name="theme" value="<?= $e($theme) ?>">
                    <input type="hidden" name="channel" value="<?= $e($channel) ?>">
                    <input type="hidden" name="fingerprint" value="<?= $e($src['hash']) ?>">
                    <label>Testo della bozza<textarea name="body" rows="8" maxlength="1400" required><?= $e($row['body']) ?></textarea></label>
                    <p>Il riferimento viene aggiunto al testo finale. Per Facebook, LinkedIn e WhatsApp viene aggiunto anche il link. Per Instagram usa il link nel profilo o in una storia. Su Google imposta il pulsante del post.</p>
                    <label>Immagine locale facoltativa<input name="image" maxlength="500" placeholder="/media/…" value="<?= $e($row['image_path']) ?>"></label>
                    <p><a href="/admin/media" rel="noopener" target="_blank">Apri la mediateca</a> · JPEG, PNG o WebP fino a 5 MB. Per Instagram scegli JPEG.</p>
                    <div class="mk-row">
                        <label>Uscita proposta<input type="datetime-local" name="schedule" value="<?= $e($dateValue($item['scheduled_at']??null)) ?>"></label>
                        <label>Scadenza<input type="datetime-local" required name="expires" value="<?= $e($dateValue($item['expires_at']??date('Y-m-d H:i:s',strtotime($type==='product'?'+1 day':'+30 days')))) ?>"></label>
                    </div>
                    <button class="btn-primary">Salva bozza</button>
                    <?php if ($state==='approved'): ?><p>Il salvataggio revoca l’approvazione precedente.</p><?php endif ?>
                </form>
                <?php else: ?>
                    <p class="mk-text"><?= $e($row['body']) ?></p>
                    <p>Uscita · <?= $e($item['scheduled_at']?:'Manuale') ?> / Scadenza · <?= $e($item['expires_at']) ?></p>
                <?php endif ?>
                <?php if ($item && $admin): ?>
                <div class="mk-actions">
                    <?php if ($state==='draft' && $valid): ?>
                        <form method="post" action="/admin/marketing">
                            <?php $hidden('approve') ?>
                            <label class="mk-check"><input type="checkbox" name="confirm_action" value="1" required>Ho controllato il testo salvato, le condizioni, le disponibilità e i diritti sulle immagini.</label>
                            <button>Approva versione salvata</button>
                        </form>
                    <?php elseif ($preview && $meta->enabled($channel) && $item['scheduled_at']): ?>
                        <form method="post" action="/admin/marketing">
                            <?php $hidden('schedule') ?>
                            <input type="hidden" name="target" value="<?= $e($meta->target($item)) ?>">
                            <label class="mk-check"><input type="checkbox" name="confirm_action" value="1" required>Ho verificato che il post non è già pubblicato o programmato altrove. Autorizzo la pubblicazione su <?= $e(Content::CHANNELS[$channel]) ?>, profilo <?= $e($meta->target($item)) ?>, dal <?= $e($item['scheduled_at']) ?>. Se l’ora è passata, l’uscita avverrà al prossimo ciclo disponibile.</label>
                            <button>Programma tramite Meta</button>
                        </form>
                    <?php elseif ($state==='queued'): ?>
                        <form method="post" action="/admin/marketing"><?php $hidden('cancel') ?><button>Annulla programmazione</button></form>
                    <?php endif ?>
                    <?php if (in_array($state,['approved','review'],true)): ?>
                        <form method="post" action="/admin/marketing">
                            <?php $hidden('confirm') ?>
                            <label>Riferimento dell’uscita già verificata<input name="receipt" maxlength="170" required placeholder="ID pubblico o riferimento interno"></label>
                            <button>Registra come già pubblicato</button>
                        </form>
                    <?php elseif ($state==='published'): ?>
                        <p>Riferimento · <?= $e($item['provider_id']) ?></p>
                    <?php endif ?>
                    <?php if (in_array($state,['approved','draft','review'],true)): ?>
                        <form method="post" action="/admin/marketing"><?php $hidden('archive') ?><button>Archivia</button></form>
                    <?php endif ?>
                </div>
                <?php endif ?>
            </section>
            <aside class="card">
                <h2><?= $preview?'Materiali approvati':'Anteprima e controlli' ?></h2>
                <?php if ($row['image_path'] && $valid): ?><img src="<?= $e($row['image_path']) ?>" alt="Immagine allegata al contenuto"><?php endif ?>
                <?php if ($valid): ?>
                    <label>Testo finale<?= $item?' salvato':'' ?><textarea id="mk-copy" rows="6" readonly><?= $e(Content::copy($row)) ?></textarea></label>
                    <label>Destinazione sul sito<input readonly id="mk-link" value="<?= $e($link) ?>"></label>
                <?php endif ?>
                <?php if ($preview): ?>
                    <button type="button" data-copy="mk-copy">Copia testo</button>
                    <button type="button" data-copy="mk-link">Copia link</button>
                    <div data-qr="<?= $e($link) ?>" data-file="<?= $e($selected) ?>"></div>
                    <label>Alternativa WhatsApp per il cliente<input id="mk-wa" readonly value="<?= $e('https://wa.me/393346582116?text='.rawurlencode('Buongiorno BISP&D, vorrei '.$topic['ask'].'. Rif. '.$selected)) ?>"></label>
                    <button type="button" data-copy="mk-wa">Copia link WhatsApp</button>
                    <p>Il cliente sceglie se inviare la richiesta. Evita messaggi promozionali a chi ha chiesto soltanto assistenza.</p>
                <?php elseif (!$state || $state==='draft'): ?>
                    <p class="mk-note">Salva e fai approvare la bozza per ottenere link, QR ed esportazione. La sola approvazione non pubblica nulla.</p>
                <?php endif ?>
                <h3>Foto o dimostrazione</h3><p><?= $e($topic['photo']) ?></p>
                <h3>Prima di pubblicare</h3><p><?= $e($topic['check']) ?></p>
                <h3>Risultato da seguire</h3><p><?= $e($topic['kpi']) ?></p>
                <?php if ($theme==='BB'): ?><a href="/media/bisped/guida-ospitalita.pdf" target="_blank" rel="noopener">Guida per strutture ricettive · PDF</a><?php endif ?>
            </aside>
        </div>
        <?php endif ?>
        <section class="card">
            <h2>Programma suggerito per il primo mese</h2>
            <div class="mk-topics">
                <?php foreach (Content::topics() as $key=>$v): ?>
                <a href="/admin/marketing?theme=<?= $key ?>&amp;channel=<?= in_array($key,['IT','AI','BB','SA'],true)?'LI':'FB' ?>">
                    <span><?= $v['week']<=4?'Settimana '.$v['week']:'Demo per laboratori' ?></span>
                    <?= $e($v['title']) ?>
                </a>
                <?php endforeach ?>
            </div>
        </section>
    <?php endif ?>
    <p role="status" id="mk-status"></p>
</div>
