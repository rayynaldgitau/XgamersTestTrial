<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/data.php';

/**
 * Extract and whitelist a string-array GET parameter against allowed values.
 *
 * @param array<int, string> $allowed
 * @return array<int, string>
 */
function read_whitelisted_array(string $param, array $allowed): array
{
    $raw = $_GET[$param] ?? [];
    if (!is_array($raw)) {
        return [];
    }
    $clean = [];
    foreach ($raw as $val) {
        if (is_string($val) && in_array($val, $allowed, true) && !in_array($val, $clean, true)) {
            $clean[] = $val;
        }
    }
    return $clean;
}

// Compute global price bounds and facet option universes from PRODUCTS
$allPrices = array_column(PRODUCTS, 'price');
$globalMinPrice = $allPrices !== [] ? (int) min($allPrices) : 0;
$globalMaxPrice = $allPrices !== [] ? (int) max($allPrices) : 200000;

$allBrands = array_values(array_unique(array_filter(array_column(PRODUCTS, 'brand'))));
sort($allBrands, SORT_NATURAL | SORT_FLAG_CASE);

$allManufacturers = array_values(array_unique(array_filter(array_column(PRODUCTS, 'manufacturer'))));
sort($allManufacturers, SORT_NATURAL | SORT_FLAG_CASE);

$allSizes = array_values(array_unique(array_filter(array_column(PRODUCTS, 'size'))));
sort($allSizes, SORT_NATURAL | SORT_FLAG_CASE);

// 1. Validate & whitelist all GET parameters
$rawCategory = filter_input(INPUT_GET, 'category', FILTER_UNSAFE_RAW);
$selectedCategory = is_string($rawCategory) ? trim($rawCategory) : 'all';
if (!array_key_exists($selectedCategory, PRODUCT_CATEGORIES)) {
    $selectedCategory = 'all';
}

$rawQuery = filter_input(INPUT_GET, 'q', FILTER_UNSAFE_RAW);
$searchQuery = '';
if (is_string($rawQuery)) {
    $cleanedQuery = preg_replace('/[\x00-\x1F\x7F]/u', '', trim($rawQuery)) ?? '';
    $searchQuery = mb_substr($cleanedQuery, 0, 100);
}

$rawSort = filter_input(INPUT_GET, 'sort', FILTER_UNSAFE_RAW);
$selectedSort = is_string($rawSort) ? trim($rawSort) : 'featured';
if (!array_key_exists($selectedSort, SHOP_SORT_OPTIONS)) {
    $selectedSort = 'featured';
}

$rawMinPrice = filter_input(INPUT_GET, 'min_price', FILTER_VALIDATE_INT);
$rawMaxPrice = filter_input(INPUT_GET, 'max_price', FILTER_VALIDATE_INT);
$minPrice = ($rawMinPrice !== false && $rawMinPrice !== null)
    ? max($globalMinPrice, min($globalMaxPrice, $rawMinPrice))
    : null;
$maxPrice = ($rawMaxPrice !== false && $rawMaxPrice !== null)
    ? max($globalMinPrice, min($globalMaxPrice, $rawMaxPrice))
    : null;
if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
    [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
}

$selectedBrands = read_whitelisted_array('brand', $allBrands);
$selectedManufacturers = read_whitelisted_array('manufacturer', $allManufacturers);
$selectedAvailability = read_whitelisted_array('availability', array_keys(AVAILABILITY_OPTIONS));
$selectedConditions = read_whitelisted_array('condition', array_keys(CONDITION_OPTIONS));
$selectedColors = read_whitelisted_array('color', array_keys(COLOR_PALETTE));
$selectedSizes = read_whitelisted_array('size', $allSizes);

$rawRating = filter_input(INPUT_GET, 'rating', FILTER_VALIDATE_INT);
$selectedRating = in_array($rawRating, [3, 4], true) ? $rawRating : 0;

// Dynamic niche filters for the selected category
$activeNicheSchema = CATEGORY_NICHE_FILTERS[$selectedCategory] ?? [];
$nicheOptions = [];
foreach ($activeNicheSchema as $nicheKey => $nicheLabel) {
    $vals = [];
    foreach (PRODUCTS as $p) {
        if ($p['category'] === $selectedCategory && !empty($p['niche'][$nicheKey])) {
            $vals[] = (string) $p['niche'][$nicheKey];
        }
    }
    $vals = array_values(array_unique($vals));
    sort($vals, SORT_NATURAL | SORT_FLAG_CASE);
    if ($vals !== []) {
        $nicheOptions[$nicheKey] = ['label' => $nicheLabel, 'values' => $vals];
    }
}

$selectedNiche = [];
if (isset($_GET['niche']) && is_array($_GET['niche'])) {
    foreach ($nicheOptions as $nicheKey => $meta) {
        if (isset($_GET['niche'][$nicheKey]) && is_array($_GET['niche'][$nicheKey])) {
            foreach ($_GET['niche'][$nicheKey] as $v) {
                if (is_string($v) && in_array($v, $meta['values'], true)) {
                    $selectedNiche[$nicheKey][] = $v;
                }
            }
            if (!empty($selectedNiche[$nicheKey])) {
                $selectedNiche[$nicheKey] = array_values(array_unique($selectedNiche[$nicheKey]));
            }
        }
    }
}

// Compute category & facet counts within current category/search context
$categoryCounts = [];
$brandCounts = [];
$manufacturerCounts = [];
$sizeCounts = [];
foreach (PRODUCTS as $p) {
    $cat = $p['category'];
    $categoryCounts[$cat] = ($categoryCounts[$cat] ?? 0) + 1;
    if ($selectedCategory === 'all' || $cat === $selectedCategory) {
        $b = $p['brand'] ?? '';
        if ($b !== '') {
            $brandCounts[$b] = ($brandCounts[$b] ?? 0) + 1;
        }
        $m = $p['manufacturer'] ?? '';
        if ($m !== '') {
            $manufacturerCounts[$m] = ($manufacturerCounts[$m] ?? 0) + 1;
        }
        $s = $p['size'] ?? '';
        if ($s !== '') {
            $sizeCounts[$s] = ($sizeCounts[$s] ?? 0) + 1;
        }
    }
}

// 2. Filter products
$filteredProducts = array_values(array_filter(
    PRODUCTS,
    static function (array $p) use (
        $selectedCategory,
        $searchQuery,
        $minPrice,
        $maxPrice,
        $selectedBrands,
        $selectedManufacturers,
        $selectedRating,
        $selectedAvailability,
        $selectedConditions,
        $selectedColors,
        $selectedSizes,
        $selectedNiche
    ): bool {
        if ($selectedCategory !== 'all' && $p['category'] !== $selectedCategory) {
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
        if ($selectedBrands !== [] && !in_array($p['brand'] ?? '', $selectedBrands, true)) {
            return false;
        }
        if ($selectedManufacturers !== [] && !in_array($p['manufacturer'] ?? '', $selectedManufacturers, true)) {
            return false;
        }
        if ($selectedRating > 0 && (float) ($p['rating'] ?? 0) < $selectedRating) {
            return false;
        }
        if ($selectedAvailability !== [] && !in_array($p['availability'] ?? 'in-stock', $selectedAvailability, true)) {
            return false;
        }
        if ($selectedConditions !== [] && !in_array($p['condition_slug'] ?? 'new', $selectedConditions, true)) {
            return false;
        }
        if ($selectedColors !== [] && array_intersect($p['colors'] ?? [], $selectedColors) === []) {
            return false;
        }
        if ($selectedSizes !== [] && !in_array($p['size'] ?? '', $selectedSizes, true)) {
            return false;
        }
        foreach ($selectedNiche as $nKey => $allowedVals) {
            $pVal = (string) ($p['niche'][$nKey] ?? '');
            if (!in_array($pVal, $allowedVals, true)) {
                return false;
            }
        }
        return true;
    }
));

// 3. Sort products
usort($filteredProducts, static function (array $a, array $b) use ($selectedSort): int {
    return match ($selectedSort) {
        'price-asc' => $a['price'] <=> $b['price'],
        'price-desc' => $b['price'] <=> $a['price'],
        'rating-desc' => (($b['rating'] ?? 0) <=> ($a['rating'] ?? 0)) ?: (($b['review_count'] ?? 0) <=> ($a['review_count'] ?? 0)),
        'newest' => strcmp($b['created_at'] ?? '', $a['created_at'] ?? ''),
        'bestselling' => ($b['sales_count'] ?? 0) <=> ($a['sales_count'] ?? 0),
        'name-asc' => strcasecmp($a['name'], $b['name']),
        default => ((int) !empty($b['featured'])) <=> ((int) !empty($a['featured'])),
    };
});

// 4. Pagination
$perPage = 12;
$totalItems = count($filteredProducts);
$totalPages = max(1, (int) ceil($totalItems / $perPage));
$rawPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$currentPage = ($rawPage !== false && $rawPage !== null) ? $rawPage : 1;
$currentPage = max(1, min($currentPage, $totalPages));
$offset = ($currentPage - 1) * $perPage;
$pagedProducts = array_slice($filteredProducts, $offset, $perPage);

// Build current filter state array for URL generation & removable chips
$baseFilterState = [
    'category' => $selectedCategory,
    'q' => $searchQuery,
    'sort' => $selectedSort,
    'min_price' => $minPrice !== null ? (string) $minPrice : '',
    'max_price' => $maxPrice !== null ? (string) $maxPrice : '',
    'brand' => $selectedBrands,
    'manufacturer' => $selectedManufacturers,
    'rating' => $selectedRating > 0 ? (string) $selectedRating : '',
    'availability' => $selectedAvailability,
    'condition' => $selectedConditions,
    'color' => $selectedColors,
    'size' => $selectedSizes,
    'niche' => $selectedNiche,
];

// Build removable active filter chips
$activeChips = [];
if ($selectedCategory !== 'all') {
    $next = $baseFilterState;
    $next['category'] = 'all';
    $next['niche'] = [];
    $activeChips[] = ['label' => 'Category: ' . PRODUCT_CATEGORIES[$selectedCategory], 'href' => build_shop_url($next)];
}
if ($searchQuery !== '') {
    $next = $baseFilterState;
    $next['q'] = '';
    $activeChips[] = ['label' => 'Search: "' . $searchQuery . '"', 'href' => build_shop_url($next)];
}
if ($minPrice !== null || $maxPrice !== null) {
    $next = $baseFilterState;
    $next['min_price'] = '';
    $next['max_price'] = '';
    $rangeLabel = ($minPrice !== null ? format_ksh($minPrice) : format_ksh($globalMinPrice))
        . ' - '
        . ($maxPrice !== null ? format_ksh($maxPrice) : format_ksh($globalMaxPrice));
    $activeChips[] = ['label' => 'Price: ' . $rangeLabel, 'href' => build_shop_url($next)];
}
foreach ($selectedBrands as $b) {
    $next = $baseFilterState;
    $next['brand'] = array_values(array_diff($selectedBrands, [$b]));
    $activeChips[] = ['label' => 'Brand: ' . $b, 'href' => build_shop_url($next)];
}
foreach ($selectedManufacturers as $m) {
    $next = $baseFilterState;
    $next['manufacturer'] = array_values(array_diff($selectedManufacturers, [$m]));
    $activeChips[] = ['label' => 'Manufacturer: ' . $m, 'href' => build_shop_url($next)];
}
if ($selectedRating > 0) {
    $next = $baseFilterState;
    $next['rating'] = '';
    $activeChips[] = ['label' => $selectedRating . ' Stars & Up', 'href' => build_shop_url($next)];
}
foreach ($selectedAvailability as $av) {
    $next = $baseFilterState;
    $next['availability'] = array_values(array_diff($selectedAvailability, [$av]));
    $activeChips[] = ['label' => AVAILABILITY_OPTIONS[$av], 'href' => build_shop_url($next)];
}
foreach ($selectedConditions as $cond) {
    $next = $baseFilterState;
    $next['condition'] = array_values(array_diff($selectedConditions, [$cond]));
    $activeChips[] = ['label' => CONDITION_OPTIONS[$cond], 'href' => build_shop_url($next)];
}
foreach ($selectedColors as $col) {
    $next = $baseFilterState;
    $next['color'] = array_values(array_diff($selectedColors, [$col]));
    $activeChips[] = ['label' => 'Colour: ' . COLOR_PALETTE[$col]['label'], 'href' => build_shop_url($next)];
}
foreach ($selectedSizes as $sz) {
    $next = $baseFilterState;
    $next['size'] = array_values(array_diff($selectedSizes, [$sz]));
    $activeChips[] = ['label' => 'Size: ' . $sz, 'href' => build_shop_url($next)];
}
foreach ($selectedNiche as $nKey => $vals) {
    $nLabel = $nicheOptions[$nKey]['label'] ?? $nKey;
    foreach ($vals as $v) {
        $next = $baseFilterState;
        $next['niche'][$nKey] = array_values(array_diff($vals, [$v]));
        $activeChips[] = ['label' => $nLabel . ': ' . $v, 'href' => build_shop_url($next)];
    }
}

$categoryLabel = PRODUCT_CATEGORIES[$selectedCategory];
$pageTitle = $categoryLabel . ' | Shop - XGAMERtechnologies';
$pageDescription = 'Browse ' . $categoryLabel . ' at XGAMERtechnologies Nairobi with faceted filters, price range, brand, specs, and WhatsApp ordering.';
$activePage = 'shop';

require __DIR__ . '/includes/header.php';
?>

<section class="section-band-b py-3">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <nav aria-label="Breadcrumb" class="small mb-1">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                        <li class="breadcrumb-item"><a href="shop.php">Shop</a></li>
                        <?php if ($selectedCategory !== 'all'): ?>
                            <li class="breadcrumb-item active" aria-current="page"><?= e($categoryLabel) ?></li>
                        <?php else: ?>
                            <li class="breadcrumb-item active" aria-current="page">All Products</li>
                        <?php endif; ?>
                    </ol>
                </nav>
                <h1 class="h3 fw-bold mb-1"><?= e($categoryLabel) ?></h1>
                <p id="shopResultsCount" class="small text-secondary mb-0" aria-live="polite" aria-atomic="true">
                    <?= $totalItems ?> <?= $totalItems === 1 ? 'item' : 'items' ?> found
                    <?php if ($searchQuery !== ''): ?>
                        for &ldquo;<?= e($searchQuery) ?>&rdquo;
                    <?php endif; ?>
                </p>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <button type="button"
                        id="shopFilterOpenBtn"
                        class="btn btn-outline-primary btn-sm btn-touch d-lg-none px-3"
                        aria-controls="shopFilterSidebar"
                        aria-expanded="false">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                    </svg>
                    <span>Filters<?= $activeChips !== [] ? ' (' . count($activeChips) . ')' : '' ?></span>
                </button>

                <form action="shop.php" method="get" id="shopSortForm" class="d-flex align-items-center gap-2">
                    <?php if ($selectedCategory !== 'all'): ?>
                        <input type="hidden" name="category" value="<?= e($selectedCategory) ?>">
                    <?php endif; ?>
                    <?php if ($searchQuery !== ''): ?>
                        <input type="hidden" name="q" value="<?= e($searchQuery) ?>">
                    <?php endif; ?>
                    <?php if ($minPrice !== null): ?>
                        <input type="hidden" name="min_price" value="<?= e((string) $minPrice) ?>">
                    <?php endif; ?>
                    <?php if ($maxPrice !== null): ?>
                        <input type="hidden" name="max_price" value="<?= e((string) $maxPrice) ?>">
                    <?php endif; ?>
                    <?php foreach ($selectedBrands as $b): ?><input type="hidden" name="brand[]" value="<?= e($b) ?>"><?php endforeach; ?>
                    <?php foreach ($selectedManufacturers as $m): ?><input type="hidden" name="manufacturer[]" value="<?= e($m) ?>"><?php endforeach; ?>
                    <?php if ($selectedRating > 0): ?><input type="hidden" name="rating" value="<?= e((string) $selectedRating) ?>"><?php endif; ?>
                    <?php foreach ($selectedAvailability as $av): ?><input type="hidden" name="availability[]" value="<?= e($av) ?>"><?php endforeach; ?>
                    <?php foreach ($selectedConditions as $cond): ?><input type="hidden" name="condition[]" value="<?= e($cond) ?>"><?php endforeach; ?>
                    <?php foreach ($selectedColors as $col): ?><input type="hidden" name="color[]" value="<?= e($col) ?>"><?php endforeach; ?>
                    <?php foreach ($selectedSizes as $sz): ?><input type="hidden" name="size[]" value="<?= e($sz) ?>"><?php endforeach; ?>
                    <?php foreach ($selectedNiche as $nKey => $vals): ?>
                        <?php foreach ($vals as $v): ?>
                            <input type="hidden" name="niche[<?= e($nKey) ?>][]" value="<?= e($v) ?>">
                        <?php endforeach; ?>
                    <?php endforeach; ?>

                    <label for="shopSortSelect" class="small fw-semibold text-secondary mb-0">Sort:</label>
                    <select id="shopSortSelect" name="sort" class="xg-select">
                        <?php foreach (SHOP_SORT_OPTIONS as $sortKey => $sortLabel): ?>
                            <option value="<?= e($sortKey) ?>" <?= $selectedSort === $sortKey ? 'selected' : '' ?>>
                                <?= e($sortLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-outline-primary btn-sm btn-touch js-sort-apply-btn">Apply</button>
                </form>
            </div>
        </div>
    </div>
</section>

<section class="section-band-a py-4" aria-labelledby="catalog-heading">
    <div class="container">
        <h2 id="catalog-heading" class="visually-hidden">Product catalog and filters</h2>

        <div id="shopFilterBackdrop" class="shop-filter-backdrop" hidden></div>

        <div class="shop-layout">
            <?php require __DIR__ . '/includes/shop-filters.php'; ?>

            <div id="shopResultsPane">
                <?php if ($activeChips !== []): ?>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3" aria-label="Active filters">
                        <?php foreach ($activeChips as $chip): ?>
                            <a href="<?= e($chip['href']) ?>" class="active-filter-chip js-filter-chip">
                                <span><?= e($chip['label']) ?></span>
                                <span aria-hidden="true">&times;</span>
                                <span class="visually-hidden">Remove filter</span>
                            </a>
                        <?php endforeach; ?>
                        <a href="shop.php" class="btn btn-link btn-sm text-decoration-underline px-2 js-filter-chip">Clear all</a>
                    </div>
                <?php endif; ?>

                <?php if ($totalItems === 0): ?>
                    <div class="surface-card p-4 text-center my-2" role="status">
                        <h3 class="h5 fw-bold mb-2">No matching products found</h3>
                        <p class="text-secondary mb-3">
                            Adjust your active filters or clear all filters to browse the full Nairobi catalog.
                        </p>
                        <a href="shop.php" class="btn btn-primary btn-touch">Clear all filters</a>
                    </div>
                <?php else: ?>
                    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-3">
                        <?php foreach ($pagedProducts as $productIndex => $product): ?>
                            <?php
                            $isAboveFold = ($productIndex < 3);
                            $cardWrapperClass = 'col';
                            require __DIR__ . '/includes/product-card.php';
                            ?>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($totalPages > 1): ?>
                        <nav class="mt-4 d-flex justify-content-center" aria-label="Shop pagination">
                            <ul class="pagination mb-0 gap-1">
                                <li class="page-item<?= $currentPage <= 1 ? ' disabled' : '' ?>">
                                    <a class="page-link btn-touch"
                                       href="<?= e(build_shop_url($baseFilterState + ['page' => $currentPage - 1])) ?>"
                                       <?= $currentPage <= 1 ? 'tabindex="-1" aria-disabled="true"' : '' ?>>
                                        Previous
                                    </a>
                                </li>

                                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                    <?php $isCurrentPage = ($p === $currentPage); ?>
                                    <li class="page-item<?= $isCurrentPage ? ' active' : '' ?>">
                                        <a class="page-link btn-touch"
                                           href="<?= e(build_shop_url($baseFilterState + ['page' => $p])) ?>"
                                           <?= $isCurrentPage ? 'aria-current="page"' : '' ?>>
                                            <?= $p ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>

                                <li class="page-item<?= $currentPage >= $totalPages ? ' disabled' : '' ?>">
                                    <a class="page-link btn-touch"
                                       href="<?= e(build_shop_url($baseFilterState + ['page' => $currentPage + 1])) ?>"
                                       <?= $currentPage >= $totalPages ? 'tabindex="-1" aria-disabled="true"' : '' ?>>
                                        Next
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
