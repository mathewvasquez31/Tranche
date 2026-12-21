<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/catalog_service.php';

$user = require_role('Director');
$pdo  = get_pdo();

$errors   = [];
$packages = get_admin_packages($pdo);

$editId  = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT) ?: 0;
$editDep = null;
if ($editId > 0) {
    $st = $pdo->prepare(
        'SELECT d.*, p.PackageName, p.DurationDays,
                (SELECT COUNT(*) FROM BOOKING b WHERE b.DepartureID = d.DepartureID) AS booking_count
         FROM DEPARTURE d
         JOIN TOURPACKAGE p ON p.PackageID = d.PackageID
         WHERE d.DepartureID = ? LIMIT 1'
    );
    $st->execute([$editId]);
    $editDep = $st->fetch() ?: null;
}

$formValues = [
    'package_id'       => $editDep ? (string) $editDep['PackageID'] : '',
    'travel_date'      => $editDep ? (string) $editDep['TravelDate'] : '',
    'capacity'         => $editDep ? (string) $editDep['Capacity'] : '10',
    'departure_status' => $editDep ? (string) $editDep['DepartureStatus'] : 'Open',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $formValues = [
            'package_id'       => (string) ($_POST['package_id'] ?? ''),
            'travel_date'      => (string) ($_POST['travel_date'] ?? ''),
            'capacity'         => (string) ($_POST['capacity'] ?? ''),
            'departure_status' => 'Open',
        ];
        $res = director_create_departure($pdo, (int) $formValues['package_id'], $formValues['travel_date'], $formValues['capacity']);
        if ($res['ok']) {
            set_flash('success', $res['message']);
            redirect('director/departures.php');
        }
        $errors = $res['errors'];
    } elseif ($action === 'update') {
        $targetId = filter_input(INPUT_POST, 'departure_id', FILTER_VALIDATE_INT) ?: 0;
        $editId   = $targetId;
        $formValues['travel_date']      = (string) ($_POST['travel_date'] ?? '');
        $formValues['capacity']         = (string) ($_POST['capacity'] ?? '');
        $formValues['departure_status'] = (string) ($_POST['departure_status'] ?? 'Open');

        $res = director_update_departure($pdo, $targetId, $formValues['travel_date'], $formValues['capacity'], $formValues['departure_status']);
        if ($res['ok']) {
            set_flash('success', $res['message']);
            redirect('director/departures.php');
        }
        $errors = $res['errors'];
    } elseif ($action === 'delete') {
        $targetId = filter_input(INPUT_POST, 'departure_id', FILTER_VALIDATE_INT) ?: 0;
        $res      = director_delete_departure($pdo, $targetId);
        set_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : implode(' ', $res['errors']));
        redirect('director/departures.php');
    }
}

$departures = get_admin_departures($pdo);
$isEditing  = ($editId > 0 && ($editDep !== null || ($_POST['action'] ?? '') === 'update'));

$pageTitle = 'Manage Departures & Slots';
require __DIR__ . '/../includes/header.php';
?>

<div class="portal-header-bar">
  <div>
    <p class="eyebrow">Director Portal</p>
    <h1 class="portal-title">Departures &amp; Slot Inventory</h1>
    <p class="portal-subtitle">Schedule non-overlapping trips (Director runs one trip at a time across all nations; 0 rest days required between trips).</p>
  </div>
  <div class="action-row">
    <a href="<?= e(url('director/dashboard.php')) ?>" class="btn btn-light">&larr; Dashboard</a>
    <a href="<?= e(url('director/packages.php')) ?>" class="btn btn-dark">Manage Packages &rarr;</a>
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
  <h2 class="portal-section-title"><?= $isEditing ? 'Edit Departure #' . e((string) $editId) : 'Schedule New Departure' ?></h2>
  <form method="post" action="<?= e(url('director/departures.php' . ($isEditing ? '?edit=' . $editId : ''))) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $isEditing ? 'update' : 'create' ?>">
    <?php if ($isEditing): ?>
      <input type="hidden" name="departure_id" value="<?= e((string) $editId) ?>">
    <?php endif; ?>

    <div class="grid-3">
      <?php if (!$isEditing): ?>
        <div class="form-field">
          <label for="package_id">Tour Package <span class="required">*</span></label>
          <select id="package_id" name="package_id" class="form-input" required>
            <option value="">Select Package...</option>
            <?php foreach ($packages as $p): ?>
              <option value="<?= e((string) $p['PackageID']) ?>" <?= ($formValues['package_id'] === (string) $p['PackageID']) ? 'selected' : '' ?>>
                <?= e($p['NationName'] . ' — ' . $p['PackageName'] . ' (' . $p['DurationDays'] . 'D)') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      <?php else: ?>
        <div class="form-field">
          <label>Tour Package</label>
          <input type="text" class="form-input" value="<?= e($editDep['PackageName'] ?? ('Departure #' . $editId)) ?>" readonly>
        </div>
      <?php endif; ?>

      <div class="form-field">
        <label for="travel_date">Start Date (TravelDate) <span class="required">*</span></label>
        <input id="travel_date" name="travel_date" type="date" class="form-input" value="<?= e($formValues['travel_date']) ?>" required>
        <?php if ($isEditing && (int) ($editDep['booking_count'] ?? 0) > 0): ?>
          <p class="form-hint">Start date is locked when bookings exist.</p>
        <?php endif; ?>
      </div>

      <div class="form-field">
        <label for="capacity">Capacity (Total Slots) <span class="required">*</span></label>
        <input id="capacity" name="capacity" type="number" min="1" max="500" class="form-input" value="<?= e($formValues['capacity']) ?>" required>
      </div>

      <?php if ($isEditing): ?>
        <div class="form-field">
          <label for="departure_status">Departure Status <span class="required">*</span></label>
          <select id="departure_status" name="departure_status" class="form-input" required>
            <?php foreach (['Open', 'Closed', 'Completed'] as $ds): ?>
              <option value="<?= e($ds) ?>" <?= $formValues['departure_status'] === $ds ? 'selected' : '' ?>><?= e($ds) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      <?php endif; ?>
    </div>

    <div class="action-row" style="margin-top: 12px;">
      <button type="submit" class="btn btn-dark"><?= $isEditing ? 'Save Departure' : 'Add Departure' ?></button>
      <?php if ($isEditing): ?>
        <a href="<?= e(url('director/departures.php')) ?>" class="btn btn-light">Cancel Edit</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<div class="portal-card">
  <h2 class="portal-section-title">Scheduled Departures (<?= e((string) count($departures)) ?>)</h2>
  <?php if (empty($departures)): ?>
    <div class="empty-state"><p>No departures scheduled yet. Use the form above to schedule a departure.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="portal-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Package</th>
            <th>Dates</th>
            <th>Capacity</th>
            <th>Slots Held</th>
            <th>Slots Left</th>
            <th>Bookings</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($departures as $d): ?>
            <?php
              $depBadge = match ((string) $d['DepartureStatus']) {
                  'Open'      => 'badge-confirmed',
                  'Completed' => 'badge-completed',
                  default     => 'badge-expired',
              };
            ?>
            <tr>
              <td>#<?= e((string) $d['DepartureID']) ?></td>
              <td><strong><?= e($d['NationName']) ?></strong> &mdash; <?= e($d['PackageName']) ?></td>
              <td><?= e(format_date_range((string) $d['TravelDate'], (string) $d['EndDate'])) ?></td>
              <td><?= e((string) $d['Capacity']) ?></td>
              <td><?= e((string) $d['slots_held']) ?></td>
              <td><strong><?= e((string) max(0, (int) $d['slots_left'])) ?></strong></td>
              <td><?= e((string) $d['booking_count']) ?></td>
              <td><span class="badge <?= e($depBadge) ?>"><?= e($d['DepartureStatus']) ?></span></td>
              <td>
                <div class="action-row">
                  <a href="<?= e(url('director/passengers.php?departure=' . (int) $d['DepartureID'])) ?>" class="btn btn-light btn-xs">Manifest</a>
                  <a href="<?= e(url('director/departures.php?edit=' . (int) $d['DepartureID'])) ?>" class="btn btn-light btn-xs">Edit</a>
                  <?php if ((int) $d['booking_count'] === 0): ?>
                    <form method="post" action="<?= e(url('director/departures.php')) ?>" style="display: inline;" data-confirm="Delete this departure and free its dates?" data-confirm-label="Delete">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="departure_id" value="<?= e((string) $d['DepartureID']) ?>">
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
