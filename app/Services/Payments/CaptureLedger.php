<?php
declare(strict_types=1);

namespace App\Services\Payments;

use App\Services\Catalog\CatalogPricing;
use App\Services\Catalog\CatalogSaleGuard;
use DomainException;
use PDO;

/**
 * No provider call is made inside a database transaction. A committed claim is
 * never replayed, even if the worker dies or a PayPal response is lost.
 */
final class CaptureLedger
{
    public function __construct(private PDO $db) {}

    /** Returns false if another request has already claimed this order. */
    public function claim(array $order, array $catalog): bool
    {
        $this->db->beginTransaction();
        try {
            $product = $this->lockedProduct((int)$order['product_id']);
            if (!$product || (int)$product['is_payment_product'] !== 1 || $product['payment_method'] !== 'paypal'
                || $product['slug'] !== $order['product_slug']
                || ($order['product_sku'] !== null && $order['product_sku'] !== $product['sku'])
                || ($product['delivery_method'] !== 'both' && $product['delivery_method'] !== $order['delivery_method'])
                || CatalogSaleGuard::reason($product, $catalog) !== null
                || number_format(CatalogPricing::effectivePrice($product), 2, '.', '') !== (string)$order['amount']
                || (int)$order['quantity'] !== 1) {
                throw new DomainException('Articolo, consegna o prezzo cambiati');
            }

            // Serialize different checkouts for the last unit on the product row.
            if (self::unreservedStock($this->db, $product) < 1) {
                throw new DomainException('Disponibilità esaurita');
            }
            $statement = $this->db->prepare("UPDATE product_payment_orders SET status='capturing',stock_reserved=1
                WHERE id=? AND product_id=? AND status='created' AND paypal_order_id=? AND payment_method='paypal'");
            $statement->execute([$order['id'], $order['product_id'], $order['paypal_order_id']]);
            $claimed = $statement->rowCount() === 1;
            $this->db->commit();
            return $claimed;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public static function unreservedStock(PDO $db, array $product): int
    {
        $query = $db->prepare('SELECT COALESCE(SUM(quantity),0) FROM product_payment_orders WHERE product_id=? AND stock_reserved=1');
        $query->execute([$product['id']]);
        return max(0, (int)$product['stock_qty'] - (int)$query->fetchColumn());
    }

    private function lockedProduct(int $id): ?array
    {
        $query = $this->db->prepare('SELECT * FROM products WHERE id=? FOR UPDATE');
        $query->execute([$id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function decision(array $order, array $response): string
    {
        if (empty($response['id']) || $response['id'] !== $order['paypal_order_id']) return 'reconcile';
        $units = $response['purchase_units'] ?? [];
        if (!is_array($units) || count($units) !== 1 || ($units[0]['reference_id'] ?? null) !== $order['public_id']) return 'reconcile';
        $captures = $units[0]['payments']['captures'] ?? [];
        $status = strtoupper((string)($response['status'] ?? ''));
        if (!$captures && $status === 'VOIDED') return 'cancelled';
        if (!$captures && $status === 'APPROVED') return 'approved';
        if (!is_array($captures) || count($captures) !== 1) return 'reconcile';
        $capture = $captures[0] ?? [];
        $amount = (string)($capture['amount']['value'] ?? '');
        if (empty($capture['id']) || !preg_match('/^\d+(?:\.\d{1,2})?$/D', $amount)
            || number_format((float)$amount, 2, '.', '') !== (string)$order['amount']
            || strtoupper((string)($capture['amount']['currency_code'] ?? '')) !== strtoupper($order['currency'])
            || (!empty($order['paypal_capture_id']) && $order['paypal_capture_id'] !== $capture['id'])) {
            return 'reconcile';
        }
        $captureStatus = strtoupper((string)($capture['status'] ?? ''));
        if ($captureStatus === 'PENDING') return 'approved';
        return $status === 'COMPLETED' && $captureStatus === 'COMPLETED' && ($capture['final_capture'] ?? true) === true
            ? 'completed' : 'reconcile';
    }

    /** Also used with a read-only order lookup for operator reconciliation. */
    public function record(array $order, array $response): string
    {
        $this->db->beginTransaction();
        try {
            $product = $this->lockedProduct((int)$order['product_id']);
            $read = $this->db->prepare('SELECT * FROM product_payment_orders WHERE id=? FOR UPDATE');
            $read->execute([$order['id']]);
            $current = $read->fetch(PDO::FETCH_ASSOC);
            if (!$current) throw new \RuntimeException('Ordine locale non trovato');
            if (!in_array($current['status'], ['capturing', 'approved', 'reconcile'], true)) {
                $this->db->commit();
                return $current['status'];
            }
            $status = self::decision($current, $response);
            $reserve = (int)$current['stock_reserved'];
            if ($status === 'cancelled') $reserve = 0;
            // An unfulfilled Runner order must remain reserved after an absolute
            // stock refresh. Release it explicitly once the supplier has booked it.
            if ($status === 'completed' && $reserve && $product && !CatalogSaleGuard::managed($product)) {
                $this->db->prepare('UPDATE products SET stock_qty=IF(stock_qty>0,stock_qty-1,0) WHERE id=?')->execute([$product['id']]);
                $reserve = 0;
            }
            $captureId = $response['purchase_units'][0]['payments']['captures'][0]['id'] ?? null;
            $payer = $response['payer'] ?? [];
            $name = trim(($payer['name']['given_name'] ?? '') . ' ' . ($payer['name']['surname'] ?? ''));
            $statement = $this->db->prepare('UPDATE product_payment_orders SET status=?,stock_reserved=?,
                paypal_capture_id=COALESCE(?,paypal_capture_id),payer_email=COALESCE(?,payer_email),payer_name=COALESCE(?,payer_name),
                raw_response_json=? WHERE id=?');
            $statement->execute([
                $status, $reserve, $status === 'reconcile' ? null : $captureId, $payer['email_address'] ?? null, $name ?: null,
                json_encode($response, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $current['id'],
            ]);
            $this->db->commit();
            return $status;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function uncertain(int $orderId): void
    {
        $this->db->prepare("UPDATE product_payment_orders SET status='reconcile' WHERE id=? AND status='capturing'")
            ->execute([$orderId]);
    }
}
