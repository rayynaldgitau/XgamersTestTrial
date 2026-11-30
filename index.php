<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/data.php';

$pageTitle = 'XGAMERtechnologies | Promotions & Categories - Games & Computers Nairobi';
$pageDescription = 'Browse PC games, PlayStation games, custom gaming computers, Ex-UK refurbished systems, monitors, GPUs, and accessories at XGAMERtechnologies Nairobi.';
$activePage = 'home';

// Compute dynamic product counts per category from PRODUCTS
$categoryCounts = [];
foreach (PRODUCTS as $product) {
    $cat = $product['category'] ?? '';
    $categoryCounts[$cat] = ($categoryCounts[$cat] ?? 0) + 1;
}

$totalSlides = count(PROMO_POSTERS);

require __DIR__ . '/includes/header.php';
?>

<h1 class="visually-hidden">XGAMERtechnologies Store Promotions and Categories</h1>

<section class="py-3 py-md-4" aria-label="Featured promotions">
    <div class="container">
        <div id="promoCarousel"
             class="promo-carousel position-relative rounded-4 overflow-hidden"
             role="region"
             aria-roledescription="carousel"
             aria-label="Store promotions">
            <div class="promo-track" id="promoTrack">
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

        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 mt-2">
            <?php foreach (PROMO_TILES as $tile): ?>
                <div class="col">
                    <a href="<?= e($tile['href']) ?>" class="promo-tile surface-card h-100 d-flex flex-column justify-content-between p-3 text-decoration-none">
                        <div>
                            <h2 class="h6 fw-bold text-dark mb-1"><?= e($tile['title']) ?></h2>
                            <p class="small text-secondary mb-2"><?= e($tile['detail']) ?></p>
                        </div>
                        <span class="small fw-semibold text-primary text-decoration-underline"><?= e($tile['cta']) ?></span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="py-3 py-md-4 border-top bg-light" aria-labelledby="categories-heading">
    <div class="container">
        <div class="d-flex justify-content-between align-items-baseline gap-2 mb-3">
            <h2 id="categories-heading" class="h4 fw-bold mb-0">Shop by Category</h2>
            <a href="shop.php" class="btn btn-outline-primary btn-sm btn-touch">All products</a>
        </div>

        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
            <?php foreach (PRODUCT_CATEGORIES as $catSlug => $catLabel): ?>
                <?php
                if ($catSlug === 'all') {
                    continue;
                }
                $catMeta = CATEGORY_META[$catSlug] ?? ['icon' => 'disc', 'blurb' => ''];
                $catCount = $categoryCounts[$catSlug] ?? 0;
                require __DIR__ . '/includes/category-card.php';
                ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="trust-strip border-top bg-white py-3" aria-label="Store location, phone, and delivery">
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
