<?php
declare(strict_types=1);

namespace App\Support;

use App\Services\Cms\ContentRepository;

/** Keep server rendering and progressive loading on the same search contract. */
final class CatalogPage
{
    private const SIZE = 30;
    private const DEFAULTS = ['cat' => 'all', 'sub' => 'all', 'q' => '', 'sort' => 'featured', 'page' => 1];

    public static function filters(array $params): array
    {
        $filters = self::DEFAULTS;
        foreach ($filters as $key => $default) {
            if (isset($params[$key]) && is_scalar($params[$key]) && trim((string)$params[$key]) !== '') {
                $filters[$key] = trim((string)$params[$key]);
            }
        }
        $filters['page'] = max(1, min(100000, (int)$filters['page']));
        $filters['q'] = mb_substr($filters['q'], 0, 160);
        if (!in_array($filters['sort'], ['featured', 'price_asc', 'price_desc', 'name_asc', 'newest'], true)) {
            $filters['sort'] = 'featured';
        }
        return $filters;
    }

    public static function search(ContentRepository $repository, array $params): array
    {
        $filters = self::filters($params);
        $offset = ($filters['page'] - 1) * self::SIZE;
        $results = $repository->searchProducts(
            $filters['cat'], $filters['sub'], $filters['q'], self::SIZE, $offset, $filters['sort']
        );
        $loaded = $offset + count($results['items']);
        return $results + ['filters' => $filters, 'loaded' => $loaded, 'hasMore' => $loaded < $results['total']];
    }

    public static function url(array $filters): string
    {
        $query = http_build_query(array_diff_assoc(self::filters($filters), self::DEFAULTS), '', '&', PHP_QUERY_RFC3986);
        return I18n::localizedUrl('/products', I18n::currentLocale()) . ($query === '' ? '' : '?' . $query);
    }
}
