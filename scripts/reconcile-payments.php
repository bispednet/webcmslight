<?php
declare(strict_types=1);

use App\Core\Database;
use App\Services\Payments\CaptureLedger;
use App\Services\Payments\PayPalClient;

// An explicit lookup only reads the provider. The optional release command
// is local and is appropriate only after confirmed Runner fulfilment.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$action = $argv[1] ?? '';
$publicId = $argv[2] ?? '';
if (!in_array($action, ['lookup', 'release-fulfilled'], true) || !preg_match('/^[a-f0-9]{32}$/D', $publicId)) {
    fwrite(STDERR, "Uso: php scripts/reconcile-payments.php lookup|release-fulfilled ID_PUBBLICO_ORDINE\n");
    exit(2);
}
require dirname(__DIR__) . '/app/bootstrap.php';
$db = Database::connection();
$query = $db->prepare("SELECT * FROM product_payment_orders WHERE public_id=? AND payment_method='paypal'");
$query->execute([$publicId]);
$order = $query->fetch(PDO::FETCH_ASSOC);
if (!$order || !$order['paypal_order_id']) {
    fwrite(STDERR, "Ordine PayPal non trovato.\n");
    exit(1);
}
if ($action === 'release-fulfilled') {
    $query = $db->prepare("UPDATE product_payment_orders SET stock_reserved=0 WHERE id=? AND status='completed' AND stock_reserved=1");
    $query->execute([$order['id']]);
    echo $query->rowCount() ? "Impegno fornitore rilasciato.\n" : "Nessun impegno rilasciabile.\n";
    exit;
}
if (!in_array($order['status'], ['capturing', 'approved', 'reconcile'], true)) {
    fwrite(STDERR, "Questo ordine non richiede una verifica di incasso.\n");
    exit(1);
}

try {
    $response = (new PayPalClient())->lookupOrder($order['paypal_order_id']);
    $status = (new CaptureLedger($db))->record($order, $response);
    echo "Stato verificato: {$status}\n";
    exit(in_array($status, ['completed', 'cancelled'], true) ? 0 : 2);
} catch (Throwable $error) {
    fwrite(STDERR, "Riconciliazione non riuscita. Non ripetere l'incasso.\n");
    exit(1);
}
