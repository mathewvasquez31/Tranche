<?php
declare(strict_types=1);

/**
 * Shared escaping, URL, validation, formatting, flash, reference, and mail-log helpers.
 */

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function app_base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $docRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $appRoot = realpath(dirname(__DIR__));

    if ($docRoot !== false && $appRoot !== false) {
        $docNorm = str_replace('\\', '/', $docRoot);
        $appNorm = str_replace('\\', '/', $appRoot);
        if ($docNorm !== '' && str_starts_with(strtolower($appNorm), strtolower($docNorm))) {
            $rel = substr($appNorm, strlen($docNorm));
            $base = rtrim($rel, '/');
            return $base;
        }
    }

    $scriptDir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/')));
    $base = rtrim((string) preg_replace('#/(customer|director)$#', '', $scriptDir), '/');
    return $base;
}

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    $base = app_base_url();
    return ($base === '' ? '' : $base) . '/' . $path;
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function peso(float|int|string $amount): string
{
    return '₱' . number_format((float) $amount, 2);
}

function format_date_range(string $startDate, string $endDate): string
{
    $s = strtotime($startDate);
    $e = strtotime($endDate);
    if ($s === false || $e === false) {
        return $startDate . ' – ' . $endDate;
    }
    return date('M j, Y', $s) . ' – ' . date('M j, Y', $e);
}

function format_datetime_display(?string $dt): string
{
    if ($dt === null || $dt === '') {
        return '—';
    }
    $ts = strtotime($dt);
    return $ts === false ? $dt : date('M j, Y g:i A', $ts);
}

function iso_datetime(?string $dt): ?string
{
    if ($dt === null || $dt === '') {
        return null;
    }
    $tz = new DateTimeZone('Asia/Manila');
    try {
        $obj = new DateTimeImmutable($dt, $tz);
        return $obj->format(DateTimeInterface::ATOM);
    } catch (Throwable) {
        return null;
    }
}

/* ---------- Flash Messages ---------- */

function set_flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }
}

function consume_flashes(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['_flash'])) {
        return [];
    }
    $items = $_SESSION['_flash'];
    unset($_SESSION['_flash']);
    return $items;
}

/* ---------- Validators ---------- */

function validate_name(string $value, int $min = 2, int $max = 100): ?string
{
    $value = trim($value);
    $len = mb_strlen($value, 'UTF-8');
    if ($len === 0) {
        return 'Full name is required.';
    }
    if ($len < $min || $len > $max) {
        return "Full name must be between {$min} and {$max} characters.";
    }
    if (!preg_match("/^[\p{L}][\p{L}\p{M} .'\-]+$/u", $value)) {
        return 'Full name contains invalid characters.';
    }
    return null;
}

function validate_email_addr(string $value, int $max = 100): ?string
{
    $value = trim($value);
    if ($value === '') {
        return 'Email address is required.';
    }
    if (mb_strlen($value, 'UTF-8') > $max || !filter_var($value, FILTER_VALIDATE_EMAIL)) {
        return 'Enter a valid email address.';
    }
    return null;
}

function validate_ph_mobile(string $value): ?string
{
    $cleaned = preg_replace('/[\s\-()]/', '', trim($value)) ?? '';
    if ($cleaned === '') {
        return 'Mobile number is required.';
    }
    if (mb_strlen($value, 'UTF-8') > 20 || !preg_match('/^(\+63|0)9\d{9}$/', $cleaned)) {
        return 'Enter a valid PH mobile number (09XXXXXXXXX or +639XXXXXXXXX).';
    }
    return null;
}

function validate_ymd_date(string $value, string $label = 'Date'): ?string
{
    $value = trim($value);
    if ($value === '') {
        return "{$label} is required.";
    }
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if ($dt === false || $dt->format('Y-m-d') !== $value) {
        return "{$label} must be a valid date (YYYY-MM-DD).";
    }
    return null;
}

function validate_positive_int(mixed $value, int $min = 1, int $max = 1000, string $label = 'Value'): ?string
{
    if ($value === '' || $value === null || filter_var($value, FILTER_VALIDATE_INT) === false) {
        return "{$label} must be a whole number.";
    }
    $int = (int) $value;
    if ($int < $min || $int > $max) {
        return "{$label} must be between {$min} and {$max}.";
    }
    return null;
}

function validate_enum(string $value, array $allowed, string $label = 'Selection'): ?string
{
    if (!in_array($value, $allowed, true)) {
        return "Invalid {$label}.";
    }
    return null;
}

/* ---------- Reference Generators ---------- */

function generate_booking_reference(): string
{
    $chars = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    $max = strlen($chars) - 1;
    $code = '';
    for ($i = 0; $i < 6; $i++) {
        $code .= $chars[random_int(0, $max)];
    }
    return 'CT-' . $code;
}

function generate_invoice_reference(int $sequence): string
{
    return sprintf('INV-%s-%05d', date('Y'), $sequence);
}

/* ---------- Simulated Email Log (/storage/emails.log) ---------- */

function send_mail(string $toEmail, string $toName, string $subject, string $body): bool
{
    $cleanEmail   = str_replace(["\r", "\n"], '', trim($toEmail));
    $cleanName    = str_replace(["\r", "\n"], '', trim($toName));
    $cleanSubject = str_replace(["\r", "\n"], '', trim($subject));

    $storageDir = dirname(__DIR__) . '/storage';
    if (!is_dir($storageDir)) {
        @mkdir($storageDir, 0750, true);
    }

    $logFile = $storageDir . '/emails.log';
    $entry = str_repeat('=', 72) . "\n"
        . 'Timestamp: ' . date('Y-m-d H:i:s T') . "\n"
        . 'To: ' . $cleanName . ' <' . $cleanEmail . ">\n"
        . 'Subject: ' . $cleanSubject . "\n"
        . str_repeat('-', 72) . "\n"
        . trim($body) . "\n\n";

    return file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX) !== false;
}
