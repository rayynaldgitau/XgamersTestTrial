<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/services-data.php';

$pageTitle = 'PC, Laptop & Console Services | XGAMERtechnologies Nairobi';
$pageDescription = 'Repairs, hardware upgrades, custom PC assembly, trade-ins, OS installation, virus removal, diagnostics, data recovery, and console repairs at Shop 501, Veteran House, Nairobi.';
$activePage = 'services';

$allowedServiceNames = array_column(SERVICES_LIST, 'name');
$preselectedService = '';
if (isset($_GET['service']) && is_string($_GET['service'])) {
    foreach (SERVICES_LIST as $srv) {
        if ($srv['id'] === $_GET['service'] || $srv['name'] === $_GET['service']) {
            $preselectedService = $srv['name'];
            break;
        }
    }
}

$formValues = [
    'name' => '',
    'phone' => '',
    'email' => '',
    'service' => $preselectedService !== '' ? $preselectedService : ($allowedServiceNames[0] ?? ''),
    'device' => '',
    'description' => '',
    'preferred_date' => '',
];
$errors = [];
$bookingSuccess = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : null;
    $honeypot = isset($_POST['website']) && is_string($_POST['website']) ? trim($_POST['website']) : '';

    $formValues['name'] = isset($_POST['name']) && is_string($_POST['name']) ? clean_single_line($_POST['name']) : '';
    $formValues['phone'] = isset($_POST['phone']) && is_string($_POST['phone']) ? clean_single_line($_POST['phone']) : '';
    $formValues['email'] = isset($_POST['email']) && is_string($_POST['email']) ? clean_single_line($_POST['email']) : '';
    $formValues['service'] = isset($_POST['service']) && is_string($_POST['service']) ? clean_single_line($_POST['service']) : '';
    $formValues['device'] = isset($_POST['device']) && is_string($_POST['device']) ? clean_single_line($_POST['device']) : '';
    $formValues['description'] = isset($_POST['description']) && is_string($_POST['description']) ? trim(str_replace("\0", '', $_POST['description'])) : '';
    $formValues['preferred_date'] = isset($_POST['preferred_date']) && is_string($_POST['preferred_date']) ? clean_single_line($_POST['preferred_date']) : '';

    if (!verify_csrf($submittedToken)) {
        $errors['form'] = 'Your session expired. Please refresh the page and try again.';
    } elseif ($honeypot !== '') {
        $errors['form'] = 'Unable to process your booking request. Please try again.';
    } else {
        if ($formValues['name'] === '' || mb_strlen($formValues['name']) < 2 || mb_strlen($formValues['name']) > 80) {
            $errors['name'] = 'Please enter your full name (2 to 80 characters).';
        }

        if ($formValues['phone'] === '' || !preg_match('/^(?:\+?254|0)[17][0-9\s\-]{7,12}$/', $formValues['phone'])) {
            $errors['phone'] = 'Please enter a valid Kenyan phone number (e.g. 0712 345 678 or +254786178372).';
        }

        if ($formValues['email'] === '' || !filter_var($formValues['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($formValues['email']) > 120) {
            $errors['email'] = 'Please enter a valid email address.';
        }

        if (!in_array($formValues['service'], $allowedServiceNames, true)) {
            $errors['service'] = 'Please choose a service from the list.';
        }

        if ($formValues['device'] === '' || mb_strlen($formValues['device']) < 2 || mb_strlen($formValues['device']) > 100) {
            $errors['device'] = 'Please name your device or model (e.g. Dell Latitude 5420, PS5, Custom Desktop).';
        }

        $descLen = mb_strlen($formValues['description']);
        if ($formValues['description'] === '' || $descLen < 10 || $descLen > 1500) {
            $errors['description'] = 'Please describe the issue or upgrade you need (10 to 1,500 characters).';
        }

        if ($formValues['preferred_date'] !== '') {
            $dt = DateTimeImmutable::createFromFormat('Y-m-d', $formValues['preferred_date']);
            $today = new DateTimeImmutable('today');
            if (!$dt || $dt->format('Y-m-d') !== $formValues['preferred_date'] || $dt < $today) {
                $errors['preferred_date'] = 'Please choose today or a future date.';
            }
        }
    }

    if (empty($errors)) {
        $storageDir = __DIR__ . '/storage';
        $rateFile = $storageDir . '/ratelimit.json';
        $clientIp = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown';
        $clientKey = hash('sha256', 'service|' . $clientIp . '|' . session_id());

        if (!check_rate_limit($rateFile, $clientKey, 5, 600)) {
            $errors['form'] = 'Too many booking requests sent recently. Please wait a few minutes or call ' . SHOP_LOCATION['phone_primary'] . '.';
        } else {
            $reference = 'SRV-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
            $record = [
                'reference' => $reference,
                'submitted_at' => gmdate('c'),
                'name' => $formValues['name'],
                'phone' => $formValues['phone'],
                'email' => $formValues['email'],
                'service' => $formValues['service'],
                'device' => $formValues['device'],
                'description' => $formValues['description'],
                'preferred_date' => $formValues['preferred_date'],
            ];

            $encoded = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
            $saved = file_put_contents($storageDir . '/service-bookings.jsonl', $encoded, FILE_APPEND | LOCK_EX);

            if ($saved === false) {
                $errors['form'] = 'We could not save your booking right now. Please message us on WhatsApp instead.';
            } else {
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $bookingSuccess = $record;
                $formValues = [
                    'name' => '',
                    'phone' => '',
                    'email' => '',
                    'service' => $allowedServiceNames[0] ?? '',
                    'device' => '',
                    'description' => '',
                    'preferred_date' => '',
                ];
            }
        }
    }
}

$serviceSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Service',
    'serviceType' => 'Computer, Laptop & Gaming Console Repair & Custom PC Assembly',
    'provider' => [
        '@type' => 'LocalBusiness',
        'name' => SHOP_LOCATION['name'],
        'telephone' => SHOP_LOCATION['phone_primary'],
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => 'Shop 501 (5th Floor), Veteran House, Moi Avenue',
            'addressLocality' => 'Nairobi',
            'addressCountry' => 'KE',
        ],
    ],
    'areaServed' => 'Nairobi, Kenya',
    'hasOfferCatalog' => [
        '@type' => 'OfferCatalog',
        'name' => 'Workshop & Bench Services',
        'itemListElement' => array_map(
            static fn(array $srv): array => [
                '@type' => 'Offer',
                'itemOffered' => [
                    '@type' => 'Service',
                    'name' => $srv['name'],
                    'description' => $srv['description'],
                ],
            ],
            SERVICES_LIST
        ),
    ],
];

require __DIR__ . '/includes/header.php';
?>

<script type="application/ld+json"><?= json_encode($serviceSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>

<section class="py-5 section-band-b border-bottom">
    <div class="container">
        <div class="row align-items-end g-3">
            <div class="col-lg-8">
                <h1 class="display-6 fw-bold mb-2">Workshop &amp; Bench Services</h1>
                <p class="lead text-secondary mb-0">
                    Honest diagnostics, upgrades, custom builds, and console repairs at Shop 501, Veteran House, Moi Avenue.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="#book-service" class="btn btn-primary btn-touch">Book a Service</a>
            </div>
        </div>
    </div>
</section>

<section class="py-5" aria-labelledby="services-catalog-heading">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-2 mb-4">
            <div>
                <h2 id="services-catalog-heading" class="h3 fw-bold mb-1">What We Service</h2>
                <p class="text-secondary mb-0">Every job starts with a bench check so you know the cost before we touch a screw.</p>
            </div>
        </div>

        <div class="service-directory">
            <?php foreach (SERVICES_LIST as $service): ?>
                <article class="service-row" id="<?= e($service['id']) ?>">
                    <div class="service-row-media">
                        <img src="<?= e($service['image']) ?>"
                             alt="<?= e($service['alt']) ?>"
                             width="800"
                             height="600"
                             class="service-row-img"
                             loading="lazy"
                             decoding="async">
                    </div>
                    <div class="service-row-body">
                        <h3 class="h5 fw-bold mb-1"><?= e($service['name']) ?></h3>
                        <p class="text-secondary mb-2"><?= e($service['description']) ?></p>
                        <p class="small text-secondary mb-3">
                            <strong>Turnaround:</strong> <?= e($service['turnaround']) ?>
                        </p>
                        <a href="#book-service"
                           class="btn btn-outline-primary btn-sm btn-touch js-book-service"
                           data-service-name="<?= e($service['name']) ?>">
                            Book this service
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="py-5 section-band-b border-top border-bottom" aria-labelledby="how-it-works-heading">
    <div class="container">
        <h2 id="how-it-works-heading" class="h3 fw-bold mb-4">How It Works</h2>
        <ol class="row g-4 list-unstyled mb-0">
            <?php foreach (SERVICE_STEPS as $step): ?>
                <li class="col-sm-6 col-lg-3">
                    <div class="service-step-item h-100">
                        <span class="service-step-num" aria-hidden="true"><?= e($step['step']) ?></span>
                        <h3 class="h6 fw-bold mb-1"><?= e($step['title']) ?></h3>
                        <p class="small text-secondary mb-0"><?= e($step['detail']) ?></p>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<section id="book-service" class="py-5" aria-labelledby="booking-heading">
    <div class="container">
        <div class="row g-4 align-items-start">
            <div class="col-lg-7">
                <div class="surface-card p-4 p-lg-5">
                    <h2 id="booking-heading" class="h3 fw-bold mb-1">Book a Service</h2>
                    <p class="text-secondary mb-4">
                        Tell us about your machine and when you would like to drop it off at Shop 501.
                    </p>

                    <?php if ($bookingSuccess !== null): ?>
                        <?php
                        $waBookingText = sprintf(
                            "Hello XGAMERtechnologies, I booked a service (%s).\nService: %s\nDevice: %s\nName: %s\nPhone: %s",
                            $bookingSuccess['reference'],
                            $bookingSuccess['service'],
                            $bookingSuccess['device'],
                            $bookingSuccess['name'],
                            $bookingSuccess['phone']
                        );
                        ?>
                        <div class="alert alert-success" role="status">
                            <p class="fw-bold mb-1">Booking request received — Reference <?= e($bookingSuccess['reference']) ?></p>
                            <p class="mb-2">
                                We have logged your request for <strong><?= e($bookingSuccess['service']) ?></strong> (<?= e($bookingSuccess['device']) ?>). Bring it to <?= e(SHOP_LOCATION['short_address']) ?> or confirm on WhatsApp below.
                            </p>
                            <a href="<?= e(whatsapp_url(SHOP_LOCATION['whatsapp_digits'], $waBookingText)) ?>"
                               class="btn btn-sm btn-primary btn-touch"
                               target="_blank"
                               rel="noopener noreferrer">
                                Send Reference on WhatsApp
                            </a>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= e($errors['form'] ?? 'Please check the highlighted fields below and try again.') ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="services.php#book-service" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                        <div class="hp-field" aria-hidden="true">
                            <label for="service-website">Website</label>
                            <input type="text" id="service-website" name="website" value="" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="service-name" class="form-label fw-semibold">
                                    Full Name <span class="text-danger" aria-hidden="true">*</span>
                                </label>
                                <input type="text"
                                       id="service-name"
                                       name="name"
                                       class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
                                       value="<?= e($formValues['name']) ?>"
                                       required
                                       maxlength="80"
                                       autocomplete="name"
                                       <?= isset($errors['name']) ? 'aria-invalid="true" aria-describedby="srv-name-error"' : '' ?>>
                                <?php if (isset($errors['name'])): ?>
                                    <div id="srv-name-error" class="invalid-feedback d-block"><?= e($errors['name']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-6">
                                <label for="service-phone" class="form-label fw-semibold">
                                    Phone Number <span class="text-danger" aria-hidden="true">*</span>
                                </label>
                                <input type="tel"
                                       id="service-phone"
                                       name="phone"
                                       class="form-control<?= isset($errors['phone']) ? ' is-invalid' : '' ?>"
                                       value="<?= e($formValues['phone']) ?>"
                                       required
                                       maxlength="20"
                                       autocomplete="tel"
                                       placeholder="0712 345 678"
                                       <?= isset($errors['phone']) ? 'aria-invalid="true" aria-describedby="srv-phone-error"' : '' ?>>
                                <?php if (isset($errors['phone'])): ?>
                                    <div id="srv-phone-error" class="invalid-feedback d-block"><?= e($errors['phone']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="service-email" class="form-label fw-semibold">
                                    Email Address <span class="text-danger" aria-hidden="true">*</span>
                                </label>
                                <input type="email"
                                       id="service-email"
                                       name="email"
                                       class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>"
                                       value="<?= e($formValues['email']) ?>"
                                       required
                                       maxlength="120"
                                       autocomplete="email"
                                       <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="srv-email-error"' : '' ?>>
                                <?php if (isset($errors['email'])): ?>
                                    <div id="srv-email-error" class="invalid-feedback d-block"><?= e($errors['email']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-6">
                                <label for="service-date" class="form-label fw-semibold">
                                    Preferred Drop-off Date
                                </label>
                                <input type="date"
                                       id="service-date"
                                       name="preferred_date"
                                       min="<?= e(date('Y-m-d')) ?>"
                                       class="form-control<?= isset($errors['preferred_date']) ? ' is-invalid' : '' ?>"
                                       value="<?= e($formValues['preferred_date']) ?>"
                                       <?= isset($errors['preferred_date']) ? 'aria-invalid="true" aria-describedby="srv-date-error"' : '' ?>>
                                <?php if (isset($errors['preferred_date'])): ?>
                                    <div id="srv-date-error" class="invalid-feedback d-block"><?= e($errors['preferred_date']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="service-type" class="form-label fw-semibold">
                                    Service Needed <span class="text-danger" aria-hidden="true">*</span>
                                </label>
                                <select id="service-type"
                                        name="service"
                                        class="form-select<?= isset($errors['service']) ? ' is-invalid' : '' ?>"
                                        required
                                        <?= isset($errors['service']) ? 'aria-invalid="true" aria-describedby="srv-type-error"' : '' ?>>
                                    <?php foreach ($allowedServiceNames as $srvName): ?>
                                        <option value="<?= e($srvName) ?>" <?= $formValues['service'] === $srvName ? 'selected' : '' ?>>
                                            <?= e($srvName) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['service'])): ?>
                                    <div id="srv-type-error" class="invalid-feedback d-block"><?= e($errors['service']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-6">
                                <label for="service-device" class="form-label fw-semibold">
                                    Device / Model <span class="text-danger" aria-hidden="true">*</span>
                                </label>
                                <input type="text"
                                       id="service-device"
                                       name="device"
                                       class="form-control<?= isset($errors['device']) ? ' is-invalid' : '' ?>"
                                       value="<?= e($formValues['device']) ?>"
                                       required
                                       maxlength="100"
                                       placeholder="e.g. HP EliteBook 840, PS5, Custom PC"
                                       <?= isset($errors['device']) ? 'aria-invalid="true" aria-describedby="srv-device-error"' : '' ?>>
                                <?php if (isset($errors['device'])): ?>
                                    <div id="srv-device-error" class="invalid-feedback d-block"><?= e($errors['device']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="service-description" class="form-label fw-semibold">
                                Describe the Issue or Goal <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <textarea id="service-description"
                                      name="description"
                                      rows="4"
                                      class="form-control<?= isset($errors['description']) ? ' is-invalid' : '' ?>"
                                      required
                                      maxlength="1500"
                                      placeholder="Tell us what happened, any error messages, or what you want to upgrade."
                                      <?= isset($errors['description']) ? 'aria-invalid="true" aria-describedby="srv-desc-error"' : '' ?>><?= e($formValues['description']) ?></textarea>
                            <?php if (isset($errors['description'])): ?>
                                <div id="srv-desc-error" class="invalid-feedback d-block"><?= e($errors['description']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            <button type="submit" class="btn btn-primary btn-lg btn-touch px-4">
                                Request Service Booking
                            </button>
                            <a href="<?= e(whatsapp_url(SHOP_LOCATION['whatsapp_digits'], 'Hello XGAMERtechnologies, I would like to book a repair/service at Shop 501.')) ?>"
                               class="btn btn-outline-primary btn-lg btn-touch"
                               target="_blank"
                               rel="noopener noreferrer">
                                Book via WhatsApp
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-5">
                <aside class="surface-card p-4" aria-labelledby="faq-heading">
                    <h2 id="faq-heading" class="h4 fw-bold mb-3">Common Questions</h2>
                    <div class="service-faq-list">
                        <?php foreach (SERVICE_FAQS as $faq): ?>
                            <details class="service-faq-item">
                                <summary class="service-faq-summary"><?= e($faq['q']) ?></summary>
                                <p class="small text-secondary pt-2 mb-0"><?= e($faq['a']) ?></p>
                            </details>
                        <?php endforeach; ?>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
