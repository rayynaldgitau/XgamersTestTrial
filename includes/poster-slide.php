<?php
declare(strict_types=1);

/**
 * Editorial promotional slideshow slide partial.
 * Expects $poster (array) and $slideIndex (int).
 */
$isFirstSlide = ($slideIndex === 0);
$themeClass = 'promo-' . ($poster['theme'] ?? 'slide-slate');
?>
<article class="promo-slide <?= e($themeClass) ?><?= $isFirstSlide ? ' is-active' : '' ?>"
         role="group"
         aria-roledescription="slide"
         aria-label="<?= ($slideIndex + 1) ?> of <?= $totalSlides ?>: <?= e($poster['title']) ?>"
         aria-hidden="<?= $isFirstSlide ? 'false' : 'true' ?>">
    <div class="row align-items-center g-4 h-100">
        <div class="col-lg-6 order-2 order-lg-1">
            <span class="promo-editorial-badge d-inline-block mb-3"><?= e($poster['badge']) ?></span>
            <h2 class="promo-editorial-title fw-bold mb-2"><?= e($poster['title']) ?></h2>
            <p class="promo-editorial-sub mb-3"><?= e($poster['subtitle']) ?></p>
            <p class="promo-editorial-price fw-bold mb-4"><?= e($poster['price_label'] ?? '') ?></p>
            <a href="<?= e($poster['href']) ?>"
               class="btn btn-primary btn-touch px-4 poster-cta"
               tabindex="<?= $isFirstSlide ? '0' : '-1' ?>">
                <?= e($poster['cta']) ?>
            </a>
        </div>
        <div class="col-lg-6 order-1 order-lg-2 text-center">
            <div class="promo-media-frame">
                <?= render_image(
                    $poster['image'],
                    $poster['alt'],
                    'promo-product-img',
                    $isFirstSlide,
                    '(max-width: 991px) 92vw, 44vw',
                    (int) ($poster['image_width'] ?? 800),
                    (int) ($poster['image_height'] ?? 600)
                ) ?>
            </div>
        </div>
    </div>
</article>
