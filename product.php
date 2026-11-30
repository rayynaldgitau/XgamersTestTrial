<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/data.php';

$rawId = filter_input(INPUT_GET, 'id', FILTER_UNSAFE_RAW);
$productId = is_string($rawId) ? trim($rawId) : '';
$product = find_product_by_id($productId);

if ($product === null) {
    http_response_code(404);
    $pageTitle = 'Product Not Found | XGAMERtechnologies';
    $pageDescription = 'The requested product could not be found. Browse our Nairobi gaming and hardware catalog.';
    $activePage = 'shop';
    require __DIR__ . '/includes/header.php';
    ?>
    <section class="section-band-a py-5">
        <div class="container">
            <div class="surface-card p-4 p-md-5 text-center mx-auto pdp-404-card">
                <h1 class="h3 fw-bold mb-2">Product Not Found</h1>
                <p class="text-secondary mb-4">
                    The item you requested is unavailable or the link is invalid. Browse our full Nairobi catalog below.
                </p>
                <a href="shop.php" class="btn btn-primary btn-touch px-4">Browse Shop</a>
            </div>
        </div>
    </section>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$categorySlug = $product['category'];
$categoryName = PRODUCT_CATEGORIES[$categorySlug] ?? 'Shop';

// Handle secure review submission
$reviewErrors = [];
$reviewSuccess = '';
$reviewForm = [
    'author' => '',
    'rating' => '5',
    'title' => '',
    'body' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_review') {
    $submittedToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : null;
    $honeypot = isset($_POST['website']) && is_string($_POST['website']) ? trim($_POST['website']) : '';

    $reviewForm['author'] = isset($_POST['author']) && is_string($_POST['author']) ? clean_single_line($_POST['author']) : '';
    $reviewForm['rating'] = isset($_POST['rating']) && is_string($_POST['rating']) ? trim($_POST['rating']) : '5';
    $reviewForm['title'] = isset($_POST['title']) && is_string($_POST['title']) ? clean_single_line($_POST['title']) : '';
    $reviewForm['body'] = isset($_POST['body']) && is_string($_POST['body']) ? trim(str_replace("\0", '', $_POST['body'])) : '';

    if (!verify_csrf($submittedToken)) {
        $reviewErrors['form'] = 'Your session expired. Please refresh the page and submit again.';
    } elseif ($honeypot !== '') {
        $reviewErrors['form'] = 'Unable to process your review submission.';
    } else {
        if (mb_strlen($reviewForm['author']) < 2 || mb_strlen($reviewForm['author']) > 60) {
            $reviewErrors['author'] = 'Please enter your name (2 to 60 characters).';
        }
        $ratingInt = filter_var($reviewForm['rating'], FILTER_VALIDATE_INT);
        if ($ratingInt === false || $ratingInt < 1 || $ratingInt > 5) {
            $reviewErrors['rating'] = 'Please select a rating between 1 and 5 stars.';
        }
        if (mb_strlen($reviewForm['title']) < 2 || mb_strlen($reviewForm['title']) > 100) {
            $reviewErrors['title'] = 'Please enter a short review headline (2 to 100 characters).';
        }
        if (mb_strlen($reviewForm['body']) < 10 || mb_strlen($reviewForm['body']) > 1000) {
            $reviewErrors['body'] = 'Please write between 10 and 1,000 characters.';
        }
    }

    if ($reviewErrors === []) {
        $rateFile = __DIR__ . '/storage/ratelimit.json';
        $clientIp = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown';
        $clientKey = hash('sha256', 'review|' . $product['id'] . '|' . $clientIp . '|' . session_id());

        if (!check_rate_limit($rateFile, $clientKey, 3, 600)) {
            $reviewErrors['form'] = 'Too many reviews submitted recently. Please try again in a few minutes.';
        } else {
            save_product_review($product['id'], [
                'author' => $reviewForm['author'],
                'rating' => (int) $reviewForm['rating'],
                'date' => gmdate('Y-m-d'),
                'title' => $reviewForm['title'],
                'body' => $reviewForm['body'],
            ]);
            $reviewSuccess = 'Thank you! Your review has been published.';
            $reviewForm = ['author' => '', 'rating' => '5', 'title' => '', 'body' => ''];
        }
    }
}

// Compute live review stats
$reviews = get_product_reviews($product);
$ratingCounts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$ratingSum = 0;
foreach ($reviews as $rev) {
    $r = max(1, min(5, (int) ($rev['rating'] ?? 5)));
    $ratingCounts[$r]++;
    $ratingSum += $r;
}
$totalReviewsDisplay = count($reviews);
$avgRatingDisplay = $totalReviewsDisplay > 0
    ? round($ratingSum / $totalReviewsDisplay, 1)
    : (float) ($product['rating'] ?? 4.8);

$gallery = !empty($product['gallery'])
    ? $product['gallery']
    : [['slug' => $product['image'] ?? '', 'width' => (int) ($product['image_width'] ?? 800), 'height' => (int) ($product['image_height'] ?? 600), 'alt' => $product['alt']]];
$variants = $product['variants'] ?? [];
$colors = $product['colors'] ?? [];
$defaultColor = $colors[0] ?? '';

// Related products (same category or same brand, excluding self)
$relatedProducts = array_values(array_filter(
    PRODUCTS,
    static fn(array $p): bool => $p['id'] !== $product['id']
        && ($p['category'] === $product['category'] || ($p['brand'] ?? '') === ($product['brand'] ?? ''))
));
$relatedProducts = array_slice($relatedProducts, 0, 4);

// Frequently bought together
$frequentlyBought = [];
foreach ($product['frequently_bought'] ?? [] as $fbId) {
    $found = find_product_by_id($fbId);
    if ($found !== null) {
        $frequentlyBought[] = $found;
    }
}

$availability = $product['availability'] ?? 'in-stock';
$isOutOfStock = ($availability === 'out-of-stock');
$waMessage = sprintf(
    'Hello XGAMERtechnologies, I would like to order: %s (%s).',
    $product['name'],
    format_ksh($product['price'])
);

$pageTitle = $product['name'] . ' | ' . SITE_INFO['name'];
$pageDescription = $product['summary'] . ' Available at XGAMERtechnologies Nairobi (' . format_ksh($product['price']) . ').';
$activePage = 'shop';
$selectedCategory = $categorySlug;

require __DIR__ . '/includes/header.php';
?>

<section class="section-band-b py-3">
    <div class="container">
        <nav aria-label="Breadcrumb" class="small">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="shop.php">Shop</a></li>
                <li class="breadcrumb-item"><a href="<?= e(build_shop_url(['category' => $categorySlug])) ?>"><?= e($categoryName) ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($product['name']) ?></li>
            </ol>
        </nav>
    </div>
</section>

<section class="section-band-a py-4 py-md-5" itemscope itemtype="https://schema.org/Product">
    <div class="container">
        <meta itemprop="sku" content="<?= e($product['id']) ?>">
        <div class="row g-4 align-items-start">
            <div class="col-lg-6">
                <div class="pdp-gallery-main mb-3" id="pdpMainMediaWrap">
                    <?php if ($gallery[0]['slug'] !== ''): ?>
                        <img id="pdpMainImage"
                             src="<?= e($gallery[0]['slug'] . '-800.webp') ?>"
                             srcset="<?= e($gallery[0]['slug'] . '-400.webp') ?> 400w, <?= e($gallery[0]['slug'] . '-800.webp') ?> 800w, <?= e($gallery[0]['slug'] . '-1200.webp') ?> 1200w"
                             sizes="(max-width: 991px) 100vw, 50vw"
                             alt="<?= e($gallery[0]['alt']) ?>"
                             width="<?= (int) ($gallery[0]['width'] ?? 800) ?>"
                             height="<?= (int) ($gallery[0]['height'] ?? 600) ?>"
                             class="pdp-main-img"
                             itemprop="image">
                    <?php else: ?>
                        <?= render_image('', $gallery[0]['alt'], 'pdp-main-img', true) ?>
                    <?php endif; ?>
                </div>

                <?php if (count($gallery) > 1): ?>
                    <div class="d-flex flex-wrap gap-2" role="group" aria-label="Product image thumbnails">
                        <?php foreach ($gallery as $gIdx => $imgItem): ?>
                            <button type="button"
                                    class="pdp-thumb-btn js-pdp-thumb<?= $gIdx === 0 ? ' is-active' : '' ?>"
                                    data-slug="<?= e($imgItem['slug']) ?>"
                                    data-width="<?= (int) ($imgItem['width'] ?? 800) ?>"
                                    data-height="<?= (int) ($imgItem['height'] ?? 600) ?>"
                                    data-alt="<?= e($imgItem['alt']) ?>"
                                    aria-label="View image <?= $gIdx + 1 ?>: <?= e($imgItem['alt']) ?>">
                                <img src="<?= e($imgItem['slug'] . '-400.webp') ?>"
                                     alt=""
                                     width="<?= (int) ($imgItem['width'] ?? 400) ?>"
                                     height="<?= (int) ($imgItem['height'] ?? 300) ?>"
                                     loading="lazy">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-6">
                <div class="surface-card p-3 p-md-4">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="small fw-semibold text-secondary" itemprop="brand" itemscope itemtype="https://schema.org/Brand">
                            <span itemprop="name"><?= e($product['brand'] ?? 'XGAMER') ?></span>
                        </span>
                        <span class="text-secondary" aria-hidden="true">&bull;</span>
                        <span id="pdpStockBadge" class="badge rounded-pill <?= $isOutOfStock ? 'badge-stock-out' : 'badge-condition-new' ?>">
                            <?= e($product['stock']) ?>
                        </span>
                        <?php if (!empty($product['is_new'])): ?>
                            <span class="badge rounded-pill badge-tag-new">New</span>
                        <?php endif; ?>
                        <?php if (!empty($product['is_bestseller'])): ?>
                            <span class="badge rounded-pill badge-tag-best">Best Seller</span>
                        <?php endif; ?>
                    </div>

                    <h1 class="h3 fw-bold mb-2" itemprop="name"><?= e($product['name']) ?></h1>

                    <p class="small text-secondary mb-3" itemprop="aggregateRating" itemscope itemtype="https://schema.org/AggregateRating">
                        <span class="fw-semibold text-dark">&#9733; <span itemprop="ratingValue"><?= e(number_format($avgRatingDisplay, 1)) ?></span></span>
                        / 5 &bull;
                        <a href="#reviews" class="footer-link">
                            <span itemprop="reviewCount"><?= $totalReviewsDisplay > 0 ? $totalReviewsDisplay : (int) ($product['review_count'] ?? 0) ?></span> reviews
                        </a>
                    </p>

                    <div class="mb-3 pb-3 border-bottom" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
                        <meta itemprop="priceCurrency" content="KES">
                        <meta itemprop="availability" content="<?= $isOutOfStock ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock' ?>">
                        <p id="pdpPriceDisplay" class="h3 fw-bold text-dark mb-1">
                            <span itemprop="price" content="<?= e((string) $product['price']) ?>"><?= e(format_ksh($product['price'])) ?></span>
                        </p>
                        <p class="small text-secondary mb-0">
                            Members price: <strong id="pdpMemberPriceDisplay"><?= e(format_ksh($product['member_price'])) ?></strong>
                            &bull; Condition: <strong><?= e($product['condition']) ?></strong>
                        </p>
                    </div>

                    <?php if ($colors !== []): ?>
                        <div class="mb-3">
                            <p class="small fw-semibold mb-2">
                                Colour: <span id="pdpSelectedColorName"><?= e(COLOR_PALETTE[$defaultColor]['label'] ?? ucfirst($defaultColor)) ?></span>
                            </p>
                            <div class="d-flex flex-wrap gap-2" role="group" aria-label="Select colour variant">
                                <?php foreach ($colors as $cIdx => $colSlug): ?>
                                    <?php
                                    $colMeta = COLOR_PALETTE[$colSlug] ?? ['label' => ucfirst($colSlug), 'hex' => '#334155'];
                                    $varData = $variants[$colSlug] ?? null;
                                    $varPrice = $varData['price'] ?? $product['price'];
                                    $varMemberPrice = $varData['price'] ? max(0, $varData['price'] - ($product['price'] - $product['member_price'])) : $product['member_price'];
                                    $varStock = $varData['stock'] ?? $product['stock'];
                                    $varImage = $varData['image'] ?? $product['image'];
                                    $varWidth = (int) ($varData['width'] ?? ($product['image_width'] ?? 800));
                                    $varHeight = (int) ($varData['height'] ?? ($product['image_height'] ?? 600));
                                    ?>
                                    <button type="button"
                                            class="pdp-swatch-btn js-pdp-swatch<?= $cIdx === 0 ? ' is-active' : '' ?>"
                                            data-color-slug="<?= e($colSlug) ?>"
                                            data-color-label="<?= e($colMeta['label']) ?>"
                                            data-variant-price="<?= e((string) $varPrice) ?>"
                                            data-variant-member-price="<?= e((string) $varMemberPrice) ?>"
                                            data-variant-stock="<?= e($varStock) ?>"
                                            data-variant-image="<?= e($varImage) ?>"
                                            data-variant-width="<?= $varWidth ?>"
                                            data-variant-height="<?= $varHeight ?>"
                                            aria-pressed="<?= $cIdx === 0 ? 'true' : 'false' ?>">
                                        <span class="color-swatch-dot swatch-<?= e($colSlug) ?>" aria-hidden="true"></span>
                                        <span><?= e($colMeta['label']) ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <p class="text-secondary mb-4" itemprop="description"><?= e($product['summary']) ?></p>

                    <div class="d-flex flex-column flex-sm-row gap-2">
                        <button type="button"
                                id="pdpAddToCartBtn"
                                class="btn btn-primary btn-touch flex-grow-1 js-add-to-cart"
                                data-product-id="<?= e($product['id']) ?>"
                                data-product-name="<?= e($product['name']) ?>"
                                data-product-price="<?= e((string) $product['price']) ?>"
                                data-product-image="<?= e($product['image']) ?>"
                                data-product-color="<?= e($defaultColor !== '' ? (COLOR_PALETTE[$defaultColor]['label'] ?? ucfirst($defaultColor)) : '') ?>"
                                <?= $isOutOfStock ? 'disabled aria-disabled="true"' : '' ?>>
                            <?= $isOutOfStock ? 'Out of stock' : 'Add to cart' ?>
                        </button>
                        <a id="pdpWhatsAppBtn"
                           href="<?= e(whatsapp_url(SITE_INFO['whatsapp_digits'], $waMessage)) ?>"
                           class="btn btn-outline-primary btn-touch px-4"
                           target="_blank"
                           rel="noopener noreferrer">
                            Order on WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if (!empty($product['specs'])): ?>
<section class="section-band-b py-4 py-md-5" aria-labelledby="specs-heading">
    <div class="container">
        <h2 id="specs-heading" class="h4 fw-bold mb-3">Full Specifications</h2>
        <div class="row g-3">
            <?php foreach ($product['specs'] as $groupName => $rows): ?>
                <div class="col-md-6">
                    <div class="surface-card h-100 overflow-hidden">
                        <div class="px-3 py-2 border-bottom bg-light">
                            <h3 class="h6 fw-bold mb-0"><?= e($groupName) ?></h3>
                        </div>
                        <table class="table table-sm mb-0">
                            <tbody>
                                <?php foreach ($rows as $specKey => $specVal): ?>
                                    <tr>
                                        <th scope="row" class="small text-secondary fw-semibold ps-3 py-2 spec-th"><?= e($specKey) ?></th>
                                        <td class="small text-dark pe-3 py-2"><?= e($specVal) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($frequentlyBought !== []): ?>
<section class="section-band-c py-4 py-md-5" aria-labelledby="fbt-heading">
    <div class="container">
        <h2 id="fbt-heading" class="h4 fw-bold mb-3">Frequently Bought With</h2>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
            <?php foreach ($frequentlyBought as $product): ?>
                <?php $cardWrapperClass = 'col'; require __DIR__ . '/includes/product-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section id="reviews" class="section-band-a py-4 py-md-5" aria-labelledby="reviews-heading">
    <div class="container">
        <h2 id="reviews-heading" class="h4 fw-bold mb-4">Customer Reviews</h2>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="surface-card p-3 p-md-4 mb-4">
                    <div class="d-flex align-items-baseline gap-2 mb-3">
                        <span class="display-6 fw-bold text-dark"><?= e(number_format($avgRatingDisplay, 1)) ?></span>
                        <span class="text-secondary small">out of 5 (<?= $totalReviewsDisplay ?> <?= $totalReviewsDisplay === 1 ? 'review' : 'reviews' ?>)</span>
                    </div>
                    <?php for ($star = 5; $star >= 1; $star--): ?>
                        <?php
                        $cnt = $ratingCounts[$star];
                        $pct = $totalReviewsDisplay > 0 ? (int) round(($cnt / $totalReviewsDisplay) * 100) : 0;
                        ?>
                        <div class="d-flex align-items-center gap-2 mb-2 small">
                            <span class="rating-star-label"><?= $star ?> stars</span>
                            <progress class="rating-bar-progress" value="<?= $cnt ?>" max="<?= max(1, $totalReviewsDisplay) ?>" aria-label="<?= $star ?> stars: <?= $cnt ?> reviews"></progress>
                            <span class="text-secondary rating-count-label"><?= $cnt ?></span>
                        </div>
                    <?php endfor; ?>
                </div>

                <div class="surface-card p-3 p-md-4">
                    <h3 class="h5 fw-bold mb-3">Write a Review</h3>

                    <?php if ($reviewSuccess !== ''): ?>
                        <div class="alert alert-success" role="status"><?= e($reviewSuccess) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($reviewErrors['form'])): ?>
                        <div class="alert alert-danger" role="alert"><?= e($reviewErrors['form']) ?></div>
                    <?php endif; ?>

                    <form action="<?= e('product.php?id=' . rawurlencode($productId) . '#reviews') ?>" method="post" novalidate>
                        <input type="hidden" name="action" value="submit_review">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                        <div class="hp-field" aria-hidden="true">
                            <label for="reviewWebsite">Website</label>
                            <input type="text" id="reviewWebsite" name="website" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="mb-3">
                            <label for="reviewAuthor" class="form-label fw-semibold small">Your Name</label>
                            <input type="text"
                                   id="reviewAuthor"
                                   name="author"
                                   class="form-control<?= !empty($reviewErrors['author']) ? ' is-invalid' : '' ?>"
                                   value="<?= e($reviewForm['author']) ?>"
                                   required
                                   maxlength="60">
                            <?php if (!empty($reviewErrors['author'])): ?>
                                <div class="invalid-feedback"><?= e($reviewErrors['author']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="reviewRating" class="form-label fw-semibold small">Rating</label>
                            <select id="reviewRating" name="rating" class="form-select">
                                <?php for ($s = 5; $s >= 1; $s--): ?>
                                    <option value="<?= $s ?>" <?= $reviewForm['rating'] === (string) $s ? 'selected' : '' ?>>
                                        <?= $s ?> <?= $s === 1 ? 'Star' : 'Stars' ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="reviewTitle" class="form-label fw-semibold small">Review Headline</label>
                            <input type="text"
                                   id="reviewTitle"
                                   name="title"
                                   class="form-control<?= !empty($reviewErrors['title']) ? ' is-invalid' : '' ?>"
                                   value="<?= e($reviewForm['title']) ?>"
                                   required
                                   maxlength="100">
                            <?php if (!empty($reviewErrors['title'])): ?>
                                <div class="invalid-feedback"><?= e($reviewErrors['title']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="reviewBody" class="form-label fw-semibold small">Your Review</label>
                            <textarea id="reviewBody"
                                      name="body"
                                      rows="3"
                                      class="form-control<?= !empty($reviewErrors['body']) ? ' is-invalid' : '' ?>"
                                      required
                                      maxlength="1000"><?= e($reviewForm['body']) ?></textarea>
                            <?php if (!empty($reviewErrors['body'])): ?>
                                <div class="invalid-feedback"><?= e($reviewErrors['body']) ?></div>
                            <?php endif; ?>
                        </div>

                        <button type="submit" class="btn btn-primary btn-touch w-100">Publish Review</button>
                    </form>
                </div>
            </div>

            <div class="col-lg-7">
                <?php if ($reviews === []): ?>
                    <div class="surface-card p-4 text-center">
                        <p class="text-secondary mb-0">No customer reviews yet. Be the first to review this item.</p>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($reviews as $rev): ?>
                            <article class="surface-card p-3 p-md-4" itemprop="review" itemscope itemtype="https://schema.org/Review">
                                <div class="d-flex justify-content-between align-items-baseline gap-2 mb-1">
                                    <h3 class="h6 fw-bold mb-0" itemprop="name"><?= e((string) $rev['title']) ?></h3>
                                    <span class="small text-secondary" itemprop="datePublished"><?= e((string) $rev['date']) ?></span>
                                </div>
                                <p class="small text-secondary mb-2" itemprop="reviewRating" itemscope itemtype="https://schema.org/Rating">
                                    <strong class="text-dark">&#9733; <span itemprop="ratingValue"><?= (int) $rev['rating'] ?></span> / 5</strong>
                                    &bull; by <span itemprop="author" itemscope itemtype="https://schema.org/Person"><span itemprop="name"><?= e((string) $rev['author']) ?></span></span>
                                </p>
                                <p class="mb-0 text-dark" itemprop="reviewBody"><?= e((string) $rev['body']) ?></p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php if ($relatedProducts !== []): ?>
<section class="section-band-b py-4 py-md-5" aria-labelledby="related-heading">
    <div class="container">
        <h2 id="related-heading" class="h4 fw-bold mb-3">Related Products</h2>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
            <?php foreach ($relatedProducts as $product): ?>
                <?php $cardWrapperClass = 'col'; require __DIR__ . '/includes/product-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
