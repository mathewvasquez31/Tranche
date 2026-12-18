<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/catalog_service.php';

$user = require_role('Director');
$pdo  = get_pdo();

$errors  = [];
$nations = get_all_nations($pdo);
$editId  = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT) ?: 0;
$editPkg = $editId > 0 ? get_admin_package_by_id($pdo, $editId) : null;

$formValues = [
    'nation_id'        => $editPkg ? (string) $editPkg['NationID'] : '',
    'package_name'     => $editPkg ? (string) $editPkg['PackageName'] : '',
    'description'      => $editPkg ? (string) $editPkg['Description'] : '',
    'inclusions'       => $editPkg ? (string) $editPkg['Inclusions'] : "Round-trip transportation\nGuided tour of featured stops\nSelected local food experience\nTravel assistance & support",
    'exclusions'       => $editPkg ? (string) ($editPkg['Exclusions'] ?? '') : '',
    'price_per_person' => $editPkg ? (string) $editPkg['PricePerPerson'] : '',
    'duration_days'    => $editPkg ? (string) $editPkg['DurationDays'] : '3',
    'image_path'       => $editPkg ? (string) $editPkg['ImagePath'] : '',
    'is_active'        => $editPkg ? ((int) $editPkg['IsActive'] === 1 ? '1' : '0') : '1',
    'itinerary_lines'  => $editPkg
        ? implode("\n", array_map(static fn ($it) => $it['Destination'] . ' | ' . $it['ActivityDescription'], $editPkg['itinerary']))
        : '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create' || $action === 'update') {
        $formValues = [
            'nation_id'        => (string) ($_POST['nation_id'] ?? ''),
            'package_name'     => (string) ($_POST['package_name'] ?? ''),
            'description'      => (string) ($_POST['description'] ?? ''),
            'inclusions'       => (string) ($_POST['inclusions'] ?? ''),
            'exclusions'       => (string) ($_POST['exclusions'] ?? ''),
            'price_per_person' => (string) ($_POST['price_per_person'] ?? ''),
            'duration_days'    => (string) ($_POST['duration_days'] ?? ''),
            'image_path'       => (string) ($_POST['image_path'] ?? ''),
            'is_active'        => isset($_POST['is_active']) ? '1' : '0',
            'itinerary_lines'  => (string) ($_POST['itinerary_lines'] ?? ''),
        ];
        if ($action === 'create') {
            $res = director_create_package($pdo, $formValues);
        } else {
            $targetId = filter_input(INPUT_POST, 'package_id', FILTER_VALIDATE_INT) ?: 0;
            $editId   = $targetId;
            $res      = director_update_package($pdo, $targetId, $formValues);
        }

        if ($res['ok']) {
            set_flash('success', $res['message']);
            redirect('director/packages.php');
        }
        $errors = $res['errors'];
    } elseif ($action === 'toggle_active') {
        $targetId = filter_input(INPUT_POST, 'package_id', FILTER_VALIDATE_INT) ?: 0;
        $active   = ((string) ($_POST['active'] ?? '0')) === '1' ? 1 : 0;
        $res      = director_toggle_package_active($pdo, $targetId, $active);
        set_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : implode(' ', $res['errors']));
        redirect('director/packages.php');
    } elseif ($action === 'delete') {
        $targetId = filter_input(INPUT_POST, 'package_id', FILTER_VALIDATE_INT) ?: 0;
        $res      = director_delete_package($pdo, $targetId);
        set_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : implode(' ', $res['errors']));
        redirect('director/packages.php');
    }
}

$packages = get_admin_packages($pdo);
$isEditing = ($editId > 0 && ($editPkg !== null || ($_POST['action'] ?? '') === 'update'));

$pageTitle = 'Manage Tour Packages';
require __DIR__ . '/../includes/header.php';
?>

<div class="portal-header-bar">
  <div>
    <p class="eyebrow">Director Portal</p>
    <h1 class="portal-title">Tour Packages</h1>
    <p class="portal-subtitle">Create, edit, activate/deactivate, or delete packages. Changes reflect on the public catalog immediately.</p>
  </div>
  <div class="action-row">
    <a href="<?= e(url('director/dashboard.php')) ?>" class="btn btn-light">&larr; Dashboard</a>
    <a href="<?= e(url('director/departures.php')) ?>" class="btn btn-dark">Manage Departures &rarr;</a>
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
  <h2 class="portal-section-title"><?= $isEditing ? 'Edit Package #' . e((string) $editId) : 'Add New Tour Package' ?></h2>
  <form method="post" action="<?= e(url('director/packages.php' . ($isEditing ? '?edit=' . $editId : ''))) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $isEditing ? 'update' : 'create' ?>">
    <?php if ($isEditing): ?>
      <input type="hidden" name="package_id" value="<?= e((string) $editId) ?>">
    <?php endif; ?>

    <div class="grid-3">
      <div class="form-field">
        <label for="nation_id">Nation <span class="required">*</span></label>
        <select id="nation_id" name="nation_id" class="form-input" required>
          <option value="">Select Nation...</option>
          <?php foreach ($nations as $n): ?>
            <option value="<?= e((string) $n['NationID']) ?>" <?= ($formValues['nation_id'] === (string) $n['NationID']) ? 'selected' : '' ?>>
              <?= e($n['NationName']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-field">
        <label for="package_name">Package Name <span class="required">*</span></label>
        <input id="package_name" name="package_name" type="text" class="form-input" maxlength="120" value="<?= e($formValues['package_name']) ?>" required>
      </div>

      <div class="form-field">
        <label for="image_path">Cover Image Path <span class="required">*</span></label>
        <input id="image_path" name="image_path" type="text" class="form-input" maxlength="255" value="<?= e($formValues['image_path']) ?>" placeholder="assets/mondstadt/mondstadt_tourpackagepic.png" required>
      </div>

      <div class="form-field">
        <label for="price_per_person">Price Per Person (₱) <span class="required">*</span></label>
        <input id="price_per_person" name="price_per_person" type="number" step="0.01" min="1" class="form-input" value="<?= e($formValues['price_per_person']) ?>" required>
      </div>

      <div class="form-field">
        <label for="duration_days">Duration (Days) <span class="required">*</span></label>
        <input id="duration_days" name="duration_days" type="number" min="1" max="30" class="form-input" value="<?= e($formValues['duration_days']) ?>" required>
      </div>

      <div class="form-field" style="display: flex; align-items: center;">
        <label class="lead-radio" style="margin-top: 20px;">
          <input type="checkbox" name="is_active" value="1" <?= $formValues['is_active'] === '1' ? 'checked' : '' ?>>
          Active (visible in public catalog)
        </label>
      </div>
    </div>

    <div class="form-field">
      <label for="description">Description <span class="required">*</span></label>
      <textarea id="description" name="description" rows="2" class="form-input" required><?= e($formValues['description']) ?></textarea>
    </div>

    <div class="grid-2">
      <div class="form-field">
        <label for="inclusions">Inclusions (one per line) <span class="required">*</span></label>
        <textarea id="inclusions" name="inclusions" rows="4" class="form-input" required><?= e($formValues['inclusions']) ?></textarea>
      </div>

      <div class="form-field">
        <label for="exclusions">Exclusions (optional, one per line)</label>
        <textarea id="exclusions" name="exclusions" rows="4" class="form-input"><?= e($formValues['exclusions']) ?></textarea>
      </div>
    </div>

    <div class="form-field">
      <label for="itinerary_lines">Itinerary Stops (one per line: <code>Destination | Activity Description</code>)</label>
      <textarea id="itinerary_lines" name="itinerary_lines" rows="3" class="form-input" placeholder="Cider Lake | Scenic lakeside arrival and welcoming lunch."><?= e($formValues['itinerary_lines']) ?></textarea>
    </div>

    <div class="action-row">
      <button type="submit" class="btn btn-dark"><?= $isEditing ? 'Save Package Changes' : 'Create Package' ?></button>
      <?php if ($isEditing): ?>
        <a href="<?= e(url('director/packages.php')) ?>" class="btn btn-light">Cancel Edit</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<div class="portal-card">
  <h2 class="portal-section-title">All Packages (<?= e((string) count($packages)) ?>)</h2>
  <?php if (empty($packages)): ?>
    <div class="empty-state"><p>No tour packages have been created yet. Use the form above to add your first package.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="portal-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Nation</th>
            <th>Package Name</th>
            <th>Duration</th>
            <th>Price</th>
            <th>Departures</th>
            <th>Bookings</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($packages as $p): ?>
            <?php $isAct = (int) $p['IsActive'] === 1; ?>
            <tr>
              <td>#<?= e((string) $p['PackageID']) ?></td>
              <td><?= e($p['NationName']) ?></td>
              <td><strong><?= e($p['PackageName']) ?></strong></td>
              <td><?= e((string) $p['DurationDays']) ?>D / <?= e((string) max(0, (int) $p['DurationDays'] - 1)) ?>N</td>
              <td><?= e(peso($p['PricePerPerson'])) ?></td>
              <td><?= e((string) $p['departure_count']) ?></td>
              <td><?= e((string) $p['booking_count']) ?></td>
              <td>
                <span class="badge <?= $isAct ? 'badge-confirmed' : 'badge-expired' ?>">
                  <?= $isAct ? 'Active' : 'Inactive' ?>
                </span>
              </td>
              <td>
                <div class="action-row">
                  <a href="<?= e(url('director/packages.php?edit=' . (int) $p['PackageID'])) ?>" class="btn btn-light btn-xs">Edit</a>
                  <form method="post" action="<?= e(url('director/packages.php')) ?>" style="display: inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_active">
                    <input type="hidden" name="package_id" value="<?= e((string) $p['PackageID']) ?>">
                    <input type="hidden" name="active" value="<?= $isAct ? '0' : '1' ?>">
                    <button type="submit" class="btn btn-light btn-xs"><?= $isAct ? 'Deactivate' : 'Activate' ?></button>
                  </form>
                  <?php if ((int) $p['booking_count'] === 0): ?>
                    <form method="post" action="<?= e(url('director/packages.php')) ?>" style="display: inline;" onsubmit="return confirm('Delete this package and all of its empty departures?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="package_id" value="<?= e((string) $p['PackageID']) ?>">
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
