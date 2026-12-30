<?php
declare(strict_types=1);

namespace App\Services\Catalog;

use PDO;

final class CatalogSaleGuard
{
    private static array $schema = [];
    private static array $buildSchema = [];

    public static function managed(array $product): bool
    {
        return !empty($product['supplier_key']) || (
            (string)($product['sku'] ?? '') !== '' && ($product['category'] ?? '') !== 'pc-custom'
            && ((int)($product['featured_order'] ?? 0) >= 100 || str_starts_with((string)($product['image_url'] ?? ''), '/media/products/runner/'))
        );
    }

    public static function hasStock(array $product): bool
    {
        return empty($product['archived_at']) && (int)($product['stock_qty'] ?? 0) > 0
            && in_array(strtolower(trim((string)($product['stock_status'] ?? ''))), ['disponibile', 'instock', 'in-stock', '1', 'true'], true);
    }

    public static function reason(array $product, array $config, ?int $now = null, ?float $amount = null): ?string
    {
        if (!empty($product['archived_at'])) return 'archived';
        if (self::managed($product) && ($product['supplier_status'] ?? '') !== 'active') return (string)($product['catalog_block_reason'] ?? '') ?: 'supplier_unverified';
        if (!self::hasStock($product)) return 'out_of_stock';
        $price = $amount ?? CatalogPricing::effectivePrice($product);
        if (!is_finite($price) || $price <= 0) return 'invalid_price';
        if (!self::managed($product)) return null;
        $now ??= time();
        $age = max(60, (int)($config['max_age_seconds'] ?? 7200));
        foreach (['supplier_stock_checked_at', 'supplier_price_checked_at'] as $field) {
            $time = empty($product[$field]) ? false : strtotime($product[$field] . ' UTC');
            if ($time === false || $time > $now + 60 || $time < $now - $age) return 'supplier_data_expired';
        }
        try { $minimum = max((float)($product['min_sell_price'] ?? 0), CatalogPricing::minimumPrice((float)($product['supplier_cost'] ?? 0), $config)); }
        catch (\InvalidArgumentException) { return 'supplier_price_unverified'; }
        return $price + 0.00001 < $minimum ? 'below_minimum_price' : null;
    }

    public static function visibilitySql(PDO $db, array $config, string $alias = '', bool $includeBuilds = true): string
    {
        if ($alias !== '' && !preg_match('/^[a-z_][a-z0-9_]*$/i', $alias)) throw new \InvalidArgumentException('Alias non valido');
        $p = $alias === '' ? '' : $alias . '.';
        $legacy = "({$p}sku IS NOT NULL AND {$p}sku <> '' AND COALESCE({$p}category,'') <> 'pc-custom' AND (COALESCE({$p}featured_order,0) >= 100 OR COALESCE({$p}image_url,'') LIKE '/media/products/runner/%'))";
        $id = spl_object_id($db);
        self::$schema[$id] ??= $db->query("SHOW COLUMNS FROM products WHERE Field IN ('archived_at','supplier_key')")->fetchAll(PDO::FETCH_COLUMN);
        $active = in_array('archived_at', self::$schema[$id], true) ? "{$p}archived_at IS NULL AND " : '';
        if (!in_array('supplier_key', self::$schema[$id], true)) return "({$active}NOT {$legacy})";
        $age = max(60, (int)($config['max_age_seconds'] ?? 7200));
        $floor = 'GREATEST(COALESCE(' . $p . 'min_sell_price,0), ' . CatalogPricing::minimumPriceSql($p . 'supplier_cost', $config) . ')';
        $supplier = "({$active}(({$p}supplier_key IS NULL AND NOT {$legacy}) OR (
            {$p}supplier_status = 'active' AND {$p}supplier_cost > 0 AND {$p}stock_qty > 0
            AND {$p}stock_status IN ('disponibile','instock','in-stock','1','true')
            AND {$p}supplier_stock_checked_at >= UTC_TIMESTAMP() - INTERVAL {$age} SECOND
            AND {$p}supplier_price_checked_at >= UTC_TIMESTAMP() - INTERVAL {$age} SECOND
            AND {$p}supplier_stock_checked_at <= UTC_TIMESTAMP() + INTERVAL 60 SECOND
            AND {$p}supplier_price_checked_at <= UTC_TIMESTAMP() + INTERVAL 60 SECOND
            AND COALESCE(NULLIF({$p}sale_price,0),{$p}price,0) >= {$floor}
        )))";
        $ordinary = "COALESCE({$p}sku,'') NOT LIKE 'BISBUILD-%'";
        // Component lookups must exclude entire PCs, including nested builds.
        if (!$includeBuilds) return "({$supplier} AND {$ordinary})";
        if (!array_key_exists($id, self::$buildSchema)) self::$buildSchema[$id] = (bool)$db->query("SHOW TABLES LIKE 'pc_build_items'")->fetch();
        if (!self::$buildSchema[$id]) return "({$supplier} AND {$ordinary})";
        $productId = $alias === '' ? 'products.id' : $p . 'id';
        $child = self::visibilitySql($db, $config, 'pc_part', false);
        $sum = "(SELECT SUM(COALESCE(NULLIF(pc_price.sale_price,0),pc_price.price,0) * pc_item.qty) FROM pc_build_items pc_item INNER JOIN products pc_price ON pc_price.id=pc_item.component_product_id WHERE pc_item.build_product_id={$productId})";
        return "({$supplier} AND ({$ordinary} OR (
            {$p}stock_qty > 0 AND {$p}price > 0
            AND EXISTS (SELECT 1 FROM pc_builds pc_build WHERE pc_build.product_id={$productId}
                AND JSON_EXTRACT(pc_build.metadata_json,'$.validation_version')=2
                AND JSON_LENGTH(pc_build.metadata_json,'$.selected') =
                    (SELECT COUNT(*) FROM pc_build_items pc_any WHERE pc_any.build_product_id=pc_build.product_id))
            AND NOT EXISTS (SELECT 1 FROM pc_build_items pc_need LEFT JOIN products pc_part ON pc_part.id=pc_need.component_product_id
                WHERE pc_need.build_product_id={$productId} AND (pc_part.id IS NULL OR NOT COALESCE({$child},0) OR pc_part.stock_qty < pc_need.qty))
            AND ABS(COALESCE(NULLIF({$p}sale_price,0),{$p}price,0) - {$sum}) < 0.005
        )))";
    }

    public static function publicProduct(array $product, array $config): array
    {
        $reason = self::reason($product, $config);
        $product['catalog_available'] = $reason === null;
        $product['catalog_sale_block_reason'] = $reason;
        if ($reason === 'out_of_stock' && (int)($product['stock_qty'] ?? 0) <= 0
            && in_array(strtolower(trim((string)($product['stock_status'] ?? ''))), ['disponibile', 'instock', 'in-stock', '1', 'true'], true)) {
            $product['stock_status'] = 'non disponibile';
        }
        if ($reason !== null && self::managed($product)) {
            $product['stock_status'] = 'non disponibile'; $product['stock_qty'] = 0;
            $product['price'] = null; $product['sale_price'] = null;
        }
        return $product;
    }
}
