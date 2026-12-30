<?php
declare(strict_types=1);

use App\Services\Catalog\CatalogSaleGuard;
use App\Services\Catalog\CatalogJobGuard;
use App\Services\Catalog\PcComponentSpecExtractor;
use App\Services\Catalog\PcQuoteService;
use App\Services\Payments\CaptureLedger;

if (PHP_SAPI !== 'cli') exit(1);
define('BISPED_SKIP_DB_BOOTSTRAP', true);
require dirname(__DIR__) . '/app/bootstrap.php';
if (config('app.env') !== 'local' || config('database.host') !== '127.0.0.1' || (int)config('database.port') !== 3307) {
    throw new RuntimeException('Prova consentita solo su MySQL locale.');
}
$env = json_decode(file_get_contents(BASE_PATH . '/.local/environment.json'), true, 512, JSON_THROW_ON_ERROR);
$options = [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false];
$dsn = 'mysql:host=127.0.0.1;port=3307;charset=utf8mb4';
$admin = new PDO($dsn, 'root', $env['mysql_root_password'], $options);
$name = 'bisped_commerce_test_' . bin2hex(random_bytes(6));
$check = static function (bool $ok, string $test): void {
    if (!$ok) throw new RuntimeException("FAIL {$test}");
    echo "OK {$test}\n";
};
$admin->exec("CREATE DATABASE {$name} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
try {
    $db = new PDO($dsn . ';dbname=' . $name, 'root', $env['mysql_root_password'], $options);
    $second = new PDO($dsn . ';dbname=' . $name, 'root', $env['mysql_root_password'], $options);
    $key = CatalogJobGuard::acquire($db, 'runner');
    $locked = false;
    try { CatalogJobGuard::acquire($second, 'runner'); }
    catch (RuntimeException) { $locked = true; }
    CatalogJobGuard::release($db, $key);
    $key = CatalogJobGuard::acquire($second, 'runner');
    CatalogJobGuard::release($second, $key);
    $check($locked, 'Import Runner e generazione PC non si sovrappongono, rilascio del lock verificato');
    $schema = file_get_contents(BASE_PATH . '/database/schema.sql');
    foreach (['products', 'pc_component_specs', 'pc_builds', 'pc_build_items', 'settings'] as $table) {
        if (!preg_match('/CREATE TABLE IF NOT EXISTS ' . $table . ' \(.+?\) ENGINE=InnoDB.+?;/s', $schema, $matches)) {
            throw new RuntimeException("Tabella {$table} assente dallo schema");
        }
        $db->exec($matches[0]);
    }
    // Legacy table on purpose. The migration must preserve its existing order.
    $db->exec("CREATE TABLE product_payment_orders (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, public_id CHAR(32) NOT NULL UNIQUE,
        product_id INT UNSIGNED NOT NULL, product_name VARCHAR(190), product_slug VARCHAR(150),
        payment_method VARCHAR(24) DEFAULT 'paypal', delivery_method VARCHAR(24) DEFAULT 'pickup',
        status ENUM('created','approved','completed','cancelled','failed','pending_crypto') DEFAULT 'created',
        currency CHAR(3) DEFAULT 'EUR', amount DECIMAL(10,2) NOT NULL, paypal_order_id VARCHAR(64) UNIQUE,
        paypal_capture_id VARCHAR(120), payer_name VARCHAR(190), payer_email VARCHAR(190),
        raw_response_json JSON, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    $db->exec("INSERT INTO products(name,slug,sku,description,icon_key,stock_status,stock_qty,price,is_payment_product,payment_method)
        VALUES ('Test','manual','ABC','Test','desktop','disponibile',1,27.50,1,'paypal')");
    $db->exec("INSERT INTO product_payment_orders(public_id,product_id,product_name,product_slug,amount,paypal_order_id)
        VALUES ('A',1,'Test','manual',27.50,'ORDER-A'),('B',1,'Test','manual',27.50,'ORDER-B')");
    $upgrade = require BASE_PATH . '/database/migrations/002-commerce.php';
    $upgrade($db);
    $first = $db->query('SHOW CREATE TABLE product_payment_orders')->fetchColumn(1);
    $upgrade($db);
    $check($first === $db->query('SHOW CREATE TABLE product_payment_orders')->fetchColumn(1), 'Seconda esecuzione migrazione invariata');
    $orders = $db->query('SELECT * FROM product_payment_orders ORDER BY id')->fetchAll();
    $check($orders[0]['product_sku'] === 'ABC' && (int)$orders[0]['product_id_snapshot'] === 1, 'Storico già esistente preservato');
    $ledger = new CaptureLedger($db);
    $other = new CaptureLedger($second);
    $check($ledger->claim($orders[0], []), 'Primo incasso prenotato');
    $blocked = false;
    try {
        $other->claim($orders[1], []);
    } catch (DomainException $error) {
        $blocked = true;
    }
    $check($blocked, 'Seconda connessione esclusa con ultima unità impegnata');
    $ledger->uncertain((int)$orders[0]['id']);
    $check((int)$db->query("SELECT COUNT(*) FROM product_payment_orders WHERE status='reconcile' AND stock_reserved=1")->fetchColumn() === 1,
        'Timeout dopo prenotazione identificabile e non ripetibile');
    $response = ['id'=>'ORDER-A', 'status'=>'COMPLETED', 'purchase_units'=>[
        ['reference_id'=>'A','payments'=>['captures'=>[['id'=>'C1','status'=>'COMPLETED','amount'=>['value'=>'27.50','currency_code'=>'EUR']]]]],
    ]];
    $check($ledger->record($orders[0], $response) === 'completed', 'Conferma da risposta simulata');
    $db->exec('UPDATE products SET stock_qty=3 WHERE id=1');
    $check(!$other->claim($orders[0], []) && $other->record($orders[0], []) === 'completed'
        && (int)$db->query('SELECT stock_qty FROM products WHERE id=1')->fetchColumn() === 3, 'Nessun secondo incasso o scarico di magazzino');
    $visibility = CatalogSaleGuard::visibilitySql($db, []);
    $db->exec('UPDATE products SET archived_at=UTC_TIMESTAMP() WHERE id=1');
    $check(!$db->query("SELECT id FROM products WHERE {$visibility}")->fetchColumn(), 'Archiviazione nasconde il prodotto');
    $db->exec('DELETE FROM products WHERE id=1');
    $check((int)$db->query("SELECT COUNT(*) FROM product_payment_orders
        WHERE product_id IS NULL AND product_id_snapshot=1 AND quantity=1 AND product_sku='ABC' AND amount=27.50")->fetchColumn() === 2,
        'Rimozione fisica conserva entrambi gli ordini e i dati originari');

    $extractor = new PcComponentSpecExtractor($db);
    $add = static function (string $title, string $type, float $price) use ($db, $extractor): int {
        $db->prepare("INSERT INTO products(name,slug,sku,description,icon_key,category,subcategory,price,stock_status,stock_qty)
            VALUES (?,?,?,'','desktop','componenti',?,?,'disponibile',10)")
            ->execute([$title, $type, 'TEST-' . $type, $type, $price]);
        $id = (int)$db->lastInsertId();
        $spec = $extractor->infer(['name'=>$title, 'description'=>'', 'category'=>'componenti', 'subcategory'=>$type]);
        $keys = array_keys($spec);
        $db->prepare('INSERT INTO pc_component_specs(product_id,' . implode(',', $keys) . ') VALUES (' .
            implode(',', array_fill(0, count($keys) + 1, '?')) . ')')->execute([$id, ...array_values($spec)]);
        return $id;
    };
    $selection = [
        'cpu'=>$add('AMD CPU RYZEN 5 7600 AM5 BOX','cpu',100),
        'motherboard'=>$add('MSI MB AM5 B650 2DDR5 ATX','mainboard',50),
        'ram'=>$add('KINGSTON RAM DIMM DDR58GB 4800MHZ','memorie-ram',20),
        'storage'=>$add('SSD NVMe M.2 1TB','ssd-interni',60),
        'psu'=>$add('ALIMENTATORE 650W ATX GOLD','alimentatori',70),
        'case'=>$add('CASE GAMING ATX MESH','case',60),
    ];
    $db->exec("INSERT INTO products(name,slug,sku,description,icon_key,category) VALUES ('PC','demo','BISBUILD-DEMO','','desktop','pc-custom')");
    $db->exec("INSERT INTO pc_builds(product_id,profile_key,target_use,base_platform) VALUES (LAST_INSERT_ID(),'demo','office','amd')");
    $quotes = new PcQuoteService($db);
    $ref = $quotes->create('demo', $selection, ['ram'=>2], '380.00');
    $preview = $quotes->preview($ref);
    $check($preview['valid'] && str_contains($preview['summary'], '2 × KINGSTON') && str_contains($preview['summary'], '380,00'), 'Due RAM e totale presenti nel preventivo');
    $db->exec("UPDATE products SET price=21 WHERE slug='memorie-ram'");
    $check(!$quotes->preview($ref)['valid'], 'Listino cambiato rilevato al ricontrollo');
    $db->exec("UPDATE products SET price=20 WHERE slug='memorie-ram'");
    $db->exec('UPDATE pc_quote_snapshots SET expires_at=UTC_TIMESTAMP()');
    $check(!$quotes->preview($ref)['valid'], 'Preventivo scaduto respinto');
} finally {
    if (!preg_match('/^bisped_commerce_test_[a-f0-9]{12}$/D', $name)) throw new RuntimeException('Database inatteso');
    $admin->exec("DROP DATABASE {$name}");
}
