<?php
declare(strict_types=1);

namespace App\Services\Telephony;

use App\Core\Container;
use App\Core\Logger;
use App\Services\Catalog\CatalogPricing;
use App\Services\Catalog\CatalogSaleGuard;
use PDO;

final class Devices
{
    /** Exact public catalog facets. "accessori" alone also contains unrelated computer equipment. */
    private const FACETS = [
        'smartphone' => ['phones', 'smartphone'],
        'smartwatch' => ['watches', 'smartphone'],
        'custodie-e-cover' => ['accessories', 'accessori'],
        'film-protettivi-smartphone' => ['accessories', 'accessori'],
        'smartphone-accessori' => ['accessories', 'accessori'],
        'televisori-led' => ['tv', 'audio-video'],
    ];

    public function __construct(private PDO $db) {}

    /** @return array<string,array{filters:array<string,array<string,string>>,product:?array}> */
    public function selection(): array
    {
        $families = array_fill_keys(['phones','watches','accessories','tv'], ['filters'=>[], 'product'=>null]);
        try {
            $config = CatalogPricing::configuration($this->db, (array)(Container::get('config', [])['catalog'] ?? []));
            $visible = CatalogSaleGuard::visibilitySql($this->db, $config, '', false);
            $pairs = [];
            $params = [];
            foreach (self::FACETS as $sub => [, $category]) {
                $pairs[] = '(?,?)';
                array_push($params, $category, $sub);
            }
            $facets = implode(',', $pairs);
            // Keep the shop's featured order within each facet. Only public card fields leave the database.
            $stmt = $this->db->prepare("SELECT name, slug, sku, image_url, category, subcategory, price, sale_price,
                    stock_status, stock_qty, is_payment_product, payment_method, paypal_pay_later_enabled
                FROM products WHERE {$visible} AND (category, subcategory) IN ({$facets})
                  AND stock_qty > 0 AND COALESCE(NULLIF(sale_price,0),price,0) > 0
                  AND slug <> '' AND name <> ''
                ORDER BY featured_order ASC, stock_qty DESC, name ASC, id ASC");
            $stmt->execute($params);
            $candidates = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $sub = strtolower((string)$row['subcategory']);
                if (!isset(self::FACETS[$sub]) || !CatalogSaleGuard::hasStock($row) || CatalogPricing::effectivePrice($row) <= 0) continue;
                [$family, $category] = self::FACETS[$sub];
                $name = trim($row['name']);
                $slug = trim($row['slug']);
                if ($name === '' || $slug === '' || strpbrk($slug, '/\\?#') !== false || in_array($slug, ['.','..'], true)) continue;
                // The supplier also files basic handsets, tablets, fitness bands and ordinary TVs here.
                if ($family === 'phones' && preg_match('/\b(cellulare|tablet|galaxy tab|ipad)\b/i', $name)) continue;
                if ($family === 'watches' && preg_match('/\b(smart\s*band|fitness\s*band|cinturino)\b/i', $name)) continue;
                $filters = ['cat'=>$category, 'sub'=>$sub];
                if ($family === 'tv') {
                    if (stripos($name, 'smart tv') === false) continue;
                    $filters['q'] = 'Smart TV';
                }
                $families[$family]['filters'][$sub] = $filters;
                $candidates[$sub][] = $row;
            }
        } catch (\PDOException | \InvalidArgumentException $exception) {
            Logger::error('Catalogo telefonia non disponibile', ['type'=>$exception::class]);
            return $families;
        }

        $slugs = $skus = [];
        foreach ($families as $key => $family) {
            $chosen = null;
            foreach (self::FACETS as $sub => [$target]) {
                if ($target !== $key) continue;
                foreach ($candidates[$sub] ?? [] as $row) {
                    $sku = strtolower(trim((string)$row['sku']));
                    $slug = strtolower(trim($row['slug']));
                    if (isset($slugs[$slug]) || ($sku !== '' && isset($skus[$sku]))) continue;
                    $row['image_url'] = self::localImage((string)$row['image_url']);
                    if ($row['image_url'] !== '') {
                        $chosen = $row;
                        break 2;
                    }
                    $chosen ??= $row;
                }
            }
            if ($chosen !== null) {
                $families[$key]['product'] = $chosen;
                $slugs[strtolower(trim($chosen['slug']))] = true;
                $skus[strtolower(trim((string)$chosen['sku']))] = true;
            }
        }
        return $families;
    }

    private static function localImage(string $image): string
    {
        $image = trim($image);
        if (!preg_match('~^/(?:media|assets)/[a-z0-9_./+ -]+\.(?:jpe?g|png|webp|gif|avif|svg)$~iD', $image)
            || str_contains($image, '..')) return '';
        return is_file(dirname(__DIR__, 3) . '/public' . $image) ? $image : '';
    }
}
