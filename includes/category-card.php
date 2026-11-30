<?php
declare(strict_types=1);

/**
 * Reusable visual category cover tile partial.
 * Expects $catSlug (string), $catLabel (string), and $catMeta (array).
 */
$coverSlug = $catMeta['image'] ?? ('assets/img/categories/' . $catSlug);
$coverAlt = $catMeta['alt'] ?? $catLabel;
$isLarge = ($catMeta['featured_size'] ?? 'medium') === 'large';
$tileClass = $isLarge ? 'category-tile category-tile-large' : 'category-tile';
$sizes = $isLarge
    ? '(max-width: 991px) 100vw, 50vw'
    : '(max-width: 575px) 100vw, (max-width: 991px) 50vw, 25vw';
$objPos = $catMeta['object_position'] ?? 'center center';
$posSlug = preg_replace('/[^a-z0-9\-]/', '-', strtolower($objPos)) ?? 'center-center';
?>
<a href="<?= e(build_shop_url(['category' => $catSlug])) ?>" class="<?= e($tileClass) ?>">
    <?= render_image($coverSlug, $coverAlt, 'category-tile-img obj-pos-' . $posSlug, false, $sizes, 1000, 625) ?>
    <div class="category-tile-overlay">
        <h3 class="h5 fw-bold mb-0"><?= e($catLabel) ?></h3>
    </div>
</a>
