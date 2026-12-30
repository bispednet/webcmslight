<?php
/** @var array $devices */
/** @var bool $isEnglish */
use App\Core\View;
use App\Services\Commercial\Campaigns;
use App\Support\CatalogPage;
use App\Support\I18n;

$locale = $isEnglish ? 'en' : 'it';
$e = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$ask = static fn(string $kind): string => Campaigns::url(
    I18n::localizedUrl('/contatti?topic=Telefonia&mobile=' . $kind, $locale), 'MB-SN01'
);
$families = [
    'phones' => [$isEnglish ? 'Smartphones' : 'Smartphone', 'telefono'],
    'watches' => [$isEnglish ? 'Smartwatches' : 'Smartwatch', 'smartwatch'],
    'accessories' => [$isEnglish ? 'Accessories' : 'Accessori', 'accessori'],
    'tv' => [$isEnglish ? 'Smart TVs' : 'Smart TV', 'tv'],
];
$filters = [
    'smartphone' => $families['phones'][0],
    'smartwatch' => $families['watches'][0],
    'custodie-e-cover' => $isEnglish ? 'Phone cases' : 'Cover',
    'film-protettivi-smartphone' => $isEnglish ? 'Screen protectors' : 'Pellicole',
    'smartphone-accessori' => $isEnglish ? 'Other accessories' : 'Altri accessori',
    'televisori-led' => $families['tv'][0],
];
$products = [];
foreach ($families as $key => [$label]) {
    if (!empty($devices[$key]['product'])) $products[$key] = $devices[$key]['product'];
}
?>
<link rel="stylesheet" href="/assets/css/telephony-devices.css?v=1">
<section id="dispositivi" class="tel-devices" aria-labelledby="devices-heading">
    <div class="tel-devices__head">
        <div>
            <p class="section-label"><?= $isEnglish ? 'Shop' : 'Dal catalogo' ?></p>
            <h2 id="devices-heading" class="font-display text-3xl font-black md:text-4xl"><?= $isEnglish ? 'Devices and accessories' : 'Dispositivi e accessori' ?></h2>
        </div>
        <a class="btn-outline" href="<?= $e($ask('telefono')) ?>"><?= $isEnglish ? 'Ask the shop' : 'Chiedi in negozio' ?> <span aria-hidden="true">→</span></a>
    </div>

    <nav class="tel-devices__filters" aria-label="<?= $isEnglish ? 'Browse devices by category' : 'Sfoglia i dispositivi per categoria' ?>">
        <?php foreach ($families as $key => [$label, $kind]):
            $available = $devices[$key]['filters'] ?? [];
            if (!$available): ?>
                <a href="<?= $e($ask($kind)) ?>"><?= $e($label) ?> · <?= $isEnglish ? 'Enquire' : 'Chiedi' ?></a>
            <?php else:
                foreach (array_intersect_key($filters, $available) as $sub => $filterLabel):
                    $url = I18n::localizedUrl(CatalogPage::url($available[$sub]), $locale);
                ?>
                    <a href="<?= $e(Campaigns::carry($url)) ?>"><?= $e($filterLabel) ?></a>
                <?php endforeach;
            endif;
        endforeach; ?>
    </nav>

    <?php if ($products): ?>
        <ol class="tel-devices__grid" itemscope itemtype="https://schema.org/ItemList">
            <?php $position = 0;
            foreach ($products as $key => $product):
                $url = I18n::localizedUrl('/products/' . rawurlencode($product['slug']), $locale);
                // Only change the display label. Pricing, VAT and stock come from the shop card.
                $product['category'] = $families[$key][0];
            ?>
                <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                    <meta itemprop="position" content="<?= ++$position ?>">
                    <meta itemprop="name" content="<?= $e($product['name']) ?>">
                    <link itemprop="url" href="<?= $e($url) ?>">
                    <a class="tel-devices__item" href="<?= $e(Campaigns::carry($url)) ?>">
                        <?php View::renderPartial('public/partials/product-card', compact('product')); ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ol>
        <p class="tel-devices__note"><?= $isEnglish
            ? 'Prices and stock are indicative. Check with the shop before travelling to collect your order.'
            : 'Prezzi e disponibilità del catalogo sono indicativi. Prima di passare in negozio, chiedici conferma per il ritiro.' ?></p>
    <?php else: ?>
        <p class="tel-devices__note"><?= $isEnglish
            ? 'Tell us which model you need. We can check its price and availability.'
            : 'Indicaci il modello che cerchi. Verifichiamo prezzo e disponibilità.' ?></p>
    <?php endif; ?>
</section>
