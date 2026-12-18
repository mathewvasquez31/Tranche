<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$existingUser = current_user();
if ($existingUser !== null) {
    redirect($existingUser['Role'] === 'Director' ? 'director/dashboard.php' : 'customer/my_bookings.php');
}

$errors      = [];
$fieldErrors = ['full_name' => '', 'email' => '', 'mobile_number' => '', 'password' => '', 'confirm_password' => ''];
$fullName    = '';
$email       = '';
$mobile      = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email    = trim((string) ($_POST['email'] ?? ''));
    $mobile   = trim((string) ($_POST['mobile_number'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');

    if ($err = validate_name($fullName, 2, 100)) {
        $errors[] = $err;
        $fieldErrors['full_name'] = $err;
    }
    if ($err = validate_email_addr($email, 100)) {
        $errors[] = $err;
        $fieldErrors['email'] = $err;
    }
    if ($err = validate_ph_mobile($mobile)) {
        $errors[] = $err;
        $fieldErrors['mobile_number'] = $err;
    }
    if (strlen($password) < 8 || strlen($password) > 72) {
        $err = 'Password must be between 8 and 72 characters.';
        $errors[] = $err;
        $fieldErrors['password'] = $err;
    }
    if ($password !== $confirm) {
        $err = 'Passwords do not match.';
        $errors[] = $err;
        $fieldErrors['confirm_password'] = $err;
    }

    if (empty($errors)) {
        $pdo = get_pdo();
        $dupStmt = $pdo->prepare('SELECT UserID FROM USER WHERE Email = ? LIMIT 1');
        $dupStmt->execute([$email]);
        if ($dupStmt->fetch()) {
            $err = 'An account with that email address already exists.';
            $errors[] = $err;
            $fieldErrors['email'] = $err;
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            try {
                $ins = $pdo->prepare(
                    "INSERT INTO USER (FullName, Email, MobileNumber, PasswordHash, Role, CreatedAt, LastLogin)
                     VALUES (?, ?, ?, ?, 'Customer', NOW(), NOW())"
                );
                $ins->execute([$fullName, $email, $mobile, $hash]);
                $newId = (int) $pdo->lastInsertId();

                login_user([
                    'UserID'       => $newId,
                    'Role'         => 'Customer',
                    'FullName'     => $fullName,
                    'Email'        => $email,
                    'MobileNumber' => $mobile,
                ]);

                send_mail(
                    $email,
                    $fullName,
                    'Welcome to Celestia Travels and Tours',
                    "Hello {$fullName},\n\n"
                    . "Your customer account is now active.\n"
                    . "You can browse our tour catalog and submit bookings anytime.\n\n"
                    . "Safe travels across Teyvat,\nCelestia Travels and Tours"
                );

                set_flash('success', 'Account registered! Welcome to Celestia Travels and Tours.');
                redirect('customer/my_bookings.php');
            } catch (PDOException $ex) {
                if ((string) $ex->getCode() === '23000') {
                    $err = 'An account with that email address already exists.';
                    $errors[] = $err;
                    $fieldErrors['email'] = $err;
                } else {
                    $errors[] = 'Unable to create account right now.';
                }
            }
        }
    }
}

$pageTitle = 'Register';
require __DIR__ . '/includes/header.php';
?>

<div class="portal-card" style="max-width: 560px; margin: 24px auto;">
  <p class="eyebrow">Traveler Registration</p>
  <h1 class="portal-title" style="font-size: 32px;">Create Your Account</h1>
  <p class="portal-subtitle">Register as a Customer to book departures, track invoices, and manage traveler manifests.</p>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error" role="alert" style="margin-top: 16px;">
      <ul>
        <?php foreach ($errors as $err): ?>
          <li><?= e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form id="register-form" method="post" action="<?= e(url('register.php')) ?>" style="margin-top: 18px;" novalidate>
    <?= csrf_field() ?>

    <div class="form-field">
      <label for="full_name">Full Name <span class="required">*</span></label>
      <input
        class="form-input"
        type="text"
        id="full_name"
        name="full_name"
        maxlength="100"
        value="<?= e($fullName) ?>"
        autocomplete="name"
        aria-describedby="err-reg-name"
        <?= $fieldErrors['full_name'] !== '' ? 'aria-invalid="true"' : '' ?>
        required
      >
      <p class="field-error" id="err-reg-name" aria-live="polite"><?= e($fieldErrors['full_name']) ?></p>
    </div>

    <div class="grid-2">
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
          aria-describedby="err-reg-email"
          <?= $fieldErrors['email'] !== '' ? 'aria-invalid="true"' : '' ?>
          required
        >
        <p class="field-error" id="err-reg-email" aria-live="polite"><?= e($fieldErrors['email']) ?></p>
      </div>

      <div class="form-field">
        <label for="mobile_number">PH Mobile Number <span class="required">*</span></label>
        <input
          class="form-input"
          type="tel"
          id="mobile_number"
          name="mobile_number"
          maxlength="20"
          value="<?= e($mobile) ?>"
          placeholder="09XXXXXXXXX or +639XXXXXXXXX"
          autocomplete="tel"
          aria-describedby="err-reg-mobile"
          <?= $fieldErrors['mobile_number'] !== '' ? 'aria-invalid="true"' : '' ?>
          required
        >
        <p class="field-error" id="err-reg-mobile" aria-live="polite"><?= e($fieldErrors['mobile_number']) ?></p>
      </div>
    </div>

    <div class="grid-2">
      <div class="form-field">
        <label for="password">Password (min 8 chars) <span class="required">*</span></label>
        <input
          class="form-input"
          type="password"
          id="password"
          name="password"
          minlength="8"
          maxlength="72"
          autocomplete="new-password"
          aria-describedby="err-reg-password"
          <?= $fieldErrors['password'] !== '' ? 'aria-invalid="true"' : '' ?>
          required
        >
        <p class="field-error" id="err-reg-password" aria-live="polite"><?= e($fieldErrors['password']) ?></p>
      </div>

      <div class="form-field">
        <label for="confirm_password">Confirm Password <span class="required">*</span></label>
        <input
          class="form-input"
          type="password"
          id="confirm_password"
          name="confirm_password"
          minlength="8"
          maxlength="72"
          autocomplete="new-password"
          aria-describedby="err-reg-confirm"
          <?= $fieldErrors['confirm_password'] !== '' ? 'aria-invalid="true"' : '' ?>
          required
        >
        <p class="field-error" id="err-reg-confirm" aria-live="polite"><?= e($fieldErrors['confirm_password']) ?></p>
      </div>
    </div>

    <div class="action-row" style="margin-top: 16px; justify-content: space-between;">
      <button type="submit" class="btn btn-dark">Register Account &rarr;</button>
      <a href="<?= e(url('login.php')) ?>" class="btn btn-light">Already registered? Log In</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
