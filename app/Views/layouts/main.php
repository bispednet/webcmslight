<?php
/** @var string $title */
/** @var string $contentTemplate */
/** @var array $contentData */

use App\Core\View;
use App\Support\AdminMode;
use App\Support\I18n;
use App\Support\Media;
use App\Services\Cms\ContentRepository;
use App\Services\Marketing\Profiles;
use App\Services\Security\Csrf;
use App\Core\Container;

$contentRepository = new ContentRepository();
$layoutSettings = $contentRepository->getSettings();
$socialProfiles = Profiles::read($layoutSettings);
$mapsUrl = $socialProfiles['maps'] ?? '';
$reviewUrl = $socialProfiles['review'] ?? '';
$locations = Profiles::locations($socialProfiles);
$otherProfiles = array_intersect_key($socialProfiles, array_flip(Profiles::OTHER));
$socialProfiles = array_intersect_key($socialProfiles, array_flip(Profiles::FOOTER));
$headerNavigation = $contentRepository->getNavigation('header');
$footerNavigation = $contentRepository->getNavigation('footer');

$config = Container::get('config', []);
$baseUrl = rtrim((string)($config['app']['url'] ?? ''), '/');
$ga4MeasurementId = trim((string)($config['analytics']['ga4_measurement_id'] ?? ''));
$metaPixelId = trim((string)($config['analytics']['meta_pixel_id'] ?? ''));
if ($ga4MeasurementId === '' && preg_match('/^G-[A-Z0-9]{6,16}$/D', $layoutSettings['marketing_ga4'] ?? '')) {
    $ga4MeasurementId = $layoutSettings['marketing_ga4'];
}
if ($metaPixelId === '' && preg_match('/^\d{6,22}$/D', $layoutSettings['marketing_pixel'] ?? '')) {
    $metaPixelId = $layoutSettings['marketing_pixel'];
}

$siteName = $layoutSettings['site_name'] ?? 'Bisped';
$seoBaseTitle = $layoutSettings['seo_meta_title'] ?? $siteName;
$isTelephony = in_array($contentTemplate, ['public/telephony-content','public/energy-content'], true);
$isShopOverview = in_array($contentTemplate, ['public/home-content','public/servizi-content'], true);
$pageTitle = isset($title) && $title !== '' ? $title . ' | ' . ($isTelephony?'Bisped':$seoBaseTitle) : $seoBaseTitle;
$metaDescription = isset($metaDescription) && $metaDescription !== ''
    ? (string)$metaDescription
    : ($layoutSettings['seo_meta_description'] ?? ($layoutSettings['site_tagline'] ?? ''));
$seoSocialTitle = isset($seoSocialTitle) && $seoSocialTitle !== ''
    ? (string)$seoSocialTitle
    : ($layoutSettings['seo_social_title'] ?? $seoBaseTitle);
$seoSocialDescription = isset($seoSocialDescription) && $seoSocialDescription !== ''
    ? (string)$seoSocialDescription
    : ($layoutSettings['seo_social_description'] ?? $metaDescription);
// Keep explicit CMS metadata. Replace generic defaults only on the storefront.
if ($contentTemplate==='public/home-content') {
    $enHome=I18n::currentLocale()==='en';
    $defaults=['',$siteName,'Bisped Piombino | Computer, smartphone, gaming e assistenza tecnica'];
    if (in_array($seoBaseTitle,$defaults,true)) {
        $pageTitle=$enHome?'Bisped Piombino | Mobile, PCs, gaming and energy':'Bisped Piombino | Telefonia, PC, gaming ed energia';
    }
    $defaultCopy=['','Informatica · Smartphone · Gaming · Assistenza · Piombino','Informatica, telefonia e assistenza tecnica'];
    if (in_array($metaDescription,$defaultCopy,true)) {
        $metaDescription=$enHome?'Visit Bisped in Piombino for SIMs, smartphones, custom computers, gaming and repairs. Get advice on home internet, electricity and gas.'
            :'A Piombino trovi SIM, smartphone, PC assemblati e da gaming, assistenza in laboratorio e consulenza su fibra, luce e gas. Prenota da Bisped.';
    }
    if (in_array($seoSocialTitle,$defaults,true)) $seoSocialTitle=$pageTitle;
    if (in_array($seoSocialDescription,$defaultCopy,true)) $seoSocialDescription=$metaDescription;
}
$articlePage = !empty($isBlogArticle);
$seoTwitterDescription = ($articlePage || $isTelephony) ? $seoSocialDescription : $layoutSettings['seo_twitter_description'] ?? $seoSocialDescription;
$seoTelegramDescription = ($articlePage || $isTelephony) ? $seoSocialDescription : $layoutSettings['seo_telegram_description'] ?? $seoSocialDescription;
$seoDiscordDescription = ($articlePage || $isTelephony) ? $seoSocialDescription : $layoutSettings['seo_discord_description'] ?? $seoSocialDescription;

$assetUrl = static function (string $path) use ($baseUrl): string {
    if ($path === '') {
        return '';
    }
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;
    }
    return ($baseUrl ? $baseUrl : '') . '/' . ltrim($path, '/');
};

$publicPath = static function (string $path): string {
    if ($path === '') {
        return '';
    }
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;
    }
    return '/' . ltrim($path, '/');
};

$shareImage = $articleImage ?? $layoutSettings['seo_share_image'] ?? $layoutSettings['og_image'] ?? '';
if ($shareImage === '') {
    $shareImage = Media::assetSvg('products/product1.svg');
}
$shareImageUrl = $shareImage ? $assetUrl($shareImage) : '';
$faviconPath = $publicPath($layoutSettings['favicon_path'] ?? '/favicon.ico');
$siteLogoPath = Media::siteLogoUrl($layoutSettings['site_logo'] ?? '');

$isAdmin = AdminMode::isAdmin();
$adminModeEnabled = AdminMode::isEnabled();
$adminCsrf = $isAdmin ? Csrf::token() : null;
$isEnglish = I18n::currentLocale() === 'en';
$bodyClass = 'min-h-screen bg-bg text-txt font-sans relative';
if ($isAdmin) {
    $bodyClass .= ' admin-toolbar-present';
}

// Canonical and language links share the same route registry as navigation.
$reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$routes = http_response_code() === 404 || !empty($untranslatedPost) ? null : I18n::routePair($reqPath);
$canonicalPath = $routes[I18n::currentLocale()] ?? $reqPath;
$canonicalUrl = $assetUrl($canonicalPath);
$hrefIt = $routes ? $assetUrl($routes['it']) : null;
$hrefEn = $routes ? $assetUrl($routes['en']) : null;
// ── JSON-LD: negozio locale (solo home, SEO locale) ─────────────────────────
$company = $config['company'] ?? [];
// Le installazioni precedenti possono avere una partita IVA incompleta.
$companyVat = strtoupper(trim((string)($company['vat_id'] ?? '')));
if (!preg_match('/^(?:IT)?[0-9]{11}$/D', $companyVat)) {
    $companyVat = 'IT01560250498';
}
$jsonLd = isset($productSchema) ? json_encode($productSchema, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) : null;
if ($reqPath === '/' || $reqPath === '/en' || $reqPath === '/en/') {
    $jsonLd = json_encode([
        '@context'    => 'https://schema.org',
        '@type'       => 'ElectronicsStore',
        'hasMap'      => $mapsUrl ?: 'https://maps.google.com/?q=bisp%26d+Piombino+Piazza+della+Costituzione+68',
        ...(($companyProfiles = array_intersect_key($socialProfiles, array_flip(['facebook','linkedin','google','youtube']))) ? ['sameAs'=>array_values(array_unique($companyProfiles))] : []),
        'openingHours' => ['Mo-Fr 09:00-13:00', 'Mo-Fr 15:30-19:30', 'Sa 09:00-13:00'],
        'name'        => $company['legal_name'] ?? 'Bisped',
        'image'       => $shareImageUrl,
        'url'         => $assetUrl('/'),
        'telephone'   => '+39 0565 31136',
        'address'     => [
            '@type'           => 'PostalAddress',
            'streetAddress'   => 'Piazza della Costituzione, 68',
            'addressLocality' => 'Piombino',
            'addressRegion'   => 'LI',
            'postalCode'      => '57025',
            'addressCountry'  => 'IT',
        ],
        'vatID'       => $companyVat,
        'priceRange'  => '€€',
        'areaServed'  => 'Piombino e Val di Cornia',
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE);
}
?>
<!DOCTYPE html>
<html lang="<?= $isEnglish ? 'en' : 'it' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>
        (function(){
            var t;
            try { t=localStorage.getItem('bisped-theme'); } catch (_) {}
            if(t !== 'light' && t !== 'dark') t=window.matchMedia&&window.matchMedia('(prefers-color-scheme:light)').matches?'light':'dark';
            document.documentElement.setAttribute('data-theme',t);
        })();
    </script>
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <?php if ($metaDescription !== ''): ?>
        <meta name="description" content="<?= htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <meta property="og:type" content="<?= $articlePage ? 'article' : 'website' ?>">
    <meta property="og:title" content="<?= htmlspecialchars($seoSocialTitle, ENT_QUOTES, 'UTF-8'); ?>">
    <?php if ($seoSocialDescription !== ''): ?>
        <meta property="og:description" content="<?= htmlspecialchars($seoSocialDescription, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <?php if ($shareImageUrl !== ''): ?>
        <meta property="og:image" content="<?= htmlspecialchars($shareImageUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($seoSocialTitle, ENT_QUOTES, 'UTF-8'); ?>">
    <?php if ($seoTwitterDescription !== ''): ?>
        <meta name="twitter:description" content="<?= htmlspecialchars($seoTwitterDescription, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <?php if ($shareImageUrl !== ''): ?>
        <meta name="twitter:image" content="<?= htmlspecialchars($shareImageUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <?php if ($seoTelegramDescription !== ''): ?>
        <meta name="telegram:description" content="<?= htmlspecialchars($seoTelegramDescription, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <?php if ($seoDiscordDescription !== ''): ?>
        <meta name="discord:description" content="<?= htmlspecialchars($seoDiscordDescription, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <?php if ($routes): ?>
    <link rel="alternate" hreflang="it" href="<?= htmlspecialchars($hrefIt, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="alternate" hreflang="en" href="<?= htmlspecialchars($hrefEn, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="alternate" hreflang="x-default" href="<?= htmlspecialchars($hrefIt, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <meta property="og:locale" content="<?= $isEnglish ? 'en_US' : 'it_IT'; ?>">
    <meta property="og:site_name" content="<?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8'); ?>">
    <?php if ($jsonLd): ?>
        <script type="application/ld+json"><?= $jsonLd ?></script>
    <?php endif; ?>
    <?php if ($ga4MeasurementId !== '' || $metaPixelId !== ''): ?>
        <script>
        window.BISPED_ANALYTICS = {
            ga4: <?= json_encode($ga4MeasurementId, JSON_UNESCAPED_SLASHES) ?>,
            metaPixel: <?= json_encode($metaPixelId, JSON_UNESCAPED_SLASHES) ?>
        };
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('consent', 'default', {
            ad_storage: 'denied',
            ad_user_data: 'denied',
            ad_personalization: 'denied',
            analytics_storage: 'denied',
            functionality_storage: 'granted',
            security_storage: 'granted'
        });
        </script>
    <?php endif; ?>
    <link rel="icon" href="<?= htmlspecialchars($faviconPath, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars($faviconPath, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="stylesheet" href="/assets/fonts/public.css?v=1">
    <link rel="stylesheet" href="/assets/css/utilities.css?v=retail-1">
    <link rel="stylesheet" href="/assets/css/app.css?v=frontend-2">
    <link rel="stylesheet" href="/assets/css/ai-concierge.css?v=frontend-2">
    <?php if ($isShopOverview || $isTelephony): ?>
        <link rel="stylesheet" href="/assets/css/provider-marks.css?v=2">
    <?php endif ?>
    <?php if ($isShopOverview): ?>
        <link rel="stylesheet" href="/assets/css/home.css?v=1">
    <?php endif ?>
    <?php if ($isTelephony): ?>
        <link rel="stylesheet" href="/assets/css/telephony.css?v=4">
    <?php endif ?>
    <script type="module" src="/assets/js/animate.js?v=frontend-2" defer></script>
    <?php if ($isAdmin && $adminCsrf): ?>
        <meta name="csrf-token" content="<?= htmlspecialchars($adminCsrf, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <?php if ($isAdmin): ?>
        <link rel="stylesheet" href="/assets/admin/admin.css">
    <?php endif; ?>
    <noscript>
        <style>
            [data-theme-toggle], [data-toggle-mobile-nav], .ai-concierge { display: none !important; }
            @media (max-width: 1023px) {
                .site-header { position: static; }
                [data-mobile-nav] { display: block !important; max-height: none; }
                [data-mobile-nav] nav { flex-flow: row wrap; padding-block: .5rem; }
                [data-mobile-nav] nav > div { display: none; }
                [data-mobile-nav] nav > a { padding: .25rem .4rem; }
                .site-header .mobile-tools a.header-util-btn { display: inline-flex; }
            }
            [data-dropdown]:focus-within [data-dropdown-panel], [data-dropdown]:hover [data-dropdown-panel] { display:block; }
        </style>
    </noscript>
</head>
<body class="<?= htmlspecialchars($bodyClass, ENT_QUOTES, 'UTF-8'); ?>">
    <a class="skip-main" href="#main-content"><?= $isEnglish ? 'Skip to content' : 'Vai al contenuto' ?></a>
    <div class="site-atmosphere absolute inset-0 -z-10 h-full w-full"></div>
    <?php if ($isAdmin): ?>
        <?php View::renderPartial('partials/admin-toolbar', [
            'enabled' => $adminModeEnabled,
            'logoutCsrf' => Csrf::token(),
        ]); ?>
    <?php endif; ?>
    <?php View::renderPartial('partials/header', [
        'settings' => $layoutSettings,
        'siteLogo' => $siteLogoPath,
        'navigation' => $headerNavigation,
        'untranslatedPost' => !empty($untranslatedPost),
    ]); ?>
    <main id="main-content" tabindex="-1" class="container mx-auto max-w-7xl px-4 lg:px-6 pt-20 pb-16 space-y-16">
        <?php View::renderPartial($contentTemplate, ($contentData ?? []) + compact('isEnglish', 'companyVat', 'reviewUrl', 'mapsUrl', 'socialProfiles', 'locations', 'otherProfiles')); ?>
    </main>
    <?php View::renderPartial('partials/footer', [
        'siteLogo' => $siteLogoPath,
        'navigation' => $footerNavigation,
        'socialProfiles' => $socialProfiles,
        'reviewUrl' => $reviewUrl,
        'mapsUrl' => $mapsUrl,
        'companyVat' => $companyVat,
        'isEnglish' => $isEnglish,
    ]); ?>

    <?php View::renderPartial('partials/ai-concierge-widget', compact('isEnglish')); ?>
    <script src="/assets/js/ai-concierge.js?v=retail-1" defer></script>

    <!-- Back nav: trasforma il primo eyebrow di pagina in una freccia "indietro" cliccabile -->
    <script>
    (function(){
        var p = location.pathname;
        if (p === '/' || p === '/en' || p === '/en/') return;
        document.addEventListener('DOMContentLoaded', function(){
            var label = document.querySelector('main .section-label');
            if (!label || label.querySelector('.section-label__back')) return;
            label.classList.add('section-label--back');
            var ref = document.referrer;
            var sameOrigin = ref && new URL(ref).origin === location.origin && ref !== location.href;
            var a = document.createElement('a');
            a.className = 'section-label__back';
            a.href = sameOrigin ? ref : (document.documentElement.lang === 'en' ? '/en/' : '/');
            a.setAttribute('aria-label', document.documentElement.lang === 'en' ? 'Go back' : 'Torna alla pagina precedente');
            a.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 15.75 3 12m0 0 3.75-3.75M3 12h18"/></svg>';
            a.addEventListener('click', function(e){
                if (sameOrigin && window.history.length > 1) { e.preventDefault(); window.history.back(); }
            });
            label.insertBefore(a, label.firstChild);
        });
    })();
    </script>

    <!-- Cookie preferences are only offered when JavaScript can store them. -->
    <div id="cookie-banner" class="cookie-banner" role="dialog" aria-labelledby="cookie-title" hidden>
        <p class="text-sm leading-6" style="color:var(--c-muted)">
            <span id="cookie-title"><?= $isEnglish ? 'We use essential cookies. Analytics and marketing require your consent.' : 'Usiamo cookie tecnici necessari al funzionamento. Analisi e marketing richiedono il tuo consenso.' ?></span>
            <a href="/legal#cookie-policy" class="font-bold text-pri">Cookie policy</a>
        </p>
        <div class="flex flex-wrap gap-3 flex-shrink-0">
            <button type="button" data-consent="all" class="btn-primary btn-sm"><?= $isEnglish ? 'Accept' : 'Accetta' ?></button>
            <button type="button" data-consent="essential" class="btn-outline btn-sm"><?= $isEnglish ? 'Essential only' : 'Solo necessari' ?></button>
        </div>
    </div>
    <script>
    (function(){
        window.bispedLoadAnalytics = function(){
            var cfg = window.BISPED_ANALYTICS || {};
            if (window.__bispedAnalyticsLoaded || !cfg) return;
            window.__bispedAnalyticsLoaded = true;

            if (cfg.ga4) {
                gtag('consent', 'update', {
                    ad_storage: 'granted',
                    ad_user_data: 'granted',
                    ad_personalization: 'granted',
                    analytics_storage: 'granted'
                });
                var ga = document.createElement('script');
                ga.async = true;
                ga.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(cfg.ga4);
                document.head.appendChild(ga);
                gtag('js', new Date());
                gtag('config', cfg.ga4, { anonymize_ip: true });
            }

            if (cfg.metaPixel) {
                !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
                n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
                n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
                t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}
                (window, document,'script','https://connect.facebook.net/en_US/fbevents.js');
                fbq('consent', 'grant');
                fbq('init', cfg.metaPixel);
                fbq('track', 'PageView');
            }

            if (window.BISPED_TRACKING_CONTEXT && window.BISPED_TRACKING_CONTEXT.product) {
                var p = window.BISPED_TRACKING_CONTEXT.product;
                if (cfg.ga4 && window.gtag) {
                    gtag('event', 'view_item', {
                        currency: 'EUR',
                        value: p.price || 0,
                        items: [{
                            item_id: p.sku || p.slug,
                            item_name: p.name,
                            item_category: p.category,
                            price: p.price || 0
                        }]
                    });
                }
                if (cfg.metaPixel && window.fbq) {
                    fbq('track', 'ViewContent', {
                        content_ids: [p.sku || p.slug],
                        content_name: p.name,
                        content_category: p.category,
                        content_type: 'product',
                        value: p.price || 0,
                        currency: 'EUR'
                    });
                }
            }
        };

    })();
    </script>
    <script src="/assets/js/consent.js?v=marketing-1" defer></script>

    <?php if ($isAdmin): ?>
        <script>
            window.ADMIN_CONTEXT = {
                enabled: <?= $adminModeEnabled ? 'true' : 'false'; ?>,
                csrf: <?= json_encode($adminCsrf, JSON_THROW_ON_ERROR); ?>,
                endpoints: {
                    toggle: '/admin/api/toggle-mode',
                    update: '/admin/api/update-field',
                    upload: '/admin/api/upload-image'
                }
            };
        </script>
        <script src="/assets/js/admin.js?v=cms-session-2" defer></script>
    <?php endif; ?>
</body>
</html>
