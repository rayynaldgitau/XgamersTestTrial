<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/data.php';

// Validate and whitelist all GET parameters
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

// Filter products by whitelisted category and search term
$filteredProducts = array_values(array_filter(
    PRODUCTS,
    static function (array $product) use ($selectedCategory, $searchQuery): bool {
        if ($selectedCategory !== 'all' && $product['category'] !== $selectedCategory) {
            return false;
        }
        if ($searchQuery !== '') {
            $categoryName = PRODUCT_CATEGORIES[$product['category']] ?? '';
            $haystack = $product['name'] . ' ' . $product['summary'] . ' ' . $product['condition'] . ' ' . $categoryName;
            if (mb_stripos($haystack, $searchQuery) === false) {
                return false;
            }
        }
        return true;
    }
));

// Sort products using whitelisted sort key
usort($filteredProducts, static function (array $a, array $b) use ($selectedSort): int {
    return match ($selectedSort) {
        'price-asc' => $a['price'] <=> $b['price'],
        'price-desc' => $b['price'] <=> $a['price'],
        'name-asc' => strcasecmp($a['name'], $b['name']),
        default => ((int) !empty($b['featured'])) <=> ((int) !empty($a['featured'])),
    };
});

// Pagination
$perPage = 12;
$totalItems = count($filteredProducts);
$totalPages = max(1, (int) ceil($totalItems / $perPage));
$rawPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$currentPage = ($rawPage !== false && $rawPage !== null) ? $rawPage : 1;
$currentPage = max(1, min($currentPage, $totalPages));

$offset = ($currentPage - 1) * $perPage;
$pagedProducts = array_slice($filteredProducts, $offset, $perPage);

$categoryLabel = PRODUCT_CATEGORIES[$selectedCategory];
$pageTitle = $categoryLabel . ' | Shop - XGAMERtechnologies';
$pageDescription = 'Browse ' . $categoryLabel . ' at XGAMERtechnologies Nairobi. Search, filter, sort by price, and order via cart or WhatsApp.';
$activePage = 'shop';

require __DIR__ . '/includes/header.php';
?>

<section class="py-3 bg-light border-bottom">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-3">
            <div>
                <h1 class="h3 fw-bold mb-1"><?= e($categoryLabel) ?></h1>
                <p class="small text-secondary mb-0">
                    <?= $totalItems ?> <?= $totalItems === 1 ? 'item' : 'items' ?> found
                    <?php if ($searchQuery !== ''): ?>
                        for &ldquo;<?= e($searchQuery) ?>&rdquo;
                    <?php endif; ?>
                </p>
            </div>

            <form action="shop.php" method="get" class="d-flex flex-wrap align-items-center gap-2">
                <?php if ($selectedCategory !== 'all'): ?>
                    <input type="hidden" name="category" value="<?= e($selectedCategory) ?>">
                <?php endif; ?>
                <?php if ($searchQuery !== ''): ?>
                    <input type="hidden" name="q" value="<?= e($searchQuery) ?>">
                <?php endif; ?>

                <label for="shopSortSelect" class="small fw-semibold text-secondary mb-0">Sort:</label>
                <select id="shopSortSelect" name="sort" class="xg-select">
                    <?php foreach (SHOP_SORT_OPTIONS as $sortKey => $sortLabel): ?>
                        <option value="<?= e($sortKey) ?>" <?= $selectedSort === $sortKey ? 'selected' : '' ?>>
                            <?= e($sortLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-outline-primary btn-sm btn-touch">Apply</button>

                <?php if ($selectedCategory !== 'all' || $searchQuery !== '' || $selectedSort !== 'featured'): ?>
                    <a href="shop.php" class="btn btn-link btn-sm text-decoration-underline px-2">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <nav aria-label="Product categories">
            <ul class="nav nav-pills flex-wrap gap-2">
                <?php foreach (PRODUCT_CATEGORIES as $slug => $label): ?>
                    <?php $isActive = ($selectedCategory === $slug); ?>
                    <li class="nav-item">
                        <a href="<?= e(build_shop_url([
                            'category' => $slug,
                            'q' => $searchQuery,
                            'sort' => $selectedSort,
                        ])) ?>"
                           class="btn btn-sm btn-touch <?= $isActive ? 'btn-primary' : 'btn-outline-primary bg-white' ?>"
                           <?= $isActive ? 'aria-current="page"' : '' ?>>
                            <?= e($label) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </div>
</section>

<section class="py-4" aria-labelledby="catalog-heading">
    <div class="container">
        <h2 id="catalog-heading" class="visually-hidden">Product catalog</h2>

        <?php if ($totalItems === 0): ?>
            <div class="surface-card p-4 text-center my-3" role="status">
                <h3 class="h5 fw-bold mb-2">No matching products found</h3>
                <p class="text-secondary mb-3">
                    Try searching for <strong>FC 25</strong>, <strong>PS5</strong>, <strong>RTX</strong>, or <strong>SSD</strong>, or browse all products.
                </p>
                <a href="shop.php" class="btn btn-primary btn-touch">View all products</a>
            </div>
        <?php else: ?>
            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
                <?php foreach ($pagedProducts as $productIndex => $product): ?>
                    <?php
                    $isAboveFold = ($productIndex < 4);
                    require __DIR__ . '/includes/product-card.php';
                    ?>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="mt-4 d-flex justify-content-center" aria-label="Shop pagination">
                    <ul class="pagination mb-0 gap-1">
                        <li class="page-item<?= $currentPage <= 1 ? ' disabled' : '' ?>">
                            <a class="page-link btn-touch"
                               href="<?= e(build_shop_url([
                                   'category' => $selectedCategory,
                                   'q' => $searchQuery,
                                   'sort' => $selectedSort,
                                   'page' => $currentPage - 1,
                               ])) ?>"
                               <?= $currentPage <= 1 ? 'tabindex="-1" aria-disabled="true"' : '' ?>>
                                Previous
                            </a>
                        </li>

                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <?php $isCurrentPage = ($p === $currentPage); ?>
                            <li class="page-item<?= $isCurrentPage ? ' active' : '' ?>">
                                <a class="page-link btn-touch"
                                   href="<?= e(build_shop_url([
                                       'category' => $selectedCategory,
                                       'q' => $searchQuery,
                                       'sort' => $selectedSort,
                                       'page' => $p,
                                   ])) ?>"
                                   <?= $isCurrentPage ? 'aria-current="page"' : '' ?>>
                                    <?= $p ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <li class="page-item<?= $currentPage >= $totalPages ? ' disabled' : '' ?>">
                            <a class="page-link btn-touch"
                               href="<?= e(build_shop_url([
                                   'category' => $selectedCategory,
                                   'q' => $searchQuery,
                                   'sort' => $selectedSort,
                                   'page' => $currentPage + 1,
                               ])) ?>"
                               <?= $currentPage >= $totalPages ? 'tabindex="-1" aria-disabled="true"' : '' ?>>
                                Next
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
