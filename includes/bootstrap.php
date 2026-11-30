<?php
declare(strict_types=1);

// Production error handling
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Send security headers on every response (covers both Apache and PHP built-in server)
if (!headers_sent()) {
    header("Content-Security-Policy: default-src 'self'; style-src 'self' https://cdn.jsdelivr.net; script-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; frame-src https://www.openstreetmap.org; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

require_once __DIR__ . '/config.php';

// Configure secure session cookies before starting session
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Escape string for safe HTML output.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Strip control characters and collapse whitespace to a single line.
 */
function clean_single_line(string $value): string
{
    $stripped = preg_replace('/[\r\n\0\t]+/', ' ', $value) ?? '';
    return trim($stripped);
}

/**
 * File-backed sliding-window rate limiter.
 */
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

/**
 * Generate or return the current session CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify a submitted CSRF token in constant time.
 */
function verify_csrf(?string $token): bool
{
    if (!is_string($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Format price in Kenyan Shillings.
 */
function format_ksh(int $amount): string
{
    return 'Ksh ' . number_format($amount);
}

/**
 * Build an encoded WhatsApp click-to-chat URL.
 */
function whatsapp_url(string $phoneDigits, string $message): string
{
    $cleanDigits = preg_replace('/\D+/', '', $phoneDigits) ?? '';
    return 'https://wa.me/' . $cleanDigits . '?text=' . rawurlencode($message);
}

/**
 * Render an optimized responsive WebP image tag with explicit dimensions,
 * or a neutral "Photo coming soon" placeholder when $pathOrSlug is empty.
 */
function render_image(
    string $pathOrSlug,
    string $alt,
    string $class = 'img-fluid',
    bool $eager = false,
    string $sizes = '(max-width: 767px) 100vw, (max-width: 1199px) 50vw, 33vw',
    int $width = 800,
    int $height = 600
): string {
    $trimmed = trim($pathOrSlug);
    if ($trimmed === '') {
        return sprintf(
            '<div class="photo-coming-soon %s" role="img" aria-label="%s">'
            . '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            . '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10.5" r="1.5"/><path d="m21 15-5-5L5 19"/>'
            . '</svg>'
            . '<span>Photo coming soon</span>'
            . '</div>',
            e($class),
            e($alt !== '' ? $alt : 'Photo coming soon')
        );
    }

    $loadingAttr = $eager ? 'fetchpriority="high"' : 'loading="lazy"';

    if (str_starts_with($trimmed, 'assets/img/categories/')) {
        $safeBase = preg_replace('/[^a-z0-9\-\/]/', '', $trimmed) ?? '';
        $src600 = $safeBase . '-600.webp';
        $src1000 = $safeBase . '-1000.webp';
        $src1400 = $safeBase . '-1400.webp';
        return sprintf(
            '<img src="%s" srcset="%s 600w, %s 1000w, %s 1400w" sizes="%s" alt="%s" width="%d" height="%d" class="%s" decoding="async" %s>',
            e($src1000),
            e($src600),
            e($src1000),
            e($src1400),
            e($sizes),
            e($alt),
            $width,
            $height,
            e($class),
            $loadingAttr
        );
    }

    if (str_starts_with($trimmed, 'assets/')) {
        $safeBase = preg_replace('/[^a-z0-9\-\/]/', '', $trimmed) ?? '';
        $src400 = $safeBase . '-400.webp';
        $src800 = $safeBase . '-800.webp';
        $src1200 = $safeBase . '-1200.webp';
        return sprintf(
            '<img src="%s" srcset="%s 400w, %s 800w, %s 1200w" sizes="%s" alt="%s" width="%d" height="%d" class="%s" decoding="async" %s>',
            e($src800),
            e($src400),
            e($src800),
            e($src1200),
            e($sizes),
            e($alt),
            $width,
            $height,
            e($class),
            $loadingAttr
        );
    }

    $safeSlug = preg_replace('/[^a-z0-9\-]/', '', $trimmed) ?? 'cat-gaming-pc';
    $src400 = 'assets/images/' . $safeSlug . '-400.webp';
    $src800 = 'assets/images/' . $safeSlug . '-800.webp';

    return sprintf(
        '<img src="%s" srcset="%s 400w, %s 800w" sizes="%s" alt="%s" width="%d" height="%d" class="%s" decoding="async" %s>',
        e($src800),
        e($src400),
        e($src800),
        e($sizes),
        e($alt),
        $width,
        $height,
        e($class),
        $loadingAttr
    );
}

/**
 * Build a clean Shop URL preserving only non-empty whitelisted query parameters.
 *
 * @param array<string, mixed> $params Query parameters for shop.php.
 */
function build_shop_url(array $params = []): string
{
    $clean = [];
    foreach ($params as $key => $value) {
        if ($value === '' || $value === null || $value === []) {
            continue;
        }
        if ($key === 'category' && $value === 'all') {
            continue;
        }
        if ($key === 'sort' && $value === 'featured') {
            continue;
        }
        if ($key === 'page' && (int) $value <= 1) {
            continue;
        }
        if ($key === 'rating' && (int) $value <= 0) {
            continue;
        }
        if (is_array($value)) {
            $filtered = array_values(array_filter(
                $value,
                static fn($v): bool => is_string($v) && $v !== ''
            ));
            if ($filtered !== []) {
                $clean[$key] = $filtered;
            }
            continue;
        }
        $clean[$key] = (string) $value;
    }

    if ($clean === []) {
        return 'shop.php';
    }

    return 'shop.php?' . http_build_query($clean);
}

/**
 * Look up a product by its validated ID.
 */
function find_product_by_id(string $id): ?array
{
    if (!defined('PRODUCTS') || !preg_match('/^[a-z0-9\-]{3,64}$/', $id)) {
        return null;
    }
    foreach (PRODUCTS as $product) {
        if ($product['id'] === $id) {
            return $product;
        }
    }
    return null;
}

/**
 * Load stored user reviews for a product merged with its seed reviews.
 *
 * @return array<int, array<string, mixed>>
 */
function get_product_reviews(array $product): array
{
    $reviews = $product['seed_reviews'] ?? [];
    $reviewsFile = __DIR__ . '/../storage/reviews.json';

    if (is_file($reviewsFile)) {
        $raw = file_get_contents($reviewsFile);
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && !empty($decoded[$product['id']]) && is_array($decoded[$product['id']])) {
                $reviews = array_merge($decoded[$product['id']], $reviews);
            }
        }
    }

    return $reviews;
}

/**
 * Persist a validated review to storage/reviews.json.
 */
function save_product_review(string $productId, array $review): void
{
    $reviewsFile = __DIR__ . '/../storage/reviews.json';
    $all = [];

    if (is_file($reviewsFile)) {
        $raw = file_get_contents($reviewsFile);
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $all = $decoded;
            }
        }
    }

    if (!isset($all[$productId]) || !is_array($all[$productId])) {
        $all[$productId] = [];
    }

    array_unshift($all[$productId], $review);
    file_put_contents($reviewsFile, json_encode($all, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), LOCK_EX);
}
