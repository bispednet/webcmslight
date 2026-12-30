<?php
/** @var array $settings */
/** @var string|null $notice */
/** @var string|null $error */
/** @var string $csrfToken */

use App\Support\Media;

$normalizeAsset = static function (?string $value): string {
    $value = $value ?? '';
    $trimmed = trim($value);
    if ($trimmed === '') {
        return '';
    }
    if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
        return $trimmed;
    }
    if (preg_match('#^(?:/)?(?:media/|assets/svg-default/)#', $trimmed) === 1) {
        return Media::normalizeMediaPath($trimmed);
    }
    return '/' . ltrim($trimmed, '/');
};

$siteLogo = $normalizeAsset($settings['site_logo'] ?? '');
$siteLogoPreview = Media::siteLogoUrl($settings['site_logo'] ?? '');
$favicon = $normalizeAsset($settings['favicon_path'] ?? '/favicon.svg');
$shareImage = $normalizeAsset($settings['seo_share_image'] ?? ($settings['og_image'] ?? ''));
if ($shareImage === '') {
    $shareImage = Media::assetSvg('products/product1.svg');
}
$baseSiteName = $settings['site_name'] ?? 'Bisped';
?>

<section class="space-y-8 max-w-4xl">
    <div class="flex flex-wrap gap-3 items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-acc">Impostazioni del sito</h1>
            <p class="text-sm text-muted">Gestisci i recapiti, il logo e le anteprime del sito. Ogni sezione si salva separatamente.</p>
        </div>
        <a href="/" target="_blank" rel="noopener" class="text-sm text-cy hover:underline">Apri il sito</a>
    </div>

    <?php if ($notice): ?>
        <div role="status" class="card border-emerald-500/40 bg-emerald-500/10 text-emerald-100 text-sm">
            <?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div role="alert" class="card border-red-500/40 bg-red-500/10 text-red-100 text-sm">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="post" action="/admin/settings" class="card space-y-4" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="action" value="general">
        <h2 class="text-sm font-semibold text-acc uppercase tracking-wide">Informazioni generali</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <label class="text-sm text-muted flex flex-col gap-2">
                <span>Nome del sito</span>
                <input type="text" name="site_name" value="<?= htmlspecialchars($settings['site_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="bg-bg2 border border-stroke rounded-md px-3 py-2 text-acc focus:border-cy focus:outline-none">
            </label>
            <label class="text-sm text-muted flex flex-col gap-2">
                <span>Sottotitolo</span>
                <input type="text" name="site_tagline" value="<?= htmlspecialchars($settings['site_tagline'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="bg-bg2 border border-stroke rounded-md px-3 py-2 text-acc focus:border-cy focus:outline-none">
            </label>
            <label class="text-sm text-muted flex flex-col gap-2">
                <span>Email di contatto</span>
                <input type="email" name="contact_email" value="<?= htmlspecialchars($settings['contact_email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="bg-bg2 border border-stroke rounded-md px-3 py-2 text-acc focus:border-cy focus:outline-none">
            </label>
            <label class="text-sm text-muted flex flex-col gap-2">
                <span>Profilo Telegram aziendale</span>
                <input type="url" name="business_telegram" value="<?= htmlspecialchars($settings['business_telegram'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="bg-bg2 border border-stroke rounded-md px-3 py-2 text-acc focus:border-cy focus:outline-none" placeholder="https://t.me/...">
            </label>
        </div>
        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="bg-pri text-white px-5 py-2 rounded-md text-sm font-medium hover:bg-red-500/80 transition">Salva informazioni generali</button>
        </div>
    </form>

    <form method="post" action="/admin/settings" class="card space-y-4" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="action" value="brand">
        <h2 class="text-sm font-semibold text-acc uppercase tracking-wide">Logo e icona</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="space-y-3">
                <p class="text-sm font-semibold text-acc"><label for="settings-logo">Logo del sito</label></p>
                <div class="bg-bg2 border border-stroke rounded-lg p-4 flex items-center justify-center min-h-[120px]">
                    <img src="<?= htmlspecialchars($siteLogoPreview, ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($baseSiteName, ENT_QUOTES, 'UTF-8'); ?>" class="max-h-20 max-w-full">
                    <?php if ($siteLogo === ''): ?>
                        <span class="sr-only">Logo predefinito in uso</span>
                    <?php endif; ?>
                </div>
                <input type="file" style="max-width:100%" name="site_logo" id="settings-logo" aria-describedby="settings-logo-help" accept=".png,.jpg,.jpeg,.webp,.svg" class="text-sm text-muted">
                <p class="text-xs text-muted" id="settings-logo-help">PNG, JPEG, SVG o WebP fino a 5 MB.</p>
            </div>
            <div class="space-y-3">
                <p class="text-sm font-semibold text-acc"><label for="settings-favicon">Icona della scheda (favicon)</label></p>
                <div class="bg-bg2 border border-stroke rounded-lg p-4 flex items-center justify-center min-h-[120px]">
                    <img src="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8'); ?>" alt="Icona della scheda" class="h-12 w-12">
                </div>
                <input type="file" style="max-width:100%" name="favicon" id="settings-favicon" aria-describedby="settings-favicon-help" accept=".png,.jpg,.jpeg,.webp,.svg,.ico" class="text-sm text-muted">
                <p class="text-xs text-muted" id="settings-favicon-help">Immagine quadrata o file ICO fino a 5 MB.</p>
            </div>
        </div>
        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="bg-pri text-white px-5 py-2 rounded-md text-sm font-medium hover:bg-red-500/80 transition">Salva logo e icona</button>
        </div>
    </form>

    <form method="post" action="/admin/settings" class="card space-y-4" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="action" value="seo">
        <h2 class="text-sm font-semibold text-acc uppercase tracking-wide">Ricerca e condivisione sui social</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <label class="text-sm text-muted flex flex-col gap-2">
                <span>Titolo nei risultati di ricerca</span>
                <input type="text" name="seo_meta_title" value="<?= htmlspecialchars($settings['seo_meta_title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="bg-bg2 border border-stroke rounded-md px-3 py-2 text-acc focus:border-cy focus:outline-none">
            </label>
            <label class="text-sm text-muted flex flex-col gap-2">
                <span>Titolo sui social</span>
                <input type="text" name="seo_social_title" value="<?= htmlspecialchars($settings['seo_social_title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="bg-bg2 border border-stroke rounded-md px-3 py-2 text-acc focus:border-cy focus:outline-none">
            </label>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <label class="text-sm text-muted flex flex-col gap-2">
                <span>Descrizione nei risultati di ricerca</span>
                <textarea name="seo_meta_description" rows="3" class="bg-bg2 border border-stroke rounded-md px-3 py-2 text-acc focus:border-cy focus:outline-none"><?= htmlspecialchars($settings['seo_meta_description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
            </label>
            <label class="text-sm text-muted flex flex-col gap-2">
                <span>Descrizione sui social</span>
                <textarea name="seo_social_description" rows="3" class="bg-bg2 border border-stroke rounded-md px-3 py-2 text-acc focus:border-cy focus:outline-none"><?= htmlspecialchars($settings['seo_social_description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
            </label>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <label class="text-sm text-muted flex flex-col gap-2">
                <span>Anteprima su X (Twitter)</span>
                <textarea name="seo_twitter_description" rows="3" class="bg-bg2 border border-stroke rounded-md px-3 py-2 text-acc focus:border-cy focus:outline-none"><?= htmlspecialchars($settings['seo_twitter_description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
            </label>
            <label class="text-sm text-muted flex flex-col gap-2">
                <span>Anteprima su Telegram</span>
                <textarea name="seo_telegram_description" rows="3" class="bg-bg2 border border-stroke rounded-md px-3 py-2 text-acc focus:border-cy focus:outline-none"><?= htmlspecialchars($settings['seo_telegram_description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
            </label>
            <label class="text-sm text-muted flex flex-col gap-2">
                <span>Anteprima su Discord</span>
                <textarea name="seo_discord_description" rows="3" class="bg-bg2 border border-stroke rounded-md px-3 py-2 text-acc focus:border-cy focus:outline-none"><?= htmlspecialchars($settings['seo_discord_description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
            </label>
        </div>
        <div class="space-y-3">
            <p class="text-sm font-semibold text-acc"><label for="settings-share">Immagine di condivisione</label></p>
            <div class="bg-bg2 border border-stroke rounded-lg p-4 flex items-center justify-center min-h-[160px]">
                <?php if ($shareImage): ?>
                    <img src="<?= htmlspecialchars($shareImage, ENT_QUOTES, 'UTF-8'); ?>" alt="Anteprima di condivisione" class="max-h-40 max-w-full">
                <?php else: ?>
                    <span class="text-xs text-muted">Nessuna immagine caricata</span>
                <?php endif; ?>
            </div>
            <input type="file" style="max-width:100%" name="seo_share_image" id="settings-share" aria-describedby="settings-share-help" accept=".png,.jpg,.jpeg,.webp" class="text-sm text-muted">
            <p class="text-xs text-muted" id="settings-share-help">Dimensioni consigliate 1200 × 630 pixel. PNG, JPEG o WebP fino a 5 MB.</p>
        </div>
        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="bg-pri text-white px-5 py-2 rounded-md text-sm font-medium hover:bg-red-500/80 transition">Salva anteprime</button>
        </div>
    </form>

    <?php
    $pricing = \App\Services\Catalog\CatalogPricing::configuration(\App\Core\Database::connection(), (array)config('catalog', []));
    $fields = [
        ['markup_low', 'Ricarico fino alla prima soglia (%)', (float)($pricing['markup_low'] ?? .20) * 100, .1],
        ['low_cost_limit', 'Costo netto alla prima soglia (€)', $pricing['low_cost_limit'] ?? 150, .01],
        ['markup_high', 'Ricarico dalla fascia alta (%)', (float)($pricing['markup_high'] ?? .055) * 100, .1],
        ['high_cost_limit', 'Costo netto minimo della fascia alta (€)', $pricing['high_cost_limit'] ?? 1000, .01],
        ['markup_fixed', 'Quota fissa su tutti i prodotti (EUR)', $pricing['markup_fixed'] ?? 5, .01],
        ['vat', 'IVA (%)', (float)($pricing['vat'] ?? .22) * 100, .1],
        ['minimum_sale_markup', 'Ricarico minimo nella fascia alta (EUR)', $pricing['minimum_sale_markup'] ?? 50, .01],
        ['minimum_markup', 'Ricarico minimo di sicurezza (%)', (float)($pricing['minimum_markup'] ?? .055) * 100, .1],
        ['minimum_profit', 'Quota fissa minima di sicurezza (EUR)', $pricing['minimum_profit'] ?? 5, .01],
        ['max_age_hours', 'Scadenza dati fornitore (ore)', (float)($pricing['max_age_seconds'] ?? 7200) / 3600, .5],
        ['max_discount', 'Sconto massimo indicativo in trattativa (%)', (float)($pricing['max_discount'] ?? .05) * 100, .5],
    ];
    ?>
    <form method="post" action="/admin/settings" class="card space-y-4">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="action" value="pricing">
        <h2 class="text-sm font-semibold text-acc uppercase tracking-wide">Ricarico sui prodotti Runner</h2>
        <p class="text-xs text-muted">Il ricarico percentuale scende in modo lineare tra le due soglie di costo netto e resta costante fuori dalle soglie. Si aggiunge la quota fissa su ogni prodotto, poi l'IVA. Il prezzo viene arrotondato verso l'alto a ,90.</p>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php foreach ($fields as [$name, $label, $value, $step]): ?>
            <label class="text-sm text-muted flex flex-col gap-2">
                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                <input type="number" step="<?= $step ?>" min="<?= $name === 'max_age_hours' ? 1 : 0 ?>" <?= $name === 'max_age_hours' ? 'max="24"' : '' ?> name="<?= $name ?>" value="<?= htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') ?>" required class="bg-bg border border-border rounded-md px-3 py-2 text-txt">
            </label>
            <?php endforeach; ?>
        </div>
        <p class="text-xs text-muted">Il minimo in euro vale dalla soglia alta e indica il ricarico prima di commissioni e altri costi. Le protezioni valgono anche per promozioni e incasso. Dopo il salvataggio i prezzi vengono ricalcolati alla prossima sincronizzazione oraria.</p>
        <button type="submit" class="bg-pri text-white px-5 py-2 rounded-md text-sm font-medium hover:bg-red-500/80 transition">Salva ricarico</button>
    </form>
</section>
