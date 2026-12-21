<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/booking_service.php';
require_once __DIR__ . '/../includes/catalog_service.php';

$user = require_role('Director');
$pdo  = get_pdo();

$bookingId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$booking   = $bookingId > 0 ? get_director_booking_detail($pdo, $bookingId) : null;

if (!$booking) {
    http_response_code(404);
    $pageTitle = 'Booking Not Found';
    require __DIR__ . '/../includes/header.php';
    echo '<div class="portal-card"><h1>Not found</h1><p>Booking not found.</p><a href="' . e(url('director/dashboard.php')) . '" class="btn btn-dark">Back to Dashboard</a></div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$errors          = [];
$failedAction    = '';
$failedPaxId     = 0;
$postDueDate     = '';
$postRejectReason = '';
$postAdminRemarks = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $directorId = (int) $user['UserID'];

    $res = match ($action) {
        'approve'          => director_approve_booking($pdo, $bookingId, $directorId, (string) ($_POST['due_date'] ?? '')),
        'reject'           => director_reject_booking($pdo, $bookingId, $directorId, (string) ($_POST['rejection_reason'] ?? '')),
        'verify_proof'     => director_verify_proof($pdo, $bookingId, $directorId, (string) ($_POST['admin_remarks'] ?? '')),
        'reject_proof'     => director_reject_proof($pdo, $bookingId, $directorId, (string) ($_POST['admin_remarks'] ?? '')),
        'mark_expired'     => director_mark_expired($pdo, $bookingId, $directorId),
        'mark_completed'   => director_mark_completed($pdo, $bookingId, $directorId),
        'update_passenger' => director_update_passenger($pdo, filter_input(INPUT_POST, 'passenger_id', FILTER_VALIDATE_INT) ?: 0, $_POST),
        'delete_passenger' => director_delete_passenger(
            $pdo,
            filter_input(INPUT_POST, 'passenger_id', FILTER_VALIDATE_INT) ?: 0,
            $directorId,
            filter_input(INPUT_POST, 'new_lead_id', FILTER_VALIDATE_INT) ?: null
        ),
        default            => ['ok' => false, 'errors' => ['Unsupported action.']],
    };

    if ($res['ok']) {
        set_flash('success', $res['message']);
        redirect('director/booking_view.php?id=' . $bookingId);
    }

    $errors           = $res['errors'];
    $failedAction     = $action;
    $failedPaxId      = filter_input(INPUT_POST, 'passenger_id', FILTER_VALIDATE_INT) ?: 0;
    $postDueDate      = (string) ($_POST['due_date'] ?? '');
    $postRejectReason = (string) ($_POST['rejection_reason'] ?? '');
    $postAdminRemarks = (string) ($_POST['admin_remarks'] ?? '');
    $booking          = get_director_booking_detail($pdo, $bookingId);
}

$status = $booking['BookingStatus'];
$defaultDeadline = $postDueDate !== '' ? $postDueDate : date('Y-m-d\TH:i', strtotime('+48 hours'));

$pageTitle = 'Manage ' . $booking['BookingReference'];
require __DIR__ . '/../includes/header.php';
?>

<div class="portal-header-bar">
  <div>
    <p class="eyebrow">Director Booking Review</p>
    <h1 class="portal-title"><?= e($booking['BookingReference']) ?></h1>
    <p class="portal-subtitle">
      <?= e($booking['NationName']) ?> &mdash; <?= e($booking['PackageName']) ?>
      &middot; <?= e(format_date_range($booking['TravelDate'], $booking['EndDate'])) ?>
      &middot; Slots left on departure: <strong><?= e((string) $booking['slots_left']) ?> / <?= e((string) $booking['Capacity']) ?></strong>
    </p>
  </div>
  <div class="action-row">
    <span class="badge <?= e(status_badge_class($status)) ?>"><?= e($status) ?></span>
    <a href="<?= e(url('director/dashboard.php')) ?>" class="btn btn-light">&larr; Back to Dashboard</a>
  </div>
</div>

<?php if (!empty($errors)): ?>
  <div class="alert alert-error" role="alert">
    <ul>
      <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<!-- Status-Gated Director Actions -->
<div class="portal-card">
  <h2 class="portal-section-title">Director Actions</h2>

  <?php if ($status === 'Pending'): ?>
    <div class="grid-2">
      <form method="post" action="<?= e(url('director/booking_view.php?id=' . $bookingId)) ?>" class="portal-card-white">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="approve">
        <h3 style="margin-top: 0;">Approve Request &amp; Hold Slots</h3>
        <div class="form-field">
          <label for="due_date">Payment Deadline (future date &amp; time) <span class="required">*</span></label>
          <input class="form-input" type="datetime-local" id="due_date" name="due_date" value="<?= e($defaultDeadline) ?>" required>
        </div>
        <button type="submit" class="btn btn-dark">Approve &amp; Set Deadline</button>
      </form>

      <form method="post" action="<?= e(url('director/booking_view.php?id=' . $bookingId)) ?>" class="portal-card-white" data-confirm="Reject this booking and void its draft invoice?" data-confirm-label="Reject">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="reject">
        <h3 style="margin-top: 0;">Reject Request</h3>
        <div class="form-field">
          <label for="rejection_reason">Rejection Reason <span class="required">*</span></label>
          <textarea class="form-input" id="rejection_reason" name="rejection_reason" rows="3" maxlength="1000" required placeholder="Explain why the booking is rejected..."><?= e($failedAction === 'reject' ? $postRejectReason : '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-danger">Reject Booking</button>
      </form>
    </div>

  <?php elseif ($status === 'Awaiting Payment'): ?>
    <div class="portal-card-white">
      <p style="margin-top: 0;">
        Payment deadline: <strong><?= e(format_datetime_display($booking['DueDate'])) ?></strong>
        <?php if (!empty($booking['DueDate']) && strtotime((string) $booking['DueDate']) <= time()): ?>
          <span class="badge badge-overdue">OVERDUE</span>
        <?php endif; ?>
      </p>
      <form method="post" action="<?= e(url('director/booking_view.php?id=' . $bookingId)) ?>" onsubmit="return confirm('Mark this booking Expired, void its invoice, and free its slots?');">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="mark_expired">
        <button type="submit" class="btn btn-danger">Mark as Expired</button>
      </form>
    </div>

  <?php elseif ($status === 'Payment Under Review'): ?>
    <div class="grid-2">
      <form method="post" action="<?= e(url('director/booking_view.php?id=' . $bookingId)) ?>" class="portal-card-white">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="verify_proof">
        <h3 style="margin-top: 0;">Verify Payment Proof</h3>
        <div class="form-field">
          <label for="verify_remarks">Remarks (optional)</label>
          <textarea class="form-input" id="verify_remarks" name="admin_remarks" rows="2" maxlength="1000" placeholder="Verification reference or note..."><?= e($failedAction === 'verify_proof' ? $postAdminRemarks : '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-dark">Verify Proof &rarr; Confirm Booking</button>
      </form>

      <form method="post" action="<?= e(url('director/booking_view.php?id=' . $bookingId)) ?>" class="portal-card-white">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="reject_proof">
        <h3 style="margin-top: 0;">Reject Payment Proof</h3>
        <div class="form-field">
          <label for="reject_remarks">Rejection Remarks <span class="required">*</span></label>
          <textarea class="form-input" id="reject_remarks" name="admin_remarks" rows="2" maxlength="1000" required placeholder="Explain why the receipt was rejected..."><?= e($failedAction === 'reject_proof' ? $postAdminRemarks : '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-danger">Reject Proof &rarr; Back to Awaiting Payment</button>
      </form>
    </div>

  <?php elseif ($status === 'Confirmed'): ?>
    <div class="portal-card-white">
      <?php if ((int) $booking['trip_ended'] === 1): ?>
        <form method="post" action="<?= e(url('director/booking_view.php?id=' . $bookingId)) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="mark_completed">
          <button type="submit" class="btn btn-dark">Mark Booking Completed</button>
        </form>
      <?php else: ?>
        <p style="margin: 0;">
          <strong>Mark Completed</strong> will be enabled on or after the trip's end date (<strong><?= e($booking['EndDate']) ?></strong>).
        </p>
      <?php endif; ?>
    </div>

  <?php else: ?>
    <p class="portal-subtitle">No further status transitions available for <strong><?= e($status) ?></strong>.</p>
    <?php if ($status === 'Rejected' && !empty($booking['RejectionReason'])): ?>
      <p><strong>Rejection Reason:</strong> <?= e($booking['RejectionReason']) ?></p>
    <?php endif; ?>
  <?php endif; ?>
</div>

<div class="grid-2">
  <!-- Customer & Booking Info -->
  <div class="portal-card">
    <h2 class="portal-section-title">Customer &amp; Trip Info</h2>
    <p><strong>Customer:</strong> <?= e($booking['CustomerName']) ?></p>
    <p><strong>Email:</strong> <?= e($booking['CustomerEmail']) ?></p>
    <p><strong>Mobile:</strong> <?= e($booking['CustomerMobile']) ?></p>
    <p><strong>Submitted:</strong> <?= e(format_datetime_display($booking['CreatedAt'])) ?></p>
    <p><strong>Special Requests:</strong> <?= e($booking['SpecialRequests'] ?: 'None') ?></p>
  </div>

  <!-- Invoice & Line Items -->
  <div class="portal-card">
    <h2 class="portal-section-title">Invoice: <?= e($booking['InvoiceReference']) ?></h2>
    <p>
      <?php
        $invClass = match ((string) $booking['InvoiceStatus']) {
            'Draft'  => 'badge-pending',
            'Unpaid' => 'badge-awaiting',
            'Paid'   => 'badge-confirmed',
            default  => 'badge-expired',
        };
      ?>
      <strong>Status:</strong> <span class="badge <?= e($invClass) ?>"><?= e($booking['InvoiceStatus']) ?></span>
      &middot; <strong>Issued:</strong> <?= e($booking['IssuedDate']) ?>
      <?php if (!empty($booking['DueDate'])): ?>
        <br><strong>Due Date:</strong> <?= e(format_datetime_display($booking['DueDate'])) ?>
      <?php endif; ?>
      <?php if (!empty($booking['PaidAt'])): ?>
        <br><strong>Paid At:</strong> <?= e(format_datetime_display($booking['PaidAt'])) ?>
      <?php endif; ?>
    </p>
    <div class="table-wrap">
      <table class="portal-table">
        <thead>
          <tr>
            <th>Item</th>
            <th>Qty</th>
            <th>Unit Price</th>
            <th>Amount</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($booking['line_items'] as $li): ?>
            <tr>
              <td><?= e($li['Description']) ?></td>
              <td><?= e((string) $li['Quantity']) ?></td>
              <td><?= e(peso($li['UnitPrice'])) ?></td>
              <td><strong><?= e(peso($li['Amount'])) ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p style="margin-top: 12px; font-size: 18px;"><strong>Total: <?= e(peso($booking['TotalAmount'])) ?></strong></p>
  </div>
</div>

<!-- Payment Proofs -->
<div class="portal-card">
  <h2 class="portal-section-title">Payment Proofs</h2>
  <?php if (empty($booking['payments'])): ?>
    <div class="empty-state"><p>No payment proofs submitted yet.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="portal-table">
        <thead>
          <tr>
            <th>Submitted</th>
            <th>Method</th>
            <th>Reference No</th>
            <th>File</th>
            <th>Status</th>
            <th>Verified By / Remarks</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($booking['payments'] as $py): ?>
            <?php
              $pyBadge = match ((string) $py['VerificationStatus']) {
                  'Verified' => 'badge-confirmed',
                  'Rejected' => 'badge-rejected',
                  default    => 'badge-pending',
              };
            ?>
            <tr>
              <td><?= e(format_datetime_display($py['SubmittedAt'])) ?></td>
              <td><?= e($py['PaymentMethod']) ?></td>
              <td><?= e($py['ReferenceNo']) ?></td>
              <td><a href="<?= e(url((string) $py['FilePath'])) ?>" target="_blank" rel="noopener">Open Receipt</a></td>
              <td><span class="badge <?= e($pyBadge) ?>"><?= e($py['VerificationStatus']) ?></span></td>
              <td>
                <?= e($py['VerifierName'] ?: '—') ?>
                <?php if (!empty($py['AdminRemarks'])): ?>
                  <br><small><?= e($py['AdminRemarks']) ?></small>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- Passengers -->
<div class="portal-card">
  <h2 class="portal-section-title">Passenger Manifest (<?= e((string) count($booking['passengers'])) ?>)</h2>
  <?php
    $canDeletePax = in_array($status, ['Pending', 'Awaiting Payment'], true) && count($booking['passengers']) >= 2;
  ?>
  <?php foreach ($booking['passengers'] as $px): ?>
    <div class="portal-card-white">
      <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 10px;">
        <div>
          <strong><?= e($px['FullName']) ?></strong>
          <?php if ((int) $px['IsLead'] === 1): ?>
            <span class="badge badge-confirmed">Lead Passenger</span>
          <?php endif; ?>
        </div>

        <?php if ($canDeletePax): ?>
          <form method="post" action="<?= e(url('director/booking_view.php?id=' . $bookingId)) ?>" style="display: inline-flex; gap: 6px; align-items: center;" data-confirm="Remove this passenger and recalculate invoice total?" data-confirm-label="Remove">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_passenger">
            <input type="hidden" name="passenger_id" value="<?= e((string) $px['PassengerID']) ?>">
            <?php if ((int) $px['IsLead'] === 1): ?>
              <select name="new_lead_id" class="form-input" style="padding: 4px 8px; font-size: 12px; width: auto;" required aria-label="Select replacement lead passenger">
                <option value="">Pick new Lead...</option>
                <?php foreach ($booking['passengers'] as $sib): ?>
                  <?php if ((int) $sib['PassengerID'] !== (int) $px['PassengerID']): ?>
                    <option value="<?= e((string) $sib['PassengerID']) ?>"><?= e($sib['FullName']) ?></option>
                  <?php endif; ?>
                <?php endforeach; ?>
              </select>
            <?php endif; ?>
            <button type="submit" class="btn btn-danger btn-xs">Remove Passenger</button>
          </form>
        <?php endif; ?>
      </div>

      <?php
        $isThisFailedPax = ($failedAction === 'update_passenger' && $failedPaxId === (int) $px['PassengerID']);
        $valPxName       = $isThisFailedPax ? (string) ($_POST['full_name'] ?? $px['FullName']) : $px['FullName'];
        $valPxBirth      = $isThisFailedPax ? (string) ($_POST['birth_date'] ?? $px['BirthDate']) : $px['BirthDate'];
        $valPxSex        = $isThisFailedPax ? (string) ($_POST['sex'] ?? $px['Sex']) : $px['Sex'];
        $valPxNat        = $isThisFailedPax ? (string) ($_POST['nationality'] ?? $px['Nationality']) : $px['Nationality'];
        $valPxPass       = $isThisFailedPax ? (string) ($_POST['passport_number'] ?? $px['PassportNumber']) : $px['PassportNumber'];
        $valPxExp        = $isThisFailedPax ? (string) ($_POST['passport_expiry'] ?? $px['PassportExpiry']) : $px['PassportExpiry'];
        $valPxLead       = $isThisFailedPax ? isset($_POST['is_lead']) : ((int) $px['IsLead'] === 1);
      ?>
      <form method="post" action="<?= e(url('director/booking_view.php?id=' . $bookingId)) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_passenger">
        <input type="hidden" name="passenger_id" value="<?= e((string) $px['PassengerID']) ?>">
        <div class="grid-3">
          <div class="form-field">
            <label>Full Name</label>
            <input class="form-input" type="text" name="full_name" maxlength="100" value="<?= e($valPxName) ?>" required>
          </div>
          <div class="form-field">
            <label>Birth Date</label>
            <input class="form-input" type="date" name="birth_date" value="<?= e($valPxBirth) ?>" required>
          </div>
          <div class="form-field">
            <label>Sex</label>
            <select class="form-input" name="sex" required>
              <?php foreach (ALLOWED_SEX_VALUES as $sx): ?>
                <option value="<?= e($sx) ?>" <?= $valPxSex === $sx ? 'selected' : '' ?>><?= e($sx) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-field">
            <label>Nationality</label>
            <input class="form-input" type="text" name="nationality" maxlength="60" value="<?= e($valPxNat) ?>" required>
          </div>
          <div class="form-field">
            <label>Passport Number</label>
            <input class="form-input" type="text" name="passport_number" maxlength="30" value="<?= e($valPxPass) ?>" required>
          </div>
          <div class="form-field">
            <label>Passport Expiry</label>
            <input class="form-input" type="date" name="passport_expiry" value="<?= e($valPxExp) ?>" required>
          </div>
        </div>
        <div class="action-row" style="margin-top: 6px;">
          <label class="lead-radio">
            <input type="checkbox" name="is_lead" value="1" <?= $valPxLead ? 'checked' : '' ?>>
            Lead Passenger
          </label>
          <button type="submit" class="btn btn-dark btn-xs">Save Passenger</button>
        </div>
      </form>
    </div>
  <?php endforeach; ?>
</div>

<!-- Status History -->
<div class="portal-card">
  <h2 class="portal-section-title">Status History</h2>
  <?php if (empty($booking['history'])): ?>
    <div class="empty-state"><p>No status transitions recorded.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="portal-table">
        <thead>
          <tr>
            <th>When</th>
            <th>From</th>
            <th>To</th>
            <th>Actor</th>
            <th>Remarks</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($booking['history'] as $h): ?>
            <tr>
              <td><?= e(format_datetime_display($h['ChangedAt'])) ?></td>
              <td><?= e($h['OldStatus'] ?: '—') ?></td>
              <td><strong><?= e($h['NewStatus']) ?></strong></td>
              <td><?= e($h['ActorName'] ?: 'System') ?></td>
              <td><?= e($h['Remarks'] ?: '—') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
