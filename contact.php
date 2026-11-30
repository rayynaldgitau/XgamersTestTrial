<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/data.php';

$pageTitle = 'Contact Us | XGAMERtechnologies Nairobi';
$pageDescription = 'Contact XGAMERtechnologies at Veteran House, Moi Avenue, Nairobi (+254786178372) for custom PC quotes, repairs, trade-ins, and product inquiries.';
$activePage = 'contact';

const ALLOWED_SUBJECTS = [
    'General Inquiry',
    'Custom PC Quote',
    'Repairs & Diagnostics',
    'Trade-In Evaluation',
    'Order Support',
];

function clean_single_line(string $value): string
{
    $stripped = preg_replace('/[\r\n\0\t]+/', ' ', $value) ?? '';
    return trim($stripped);
}

function check_rate_limit(string $rateFile, string $clientKey, int $maxAttempts = 3, int $windowSeconds = 600): bool
{
    $now = time();
    $data = [];

    if (is_file($rateFile)) {
        $raw = file_get_contents($rateFile);
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }
    }

    $timestamps = $data[$clientKey] ?? [];
    if (!is_array($timestamps)) {
        $timestamps = [];
    }

    // Keep only timestamps within the active window
    $timestamps = array_values(array_filter(
        $timestamps,
        static fn($ts): bool => is_int($ts) && ($now - $ts) < $windowSeconds
    ));

    if (count($timestamps) >= $maxAttempts) {
        return false;
    }

    $timestamps[] = $now;
    $data[$clientKey] = $timestamps;

    file_put_contents($rateFile, json_encode($data, JSON_THROW_ON_ERROR), LOCK_EX);
    return true;
}

$formValues = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'subject' => ALLOWED_SUBJECTS[0],
    'message' => '',
];
$errors = [];
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : null;
    $honeypot = isset($_POST['website']) && is_string($_POST['website']) ? trim($_POST['website']) : '';

    $formValues['name'] = isset($_POST['name']) && is_string($_POST['name']) ? clean_single_line($_POST['name']) : '';
    $formValues['email'] = isset($_POST['email']) && is_string($_POST['email']) ? clean_single_line($_POST['email']) : '';
    $formValues['phone'] = isset($_POST['phone']) && is_string($_POST['phone']) ? clean_single_line($_POST['phone']) : '';
    $formValues['subject'] = isset($_POST['subject']) && is_string($_POST['subject']) ? clean_single_line($_POST['subject']) : '';
    $formValues['message'] = isset($_POST['message']) && is_string($_POST['message']) ? trim(str_replace("\0", '', $_POST['message'])) : '';

    if (!verify_csrf($submittedToken)) {
        $errors['form'] = 'Your session expired. Please refresh the page and submit the form again.';
    } elseif ($honeypot !== '') {
        $errors['form'] = 'Unable to process your submission. Please try again.';
    } else {
        if ($formValues['name'] === '' || mb_strlen($formValues['name']) < 2 || mb_strlen($formValues['name']) > 80) {
            $errors['name'] = 'Please enter your full name (2 to 80 characters).';
        }

        if ($formValues['email'] === '' || !filter_var($formValues['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($formValues['email']) > 120) {
            $errors['email'] = 'Please enter a valid email address.';
        }

        if ($formValues['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $formValues['phone'])) {
            $errors['phone'] = 'Please enter a valid phone number (7 to 20 digits) or leave it blank.';
        }

        if (!in_array($formValues['subject'], ALLOWED_SUBJECTS, true)) {
            $errors['subject'] = 'Please choose a valid inquiry subject.';
        }

        $msgLen = mb_strlen($formValues['message']);
        if ($formValues['message'] === '' || $msgLen < 10 || $msgLen > 1500) {
            $errors['message'] = 'Please enter a message between 10 and 1,500 characters.';
        }
    }

    if (empty($errors)) {
        $storageDir = __DIR__ . '/storage';
        $rateFile = $storageDir . '/ratelimit.json';
        $clientIp = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown';
        $clientKey = hash('sha256', $clientIp . '|' . session_id());

        if (!check_rate_limit($rateFile, $clientKey)) {
            $errors['form'] = 'Too many messages sent recently. Please wait a few minutes or call us on ' . SITE_INFO['phone_primary'] . '.';
        } else {
            $record = [
                'submitted_at' => gmdate('c'),
                'name' => $formValues['name'],
                'email' => $formValues['email'],
                'phone' => $formValues['phone'],
                'subject' => $formValues['subject'],
                'message' => $formValues['message'],
            ];

            $encoded = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
            $saved = file_put_contents($storageDir . '/submissions.jsonl', $encoded, FILE_APPEND | LOCK_EX);

            if ($saved === false) {
                $errors['form'] = 'We could not save your message right now. Please reach us on WhatsApp or phone.';
            } else {
                // Rotate CSRF token after successful submission
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $successMessage = 'Thank you! Your message has been received. Our Nairobi team will respond shortly.';
                $formValues = [
                    'name' => '',
                    'email' => '',
                    'phone' => '',
                    'subject' => ALLOWED_SUBJECTS[0],
                    'message' => '',
                ];
            }
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<section class="py-5 bg-light border-bottom">
    <div class="container">
        <h1 class="display-6 fw-bold mb-2">Contact Us</h1>
        <p class="text-secondary mb-0">
            Questions about custom builds, refurbished stock, repairs, or games? Send us a message or visit us on Moi Avenue.
        </p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row g-4 align-items-start">
            <div class="col-lg-7">
                <div class="surface-card p-4">
                    <h2 class="h4 fw-bold mb-3">Send a Message</h2>

                    <?php if ($successMessage !== ''): ?>
                        <div class="alert alert-success" role="status">
                            <?= e($successMessage) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= e($errors['form'] ?? 'Please correct the highlighted fields below before submitting.') ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="contact.php" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                        <div class="hp-field" aria-hidden="true">
                            <label for="website">Website</label>
                            <input type="text" id="website" name="website" value="" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="mb-3">
                            <label for="contact-name" class="form-label fw-semibold">
                                Full Name <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <input type="text"
                                   id="contact-name"
                                   name="name"
                                   class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
                                   value="<?= e($formValues['name']) ?>"
                                   required
                                   maxlength="80"
                                   autocomplete="name"
                                   <?= isset($errors['name']) ? 'aria-invalid="true" aria-describedby="name-error"' : '' ?>>
                            <?php if (isset($errors['name'])): ?>
                                <div id="name-error" class="invalid-feedback d-block">
                                    <?= e($errors['name']) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="contact-email" class="form-label fw-semibold">
                                    Email Address <span class="text-danger" aria-hidden="true">*</span>
                                </label>
                                <input type="email"
                                       id="contact-email"
                                       name="email"
                                       class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>"
                                       value="<?= e($formValues['email']) ?>"
                                       required
                                       maxlength="120"
                                       autocomplete="email"
                                       <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="email-error"' : '' ?>>
                                <?php if (isset($errors['email'])): ?>
                                    <div id="email-error" class="invalid-feedback d-block">
                                        <?= e($errors['email']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-6">
                                <label for="contact-phone" class="form-label fw-semibold">
                                    Phone Number (Optional)
                                </label>
                                <input type="tel"
                                       id="contact-phone"
                                       name="phone"
                                       class="form-control<?= isset($errors['phone']) ? ' is-invalid' : '' ?>"
                                       value="<?= e($formValues['phone']) ?>"
                                       maxlength="20"
                                       autocomplete="tel"
                                       placeholder="+254 7XX XXX XXX"
                                       <?= isset($errors['phone']) ? 'aria-invalid="true" aria-describedby="phone-error"' : '' ?>>
                                <?php if (isset($errors['phone'])): ?>
                                    <div id="phone-error" class="invalid-feedback d-block">
                                        <?= e($errors['phone']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="contact-subject" class="form-label fw-semibold">
                                Subject <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <select id="contact-subject"
                                    name="subject"
                                    class="form-select<?= isset($errors['subject']) ? ' is-invalid' : '' ?>"
                                    <?= isset($errors['subject']) ? 'aria-invalid="true" aria-describedby="subject-error"' : '' ?>>
                                <?php foreach (ALLOWED_SUBJECTS as $subjectOption): ?>
                                    <option value="<?= e($subjectOption) ?>" <?= $formValues['subject'] === $subjectOption ? 'selected' : '' ?>>
                                        <?= e($subjectOption) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['subject'])): ?>
                                <div id="subject-error" class="invalid-feedback d-block">
                                    <?= e($errors['subject']) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-4">
                            <label for="contact-message" class="form-label fw-semibold">
                                Message <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <textarea id="contact-message"
                                      name="message"
                                      rows="5"
                                      class="form-control<?= isset($errors['message']) ? ' is-invalid' : '' ?>"
                                      required
                                      maxlength="1500"
                                      <?= isset($errors['message']) ? 'aria-invalid="true" aria-describedby="message-error"' : '' ?>><?= e($formValues['message']) ?></textarea>
                            <?php if (isset($errors['message'])): ?>
                                <div id="message-error" class="invalid-feedback d-block">
                                    <?= e($errors['message']) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg btn-touch px-4">
                            Send Message
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-lg-5">
                <aside class="surface-card p-4" aria-labelledby="store-details-heading">
                    <h2 id="store-details-heading" class="h4 fw-bold mb-3">Store Details</h2>
                    <dl class="mb-4">
                        <dt class="small text-uppercase text-secondary">Physical Location</dt>
                        <dd class="mb-3 fw-semibold"><?= e(SITE_INFO['address']) ?></dd>

                        <dt class="small text-uppercase text-secondary">Phone &amp; WhatsApp</dt>
                        <dd class="mb-3">
                            <a class="footer-link fw-semibold" href="tel:<?= e(SITE_INFO['phone_primary']) ?>"><?= e(SITE_INFO['phone_primary']) ?></a><br>
                            <a class="footer-link fw-semibold" href="tel:<?= e(SITE_INFO['phone_secondary']) ?>"><?= e(SITE_INFO['phone_secondary']) ?></a>
                        </dd>

                        <dt class="small text-uppercase text-secondary">Opening Hours</dt>
                        <dd class="mb-0"><?= e(SITE_INFO['hours']) ?></dd>
                    </dl>

                    <a href="<?= e(whatsapp_url(SITE_INFO['whatsapp_digits'], 'Hello XGAMERtechnologies, I would like to speak with sales/support.')) ?>"
                       class="btn btn-outline-primary btn-touch w-100"
                       target="_blank"
                       rel="noopener noreferrer">
                        Message Us on WhatsApp
                    </a>
                </aside>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
