<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/booking_service.php';

$user = require_role('Director');
$pdo  = get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action    = (string) ($_POST['action'] ?? '');
    $bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT) ?: 0;

    if ($action === 'mark_expired' && $bookingId > 0) {
        $res = director_mark_expired($pdo, $bookingId, (int) $user['UserID']);
        if ($res['ok']) {
            set_flash('success', $res['message']);
        } else {
            set_flash('error', implode(' ', $res['errors']));
        }
        redirect('director/dashboard.php');
    }
}

$filters = [
    'q'          => trim((string) ($_GET['q'] ?? '')),
    'status'     => trim((string) ($_GET['status'] ?? '')),
    'package_id' => trim((string) ($_GET['package_id'] ?? '')),
    'date_from'  => trim((string) ($_GET['date_from'] ?? '')),
    'date_to'    => trim((string) ($_GET['date_to'] ?? '')),
];

$sortKey = (string) ($_GET['sort'] ?? 'default');
$sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

$kpis           = get_director_kpis($pdo);
$packages       = get_director_packages_filter_list($pdo);
$queue          = get_director_booking_queue($pdo, $filters, $sortKey, $sortDir);
$unpaidBookings = get_director_unpaid_bookings($pdo);

function sort_link(string $key, string $label, string $currentSort, string $currentDir, array $filters): string
{
    $nextDir = ($currentSort === $key && $currentDir === 'ASC') ? 'DESC' : 'ASC';
    $params  = array_filter(array_merge($filters, ['sort' => $key, 'dir' => $nextDir]), static fn ($v) => $v !== '');
    $href    = url('director/dashboard.php') . '?' . http_build_query($params);
    $arrow   = $currentSort === $key ? ($currentDir === 'ASC' ? ' ▲' : ' ▼') : '';
    return '<a href="' . e($href) . '">' . e($label . $arrow) . '</a>';
}

$pageTitle = 'Director Dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="portal-header-bar">
  <div>
    <p class="eyebrow">Director Portal</p>
    <h1 class="portal-title">Operations Dashboard</h1>
    <p class="portal-subtitle">Live KPIs, searchable booking queue, and unpaid payment monitoring.</p>
  </div>
</div>

<!-- 5 Live KPI Cards -->
<div class="kpi-grid">
  <div class="kpi-card">
    <p class="kpi-label">Total Bookings</p>
    <p class="kpi-value"><?= e((string) $kpis['total_bookings']) ?></p>
  </div>
  <div class="kpi-card">
    <p class="kpi-label">Pending Bookings</p>
    <p class="kpi-value"><?= e((string) $kpis['pending_bookings']) ?></p>
  </div>
  <div class="kpi-card">
    <p class="kpi-label">Confirmed Bookings</p>
    <p class="kpi-value"><?= e((string) $kpis['confirmed_bookings']) ?></p>
  </div>
  <div class="kpi-card">
    <p class="kpi-label">Active Packages</p>
    <p class="kpi-value"><?= e((string) $kpis['active_packages']) ?></p>
  </div>
  <div class="kpi-card">
    <p class="kpi-label">Total Revenue</p>
    <p class="kpi-value"><?= e(peso($kpis['total_revenue'])) ?></p>
  </div>
</div>

<!-- Booking Queue -->
<div class="portal-card">
  <h2 class="portal-section-title">Booking Queue (<?= e((string) count($queue)) ?>)</h2>

  <form method="get" action="<?= e(url('director/dashboard.php')) ?>" class="filter-bar">
    <div class="form-field" style="margin: 0;">
      <label for="q">Search (Ref, Name, Email)</label>
      <input class="form-input" type="text" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="CT-..., INV-..., name, email">
    </div>
    <div class="form-field" style="margin: 0;">
      <label for="status">Status</label>
      <select class="form-input" id="status" name="status">
        <option value="">All statuses</option>
        <?php foreach (ALL_BOOKING_STATUSES as $st): ?>
          <option value="<?= e($st) ?>" <?= ($filters['status'] === $st) ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-field" style="margin: 0;">
      <label for="package_id">Package</label>
      <select class="form-input" id="package_id" name="package_id">
        <option value="">All packages</option>
        <?php foreach ($packages as $pkg): ?>
          <option value="<?= e((string) $pkg['PackageID']) ?>" <?= ($filters['package_id'] === (string) $pkg['PackageID']) ? 'selected' : '' ?>>
            <?= e($pkg['PackageName']) ?><?= ((int) $pkg['IsActive'] === 0) ? ' (Inactive)' : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-field" style="margin: 0;">
      <label for="date_from">Departure From</label>
      <input class="form-input" type="date" id="date_from" name="date_from" value="<?= e($filters['date_from']) ?>">
    </div>
    <div class="form-field" style="margin: 0;">
      <label for="date_to">Departure To</label>
      <input class="form-input" type="date" id="date_to" name="date_to" value="<?= e($filters['date_to']) ?>">
    </div>
    <div class="action-row">
      <button type="submit" class="btn btn-dark btn-sm">Apply</button>
      <a href="<?= e(url('director/dashboard.php')) ?>" class="btn btn-light btn-sm">Reset</a>
    </div>
  </form>

  <?php if (empty($queue)): ?>
    <div class="empty-state">
      <p>No bookings match the current search and filter criteria.</p>
      <?php if ($filters['q'] !== '' || $filters['status'] !== '' || $filters['package_id'] !== '' || $filters['date_from'] !== '' || $filters['date_to'] !== ''): ?>
        <a href="<?= e(url('director/dashboard.php')) ?>" class="btn btn-dark btn-xs">Reset Search &amp; Filters</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="portal-table">
        <thead>
          <tr>
            <th><?= sort_link('booking_ref', 'Booking Ref', $sortKey, $sortDir, $filters) ?></th>
            <th><?= sort_link('invoice_ref', 'Invoice Ref', $sortKey, $sortDir, $filters) ?></th>
            <th><?= sort_link('customer', 'Customer', $sortKey, $sortDir, $filters) ?></th>
            <th><?= sort_link('package', 'Package', $sortKey, $sortDir, $filters) ?></th>
            <th><?= sort_link('travel_date', 'Departure Dates', $sortKey, $sortDir, $filters) ?></th>
            <th><?= sort_link('passengers', 'Pax', $sortKey, $sortDir, $filters) ?></th>
            <th><?= sort_link('status', 'Status', $sortKey, $sortDir, $filters) ?></th>
            <th><?= sort_link('total', 'Total', $sortKey, $sortDir, $filters) ?></th>
            <th><?= sort_link('created', 'Created', $sortKey, $sortDir, $filters) ?></th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($queue as $row): ?>
            <tr>
              <td><strong><?= e($row['BookingReference']) ?></strong></td>
              <td><?= e($row['InvoiceReference']) ?></td>
              <td><?= e($row['CustomerName']) ?><br><small><?= e($row['CustomerEmail']) ?></small></td>
              <td><?= e($row['NationName']) ?><br><small><?= e($row['PackageName']) ?></small></td>
              <td><?= e(format_date_range($row['TravelDate'], $row['EndDate'])) ?></td>
              <td><?= e((string) $row['passenger_count']) ?></td>
              <td><span class="badge <?= e(status_badge_class($row['BookingStatus'])) ?>"><?= e($row['BookingStatus']) ?></span></td>
              <td><strong><?= e(peso($row['TotalAmount'])) ?></strong></td>
              <td><small><?= e(format_datetime_display($row['CreatedAt'])) ?></small></td>
              <td>
                <a href="<?= e(url('director/booking_view.php?id=' . (int) $row['BookingID'])) ?>" class="btn btn-dark btn-xs">Manage</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- Unpaid Bookings List -->
<div class="portal-card">
  <h2 class="portal-section-title">Unpaid Bookings (Awaiting Payment: <?= e((string) count($unpaidBookings)) ?>)</h2>
  <?php if (empty($unpaidBookings)): ?>
    <div class="empty-state"><p>No bookings are currently awaiting payment.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="portal-table">
        <thead>
          <tr>
            <th>Booking Ref</th>
            <th>Invoice Ref</th>
            <th>Customer</th>
            <th>Package</th>
            <th>Invoice Total</th>
            <th>Payment Deadline</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($unpaidBookings as $ub): ?>
            <tr>
              <td><strong><?= e($ub['BookingReference']) ?></strong></td>
              <td><?= e($ub['InvoiceReference']) ?></td>
              <td><?= e($ub['CustomerName']) ?><br><small><?= e($ub['CustomerEmail']) ?></small></td>
              <td><?= e($ub['PackageName']) ?></td>
              <td><strong><?= e(peso($ub['TotalAmount'])) ?></strong></td>
              <td>
                <?= e(format_datetime_display($ub['DueDate'])) ?>
                <?php if ((int) $ub['is_overdue'] === 1): ?>
                  <span class="badge badge-overdue">OVERDUE</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="action-row">
                  <a href="<?= e(url('director/booking_view.php?id=' . (int) $ub['BookingID'])) ?>" class="btn btn-light btn-xs">Details</a>
                  <form method="post" action="<?= e(url('director/dashboard.php')) ?>" onsubmit="return confirm('Mark this booking Expired and free its slots?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="mark_expired">
                    <input type="hidden" name="booking_id" value="<?= e((string) $ub['BookingID']) ?>">
                    <button type="submit" class="btn btn-danger btn-xs">Mark as Expired</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
