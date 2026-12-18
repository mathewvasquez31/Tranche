<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$pageTitle       = $pageTitle ?? 'Celestia Travels and Tours';
$bodyClass       = $bodyClass ?? 'booking-page';
$pageDescription = $pageDescription ?? 'Celestia Travels and Tours — Teyvat tour packages, live departure booking, and customer/director portals.';
$isFullBleedPage = $isFullBleedPage ?? false;
$activeUser      = current_user();
$flashes         = consume_flashes();
$currentScript   = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= e($pageDescription) ?>">
  <title><?= e($pageTitle) ?> | Celestia Travels and Tours</title>
  <link rel="stylesheet" href="<?= e(url('css/styles.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('css/portal.css')) ?>">
</head>
<body class="<?= e($bodyClass) ?>">

<header class="header">
  <a href="<?= e(url('about.php')) ?>" class="logo">
    <img src="<?= e(url('assets/homepage/teyvat_logo_light.png')) ?>" alt="Celestia Travels and Tours logo" class="logo-img">
  </a>

  <input type="checkbox" id="nav-check" class="nav-check" aria-label="Toggle navigation menu">
  <label for="nav-check" class="nav-toggle" aria-hidden="true"><span></span><span></span><span></span></label>

  <nav class="nav" aria-label="Main">
    <?php if ($activeUser && $activeUser['Role'] === 'Director'): ?>
      <a href="<?= e(url('director/dashboard.php')) ?>" class="<?= $currentScript === 'dashboard.php' ? 'is-active' : '' ?>">Dashboard</a>
      <a href="<?= e(url('director/packages.php')) ?>" class="<?= $currentScript === 'packages.php' ? 'is-active' : '' ?>">Packages</a>
      <a href="<?= e(url('director/departures.php')) ?>" class="<?= $currentScript === 'departures.php' ? 'is-active' : '' ?>">Departures</a>
      <a href="<?= e(url('director/passengers.php')) ?>" class="<?= $currentScript === 'passengers.php' ? 'is-active' : '' ?>">Passengers</a>
      <a href="<?= e(url('director/inquiries.php')) ?>" class="<?= $currentScript === 'inquiries.php' ? 'is-active' : '' ?>">Inquiries</a>
      <a href="<?= e(url('catalog.php')) ?>" class="<?= $currentScript === 'catalog.php' ? 'is-active' : '' ?>">Catalog</a>
    <?php elseif ($activeUser && $activeUser['Role'] === 'Customer'): ?>
      <a href="<?= e(url('about.php')) ?>" class="<?= $currentScript === 'about.php' ? 'is-active' : '' ?>">Home</a>
      <a href="<?= e(url('catalog.php')) ?>" class="<?= ($currentScript === 'catalog.php' || $currentScript === 'package.php') ? 'is-active' : '' ?>">Catalog</a>
      <a href="<?= e(url('about.php#destinations')) ?>">Destinations</a>
      <a href="<?= e(url('customer/my_bookings.php')) ?>" class="<?= ($currentScript === 'my_bookings.php' || $currentScript === 'booking_view.php') ? 'is-active' : '' ?>">My Bookings</a>
      <a href="<?= e(url('customer/book.php')) ?>" class="<?= $currentScript === 'book.php' ? 'is-active' : '' ?>">Book a Trip</a>
    <?php else: ?>
      <a href="<?= e(url('about.php')) ?>" class="<?= $currentScript === 'about.php' ? 'is-active' : '' ?>">Home</a>
      <a href="<?= e(url('catalog.php')) ?>" class="<?= ($currentScript === 'catalog.php' || $currentScript === 'package.php') ? 'is-active' : '' ?>">Catalog</a>
      <a href="<?= e(url('about.php#destinations')) ?>">Destinations</a>
      <a href="<?= e(url('about.php#contact')) ?>">Contact</a>
      <a href="<?= e(url('login.php')) ?>" class="<?= $currentScript === 'login.php' ? 'is-active' : '' ?>">Login</a>
      <a href="<?= e(url('register.php')) ?>" class="<?= $currentScript === 'register.php' ? 'is-active' : '' ?>">Register</a>
    <?php endif; ?>
  </nav>

  <?php if ($activeUser): ?>
    <div class="user-nav-pill">
      <span class="user-nav-name"><?= e($activeUser['FullName']) ?> (<?= e($activeUser['Role']) ?>)</span>
      <a href="<?= e(url('logout.php')) ?>" class="book-btn">Log Out</a>
    </div>
  <?php else: ?>
    <a href="#trip-status-modal" class="book-btn">Check Your Trip Status &rarr;</a>
  <?php endif; ?>
</header>

<?php if ($isFullBleedPage): ?>
<main>
  <?php if (!empty($flashes)): ?>
    <div class="portal-container" style="padding-top: 18px;">
      <?php foreach ($flashes as $flash): ?>
        <?php $cls = $flash['type'] === 'success' ? 'alert-success' : ($flash['type'] === 'warn' ? 'alert-warn' : 'alert-error'); ?>
        <div class="alert <?= e($cls) ?>" role="status"><?= e($flash['message']) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php else: ?>
<main class="portal-main">
  <div class="portal-container">
    <?php foreach ($flashes as $flash): ?>
      <?php $cls = $flash['type'] === 'success' ? 'alert-success' : ($flash['type'] === 'warn' ? 'alert-warn' : 'alert-error'); ?>
      <div class="alert <?= e($cls) ?>" role="status"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>
<?php endif; ?>
