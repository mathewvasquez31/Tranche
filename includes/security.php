<?php
declare(strict_types=1);

/* Browser security headers, quiet errors and login throttling. Loaded by includes/auth.php, so every page gets them. */

// Never show PHP errors to visitors (paths, queries). Set APP_DEBUG=1 in the environment while developing.
if (getenv('APP_DEBUG') !== '1') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

/** One random value per request; put it on any inline <script nonce="..."> you add. */
function csp_nonce(): string
{
    static $n = null;
    return $n ??= base64_encode(random_bytes(16));
}

function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-" . csp_nonce() . "'; style-src 'self' 'unsafe-inline'; "
        . "img-src 'self' data:; font-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

/* ---- Login throttling: 5 wrong passwords for one email from one address locks it for 15 minutes ---- */
const LOGIN_MAX_FAILS  = 5;
const LOGIN_LOCK_SECS  = 900;

function throttle_file(string $email): string
{
    $dir = dirname(__DIR__) . '/storage/throttle';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    return $dir . '/' . hash('sha256', strtolower($email) . '|' . ($_SERVER['REMOTE_ADDR'] ?? '')) . '.json';
}

/** Seconds left on the lock, or 0 when the login may be tried. */
function login_locked_for(string $email): int
{
    $f = throttle_file($email);
    $d = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
    if (!is_array($d)) {
        return 0;
    }
    $left = LOGIN_LOCK_SECS - (time() - (int) $d['t']);
    if ($left <= 0) {
        @unlink($f);
        return 0;
    }
    return ((int) $d['n'] >= LOGIN_MAX_FAILS) ? $left : 0;
}

function login_failed(string $email): void
{
    $f = throttle_file($email);
    $d = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
    $n = (is_array($d) && time() - (int) $d['t'] < LOGIN_LOCK_SECS) ? (int) $d['n'] : 0;
    file_put_contents($f, json_encode(['n' => $n + 1, 't' => time()]), LOCK_EX);
}

function login_cleared(string $email): void
{
    @unlink(throttle_file($email));
}
