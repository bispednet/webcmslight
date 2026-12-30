<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\View;
use App\Services\Catalog\CatalogPricing;
use App\Services\Catalog\CatalogSaleGuard;
use App\Services\Cms\ContentRepository;
use App\Services\Commercial\Campaigns;
use App\Services\Telephony\Devices;
use App\Support\CatalogPage;

if (PHP_SAPI !== 'cli') exit(1);
define('BISPED_SKIP_DB_BOOTSTRAP', true);
require dirname(__DIR__, 2) . '/app/bootstrap.php';
set_exception_handler(static function (Throwable $e): never {
    fwrite(STDERR, $e::class . ' @ ' . $e->getLine() . ' · ' . ($e instanceof PDOException ? $e->getCode() : $e->getMessage()) . PHP_EOL);
    exit(1);
});
if (config('app.env') !== 'local' || config('database.host') !== '127.0.0.1' || config('database.socket')
    || (int)config('database.port') !== 3307 || config('database.database') !== 'bisped_refactor') {
    throw new RuntimeException('Prova consentita solo sulla copia locale bisped_refactor.');
}

$checks = 0;
$check = static function (bool $ok, string $test) use (&$checks): void {
    if (!$ok) throw new RuntimeException($test);
    $checks++;
};
$render = static function (array $devices, bool $isEnglish = false): string {
    $_SERVER['REQUEST_URI'] = $isEnglish ? '/en/mobile-services' : '/telefonia';
    ob_start();
    View::renderPartial('public/partials/telephony-devices', compact('devices','isEnglish'));
    return html_entity_decode(ob_get_clean(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
};

$db = Database::connection();
$service = new Devices($db);
$catalog = new ContentRepository();
$groups = $service->selection();
$slugs = [];
$_GET = [];
foreach ($groups as $group) {
    foreach ($group['filters'] as $slug => $filter) {
        $page = CatalogPage::search($catalog, $filter);
        $check($page['total'] > 0, 'Destinazione vuota ' . $slug);
        echo $slug, ' · ', $page['total'], PHP_EOL;
    }
    if ($product = $group['product']) {
        $record = $catalog->getProductBySlug($product['slug']);
        $check($record && CatalogSaleGuard::hasStock($record)
            && CatalogPricing::effectivePrice($record) === CatalogPricing::effectivePrice($product), 'Prezzo o scorte incoerenti');
        $check(!isset($product['supplier_cost']), 'Campo riservato');
        if ($product['image_url'] !== '') $check(is_file(BASE_PATH . '/public' . $product['image_url']), 'Immagine mancante');
        $slugs[] = $product['slug'];
    }
}
$check(count($slugs) <= 4 && count(array_unique($slugs)) === count($slugs), 'Numero o unicità prodotti');

// A connection-scoped fixture shadows the read-only local catalog. No persistent tables are written.
$db->exec("CREATE TEMPORARY TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY, category VARCHAR(60), subcategory VARCHAR(60), name VARCHAR(150),
    slug VARCHAR(150), sku VARCHAR(100), image_url VARCHAR(255), featured_order INT DEFAULT 0,
    stock_status VARCHAR(30) DEFAULT 'disponibile', stock_qty INT DEFAULT 3,
    price DECIMAL(10,2) DEFAULT 120, sale_price DECIMAL(10,2), archived_at DATETIME,
    supplier_key VARCHAR(32), supplier_cost DECIMAL(12,4), supplier_status VARCHAR(32),
    supplier_stock_checked_at DATETIME, supplier_price_checked_at DATETIME, min_sell_price DECIMAL(12,2),
    is_payment_product INT DEFAULT 0, payment_method VARCHAR(24), paypal_pay_later_enabled INT DEFAULT 0
)");
try {
    $empty = $service->selection();
    foreach ([false,true] as $en) {
        $html = $render($empty, $en);
        $check(!str_contains($html, 'product-card') && str_contains($html, $en ? '/en/contact?' : '/contatti?'), 'Fallback di lingua');
        foreach (['telefono','smartwatch','accessori','tv'] as $kind) {
            $check(str_contains($html, 'mobile=' . $kind . '&'), 'Richiesta mancante ' . $kind);
        }
        $check(str_contains($html, 'utm_campaign=piombino_telefonia'), 'Origine interna');
    }
    $db->exec("INSERT INTO products (category,subcategory,name,slug,sku,image_url,sale_price) VALUES
        ('smartphone','smartphone','Test phone','phone-1','abc','/media/missing-example.jpg',90),
        ('smartphone','smartphone','Tablet','tablet-1','def',NULL,NULL),
        ('smartphone','smartwatch','Smart band','band-1','efg',NULL,NULL),
        ('smartphone','smartwatch','Watch duplicate','duplicate','ABC',NULL,NULL),
        ('smartphone','smartwatch','Watch','watch-1','watch',NULL,NULL),
        ('accessori','custodie-e-cover','Cover','case-1','case',NULL,NULL),
        ('audio-video','televisori-led','TV LED','tv-basic','led',NULL,NULL),
        ('audio-video','televisori-led','Smart TV','tv-1','smart',NULL,NULL)");
    $db->exec("INSERT INTO products (category,subcategory,name,slug,stock_qty,featured_order,supplier_key,supplier_status,
        supplier_stock_checked_at,supplier_price_checked_at,supplier_cost) VALUES
        ('smartphone','smartphone','Expired','expired',150,0,'runner','active',UTC_TIMESTAMP()-INTERVAL 3 DAY,UTC_TIMESTAMP(),5),
        ('smartphone','smartphone','Below cost','below',150,0,'runner','active',UTC_TIMESTAMP(),UTC_TIMESTAMP(),2000),
        ('smartphone','smartphone','Sold out','sold-out',0,0,NULL,NULL,NULL,NULL,NULL)");
    $db->exec("INSERT INTO products (category,subcategory,name,slug,stock_qty,archived_at)
        VALUES ('smartphone','smartphone','Archived','archived',150,NOW())");
    $selection = $service->selection();
    $check(array_column(array_column($selection, 'product'), 'slug') === ['phone-1','watch-1','case-1','tv-1'], 'Filtri, prezzi, scorte o deduplica');
    $_GET = Campaigns::utm('GM-IG01');
    foreach ([false,true] as $en) {
        $html = $render($selection, $en);
        $check(substr_count($html, 'class="product-card"') === 4 && substr_count($html, 'itemprop="position"') === 4, 'Schede e posizioni');
        $check(!str_contains($html,'missing-example') && str_contains($html,'€ 90,00'), 'Foto assente o prezzo in offerta');
        $check(str_contains($html, $en ? 'In stock · 3' : 'Disponibile · 3 pz'), 'Traduzione disponibilità');
        $check(str_contains($html, $en ? '/en/products/phone-1' : '/products/phone-1'), 'Dettaglio localizzato');
        $check(str_contains($html, 'utm_campaign=piombino_build') && !str_contains($html, 'utm_campaign=piombino_telefonia'), 'Priorità UTM esterni');
    }
} finally {
    $db->exec('DROP TEMPORARY TABLE products');
}
echo 'Dispositivi · ', $checks, ' verifiche superate, ', count($slugs), ' prodotti nella copia locale.', PHP_EOL;
