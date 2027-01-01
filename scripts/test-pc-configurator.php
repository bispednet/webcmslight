<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
use App\Services\Catalog\PcComponentSpecExtractor;
use App\Services\Catalog\PcCompatibilityService;
use App\Services\Catalog\PcBuildPlanner;
use App\Services\Catalog\PcCommercialPolicyService;
use App\Services\Catalog\PcMemory;

if (config('app.env') !== 'local' || config('database.host') !== '127.0.0.1' || (int)config('database.port') !== 3307) throw new RuntimeException('Test solo sul database locale');
$env = json_decode(file_get_contents(BASE_PATH . '/.local/environment.json'), true, 512, JSON_THROW_ON_ERROR);
$admin = new PDO('mysql:host=127.0.0.1;port=3307;charset=utf8mb4', 'root', $env['mysql_root_password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$name = 'bisped_pc_test_' . bin2hex(random_bytes(5));
$admin->exec("CREATE DATABASE `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$db = new PDO('mysql:host=127.0.0.1;port=3307;dbname=' . $name . ';charset=utf8mb4', 'root', $env['mysql_root_password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
$passed = 0;
$check = static function (bool $ok, string $label) use (&$passed): void { if (!$ok) throw new RuntimeException('FAIL ' . $label); $passed++; echo 'OK ' . $label . PHP_EOL; };
$extractor = new PcComponentSpecExtractor($db);
$infer = static fn($name, $type, $description = '') => $extractor->infer(['name' => $name, 'category' => 'componenti', 'subcategory' => $type, 'description' => $description]);
try {
    $schema = file_get_contents(BASE_PATH . '/database/schema.sql');
    foreach (['products', 'product_features', 'pc_component_specs', 'pc_builds', 'pc_build_items'] as $table) {
        if (!preg_match('/CREATE TABLE IF NOT EXISTS ' . $table . ' \(.+?\) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;/s', $schema, $m)) throw new RuntimeException('Schema mancante ' . $table);
        $db->exec($m[0]);
    }
    $db->exec('CREATE TABLE settings(setting_key VARCHAR(100) PRIMARY KEY,setting_value TEXT)');
    $bad = $infer('KINGSTON RAM FURY IMPACTSO-DIMM DDR58GB 4800MHZ CL38', 'memorie-ram', 'Kit SODIMM con capacita fino a 64 GB.');
    $check($bad['capacity_gb'] === 8, 'SKU KF548S38IB-8: 8 GB, senza usare il massimo della famiglia');
    $check(PcMemory::metadata($bad)['ram_form_factor'] === 'SO-DIMM' && !PcMemory::metadata($bad)['desktop_ram'], 'SO-DIMM riconosciuto anche incollato al nome');
    $ssd = $infer('KINGSTON SSD NV3 500GB M.2', 'ssd-interni', 'Disponibile fino a 4 TB, diverse capacita da 500 GB a 4 TB.');
    $check($ssd['capacity_gb'] === 500, 'SSD da 500 GB non diventa 4 TB');
    foreach ([
        ['VERBATIM SSD ESTERNO SNAPBACK 512GB USB-C + MAGSAFE', 'ssd-esterni'],
        ['SSD portatile 512GB', 'ssd-interni'],
        ['SSD NVMe 1TB USB3.2', 'ssd-interni'],
        ['SSD NVMe 1TB', 'ssd-esterni'],
        ['PORTABLE SSD 2TB', 'ssd-interni'],
        ['HDD USB-C 2TB', 'hard-disk-interni'],
        ['SSD NVMe esterno 512GB', 'ssd-interni'],
        ['Docking station per SSD', 'docking-station'],
    ] as [$title, $sub]) {
        $check($infer($title, $sub, 'M.2 NVMe') === null, 'Escluso disco esterno o accessorio ' . $title);
    }
    $internal = $infer('WESTERN DIGITAL SSD BLUE INTERNO SA510 1TB M.2 SATA', 'ssd-interni');
    $check($internal['interface_type'] === 'SATA', 'Western Digital interno preservato e SATA distinto da NVMe');
    $check($infer('WD HDD INTERNO BLUE 6TB', 'hard-disk-interni', 'Disponibili anche SSD M.2 NVMe')['interface_type'] === null
        && $infer('SSD 1TB M.2', 'ssd-interni')['interface_type'] === null
        && $infer('SSD M,2 PCIe 4.0 1TB', 'ssd-interni')['interface_type'] === 'NVMe M.2',
        'Nessun falso NVMe dal solo formato M.2 o dalla descrizione di una famiglia di HDD');
    $check($infer('SAPPHIRE MB A520M-E Micro-ATX AM4 DDR4', 'mainboard')['form_factor'] === 'Micro-ATX',
        'Micro-ATX con trattino non diventa ATX');
    $check(PcComponentSpecExtractor::gpuPower('SAPPHIRE PULSE RX 9060 XT 8GB', '11350-05-20G') === [150,450]
        && PcComponentSpecExtractor::gpuPower('SAPPHIRE PULSE RX 9060 XT 16GB', '11350-03-20G') === [170,450]
        && PcComponentSpecExtractor::gpuPower('SAPPHIRE NITRO+ RX 9060 XT 16GB', '11350-01-20G') === [182,450]
        && PcComponentSpecExtractor::gpuPower('SAPPHIRE PULSE RX 9060 XT 16GB', '11350-05-20G') === null,
        'RX 9060 XT per modello, memoria e codice verificato senza confondere le varianti');
    $check(PcComponentSpecExtractor::gpuPower('GeForce RTX 5070 Ti') === [300,750]
        && PcComponentSpecExtractor::gpuPower('GeForce RTX 5070') === [250,650], 'Consumo e alimentatore distinti per Ti e versione base');
    foreach (['ITEK VENTOLA PER CASE', 'CORSAIR RS120, 120MM FAN, SINGLE PACK', 'LINK BRACCIO DA TAVOLO'] as $nameInvalid) {
        $check($infer($nameInvalid, 'cpu-dissipatori') === null, 'Escluso falso dissipatore ' . $nameInvalid);
    }
    $check($infer('COOLER MASTER DISSIPATORE SICKLEFLOW EDGE 360 ARGB', 'cpu-dissipatori', 'Tipo: Ventilatore') === null,
        'Descrizione di sola ventola prevale sulla categoria dei dissipatori');
    $check($infer('DARKFLASH DE360 AIO LIQUID CPU COOLER, 3X120MM ARGB FANS', 'cpu-dissipatori')['component_type'] === 'cooler',
        'Un AIO completo rimane selezionabile insieme alle proprie ventole');
    foreach (['INTEL CPU ULTRA 5, 225F, LGA 1851', 'INTEL CORE ULTRA 7 265KF', 'Intel Core i5-14600KF', 'AMD Ryzen 5, 8400F'] as $noGpu) {
        $check(PcComponentSpecExtractor::requiresDiscreteGpu($noGpu)
            && PcMemory::metadata($infer($noGpu, 'cpu'))['integrated_graphics'] === false, 'GPU richiesta per ' . $noGpu);
    }
    $check(PcMemory::metadata($infer('AMD CPU RYZEN 5 7400, AM5', 'cpu', 'Modello scheda grafica integrata AMD Radeon Graphics'))['integrated_graphics'] === true,
        'Ryzen 5 7400 con Radeon integrata rimane proponibile');
    $check(PcMemory::capacity('SSD NVMe 1TB', 'gamma fino a 8 TB') === 1024, 'Priorita alla capacita del singolo SKU');
    $check(PcMemory::capacity('RAM FURY DDR5', 'Capacita fino a 64 GB', true) === null, 'Capacita sconosciuta conservata se esiste solo testo promozionale');
    $kit = $infer('CORSAIR RAM DIMM DDR5 32GB (2x16GB)', 'memorie-ram');
    $check($kit['capacity_gb'] === 32 && PcMemory::metadata($kit)['ram_modules_per_unit'] === 2 && PcMemory::metadata($kit)['ram_module_capacity_gb'] === 16, 'Kit 2x16: 32 GB e due slot occupati');
    $reverse = PcMemory::ram('GEIL RAM DIMM 32GB(16GBX2) DDR5', '');
    $check($reverse['capacity_gb'] === 32 && $reverse['ram_modules_per_unit'] === 2, 'Kit con notazione inversa 16GBX2');
    $check(PcMemory::capacity('RAM DIMM 32GB (2x8GB)', '', true) === null, 'Capacita totale in conflitto con il kit: dato non confermato');
    $check(!PcMemory::ram('RAM DDR5 48GB 6000', 'Descrizione generica')['desktop_ram'], 'Formato fisico sconosciuto: esclusione prudente dal desktop');
    $check(PcMemory::ram('RAM DDR5 48GB', 'Kit di due moduli DIMM da 24 GB')['ram_modules_per_unit'] === 2, 'Quantita esplicita nella descrizione del kit');
    $check(!empty(PcMemory::ram('RAM DDR5 16GB NON-ECC DIMM', 'on-die ECC')['desktop_ram']), 'NON-ECC e on-die ECC non eliminano RAM desktop');
    $check(!empty(PcMemory::metadata($infer('RAM DIMMDDR516GB', 'memorie-ram'))['desktop_ram']), 'RAM desktop con titolo compatto');
    $check(PcMemory::motherboard('MSI AM5,2DDR5,1PCI-Ex16', '')['memory_slots'] === 2, 'Due slot da 2DDR5');
    $check(PcMemory::motherboard('MSI AM5,4DDR5,3M.2', '')['memory_slots'] === 4, 'Quattro slot da 4DDR5');
    $check(PcMemory::motherboard('SAPPHIRE AM4 DDR4', 'Dispone di due slot DDR4 per un massimo di 64 GB di RAM')['memory_slots'] === 2, 'Slot espliciti nella descrizione italiana');
    $corrected = $extractor->infer(['name' => 'MSI MB PRO H610M-E DDR5, 2DD54', 'sku' => 'PRO H610M-E', 'subcategory' => 'mainboard']);
    $check(PcMemory::metadata($corrected)['memory_slots'] === 2 && isset(PcMemory::metadata($corrected)['verified_source']), 'Refuso Runner risolto con dato documentato MSI');
    $check($corrected['form_factor'] === 'Micro-ATX', 'Formato documentato MSI H610M-E');
    $check(PcMemory::motherboard('Scheda ATX AM5', '')['memory_slots'] === null, 'Il formato ATX non viene usato per inventare gli slot');

    $add = static function (string $title, string $type, float $price, int $stock = 100, string $description = '') use ($db, $extractor): int {
        $db->prepare("INSERT INTO products(name,slug,sku,description,icon_key,category,subcategory,price,stock_status,stock_qty,featured_order) VALUES (?,?,? ,?,'desktop','componenti',?,?,'disponibile',?,1)")
            ->execute([$title, 'test-' . bin2hex(random_bytes(5)), 'TEST-' . bin2hex(random_bytes(5)), $description, $type, $price, $stock]);
        $id = (int)$db->lastInsertId();
        $spec = $extractor->infer(['name' => $title, 'description' => $description, 'category' => 'componenti', 'subcategory' => $type]);
        if ($spec) { $keys = array_keys($spec); $db->prepare('INSERT INTO pc_component_specs(product_id,' . implode(',', $keys) . ') VALUES (' . implode(',', array_fill(0, count($keys) + 1, '?')) . ')')->execute([$id, ...array_values($spec)]); }
        return $id;
    };
    $selected = [
        'cpu' => $add('AMD CPU RYZEN 5 7600 AM5 BOX', 'cpu', 100),
        'motherboard' => $add('MSI MB AM5 B650 2DDR5 ATX', 'mainboard', 50, 100, 'RAM massima supportata: 128 GB'),
        'ram' => $add('KINGSTON RAM DIMM DDR58GB 4800MHZ', 'memorie-ram', 20, 9),
        'storage' => $add('SSD NVMe M.2 1TB', 'ssd-interni', 60),
        'psu' => $add('ALIMENTATORE 650W ATX GOLD', 'alimentatori', 70),
        'case' => $add('CASE GAMING ATX MESH', 'case', 60),
    ];
    $four = $add('MSI MB AM5 B650 4DDR5 ATX', 'mainboard', 80);
    $unknown = $add('MSI MB AM5 B650 ATX', 'mainboard', 80);
    $limited = $add('MSI MB AM5 B650 4DDR5 ATX', 'mainboard', 90, 100, 'RAM massima supportata: 16 GB');
    $sodimm = $add('KINGSTON RAM IMPACTSO-DIMM DDR58GB', 'memorie-ram', 10);
    $kitId = $add('CORSAIR RAM DIMM DDR5 32GB (2x16GB)', 'memorie-ram', 100);
    $policy = new PcCommercialPolicyService($db, null);
    $reflection = new ReflectionClass($policy);
    $db->beginTransaction();
    $add('MSI MB AM5 B650 4DDR5 ATX', 'mainboard', 2000, 0);
    $snapshot = $reflection->getMethod('catalogSnapshot')->invoke($policy);
    $check($snapshot['motherboard'] === ['count'=>4,'p10'=>50.0,'p50'=>80.0,'p90'=>90.0],
        'Percentili su tutti i componenti disponibili, escluso quello esaurito');
    $check($snapshot['gpu'] === ['count'=>0], 'Categoria vuota senza prezzi inventati');
    $prompt = $reflection->getMethod('policyPrompt')->invoke($policy);
    $reserved = (int)ceil(mb_strlen($prompt, 'UTF-8') / 4) + $reflection->getConstant('POLICY_OUTPUT_TOKENS');
    $check(mb_strlen($prompt, 'UTF-8') < 9000 && $reserved < 5000 && count(array_column($snapshot, 'example')) <= 4,
        'Richiesta policy completa entro il limite dei 5000 token con massimo quattro esempi');
    $normalize = $reflection->getMethod('normalizePolicy');
    $minimal = ['summary'=>'Conferma delle soglie', 'profiles'=>[]];
    $confirmed = $normalize->invoke($policy, $minimal);
    $check($confirmed['source'] === 'llm' && count($confirmed['profiles']) === 10,
        'Risposta compatta senza variazioni conserva i dieci profili locali');
    $changed = $normalize->invoke($policy, ['summary'=>'Espansione RAM', 'profiles'=>['office-500'=>['min_ram_gb'=>16]]]);
    $check($changed['profiles']['office-500']['min_ram_gb'] === 16
        && $changed['profiles']['office-500']['allow_integrated_psu'] === true
        && $confirmed['profiles']['gaming-3000'] === $changed['profiles']['gaming-3000'],
        'Variazione mirata senza riscrivere gli altri profili o i vincoli tecnici');
    foreach ([['min_psu_watt'=>900], ['allow_integrated_psu'=>'false'], ['min_storage_gb'=>[]]] as $invalid) {
        $check($normalize->invoke($policy, ['summary'=>'Errata', 'profiles'=>['office-500'=>$invalid]]) === null,
            'Risposta incoerente ignorata per ' . array_key_first($invalid));
    }
    $review = $reflection->getMethod('reviewPrompt')->invoke($policy, ['key'=>'office-500','use'=>'office','budget'=>500], [
        'ram'=>['name'=>'DDR5 8GB', 'qty'=>2, 'price'=>40, 'capacity_gb'=>16],
        'mouse'=>['name'=>'Mouse', 'qty'=>1, 'price'=>15],
    ], 495.0, $changed);
    $payload = json_decode(explode("\n", $review, 2)[1], true, 512, JSON_THROW_ON_ERROR);
    $check($payload['rules'] === $changed['profiles']['office-500'] && !str_contains($review, 'gaming-3000')
        && $payload['parts']['ram']['qty'] === 2 && $payload['parts']['ram']['gb'] === 16
        && !isset($payload['parts']['mouse']) && $payload['extras_eur'] === 15
        && ceil(mb_strlen($review, 'UTF-8') / 4) + $reflection->getConstant('REVIEW_OUTPUT_TOKENS') < 5000,
        'Revisione del solo profilo scelto con quantità e capacità reali e costo delle periferiche');
    $db->rollBack();
    $new = static fn() => new PcCompatibilityService($db);
    $db->beginTransaction();
    $integrated = $selected;
    unset($integrated['psu']);
    $integrated['case'] = $add('CASE GAMING ATX PSU 500W', 'case', 50);
    $high = $add('MSI GEFORCE RTX 5080 16GB', 'schede-video', 1200);
    $radeon = $add('SAPPHIRE PULSE RX 9060 XT 8GB', 'schede-video', 300);
    $db->exec("UPDATE products SET sku='11350-05-20G' WHERE id={$radeon}");
    $unverified = $add('VGA senza dati di alimentazione', 'schede-video', 100);
    $db->exec("UPDATE pc_component_specs SET wattage=90 WHERE product_id={$unverified}");
    $apple = $add('APPLE MAGIC KEYBOARD TOUCH ID-ITA', 'tastiere', 190);
    $generic = $add('TASTIERA MACARON USB', 'tastiere', 45);
    $cpuF = $add('AMD RYZEN 5 8400F AM5 BOX', 'cpu', 180);
    $cpuHot = $add('AMD RYZEN 5 7600 AM5 NO FAN', 'cpu', 200);
    $service = $new();
    $rx = $service->selectionSummary($integrated + ['gpu'=>$radeon], [], false);
    $check($rx['valid'] && $rx['recommended_wattage'] === 450, 'Dati verificati RX applicati anche prima della nuova estrazione');
    $highBuild = $integrated + ['gpu'=>$high];
    $check(!$service->selectionIsValid($highBuild) && !$service->selectionIsValid($selected + ['gpu'=>$high])
        && $service->selectionIsValid(array_replace($highBuild, ['psu'=>$add('PSU ATX GOLD 850W', 'alimentatori', 90)])),
        'Soglia di 850 W applicata a PSU integrato e separato');
    $check(!$service->selectionIsValid($selected + ['gpu'=>$unverified]), 'GPU sconosciuta respinta anche con vecchie specifiche residue');
    $missingGpu = $service->selectionSummary($selected + ['gpu'=>999999999], [], false);
    $check(!$missingGpu['valid'] && !$missingGpu['stock']['available'] && $missingGpu['recommended_wattage'] === 0,
        'GPU ritirata dal listino, nessun consiglio di potenza su una distinta incompleta');
    $options = $new()->optionsForSelection($integrated);
    $check(array_column($options['gpu'], 'id') === [$radeon] && !in_array($selected['case'], array_column($options['case'], 'id'), true),
        'Solo GPU alimentabili e case con alimentatore se manca il PSU separato');
    $check(!array_intersect([$cpuF, $cpuHot], array_column($options['cpu'], 'id'))
        && !in_array($kitId, array_column($new()->optionsForSelection($integrated, ['ram'=>2])['ram'], 'id'), true),
        'Cambio CPU e RAM compatibile con grafica, dissipatore e quantità già scelti');
    $check(array_column($options['keyboard'], 'id') === [$generic] && $service->selectionIsValid($integrated + ['keyboard'=>$apple]),
        'Periferiche per Mac escluse dalle proposte, distinta esistente preservata');
    $testPc = $add('PC TEST', 'pc-configurabili', 500);
    $db->exec("INSERT INTO pc_builds(product_id,profile_key) VALUES ({$testPc},'office-500')");
    $slug = $db->query("SELECT slug FROM products WHERE id={$testPc}")->fetchColumn();
    $blocked = false;
    try { (new \App\Services\Catalog\PcQuoteService($db))->create($slug, $highBuild, [], '1430.00'); }
    catch (DomainException $e) { $blocked = str_contains($e->getMessage(), 'incompatibile'); }
    $check($blocked, 'Preventivo bloccato sul server per PSU integrato insufficiente');
    $db->rollBack();
    // Simulate older inferred rows surviving a category or title change, without running extraction.
    $db->beginTransaction();
    $disk = (int)$selected['storage'];
    $db->exec("UPDATE products SET subcategory='ssd-esterni' WHERE id={$disk}");
    $staleDisk = $new()->selectionSummary($selected);
    $check(!$staleDisk['valid'] && !in_array($disk, array_column($staleDisk['options']['storage'], 'id'), true),
        'Specifiche NVMe obsolete non riammettono né ripropongono un disco esterno');
    $db->exec("UPDATE products SET subcategory='ssd-interni',name='SSD ESTERNO USB-C' WHERE id={$disk}");
    $check(!$new()->selectionIsValid($selected), 'Un titolo USB prevale sulla categoria interna anche con specifiche obsolete');
    $db->exec("UPDATE products SET name='SSD NVMe M.2 1TB' WHERE id={$disk}");
    $db->exec("UPDATE products SET name='Intel Ultra 5, 225F' WHERE id=" . (int)$selected['cpu']);
    $check(!$new()->selectionIsValid($selected), 'CPU F senza GPU respinta anche con vecchi metadati iGPU');
    $db->exec("UPDATE products SET name='Ryzen 5 7600, AM5, NO FAN' WHERE id=" . (int)$selected['cpu']);
    $check(!$new()->selectionIsValid($selected), 'CPU NO FAN senza raffreddamento respinta');
    $cooler = $add('ITEK DISSIPATORE AD ARIA ICY-4HB SKT UNIVERSALE 180W TDP 4 HP VENTOLA 12CM', 'cpu-dissipatori', 34);
    $cooled = $selected + ['cooler'=>$cooler];
    $check($new()->selectionIsValid($cooled), 'CPU con dissipatore universale idoneo accettata');
    $db->exec("UPDATE products SET name='CORSAIR RS120, 120MM FAN, SINGLE PACK' WHERE id={$cooler}");
    $check(!$new()->selectionIsValid($cooled), 'Una ventola per case non può sostituire il dissipatore anche con vecchie specifiche');
    $db->rollBack();
    $one = $new()->selectionSummary($selected);
    $two = $new()->selectionSummary($selected, ['ram' => 2]);
    $check($one['valid'] && $two['valid'], 'Configurazione completa con uno o due moduli');
    $check($two['total'] === $one['total'] + 20.0 && $two['memory']['total_gb'] === 16, 'Due moduli: prezzo doppio RAM e 16 GB totali');
    $check($two['stock']['qty'] === 4, 'Stock per PC: floor(9 moduli / 2)');
    $check(array_column($two['memory']['choices'], 'modules') === [1, 2], 'Scheda a due slot: scelta solo uno o due banchi');
    $invalid = $new()->selectionSummary($selected, ['ram' => 4]);
    $check(!$invalid['valid'] && !$invalid['stock']['available'] && $invalid['total'] === 0.0, 'Quattro moduli su due slot: configurazione e prezzo bloccati');
    $selection4 = array_replace($selected, ['motherboard' => $four]);
    $fourSummary = $new()->selectionSummary($selection4, ['ram' => 4]);
    $check($fourSummary['valid'] && $fourSummary['memory']['total_gb'] === 32 && $fourSummary['stock']['qty'] === 2, 'Quattro moduli consentiti su quattro slot, capacita e stock corretti');
    $check(!$new()->selectionIsValid(array_replace($selected, ['motherboard' => $unknown]), ['ram' => 2]), 'Numero slot sconosciuto: espansione multipla respinta');
    $check(!$new()->selectionIsValid(array_replace($selection4, ['motherboard' => $limited]), ['ram' => 4]), 'Rispetto della capacita massima della scheda madre');
    $kitSelection = array_replace($selected, ['ram' => $kitId]);
    $kitSummary = $new()->selectionSummary($kitSelection);
    $check($kitSummary['valid'] && $kitSummary['memory']['total_gb'] === 32 && $kitSummary['memory']['modules'] === 2, 'Un kit occupa due slot e viene pagato una sola volta');
    $check(!$new()->selectionIsValid($kitSelection, ['ram' => 2]), 'Due kit da due moduli non entrano in due slot');
    $kitFour = $new()->selectionSummary(array_replace($kitSelection, ['motherboard' => $four]), ['ram' => 2]);
    $check($kitFour['valid'] && $kitFour['memory']['modules'] === 4 && $kitFour['memory']['total_gb'] === 64, 'Due kit su quattro slot: quattro moduli e 64 GB');
    $check(!$new()->selectionIsValid(array_replace($selected, ['ram' => $sodimm])), 'RAM notebook esclusa dalla configurazione desktop');
    $check(!in_array($sodimm, array_column($two['options']['ram'], 'id'), true), 'RAM notebook esclusa dalle alternative');
    $check($two['options']['ram'][0]['specs']['integrated_graphics'] === null, 'Nessuna etichetta no-iGPU sulla RAM');
    $check(!$new()->selectionIsValid($selected, ['ram' => -2]) && !$new()->selectionIsValid($selected, ['ram' => 1.5]), 'Quantita negativa e frazionaria respinte');
    $check(!$new()->selectionIsValid(array_diff_key($selected, ['case' => true])), 'Una configurazione incompleta non e valida');
    $db->exec('UPDATE products SET stock_qty=1 WHERE id=' . $selected['ram']);
    $check(!$new()->selectionIsValid($selected, ['ram' => 2]), 'Stock insufficiente per due moduli: blocco server');
    $db->exec('UPDATE products SET stock_qty=9 WHERE id=' . $selected['ram']);

    $old = $add('PC VECCHIO 64', 'pc-configurabili', 999);
    $db->exec("UPDATE products SET sku='BISBUILD-OLD' WHERE id={$old}");
    $db->exec("INSERT INTO pc_builds(product_id,profile_key,target_use,base_platform) VALUES ({$old},'old','office','amd')");
    $manual = $add('PC MANUALE', 'pc-configurabili', 999);
    $db->exec("INSERT INTO pc_builds(product_id,profile_key,target_use,base_platform) VALUES ({$manual},'manual','office','amd')");
    $stats = (new PcBuildPlanner($db, $new()))->generateDailyBuilds(false, true);
    $check($stats['created'] > 0 && $stats['removed'] === 1, 'Rigenerazione completa sostituisce le vecchie build automatiche');
    $check((int)$db->query("SELECT COUNT(*) FROM products WHERE id={$manual}")->fetchColumn() === 1, 'PC manuali preservati dalla rigenerazione');
    $previous = $add('PC DA VERIFICARE', 'pc-configurabili', 999);
    $db->exec("UPDATE products SET sku='BISBUILD-PREVIOUS' WHERE id={$previous}");
    $db->exec("INSERT INTO pc_builds(product_id,profile_key,target_use,base_platform) VALUES ({$previous},'previous','office','amd')");
    $incremental = (new PcBuildPlanner($db, $new()))->generateDailyBuilds();
    $previousRow = $db->query("SELECT stock_qty,stock_status FROM products WHERE id={$previous}")->fetch();
    $check($incremental['removed'] === 0 && $previousRow && !$previousRow['stock_qty'] && $previousRow['stock_status'] === 'sospeso',
        'Un profilo senza sostituzione conserva la scheda e sospende la distinta non valida');
    $db->exec("DELETE FROM products WHERE id={$previous}");
    $persisted = true;
    foreach ($db->query("SELECT p.id,p.name,p.price FROM products p JOIN pc_builds b ON b.product_id=p.id WHERE p.sku LIKE 'BISBUILD-%'")->fetchAll() as $build) {
        $config = $new()->configuratorForProduct((int)$build['id']);
        if (!$config['valid'] || abs((float)$build['price'] - $config['total']) > .001 || !str_ends_with($build['name'], $config['memory']['total_gb'] . 'GB')) $persisted = false;
    }
    $check($persisted, 'Build salvate: quantita, titolo, prezzo e compatibilita coerenti');
    $visibility = \App\Services\Catalog\CatalogSaleGuard::visibilitySql($db, (array)config('catalog', []));
    $check((int)$db->query("SELECT COUNT(*) FROM products WHERE sku LIKE 'BISBUILD-%' AND {$visibility}")->fetchColumn() === $stats['created'], 'Build nuove visibili solo con distinta validata');
    $probe = $db->query("SELECT id,price FROM products WHERE sku LIKE 'BISBUILD-%' LIMIT 1")->fetch();
    $db->exec('UPDATE products SET price=1 WHERE id=' . (int)$probe['id']);
    $check((int)$db->query('SELECT COUNT(*) FROM products WHERE id=' . (int)$probe['id'] . ' AND ' . $visibility)->fetchColumn() === 0, 'Vecchio prezzo PC incoerente con i componenti: esclusione immediata');
    $new()->refreshBuildProducts();
    $check((float)$db->query('SELECT price FROM products WHERE id=' . (int)$probe['id'])->fetchColumn() === (float)$probe['price'], 'Refresh commerciale ricalcola il prezzo del PC');
    $part = (int)$db->query('SELECT component_product_id FROM pc_build_items WHERE build_product_id=' . (int)$probe['id'] . ' LIMIT 1')->fetchColumn();
    $db->exec('UPDATE products SET stock_qty=0 WHERE id=' . $part);
    $check((int)$db->query('SELECT COUNT(*) FROM products WHERE id=' . (int)$probe['id'] . ' AND ' . $visibility)->fetchColumn() === 0, 'Componente esaurito: PC escluso immediatamente dal catalogo');
    $new()->refreshBuildProducts();
    $check((int)$db->query('SELECT stock_qty FROM products WHERE id=' . (int)$probe['id'])->fetchColumn() === 0, 'Refresh commerciale sospende il PC incompleto');
    $db->exec('UPDATE products SET stock_qty=100 WHERE id=' . $part);
    $new()->refreshBuildProducts();
    $db->beginTransaction();
    $db->exec('UPDATE pc_builds SET metadata_json=JSON_SET(metadata_json,\'$.selected.monitor\',999999) WHERE product_id=' . (int)$probe['id']);
    $check((int)$db->query('SELECT COUNT(*) FROM products WHERE id=' . (int)$probe['id'] . ' AND ' . $visibility)->fetchColumn() === 0,
        'Una distinta priva di una periferica salvata resta esclusa anche se il totale dei pezzi rimasti coincide');
    $new()->refreshBuildProducts();
    $check((int)$db->query('SELECT stock_qty FROM products WHERE id=' . (int)$probe['id'])->fetchColumn() === 0, 'Refresh non riattiva una distinta incompleta');
    $db->rollBack();
    $db->exec("INSERT INTO products(name,slug,description,icon_key,sku)
        SELECT 'Manuale','test-manual-conflict','','desktop',sku FROM products WHERE id=" . (int)$probe['id']);
    $conflict = false;
    try { (new PcBuildPlanner($db, $new()))->generateDailyBuilds(false, true); }
    catch (RuntimeException $error) { $conflict = str_contains($error->getMessage(), 'SKU PC'); }
    $check($conflict && $db->query("SELECT name FROM products WHERE slug='test-manual-conflict'")->fetchColumn() === 'Manuale',
        'Uno SKU PC gia assegnato a un prodotto manuale non viene sovrascritto');
    $db->exec("DELETE FROM products WHERE slug='test-manual-conflict'");
    $before = serialize($db->query('SELECT * FROM products ORDER BY id')->fetchAll());
    $db->exec("CREATE TRIGGER reject_pc_insert BEFORE INSERT ON products FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='test rollback'");
    $failed = false; try { (new PcBuildPlanner($db, $new()))->generateDailyBuilds(false, true); } catch (Throwable) { $failed = true; }
    $check($failed && $before === serialize($db->query('SELECT * FROM products ORDER BY id')->fetchAll()), 'Errore durante ricostruzione: ripristino automatico delle build precedenti');
    echo "PASS {$passed} controlli configuratore in database temporaneo\n";
} finally {
    $db = null;
    if (!preg_match('/^bisped_pc_test_[a-f0-9]{10}$/', $name)) throw new RuntimeException('Nome database inatteso');
    $admin->exec("DROP DATABASE `{$name}`");
}
