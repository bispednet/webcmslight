<?php
declare(strict_types=1);

use App\Services\Catalog\CatalogPricing;
use App\Services\Catalog\CatalogSaleGuard;
use App\Services\Catalog\CatalogJobGuard;
use App\Services\Payments\CaptureLedger;

require dirname(__DIR__) . '/app/Services/Catalog/CatalogPricing.php';
require dirname(__DIR__) . '/app/Services/Catalog/CatalogSaleGuard.php';
require dirname(__DIR__) . '/app/Services/Catalog/CatalogJobGuard.php';
require dirname(__DIR__) . '/app/Services/Payments/CaptureLedger.php';

$check = static function (bool $ok, string $test): void {
    if (!$ok) throw new RuntimeException("FAIL {$test}");
    echo "OK {$test}\n";
};
CatalogPricing::validateProfile([]);
$badProfile = false;
try {
    CatalogPricing::validateProfile(['low_cost_limit' => 950]);
} catch (InvalidArgumentException $error) {
    $badProfile = true;
}
$check($badProfile, 'Fascia 950–1.000 in calo bloccata');
$price = 0;
for ($cent = 1; $cent <= 200000; $cent++) {
    $next = CatalogPricing::salePrice($cent / 100, 'notebook', []);
    if ($next < $price || $next < CatalogPricing::minimumPrice($cent / 100, [])) {
        throw new RuntimeException("Profilo non monotono o sotto soglia: {$cent}");
    }
    $price = $next;
}
$check(true, '200.000 costi in ordine crescente, nessuna violazione');
$manual = ['stock_status'=>'disponibile','sku'=>'PROVA','stock_qty'=>0,'price'=>'49.90','sale_price'=>'0.00'];
$check(CatalogSaleGuard::publicProduct($manual, [])['stock_status'] === 'non disponibile', 'Nessuna disponibilità con quantità zero');
$manual['stock_qty'] = 1;
$check(CatalogSaleGuard::reason($manual, []) === null && CatalogPricing::effectivePrice($manual) === 49.90, 'Una unità e sconto nullo');
$check(CatalogSaleGuard::reason($manual + ['archived_at'=>'2026-01-01'], []) === 'archived', 'Prodotto archiviato escluso');
$now = 1700000000;
$managed = $manual + ['supplier_key'=>'runner','supplier_status'=>'active','supplier_cost'=>10,
    'supplier_stock_checked_at'=>gmdate('Y-m-d H:i:s', $now),'supplier_price_checked_at'=>gmdate('Y-m-d H:i:s', $now)];
$check(CatalogSaleGuard::reason($managed, [], $now + 7200) === null
    && CatalogSaleGuard::reason($managed, [], $now + 7201) === 'supplier_data_expired', 'Scadenza esatta dati di vendita');

$order = ['public_id'=>'REF', 'paypal_order_id'=>'ORDER', 'amount'=>'49.90', 'currency'=>'EUR'];
$capture = ['id'=>'CAPTURE', 'status'=>'COMPLETED', 'amount'=>['value'=>'49.90','currency_code'=>'EUR']];
$confirmed = ['id'=>'ORDER', 'status'=>'COMPLETED', 'purchase_units'=>[
    ['reference_id'=>'REF', 'payments'=>['captures'=>[$capture]]],
]];
$check(CaptureLedger::decision($order, $confirmed) === 'completed', 'Incasso finale coerente');
foreach ([
    ['Stato ordine in attesa', ['status'=>'APPROVED'], 'reconcile'],
    ['Cattura pendente', ['purchase_units'=>[['payments'=>['captures'=>[['status'=>'PENDING']]]]]], 'approved'],
    ['Importo errato', ['purchase_units'=>[['payments'=>['captures'=>[['amount'=>['value'=>'49.91']]]]]]], 'reconcile'],
    ['Valuta errata', ['purchase_units'=>[['payments'=>['captures'=>[['amount'=>['currency_code'=>'USD']]]]]]], 'reconcile'],
    ['Riferimento errato', ['purchase_units'=>[['reference_id'=>'OTHER']]], 'reconcile'],
    ['ID PayPal errato', ['id'=>'OTHER'], 'reconcile'],
    ['Cattura parziale', ['purchase_units'=>[['payments'=>['captures'=>[['final_capture'=>false]]]]]], 'reconcile'],
    ['Doppia cattura', ['purchase_units'=>[['payments'=>['captures'=>[1=>$capture]]]]], 'reconcile'],
] as [$test, $changes, $expected]) {
    $check(CaptureLedger::decision($order, array_replace_recursive($confirmed, $changes)) === $expected, $test);
}
$check(CaptureLedger::decision($order, []) === 'reconcile', 'Risposta incompleta');
$approved = ['id'=>'ORDER','status'=>'APPROVED','purchase_units'=>[['reference_id'=>'REF']]];
$check(CaptureLedger::decision($order, $approved) === 'approved', 'Approvazione senza incasso resta in attesa');
foreach (['2026-03-29','2026-10-25'] as $date) {
    $zone = new DateTimeZone('Europe/Rome');
    $start = (new DateTimeImmutable($date . ' 04:15', $zone))->getTimestamp();
    $job = ['mode'=>'full','status'=>'success','started_at'=>gmdate('Y-m-d H:i:s', $start),
        'completed_at'=>gmdate('Y-m-d H:i:s', $start+100), 'input_count'=>1000,
        'stats_json'=>'{"errors":0,"image_errors":0}'];
    $check(CatalogJobGuard::eligible($job, $start+1800, 7200), 'Ciclo delle 04:15 valido al cambio ora ' . $date);
    $images = ['errors'=>0, 'image_errors'=>1, 'commercial_complete'=>true, 'snapshot_utc'=>$job['started_at'],
        'coverage'=>['articles'=>1000, 'matched_skus'=>998]];
    $warning = array_replace($job, ['status'=>'degraded', 'stats_json'=>json_encode($images)]);
    $check(CatalogJobGuard::eligible($warning, $start+1800, 7200), 'Solo allarme immagini con copertura confermata ' . $date);
    foreach ([['errors'=>1], ['commercial_complete'=>false], ['coverage'=>['articles'=>1000,'matched_skus'=>400]],
        ['snapshot_utc'=>gmdate('Y-m-d H:i:s', $start-3600)]] as $fault) {
        $warning['stats_json'] = json_encode(array_replace($images, $fault));
        if (CatalogJobGuard::eligible($warning, $start+1800, 7200)) throw new RuntimeException('Ciclo commerciale incompleto accettato');
    }
    foreach ([['mode'=>'commercial'], ['status'=>'partial'], ['status'=>'degraded'], ['status'=>'failed'],
        ['input_count'=>0], ['completed_at'=>null], ['started_at'=>gmdate('Y-m-d H:i:s', $start-60)],
        ['stats_json'=>'{"errors":0,"image_errors":1}']] as $fault) {
        if (CatalogJobGuard::eligible(array_replace($job, $fault), $start+1800, 7200)) throw new RuntimeException('Cron non idoneo accettato');
    }
    $check(!CatalogJobGuard::eligible($job, $start+2701, 7200), 'Blocco cicli scaduti o incompleti ' . $date);
}
