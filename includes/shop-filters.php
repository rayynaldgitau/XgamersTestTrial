<?php
declare(strict_types=1);

/**
 * Vertical faceted filter sidebar & mobile off-canvas drawer for shop.php.
 */
$categoryTreeGroups = [
    'Games & Consoles' => ['pc-games', 'playstation-games', 'gamepads-wheels'],
    'Computers' => ['gaming-computers', 'refurbished-computers', 'monitors'],
    'PC Components' => ['graphics-cards', 'processors', 'motherboards', 'memory', 'storage', 'cases', 'power-supplies', 'cooling'],
    'Peripherals & Cables' => ['keyboards-mice', 'cables-adapters', 'accessories'],
];
?>
<aside id="shopFilterSidebar" class="shop-sidebar" aria-label="Filter products">
    <div class="d-flex d-lg-none align-items-center justify-content-between pb-3 mb-3 border-bottom">
        <h2 class="h6 fw-bold mb-0">Filter Products</h2>
        <button type="button" id="shopFilterCloseBtn" class="btn btn-outline-primary btn-sm btn-touch px-3">
            Close
        </button>
    </div>

    <div class="mb-3">
        <h2 class="filter-legend">Categories</h2>
        <a href="<?= e(build_shop_url(['q' => $searchQuery, 'sort' => $selectedSort])) ?>"
           class="filter-cat-link<?= $selectedCategory === 'all' ? ' is-active' : '' ?>"
           <?= $selectedCategory === 'all' ? 'aria-current="page"' : '' ?>>
            <span>All Products</span>
            <span class="small"><?= count(PRODUCTS) ?></span>
        </a>
        <?php foreach ($categoryTreeGroups as $groupLabel => $groupSlugs): ?>
            <?php $groupOpen = ($selectedCategory === 'all' || in_array($selectedCategory, $groupSlugs, true)); ?>
            <details class="mt-1" <?= $groupOpen ? 'open' : '' ?>>
                <summary class="filter-cat-summary"><?= e($groupLabel) ?></summary>
                <div class="ps-2 d-flex flex-column gap-1 mt-1">
                    <?php foreach ($groupSlugs as $slug): ?>
                        <?php
                        if (!isset(PRODUCT_CATEGORIES[$slug])) {
                            continue;
                        }
                        $isCatActive = ($selectedCategory === $slug);
                        $cnt = $categoryCounts[$slug] ?? 0;
                        ?>
                        <a href="<?= e(build_shop_url(['category' => $slug, 'q' => $searchQuery, 'sort' => $selectedSort])) ?>"
                           class="filter-cat-link<?= $isCatActive ? ' is-active' : '' ?>"
                           <?= $isCatActive ? 'aria-current="page"' : '' ?>>
                            <span><?= e(PRODUCT_CATEGORIES[$slug]) ?></span>
                            <span class="small"><?= $cnt ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </details>
        <?php endforeach; ?>
    </div>

    <form id="shopFilterForm" action="shop.php" method="get">
        <?php if ($selectedCategory !== 'all'): ?>
            <input type="hidden" name="category" value="<?= e($selectedCategory) ?>">
        <?php endif; ?>
        <?php if ($searchQuery !== ''): ?>
            <input type="hidden" name="q" value="<?= e($searchQuery) ?>">
        <?php endif; ?>
        <?php if ($selectedSort !== 'featured'): ?>
            <input type="hidden" name="sort" value="<?= e($selectedSort) ?>">
        <?php endif; ?>

        <div class="filter-group">
        <fieldset class="filter-fieldset">
            <legend class="filter-legend">Price Range (Ksh)</legend>
            <div class="row g-2 mb-2">
                <div class="col-6">
                    <label for="filterMinPrice" class="form-label small text-secondary mb-1">Min</label>
                    <input type="number"
                           id="filterMinPrice"
                           name="min_price"
                           class="form-control form-control-sm"
                           min="<?= $globalMinPrice ?>"
                           max="<?= $globalMaxPrice ?>"
                           step="500"
                           placeholder="<?= e((string) $globalMinPrice) ?>"
                           value="<?= $minPrice !== null ? e((string) $minPrice) : '' ?>">
                </div>
                <div class="col-6">
                    <label for="filterMaxPrice" class="form-label small text-secondary mb-1">Max</label>
                    <input type="number"
                           id="filterMaxPrice"
                           name="max_price"
                           class="form-control form-control-sm"
                           min="<?= $globalMinPrice ?>"
                           max="<?= $globalMaxPrice ?>"
                           step="500"
                           placeholder="<?= e((string) $globalMaxPrice) ?>"
                           value="<?= $maxPrice !== null ? e((string) $maxPrice) : '' ?>">
                </div>
            </div>
            <label for="filterPriceSlider" class="form-label small text-secondary mb-1">
                Max budget slider: <span id="filterPriceSliderValue"><?= e(format_ksh($maxPrice ?? $globalMaxPrice)) ?></span>
            </label>
            <input type="range"
                   id="filterPriceSlider"
                   class="form-range"
                   min="<?= $globalMinPrice ?>"
                   max="<?= $globalMaxPrice ?>"
                   step="1000"
                   value="<?= e((string) ($maxPrice ?? $globalMaxPrice)) ?>">
        </fieldset>
        </div>

        <?php if ($nicheOptions !== []): ?>
            <?php foreach ($nicheOptions as $nKey => $nMeta): ?>
                <div class="filter-group">
        <fieldset class="filter-fieldset">
                    <legend class="filter-legend"><?= e($nMeta['label']) ?></legend>
                    <?php foreach ($nMeta['values'] as $valIdx => $val): ?>
                        <?php
                        $inputId = 'niche_' . $nKey . '_' . $valIdx;
                        $checked = in_array($val, $selectedNiche[$nKey] ?? [], true);
                        ?>
                        <label class="filter-check-row" for="<?= e($inputId) ?>">
                            <input type="checkbox"
                                   id="<?= e($inputId) ?>"
                                   class="form-check-input mt-0"
                                   name="niche[<?= e($nKey) ?>][]"
                                   value="<?= e($val) ?>"
                                   <?= $checked ? 'checked' : '' ?>>
                            <span><?= e($val) ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
        </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($brandCounts !== []): ?>
            <div class="filter-group">
        <fieldset class="filter-fieldset">
                <legend class="filter-legend">Brand</legend>
                <?php ksort($brandCounts, SORT_NATURAL | SORT_FLAG_CASE); ?>
                <?php foreach ($brandCounts as $brandName => $bCount): ?>
                    <?php $brandId = 'brand_' . md5($brandName); ?>
                    <label class="filter-check-row justify-content-between" for="<?= e($brandId) ?>">
                        <span class="d-flex align-items-center gap-2">
                            <input type="checkbox"
                                   id="<?= e($brandId) ?>"
                                   class="form-check-input mt-0"
                                   name="brand[]"
                                   value="<?= e($brandName) ?>"
                                   <?= in_array($brandName, $selectedBrands, true) ? 'checked' : '' ?>>
                            <span><?= e($brandName) ?></span>
                        </span>
                        <span class="small text-secondary">(<?= $bCount ?>)</span>
                    </label>
                <?php endforeach; ?>
            </fieldset>
        </div>
        <?php endif; ?>

        <?php if ($manufacturerCounts !== []): ?>
            <div class="filter-group">
        <fieldset class="filter-fieldset">
                <legend class="filter-legend">Manufacturer</legend>
                <?php ksort($manufacturerCounts, SORT_NATURAL | SORT_FLAG_CASE); ?>
                <?php foreach ($manufacturerCounts as $mfgName => $mCount): ?>
                    <?php $mfgId = 'mfg_' . md5($mfgName); ?>
                    <label class="filter-check-row justify-content-between" for="<?= e($mfgId) ?>">
                        <span class="d-flex align-items-center gap-2">
                            <input type="checkbox"
                                   id="<?= e($mfgId) ?>"
                                   class="form-check-input mt-0"
                                   name="manufacturer[]"
                                   value="<?= e($mfgName) ?>"
                                   <?= in_array($mfgName, $selectedManufacturers, true) ? 'checked' : '' ?>>
                            <span><?= e($mfgName) ?></span>
                        </span>
                        <span class="small text-secondary">(<?= $mCount ?>)</span>
                    </label>
                <?php endforeach; ?>
            </fieldset>
        </div>
        <?php endif; ?>

        <div class="filter-group">
        <fieldset class="filter-fieldset">
            <legend class="filter-legend">Customer Rating</legend>
            <label class="filter-check-row" for="rating_4">
                <input type="radio" id="rating_4" class="form-check-input mt-0" name="rating" value="4" <?= $selectedRating === 4 ? 'checked' : '' ?>>
                <span>4 Stars &amp; Up</span>
            </label>
            <label class="filter-check-row" for="rating_3">
                <input type="radio" id="rating_3" class="form-check-input mt-0" name="rating" value="3" <?= $selectedRating === 3 ? 'checked' : '' ?>>
                <span>3 Stars &amp; Up</span>
            </label>
            <label class="filter-check-row" for="rating_0">
                <input type="radio" id="rating_0" class="form-check-input mt-0" name="rating" value="" <?= $selectedRating === 0 ? 'checked' : '' ?>>
                <span>All Ratings</span>
            </label>
        </fieldset>
        </div>

        <div class="filter-group">
        <fieldset class="filter-fieldset">
            <legend class="filter-legend">Availability</legend>
            <?php foreach (AVAILABILITY_OPTIONS as $avSlug => $avLabel): ?>
                <label class="filter-check-row" for="av_<?= e($avSlug) ?>">
                    <input type="checkbox"
                           id="av_<?= e($avSlug) ?>"
                           class="form-check-input mt-0"
                           name="availability[]"
                           value="<?= e($avSlug) ?>"
                           <?= in_array($avSlug, $selectedAvailability, true) ? 'checked' : '' ?>>
                    <span><?= e($avLabel) ?></span>
                </label>
            <?php endforeach; ?>
        </fieldset>
        </div>

        <div class="filter-group">
        <fieldset class="filter-fieldset">
            <legend class="filter-legend">Condition</legend>
            <?php foreach (CONDITION_OPTIONS as $condSlug => $condLabel): ?>
                <label class="filter-check-row" for="cond_<?= e($condSlug) ?>">
                    <input type="checkbox"
                           id="cond_<?= e($condSlug) ?>"
                           class="form-check-input mt-0"
                           name="condition[]"
                           value="<?= e($condSlug) ?>"
                           <?= in_array($condSlug, $selectedConditions, true) ? 'checked' : '' ?>>
                    <span><?= e($condLabel) ?></span>
                </label>
            <?php endforeach; ?>
        </fieldset>
        </div>

        <div class="filter-group">
        <fieldset class="filter-fieldset">
            <legend class="filter-legend">Colour</legend>
            <?php foreach (COLOR_PALETTE as $colSlug => $colMeta): ?>
                <label class="filter-check-row" for="col_<?= e($colSlug) ?>">
                    <input type="checkbox"
                           id="col_<?= e($colSlug) ?>"
                           class="form-check-input mt-0"
                           name="color[]"
                           value="<?= e($colSlug) ?>"
                           <?= in_array($colSlug, $selectedColors, true) ? 'checked' : '' ?>>
                    <span class="color-swatch-dot swatch-<?= e($colSlug) ?>" aria-hidden="true"></span>
                    <span><?= e($colMeta['label']) ?></span>
                </label>
            <?php endforeach; ?>
        </fieldset>
        </div>

        <?php if ($sizeCounts !== []): ?>
            <div class="filter-group">
        <fieldset class="filter-fieldset">
                <legend class="filter-legend">Size / Form Factor</legend>
                <?php ksort($sizeCounts, SORT_NATURAL | SORT_FLAG_CASE); ?>
                <?php foreach ($sizeCounts as $sizeName => $sCount): ?>
                    <?php $sizeId = 'size_' . md5($sizeName); ?>
                    <label class="filter-check-row justify-content-between" for="<?= e($sizeId) ?>">
                        <span class="d-flex align-items-center gap-2">
                            <input type="checkbox"
                                   id="<?= e($sizeId) ?>"
                                   class="form-check-input mt-0"
                                   name="size[]"
                                   value="<?= e($sizeName) ?>"
                                   <?= in_array($sizeName, $selectedSizes, true) ? 'checked' : '' ?>>
                            <span><?= e($sizeName) ?></span>
                        </span>
                        <span class="small text-secondary">(<?= $sCount ?>)</span>
                    </label>
                <?php endforeach; ?>
            </fieldset>
        </div>
        <?php endif; ?>

        <div class="d-grid gap-2 mt-4 pt-3 border-top">
            <button type="submit" class="btn btn-primary btn-sm btn-touch">Apply Filters</button>
            <a href="<?= e(build_shop_url(['category' => $selectedCategory])) ?>" class="btn btn-outline-primary btn-sm btn-touch">Reset Filters</a>
        </div>
    </form>
</aside>
