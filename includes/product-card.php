<?php
declare(strict_types=1);

/**
 * Reusable product card partial.
 * Expects $product (array), optional $isAboveFold (bool), optional $cardWrapperClass (string).
 */
$isAboveFold = $isAboveFold ?? false;
$cardWrapperClass = $cardWrapperClass ?? 'col';
$availability = $product['availability'] ?? 'in-stock';
$isOutOfStock = ($availability === 'out-of-stock');
$isPreOrder = ($availability === 'pre-order');
$isLowStock = ($product['stock'] ?? '') === 'Low Stock';
$stockBadgeClass = $isOutOfStock
    ? 'badge-stock-out'
    : (($isLowStock || $isPreOrder) ? 'badge-condition-refurb' : 'badge-condition-new');

$productUrl = 'product.php?id=' . rawurlencode($product['id']);
$waMessage = sprintf(
    'Hello XGAMERtechnologies, I would like to order: %s (%s).',
    $product['name'],
    format_ksh($product['price'])
);
?>
<div class="<?= e($cardWrapperClass) ?>">
    <article class="surface-card product-card h-100 d-flex flex-column">
        <a href="<?= e($productUrl) ?>" class="product-thumb-wrap d-block">
            <?= render_image(
                $product['image'],
                $product['alt'],
                'product-thumb',
                $isAboveFold,
                '(max-width: 575px) 50vw, (max-width: 991px) 33vw, 25vw',
                (int) ($product['image_width'] ?? 800),
                (int) ($product['image_height'] ?? 600)
            ) ?>
        </a>
        <div class="p-3 d-flex flex-column flex-grow-1">
            <div class="d-flex flex-wrap align-items-center gap-1 mb-2">
                <span class="badge rounded-pill <?= e($stockBadgeClass) ?>">
                    <?= e($product['stock']) ?>
                </span>
                <?php if (!empty($product['is_new'])): ?>
                    <span class="badge rounded-pill badge-tag-new">New</span>
                <?php endif; ?>
                <?php if (!empty($product['is_bestseller'])): ?>
                    <span class="badge rounded-pill badge-tag-best">Best Seller</span>
                <?php endif; ?>
                <?php if (($product['condition_slug'] ?? 'new') !== 'new'): ?>
                    <span class="badge rounded-pill badge-condition-refurb">
                        <?= e($product['condition']) ?>
                    </span>
                <?php endif; ?>
            </div>
            <p class="small text-secondary mb-1"><?= e($product['brand'] ?? '') ?></p>
            <h3 class="h6 fw-bold mb-1 product-card-title">
                <a href="<?= e($productUrl) ?>" class="product-card-link"><?= e($product['name']) ?></a>
            </h3>
            <p class="small text-secondary mb-2" aria-label="Rated <?= e((string) ($product['rating'] ?? 4.5)) ?> out of 5">
                &#9733; <?= e(number_format((float) ($product['rating'] ?? 4.5), 1)) ?>
                <span class="text-secondary">(<?= (int) ($product['review_count'] ?? 0) ?>)</span>
            </p>
            <p class="text-secondary small mb-2 flex-grow-1 product-card-summary"><?= e($product['summary']) ?></p>
            <div class="mb-2">
                <p class="h6 fw-bold mb-0 text-dark"><?= e(format_ksh($product['price'])) ?></p>
                <p class="small text-secondary mb-0">
                    Members: <?= e(format_ksh($product['member_price'])) ?>
                </p>
            </div>
            <div class="d-flex gap-2 mt-auto">
                <button type="button"
                        class="btn btn-primary btn-sm btn-touch flex-grow-1 js-add-to-cart"
                        data-product-id="<?= e($product['id']) ?>"
                        data-product-name="<?= e($product['name']) ?>"
                        data-product-price="<?= e((string) $product['price']) ?>"
                        data-product-image="<?= e($product['image']) ?>"
                        <?= $isOutOfStock ? 'disabled aria-disabled="true"' : '' ?>>
                    <?= $isOutOfStock ? 'Out of stock' : 'Add to cart' ?>
                </button>
                <a href="<?= e(whatsapp_url(SITE_INFO['whatsapp_digits'], $waMessage)) ?>"
                   class="btn btn-outline-primary btn-sm btn-touch px-2"
                   target="_blank"
                   rel="noopener noreferrer"
                   aria-label="Order <?= e($product['name']) ?> on WhatsApp"
                   title="Order on WhatsApp">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                    </svg>
                    <span class="d-none d-sm-inline d-md-none d-xl-inline">Order</span>
                </a>
            </div>
        </div>
    </article>
</div>
