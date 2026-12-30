<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Logger;
use App\Core\Response;
use App\Services\Payments\CaptureLedger;
use App\Services\Catalog\CatalogPricing;
use App\Services\Catalog\CatalogSaleGuard;
use App\Services\Catalog\RunnerCheckoutVerifier;
use App\Services\Payments\PayPalClient;
use App\Services\Security\Csrf;
use PDO;

final class PaymentController
{
    private PayPalClient $paypal;
    private PDO $db;

    public function __construct()
    {
        $this->paypal = new PayPalClient();
        $this->db = Database::connection();
    }

    public function createPayPalOrder(string $slug): void
    {
        try {
            $body = $this->jsonBody();
            if (!$this->validCsrf($body)) {
                $this->jsonWithFreshCsrf(['ok' => false, 'error' => 'csrf', 'message' => 'Sessione scaduta: ricarica la pagina e riprova.'], 419);
                return;
            }

            $product = $this->paymentProduct(rawurldecode($slug), 'paypal');
            if ($product === null) {
                $this->jsonWithFreshCsrf(['ok' => false, 'error' => 'product_not_payable', 'message' => 'Prodotto non abilitato al pagamento PayPal.'], 404);
                return;
            }

            $product = $this->checkedProduct($product, isset($body['expected_amount']) ? (string)$body['expected_amount'] : null);

            if (!$this->paypal->isConfigured()) {
                $this->jsonWithFreshCsrf(['ok' => false, 'error' => 'paypal_not_configured', 'message' => 'PayPal non configurato sul server.'], 503);
                return;
            }

            $amount = $this->amountForProduct($product);
            if ($amount === null) {
                $this->jsonWithFreshCsrf(['ok' => false, 'error' => 'invalid_amount', 'message' => 'Importo prodotto non valido.'], 422);
                return;
            }

            $deliveryMethod = $this->deliveryMethod($product, (string)($body['delivery_method'] ?? ''));
            $publicId = bin2hex(random_bytes(16));
            $stored = $this->insertLocalOrder($publicId, $product, 'paypal', $deliveryMethod, $amount, 'created', $body['request_id'] ?? null);
            if ($stored['public_id'] !== $publicId) {
                if ($stored['status'] !== 'created' || empty($stored['paypal_order_id'])) {
                    $this->jsonWithFreshCsrf(['ok' => false, 'error' => 'order_exists',
                        'message' => 'Ordine già registrato. Controlla lo stato prima di riprovare. Codice ' . $stored['public_id']], 409);
                    return;
                }
                $this->jsonWithFreshCsrf(['ok' => true, 'id' => $stored['paypal_order_id'], 'public_id' => $stored['public_id'], 'status' => 'CREATED']);
                return;
            }
            $orderId = (int)$stored['id'];

            $paypalOrder = $this->paypal->createOrder($product, $amount, $deliveryMethod, $publicId);
            $paypalOrderId = (string)($paypalOrder['id'] ?? '');
            if ($paypalOrderId === '') {
                throw new \RuntimeException('PayPal did not return an order id.');
            }

            $stmt = $this->db->prepare(
                'UPDATE product_payment_orders
                 SET paypal_order_id = :paypal_order_id, raw_response_json = :raw_response_json
                 WHERE id = :id'
            );
            $stmt->execute([
                'paypal_order_id' => $paypalOrderId,
                'raw_response_json' => json_encode($paypalOrder, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'id' => $orderId,
            ]);

            $this->jsonWithFreshCsrf([
                'ok' => true,
                'id' => $paypalOrderId,
                'public_id' => $publicId,
                'status' => $paypalOrder['status'] ?? 'CREATED',
            ]);
        } catch (\DomainException $e) {
            $this->jsonWithFreshCsrf(['ok' => false, 'error' => 'catalog_changed', 'message' => $e->getMessage() . '. Ricarica la pagina prima di procedere.'], 409);
        } catch (\Throwable $e) {
            Logger::error('PayPal order creation failed', ['error' => $e->getMessage(), 'slug' => $slug]);
            if (isset($orderId)) {
                $this->markOrderFailed((int)$orderId, $e->getMessage());
            }
            $this->jsonWithFreshCsrf([
                'ok' => false,
                'error' => 'paypal_create_failed',
                'message' => 'PayPal non ha creato l\'ordine. Contatta il negozio o riprova.',
            ], 502);
        }
    }

    public function capturePayPalOrder(string $paypalOrderId): void
    {
        $body = $this->jsonBody();
        if (!$this->validCsrf($body)) {
            $this->jsonWithFreshCsrf(['ok' => false, 'error' => 'csrf', 'message' => 'Sessione scaduta: ricarica la pagina e riprova.'], 419);
            return;
        }

        $stmt = $this->db->prepare('SELECT * FROM product_payment_orders WHERE paypal_order_id = :id LIMIT 1');
        $stmt->execute(['id' => rawurldecode($paypalOrderId)]);
        $localOrder = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$localOrder) {
            $this->jsonWithFreshCsrf(['ok' => false, 'error' => 'order_not_found', 'message' => 'Ordine locale non trovato: contatta il negozio.'], 404);
            return;
        }

        if ($localOrder['status'] !== 'created') {
            $this->captureResult($localOrder, $localOrder['status']);
            return;
        }

        $ledger = new CaptureLedger($this->db);
        $claimed = false;
        try {
            $product = $this->paymentProduct((string)$localOrder['product_slug'], 'paypal');
            if (!$product || (int)$product['id'] !== (int)$localOrder['product_id']) {
                throw new \DomainException('Prodotto non più acquistabile');
            }
            $this->checkedProduct($product, (string)$localOrder['amount'], true);
            $catalog = CatalogPricing::configuration($this->db, (array)config('catalog', []));
            $claimed = $ledger->claim($localOrder, $catalog);
            if (!$claimed) {
                $this->captureResult($localOrder, 'capturing');
                return;
            }
            $capture = $this->paypal->captureOrder((string)$localOrder['paypal_order_id']);
            $this->captureResult($localOrder, $ledger->record($localOrder, $capture));
        } catch (\Throwable $error) {
            if (!$claimed && $error instanceof \DomainException) {
                $this->jsonWithFreshCsrf(['ok' => false, 'error' => 'catalog_changed', 'message' => $error->getMessage() . '. Ricarica la pagina.'], 409);
                return;
            }
            if ($claimed) {
                try {
                    $ledger->uncertain((int)$localOrder['id']);
                } catch (\Throwable) {
                    // The durable 'capturing' state also prevents another capture after a DB outage.
                }
            }
            Logger::error('PayPal capture requires review', ['type' => get_class($error), 'local_order_id' => (int)$localOrder['id']]);
            $this->captureResult($localOrder, 'reconcile');
        }
    }

    private function captureResult(array $order, string $status): void
    {
        $completed = $status === 'completed';
        $closed = in_array($status, ['failed','cancelled'], true);
        $this->jsonWithFreshCsrf([
            'ok' => !$closed, 'status' => strtoupper($status), 'public_id' => $order['public_id'],
            'message' => $completed ? 'Pagamento completato.' : 'Incasso non confermato. Contatta il negozio prima di riprovare.',
        ], $completed ? 200 : ($closed ? 409 : 202));
    }

    public function createCryptoRequest(string $slug): void
    {
        $body = $this->jsonBody();
        if (!$this->validCsrf($body)) {
            $this->jsonWithFreshCsrf(['ok' => false, 'error' => 'csrf'], 419);
            return;
        }

        $product = $this->paymentProduct(rawurldecode($slug), 'crypto');
        if ($product === null) {
            $this->jsonWithFreshCsrf(['ok' => false, 'error' => 'product_not_payable'], 404);
            return;
        }

        try { $product = $this->checkedProduct($product, isset($body['expected_amount']) ? (string)$body['expected_amount'] : null); }
        catch (\DomainException $e) {
            $this->jsonWithFreshCsrf(['ok' => false, 'error' => 'catalog_changed', 'message' => $e->getMessage()], 409);
            return;
        }
        $amount = $this->amountForProduct($product);
        if ($amount === null) {
            $this->jsonWithFreshCsrf(['ok' => false, 'error' => 'invalid_amount'], 422);
            return;
        }

        $deliveryMethod = $this->deliveryMethod($product, (string)($body['delivery_method'] ?? ''));
        $publicId = bin2hex(random_bytes(16));
        try {
            $stored = $this->insertLocalOrder($publicId, $product, 'crypto', $deliveryMethod, $amount, 'pending_crypto', $body['request_id'] ?? null);
            $publicId = $stored['public_id'];
        } catch (\DomainException $error) {
            $this->jsonWithFreshCsrf(['ok' => false, 'error' => 'catalog_changed', 'message' => $error->getMessage()], 409);
            return;
        }

        $this->jsonWithFreshCsrf([
            'ok' => true,
            'public_id' => $publicId,
            'message' => 'Richiesta crypto registrata. Il negozio confermera wallet, rete e disponibilita prima del pagamento.',
        ]);
    }

    /**
     * @return array<string,mixed>
     */
    private function jsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }

        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }

    /**
     * @param array<string,mixed> $payload
     */
    private function jsonWithFreshCsrf(array $payload, int $status = 200): void
    {
        $payload['csrf'] = Csrf::token();
        Response::json($payload, $status);
    }

    /**
     * @param array<string,mixed> $body
     */
    private function validCsrf(array $body): bool
    {
        $token = (string)($body['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
        return Csrf::verify($token);
    }

    /**
     * @return array<string,mixed>|null
     */
    private function paymentProduct(string $slug, string $method): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM products WHERE slug=:slug LIMIT 1');
        $statement->execute(['slug' => $slug]);
        $product = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$product || !empty($product['archived_at']) || str_starts_with((string)($product['sku'] ?? ''), 'BISBUILD-')) {
            return null;
        }

        if ((int)($product['is_payment_product'] ?? 0) !== 1 || (string)($product['payment_method'] ?? 'none') !== $method) {
            return null;
        }

        return $product;
    }

    private function checkedProduct(array $product, ?string $expected = null, bool $force = false): array
    {
        $catalog = CatalogPricing::configuration($this->db, (array)config('catalog', []));
        $expected ??= $this->amountForProduct($product);
        $method = $product['payment_method'];
        $product = (new RunnerCheckoutVerifier($this->db, $catalog))->refresh((int)$product['id'], $force);
        if ((int)$product['is_payment_product'] !== 1 || $method !== $product['payment_method']) {
            throw new \DomainException('Metodo di pagamento non più disponibile');
        }
        $reason = CatalogSaleGuard::reason($product, $catalog);
        if ($reason !== null) throw new \DomainException('Disponibilita o prezzo non confermati dal fornitore');
        if ($expected === null || !is_numeric($expected) || (int)round((float)$expected * 100) !== (int)round((float)$this->amountForProduct($product) * 100)) {
            throw new \DomainException('Il prezzo e cambiato: verifica il nuovo importo');
        }
        if (!$force && CaptureLedger::unreservedStock($this->db, $product) < 1) {
            throw new \DomainException('Disponibilità esaurita');
        }
        return $product;
    }

    /**
     * @param array<string,mixed> $product
     */
    private function amountForProduct(array $product): ?string
    {
        $amount = CatalogPricing::effectivePrice($product);
        if (!is_finite($amount) || $amount <= 0) {
            return null;
        }

        return number_format((float)$amount, 2, '.', '');
    }

    /**
     * @param array<string,mixed> $product
     */
    private function deliveryMethod(array $product, string $requested): string
    {
        $configured = (string)($product['delivery_method'] ?? 'pickup');
        if ($configured === 'shipping') {
            return 'shipping';
        }
        if ($configured === 'both' && $requested === 'shipping') {
            return 'shipping';
        }

        return 'pickup';
    }

    /**
     * @param array<string,mixed> $product
     */
    private function insertLocalOrder(string $publicId, array $product, string $paymentMethod, string $deliveryMethod, string $amount, string $status, mixed $requestId): array
    {
        if ($requestId !== null && (!is_string($requestId) || !preg_match('/^[a-f0-9]{32}$/D', $requestId))) {
            throw new \DomainException('Riferimento richiesta non valido');
        }
        $requestKey = hash('sha256', session_id() . ':' . ($requestId ?? $publicId));
        $currency = strtoupper((string)config('paypal.currency', 'EUR'));
        $stmt = $this->db->prepare(
            'INSERT INTO product_payment_orders
                (public_id, product_id, product_id_snapshot, product_sku, product_name, product_slug, payment_method, delivery_method, status, currency, amount, request_key)
             VALUES
                (:public_id, :product_id, :id_snapshot, :sku, :product_name, :product_slug, :payment_method, :delivery_method, :status, :currency, :amount, :request_key)
             ON DUPLICATE KEY UPDATE id=id'
        );
        $stmt->execute([
            'public_id' => $publicId,
            'product_id' => (int)$product['id'],
            'id_snapshot' => (int)$product['id'],
            'sku' => $product['sku'] ?? null,
            'request_key' => $requestKey,
            'product_name' => (string)$product['name'],
            'product_slug' => (string)$product['slug'],
            'payment_method' => $paymentMethod,
            'delivery_method' => $deliveryMethod,
            'status' => $status,
            'currency' => $currency,
            'amount' => $amount,
        ]);

        $read = $this->db->prepare('SELECT * FROM product_payment_orders WHERE request_key=?');
        $read->execute([$requestKey]);
        $order = $read->fetch(PDO::FETCH_ASSOC);
        if (!$order || (int)$order['product_id'] !== (int)$product['id'] || $order['currency'] !== $currency
            || $order['payment_method'] !== $paymentMethod || $order['delivery_method'] !== $deliveryMethod
            || $order['amount'] !== $amount) {
            throw new \DomainException('La richiesta precedente usa condizioni diverse');
        }
        return $order;
    }

    private function markOrderFailed(int $orderId, string $reason): void
    {
        try {
            $stmt = $this->db->prepare(
                "UPDATE product_payment_orders SET status = :status, raw_response_json = :raw_response_json
                    WHERE id = :id AND status='created' AND paypal_order_id IS NULL"
            );
            $stmt->execute([
                'status' => 'failed',
                'raw_response_json' => json_encode(['error' => mb_substr($reason, 0, 500)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'id' => $orderId,
            ]);
        } catch (\Throwable $e) {
            Logger::error('Unable to mark payment order as failed', ['error' => $e->getMessage(), 'order_id' => $orderId]);
        }
    }
}
