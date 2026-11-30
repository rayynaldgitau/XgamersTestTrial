<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/data.php';

$pageTitle = 'XGAMERtechnologies | Promotions & Categories - Games & Computers Nairobi';
$pageDescription = 'Browse PC games, PlayStation games, custom gaming computers, Ex-UK refurbished systems, monitors, GPUs, and accessories at XGAMERtechnologies Nairobi.';
$activePage = 'home';

// New Arrivals & Best Sellers sorted from PRODUCTS
$newArrivals = array_values(array_filter(PRODUCTS, static fn(array $p): bool => !empty($p['is_new'])));
usort($newArrivals, static fn(array $a, array $b): int => strcmp($b['created_at'] ?? '', $a['created_at'] ?? ''));
$newArrivals = array_slice($newArrivals, 0, 8);

$bestSellers = array_values(array_filter(PRODUCTS, static fn(array $p): bool => !empty($p['is_bestseller'])));
usort($bestSellers, static fn(array $a, array $b): int => ($b['sales_count'] ?? 0) <=> ($a['sales_count'] ?? 0));
$bestSellers = array_slice($bestSellers, 0, 8);

$totalSlides = count(PROMO_POSTERS);

require __DIR__ . '/includes/header.php';
?>

<h1 class="visually-hidden">XGAMERtechnologies Store Promotions and Categories</h1>

<section class="section-band-a py-3 py-md-4" aria-label="Featured promotions">
    <div class="container">
        <div id="promoCarousel"
             class="promo-carousel position-relative rounded-4 overflow-hidden"
             role="region"
             aria-roledescription="carousel"
             aria-label="Store promotions">
            <div class="promo-track" id="promoTrack" aria-live="off">
                <?php foreach (PROMO_POSTERS as $slideIndex => $poster): ?>
                    <?php require __DIR__ . '/includes/poster-slide.php'; ?>
                <?php endforeach; ?>
            </div>

            <div class="promo-controls d-flex align-items-center justify-content-between gap-2 px-3 pb-3">
                <div class="d-flex align-items-center gap-2">
                    <button type="button"
                            id="promoPrevBtn"
                            class="btn promo-ctrl-btn btn-touch"
                            aria-label="Previous promotion">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m15 18-6-6 6-6"/>
                        </svg>
                    </button>
                    <button type="button"
                            id="promoNextBtn"
                            class="btn promo-ctrl-btn btn-touch"
                            aria-label="Next promotion">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m9 18 6-6-6-6"/>
                        </svg>
                    </button>
                    <button type="button"
                            id="promoPauseBtn"
                            class="btn promo-ctrl-btn btn-touch px-3"
                            aria-pressed="false"
                            aria-label="Pause promotions">
                        Pause
                    </button>
                </div>

                <div class="promo-dots d-flex align-items-center gap-2" role="tablist" aria-label="Choose a promotion">
                    <?php foreach (PROMO_POSTERS as $dotIndex => $poster): ?>
                        <button type="button"
                                class="promo-dot<?= $dotIndex === 0 ? ' is-active' : '' ?>"
                                role="tab"
                                aria-selected="<?= $dotIndex === 0 ? 'true' : 'false' ?>"
                                aria-label="Show promotion <?= $dotIndex + 1 ?>: <?= e($poster['title']) ?>"
                                data-slide-to="<?= $dotIndex ?>">
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <nav class="promo-strip-bar mt-3" aria-label="Store highlights">
            <?php foreach (PROMO_STRIP as $stripItem): ?>
                <a href="<?= e($stripItem['href']) ?>" class="promo-strip-link">
                    <?php if ($stripItem['icon'] === 'tag'): ?>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z"/><path d="M7 7h.01"/></svg>
                    <?php elseif ($stripItem['icon'] === 'truck'): ?>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></svg>
                    <?php elseif ($stripItem['icon'] === 'cpu'): ?>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M15 2v2M9 2v2M15 20v2M9 20v2M2 15h2M2 9h2M20 15h2M20 9h2"/></svg>
                    <?php else: ?>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/></svg>
                    <?php endif; ?>
                    <span><?= e($stripItem['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
</section>

<section class="section-band-b py-4 py-md-5" aria-labelledby="categories-heading">
    <div class="container">
        <div class="d-flex justify-content-between align-items-baseline gap-2 mb-3">
            <h2 id="categories-heading" class="h4 fw-bold mb-0">Shop by Category</h2>
            <a href="shop.php" class="btn btn-outline-primary btn-sm btn-touch">All products</a>
        </div>

        <div class="category-visual-grid">
            <?php foreach (CATEGORY_META as $catSlug => $catMeta): ?>
                <?php
                if (empty($catMeta['home_showcase']) || !isset(PRODUCT_CATEGORIES[$catSlug])) {
                    continue;
                }
                $catLabel = PRODUCT_CATEGORIES[$catSlug];
                require __DIR__ . '/includes/category-card.php';
                ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section-band-c py-4 py-md-5" aria-labelledby="new-arrivals-heading">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
            <h2 id="new-arrivals-heading" class="h4 fw-bold mb-0">New Arrivals</h2>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-outline-primary btn-sm btn-touch px-2 js-rail-prev" data-rail="newArrivalsRail" aria-label="Scroll New Arrivals left">&larr;</button>
                <button type="button" class="btn btn-outline-primary btn-sm btn-touch px-2 js-rail-next" data-rail="newArrivalsRail" aria-label="Scroll New Arrivals right">&rarr;</button>
                <a href="<?= e(build_shop_url(['sort' => 'newest'])) ?>" class="btn btn-outline-primary btn-sm btn-touch">View all</a>
            </div>
        </div>

        <div id="newArrivalsRail" class="product-rail" tabindex="0" aria-label="New arrivals products">
            <?php foreach ($newArrivals as $railIdx => $product): ?>
                <?php
                $isAboveFold = ($railIdx < 4);
                $cardWrapperClass = 'product-rail-item';
                require __DIR__ . '/includes/product-card.php';
                ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section-band-a py-4 py-md-5" aria-labelledby="best-sellers-heading">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
            <h2 id="best-sellers-heading" class="h4 fw-bold mb-0">Best Sellers</h2>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-outline-primary btn-sm btn-touch px-2 js-rail-prev" data-rail="bestSellersRail" aria-label="Scroll Best Sellers left">&larr;</button>
                <button type="button" class="btn btn-outline-primary btn-sm btn-touch px-2 js-rail-next" data-rail="bestSellersRail" aria-label="Scroll Best Sellers right">&rarr;</button>
                <a href="<?= e(build_shop_url(['sort' => 'bestselling'])) ?>" class="btn btn-outline-primary btn-sm btn-touch">View all</a>
            </div>
        </div>

        <div id="bestSellersRail" class="product-rail" tabindex="0" aria-label="Best sellers products">
            <?php foreach ($bestSellers as $railIdx => $product): ?>
                <?php
                $isAboveFold = ($railIdx < 4);
                $cardWrapperClass = 'product-rail-item';
                require __DIR__ . '/includes/product-card.php';
                ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section-band-b trust-strip py-4" aria-label="Store location, phone, and delivery">
    <div class="container">
        <div class="row g-3 text-center text-md-start small">
            <div class="col-md-4">
                <strong class="d-block text-dark">Nairobi Showroom</strong>
                <span class="text-secondary"><?= e(SITE_INFO['address']) ?></span>
            </div>
            <div class="col-md-4">
                <strong class="d-block text-dark">Call or WhatsApp</strong>
                <a class="footer-link" href="tel:<?= e(SITE_INFO['phone_primary']) ?>"><?= e(SITE_INFO['phone_primary']) ?></a>
                <span class="text-secondary"> &bull; <?= e(SITE_INFO['hours']) ?></span>
            </div>
            <div class="col-md-4">
                <strong class="d-block text-dark">Pickup &amp; Delivery</strong>
                <span class="text-secondary">Same-day Nairobi pickup and nationwide courier delivery</span>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
