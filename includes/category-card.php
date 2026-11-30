<?php
declare(strict_types=1);

/**
 * Reusable visual category cover tile partial.
 * Expects $catSlug (string), $catLabel (string), $catMeta (array), and $catCount (int).
 */
$coverSlug = $catMeta['image'] ?? 'cat-gaming-pc';
$coverAlt = $catMeta['alt'] ?? $catLabel;
$blurb = $catMeta['blurb'] ?? '';
$isLarge = ($catMeta['featured_size'] ?? 'medium') === 'large';
$tileClass = $isLarge ? 'category-tile category-tile-large' : 'category-tile';
$sizes = $isLarge
    ? '(max-width: 991px) 100vw, 50vw'
    : '(max-width: 575px) 100vw, (max-width: 991px) 50vw, 25vw';
?>
<a href="<?= e(build_shop_url(['category' => $catSlug])) ?>" class="<?= e($tileClass) ?>">
    <?= render_image($coverSlug, $coverAlt, 'category-tile-img', false, $sizes) ?>
    <div class="category-tile-overlay">
        <span class="category-tile-count"><?= $catCount ?> <?= $catCount === 1 ? 'item' : 'items' ?></span>
        <h3 class="h5 fw-bold mb-1"><?= e($catLabel) ?></h3>
        <?php if ($blurb !== ''): ?>
            <p class="small mb-0 category-tile-blurb"><?= e($blurb) ?></p>
        <?php endif; ?>
    </div>
</a>
