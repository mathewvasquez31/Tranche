<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/booking_service.php';

$user = require_role('Customer');
$pdo  = get_pdo();

$bookings = get_customer_bookings($pdo, (int) $user['UserID']);

$pageTitle = 'My Bookings';
require __DIR__ . '/../includes/header.php';
?>

<div class="portal-header-bar">
  <div>
    <p class="eyebrow">Customer Portal</p>
    <h1 class="portal-title">My Bookings</h1>
    <p class="portal-subtitle">Track invoices, payment countdowns, and passenger records for your account.</p>
  </div>
  <a href="<?= e(url('customer/book.php')) ?>" class="btn btn-dark">+ Book a New Trip</a>
</div>

<div class="portal-card">
  <?php if (empty($bookings)): ?>
    <div class="empty-state">
      <p>You have not submitted any bookings yet.</p>
      <div class="action-row" style="justify-content: center;">
        <a href="<?= e(url('customer/book.php')) ?>" class="btn btn-dark btn-sm">+ Book a New Trip</a>
        <a href="<?= e(url('catalog.php')) ?>" class="btn btn-light btn-sm">Browse Catalog</a>
      </div>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="portal-table">
        <thead>
          <tr>
            <th>Booking Ref</th>
            <th>Package</th>
            <th>Departure Dates</th>
            <th>Passengers</th>
            <th>Status</th>
            <th>Invoice Total</th>
            <th>Countdown</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($bookings as $row): ?>
            <?php
              $status = $row['BookingStatus'];
              $deadlineIso = null;
              $mode = null;
              if ($status === 'Awaiting Payment' && !empty($row['DueDate'])) {
                  $deadlineIso = iso_datetime((string) $row['DueDate']);
                  $mode = 'deadline';
              } elseif ($status === 'Confirmed') {
                  $deadlineIso = iso_datetime((string) $row['TravelDate'] . ' 00:00:00');
                  $mode = 'departure';
              }
            ?>
            <tr>
              <td><strong><?= e($row['BookingReference']) ?></strong><br><small><?= e($row['InvoiceReference']) ?></small></td>
              <td><?= e($row['NationName']) ?><br><small><?= e($row['PackageName']) ?></small></td>
              <td><?= e(format_date_range($row['TravelDate'], $row['EndDate'])) ?></td>
              <td><?= e((string) $row['passenger_count']) ?></td>
              <td><span class="badge <?= e(status_badge_class($status)) ?>"><?= e($status) ?></span></td>
              <td><strong><?= e(peso($row['TotalAmount'])) ?></strong><br><small><?= e($row['InvoiceStatus']) ?></small></td>
              <td>
                <?php if ($deadlineIso !== null && $mode !== null): ?>
                  <span
                    class="countdown-text"
                    data-countdown-deadline="<?= e(json_encode($deadlineIso)) ?>"
                    data-countdown-mode="<?= e($mode) ?>"
                  >Loading...</span>
                <?php else: ?>
                  <span>&mdash;</span>
                <?php endif; ?>
              </td>
              <td>
                <a href="<?= e(url('customer/booking_view.php?id=' . (int) $row['BookingID'])) ?>" class="btn btn-light btn-xs">View Details</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
