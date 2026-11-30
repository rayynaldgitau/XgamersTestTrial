<?php
declare(strict_types=1);

// Production error handling
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Send security headers on every response (covers both Apache and PHP built-in server)
if (!headers_sent()) {
    header("Content-Security-Policy: default-src 'self'; style-src 'self' https://cdn.jsdelivr.net; script-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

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
 * Render an optimized responsive WebP image tag with explicit dimensions.
 */
function render_image(
    string $slug,
    string $alt,
    string $class = 'img-fluid',
    bool $eager = false,
    string $sizes = '(max-width: 767px) 100vw, (max-width: 1199px) 50vw, 33vw'
): string {
    $safeSlug = preg_replace('/[^a-z0-9\-]/', '', $slug) ?? 'cat-custom-pc';
    $src400 = 'assets/images/' . $safeSlug . '-400.webp';
    $src800 = 'assets/images/' . $safeSlug . '-800.webp';
    $loadingAttr = $eager ? 'fetchpriority="high"' : 'loading="lazy"';

    return sprintf(
        '<img src="%s" srcset="%s 400w, %s 800w" sizes="%s" alt="%s" width="800" height="600" class="%s" decoding="async" %s>',
        e($src800),
        e($src400),
        e($src800),
        e($sizes),
        e($alt),
        e($class),
        $loadingAttr
    );
}

/**
 * Build a clean Shop URL preserving only non-empty whitelisted query parameters.
 *
 * @param array<string, int|string> $params Query parameters for shop.php.
 */
function build_shop_url(array $params = []): string
{
    $clean = [];
    foreach ($params as $key => $value) {
        if ($value === '' || $value === null) {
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
        $clean[$key] = (string) $value;
    }

    if ($clean === []) {
        return 'shop.php';
    }

    return 'shop.php?' . http_build_query($clean);
}
