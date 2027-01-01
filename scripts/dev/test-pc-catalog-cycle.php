<?php
declare(strict_types=1);

/**
 * Replay only on the local clone. Put the five Runner files in
 * .local/verification-2/runner or pass --feed=<directory inside .local>.
 * PHP must use the local php.ini, with pdo_mysql and mbstring.
 */
use App\Core\Container;
use App\Services\Catalog\CatalogJobGuard;
use App\Services\Catalog\CatalogPricing;
use App\Services\Catalog\CatalogSaleGuard;
use App\Services\Catalog\PcCompatibilityService;

if (PHP_SAPI !== 'cli') exit(1);
define('BISPED_SKIP_DB_BOOTSTRAP', true);
require dirname(__DIR__, 2) . '/app/bootstrap.php';
set_exception_handler(static function (Throwable $error): never {
    fwrite(STDERR, get_class($error) . ' at line ' . $error->getLine() . ': '
        . ($error instanceof PDOException ? $error->getCode() : $error->getMessage()) . PHP_EOL);
    exit(1);
});
if (config('app.env') !== 'local' || config('database.host') !== '127.0.0.1'
    || (int)config('database.port') !== 3307 || config('database.database') !== 'bisped_refactor') {
    throw new RuntimeException('Prova consentita solo sulla copia locale bisped_refactor.');
}
$env = json_decode(file_get_contents(BASE_PATH . '/.local/environment.json'), true, 512, JSON_THROW_ON_ERROR);
$child = getenv('BISPED_PC_CYCLE');
if ($child !== false) {
    // Execute the actual CLI entry points. Even a cache miss cannot start a download.
    if (!preg_match('/^bisped_pc_cycle_[a-f0-9]{12}$/D', $child) || !is_dir(BASE_PATH . '/.local/' . $child)
        || function_exists('curl_init') || function_exists('ftp_connect') || ini_get('allow_url_fopen')) {
        throw new RuntimeException('Ambiente di prova non isolato.');
    }
    $config = Container::get('config');
    $config['database'] = ['host'=>'127.0.0.1', 'port'=>3307, 'database'=>$child,
        'username'=>'root', 'password'=>$env['mysql_root_password']];
    $config['catalog']['enabled'] = true;
    $config['catalog']['require_image'] = true;
    $config['catalog']['runner'] = ['skip_download'=>true, 'work_dir'=>BASE_PATH . '/.local/' . $child];
    Container::set('config', $config);
    \App\Core\Logger::init(BASE_PATH . '/.local/' . $child . '/runner.log');
    if (getenv('BISPED_PC_JOB') === 'pc' && in_array('--no-llm', $argv, true)) {
        require BASE_PATH . '/scripts/auto-update/generate-pc-catalog.php';
    } elseif (getenv('BISPED_PC_JOB') === 'runner' && in_array('--supplier=runner', $argv, true)) {
        require BASE_PATH . '/scripts/auto-update/import-products.php';
    } else throw new RuntimeException('Comando di prova sconosciuto.');
    exit;
}

$source = realpath(getopt('', ['feed:'])['feed'] ?? BASE_PATH . '/.local/verification-2/runner');
if (!$source || !str_starts_with($source, realpath(BASE_PATH . '/.local') . DIRECTORY_SEPARATOR)) {
    throw new RuntimeException('Batch di prova assente o esterno a .local.');
}
$files = ['articoli.txt','prezzi.txt','dispo.txt','descp.txt','immagini.txt'];
foreach ($files as $file) {
    if (!is_file($source . '/' . $file)) throw new RuntimeException('File mancante: ' . $file);
}
$name = 'bisped_pc_cycle_' . bin2hex(random_bytes(6));
$work = BASE_PATH . '/.local/' . $name;
$dsn = 'mysql:host=127.0.0.1;port=3307;charset=utf8mb4';
$options = [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false];
$admin = new PDO($dsn, 'root', $env['mysql_root_password'], $options);
$check = static function (bool $ok, string $test): void {
    if (!$ok) throw new RuntimeException("FAIL {$test}");
    echo "OK {$test}\n";
};
$run = static function (string $job, array $args, int $expected = 0) use ($name): string {
    $cmd = [PHP_BINARY, '-c', php_ini_loaded_file(), '-d', 'allow_url_fopen=0', '-d',
        'disable_functions=curl_init,ftp_connect,ftp_ssl_connect,mail,stream_socket_client,fsockopen', __FILE__,
        $job === 'pc' ? '--no-llm' : '--supplier=runner', ...$args];
    $proc = proc_open($cmd, [1=>['pipe','w'], 2=>['redirect',1]], $pipes, BASE_PATH,
        array_merge(getenv(), ['BISPED_PC_CYCLE'=>$name, 'BISPED_PC_JOB'=>$job]));
    if (!is_resource($proc)) throw new RuntimeException('CLI non disponibile.');
    $report = trim(stream_get_contents($pipes[1]));
    fclose($pipes[1]);
    $exit = proc_close($proc);
    echo "{$job} [{$exit}] {$report}\n";
    if ($exit !== $expected) throw new RuntimeException("Esito inatteso {$job}");
    return $report;
};

$admin->exec("CREATE DATABASE {$name} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
try {
    if (!mkdir($work, 0700)) throw new RuntimeException('Directory temporanea non creata.');
    $db = new PDO($dsn . ';dbname=' . $name, 'root', $env['mysql_root_password'], $options);
    $schema = file_get_contents(BASE_PATH . '/database/schema.sql');
    foreach (['settings','products','product_features','pc_component_specs','pc_builds','pc_build_items','pc_commercial_policies','catalog_sync_runs'] as $table) {
        if (!preg_match('/CREATE TABLE IF NOT EXISTS ' . $table . ' \(.+?\) ENGINE=InnoDB.+?;/s', $schema, $matches)) {
            throw new RuntimeException("Tabella {$table} assente dallo schema");
        }
        $db->exec($matches[0]);
        if (in_array($table, ['pc_commercial_policies','catalog_sync_runs'], true)) continue;
        $fields = implode(',', $db->query("SHOW COLUMNS FROM {$table}")->fetchAll(PDO::FETCH_COLUMN));
        $filter = $table === 'settings' ? " WHERE setting_key LIKE 'catalog_%'" : '';
        $db->exec("INSERT INTO {$table} ({$fields}) SELECT {$fields} FROM bisped_refactor.{$table}{$filter}");
    }
    $profile = CatalogPricing::configuration($db, (array)config('catalog', []));
    $visibility = CatalogSaleGuard::visibilitySql($db, $profile, 'p');
    $last = static fn() => $db->query('SELECT * FROM catalog_sync_runs ORDER BY id DESC LIMIT 1')->fetch();
    $state = static fn() => $db->query('CHECKSUM TABLE products,product_features,pc_builds,pc_build_items,pc_component_specs,pc_commercial_policies')->fetchAll(PDO::FETCH_KEY_PAIR);
    $builds = static fn() => $db->query("SELECT p.sku,p.id FROM products p JOIN pc_builds b ON b.product_id=p.id
        WHERE p.sku LIKE 'BISBUILD-%' ORDER BY p.sku")->fetchAll(PDO::FETCH_KEY_PAIR);
    $verifyBuilds = static function () use ($db, $builds, $visibility, $check): void {
        $service = new PcCompatibilityService($db);
        $items = $db->prepare('SELECT FLOOR(MIN(p.stock_qty/i.qty)) available,
            SUM(COALESCE(NULLIF(p.sale_price,0),p.price)*i.qty) total, COUNT(*) n,
            MAX(IF(i.component_type="case",p.image_url,NULL)) photo
            FROM pc_build_items i JOIN products p ON p.id=i.component_product_id WHERE i.build_product_id=?');
        $count = 0;
        $lines = 0;
        foreach ($db->query("SELECT p.* FROM products p WHERE p.sku LIKE 'BISBUILD-%' AND {$visibility}") as $row) {
            $id = (int)$row['id'];
            $summary = $service->configuratorForProduct($id, false);
            $items->execute([$id]);
            $parts = $items->fetch();
            if (!$summary || !$summary['valid'] || !$summary['stock']['available']
                || (int)$row['stock_qty'] !== (int)$parts['available'] || (int)$row['stock_qty'] !== $summary['stock']['qty']
                || abs((float)$row['price'] - (float)$parts['total']) >= .005 || abs($summary['total'] - (float)$row['price']) >= .005
                || (int)$summary['memory']['total_gb'] <= 0 || count($summary['selected']) !== (int)$parts['n']
                || !str_contains($row['content_html'], 'EUR ' . number_format((float)$parts['total'], 2, ',', '.'))
                || $row['image_url'] !== ($parts['photo'] ?: '/media/banners/pc-gaming-1.png')
                || !@getimagesize(BASE_PATH . '/public' . $row['image_url'])) {
                throw new RuntimeException("Composizione, immagine o disponibilità incoerente per PC {$id}");
            }
            $count++;
            $lines += (int)$parts['n'];
        }
        // A previous build can be suspended while a part is absent from the new feed.
        // It must be unpriced, have zero stock and fail live availability checks.
        $blocked = 0;
        foreach ($db->query("SELECT p.id,p.price,p.stock_qty FROM products p JOIN pc_builds b ON b.product_id=p.id
                WHERE p.sku LIKE 'BISBUILD-%' AND p.stock_status='sospeso'") as $row) {
            $summary = $service->configuratorForProduct((int)$row['id'], false);
            $check($row['price'] === null && (int)$row['stock_qty'] === 0 && $summary !== null &&
                !$summary['stock']['available'], 'PC sospeso senza prezzo e senza disponibilità');
            $blocked++;
        }
        $check($count > 0 && $count + $blocked === count($builds()), "{$count} PC visibili, {$blocked} sospesi, {$lines} righe verificate per stock, totale, componenti e immagini");
    };

    foreach ($files as $file) {
        if (!copy($source . '/' . $file, $work . '/' . $file) || !touch($work . '/' . $file)) throw new RuntimeException('Copia batch fallita');
    }
    // Only the private replay directory is edited. Simulate unavailable URLs for uncached assets.
    $cached = [];
    foreach (file($source . '/immagini.txt') as $line) {
        $sku = trim(explode('|', $line, 2)[0]);
        $asset = BASE_PATH . '/public/media/products/runner/' . preg_replace('/[^A-Za-z0-9._-]+/', '_', $sku) . '.jpg';
        if (is_file($asset) && filesize($asset) >= 2500 && @getimagesize($asset)) $cached[] = $line;
    }
    file_put_contents($work . '/immagini.txt', implode('', $cached));
    echo 'Immagini della lista disponibili in cache: ' . count($cached) . PHP_EOL;
    $scheduled = ['--require-fresh-full'];
    $run('pc', $scheduled, 1);
    $original = $state();
    $run('runner', ['--mode=full','--dry-run']);
    $check(!$last() && $state() === $original, 'Simulazione Runner senza scritture');
    $run('runner', ['--mode=full']);
    $full = $last();
    $stats = json_decode($full['stats_json'], true, 512, JSON_THROW_ON_ERROR);
    $check($full['status'] === 'success' && $full['mode'] === 'full' && $full['completed_at'] >= $full['started_at']
        && $full['input_count'] === $stats['coverage']['articles'] && $stats['coverage']['matched_skus'] > 0,
        'Registro full completo con date UTC e copertura');
    $n = 0;
    $withoutImages = 0;
    foreach ($db->query("SELECT p.* FROM products p WHERE p.supplier_status='active'") as $item) {
        if (CatalogSaleGuard::reason($item, $profile) !== null ||
            abs(CatalogPricing::salePrice((float)$item['supplier_cost'], $item['category'], $profile) - (float)$item['price']) >= .005) {
            throw new RuntimeException('Prezzo o stato incoerente dopo full');
        }
        if (!$item['image_url']) $withoutImages++;
        elseif (!@getimagesize(BASE_PATH . '/public' . $item['image_url'])) throw new RuntimeException('Immagine attiva non valida');
        $n++;
    }
    $check($n > 0 && $withoutImages < $n, "{$n} prodotti attivi con prezzo e stock coerenti, {$withoutImages} con icona di riserva");
    $verifyBuilds();

    $now = time();
    $eligible = CatalogJobGuard::eligible($full, $now, 7200);
    $check($eligible === ((new DateTimeImmutable('@' . $now))->setTimezone(new DateTimeZone('Europe/Rome'))->format('H:i') >= '04:15'),
        'Finestra giornaliera Europe/Rome');
    if (!$eligible) $run('pc', $scheduled, 1);
    $flags = $eligible ? $scheduled : [];
    $before = $state();
    $run('pc', [...$flags, '--dry-run']);
    $check($state() === $before, 'Simulazione PC senza scritture, incluse le policy');
    $run('pc', $flags);
    $verifyBuilds();
    $ids = $builds();
    $run('pc', $flags);
    $check($builds() === $ids, 'Seconda generazione con identità stabili');
    // Explicit rebuild discards suspended automatic plans that cannot be rebuilt from this feed.
    $liveSkus = $db->query("SELECT p.sku FROM products p JOIN pc_builds b ON b.product_id=p.id
        WHERE p.sku LIKE 'BISBUILD-%' AND {$visibility} ORDER BY p.sku")->fetchAll(PDO::FETCH_COLUMN);
    $run('pc', [...$flags, '--rebuild']);
    $check(array_keys($builds()) === $liveSkus && !array_intersect($ids, $builds()), 'Ricostruzione esplicita delle sole build automatiche disponibili');
    $verifyBuilds();

    $run('runner', ['--mode=full', '--limit=1']);
    $check($last()['status'] === 'partial', 'Import limitato registrato come parziale');
    $run('pc', $scheduled, 1);
    // Missing optional descriptions and one image transport failure are independent of stock.
    $descriptions = static fn() => $db->query("SELECT id,description FROM products WHERE supplier_key='runner' ORDER BY id")->fetchAll(PDO::FETCH_KEY_PAIR);
    $saved = $descriptions();
    unlink($work . '/descp.txt');
    $fault = [
        'articoli.txt'=>'OFFLINE-IMAGE|PN|123|Notebook|Brand|NOTEBOOK E TABLET|N|NOTEBOOK|1',
        'dispo.txt'=>'OFFLINE-IMAGE|1', 'prezzi.txt'=>'OFFLINE-IMAGE|340',
        'immagini.txt'=>'OFFLINE-IMAGE|https://fixture.invalid/photo.jpg',
    ];
    foreach ($fault as $file=>$line) file_put_contents($work . '/' . $file, "\n{$line}\n", FILE_APPEND);
    $run('runner', ['--mode=full'], 2);
    $warning = $last();
    $warnStats = json_decode($warning['stats_json'], true, 512, JSON_THROW_ON_ERROR);
    $check($warning['status'] === 'degraded' && $warnStats['errors'] === 0 && $warnStats['image_errors'] === 1
        && $warnStats['commercial_complete'] && $descriptions() === $saved && is_file($work . '/runner.log'),
        'Errore immagine segnalato senza perdere descrizioni e disponibilità');
    $check(CatalogJobGuard::eligible($warning, time(), 7200) === $eligible, 'Allarme immagini distinto dal ciclo commerciale');
    $run('pc', [...$scheduled, '--dry-run'], $eligible ? 0 : 1);
    foreach (['articoli.txt','prezzi.txt','dispo.txt'] as $file) {
        file_put_contents($work . '/' . $file, file_get_contents($source . '/' . $file));
    }

    $ram = $db->query("SELECT p.sku, i.qty, i.build_product_id FROM pc_build_items i INNER JOIN products p ON p.id=i.component_product_id
        WHERE i.component_type='ram' AND p.supplier_key='runner' ORDER BY i.qty DESC LIMIT 1")->fetch();
    $id = (int)$ram['build_product_id'];
    $blocked = preg_replace('/^' . preg_quote($ram['sku'], '/') . '\|[^\r\n]*/m', $ram['sku'] . '|' . ((int)$ram['qty'] - 1),
        file_get_contents($source . '/dispo.txt'), -1, $changes);
    $check($changes === 1, 'RAM individuata nel tracciato');
    file_put_contents($work . '/dispo.txt', $blocked);
    $run('runner', ['--mode=commercial']);
    $check(!$db->query("SELECT id FROM products p WHERE p.id={$id} AND {$visibility}")->fetchColumn()
        && $db->query("SELECT stock_qty=0 AND price IS NULL FROM products WHERE id={$id}")->fetchColumn() == 1, 'PC oscurato con RAM insufficiente');
    $run('pc', $scheduled, 1);
    file_put_contents($work . '/dispo.txt', file_get_contents($source . '/dispo.txt'));
    $previousPrice = (float)$db->query("SELECT SUM(i.qty*p.price) FROM pc_build_items i JOIN products p ON p.id=i.component_product_id
        WHERE i.build_product_id={$id}")->fetchColumn();
    $newPrices = preg_replace('/^' . preg_quote($ram['sku'], '/') . '\|[^\r\n]*/m', $ram['sku'] . '|239.12',
        file_get_contents($source . '/prezzi.txt'), -1, $changes);
    $check($changes === 1, 'Prezzo RAM individuato nel tracciato');
    file_put_contents($work . '/prezzi.txt', $newPrices);
    $run('runner', ['--mode=availability']);
    $check(abs((float)$db->query("SELECT price FROM products WHERE id={$id}")->fetchColumn() - $previousPrice) > .005,
        'Prezzo PC ricalcolato dopo variazione del costo RAM');
    $verifyBuilds();

    $before = $state();
    file_put_contents($work . '/prezzi.txt', preg_replace('/\|[^\r\n]*/m', '|errore', $newPrices));
    $run('runner', ['--mode=full'], 1);
    $check($last()['status'] === 'failed' && $state() === $before, 'Prezzi illeggibili respinti anche con tutti gli SKU presenti');
    file_put_contents($work . '/prezzi.txt', file_get_contents($source . '/prezzi.txt'));
    file_put_contents($work . '/dispo.txt', preg_replace('/^/m', 'UNMATCHED-', file_get_contents($source . '/dispo.txt')));
    $run('runner', ['--mode=full'], 1);
    $check($last()['status'] === 'failed' && $last()['error_message'] !== '' && $state() === $before, 'SKU disgiunti respinti, catalogo conservato');
    $run('pc', $scheduled, 1);
    $db->exec("UPDATE products SET supplier_stock_checked_at=UTC_TIMESTAMP()-INTERVAL 1 DAY WHERE supplier_key='runner'");
    $before = $state();
    $run('pc', ['--rebuild'], 1);
    $check($state() === $before, 'Nessuna build possibile, precedente catalogo conservato');
} finally {
    if (!preg_match('/^bisped_pc_cycle_[a-f0-9]{12}$/D', $name)) throw new RuntimeException('Database inatteso');
    $admin->exec("DROP DATABASE {$name}");
    if (is_dir($work)) {
        foreach ([...$files, 'runner.log'] as $file) if (is_file($work . '/' . $file)) unlink($work . '/' . $file);
        rmdir($work);
    }
}
