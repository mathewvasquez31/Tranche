<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/security.php';

send_security_headers();

const SESSION_IDLE_TIMEOUT_SECONDS = 1800; // 30 minutes

function start_app_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();

    if (isset($_SESSION['user_id']) && !headers_sent()) {
        header('Cache-Control: no-store'); // signed-in pages must not be reshown by the Back button after logout
    }

    if (isset($_SESSION['user_id'])) {
        $now = time();
        $last = (int) ($_SESSION['last_activity'] ?? $now);
        if (($now - $last) > SESSION_IDLE_TIMEOUT_SECONDS) {
            logout_user();
            start_app_session();
            set_flash('error', 'Your session expired after 30 minutes of inactivity. Please log in again.');
            redirect('login.php?timeout=1');
        }
        $_SESSION['last_activity'] = $now;
    }
}

function login_user(array $userRow): void
{
    start_app_session();
    session_regenerate_id(true);
    $_SESSION['user_id']       = (int) $userRow['UserID'];
    $_SESSION['user_role']     = (string) $userRow['Role'];
    $_SESSION['user_name']     = (string) $userRow['FullName'];
    $_SESSION['user_email']    = (string) $userRow['Email'];
    $_SESSION['last_activity'] = time();
}

function logout_user(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

function current_user(): ?array
{
    start_app_session();
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    static $cached = null;
    if ($cached !== null && (int) $cached['UserID'] === (int) $_SESSION['user_id']) {
        return $cached;
    }

    $pdo = get_pdo();
    $stmt = $pdo->prepare('SELECT UserID, FullName, Email, MobileNumber, Role FROM USER WHERE UserID = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $row = $stmt->fetch();

    if (!$row) {
        logout_user();
        return null;
    }

    $cached = $row;
    $_SESSION['user_role'] = $row['Role'];
    $_SESSION['user_name'] = $row['FullName'];
    return $cached;
}

function require_role(string $expectedRole): array
{
    $user = current_user();
    if ($user === null) {
        set_flash('error', 'Please log in to continue.');
        $target = $expectedRole === 'Director' ? 'login.php?role=Director' : 'login.php';
        redirect($target);
    }

    if ($user['Role'] !== $expectedRole) {
        set_flash('error', 'Access denied for this portal. Please log in with the appropriate account.');
        $target = $expectedRole === 'Director' ? 'login.php?role=Director' : 'login.php';
        redirect($target);
    }

    return $user;
}

/* ---------- CSRF Helpers ---------- */

function csrf_token(): string
{
    start_app_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    start_app_session();
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    $stored    = (string) ($_SESSION['csrf_token'] ?? '');
    if ($submitted === '' || $stored === '' || !hash_equals($stored, $submitted)) {
        http_response_code(403);
        exit('Invalid or missing CSRF token. Please refresh the page and try again.');
    }
}
