<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/payment.php';

$paymentMethods = get_payment_methods();
$deliveryZones = DELIVERY_CONFIG['zones'];
$freeCbdThreshold = (int) DELIVERY_CONFIG['free_cbd_threshold'];

/**
 * Resolve server-authoritative product unit price and image for a cart item.
 *
 * @return array{id: string, name: string, color: string, qty: int, unit_price: int, line_total: int, image: string, alt: string}|null
 */
function resolve_checkout_item(string $id, int $qty, string $color): ?array
{
    $product = find_product_by_id($id);
    if ($product === null || ($product['availability'] ?? 'in-stock') === 'out-of-stock') {
        return null;
    }

    $qty = max(1, min(20, $qty));
    $unitPrice = (int) $product['price'];
    $image = (string) ($product['image'] ?? '');
    $resolvedColor = '';

    if ($color !== '' && !empty($product['colors']) && is_array($product['colors'])) {
        foreach ($product['colors'] as $colSlug) {
            $colLabel = COLOR_PALETTE[$colSlug]['label'] ?? ucfirst($colSlug);
            if (strcasecmp($color, $colSlug) === 0 || strcasecmp($color, $colLabel) === 0) {
                $resolvedColor = $colLabel;
                if (!empty($product['variants'][$colSlug]['price'])) {
                    $unitPrice = (int) $product['variants'][$colSlug]['price'];
                }
                if (!empty($product['variants'][$colSlug]['image'])) {
                    $image = (string) $product['variants'][$colSlug]['image'];
                }
                break;
            }
        }
    }

    return [
        'id' => (string) $product['id'],
        'name' => (string) $product['name'],
        'color' => $resolvedColor,
        'qty' => $qty,
        'unit_price' => $unitPrice,
        'line_total' => $unitPrice * $qty,
        'image' => $image,
        'alt' => (string) ($product['alt'] ?? $product['name']),
    ];
}

/**
 * Calculate delivery fee on the server from fulfillment type, zone, and subtotal.
 */
function calculate_delivery_fee(string $fulfillment, string $zone, int $subtotal): int
{
    if ($fulfillment !== 'delivery') {
        return 0;
    }
    $zones = DELIVERY_CONFIG['zones'];
    if (!isset($zones[$zone])) {
        return 0;
    }
    $zoneCfg = $zones[$zone];
    if ($zoneCfg['free_above'] !== null && $subtotal >= (int) $zoneCfg['free_above']) {
        return 0;
    }
    return (int) $zoneCfg['fee'];
}

$formValues = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'fulfillment' => 'pickup',
    'delivery_zone' => 'nairobi_cbd',
    'address' => '',
    'delivery_notes' => '',
    'payment_method' => 'mpesa',
];
$errors = [];
$confirmedOrder = null;

if (isset($_GET['confirmed']) && $_GET['confirmed'] === '1' && !empty($_SESSION['last_order']) && is_array($_SESSION['last_order'])) {
    $confirmedOrder = $_SESSION['last_order'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : null;
    $honeypot = isset($_POST['website']) && is_string($_POST['website']) ? trim($_POST['website']) : '';

    $formValues['name'] = isset($_POST['name']) && is_string($_POST['name']) ? clean_single_line($_POST['name']) : '';
    $formValues['email'] = isset($_POST['email']) && is_string($_POST['email']) ? clean_single_line($_POST['email']) : '';
    $formValues['phone'] = isset($_POST['phone']) && is_string($_POST['phone']) ? clean_single_line($_POST['phone']) : '';
    $formValues['fulfillment'] = isset($_POST['fulfillment']) && is_string($_POST['fulfillment']) ? clean_single_line($_POST['fulfillment']) : 'pickup';
    $formValues['delivery_zone'] = isset($_POST['delivery_zone']) && is_string($_POST['delivery_zone']) ? clean_single_line($_POST['delivery_zone']) : 'nairobi_cbd';
    $formValues['address'] = isset($_POST['address']) && is_string($_POST['address']) ? clean_single_line($_POST['address']) : '';
    $formValues['delivery_notes'] = isset($_POST['delivery_notes']) && is_string($_POST['delivery_notes']) ? trim(str_replace("\0", '', $_POST['delivery_notes'])) : '';
    $formValues['payment_method'] = isset($_POST['payment_method']) && is_string($_POST['payment_method']) ? clean_single_line($_POST['payment_method']) : 'mpesa';

    $rawCartJson = isset($_POST['cart_json']) && is_string($_POST['cart_json']) ? $_POST['cart_json'] : '[]';
    $decodedCart = json_decode($rawCartJson, true);
    $verifiedItems = [];

    if (is_array($decodedCart)) {
        foreach ($decodedCart as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $id = isset($entry['id']) && is_string($entry['id']) ? trim($entry['id']) : '';
            $qty = isset($entry['qty']) && is_numeric($entry['qty']) ? (int) $entry['qty'] : 0;
            $color = isset($entry['color']) && is_string($entry['color']) ? clean_single_line($entry['color']) : '';
            if ($id === '' || $qty < 1) {
                continue;
            }
            $resolved = resolve_checkout_item($id, $qty, $color);
            if ($resolved !== null) {
                $verifiedItems[] = $resolved;
            }
        }
    }

    if (!verify_csrf($submittedToken)) {
        $errors['form'] = 'Your session expired. Please refresh the page and try placing your order again.';
    } elseif ($honeypot !== '') {
        $errors['form'] = 'Unable to process your order right now. Please try again.';
    } elseif ($verifiedItems === []) {
        $errors['cart'] = 'Your cart has no valid in-stock items. Add items from the shop before placing an order.';
    } else {
        if ($formValues['name'] === '' || mb_strlen($formValues['name']) < 2 || mb_strlen($formValues['name']) > 80) {
            $errors['name'] = 'Please enter your full name (2 to 80 characters).';
        }
        if ($formValues['email'] === '' || !filter_var($formValues['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($formValues['email']) > 120) {
            $errors['email'] = 'Please enter a valid email address for your receipt.';
        }
        if ($formValues['phone'] === '' || !preg_match('/^(?:\+?254|0)[17][0-9\s\-]{7,12}$/', $formValues['phone'])) {
            $errors['phone'] = 'Please enter a valid Kenyan phone number (e.g. 0712 345 678 or +254786178372).';
        }
        if (!in_array($formValues['fulfillment'], ['pickup', 'delivery'], true)) {
            $errors['fulfillment'] = 'Please choose pick-up or delivery.';
        }
        if ($formValues['fulfillment'] === 'delivery') {
            if (!isset($deliveryZones[$formValues['delivery_zone']])) {
                $errors['delivery_zone'] = 'Please select a delivery area.';
            }
            if ($formValues['address'] === '' || mb_strlen($formValues['address']) < 5 || mb_strlen($formValues['address']) > 200) {
                $errors['address'] = 'Please enter your building, street, or estate for delivery.';
            }
            if (mb_strlen($formValues['delivery_notes']) > 400) {
                $errors['delivery_notes'] = 'Delivery notes must be under 400 characters.';
            }
        }
        if (!isset($paymentMethods[$formValues['payment_method']])) {
            $errors['payment_method'] = 'Please select a valid payment method.';
        }
    }

    if (empty($errors)) {
        $storageDir = __DIR__ . '/storage';
        $rateFile = $storageDir . '/ratelimit.json';
        $clientIp = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown';
        $clientKey = hash('sha256', 'checkout|' . $clientIp . '|' . session_id());

        if (!check_rate_limit($rateFile, $clientKey, 5, 600)) {
            $errors['form'] = 'Too many orders placed in a short time. Please wait a few minutes or call ' . SHOP_LOCATION['phone_primary'] . '.';
        } else {
            $subtotal = array_sum(array_column($verifiedItems, 'line_total'));
            $deliveryFee = calculate_delivery_fee($formValues['fulfillment'], $formValues['delivery_zone'], $subtotal);
            $total = $subtotal + $deliveryFee;

            $orderNumber = 'XG-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
            $orderRecord = [
                'order_number' => $orderNumber,
                'created_at' => gmdate('c'),
                'customer' => [
                    'name' => $formValues['name'],
                    'email' => $formValues['email'],
                    'phone' => $formValues['phone'],
                ],
                'fulfillment' => $formValues['fulfillment'],
                'delivery' => [
                    'zone' => $formValues['fulfillment'] === 'delivery' ? $formValues['delivery_zone'] : null,
                    'zone_label' => $formValues['fulfillment'] === 'delivery' ? $deliveryZones[$formValues['delivery_zone']]['label'] : 'Shop 501 Pick-up',
                    'address' => $formValues['fulfillment'] === 'delivery' ? $formValues['address'] : SHOP_LOCATION['short_address'],
                    'notes' => $formValues['fulfillment'] === 'delivery' ? $formValues['delivery_notes'] : '',
                ],
                'payment_method' => $formValues['payment_method'],
                'items' => $verifiedItems,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'total' => $total,
            ];

            $encoded = json_encode($orderRecord, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
            $saved = file_put_contents($storageDir . '/orders.jsonl', $encoded, FILE_APPEND | LOCK_EX);

            if ($saved === false) {
                $errors['form'] = 'We could not save your order right now. Please try again or reach us on WhatsApp.';
            } else {
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $_SESSION['last_order'] = $orderRecord;
                header('Location: checkout.php?confirmed=1');
                exit;
            }
        }
    }
}

// Build product lookup map for JS thumbnail/variant display (prices still verified server-side on POST)
$checkoutCatalog = [];
foreach (PRODUCTS as $prod) {
    $checkoutCatalog[$prod['id']] = [
        'name' => $prod['name'],
        'price' => (int) $prod['price'],
        'image' => $prod['image'] ?? '',
    ];
}

$pageTitle = $confirmedOrder ? 'Order Confirmed | XGAMERtechnologies' : 'Secure Checkout | XGAMERtechnologies';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="Complete your XGAMERtechnologies Nairobi order for shop pick-up or delivery.">
    <script src="assets/js/theme-init.js"></script>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='6' fill='%231d4ed8'/%3E%3Ctext x='16' y='21' font-family='Arial,sans-serif' font-size='14' font-weight='bold' fill='white' text-anchor='middle'%3EXG%3C/text%3E%3C/svg%3E">
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css">
</head>
<body class="checkout-body">
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <header class="checkout-header">
        <div class="container checkout-container">
            <div class="checkout-header-inner">
                <a class="header-brand navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
                    <span class="brand-mark" aria-hidden="true">XG</span>
                    <span>XGAMER<span class="brand-sub d-none d-sm-inline">technologies</span></span>
                </a>
                <span class="checkout-secure-label">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                    Secure checkout
                </span>
                <a href="shop.php" class="checkout-back-link">Back to shop</a>
            </div>
        </div>
    </header>

    <main id="main-content" tabindex="-1" class="checkout-main">
        <div class="container checkout-container">
            <?php if ($confirmedOrder !== null): ?>
                <?php
                $chosenMethod = $paymentMethods[$confirmedOrder['payment_method']] ?? reset($paymentMethods);
                $instructions = $chosenMethod->getInstructions(
                    $confirmedOrder['order_number'],
                    (int) $confirmedOrder['total']
                );
                $waLines = array_map(
                    static fn(array $it): string => '- ' . $it['name'] . ($it['color'] !== '' ? ' (' . $it['color'] . ')' : '') . ' x' . $it['qty'] . ' — ' . format_ksh($it['line_total']),
                    $confirmedOrder['items']
                );
                $waConfirmMsg = sprintf(
                    "Hello XGAMERtechnologies, I placed order %s.\nName: %s\nPhone: %s\nMethod: %s\nPayment: %s\nItems:\n%s\nTotal: %s",
                    $confirmedOrder['order_number'],
                    $confirmedOrder['customer']['name'],
                    $confirmedOrder['customer']['phone'],
                    $confirmedOrder['delivery']['zone_label'],
                    $chosenMethod->getLabel(),
                    implode("\n", $waLines),
                    format_ksh((int) $confirmedOrder['total'])
                );
                ?>
                <section class="checkout-confirmation" aria-labelledby="order-confirmed-heading" data-clear-cart="1">
                    <div class="checkout-confirm-head">
                        <p class="checkout-eyebrow">Order received</p>
                        <h1 id="order-confirmed-heading" class="checkout-title mb-2">
                            Thank you, <?= e($confirmedOrder['customer']['name']) ?>.
                        </h1>
                        <p class="text-secondary mb-0">
                            Order number <strong><?= e($confirmedOrder['order_number']) ?></strong>
                            &middot; <?= e(gmdate('j M Y, H:i')) ?> UTC
                        </p>
                    </div>

                    <div class="checkout-confirm-grid">
                        <div class="checkout-confirm-main">
                            <div class="checkout-panel">
                                <h2 class="h5 fw-bold mb-3"><?= e($instructions['title']) ?></h2>
                                <ol class="checkout-instruction-list mb-3">
                                    <?php foreach ($instructions['steps'] as $stepText): ?>
                                        <li><?= e($stepText) ?></li>
                                    <?php endforeach; ?>
                                </ol>
                                <p class="small text-secondary mb-0"><?= e($instructions['note']) ?></p>
                            </div>

                            <div class="checkout-panel">
                                <h2 class="h5 fw-bold mb-3">What happens next</h2>
                                <ul class="checkout-next-list mb-0">
                                    <li>We verify stock at Shop 501, Veteran House, Moi Avenue.</li>
                                    <li>We call or WhatsApp <strong><?= e($confirmedOrder['customer']['phone']) ?></strong> to confirm handoff.</li>
                                    <li>
                                        <?php if ($confirmedOrder['fulfillment'] === 'pickup'): ?>
                                            Collect at <?= e(SHOP_LOCATION['short_address']) ?> (<?= e(SHOP_LOCATION['hours']) ?>).
                                        <?php else: ?>
                                            Delivery to <?= e($confirmedOrder['delivery']['address']) ?> (<?= e($confirmedOrder['delivery']['zone_label']) ?>).
                                        <?php endif; ?>
                                    </li>
                                </ul>
                            </div>

                            <div class="d-flex flex-wrap gap-2 no-print">
                                <a href="<?= e(whatsapp_url(SHOP_LOCATION['whatsapp_digits'], $waConfirmMsg)) ?>"
                                   class="btn btn-primary btn-lg btn-touch"
                                   target="_blank"
                                   rel="noopener noreferrer">
                                    Confirm Order on WhatsApp
                                </a>
                                <button type="button" id="printReceiptBtn" class="btn btn-outline-primary btn-lg btn-touch">
                                    Print receipt
                                </button>
                                <a href="shop.php" class="btn btn-link btn-touch">Continue shopping</a>
                            </div>
                        </div>

                        <aside class="checkout-summary-card" aria-label="Order receipt summary">
                            <h2 class="h5 fw-bold mb-3">Order Summary</h2>
                            <ul class="list-unstyled checkout-summary-items mb-3">
                                <?php foreach ($confirmedOrder['items'] as $item): ?>
                                    <li class="checkout-summary-item">
                                        <div class="checkout-summary-thumb">
                                            <?php if ($item['image'] !== ''): ?>
                                                <img src="<?= e($item['image'] . '-400.webp') ?>"
                                                     alt="<?= e($item['alt']) ?>"
                                                     width="56"
                                                     height="56"
                                                     loading="lazy">
                                            <?php endif; ?>
                                        </div>
                                        <div class="checkout-summary-info">
                                            <p class="fw-semibold small mb-0"><?= e($item['name']) ?></p>
                                            <?php if ($item['color'] !== ''): ?>
                                                <p class="small text-secondary mb-0">Colour: <?= e($item['color']) ?></p>
                                            <?php endif; ?>
                                            <p class="small text-secondary mb-0">Qty <?= (int) $item['qty'] ?> &times; <?= e(format_ksh((int) $item['unit_price'])) ?></p>
                                        </div>
                                        <span class="fw-semibold small text-nowrap"><?= e(format_ksh((int) $item['line_total'])) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <dl class="checkout-totals mb-0">
                                <div>
                                    <dt>Subtotal</dt>
                                    <dd><?= e(format_ksh((int) $confirmedOrder['subtotal'])) ?></dd>
                                </div>
                                <div>
                                    <dt>Delivery</dt>
                                    <dd><?= (int) $confirmedOrder['delivery_fee'] === 0 ? 'Free' : e(format_ksh((int) $confirmedOrder['delivery_fee'])) ?></dd>
                                </div>
                                <div class="checkout-total-row">
                                    <dt>Total</dt>
                                    <dd><?= e(format_ksh((int) $confirmedOrder['total'])) ?></dd>
                                </div>
                            </dl>
                        </aside>
                    </div>
                </section>
            <?php else: ?>
                <div id="checkoutEmptyState" class="checkout-empty" hidden>
                    <h1 class="checkout-title mb-2">Your cart is empty</h1>
                    <p class="text-secondary mb-4">Add gaming PCs, components, or games before checking out.</p>
                    <a href="shop.php" class="btn btn-primary btn-lg btn-touch">Browse the Shop</a>
                </div>

                <div id="checkoutWorkspace"
                     data-catalog="<?= e(json_encode($checkoutCatalog, JSON_UNESCAPED_SLASHES)) ?>"
                     data-delivery="<?= e(json_encode($deliveryZones, JSON_UNESCAPED_SLASHES)) ?>"
                     data-free-cbd="<?= $freeCbdThreshold ?>">

                    <div class="checkout-mobile-summary d-lg-none mb-4">
                        <details id="mobileSummaryDetails" class="checkout-mobile-bar">
                            <summary class="checkout-mobile-bar-trigger">
                                <span>Order summary (<span id="mobileSummaryCount">0</span>)</span>
                                <span id="mobileSummaryTotal" class="fw-bold" aria-live="polite">Ksh 0</span>
                            </summary>
                            <div id="mobileSummaryMount" class="pt-3"></div>
                        </details>
                    </div>

                    <div class="checkout-grid">
                        <div class="checkout-form-col">
                            <h1 class="checkout-title mb-4">Checkout</h1>

                            <?php if (!empty($errors)): ?>
                                <div class="alert alert-danger" role="alert" aria-live="assertive">
                                    <?= e($errors['form'] ?? $errors['cart'] ?? 'Please review the highlighted fields below.') ?>
                                </div>
                            <?php endif; ?>

                            <form id="checkoutForm" method="post" action="checkout.php" novalidate>
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="cart_json" id="checkoutCartJson" value="[]">

                                <div class="hp-field" aria-hidden="true">
                                    <label for="checkout-website">Website</label>
                                    <input type="text" id="checkout-website" name="website" value="" tabindex="-1" autocomplete="off">
                                </div>

                                <!-- Step 1: Contact -->
                                <section class="checkout-step is-open" data-step="1" aria-labelledby="step1-heading">
                                    <div class="checkout-step-header">
                                        <h2 id="step1-heading" class="checkout-step-title">1. Contact</h2>
                                        <button type="button" class="checkout-edit-btn js-step-edit" data-step="1" hidden>Edit</button>
                                    </div>
                                    <p class="checkout-step-preview small text-secondary mb-0 js-step-preview" data-step="1" hidden></p>
                                    <div class="checkout-step-body">
                                        <fieldset class="border-0 p-0 m-0">
                                            <legend class="visually-hidden">Contact details</legend>
                                            <div class="mb-3">
                                                <label for="co-name" class="form-label fw-semibold">Full name</label>
                                                <input type="text"
                                                       id="co-name"
                                                       name="name"
                                                       class="form-control checkout-input<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
                                                       value="<?= e($formValues['name']) ?>"
                                                       required
                                                       maxlength="80"
                                                       autocomplete="name"
                                                       <?= isset($errors['name']) ? 'aria-invalid="true" aria-describedby="co-name-err"' : '' ?>>
                                                <div id="co-name-err" class="invalid-feedback<?= isset($errors['name']) ? ' d-block' : '' ?>"><?= e($errors['name'] ?? '') ?></div>
                                            </div>
                                            <div class="row g-3 mb-3">
                                                <div class="col-sm-6">
                                                    <label for="co-email" class="form-label fw-semibold">Email address</label>
                                                    <input type="email"
                                                           id="co-email"
                                                           name="email"
                                                           class="form-control checkout-input<?= isset($errors['email']) ? ' is-invalid' : '' ?>"
                                                           value="<?= e($formValues['email']) ?>"
                                                           required
                                                           maxlength="120"
                                                           autocomplete="email"
                                                           <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="co-email-err"' : '' ?>>
                                                    <div id="co-email-err" class="invalid-feedback<?= isset($errors['email']) ? ' d-block' : '' ?>"><?= e($errors['email'] ?? '') ?></div>
                                                </div>
                                                <div class="col-sm-6">
                                                    <label for="co-phone" class="form-label fw-semibold">Phone (Kenya)</label>
                                                    <input type="tel"
                                                           id="co-phone"
                                                           name="phone"
                                                           class="form-control checkout-input<?= isset($errors['phone']) ? ' is-invalid' : '' ?>"
                                                           value="<?= e($formValues['phone']) ?>"
                                                           required
                                                           maxlength="20"
                                                           autocomplete="tel"
                                                           placeholder="0712 345 678"
                                                           <?= isset($errors['phone']) ? 'aria-invalid="true" aria-describedby="co-phone-err"' : '' ?>>
                                                    <div id="co-phone-err" class="invalid-feedback<?= isset($errors['phone']) ? ' d-block' : '' ?>"><?= e($errors['phone'] ?? '') ?></div>
                                                </div>
                                            </div>
                                            <button type="button" class="btn btn-primary btn-touch js-step-next" data-next="2">
                                                Continue to Delivery
                                            </button>
                                        </fieldset>
                                    </div>
                                </section>

                                <!-- Step 2: Delivery or Pick-up -->
                                <section class="checkout-step" data-step="2" aria-labelledby="step2-heading">
                                    <div class="checkout-step-header">
                                        <h2 id="step2-heading" class="checkout-step-title">2. Delivery or Pick-up</h2>
                                        <button type="button" class="checkout-edit-btn js-step-edit" data-step="2" hidden>Edit</button>
                                    </div>
                                    <p class="checkout-step-preview small text-secondary mb-0 js-step-preview" data-step="2" hidden></p>
                                    <div class="checkout-step-body" hidden>
                                        <fieldset class="border-0 p-0 m-0">
                                            <legend class="visually-hidden">Choose pick-up or delivery</legend>
                                            <div class="checkout-radio-group mb-3">
                                                <label class="checkout-radio-card">
                                                    <input type="radio" name="fulfillment" value="pickup" <?= $formValues['fulfillment'] === 'pickup' ? 'checked' : '' ?>>
                                                    <span>
                                                        <strong>Pick up at Shop 501 (Free)</strong>
                                                        <small class="d-block text-secondary"><?= e(SHOP_LOCATION['short_address']) ?> &middot; <?= e(SHOP_LOCATION['hours']) ?></small>
                                                    </span>
                                                </label>
                                                <label class="checkout-radio-card">
                                                    <input type="radio" name="fulfillment" value="delivery" <?= $formValues['fulfillment'] === 'delivery' ? 'checked' : '' ?>>
                                                    <span>
                                                        <strong>Deliver to my address</strong>
                                                        <small class="d-block text-secondary">Free in Nairobi CBD above <?= e(format_ksh($freeCbdThreshold)) ?>.</small>
                                                    </span>
                                                </label>
                                            </div>

                                            <div id="deliveryAddressFields" <?= $formValues['fulfillment'] === 'delivery' ? '' : 'hidden' ?>>
                                                <div class="mb-3">
                                                    <label for="co-zone" class="form-label fw-semibold">Delivery area</label>
                                                    <select id="co-zone" name="delivery_zone" class="form-select checkout-input">
                                                        <?php foreach ($deliveryZones as $zoneKey => $zoneInfo): ?>
                                                            <option value="<?= e($zoneKey) ?>" <?= $formValues['delivery_zone'] === $zoneKey ? 'selected' : '' ?>>
                                                                <?= e($zoneInfo['label']) ?> — <?= e(format_ksh((int) $zoneInfo['fee'])) ?><?= $zoneInfo['free_above'] !== null ? ' (Free above ' . e(format_ksh((int) $zoneInfo['free_above'])) . ')' : '' ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label for="co-address" class="form-label fw-semibold">Street, building, or estate</label>
                                                    <input type="text"
                                                           id="co-address"
                                                           name="address"
                                                           class="form-control checkout-input<?= isset($errors['address']) ? ' is-invalid' : '' ?>"
                                                           value="<?= e($formValues['address']) ?>"
                                                           maxlength="200"
                                                           autocomplete="street-address"
                                                           placeholder="e.g. Kimathi Street, Eagle House, 3rd Floor"
                                                           <?= isset($errors['address']) ? 'aria-invalid="true" aria-describedby="co-address-err"' : '' ?>>
                                                    <div id="co-address-err" class="invalid-feedback<?= isset($errors['address']) ? ' d-block' : '' ?>"><?= e($errors['address'] ?? '') ?></div>
                                                </div>
                                                <div class="mb-3">
                                                    <label for="co-notes" class="form-label fw-semibold">Delivery notes (optional)</label>
                                                    <textarea id="co-notes" name="delivery_notes" rows="2" maxlength="400" class="form-control checkout-input" placeholder="Landmark, gate code, or preferred time"><?= e($formValues['delivery_notes']) ?></textarea>
                                                </div>
                                            </div>

                                            <button type="button" class="btn btn-primary btn-touch js-step-next" data-next="3">
                                                Continue to Payment
                                            </button>
                                        </fieldset>
                                    </div>
                                </section>

                                <!-- Step 3: Payment -->
                                <section class="checkout-step" data-step="3" aria-labelledby="step3-heading">
                                    <div class="checkout-step-header">
                                        <h2 id="step3-heading" class="checkout-step-title">3. Payment</h2>
                                        <button type="button" class="checkout-edit-btn js-step-edit" data-step="3" hidden>Edit</button>
                                    </div>
                                    <p class="checkout-step-preview small text-secondary mb-0 js-step-preview" data-step="3" hidden></p>
                                    <div class="checkout-step-body" hidden>
                                        <fieldset class="border-0 p-0 m-0">
                                            <legend class="visually-hidden">Select payment method</legend>
                                            <div class="checkout-radio-group mb-3">
                                                <?php foreach ($paymentMethods as $methodId => $methodObj): ?>
                                                    <label class="checkout-radio-card">
                                                        <input type="radio"
                                                               name="payment_method"
                                                               value="<?= e($methodId) ?>"
                                                               <?= $formValues['payment_method'] === $methodId ? 'checked' : '' ?>>
                                                        <span>
                                                            <strong><?= e($methodObj->getLabel()) ?></strong>
                                                            <small class="d-block text-secondary"><?= e($methodObj->getSummary()) ?></small>
                                                        </span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                            <button type="button" class="btn btn-primary btn-touch js-step-next" data-next="4">
                                                Review Order
                                            </button>
                                        </fieldset>
                                    </div>
                                </section>

                                <!-- Step 4: Review and place order -->
                                <section class="checkout-step" data-step="4" aria-labelledby="step4-heading">
                                    <div class="checkout-step-header">
                                        <h2 id="step4-heading" class="checkout-step-title">4. Review &amp; Place Order</h2>
                                    </div>
                                    <div class="checkout-step-body" hidden>
                                        <p class="small text-secondary mb-3" id="checkoutReviewSummary">
                                            Confirm your details and click Place order. Payment instructions appear on the next screen.
                                        </p>
                                        <button type="submit" id="placeOrderBtn" class="btn btn-primary btn-lg btn-touch w-100">
                                            Place order
                                        </button>
                                    </div>
                                </section>
                            </form>
                        </div>

                        <aside class="checkout-summary-col d-none d-lg-block" aria-label="Order summary">
                            <div id="desktopSummaryCard" class="checkout-summary-card sticky-summary">
                                <h2 class="h5 fw-bold mb-3">Order Summary</h2>
                                <ul id="summaryItemsList" class="list-unstyled checkout-summary-items mb-3"></ul>
                                <dl class="checkout-totals mb-0">
                                    <div>
                                        <dt>Subtotal</dt>
                                        <dd id="summarySubtotal">Ksh 0</dd>
                                    </div>
                                    <div>
                                        <dt>Delivery</dt>
                                        <dd id="summaryDelivery">Free</dd>
                                    </div>
                                    <div class="checkout-total-row">
                                        <dt>Total</dt>
                                        <dd id="summaryTotal" aria-live="polite">Ksh 0</dd>
                                    </div>
                                </dl>
                            </div>
                        </aside>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer class="checkout-footer no-print">
        <div class="container checkout-container d-flex flex-wrap justify-content-between gap-2 small text-secondary">
            <span>&copy; <?= date('Y') ?> <?= e(SITE_INFO['legal_name']) ?></span>
            <span>Need help? <a href="tel:<?= e(SHOP_LOCATION['phone_primary']) ?>" class="footer-link"><?= e(SHOP_LOCATION['phone_primary']) ?></a></span>
        </div>
    </footer>

    <script src="assets/js/checkout.js" defer></script>
</body>
</html>
