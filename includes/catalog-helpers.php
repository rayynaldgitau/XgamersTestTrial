<?php
declare(strict_types=1);

/**
 * Shared catalog filtering, sorting, and facet extraction helpers
 * used by both shop.php and pc-builder.php.
 */

/**
 * Extract unique sorted niche filter options for a given category.
 *
 * @param array<int, array<string, mixed>> $products
 * @return array<string, array{label: string, values: array<int, string>}>
 */
function get_category_niche_options(array $products, string $category): array
{
    $schema = CATEGORY_NICHE_FILTERS[$category] ?? [];
    $options = [];
    foreach ($schema as $nicheKey => $nicheLabel) {
        $vals = [];
        foreach ($products as $p) {
            if ($p['category'] === $category && !empty($p['niche'][$nicheKey])) {
                $vals[] = (string) $p['niche'][$nicheKey];
            }
        }
        $vals = array_values(array_unique($vals));
        sort($vals, SORT_NATURAL | SORT_FLAG_CASE);
        if ($vals !== []) {
            $options[$nicheKey] = ['label' => $nicheLabel, 'values' => $vals];
        }
    }
    return $options;
}

/**
 * Filter products using standard Shop criteria.
 *
 * @param array<int, array<string, mixed>> $products
 * @param array<string, mixed> $criteria
 * @return array<int, array<string, mixed>>
 */
function filter_products(array $products, array $criteria): array
{
    $category = $criteria['category'] ?? 'all';
    $categories = $criteria['categories'] ?? null;
    $searchQuery = $criteria['q'] ?? '';
    $minPrice = $criteria['min_price'] ?? null;
    $maxPrice = $criteria['max_price'] ?? null;
    $brands = $criteria['brands'] ?? [];
    $manufacturers = $criteria['manufacturers'] ?? [];
    $minRating = (int) ($criteria['rating'] ?? 0);
    $availability = $criteria['availability'] ?? [];
    $conditions = $criteria['conditions'] ?? [];
    $colors = $criteria['colors'] ?? [];
    $sizes = $criteria['sizes'] ?? [];
    $niche = $criteria['niche'] ?? [];

    return array_values(array_filter(
        $products,
        static function (array $p) use (
            $category,
            $categories,
            $searchQuery,
            $minPrice,
            $maxPrice,
            $brands,
            $manufacturers,
            $minRating,
            $availability,
            $conditions,
            $colors,
            $sizes,
            $niche
        ): bool {
            if (is_array($categories) && $categories !== []) {
                if (!in_array($p['category'], $categories, true)) {
                    return false;
                }
            } elseif ($category !== 'all' && $p['category'] !== $category) {
                return false;
            }
            if ($searchQuery !== '') {
                $catName = PRODUCT_CATEGORIES[$p['category']] ?? '';
                $haystack = $p['name'] . ' ' . $p['summary'] . ' ' . ($p['brand'] ?? '') . ' ' . ($p['manufacturer'] ?? '') . ' ' . $catName;
                if (mb_stripos($haystack, $searchQuery) === false) {
                    return false;
                }
            }
            if ($minPrice !== null && $p['price'] < $minPrice) {
                return false;
            }
            if ($maxPrice !== null && $p['price'] > $maxPrice) {
                return false;
            }
            if ($brands !== [] && !in_array($p['brand'] ?? '', $brands, true)) {
                return false;
            }
            if ($manufacturers !== [] && !in_array($p['manufacturer'] ?? '', $manufacturers, true)) {
                return false;
            }
            if ($minRating > 0 && (float) ($p['rating'] ?? 0) < $minRating) {
                return false;
            }
            if ($availability !== [] && !in_array($p['availability'] ?? 'in-stock', $availability, true)) {
                return false;
            }
            if ($conditions !== [] && !in_array($p['condition_slug'] ?? 'new', $conditions, true)) {
                return false;
            }
            if ($colors !== [] && array_intersect($p['colors'] ?? [], $colors) === []) {
                return false;
            }
            if ($sizes !== [] && !in_array($p['size'] ?? '', $sizes, true)) {
                return false;
            }
            foreach ($niche as $nKey => $allowedVals) {
                $pVal = (string) ($p['niche'][$nKey] ?? '');
                if (!in_array($pVal, $allowedVals, true)) {
                    return false;
                }
            }
            return true;
        }
    ));
}

/**
 * Sort products in-place using Shop sort keys.
 *
 * @param array<int, array<string, mixed>> $products
 * @return array<int, array<string, mixed>>
 */
function sort_products(array $products, string $sortKey): array
{
    usort($products, static function (array $a, array $b) use ($sortKey): int {
        return match ($sortKey) {
            'price-asc' => $a['price'] <=> $b['price'],
            'price-desc' => $b['price'] <=> $a['price'],
            'rating-desc' => (($b['rating'] ?? 0) <=> ($a['rating'] ?? 0)) ?: (($b['review_count'] ?? 0) <=> ($a['review_count'] ?? 0)),
            'newest' => strcmp($b['created_at'] ?? '', $a['created_at'] ?? ''),
            'bestselling' => ($b['sales_count'] ?? 0) <=> ($a['sales_count'] ?? 0),
            'name-asc' => strcasecmp($a['name'], $b['name']),
            default => ((int) !empty($b['featured'])) <=> ((int) !empty($a['featured'])),
        };
    });
    return $products;
}
