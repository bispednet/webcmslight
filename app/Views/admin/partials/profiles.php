<?php
use App\Services\Marketing\Content;
use App\Services\Marketing\Profiles;

$places=Profiles::locations($profiles);
$inputProfile=static function(string $key) use ($profiles,$admin,$e): void {
    $url=$profiles[$key]??'';
    $label=Profiles::LABELS[$key];
    if (str_starts_with($key,'facebook_')) $label='Facebook · '.$label;
    if ($admin): ?>
        <label><?= $e($label) ?>
            <input name="<?= $key ?>" type="url" maxlength="500" placeholder="https://" value="<?= $e($url) ?>">
        </label>
    <?php elseif ($url): ?>
        <p><a href="<?= $e($url) ?>" target="_blank" rel="noopener noreferrer"><?= $e($label) ?> ↗</a></p>
    <?php endif;
};
?>
<div class="mk-grid">
    <section class="card">
        <h2>Profili e sedi</h2>
        <?php if ($admin): ?>
        <p>Usa i link ufficiali. Svuota un campo per nascondere il collegamento.</p>
        <form method="post" action="/admin/marketing">
            <?php $hidden('profiles'); ?>
        <?php endif ?>
            <details open>
                <summary>Profili principali</summary>
                <?php foreach (Profiles::FOOTER as $key) $inputProfile($key) ?>
            </details>
            <details>
                <summary>Altre pagine Facebook e LinkedIn</summary>
                <?php foreach (Profiles::OTHER as $key) $inputProfile($key) ?>
            </details>
            <details open>
                <summary>Google Maps e recensioni</summary>
                <?php foreach ($places as $suffix=>$place): ?>
                    <details <?= $suffix===''?'open':'' ?>>
                        <summary><?= $e($place['name']) ?> · <?= $e($place['address']) ?></summary>
                        <?php $inputProfile('maps'.$suffix); $inputProfile('review'.$suffix); ?>
                    </details>
                <?php endforeach ?>
            </details>
        <?php if ($admin): ?>
            <details>
                <summary>Misurazione facoltativa</summary>
                <p>Solo dopo il consenso del visitatore. Le impostazioni del server hanno la precedenza.</p>
                <label>ID di misurazione GA4<input name="ga4" placeholder="G-…" maxlength="18" value="<?= $e($settings['marketing_ga4']??'') ?>"></label>
                <label>ID del pixel Meta<input name="pixel" inputmode="numeric" maxlength="22" value="<?= $e($settings['marketing_pixel']??'') ?>"></label>
            </details>
            <label class="mk-check"><input type="checkbox" name="verified" value="1" required>Ho verificato profili, destinazioni e impostazioni privacy.</label>
            <button type="submit" class="btn-primary">Salva impostazioni</button>
        </form>
        <?php endif ?>
    </section>
    <aside class="card">
        <h2>QR per il banco</h2>
        <p>Scegli l’attività e verifica la scheda prima di stampare. Invita tutti i clienti, senza incentivi.</p>
        <?php foreach ($places as $suffix=>$place):
            $id=$suffix!==''?substr($suffix,1):'bisped';
            $copyId='review-copy-'.$id;
        ?>
            <details <?= $suffix===''?'open':'' ?>>
                <summary><?= $e($place['name']) ?></summary>
                <p><?= $e($place['address']) ?> <?php if ($place['maps']): ?> · <a href="<?= $e($place['maps']) ?>" target="_blank" rel="noopener noreferrer">Apri scheda ↗</a><?php endif ?></p>
                <?php if ($place['review']): ?>
                    <div data-qr="<?= $e($place['review']) ?>" data-file="recensioni-<?= $id ?>"></div>
                    <label>Invito per <?= $e($place['name']) ?><textarea id="<?= $copyId ?>" rows="4" readonly><?= $e('Com’è andata da '.$place['name']."? Racconta la tua esperienza su Google. Grazie!\n".$place['review']) ?></textarea></label>
                    <button type="button" data-copy="<?= $copyId ?>">Copia invito</button>
                <?php else: ?><p>Salva il link per le recensioni per creare il QR.</p><?php endif ?>
            </details>
        <?php endforeach ?>
        <h3>Pubblicazione</h3>
        <?php foreach (['FB','IG'] as $channelId): ?>
            <p><?= $e(Content::channels()[$channelId]) ?> · <?= $meta->enabled($channelId)?'Configurato sul server':'Manuale' ?></p>
        <?php endforeach ?>
        <p>Gli altri profili si gestiscono manualmente. Salvare un link non autorizza alcun invio.</p>
    </aside>
</div>
