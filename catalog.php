<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/catalog_service.php';

$pdo     = get_pdo();
$nations = get_all_nations($pdo);

$filters = [
    'nation'         => trim((string) ($_GET['nation'] ?? '')),
    'price_range'    => trim((string) ($_GET['price_range'] ?? '')),
    'duration'       => trim((string) ($_GET['duration'] ?? '')),
    'month'          => trim((string) ($_GET['month'] ?? '')),
    'available_only' => (isset($_GET['available_only']) && $_GET['available_only'] === '1') ? '1' : '',
];

$packages = get_public_catalog_packages($pdo, $filters);

$durations = $pdo->query('SELECT DISTINCT DurationDays FROM TOURPACKAGE WHERE IsActive = 1 ORDER BY DurationDays ASC')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Tour Package Catalog';
require __DIR__ . '/includes/header.php';
?>

<div class="portal-header-bar">
  <div>
    <p class="eyebrow">Explore Teyvat</p>
    <h1 class="portal-title">Tour Package Catalog</h1>
    <p class="portal-subtitle">Browse active curated tours across all seven nations. Filter by nation, budget, duration, departure month, or live slot availability.</p>
  </div>
  <a href="<?= e(url('about.php#destinations')) ?>" class="btn btn-light">&larr; Nation Highlights</a>
</div>

<div class="portal-card">
  <form method="get" action="<?= e(url('catalog.php')) ?>" class="filter-bar">
    <div class="form-field" style="margin-bottom: 0;">
      <label for="f-nation">Nation</label>
      <select id="f-nation" name="nation" class="form-input">
        <option value="">All Nations</option>
        <?php foreach ($nations as $n): ?>
          <option value="<?= e((string) $n['NationID']) ?>" <?= ($filters['nation'] === (string) $n['NationID']) ? 'selected' : '' ?>>
            <?= e($n['NationName']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-field" style="margin-bottom: 0;">
      <label for="f-price">Price Range</label>
      <select id="f-price" name="price_range" class="form-input">
        <option value="">Any Price</option>
        <option value="under_15000" <?= $filters['price_range'] === 'under_15000' ? 'selected' : '' ?>>Under ₱15,000</option>
        <option value="15000_18000" <?= $filters['price_range'] === '15000_18000' ? 'selected' : '' ?>>₱15,000 – ₱18,000</option>
        <option value="above_18000" <?= $filters['price_range'] === 'above_18000' ? 'selected' : '' ?>>Above ₱18,000</option>
      </select>
    </div>

    <div class="form-field" style="margin-bottom: 0;">
      <label for="f-duration">Duration</label>
      <select id="f-duration" name="duration" class="form-input">
        <option value="">Any Duration</option>
        <?php foreach ($durations as $dDays): ?>
          <?php $dInt = (int) $dDays; ?>
          <option value="<?= e((string) $dInt) ?>" <?= ($filters['duration'] === (string) $dInt) ? 'selected' : '' ?>>
            <?= e((string) $dInt) ?>D / <?= e((string) max(0, $dInt - 1)) ?>N (<?= e((string) $dInt) ?> days)
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-field" style="margin-bottom: 0;">
      <label for="f-month">Departure Month</label>
      <input type="month" id="f-month" name="month" class="form-input" value="<?= e($filters['month']) ?>">
    </div>

    <div class="form-field" style="margin-bottom: 0;">
      <label class="lead-radio" style="padding: 10px 0;">
        <input type="checkbox" name="available_only" value="1" <?= $filters['available_only'] === '1' ? 'checked' : '' ?>>
        With available slots only
      </label>
    </div>

    <div class="action-row">
      <button type="submit" class="btn btn-dark btn-xs">Apply Filters</button>
      <a href="<?= e(url('catalog.php')) ?>" class="btn btn-light btn-xs">Clear</a>
    </div>
  </form>

  <?php if (empty($packages)): ?>
    <div class="empty-state">
      <p>No active tour packages matched your selected filters.</p>
      <a href="<?= e(url('catalog.php')) ?>" class="btn btn-dark btn-xs">Reset All Filters</a>
    </div>
  <?php else: ?>
    <div class="grid-3" style="gap: 20px;">
      <?php foreach ($packages as $pkg): ?>
        <?php
          $durDays   = (int) $pkg['DurationDays'];
          $nights    = max(0, $durDays - 1);
          $hasNext   = !empty($pkg['next_departure']);
          $slotsLeft = (int) $pkg['slots_left'];
        ?>
        <article class="portal-card-white" style="display: flex; flex-direction: column; justify-content: space-between; margin-bottom: 0; padding: 0; overflow: hidden;">
          <div>
            <img
              src="<?= e(url((string) $pkg['ImagePath'])) ?>"
              alt="<?= e($pkg['PackageName']) ?>"
              style="width: 100%; height: 190px; object-fit: cover; display: block;"
              loading="lazy"
            >
            <div style="padding: 18px 20px 10px;">
              <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 6px;">
                <span class="badge badge-pending"><?= e($pkg['NationName']) ?></span>
                <span style="font-size: 12px; font-weight: 600; color: var(--color-text-muted);"><?= e("{$durDays}D / {$nights}N") ?></span>
              </div>
              <h2 style="margin: 0 0 8px; font-family: var(--font-heading); font-size: 22px; color: var(--color-primary);">
                <?= e($pkg['PackageName']) ?>
              </h2>
              <p style="margin: 0 0 12px; font-size: 13px; color: var(--color-text-muted); line-height: 1.5;">
                <?= e(mb_strimwidth((string) $pkg['Description'], 0, 120, '...', 'UTF-8')) ?>
              </p>
            </div>
          </div>

          <div style="padding: 12px 20px 18px; border-top: 1px solid rgba(194, 155, 75, 0.25); background: rgba(251, 245, 233, 0.45);">
            <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 8px;">
              <strong style="font-size: 18px; color: var(--color-primary);"><?= e(peso($pkg['PricePerPerson'])) ?></strong>
              <span style="font-size: 12px; color: var(--color-text-muted);">per person</span>
            </div>

            <p style="margin: 0 0 12px; font-size: 12px; color: var(--color-primary);">
              <strong>Next Departure:</strong>
              <?php if ($hasNext): ?>
                <?= e(format_date_range((string) $pkg['next_departure'], (string) $pkg['next_end_date'])) ?>
                &middot;
                <?php if ($slotsLeft <= 0): ?>
                  <span class="badge badge-rejected">Fully booked</span>
                <?php elseif ($slotsLeft <= 3): ?>
                  <span class="badge badge-awaiting"><?= e((string) $slotsLeft) ?> slots left</span>
                <?php else: ?>
                  <span class="badge badge-confirmed"><?= e((string) $slotsLeft) ?> slots left</span>
                <?php endif; ?>
              <?php else: ?>
                <span>No upcoming open departure</span>
              <?php endif; ?>
            </p>

            <a href="<?= e(url('package.php?id=' . (int) $pkg['PackageID'])) ?>" class="btn btn-dark btn-xs" style="width: 100%; justify-content: center;">
              View Details &amp; Departures &rarr;
            </a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
