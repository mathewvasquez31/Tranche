<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/catalog_service.php';

$pdo = get_pdo();
$packageId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$package   = $packageId > 0 ? get_public_package_detail($pdo, $packageId) : null;

if (!$package) {
    http_response_code(404);
    $pageTitle = 'Package Not Found';
    require __DIR__ . '/includes/header.php';
    echo '<div class="portal-card"><div class="empty-state"><h1 class="portal-title" style="font-size:28px;margin-bottom:8px;">Package Not Found</h1><p>This tour package does not exist or is currently inactive.</p><a href="' . e(url('catalog.php')) . '" class="btn btn-dark btn-sm">Back to Catalog</a></div></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$activeUser = current_user();
$durDays    = (int) $package['DurationDays'];
$nights     = max(0, $durDays - 1);

$inclusions = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $package['Inclusions']) ?: [])));
$exclusions = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($package['Exclusions'] ?? '')) ?: [])));

$pageTitle = $package['PackageName'];
require __DIR__ . '/includes/header.php';
?>

<div class="portal-header-bar">
  <div>
    <p class="eyebrow"><?= e($package['NationName']) ?> Tour Package</p>
    <h1 class="portal-title"><?= e($package['PackageName']) ?></h1>
    <p class="portal-subtitle">
      <?= e("{$durDays} Days / {$nights} Nights") ?> &middot;
      <strong><?= e(peso($package['PricePerPerson'])) ?></strong> per person
    </p>
  </div>
  <a href="<?= e(url('catalog.php')) ?>" class="btn btn-light">&larr; Back to Catalog</a>
</div>

<div class="portal-card">
  <div class="grid-2" style="align-items: start;">
    <div>
      <img
        src="<?= e(url((string) $package['ImagePath'])) ?>"
        alt="<?= e($package['PackageName']) ?>"
        style="width: 100%; max-height: 340px; object-fit: cover; border-radius: 14px; border: 1.5px solid var(--color-gold);"
      >
    </div>

    <div class="portal-card-white" style="margin-bottom: 0;">
      <h2 class="portal-section-title">Overview &amp; Inclusions</h2>
      <p style="margin-top: 0; line-height: 1.6;"><?= e($package['Description']) ?></p>

      <p style="font-size: 20px; margin: 14px 0;">
        <strong><?= e(peso($package['PricePerPerson'])) ?></strong>
        <span style="font-size: 13px; color: var(--color-text-muted);">per traveler &middot; full payment only</span>
      </p>

      <h3 style="margin: 14px 0 8px; font-size: 15px; color: var(--color-primary);">Package Inclusions</h3>
      <ul style="margin: 0 0 12px 18px; line-height: 1.6;">
        <?php foreach ($inclusions as $inc): ?>
          <li><?= e($inc) ?></li>
        <?php endforeach; ?>
      </ul>

      <?php if (!empty($exclusions)): ?>
        <h3 style="margin: 14px 0 8px; font-size: 15px; color: var(--color-primary);">Exclusions</h3>
        <ul style="margin: 0 0 0 18px; line-height: 1.6; color: var(--color-text-muted);">
          <?php foreach ($exclusions as $exc): ?>
            <li><?= e($exc) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Itinerary -->
<div class="portal-card">
  <h2 class="portal-section-title">Tour Itinerary</h2>
  <?php if (empty($package['itinerary'])): ?>
    <div class="empty-state"><p>Detailed itinerary stops will be confirmed prior to departure.</p></div>
  <?php else: ?>
    <div class="grid-3">
      <?php foreach ($package['itinerary'] as $stop): ?>
        <div class="portal-card-white" style="margin-bottom: 0;">
          <span class="badge badge-pending">Day <?= e((string) $stop['DayNumber']) ?></span>
          <h3 style="margin: 10px 0 6px; font-family: var(--font-heading); font-size: 19px; color: var(--color-primary);">
            <?= e($stop['Destination']) ?>
          </h3>
          <p style="margin: 0; font-size: 13px; line-height: 1.5; color: var(--color-text-muted);">
            <?= e($stop['ActivityDescription']) ?>
          </p>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<!-- Upcoming Departures -->
<div class="portal-card" id="departures">
  <h2 class="portal-section-title">Upcoming Departures &amp; Live Slot Availability</h2>
  <?php if (empty($package['departures'])): ?>
    <div class="empty-state">
      <p>There are no upcoming open departures scheduled for this package right now.</p>
      <a href="<?= e(url('catalog.php')) ?>" class="btn btn-light btn-xs">Explore Other Packages</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="portal-table">
        <thead>
          <tr>
            <th>Travel Dates</th>
            <th>Capacity</th>
            <th>Slots Left</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($package['departures'] as $dep): ?>
            <?php
              $depId     = (int) $dep['DepartureID'];
              $slotsLeft = max(0, (int) $dep['slots_left']);
              $isFull    = $slotsLeft <= 0;
            ?>
            <tr>
              <td><strong><?= e(format_date_range((string) $dep['TravelDate'], (string) $dep['EndDate'])) ?></strong></td>
              <td><?= e((string) $dep['Capacity']) ?> travelers</td>
              <td>
                <?php if ($isFull): ?>
                  <span class="badge badge-rejected">Fully booked</span>
                <?php elseif ($slotsLeft <= 3): ?>
                  <span class="badge badge-awaiting"><?= e((string) $slotsLeft) ?> slots left</span>
                <?php else: ?>
                  <span class="badge badge-confirmed"><?= e((string) $slotsLeft) ?> slots left</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($isFull): ?>
                  <span style="color: var(--color-text-muted); font-size: 12px;">Not selectable</span>
                <?php elseif ($activeUser && $activeUser['Role'] === 'Customer'): ?>
                  <a href="<?= e(url('customer/book.php?departure=' . $depId)) ?>" class="btn btn-dark btn-xs">Book This Departure &rarr;</a>
                <?php elseif ($activeUser && $activeUser['Role'] === 'Director'): ?>
                  <span style="color: var(--color-text-muted); font-size: 12px;">Log in as Customer to book</span>
                <?php else: ?>
                  <a href="<?= e(url('login.php?next=' . urlencode('customer/book.php?departure=' . $depId))) ?>" class="btn btn-dark btn-xs">Log in to Book &rarr;</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
