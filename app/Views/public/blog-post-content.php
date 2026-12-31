<?php
/** @var array  $post */
/** @var array  $relatedProducts */

use App\Services\Commercial\Campaigns;
use App\Services\Telephony\ProviderLinks;
use App\Support\HtmlSanitizer;
use App\Support\I18n;
use App\Services\Cms\EditorialEvidence;

$locale = I18n::currentLocale();
$imgUrl  = trim((string)($post['image_url'] ?? ''));
$rawTitle = $locale === 'en' && trim((string)($post['title_en'] ?? '')) !== '' ? $post['title_en'] : $post['title'];
$rawSnippet = EditorialEvidence::lead($post, $locale === 'en');
$rawContent = $locale === 'en' && trim((string)($post['content_html_en'] ?? '')) !== '' ? $post['content_html_en'] : $post['content_html'];
$decodeEntities = static function (string $value): string {
    for ($iteration = 0; $iteration < 3; $iteration++) {
        $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($decoded === $value) break;
        $value = $decoded;
    }
    return $value;
};
$title   = htmlspecialchars($decodeEntities((string)$rawTitle), ENT_QUOTES, 'UTF-8');
$published = new DateTimeImmutable($post['published_at']);
$months = [1=>'gennaio','febbraio','marzo','aprile','maggio','giugno','luglio','agosto','settembre','ottobre','novembre','dicembre'];
$date = $locale === 'en' ? $published->format('d F Y')
    : $published->format('d') . ' ' . $months[(int)$published->format('n')] . ' ' . $published->format('Y');
$snippet = htmlspecialchars($decodeEntities((string)$rawSnippet), ENT_QUOTES, 'UTF-8');
$providers = new ProviderLinks($decodeEntities((string)$rawTitle));
$source = trim($decodeEntities((string)($post['source_url'] ?? '')));
$publisher = $providers->publisher($source);
$content = $providers->content(HtmlSanitizer::sanitize($decodeEntities((string)$rawContent)));
// Remove only exact repeats of the visible heading and lead, preserving the saved copy.
$plain = static fn(string $text): string => trim((string)preg_replace('/\s+/u', ' ', $decodeEntities(strip_tags($text))));
if (preg_match('~^\s*<h2\b[^>]*>(.*?)</h2>~isu', $content, $heading)) {
    if ($plain($heading[1]) === $plain($title)) {
        $content = substr($content, strlen($heading[0]));
    }
}
if ($snippet !== '' && preg_match('~^\s*<p>([^<]+)</p>(?=\s*<(?:p|h[23])\b)~iu', $content, $lead)
    && $plain($lead[1]) === $plain($snippet)) {
    $content = substr($content, strlen($lead[0]));
}
$actions = $providers->actions($locale);
if (!$actions) $actions = [I18n::localizedUrl('/contatti',$locale)=>$locale==='en'?'Ask our Piombino team':'Chiedi al team di Piombino'];
$blogUrl = $locale === 'en' ? '/en/blog' : '/blog';

// Prodotti correlati: tag del post + parole chiave dal titolo, match intelligente
$relatedProducts = $relatedProducts ?? [];
if (empty($relatedProducts)) {
    $terms = [];
    if (!empty($post['related_product_tags'])) {
        $terms = array_map('trim', explode(',', (string)$post['related_product_tags']));
    }
    // Aggiungi parole significative dal titolo (brand/prodotti)
    foreach (preg_split('/\s+/', (string)($post['title'] ?? '')) as $w) {
        $w = trim($w, " \t\n\r.,:;\"'()");
        if (mb_strlen($w) >= 4 && !in_array(mb_strtolower($w), ['come', 'sono', 'della', 'delle', 'degli', 'with', 'that', 'this', 'from', 'your'], true)) {
            $terms[] = $w;
        }
    }
    $relatedProducts = (new \App\Services\Cms\ContentRepository())->relatedProductsByTags(array_unique($terms), 4);
}
?>

<article class="max-w-3xl mx-auto" data-animate>

    <!-- Back -->
    <a href="<?= $blogUrl ?>" class="inline-flex items-center gap-2 text-sm font-bold uppercase tracking-widest mb-8 transition-colors hover:text-red-400" style="color:var(--bisped-red)">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/>
        </svg>
        <?= $locale==='en'?'Back to the blog':'Torna al blog' ?>
    </a>

    <!-- Header -->
    <header class="mb-8">
        <p class="text-xs font-bold uppercase tracking-widest mb-4" style="color:var(--bisped-red)"><?= $date ?></p>
        <h1 class="font-display text-3xl font-black leading-tight md:text-4xl md:leading-tight" style="color:var(--c-acc)"><?= $title ?></h1>
        <?php if ($snippet): ?>
            <p class="mt-4 text-lg leading-7" style="color:var(--c-muted)"><?= $snippet ?></p>
        <?php endif; ?>
    </header>

    <!-- Cover image -->
    <?php if ($imgUrl !== ''): ?>
        <div class="mb-8 rounded-lg overflow-hidden border" style="border-color:var(--c-border);aspect-ratio:16/7">
            <img src="<?= htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8') ?>"
                 alt="<?= $title ?>"
                 class="w-full h-full <?= preg_match('~^/media/(products|brands)/~', $imgUrl) ? 'object-contain bg-white' : 'object-cover' ?>" fetchpriority="high">
        </div>
    <?php endif; ?>

    <!-- Content -->
    <div class="info-card blog-body">
        <?= $content ?>
    </div>

    <?php if ($publisher !== null): ?>
        <p class="mt-5 text-xs" style="color:var(--c-muted)">
            <?= $locale==='en'?'Source':'Fonte' ?> · <?= htmlspecialchars($publisher, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php elseif (preg_match('~^https?://~i',$source) && filter_var($source,FILTER_VALIDATE_URL)): ?>
        <p class="mt-5 text-xs" style="color:var(--c-muted)">
            <a href="<?= htmlspecialchars($source, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="underline hover:text-red-400">
                <?= $locale === 'en' ? 'Original source' : 'Fonte originale' ?> ↗
            </a>
        </p>
    <?php endif; ?>

    <!-- Related products -->
    <?php if (!empty($relatedProducts)): ?>
    <div class="mt-12" data-animate>
        <p class="section-label mb-4">Prodotti correlati</p>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($relatedProducts as $rp):
                $rpName  = htmlspecialchars($rp['name'], ENT_QUOTES, 'UTF-8');
                $rpSlug  = rawurlencode($rp['slug']);
                $rpImg   = trim((string)($rp['image_url'] ?? ''));
                $rpSub   = htmlspecialchars((string)($rp['subcategory_label'] ?? ''), ENT_QUOTES, 'UTF-8');
                $rpHasSale = !empty($rp['sale_price']) && (float)$rp['sale_price'] < (float)$rp['price'];
                $rpMain  = $rpHasSale ? (float)$rp['sale_price'] : (float)$rp['price'];
                $rpMainF = $rpMain ? number_format($rpMain, 2, ',', '.') . ' €' : null;
                $rpOldF  = $rpHasSale ? number_format((float)$rp['price'], 2, ',', '.') . ' €' : null;
            ?>
            <a href="<?= htmlspecialchars(\App\Services\Commercial\Campaigns::carry(($locale==='en'?'/en':'').'/products/'.$rpSlug), ENT_QUOTES, 'UTF-8') ?>" class="service-card group block overflow-hidden">
                <?php if ($rpImg !== ''): ?>
                    <div class="rounded-md overflow-hidden bg-white mb-3" style="aspect-ratio:4/3">
                        <img src="<?= htmlspecialchars($rpImg, ENT_QUOTES, 'UTF-8') ?>" alt="<?= $rpName ?>"
                             class="w-full h-full object-contain p-3" loading="lazy">
                    </div>
                <?php endif; ?>
                <?php if ($rpSub): ?><span class="text-[10px] font-black uppercase tracking-widest" style="color:var(--bisped-red)"><?= $rpSub ?></span><?php endif; ?>
                <h3 class="font-display font-black text-sm mt-1 mb-2 leading-snug group-hover:text-red-400 transition-colors" style="color:var(--c-acc)"><?= $rpName ?></h3>
                <div class="flex items-baseline gap-2">
                    <?php if ($rpMainF): ?><span class="font-bold" style="color:var(--bisped-red)"><?= $rpMainF ?></span><?php endif; ?>
                    <?php if ($rpOldF): ?><span class="text-xs line-through" style="color:var(--c-muted)"><?= $rpOldF ?></span><?php endif; ?>
                    <span class="text-[10px] text-muted">IVA incl.</span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Back link bottom -->
    <div class="mt-10 pt-8 border-t flex flex-wrap gap-3" style="border-color:var(--c-border)">
        <?php foreach ($actions as $path=>$label): ?>
            <a class="btn-primary" href="<?= htmlspecialchars(Campaigns::carry($path), ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endforeach; ?>
        <a href="<?= $blogUrl ?>" class="btn-outline">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/>
            </svg>
            <?= $locale==='en'?'All articles':'Tutti gli articoli' ?>
        </a>
    </div>

</article>
