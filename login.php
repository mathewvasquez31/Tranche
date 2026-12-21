<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$existingUser = current_user();
$requestedRole = (string) ($_GET['role'] ?? '');
$nextRaw = trim((string) ($_GET['next'] ?? $_POST['next'] ?? ''));

function safe_next_path(string $raw, string $role): ?string
{
    $raw = ltrim($raw, '/');
    if ($raw === '' || str_contains($raw, '://') || str_starts_with($raw, '//') || str_contains($raw, '\\') || str_contains($raw, '..')) {
        return null;
    }
    if ($role === 'Director' && preg_match('#^director/[a-zA-Z0-9_.\-?=&#]+$#', $raw)) {
        return $raw;
    }
    if ($role === 'Customer' && preg_match('#^(customer/[a-zA-Z0-9_.\-?=&#]+|package\.php\?id=\d+|catalog\.php)$#', $raw)) {
        return $raw;
    }
    return null;
}

if ($existingUser !== null && !($requestedRole === 'Director' && $existingUser['Role'] !== 'Director')) {
    redirect($existingUser['Role'] === 'Director' ? 'director/dashboard.php' : 'customer/my_bookings.php');
}

$errors = [];
$fieldErrors = ['email' => '', 'password' => ''];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email    = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $fieldErrors['email'] = 'Enter a valid email address.';
    }
    if ($password === '') {
        $fieldErrors['password'] = 'Password is required.';
    }

    if ($fieldErrors['email'] !== '' || $fieldErrors['password'] !== '') {
        $errors[] = 'Invalid email or password.';
    } else {
        $pdo = get_pdo();
        $wait = login_locked_for($email);
        $stmt = $pdo->prepare('SELECT UserID, FullName, Email, MobileNumber, PasswordHash, Role FROM USER WHERE Email = ? LIMIT 1');
        $stmt->execute([$email]);
        $userRow = $stmt->fetch();

        if ($wait > 0) {
            $errors[] = 'Too many failed attempts. Please try again in ' . (int) ceil($wait / 60) . ' minute(s).';
        } elseif (!$userRow || !password_verify($password, (string) $userRow['PasswordHash'])) {
            login_failed($email);
            $errors[] = 'Invalid email or password.';
        } else {
            login_cleared($email);
            $pdo->prepare('UPDATE USER SET LastLogin = NOW() WHERE UserID = ?')->execute([(int) $userRow['UserID']]);
            login_user($userRow);

            $safeNext = safe_next_path($nextRaw, (string) $userRow['Role']);
            if ($safeNext !== null) {
                redirect($safeNext);
            }
            redirect($userRow['Role'] === 'Director' ? 'director/dashboard.php' : 'customer/my_bookings.php');
        }
    }
}

$pageTitle = $requestedRole === 'Director' ? 'Director Login' : 'Log In';
require __DIR__ . '/includes/header.php';
?>

<div class="portal-card" style="max-width: 520px; margin: 24px auto;">
  <p class="eyebrow"><?= $requestedRole === 'Director' ? 'Admin Portal Access' : 'Traveler Account' ?></p>
  <h1 class="portal-title" style="font-size: 32px;">
    <?= $requestedRole === 'Director' ? 'Director Log In' : 'Welcome Back, Traveler' ?>
  </h1>
  <p class="portal-subtitle">
    Sign in with your email and password to access <?= $requestedRole === 'Director' ? 'the Director dashboard.' : 'your bookings, invoices, and passenger manifest.' ?>
  </p>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error" role="alert" style="margin-top: 16px;">
      <?php foreach ($errors as $err): ?>
        <p style="margin: 0;"><?= e($err) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <form id="login-form" method="post" action="<?= e(url('login.php' . ($requestedRole === 'Director' ? '?role=Director' : ''))) ?>" style="margin-top: 18px;" novalidate>
    <?= csrf_field() ?>
    <?php if ($nextRaw !== ''): ?>
      <input type="hidden" name="next" value="<?= e($nextRaw) ?>">
    <?php endif; ?>

    <div class="form-field">
      <label for="email">Email Address <span class="required">*</span></label>
      <input
        class="form-input"
        type="email"
        id="email"
        name="email"
        maxlength="100"
        value="<?= e($email) ?>"
        autocomplete="email"
        aria-describedby="err-login-email"
        <?= $fieldErrors['email'] !== '' ? 'aria-invalid="true"' : '' ?>
        required
      >
      <p class="field-error" id="err-login-email" aria-live="polite"><?= e($fieldErrors['email']) ?></p>
    </div>

    <div class="form-field">
      <label for="password">Password <span class="required">*</span></label>
      <input
        class="form-input"
        type="password"
        id="password"
        name="password"
        maxlength="72"
        autocomplete="current-password"
        aria-describedby="err-login-password"
        <?= $fieldErrors['password'] !== '' ? 'aria-invalid="true"' : '' ?>
        required
      >
      <p class="field-error" id="err-login-password" aria-live="polite"><?= e($fieldErrors['password']) ?></p>
    </div>

    <div class="action-row" style="margin-top: 16px; justify-content: space-between;">
      <button type="submit" class="btn btn-dark">Log In &rarr;</button>
      <a href="<?= e(url('register.php')) ?>" class="btn btn-light">Create Customer Account</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
