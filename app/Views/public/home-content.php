<?php
use App\Core\View;
use App\Services\Commercial\Campaigns;
use App\Services\Telephony\Operators;
use App\Support\AdminMode;

/** @var array $settings */
/** @var array $products */
/** @var bool $isEnglish */

$en = $isEnglish ?? false;
$offers = require __DIR__ . '/partials/service-offers.php';

// Preserve changes made in the page editor. Only the original seed copy is replaced.
$tagline = trim((string)($settings['site_tagline'] ?? ''));
if (in_array($tagline, ['', 'Informatica, telefonia e assistenza tecnica', 'Informatica · Smartphone · Gaming · Assistenza · Piombino'], true)) {
    $tagline = $en ? 'Mobile · IT · Piombino' : 'Telefonia · PC · Piombino';
}
$heroTitle = $settings['hero_title_home'] ?? ($en ? 'Technology chosen well.<br>Installed better.' : 'Tecnologia scelta bene.<br>Installata meglio.');
$heroSubtitle = trim((string)($settings[$en ? 'hero_subtitle_home_en' : 'hero_subtitle_home'] ?? ''));
if ($heroSubtitle === '' || $heroSubtitle === 'Bisped porta online negozio, laboratorio, catalogo prodotti, preventivi e assistenza: competenza tecnica vera e persone competenti al tuo fianco, per privati e aziende.') {
    $heroSubtitle = $en
        ? 'Switching networks or buying a phone in instalments? Compare SIM plans and costs in store.'
        : 'SIM, cambio gestore o smartphone a rate? Al banco ti spieghiamo tariffe e costi.';
}
$storefront = '/media/bisped/fronte_negozio_bisped.png';
$_heroRaw = trim((string)($settings['hero_image_home'] ?? '')) ?: $storefront;
$heroImage = $_heroRaw;
$heroPath = parse_url($_heroRaw, PHP_URL_PATH);
$heroVariants = $heroPath === $storefront && !AdminMode::isAdmin();
if (is_string($heroPath) && str_starts_with($_heroRaw, '/') && !str_contains($_heroRaw, '?')) {
    $modified = @filemtime(dirname(__DIR__, 3) . '/public' . $heroPath);
    if ($modified) $heroImage .= '?v=' . $modified;
}
$productsList = array_values($products);

// URL prefix for internal links (English routes live under /en)
$p = $en ? '/en' : '';
$contactUrl = \App\Support\I18n::localizedUrl('/contatti', $en ? 'en' : 'it');
$servicesUrl = \App\Support\I18n::localizedUrl('/servizi', $en ? 'en' : 'it');
$mobileUrl = Campaigns::carry(Operators::path($en ? 'en' : 'it'));
$mobileHref = htmlspecialchars($mobileUrl, ENT_QUOTES, 'UTF-8');

$departments = [
    [
        'id'    => 'smartphone',
        'label' => $en ? 'Mobile' : 'Telefonia',
        'title' => $en ? 'SIMs and switching networks' : 'SIM e cambio gestore',
        'text'  => $en ? 'Check monthly fees, activation costs and phone instalments.' : 'Canone, costi di attivazione e rate dello smartphone.',
        'href'  => $mobileUrl . '#offerte',
        'cta'   => $en ? 'Compare plans →' : 'Confronta le tariffe →',
        'icon'  => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/></svg>',
    ],
    [
        'id'    => 'informatica',
        'label' => $en ? 'IT' : 'Informatica',
        'title' => $en ? 'PCs and laptops' : 'PC e notebook',
        'text'  => $en ? 'Computers, monitors and parts for work or study.' : 'Monitor e componenti per studio e lavoro.',
        'href'  => $p . '/products',
        'cta'   => $en ? 'Browse catalog →' : 'Vai al catalogo →',
        'icon'  => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0H3"/></svg>',
    ],
    [
        'id'    => 'gaming',
        'label' => $en ? 'Gaming' : 'Gaming',
        'title' => $en ? 'Gaming PCs' : 'PC da gioco',
        'text'  => $en ? 'Custom builds, graphics cards and peripherals.' : 'Assemblaggio, schede video e periferiche.',
        'href'  => $p . '/products?cat=gaming',
        'cta'   => $en ? 'See gaming →' : 'Vedi gaming →',
        'icon'  => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6"><path stroke-linecap="round" stroke-linejoin="round" d="M14.25 6.087c0-.355.186-.676.401-.959.221-.29.349-.634.349-1.003 0-1.036-1.007-1.875-2.25-1.875s-2.25.84-2.25 1.875c0 .369.128.713.349 1.003.215.283.401.604.401.959v0a.64.64 0 0 1-.657.643 48.39 48.39 0 0 1-4.163-.3c.186 1.613.293 3.25.315 4.907a.656.656 0 0 1-.658.663v0c-.355 0-.676-.186-.959-.401a1.647 1.647 0 0 0-1.003-.349c-1.036 0-1.875 1.007-1.875 2.25s.84 2.25 1.875 2.25c.369 0 .713-.128 1.003-.349.283-.215.604-.401.959-.401v0c.31 0 .555.26.532.57a48.039 48.039 0 0 1-.642 5.056c1.518.19 3.058.309 4.616.354a.64.64 0 0 0 .657-.643v0c0-.355-.186-.676-.401-.959a1.647 1.647 0 0 1-.349-1.003c0-1.035 1.008-1.875 2.25-1.875 1.243 0 2.25.84 2.25 1.875 0 .369-.128.713-.349 1.003-.215.283-.4.604-.4.959v0c0 .333.277.599.61.58a48.1 48.1 0 0 0 5.427-.63 48.05 48.05 0 0 0 .582-4.717.532.532 0 0 0-.533-.57v0c-.355 0-.676.186-.959.401-.29.221-.634.349-1.003.349-1.035 0-1.875-1.007-1.875-2.25s.84-2.25 1.875-2.25c.37 0 .713.128 1.003.349.283.215.604.401.959.401v0a.656.656 0 0 0 .658-.663 48.422 48.422 0 0 0-.37-5.36c-1.886.342-3.81.574-5.766.689a.578.578 0 0 1-.61-.58v0Z"/></svg>',
    ],
    [
        'id'    => 'assistenza',
        'label' => $en ? 'Service' : 'Assistenza',
        'title' => $en ? 'Repairs and upgrades' : 'Riparazioni e aggiornamenti',
        'text'  => $en ? 'Diagnostics and data recovery in our workshop.' : 'Diagnosi e recupero dati in laboratorio.',
        'href'  => $contactUrl . '?topic=' . rawurlencode('Assistenza tecnica'),
        'cta'   => $en ? 'Request support →' : 'Richiedi assistenza →',
        'icon'  => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6"><path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437 1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008Z"/></svg>',
    ],
    [
        'id'    => 'connettivita',
        'label' => $en ? 'Connectivity' : 'Connettività',
        'title' => $en ? 'Fibre and Wi-Fi' : 'Fibra e Wi-Fi',
        'text'  => $en ? 'Coverage checks, TV and streaming.' : 'Verifica copertura, TV e streaming.',
        'href'  => $offers['WF']['href'],
        'cta'   => $en ? 'Check my network →' : 'Verifica la rete →',
        'icon'  => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6"><path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 0 1 7.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 0 1 1.06 0Z"/></svg>',
    ],
    [
        'id'    => 'energia',
        'label' => $en ? 'Energy' : 'Energia',
        'title' => $en ? 'Electricity and gas' : 'Luce e gas',
        'text'  => $en ? 'Bring your bill to compare plans.' : 'Porta la bolletta per confrontare le offerte.',
        'href'  => $offers['EN']['href'],
        'cta'   => $en ? 'Request a meeting →' : 'Chiedi un incontro →',
        'icon'  => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6"><path stroke-linecap="round" stroke-linejoin="round" d="m3.75 13.5 10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75Z"/></svg>',
    ],
];

// Featured products: pick only those with images
$featured = array_filter($productsList, fn($p) => !empty($p['image_url']));
$featured = array_slice(array_values($featured), 0, 8);
if (empty($featured)) {
    $featured = array_slice($productsList, 0, 8);
}
?>

<!-- ─── HERO ─────────────────────────────────────────────────────────────── -->
<section class="relative pt-8 pb-16 md:pt-12 md:pb-20 tech-grid" data-animate>
    <div class="grid gap-10 lg:grid-cols-[1fr_420px] lg:items-center">
        <div>
            <div class="section-label mb-6"
                 <?= AdminMode::dataAttrs('settings', 'site_tagline') ?>>
                <?= htmlspecialchars($tagline, ENT_QUOTES, 'UTF-8') ?>
            </div>
            <h1 class="font-display text-[2.6rem] sm:text-6xl lg:text-[4.5rem] font-black leading-[0.92] tracking-tight"
                style="color:var(--c-acc)"
                <?= AdminMode::dataAttrs('settings', 'hero_title_home') ?>>
                <?= $heroTitle ?>
            </h1>
            <p class="mt-6 max-w-xl text-base leading-7 text-muted lg:text-lg" style="text-wrap:balance"
               <?= AdminMode::dataAttrs('settings', 'hero_subtitle_home') ?>>
                <?= htmlspecialchars($heroSubtitle, ENT_QUOTES, 'UTF-8') ?>
            </p>
            <div class="mt-6 flex flex-wrap gap-2">
                <a href="<?= $mobileHref ?>" class="btn-primary" style="flex:1 1 11rem;justify-content:center;padding-inline:12px">
                    <svg aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="w-4 h-4">
                        <rect x="5" y="2" width="14" height="20" rx="3"/>
                        <path d="M10 18h4"/>
                    </svg>
                    <?= $en ? 'Phones &amp; SIMs' : 'Telefonia e SIM' ?>
                </a>
                <div class="grid grid-cols-2 gap-2" style="flex:2 1 17rem">
                    <a href="<?= $p ?>/products" class="btn-outline" style="justify-content:center;padding-inline:4px">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-4 h-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z"/>
                        </svg>
                        <?= $en ? 'Catalog' : 'Catalogo' ?>
                    </a>
                    <a href="<?= $contactUrl ?>?topic=<?= rawurlencode('Assistenza tecnica') ?>" class="btn-outline" style="justify-content:center;padding-inline:4px">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437 1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008Z"/>
                        </svg>
                        <?= $en ? 'Support' : 'Assistenza' ?>
                    </a>
                </div>
            </div>

            <!-- Quick contacts -->
            <div class="mt-6 grid grid-cols-3 gap-3 max-w-sm">
                <?php foreach ([
                    ['/dove', $en ? 'Hours' : 'Orari', 'M12 6v6l4 2 M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0'],
                    ['tel:+39056531136', $en ? 'Call' : 'Chiama', 'M6 3H4a1 1 0 0 0-1 1c0 9 8 17 17 17a1 1 0 0 0 1-1v-4l-5-2-2 2a14 14 0 0 1-6-6l2-2-2-5H6Z'],
                    ['/appuntamenti', $en ? 'Book' : 'Prenota', 'M4 5h16v16H4z M8 3v4m8-4v4M4 10h16M9 15l2 2 4-4'],
                ] as [$url, $label, $icon]): ?>
                    <a href="<?= $url ?>" class="text-center p-3 border rounded-md" style="border-color:var(--c-border);background:var(--c-surface)">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mx-auto w-6 h-6" style="color:var(--bisped-red)">
                            <path d="<?= $icon ?>"/>
                        </svg>
                        <span class="block text-xs font-bold uppercase text-muted mt-1"><?= $label ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Store photo -->
        <div class="relative" <?= AdminMode::dataAttrs('settings', 'hero_image_home', null, 'image') ?>>
            <div class="absolute -inset-6 rounded-xl blur-3xl" style="background:var(--bisped-red-glow);opacity:.4"></div>
            <picture>
            <?php if ($heroVariants): ?>
                <source type="image/webp" srcset="/assets/storefront/store-480.webp 480w, /assets/storefront/store-840.webp 840w, /assets/storefront/store-1280.webp 1280w" sizes="(min-width:1024px) 420px, (min-width:768px) 736px, (min-width:640px) 608px, calc(100vw - 32px)">
            <?php endif; ?>
            <img src="<?= htmlspecialchars($heroImage, ENT_QUOTES, 'UTF-8') ?>"
                 alt="<?= $en ? 'Bisped store in Piombino' : 'Negozio Bisped a Piombino' ?>"
                 class="relative w-full rounded-lg border shadow-lg object-cover"
                 style="border-color:var(--c-border);box-shadow:var(--shadow-hover);aspect-ratio:16/10"
                 loading="eager"
                 width="840" height="525">
            </picture>
        </div>
    </div>
</section>

<!-- ─── PROMO BANNERS (3 reparti) ────────────────────────────────────────────── -->
<section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 py-2" data-animate>
    <!-- Smartphone -->
    <a href="<?= $p ?>/products?cat=smartphone" class="promo-banner" style="aspect-ratio:16/10">
        <img src="/media/banners/banner-smartphone.jpg" alt="" loading="eager">
        <div class="promo-banner__overlay">
            <span class="promo-banner__tag">Smartphone</span>
            <p class="promo-banner__title"><?= $en ? 'Smartwatches<br>and accessories' : 'Smartwatch<br>e accessori' ?></p>
            <span class="promo-banner__cta"><?= $en ? 'See phones →' : 'Vedi smartphone →' ?></span>
        </div>
    </a>
    <!-- Gaming -->
    <a href="<?= $p ?>/products?cat=gaming" class="promo-banner" style="aspect-ratio:16/10">
        <img src="/media/banners/banner-gaming.jpg" alt="<?= $en ? 'Gaming setup' : 'Postazione gaming' ?>" loading="lazy">
        <div class="promo-banner__overlay">
            <span class="promo-banner__tag">Gaming</span>
            <p class="promo-banner__title"><?= $en ? 'PCs, GPUs<br>and gear' : 'PC, schede video<br>e periferiche' ?></p>
            <span class="promo-banner__cta"><?= $en ? 'Explore →' : 'Scopri →' ?></span>
        </div>
    </a>
    <!-- Notebook / Lavoro -->
    <a href="<?= $p ?>/products?cat=notebook" class="promo-banner" style="aspect-ratio:16/10">
        <img src="/media/banners/banner-notebook.jpg" alt="<?= $en ? 'Notebooks for work' : 'Notebook per il lavoro' ?>" loading="lazy">
        <div class="promo-banner__overlay">
            <span class="promo-banner__tag"><?= $en ? 'Work & Study' : 'Lavoro & Studio' ?></span>
            <p class="promo-banner__title"><?= $en ? 'Notebooks<br>and workstations' : 'Notebook<br>e postazioni' ?></p>
            <span class="promo-banner__cta"><?= $en ? 'Discover →' : 'Scopri →' ?></span>
        </div>
    </a>
</section>

<!-- ─── TRUST BAR ─────────────────────────────────────────────────────────── -->
<section class="trust-bar py-4 -mx-4 md:-mx-6 lg:-mx-0" data-animate>
    <div class="container mx-auto max-w-7xl px-4 lg:px-6">
        <div class="flex flex-wrap items-center justify-center gap-x-10 gap-y-3 text-xs font-bold uppercase tracking-wider text-muted">
            <span class="flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4" style="color:var(--bisped-red)"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 0 1-1.043 3.296 3.745 3.745 0 0 1-3.296 1.043A3.745 3.745 0 0 1 12 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 0 1-3.296-1.043 3.745 3.745 0 0 1-1.043-3.296A3.745 3.745 0 0 1 3 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 0 1 1.043-3.296 3.746 3.746 0 0 1 3.296-1.043A3.746 3.746 0 0 1 12 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 0 1 3.296 1.043 3.746 3.746 0 0 1 1.043 3.296A3.745 3.745 0 0 1 21 12Z"/></svg>
                <?= $en ? 'Official warranty' : 'Garanzia ufficiale' ?>
            </span>
            <span class="flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4" style="color:var(--bisped-red)"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/></svg>
                <?= $en ? 'Shipping available' : 'Spedizione disponibile' ?>
            </span>
            <span class="flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4" style="color:var(--bisped-red)"><path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437 1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008Z"/></svg>
                <?= $en ? 'Local tech support' : 'Assistenza tecnica locale' ?>
            </span>
            <a href="<?= $mobileHref ?>#consiglio" class="flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4" style="color:var(--bisped-red)"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 6Z"/></svg>
                <?= $en ? 'In-store advice' : 'Chiedi al banco' ?>
            </a>
            <a href="<?= htmlspecialchars($offers['PC']['href'], ENT_QUOTES, 'UTF-8') ?>" class="flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4" style="color:var(--bisped-red)"><path stroke-linecap="round" stroke-linejoin="round" d="M15.59 14.37a6 6 0 0 1-5.84 7.38v-4.8m5.84-2.58a14.98 14.98 0 0 0 6.16-12.12A14.98 14.98 0 0 0 9.631 8.41m5.96 5.96a14.926 14.926 0 0 1-5.841 2.58m-.119-8.54a6 6 0 0 0-7.381 5.84h4.8m2.581-5.84a14.927 14.927 0 0 0-2.58 5.84m2.699 2.7c-.103.021-.207.041-.311.06a15.09 15.09 0 0 1-2.448-2.448 14.9 14.9 0 0 1 .06-.312m-2.24 2.39a4.493 4.493 0 0 0-1.757 4.306 4.493 4.493 0 0 0 4.306-1.758M16.5 9a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Z"/></svg>
                <?= $en ? 'Remote support' : 'Teleassistenza' ?>
            </a>
        </div>
    </div>
</section>

<!-- ─── MARCHI E OPERATORI ────────────────────────────────────────────────────── -->
<section class="brand-bar -mx-4 md:-mx-6 lg:-mx-0" aria-label="<?= $en ? 'Brands and operators' : 'Marchi e operatori' ?>">
    <div class="container mx-auto max-w-7xl px-4 lg:px-6">
        <div class="brand-bar__track" style="gap:16px;flex-wrap:nowrap;overflow-x:auto;justify-content:safe center;padding:6px 3px 10px;scrollbar-width:thin">
            <span class="text-xs font-black uppercase tracking-widest flex-shrink-0" style="color:var(--c-link)"><?= $en ? 'Brands' : 'Marchi' ?></span>
            <?php foreach (Operators::all() as $slug => $operator): ?>
                <a class="brand-label py-2" style="opacity:1" href="<?= htmlspecialchars(Campaigns::carry(Operators::path($en ? 'en' : 'it', (string)$slug)), ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($operator['name'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
            <?php foreach ([
                'Enel' => '/servizi#energia', 'Eni' => '/servizi#energia', 'MSI' => '/negozio/msi',
                'ASUS' => '/negozio/asus', 'Intel' => '/negozio/intel', 'AMD' => '/negozio/amd',
                'Samsung' => '/negozio/samsung-galaxy', 'Huawei' => '/negozio/huawei', 'Fortinet' => '/negozio/fortinet',
            ] as $brand => $path): ?>
                <a href="<?= $path ?>" class="brand-label py-2" style="opacity:1"><?= $brand ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ─── REPARTI ───────────────────────────────────────────────────────────── -->
<section class="py-4" data-animate>
    <div class="mb-8">
        <div class="section-label mb-4"><?= $en ? 'Departments' : 'Reparti' ?></div>
        <h2 class="font-display text-3xl font-black md:text-4xl" style="color:var(--c-acc)"><?= $en ? 'What do you need?' : 'Cosa cerchi?' ?></h2>
    </div>
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($departments as $department): ?>
            <a id="<?= htmlspecialchars($department['id'], ENT_QUOTES, 'UTF-8') ?>"
               href="<?= htmlspecialchars($department['href'], ENT_QUOTES, 'UTF-8') ?>"
               class="dept-card">
                <div class="flex items-start gap-4">
                    <div class="flex-shrink-0 w-10 h-10 rounded flex items-center justify-center"
                         style="background:rgba(209,25,32,.12);color:var(--bisped-red)">
                        <?= $department['icon'] ?>
                    </div>
                    <div>
                        <div class="text-xs font-black uppercase tracking-widest mb-2" style="color:var(--bisped-red)"><?= htmlspecialchars($department['label'], ENT_QUOTES, 'UTF-8') ?></div>
                        <h3 class="font-bold text-base" style="color:var(--c-acc)"><?= htmlspecialchars($department['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p class="mt-2 text-sm text-muted leading-5"><?= htmlspecialchars($department['text'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>
                <span class="mt-4 inline-flex text-sm font-black" style="color:var(--bisped-red)"><?= htmlspecialchars($department['cta'] ?? ($en ? 'Open →' : 'Apri →'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- ─── PRODOTTI IN EVIDENZA ──────────────────────────────────────────────── -->
<section class="py-4" data-animate>
    <div class="mb-8 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div>
            <div class="section-label mb-4"><?= $en ? 'Featured' : 'In evidenza' ?></div>
            <h2 class="font-display text-3xl font-black md:text-4xl" style="color:var(--c-acc)"><?= $en ? 'Our picks' : 'La nostra selezione' ?></h2>
        </div>
        <a href="<?= $p ?>/products" class="text-sm font-black uppercase tracking-widest" style="color:var(--bisped-red)">
            <?= $en ? 'Full catalog →' : 'Tutto il catalogo →' ?>
        </a>
    </div>
    <div class="grid gap-4 grid-cols-2 sm:grid-cols-3 lg:grid-cols-4">
        <?php foreach ($featured as $index => $product): ?>
            <a href="<?= $p ?>/products/<?= htmlspecialchars($product['slug'], ENT_QUOTES, 'UTF-8') ?>"
               style="text-decoration:none;overflow-wrap:anywhere"
               data-animate
               data-animate-delay="<?= $index * 60 ?>">
                <?php View::renderPartial('public/partials/product-card', ['product' => $product]); ?>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- ─── BANNER TELEASSISTENZA ─────────────────────────────────────────────── -->
<section data-animate>
    <a href="<?= htmlspecialchars($offers['PC']['href'], ENT_QUOTES, 'UTF-8') ?>" class="promo-banner block" style="width:100%;aspect-ratio:21/5;min-height:9.5rem">
        <img src="/media/banners/banner-teleassistenza.jpg" alt="" loading="lazy">
        <div class="promo-banner__overlay" style="background:linear-gradient(135deg,rgba(209,25,32,.6) 0%,rgba(0,0,0,.15) 60%)">
            <span class="promo-banner__tag"><?= $en ? 'Remote support' : 'Teleassistenza' ?></span>
            <p class="promo-banner__title"><?= $en ? 'Windows PC help' : 'Aiuto PC Windows' ?></p>
            <span class="promo-banner__cta"><?= $en ? 'Talk to a technician →' : 'Parla con un tecnico →' ?></span>
        </div>
    </a>
</section>

<!-- ─── SERVIZI IN EVIDENZA ──────────────────────────────────────────────── -->
<section data-animate>
    <div class="mb-8">
        <div class="section-label mb-4"><?= $en ? 'At the counter' : 'Al banco' ?></div>
        <h2 class="font-display text-3xl font-black md:text-4xl" style="color:var(--c-acc)"><?= $en ? 'In-store services' : 'Servizi su richiesta' ?></h2>
        <p class="mt-3 text-sm text-muted">
            <a href="<?= $mobileHref ?>#dispositivi" class="font-bold underline" style="color:var(--c-link)"><?= $en ? 'Phones, watches and accessories' : 'Smartphone, smartwatch e accessori' ?> →</a>
        </p>
    </div>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <?php View::renderPartial('public/partials/service-steps', ['offers' => $offers, 'codes' => ['NU', 'SA', 'BB']]); ?>
    </div>
</section>

<!-- ─── FAQ PREVIEW ────────────────────────────────────────────────────────── -->
<section data-animate>
    <div class="grid gap-10 lg:grid-cols-[1fr_440px] lg:items-start">
        <div>
            <div class="section-label mb-4"><?= $en ? 'Frequently asked questions' : 'Domande frequenti' ?></div>
            <h2 class="font-display text-3xl font-black md:text-4xl mb-2" style="color:var(--c-acc)"><?= $en ? 'Before you visit' : 'Prima di venire in negozio' ?></h2>
            <p class="text-muted text-sm leading-6 mb-6"><?= $en
                ? 'Tell us the model and the problem. Always enter passwords yourself.'
                : 'Indicaci modello e problema. Le password le digiti tu.' ?></p>
            <a href="<?= $p ?>/faq" class="btn-outline btn-sm"><?= $en ? 'All FAQs →' : 'Tutte le FAQ →' ?></a>
        </div>
        <div class="space-y-3">
            <details class="faq-item">
                <summary><?= $en ? 'Which payments do you accept?' : 'Quali pagamenti accettate?' ?></summary>
                <p><?= $en
                    ? 'Cash, cards and bank transfer. Businesses can ask about payment terms.'
                    : 'Contanti, carte e bonifico. Le aziende possono concordare pagamenti differiti.' ?></p>
            </details>
            <details class="faq-item">
                <summary><?= $en ? 'How does the warranty work?' : 'Come funziona la garanzia?' ?></summary>
                <p><?= $en
                    ? 'Bring your proof of purchase or repair receipt. We’ll check what’s covered.'
                    : 'Porta la prova d’acquisto o la ricevuta della riparazione. Verifichiamo insieme la copertura.' ?></p>
            </details>
            <details class="faq-item">
                <summary><?= $en ? 'Do you ship?' : 'Fate spedizioni?' ?></summary>
                <p><?= $en
                    ? 'Yes, throughout Italy. Ask us about stock and shipping costs.'
                    : 'Sì, in tutta Italia. Chiedici disponibilità e costi di spedizione.' ?></p>
            </details>
            <details class="faq-item">
                <summary><?= $en ? 'How much does technical support cost?' : 'Quanto costa un\'assistenza tecnica?' ?></summary>
                <p><?= $en
                    ? 'We agree on any diagnostic fee first. You can decline the quote. Agreed work already done is payable even if a repair is impossible.'
                    : 'Concordiamo prima il costo della diagnosi. Puoi rifiutare il preventivo. Il lavoro concordato e svolto va pagato anche se la riparazione è impossibile.' ?></p>
            </details>
        </div>
    </div>
</section>

<!-- ─── NEWSLETTER ────────────────────────────────────────────────────────── -->
<section id="newsletter" data-animate>
    <div class="info-card" style="border-color:rgba(209,25,32,.2)">
        <div class="grid gap-8 md:grid-cols-[1fr_1fr] md:items-center">
            <div>
                <p class="section-label mb-3"><?= $en ? 'Bisped newsletter' : 'Newsletter Bisped' ?></p>
                <h2 class="font-display text-2xl font-black" style="color:var(--c-acc)"><?= $en ? 'News from the shop' : 'Novità dal negozio' ?></h2>
                <p class="mt-3 text-sm" style="color:var(--c-muted)">
                    <?= $en
                        ? 'Buying guides and tips. Up to two emails per month.'
                        : 'Guide e consigli. Al massimo due email al mese.' ?>
                </p>
                <p class="mt-2 text-xs" style="color:var(--c-muted)"><a href="<?= $p ?>/legal" style="color:var(--bisped-red)">Privacy</a> · <?= $en ? 'Unsubscribe from any email.' : 'Puoi disiscriverti da ogni email.' ?></p>
            </div>
            <?php View::renderPartial('partials/newsletter-form', ['en' => $en]); ?>
        </div>
    </div>
</section>

<!-- ─── CTA STRIP ─────────────────────────────────────────────────────────── -->
<section class="cta-strip" data-animate>
    <div class="grid gap-6 md:grid-cols-[1fr_auto] md:items-center">
        <div>
            <h2 class="font-display text-2xl font-black md:text-3xl" style="color:var(--c-acc)"><?= $en ? 'Need advice?' : 'Ti serve un consiglio?' ?></h2>
            <p class="mt-2 text-muted max-w-xl"><?= $en ? 'Tell us what you need and your budget.' : 'Indicaci cosa ti serve e il tuo budget.' ?></p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="<?= $contactUrl ?>" class="btn-primary"><?= $en ? 'Talk to us' : 'Parla con noi' ?></a>
            <a href="<?= $servicesUrl ?>" class="btn-outline"><?= $en ? 'Our services' : 'I nostri servizi' ?></a>
        </div>
    </div>
</section>
