<?php
/** @var array $product */
use App\Support\AdminMode;
use App\Services\Catalog\CatalogSaleGuard;
use App\Services\Catalog\CatalogPricing;

$cardEnglish = \App\Support\I18n::currentLocale() === 'en';

if (!function_exists('bisped_product_category_label')) {
    function bisped_product_category_label(string $category): string
    {
        return match ($category) {
            'pc-assemblati', 'pc-assmblati' => 'PC',
            'pc-custom' => 'PC-Custom',
            default => $category,
        };
    }
}

$slug     = (string)($product['slug'] ?? '');
$name     = (string)($product['name'] ?? '');
$category = trim((string)($product['category'] ?? '')) ?: 'Catalogo';
$categoryLabel = bisped_product_category_label($category);
$imgUrl   = trim((string)($product['image_url'] ?? ''));
$sku      = trim((string)($product['sku'] ?? ''));
$paymentMethod = (string)($product['payment_method'] ?? 'none');
$canPay = (int)($product['is_payment_product'] ?? 0) === 1
    && CatalogSaleGuard::hasStock($product) && CatalogPricing::effectivePrice($product) > 0;
$payLaterEnabled = $canPay
    && $paymentMethod === 'paypal'
    && !empty($product['paypal_pay_later_enabled']);

// Price logic
$regularPrice = $product['price'] ?? null;
$salePrice    = (float)($product['sale_price'] ?? 0) ?: null;
$isConfigurablePc = $category === 'pc-custom';
$displayPrice = $isConfigurablePc ? $regularPrice : ($salePrice ?: $regularPrice);
$isSale       = !$isConfigurablePc && $salePrice && $regularPrice && (float)$salePrice < (float)$regularPrice;

// Stock
$rawStock = strtolower(trim((string)($product['stock_status'] ?? '')));
$stockQty = (int)($product['stock_qty'] ?? 0);
if (CatalogSaleGuard::hasStock($product)) {
    $stockClass = 'badge-stock--in';
    $stockLabel = $cardEnglish ? 'In stock · ' . $stockQty : 'Disponibile · ' . $stockQty . ' pz';
} elseif ($rawStock === '' || in_array($rawStock, ['onrequest', 'su richiesta'], true)) {
    $stockClass = 'badge-stock--ask';
    $stockLabel = $cardEnglish ? 'On request' : 'Su richiesta';
} else {
    $stockClass = 'badge-stock--out';
    $stockLabel = $cardEnglish ? 'Unavailable' : 'Non disp.';
}

$priceFormatted = $displayPrice ? '€ ' . number_format((float)$displayPrice, 2, ',', '.') : null;
$oldFormatted   = $isSale ? '€ ' . number_format((float)$regularPrice, 2, ',', '.') : null;

// Category slug for link
$catSlugs = [
    'PC-Custom'   => 'pc-custom',
    'Gaming'      => 'gaming',
    'Smartphone'  => 'smartphone',
    'Informatica' => 'informatica',
    'Connettivit' => 'connettivita',
    'Energia'     => 'energia',
    'Servizi'     => 'servizi',
];
$catSlug = 'catalogo';
foreach ($catSlugs as $k => $v) {
    if (stripos($category, $k) !== false) { $catSlug = $v; break; }
}
?>

<div class="product-card">
    <?php if ($isSale): ?>
        <div class="ribbon-sale">Promo</div>
    <?php endif; ?>

    <div class="product-card__img-wrap">
        <?php if ($imgUrl !== ''): ?>
            <img
                class="product-card__img"
                src="<?= htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8') ?>"
                alt="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"
                loading="lazy"
                width="300" height="300"
            >
        <?php else: ?>
            <div class="product-card__no-img">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor" width="64" height="64">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 0 0 2.25-2.25V6.75a2.25 2.25 0 0 0-2.25-2.25H6.75A2.25 2.25 0 0 0 4.5 6.75v10.5a2.25 2.25 0 0 0 2.25 2.25Zm.75-12h9v9h-9v-9Z"/>
                </svg>
            </div>
        <?php endif; ?>
    </div>

    <div class="product-card__body">
        <div class="product-card__cat"><?= htmlspecialchars($categoryLabel, ENT_QUOTES, 'UTF-8') ?></div>
        <?php if ($payLaterEnabled): ?>
            <div class="mt-1 text-[10px] font-bold uppercase tracking-wide" style="color:var(--bisped-red)"><?= $cardEnglish ? 'PayPal Pay in 3' : 'PayPal 3 rate' ?></div>
        <?php elseif ($canPay && $paymentMethod === 'crypto'): ?>
            <div class="mt-1 text-[10px] font-bold uppercase tracking-wide" style="color:var(--c-stock-ok)">Crypto</div>
        <?php endif; ?>

        <h3 class="product-card__name"
            <?= AdminMode::dataAttrs('products', 'name', $slug) ?>>
            <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>
        </h3>

        <div class="product-card__footer">
            <div>
                <?php if ($oldFormatted): ?>
                    <div class="product-card__price-old"><?= htmlspecialchars($oldFormatted, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <?php if ($priceFormatted): ?>
                    <div class="product-card__price"><?= htmlspecialchars($priceFormatted, ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="price-iva"><?= $cardEnglish ? 'VAT incl.' : 'IVA incl.' ?></div>
                <?php else: ?>
                    <div class="product-card__price" style="font-size:14px;color:var(--c-muted)"><?= $cardEnglish ? 'Request a price' : 'Richiedi prezzo' ?></div>
                <?php endif; ?>
                <div class="badge-stock <?= $stockClass ?>" style="margin-top:6px"><?= htmlspecialchars($stockLabel, ENT_QUOTES, 'UTF-8') ?></div>
            </div>
            <span class="product-card__cta"><?= $cardEnglish ? 'Details' : 'Dettagli' ?> →</span>
        </div>
    </div>
</div>
