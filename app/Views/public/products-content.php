<?php
/** @var array $counts  macro => conteggio */
/** @var array $subcats macro => [[slug,label,n]] */

// Definizione macro: label, icona, sottotitolo
$macros = [
    'smartphone'    => ['label' => 'Smartphone',    'sub' => 'Cellulari, smartwatch, telefonia',          'icon' => 'M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3'],
    'notebook'      => ['label' => 'Notebook',       'sub' => 'Portatili per lavoro, studio e mobilità',   'icon' => 'M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0H3'],
    'pc-assemblati' => ['label' => 'PC',             'sub' => 'Desktop, all-in-one e mini PC',             'icon' => 'M5.25 14.25h13.5m-13.5 0a3 3 0 0 1-3-3m3 3a3 3 0 1 0 0 6h13.5a3 3 0 1 0 0-6m-16.5-3a3 3 0 0 1 3-3h13.5a3 3 0 0 1 3 3m-19.5 0a4.5 4.5 0 0 1 .9-2.7L5.737 5.1a3.375 3.375 0 0 1 2.7-1.35h7.126c1.062 0 2.062.5 2.7 1.35l2.587 3.45a4.5 4.5 0 0 1 .9 2.7m0 0a3 3 0 0 1-3 3m0 3h.008v.008h-.008v-.008Zm0-6h.008v.008h-.008v-.008Zm-3 6h.008v.008h-.008v-.008Z'],
    'pc-custom'     => ['label' => 'PC assemblati',      'sub' => 'PC assemblati e configurabili da Bisped',    'icon' => 'M9.75 3.104v5.714a2.25 2.25 0 0 1-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 0 1 4.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19 14.5m-4.75-11.396c.251.023.501.05.75.082M19 14.5l-2.621 4.716A2.25 2.25 0 0 1 14.412 20.5H9.588a2.25 2.25 0 0 1-1.967-1.284L5 14.5m14 0H5'],
    'componenti'    => ['label' => 'Componenti',     'sub' => 'CPU, RAM, SSD, schede madri, case',         'icon' => 'M6 6.878V6a2.25 2.25 0 0 1 2.25-2.25h7.5A2.25 2.25 0 0 1 18 6v.878m-12 0c.235-.083.487-.128.75-.128h10.5c.263 0 .515.045.75.128m-12 0A2.25 2.25 0 0 0 4.5 9v.878m13.5-3A2.25 2.25 0 0 1 19.5 9v.878m0 0a2.246 2.246 0 0 0-.75-.128H5.25c-.263 0-.515.045-.75.128m15 0A2.25 2.25 0 0 1 21 12v6a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 18v-6c0-.98.626-1.813 1.5-2.122'],
    'monitor'       => ['label' => 'Monitor',        'sub' => 'Display per ufficio, design e casa',        'icon' => 'M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0H3'],
    'gaming'        => ['label' => 'Gaming',          'sub' => 'Schede video, rig e periferiche',           'icon' => 'M14.25 6.087c0-.355.186-.676.401-.959.221-.29.349-.634.349-1.003 0-1.036-1.007-1.875-2.25-1.875s-2.25.84-2.25 1.875c0 .369.128.713.349 1.003.215.283.401.604.401.959v0a.64.64 0 0 1-.657.643 48.39 48.39 0 0 1-4.163-.3c.186 1.613.293 3.25.315 4.907a.656.656 0 0 1-.658.663v0c-.355 0-.676-.186-.959-.401a1.647 1.647 0 0 0-1.003-.349c-1.036 0-1.875 1.007-1.875 2.25s.84 2.25 1.875 2.25c.369 0 .713-.128 1.003-.349.283-.215.604-.401.959-.401v0c.31 0 .555.26.532.57a48.039 48.039 0 0 1-.642 5.056c1.518.19 3.058.309 4.616.354a.64.64 0 0 0 .657-.643v0c0-.355-.186-.676-.401-.959a1.647 1.647 0 0 1-.349-1.003c0-1.035 1.008-1.875 2.25-1.875 1.243 0 2.25.84 2.25 1.875 0 .369-.128.713-.349 1.003-.215.283-.4.604-.4.959v0c0 .333.277.599.61.58a48.1 48.1 0 0 0 5.427-.63 48.05 48.05 0 0 0 .582-4.717.532.532 0 0 0-.533-.57v0c-.355 0-.676.186-.959.401-.29.221-.634.349-1.003.349-1.035 0-1.875-1.007-1.875-2.25s.84-2.25 1.875-2.25c.37 0 .713.128 1.003.349.283.215.604.401.959.401v0a.656.656 0 0 0 .658-.663 48.422 48.422 0 0 0-.37-5.36c-1.886.342-3.81.574-5.766.689a.578.578 0 0 1-.61-.58v0Z'],
    'connettivita'  => ['label' => 'Connettività',   'sub' => 'Router, switch, access point, sicurezza',   'icon' => 'M8.288 15.038a5.25 5.25 0 0 1 7.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 0 1 1.06 0Z'],
    'server'        => ['label' => 'Server',         'sub' => 'Server, NAS, rack e storage enterprise',    'icon' => 'M21.75 17.25v-.228a4.5 4.5 0 0 0-.12-1.03l-2.268-9.64a3.375 3.375 0 0 0-3.285-2.602H7.923a3.375 3.375 0 0 0-3.285 2.602l-2.268 9.64a4.5 4.5 0 0 0-.12 1.03v.228m19.5 0a3 3 0 0 1-3 3H5.25a3 3 0 0 1-3-3m19.5 0a3 3 0 0 0-3-3H5.25a3 3 0 0 0-3 3m16.5 0h.008v.008h-.008v-.008Zm-3 0h.008v.008h-.008v-.008Z'],
    'stampa'        => ['label' => 'Stampa',          'sub' => 'Stampanti, multifunzione, scanner',         'icon' => 'M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z'],
    'audio-video'   => ['label' => 'Audio & TV',     'sub' => 'Cuffie, speaker, TV e proiettori',          'icon' => 'M19.114 5.636a9 9 0 0 1 0 12.728M16.463 8.288a5.25 5.25 0 0 1 0 7.424M6.75 8.25l4.72-4.72a.75.75 0 0 1 1.28.53v15.88a.75.75 0 0 1-1.28.53l-4.72-4.72H4.51c-.88 0-1.704-.507-1.938-1.354A9.009 9.009 0 0 1 2.25 12c0-.83.112-1.633.322-2.396C2.806 8.756 3.63 8.25 4.51 8.25H6.75Z'],
    'accessori'     => ['label' => 'Accessori',      'sub' => 'Tablet, cavi, mouse, webcam, UPS',          'icon' => 'M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437 1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008Z'],
];

use App\Core\View;
use App\Support\CatalogPage;
use App\Services\Commercial\Campaigns;
use App\Support\I18n;

$en = I18n::currentLocale() === 'en';
$h = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$filters = $catalog['filters'];
$link = static fn(array $changes): string => $h(CatalogPage::url($changes + ['page' => 1] + $filters));
if ($en) {
    $labels = [
        'smartphone' => ['Smartphones', 'Mobile phones and smartwatches'],
        'notebook' => ['Laptops', 'For work, study and travel'],
        'pc-assemblati' => ['PCs', 'Desktops, all-in-ones and mini PCs'],
        'pc-custom' => ['Custom PCs', 'Built and configured by Bisped'],
        'componenti' => ['Components', 'CPUs, memory, SSDs, motherboards and cases'],
        'monitor' => ['Monitors', 'Displays for work, design and home'],
        'gaming' => ['Gaming', 'Graphics cards, rigs and peripherals'],
        'connettivita' => ['Connectivity', 'Routers, switches, access points and security'],
        'server' => ['Servers', 'Servers, NAS, racks and enterprise storage'],
        'stampa' => ['Printing', 'Printers, multifunction devices and scanners'],
        'audio-video' => ['Audio & TV', 'Headphones, speakers, TVs and projectors'],
        'accessori' => ['Accessories', 'Tablets, cables, mice, webcams and UPS units'],
    ];
    foreach ($labels as $key => [$title, $text]) {
        $macros[$key]['label'] = $title;
        $macros[$key]['sub'] = $text;
    }
}
foreach ($counts as $key => $count) {
    $macros[$key] ??= ['label' => ucfirst((string)$key), 'sub' => '', 'icon' => ''];
}
// The PC department shares the full catalog, so keep its categories within immediate reach.
$macros = array_replace(array_fill_keys(['pc-custom','pc-assemblati','notebook','gaming','componenti','monitor'], []), $macros);
$quoteUrl = Campaigns::url(I18n::localizedUrl('/contatti', I18n::currentLocale()).'?service=GM','GM-SN01');
$totalCount = array_sum($counts);
$selected = $macros[$filters['cat']] ?? null;
$subs = $subcats[$filters['cat']] ?? [];
$sorts = $en
    ? ['featured'=>'Sort by relevance', 'price_asc'=>'Price low to high', 'price_desc'=>'Price high to low', 'name_asc'=>'Product A-Z', 'newest'=>'Newest']
    : ['featured'=>'Ordina per rilevanza', 'price_asc'=>'Prezzo crescente', 'price_desc'=>'Prezzo decrescente', 'name_asc'=>'Prodotto A-Z', 'newest'=>'Ultimi inseriti'];
$all = $en ? 'All' : 'Tutti';
$client = [
    'filters' => $filters,
    'subcats' => $subcats,
    'macros' => array_map(static fn(array $m): array => ['label' => $m['label'], 'sub' => $m['sub']], $macros),
    'base' => I18n::localizedUrl('/products', I18n::currentLocale()),
    'all' => $all,
];
?>
<section data-animate>
    <div class="mb-2 section-label">Shop Bisped</div>
    <h1 class="font-display text-4xl font-black md:text-5xl lg:text-6xl leading-none" style="color:var(--c-acc)">
        <?= $en ? 'Catalog' : 'Catalogo' ?><br>
        <span class="catalog-title"><?= number_format($totalCount, 0, ',', $en ? ',' : '.') ?> <?= $en ? 'products available.' : 'prodotti disponibili.' ?></span>
    </h1>
    <p class="mt-5 max-w-2xl text-muted text-lg">
        <?= $en ? 'Need a custom PC for work or gaming?' : 'Cerchi un PC su misura per lavoro o gaming?' ?>
        <a class="font-bold underline" style="color:var(--c-link)" href="<?= $h($quoteUrl) ?>"><?= $en ? 'Ask for a quote' : 'Chiedi un preventivo' ?> →</a>
    </p>
    <form method="get" action="<?= $client['base'] ?>" role="search" id="catalog-search" class="mt-6 grid max-w-3xl gap-3 sm:grid-cols-[1fr_220px]">
        <input type="hidden" name="cat" value="<?= $h($filters['cat']) ?>">
        <input type="hidden" name="sub" value="<?= $h($filters['sub']) ?>">
        <div class="relative">
            <svg aria-hidden="true" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
            <label for="product-search" class="sr-only"><?= $en ? 'Search products' : 'Cerca prodotti' ?></label>
            <input id="product-search" type="search" name="q" value="<?= $h($filters['q']) ?>" maxlength="160" placeholder="<?= $en ? 'Search product, brand, category…' : 'Cerca prodotto, marca, categoria…' ?>" class="form-input pl-9 w-full text-sm" autocomplete="off">
        </div>
        <select id="product-sort" name="sort" class="form-input text-sm" aria-label="<?= $en ? 'Sort products' : 'Ordina prodotti' ?>">
            <?php foreach ($sorts as $value => $label): ?>
                <option value="<?= $value ?>"<?= $filters['sort'] === $value ? ' selected' : '' ?>><?= $h($label) ?></option>
            <?php endforeach; ?>
        </select>
        <noscript><button type="submit" class="btn-primary"><?= $en ? 'Search' : 'Cerca' ?></button></noscript>
    </form>
    <div class="mt-5 flex flex-wrap gap-2" id="cat-pills">
        <?php foreach (['all' => ['label'=>$all, 'icon'=>'']] + $macros as $key => $m):
            if ($key !== 'all' && empty($counts[$key])) continue;
            $active = $filters['cat'] === $key;
        ?>
            <a href="<?= $link(['cat'=>$key,'sub'=>'all']) ?>" class="cat-pill<?= $active ? ' active' : '' ?>" data-filter="<?= $h($key) ?>" <?= $active ? 'aria-current="true"' : '' ?>>
                <?php if ($m['icon'] !== ''): ?>
                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4"><path stroke-linecap="round" stroke-linejoin="round" d="<?= $h($m['icon']) ?>"/></svg>
                <?php endif; ?>
                <?= $h($m['label']) ?>
                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded" style="background:rgba(255,255,255,.07)"><?= (int)($key === 'all' ? $totalCount : $counts[$key]) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
    <div class="mt-3 flex flex-wrap gap-2" id="sub-pills" <?= count($subs) < 2 ? 'hidden' : '' ?>>
        <?php foreach (array_merge([['slug'=>'all','label'=>$all]], $subs) as $sub):
            $active = $sub['slug'] === $filters['sub'];
        ?>
            <a href="<?= $link(['sub'=>$sub['slug']]) ?>" data-sub="<?= $h($sub['slug']) ?>" class="cat-pill cat-pill--sub<?= $active ? ' active' : '' ?>" <?= $active ? 'aria-current="true"' : '' ?>><?= $h($sub['label']) ?><?= isset($sub['n']) ? ' (' . (int)$sub['n'] . ')' : '' ?></a>
        <?php endforeach; ?>
    </div>
</section>
<section>
    <div id="reparto-head" class="mb-6" <?= $selected ? '' : 'hidden' ?>>
        <h2 class="section-label mb-2" id="reparto-label"><?= $h($selected['label'] ?? '') ?></h2>
        <p class="text-muted text-sm" id="reparto-sub"><?= $h($selected['sub'] ?? '') ?></p>
    </div>
    <div id="product-grid" class="grid gap-4 grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
        <?php View::renderPartial('public/partials/product-grid', ['items' => $catalog['items']]); ?>
    </div>
    <div class="mt-8 text-center">
        <div id="grid-loading" class="text-sm text-muted" role="status" hidden><?= $en ? 'Loading…' : 'Caricamento…' ?></div>
        <div id="grid-count" role="status" class="sr-only"></div>
        <a id="previous-page" href="<?= $link(['page'=>max(1,$filters['page']-1)]) ?>" class="btn-outline" <?= $filters['page'] <= 1 ? 'hidden' : '' ?>><?= $en ? 'Previous page' : 'Pagina precedente' ?></a>
        <a id="load-more" href="<?= $link(['page'=>$filters['page']+1]) ?>" class="btn-outline" <?= $catalog['hasMore'] ? '' : 'hidden' ?>><?= $en ? 'Load more products' : 'Carica altri prodotti' ?></a>
        <p id="no-results" class="text-sm text-muted" <?= $catalog['items'] ? 'hidden' : '' ?>>
            <?= $en ? 'No products found.' : 'Nessun prodotto trovato.' ?> <a href="/contatti" class="text-pri"><?= $en ? 'Ask us →' : 'Richiedicelo →' ?></a>
        </p>
        <div id="catalog-error" role="alert" hidden>
            <?= $en ? 'Could not load products.' : 'Errore di caricamento.' ?>
            <button type="button" class="btn-outline" id="catalog-retry"><?= $en ? 'Retry' : 'Riprova' ?></button>
        </div>
    </div>
</section>
<section class="cta-strip" data-animate>
    <div class="grid md:grid-cols-[1fr_auto] gap-6 items-center">
        <div>
            <h2 class="font-display text-2xl font-black" style="color:var(--c-acc)"><?= $en ? 'Can’t find what you need?' : 'Non trovi quello che cerchi?' ?></h2>
            <p class="mt-2 text-muted"><?= $en ? 'Tell us the model, brand or how you plan to use it. We can order it for you.' : 'Bisped può ordinare qualsiasi prodotto tech. Contattaci con marca, modello o utilizzo previsto.' ?></p>
        </div>
        <a href="/contatti" class="btn-primary"><?= $en ? 'Request a product' : 'Richiedi un prodotto' ?></a>
    </div>
</section>
<script type="application/json" id="catalog-data"><?= json_encode($client, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>
<script defer src="/assets/js/catalog.js?v=frontend-2"></script>
