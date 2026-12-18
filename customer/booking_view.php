<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/booking_service.php';

$user = require_role('Customer');
$pdo  = get_pdo();

$bookingId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$booking   = $bookingId > 0 ? get_customer_booking_detail($pdo, $bookingId, (int) $user['UserID']) : null;

if (!$booking) {
    http_response_code(404);
    $pageTitle = 'Booking Not Found';
    require __DIR__ . '/../includes/header.php';
    echo '<div class="portal-card"><h1>Not found</h1><p>Booking not found.</p><a href="' . e(url('customer/my_bookings.php')) . '" class="btn btn-dark">Back to My Bookings</a></div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$errors = [];
$postPaymentMethod = '';
$postReferenceNo   = '';
$postedPaxById     = [];
$postedLeadIndex   = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'upload_proof') {
        $postPaymentMethod = (string) ($_POST['payment_method'] ?? '');
        $postReferenceNo   = (string) ($_POST['reference_no'] ?? '');
        $result = submit_payment_proof(
            $pdo,
            $bookingId,
            (int) $user['UserID'],
            $postPaymentMethod,
            $postReferenceNo,
            $_FILES['proof_file'] ?? []
        );
        if ($result['ok']) {
            set_flash('success', 'Payment proof uploaded. Your booking is now Payment Under Review.');
            redirect('customer/booking_view.php?id=' . $bookingId);
        }
        $errors = $result['errors'];
    } elseif ($action === 'update_passengers') {
        $rawPax = $_POST['passengers'] ?? [];
        if (!is_array($rawPax)) {
            $rawPax = [];
        }
        foreach ($rawPax as $pIdx => $pRow) {
            if (!is_array($pRow)) {
                continue;
            }
            $pid = (int) ($pRow['passenger_id'] ?? 0);
            if ($pid > 0) {
                $postedPaxById[$pid] = $pRow;
            } else {
                $postedPaxById['idx_' . $pIdx] = $pRow;
            }
        }
        if (isset($_POST['lead_index']) && $_POST['lead_index'] !== '') {
            $postedLeadIndex = (int) $_POST['lead_index'];
        }
        $result = update_customer_passengers(
            $pdo,
            $bookingId,
            (int) $user['UserID'],
            $rawPax,
            $_POST['lead_index'] ?? null
        );
        if ($result['ok']) {
            set_flash('success', 'Passenger records updated.');
            redirect('customer/booking_view.php?id=' . $bookingId);
        }
        $errors = $result['errors'];
    }
    // Reload latest DB state after failed POST (form values preserved separately above)
    $booking = get_customer_booking_detail($pdo, $bookingId, (int) $user['UserID']);
}

$status = $booking['BookingStatus'];
$deadlineNotPassed = !empty($booking['DueDate']) && strtotime((string) $booking['DueDate']) > time();
$canUploadProof = ($status === 'Awaiting Payment' && $deadlineNotPassed);
$canEditPassengers = in_array($status, ['Pending', 'Awaiting Payment'], true);

$countdownIso = null;
$countdownMode = null;
if ($status === 'Awaiting Payment' && !empty($booking['DueDate'])) {
    $countdownIso  = iso_datetime((string) $booking['DueDate']);
    $countdownMode = 'deadline';
} elseif ($status === 'Confirmed') {
    $countdownIso  = iso_datetime((string) $booking['TravelDate'] . ' 00:00:00');
    $countdownMode = 'departure';
}

$pageTitle = 'Booking ' . $booking['BookingReference'];
require __DIR__ . '/../includes/header.php';
?>

<div class="portal-header-bar">
  <div>
    <p class="eyebrow">Booking Details</p>
    <h1 class="portal-title"><?= e($booking['BookingReference']) ?></h1>
    <p class="portal-subtitle">
      <?= e($booking['NationName']) ?> &mdash; <?= e($booking['PackageName']) ?>
      &middot; <?= e(format_date_range($booking['TravelDate'], $booking['EndDate'])) ?>
    </p>
  </div>
  <div class="action-row">
    <span class="badge <?= e(status_badge_class($status)) ?>"><?= e($status) ?></span>
    <a href="<?= e(url('customer/my_bookings.php')) ?>" class="btn btn-light">&larr; Back to My Bookings</a>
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

<?php if ($status === 'Rejected' && !empty($booking['RejectionReason'])): ?>
  <div class="alert alert-error">
    <strong>Rejection Reason:</strong> <?= e($booking['RejectionReason']) ?>
  </div>
<?php endif; ?>

<?php if ($countdownIso !== null && $countdownMode !== null): ?>
  <div class="portal-card">
    <p class="kpi-label"><?= $countdownMode === 'deadline' ? 'Payment Deadline Countdown' : 'Departure Countdown' ?></p>
    <p
      class="kpi-value countdown-text"
      data-countdown-deadline="<?= e(json_encode($countdownIso)) ?>"
      data-countdown-mode="<?= e($countdownMode) ?>"
    >Loading...</p>
    <?php if ($countdownMode === 'deadline'): ?>
      <p class="portal-subtitle">Pay and upload your receipt before <?= e(format_datetime_display($booking['DueDate'])) ?>.</p>
    <?php endif; ?>
  </div>
<?php endif; ?>

<div class="grid-2">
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
      <strong>Invoice Status:</strong> <span class="badge <?= e($invClass) ?>"><?= e($booking['InvoiceStatus']) ?></span>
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
    <p style="margin-top: 12px; font-size: 18px;">
      <strong>Total Amount: <?= e(peso($booking['TotalAmount'])) ?></strong>
    </p>
    <?php if (!empty($booking['SpecialRequests'])): ?>
      <p><strong>Special Requests:</strong> <?= e($booking['SpecialRequests']) ?></p>
    <?php endif; ?>
  </div>

  <!-- Payment Instructions & Upload -->
  <div class="portal-card">
    <h2 class="portal-section-title">Payment Instructions &amp; Proof</h2>
    <?php foreach (payment_instructions() as $inst): ?>
      <div class="portal-card-white" style="margin-bottom: 10px;">
        <strong><?= e($inst['channel']) ?></strong> &mdash; <?= e($inst['account_number']) ?><br>
        <small>Account Name: <?= e($inst['account_name']) ?>. <?= e($inst['notes']) ?></small>
      </div>
    <?php endforeach; ?>

    <?php if ($canUploadProof): ?>
      <form id="proof-upload-form" method="post" action="<?= e(url('customer/booking_view.php?id=' . $bookingId)) ?>" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="upload_proof">

        <div class="form-row">
          <div class="form-field">
            <label for="payment_method">Payment Channel <span class="required">*</span></label>
            <select class="form-input" id="payment_method" name="payment_method" required>
              <?php foreach (ALLOWED_PAYMENT_METHODS as $ch): ?>
                <option value="<?= e($ch) ?>" <?= $postPaymentMethod === $ch ? 'selected' : '' ?>><?= e($ch) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-field">
            <label for="reference_no">Transaction Reference No. <span class="required">*</span></label>
            <input class="form-input" type="text" id="reference_no" name="reference_no" maxlength="60" value="<?= e($postReferenceNo) ?>" required placeholder="e.g. GC-12345678">
          </div>
        </div>

        <div class="form-field">
          <label for="proof_file">Upload Receipt (JPG, PNG, or PDF, max 5 MB) <span class="required">*</span></label>
          <input class="form-input" type="file" id="proof_file" name="proof_file" accept=".jpg,.jpeg,.png,.pdf" required>
        </div>

        <button type="submit" class="btn btn-dark">Upload Payment Proof</button>
      </form>
    <?php elseif ($status === 'Awaiting Payment' && !$deadlineNotPassed): ?>
      <div class="alert alert-error">The payment deadline has passed; proof upload is closed.</div>
    <?php else: ?>
      <p class="portal-subtitle">Proof upload is available only while the booking is <strong>Awaiting Payment</strong> before the deadline.</p>
    <?php endif; ?>
  </div>
</div>

<!-- Proof History -->
<div class="portal-card">
  <h2 class="portal-section-title">Payment Proof History</h2>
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
            <th>Receipt</th>
            <th>Status</th>
            <th>Director Remarks</th>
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
              <td><a href="<?= e(url((string) $py['FilePath'])) ?>" target="_blank" rel="noopener">View File</a></td>
              <td><span class="badge <?= e($pyBadge) ?>"><?= e($py['VerificationStatus']) ?></span></td>
              <td><?= e($py['AdminRemarks'] ?: '—') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- Passenger Manifest -->
<div class="portal-card">
  <h2 class="portal-section-title">Passenger Manifest (<?= e((string) count($booking['passengers'])) ?>)</h2>

  <?php if ($canEditPassengers): ?>
    <p class="portal-subtitle" style="margin-bottom: 14px;">
      You may edit passenger details while your booking is <strong><?= e($status) ?></strong>. Adding or removing passengers is disabled; contact the Director for group changes.
    </p>
    <form id="customer-passengers-form" method="post" action="<?= e(url('customer/booking_view.php?id=' . $bookingId)) ?>" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_passengers">

      <?php foreach ($booking['passengers'] as $idx => $px): ?>
        <?php
          $pid       = (int) $px['PassengerID'];
          $postedPx  = $postedPaxById[$pid] ?? ($postedPaxById['idx_' . $idx] ?? []);
          $valName   = (string) ($postedPx['full_name'] ?? $px['FullName']);
          $valBirth  = (string) ($postedPx['birth_date'] ?? $px['BirthDate']);
          $valSex    = (string) ($postedPx['sex'] ?? $px['Sex']);
          $valNat    = (string) ($postedPx['nationality'] ?? $px['Nationality']);
          $valPassNo = (string) ($postedPx['passport_number'] ?? $px['PassportNumber']);
          $valExp    = (string) ($postedPx['passport_expiry'] ?? $px['PassportExpiry']);
          $isLead    = $postedLeadIndex !== null ? ($postedLeadIndex === $idx) : ((int) $px['IsLead'] === 1);
        ?>
        <div class="passenger-block">
          <input type="hidden" name="passengers[<?= $idx ?>][passenger_id]" value="<?= e((string) $pid) ?>">
          <div class="passenger-block-head">
            <h3 class="passenger-block-title">Passenger <?= $idx + 1 ?></h3>
            <label class="lead-radio">
              <input type="radio" name="lead_index" value="<?= $idx ?>" <?= $isLead ? 'checked' : '' ?> required>
              Lead Passenger
            </label>
          </div>
          <div class="grid-3">
            <div class="form-field">
              <label>Full Name <span class="required">*</span></label>
              <input class="form-input" type="text" name="passengers[<?= $idx ?>][full_name]" maxlength="100" value="<?= e($valName) ?>" required>
            </div>
            <div class="form-field">
              <label>Birth Date <span class="required">*</span></label>
              <input class="form-input" type="date" name="passengers[<?= $idx ?>][birth_date]" value="<?= e($valBirth) ?>" required>
            </div>
            <div class="form-field">
              <label>Sex <span class="required">*</span></label>
              <select class="form-input" name="passengers[<?= $idx ?>][sex]" required>
                <?php foreach (ALLOWED_SEX_VALUES as $sexOpt): ?>
                  <option value="<?= e($sexOpt) ?>" <?= ($valSex === $sexOpt) ? 'selected' : '' ?>><?= e($sexOpt) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-field">
              <label>Nationality <span class="required">*</span></label>
              <input class="form-input" type="text" name="passengers[<?= $idx ?>][nationality]" maxlength="60" value="<?= e($valNat) ?>" required>
            </div>
            <div class="form-field">
              <label>Passport Number <span class="required">*</span></label>
              <input class="form-input" type="text" name="passengers[<?= $idx ?>][passport_number]" maxlength="30" value="<?= e($valPassNo) ?>" required>
            </div>
            <div class="form-field">
              <label>Passport Expiry (after <?= e($booking['EndDate']) ?>) <span class="required">*</span></label>
              <input class="form-input" type="date" name="passengers[<?= $idx ?>][passport_expiry]" min="<?= e(date('Y-m-d', strtotime($booking['EndDate'] . ' +1 day'))) ?>" value="<?= e($valExp) ?>" required>
            </div>
          </div>
        </div>
      <?php endforeach; ?>

      <button type="submit" class="btn btn-dark">Save Passenger Changes</button>
    </form>
  <?php else: ?>
    <p class="portal-subtitle" style="margin-bottom: 12px;">Passenger records are read-only once payment is submitted or finalized.</p>
    <div class="table-wrap">
      <table class="portal-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Role</th>
            <th>Birth Date</th>
            <th>Sex</th>
            <th>Nationality</th>
            <th>Passport No</th>
            <th>Passport Expiry</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($booking['passengers'] as $px): ?>
            <tr>
              <td><strong><?= e($px['FullName']) ?></strong></td>
              <td><?= ((int) $px['IsLead'] === 1) ? 'Lead' : 'Traveler' ?></td>
              <td><?= e($px['BirthDate']) ?></td>
              <td><?= e($px['Sex']) ?></td>
              <td><?= e($px['Nationality']) ?></td>
              <td><?= e($px['PassportNumber']) ?></td>
              <td><?= e($px['PassportExpiry']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
