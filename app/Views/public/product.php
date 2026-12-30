<?php
use App\Core\View;

/** @var array $product */
/** @var array|null $pcConfigurator */
/** @var string $paymentCsrf */
/** @var array $paypalPublicConfig */

$productName = (string)($product['name'] ?? 'Prodotto');
$category = (string)($product['category'] ?? 'catalogo');
$metaDescription = mb_substr(
    $productName . ' a Piombino: prezzo, disponibilita, consulenza e assistenza da bisp&d. Categoria ' . $category . '.',
    0,
    155
);

$price = \App\Services\Catalog\CatalogPricing::effectivePrice($product);
$schema = null;
if (!empty($product['catalog_available']) && $price > 0) {
    $url = 'https://bisped.net'.\App\Support\I18n::localizedUrl('/products/'.rawurlencode($product['slug']), \App\Support\I18n::currentLocale());
    $schema = ['@context'=>'https://schema.org','@type'=>'Product','name'=>$productName,'category'=>$category,
        'offers'=>['@type'=>'Offer','price'=>number_format($price,2,'.',''),'priceCurrency'=>'EUR',
            'availability'=>'https://schema.org/InStock', 'url'=>$url]];
    if (!empty($product['sku'])) $schema['sku'] = $product['sku'];
    $image = (string)($product['image_url'] ?? '');
    if (str_starts_with($image,'/media/')) $schema['image'] = 'https://bisped.net'.$image;
    elseif (str_starts_with($image,'https://')) $schema['image'] = $image;
} elseif (($product['catalog_sale_block_reason'] ?? '') !== 'supplier_data_expired') {
    header('X-Robots-Tag: noindex, follow');
}
if (\App\Support\I18n::currentLocale() === 'en') {
    $metaDescription = mb_substr($productName.' in Piombino, Italy. Check prices, availability and advice from bisp&d.',0,155);
}

View::renderPartial('layouts/main', [
    'productSchema' => $schema,
    'title' => $productName,
    'metaDescription' => $metaDescription,
    'seoSocialTitle' => $productName . ' | bisp&d',
    'seoSocialDescription' => $metaDescription,
    'contentTemplate' => 'public/product-content',
    'contentData' => compact('product', 'pcConfigurator', 'paymentCsrf', 'paypalPublicConfig'),
]);
