<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/catalog_service.php';

$user = require_role('Director');
$pdo  = get_pdo();

$departureFilter = filter_input(INPUT_GET, 'departure', FILTER_VALIDATE_INT) ?: 0;
$q               = trim((string) ($_GET['q'] ?? ''));
$editPaxId       = filter_input(INPUT_GET, 'edit_pax', FILTER_VALIDATE_INT) ?: 0;
$errors          = [];

$redirectBack = 'director/passengers.php'
    . ($departureFilter > 0 ? '?departure=' . $departureFilter : ($q !== '' ? '?q=' . urlencode($q) : ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update_passenger') {
        $paxId     = filter_input(INPUT_POST, 'passenger_id', FILTER_VALIDATE_INT) ?: 0;
        $editPaxId = $paxId;
        $res       = director_update_passenger($pdo, $paxId, $_POST);
        if ($res['ok']) {
            set_flash('success', $res['message']);
            redirect($redirectBack);
        }
        $errors = $res['errors'];
    } elseif ($action === 'delete_passenger') {
        $paxId     = filter_input(INPUT_POST, 'passenger_id', FILTER_VALIDATE_INT) ?: 0;
        $newLeadId = filter_input(INPUT_POST, 'new_lead_id', FILTER_VALIDATE_INT) ?: null;
        $res       = director_delete_passenger($pdo, $paxId, (int) $user['UserID'], $newLeadId);
        if ($res['ok']) {
            set_flash('success', $res['message']);
        } else {
            set_flash('error', implode(' ', $res['errors']));
        }
        redirect($redirectBack);
    }
}

$departures = get_admin_departures($pdo);
$selectedDep = null;
if ($departureFilter > 0) {
    foreach ($departures as $d) {
        if ((int) $d['DepartureID'] === $departureFilter) {
            $selectedDep = $d;
            break;
        }
    }
}

$passengers = $departureFilter > 0
    ? get_departure_manifest($pdo, $departureFilter)
    : get_all_admin_passengers($pdo, $q);

// Group passengers by BookingID so lead replacement and per-booking counts are accurate
$paxByBooking = [];
foreach ($passengers as $px) {
    $paxByBooking[(int) $px['BookingID']][] = $px;
}

$editingPax = null;
if ($editPaxId > 0) {
    foreach ($passengers as $px) {
        if ((int) $px['PassengerID'] === $editPaxId) {
            $editingPax = $px;
            break;
        }
    }
    if ($editingPax === null) {
        $st = $pdo->prepare('SELECT * FROM PASSENGER WHERE PassengerID = ? LIMIT 1');
        $st->execute([$editPaxId]);
        $editingPax = $st->fetch() ?: null;
    }
}

$pageTitle = $selectedDep ? 'Departure Manifest' : 'Passenger Records';
require __DIR__ . '/../includes/header.php';
?>

<div class="portal-header-bar">
  <div>
    <p class="eyebrow">Director Portal</p>
    <h1 class="portal-title"><?= $selectedDep ? 'Departure Manifest' : 'Passenger Records' ?></h1>
    <p class="portal-subtitle">
      <?php if ($selectedDep): ?>
        Showing slot-holding travelers for <strong><?= e($selectedDep['NationName'] . ' — ' . $selectedDep['PackageName']) ?></strong>
        (<?= e(format_date_range((string) $selectedDep['TravelDate'], (string) $selectedDep['EndDate'])) ?>).
      <?php else: ?>
        View, search, edit, or pre-payment remove passenger records across bookings.
      <?php endif; ?>
    </p>
  </div>
  <div class="action-row">
    <a href="<?= e(url('director/dashboard.php')) ?>" class="btn btn-light">&larr; Dashboard</a>
    <a href="<?= e(url('director/departures.php')) ?>" class="btn btn-dark">Departures &rarr;</a>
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

<div class="portal-card">
  <form method="get" action="<?= e(url('director/passengers.php')) ?>" class="filter-bar">
    <div class="form-field" style="margin-bottom: 0;">
      <label for="dep-select">Departure Manifest Filter</label>
      <select id="dep-select" name="departure" class="form-input">
        <option value="">All Bookings (Search Mode)</option>
        <?php foreach ($departures as $d): ?>
          <option value="<?= e((string) $d['DepartureID']) ?>" <?= ($departureFilter === (int) $d['DepartureID']) ? 'selected' : '' ?>>
            <?= e($d['NationName'] . ' | ' . $d['TravelDate'] . ' (' . $d['slots_held'] . ' held)') ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-field" style="margin-bottom: 0;">
      <label for="pax-q">Search Passenger / Passport / Booking Ref</label>
      <input id="pax-q" name="q" type="text" class="form-input" value="<?= e($q) ?>" placeholder="Name, passport, or CT-...">
    </div>

    <div class="action-row">
      <button type="submit" class="btn btn-dark btn-xs">Filter</button>
      <a href="<?= e(url('director/passengers.php')) ?>" class="btn btn-light btn-xs">Clear</a>
    </div>
  </form>
</div>

<?php if ($editingPax): ?>
  <div class="portal-card">
    <h2 class="portal-section-title">Edit Passenger: <?= e($editingPax['FullName']) ?></h2>
    <form method="post" action="<?= e(url($redirectBack)) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_passenger">
      <input type="hidden" name="passenger_id" value="<?= e((string) $editingPax['PassengerID']) ?>">
      <div class="grid-3">
        <div class="form-field">
          <label>Full Name <span class="required">*</span></label>
          <input class="form-input" type="text" name="full_name" maxlength="100" value="<?= e($_POST['full_name'] ?? $editingPax['FullName']) ?>" required>
        </div>
        <div class="form-field">
          <label>Birth Date <span class="required">*</span></label>
          <input class="form-input" type="date" name="birth_date" value="<?= e($_POST['birth_date'] ?? $editingPax['BirthDate']) ?>" required>
        </div>
        <div class="form-field">
          <label>Sex <span class="required">*</span></label>
          <select class="form-input" name="sex" required>
            <?php $curSex = $_POST['sex'] ?? $editingPax['Sex']; ?>
            <?php foreach (ALLOWED_SEX_VALUES as $sx): ?>
              <option value="<?= e($sx) ?>" <?= $curSex === $sx ? 'selected' : '' ?>><?= e($sx) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-field">
          <label>Nationality <span class="required">*</span></label>
          <input class="form-input" type="text" name="nationality" maxlength="60" value="<?= e($_POST['nationality'] ?? $editingPax['Nationality']) ?>" required>
        </div>
        <div class="form-field">
          <label>Passport Number <span class="required">*</span></label>
          <input class="form-input" type="text" name="passport_number" maxlength="30" value="<?= e($_POST['passport_number'] ?? $editingPax['PassportNumber']) ?>" required>
        </div>
        <div class="form-field">
          <label>Passport Expiry <span class="required">*</span></label>
          <input class="form-input" type="date" name="passport_expiry" value="<?= e($_POST['passport_expiry'] ?? $editingPax['PassportExpiry']) ?>" required>
        </div>
      </div>
      <div class="action-row" style="margin-top: 8px;">
        <?php
          $isLeadChecked = ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_passenger')
            ? isset($_POST['is_lead'])
            : ((int) ($editingPax['IsLead'] ?? 0) === 1);
        ?>
        <label class="lead-radio">
          <input type="checkbox" name="is_lead" value="1" <?= $isLeadChecked ? 'checked' : '' ?>>
          Lead Passenger
        </label>
        <button type="submit" class="btn btn-dark btn-xs">Save Passenger</button>
        <a href="<?= e(url($redirectBack)) ?>" class="btn btn-light btn-xs">Cancel</a>
      </div>
    </form>
  </div>
<?php endif; ?>

<div class="portal-card">
  <h2 class="portal-section-title">Travelers (<?= e((string) count($passengers)) ?>)</h2>
  <?php if (empty($passengers)): ?>
    <div class="empty-state">
      <p>No passenger records matched the current filter.</p>
      <?php if ($departureFilter > 0 || $q !== ''): ?>
        <a href="<?= e(url('director/passengers.php')) ?>" class="btn btn-dark btn-xs">Show All Passengers</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="portal-table">
        <thead>
          <tr>
            <th>Booking Ref</th>
            <th>Status</th>
            <th>Full Name</th>
            <th>Role</th>
            <th>Birth Date</th>
            <th>Sex</th>
            <th>Nationality</th>
            <th>Passport</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($passengers as $px): ?>
            <?php
              $bId       = (int) $px['BookingID'];
              $siblings  = $paxByBooking[$bId] ?? [];
              $canDelete = in_array($px['BookingStatus'], ['Pending', 'Awaiting Payment'], true) && count($siblings) >= 2;
              $sep       = str_contains($redirectBack, '?') ? '&' : '?';
            ?>
            <tr>
              <td><a href="<?= e(url('director/booking_view.php?id=' . $bId)) ?>"><strong><?= e($px['BookingReference']) ?></strong></a></td>
              <td><span class="badge <?= e(status_badge_class((string) $px['BookingStatus'])) ?>"><?= e($px['BookingStatus']) ?></span></td>
              <td><strong><?= e($px['FullName']) ?></strong></td>
              <td><?= ((int) $px['IsLead'] === 1) ? 'Lead' : 'Traveler' ?></td>
              <td><?= e($px['BirthDate']) ?></td>
              <td><?= e($px['Sex']) ?></td>
              <td><?= e($px['Nationality']) ?></td>
              <td><?= e($px['PassportNumber']) ?><br><small>Exp: <?= e($px['PassportExpiry']) ?></small></td>
              <td>
                <div class="action-row">
                  <a href="<?= e(url($redirectBack . $sep . 'edit_pax=' . (int) $px['PassengerID'])) ?>" class="btn btn-light btn-xs">Edit</a>
                  <?php if ($canDelete): ?>
                    <form method="post" action="<?= e(url($redirectBack)) ?>" style="display: inline-flex; gap: 6px; align-items: center;" data-confirm="Remove this passenger and recalculate the booking invoice?" data-confirm-label="Remove">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete_passenger">
                      <input type="hidden" name="passenger_id" value="<?= e((string) $px['PassengerID']) ?>">
                      <?php if ((int) $px['IsLead'] === 1): ?>
                        <select name="new_lead_id" class="form-input" style="padding: 4px 8px; font-size: 11px; width: auto;" required aria-label="Select replacement lead passenger">
                          <option value="">New Lead...</option>
                          <?php foreach ($siblings as $sib): ?>
                            <?php if ((int) $sib['PassengerID'] !== (int) $px['PassengerID']): ?>
                              <option value="<?= e((string) $sib['PassengerID']) ?>"><?= e($sib['FullName']) ?></option>
                            <?php endif; ?>
                          <?php endforeach; ?>
                        </select>
                      <?php endif; ?>
                      <button type="submit" class="btn btn-danger btn-xs">Delete</button>
                    </form>
                  <?php endif; ?>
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
