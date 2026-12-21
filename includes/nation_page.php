<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/catalog_service.php';

/**
 * Shared renderer for the 7 root nation pages (mondstadt.php .. snezhnaya.php).
 * Reuses the shared header/footer while preserving each nation's exact visual theme.
 */
if (!isset($nationConfig) || !is_array($nationConfig)) {
    http_response_code(500);
    exit('Nation configuration missing.');
}

$pdo        = get_pdo();
$activeUser = current_user();
$pkg        = get_nation_page_data($pdo, $nationConfig['nation']);

$durDays = $pkg ? (int) $pkg['DurationDays'] : (int) $nationConfig['fallback_days'];
$nights  = max(0, $durDays - 1);
$price   = $pkg ? (float) $pkg['PricePerPerson'] : (float) $nationConfig['fallback_price'];
$photo   = $pkg ? (string) $pkg['ImagePath'] : (string) $nationConfig['fallback_photo'];

$inclusions = $pkg
    ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $pkg['Inclusions']) ?: [])))
    : ['Round-trip transportation', 'Guided tour of featured stops', 'Selected local food experience', 'Travel assistance & support'];

$nextDep = ($pkg && !empty($pkg['departures'])) ? $pkg['departures'][0] : null;

$pageTitle       = $nationConfig['nation'];
$pageDescription = $nationConfig['meta_desc'];
$bodyClass       = '';
$isFullBleedPage = true;
require __DIR__ . '/header.php';
?>

  <div class="nation-page <?= e($nationConfig['theme_class']) ?>"<?= !empty($nationConfig['theme_style']) ? ' style="' . e($nationConfig['theme_style']) . '"' : '' ?>>

    <!-- ============ HERO ============ -->
    <section class="hero" id="home" style="background-image: url('<?= e(url($nationConfig['hero_bg'])) ?>');">
      <div class="hero-content">
        <img class="hero-icon" src="<?= e(url($nationConfig['element_icon'])) ?>" alt="<?= e($nationConfig['element_alt']) ?>">
        <h1 class="hero-title"><?= e(strtoupper($nationConfig['nation'])) ?></h1>
        <p class="hero-tagline"><?= e($nationConfig['tagline']) ?></p>
      </div>
    </section>

    <!-- ============ ABOUT ============ -->
    <section class="about" id="about">
      <div class="container">
        <h2 class="section-title">
          <img class="title-icon" src="<?= e(url($nationConfig['element_icon'])) ?>" alt="<?= e($nationConfig['element_alt']) ?>">
          <?= e($nationConfig['about_heading']) ?>
        </h2>
        <p class="about-text"><?= e($nationConfig['about_text']) ?></p>
      </div>
    </section>

    <!-- ============ FEATURED STOPS ============ -->
    <section class="stops" id="featured-stops">
      <div class="container">
        <h2 class="section-title">
          <img class="title-icon" src="<?= e(url($nationConfig['element_icon'])) ?>" alt="<?= e($nationConfig['element_alt']) ?>">
          Featured Stops
        </h2>

        <div class="stops-grid">
          <?php foreach ($nationConfig['stops'] as $stop): ?>
            <article class="stop-card">
              <img src="<?= e(url($stop['img'])) ?>" alt="<?= e($stop['alt']) ?>" loading="lazy">
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- ============ TOUR PACKAGE ============ -->
    <?php if ($pkg): ?>
    <section class="package" id="package">
      <div class="container">
        <div class="package-card">
          <img class="package-photo" src="<?= e(url($photo)) ?>" alt="<?= e($nationConfig['nation']) ?> tour package" loading="lazy">

          <div class="package-info">
            <div class="package-header">
              <img class="title-icon" src="<?= e(url($nationConfig['element_icon'])) ?>" alt="<?= e($nationConfig['element_alt']) ?>">
              <h2 class="package-title"><?= e($pkg ? $pkg['PackageName'] : ($nationConfig['nation'] . ' Tour Package')) ?></h2>
              <span class="package-badge"><?= e("{$durDays}D / {$nights}N") ?></span>
            </div>

            <p class="package-price"><?= e(peso($price)) ?> <span>/ head</span></p>

            <?php if ($nextDep): ?>
              <?php $nextSlots = max(0, (int) $nextDep['slots_left']); ?>
              <p style="margin: -10px 0 14px; font-size: 13px; color: var(--color-primary);">
                <strong>Next Departure:</strong> <?= e(format_date_range((string) $nextDep['TravelDate'], (string) $nextDep['EndDate'])) ?>
                &middot;
                <?php if ($nextSlots > 0): ?>
                  <span class="badge badge-confirmed"><?= e((string) $nextSlots) ?> slots left</span>
                <?php else: ?>
                  <span class="badge badge-rejected">Fully booked</span>
                <?php endif; ?>
              </p>
            <?php endif; ?>

            <h3 class="inclusions-label">Package Inclusions</h3>
            <ul class="inclusions">
              <?php foreach ($inclusions as $inc): ?>
                <li><?= e($inc) ?></li>
              <?php endforeach; ?>
            </ul>

            <a href="<?= e(url('package.php?id=' . (int) $pkg['PackageID'])) ?>" class="btn btn-dark">Book Now! &rarr;</a>
          </div>

          <img class="package-emblem" src="<?= e(url($nationConfig['emblem'])) ?>" alt="sigil" loading="lazy">
        </div>
      </div>
    </section>
    <?php else: ?>
    <section class="package" id="package">
      <div class="container">
        <div class="portal-card" style="text-align: center;">
          <h2 class="package-title"><?= e($nationConfig['nation']) ?> tour packages are coming soon</h2>
          <p class="muted">No tour package is available for this destination yet. Please check back later.</p>
          <a href="<?= e(url('catalog.php')) ?>" class="btn btn-dark">Browse Available Packages &rarr;</a>
        </div>
      </div>
    </section>
    <?php endif; ?>

  </div>

<?php require __DIR__ . '/footer.php'; ?>
