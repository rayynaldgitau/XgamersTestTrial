<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/data.php';

$pageTitle = 'XGAMERtechnologies | PC Games, PlayStation, Gaming PCs & Accessories in Nairobi';
$pageDescription = 'Shop recent PC games, PlayStation & console games, custom gaming PCs, and accessories at Veteran House, Moi Avenue, Nairobi.';
$activePage = 'home';

require __DIR__ . '/includes/header.php';
?>

<h1 class="visually-hidden">XGAMERtechnologies Storefront — PC Games, Console Games, Gaming PCs and Accessories</h1>

<div class="container py-3 py-md-4">
    <?php foreach (HOME_SECTIONS as $sectionIndex => $section): ?>
        <?php
        $sectionProducts = array_slice(
            array_values(array_filter(
                PRODUCTS,
                static fn(array $product): bool => $product['category'] === $section['category']
            )),
            0,
            $section['limit']
        );
        $headingId = 'section-' . $section['category'];
        $isFirstSection = ($sectionIndex === 0);
        ?>
        <section class="<?= $isFirstSection ? 'mb-4 pb-2' : 'py-3 border-top' ?>" aria-labelledby="<?= e($headingId) ?>">
            <div class="d-flex justify-content-between align-items-baseline gap-2 mb-3">
                <div>
                    <h2 id="<?= e($headingId) ?>" class="h4 fw-bold mb-0"><?= e($section['title']) ?></h2>
                    <?php if (!empty($section['subtitle'])): ?>
                        <p class="small text-secondary mb-0"><?= e($section['subtitle']) ?></p>
                    <?php endif; ?>
                </div>
                <a href="<?= e(build_shop_url(['category' => $section['category']])) ?>"
                   class="btn btn-outline-primary btn-sm btn-touch flex-shrink-0"
                   aria-label="View all <?= e($section['title']) ?>">
                    View all
                </a>
            </div>

            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
                <?php foreach ($sectionProducts as $productIndex => $product): ?>
                    <?php
                    $isAboveFold = ($isFirstSection && $productIndex < 4);
                    require __DIR__ . '/includes/product-card.php';
                    ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
</div>

<section class="trust-strip border-top bg-light py-3" aria-label="Store location, phone, and delivery">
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
