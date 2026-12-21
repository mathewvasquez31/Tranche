<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/catalog_service.php';

$user = require_role('Director');
$pdo  = get_pdo();

$errors  = [];
$nationErrors = [];
$nationForm   = [];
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

if (!$editPkg && isset($_GET['new_nation'])) {
    $formValues['nation_id'] = (string) (filter_input(INPUT_GET, 'new_nation', FILTER_VALIDATE_INT) ?: '');
}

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
        [$coverPath, $coverErr] = save_nation_image($_FILES['cover_image'] ?? ['error' => UPLOAD_ERR_NO_FILE], '', 'Cover image', false, 'assets/packages');
        if ($coverPath) {
            $formValues['image_path'] = $coverPath;
        }
        if ($coverErr) {
            $res = ['ok' => false, 'errors' => [$coverErr]];
        } elseif ($action === 'create') {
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
    } elseif ($action === 'create_nation') {
        $nationForm = $_POST;
        $res = director_create_nation($pdo, $_POST, nation_files((array) ($_FILES["nation_img"] ?? [])));
        if ($res['ok']) {
            set_flash('success', $res['message']);
            redirect('director/packages.php?new_nation=' . (int) $res['nation_id']);
        }
        $nationErrors = $res['errors'];
    } elseif ($action === 'delete_nation') {
        $res = director_delete_nation($pdo, filter_input(INPUT_POST, 'nation_id', FILTER_VALIDATE_INT) ?: 0);
        set_flash($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : implode(' ', $res['errors']));
        redirect('director/packages.php');
    }
}

$packages = get_admin_packages($pdo);
$customNations = get_custom_nations($pdo);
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
  <form method="post" enctype="multipart/form-data" data-validate action="<?= e(url('director/packages.php' . ($isEditing ? '?edit=' . $editId : ''))) ?>">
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
          <option value="__new__">+ Create new nation&hellip;</option>
        </select>
        <button type="button" class="btn btn-light btn-xs" style="margin-top: 6px;" data-open-nation-dialog>+ New nation</button>
      </div>

      <div class="form-field">
        <label for="package_name">Package Name <span class="required">*</span></label>
        <input id="package_name" name="package_name" type="text" class="form-input" maxlength="120" value="<?= e($formValues['package_name']) ?>" required>
      </div>

      <div class="form-field">
        <label for="cover_image">Cover Image <small>(optional: blank uses the nation's photo)</small></label>
        <input type="hidden" name="image_path" value="<?= e($formValues['image_path']) ?>">
        <input id="cover_image" name="cover_image" type="file" class="form-input" accept="image/jpeg,image/png,image/webp">
        <?php if ($formValues['image_path'] !== ''): ?>
          <p class="file-help"><img class="nation-thumb" src="<?= e(url($formValues['image_path'])) ?>" alt=""> Current image (choose a file to replace it)</p>
        <?php endif; ?>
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
                  <a href="<?= e(url('director/packages.php?edit=' . (int) $p['PackageID'])) ?>" class="btn-icon" title="Edit package" aria-label="Edit package"><?= ui_icon('edit') ?></a>
                  <form method="post" action="<?= e(url('director/packages.php')) ?>" style="display: inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_active">
                    <input type="hidden" name="package_id" value="<?= e((string) $p['PackageID']) ?>">
                    <input type="hidden" name="active" value="<?= $isAct ? '0' : '1' ?>">
                    <button type="submit" class="btn-icon" title="<?= $isAct ? 'Deactivate (hide from catalog)' : 'Activate (show in catalog)' ?>" aria-label="<?= $isAct ? 'Deactivate package' : 'Activate package' ?>"><?= ui_icon($isAct ? 'eye-off' : 'eye') ?></button>
                  </form>
                  <?php if ((int) $p['booking_count'] === 0): ?>
                    <form method="post" action="<?= e(url('director/packages.php')) ?>" style="display: inline;" data-confirm="Delete this package and all of its empty departures?" data-confirm-label="Delete">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="package_id" value="<?= e((string) $p['PackageID']) ?>">
                      <button type="submit" class="btn-icon danger" title="Delete package" aria-label="Delete package"><?= ui_icon('trash') ?></button>
                    </form>
                  <?php else: ?>
                    <span class="btn-icon is-disabled" title="Has bookings: deactivate it instead of deleting" aria-label="Delete unavailable: package has bookings"><?= ui_icon('trash') ?></span>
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

<div class="portal-card" style="margin-top: 24px;">
  <h2 class="portal-section-title">Custom Nations</h2>
  <?php if (empty($customNations)): ?>
    <div class="empty-state"><p>No custom nations yet. Use &ldquo;+ New nation&rdquo; to add one.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="portal-table">
        <thead><tr><th>Card</th><th>Nation</th><th>Packages</th><th>Page</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($customNations as $cn): ?>
            <tr>
              <td><img class="nation-thumb" src="<?= e(url((string) $cn['ImagePath'])) ?>" alt=""></td>
              <td><?= e($cn['NationName']) ?></td>
              <td><?= e((string) $cn['package_count']) ?></td>
              <td><a href="<?= e(nation_url($cn)) ?>" class="btn-icon" title="View nation page" aria-label="View nation page"><?= ui_icon('external') ?></a></td>
              <td>
                <?php if ((int) $cn['package_count'] === 0): ?>
                  <form method="post" action="<?= e(url('director/packages.php')) ?>" data-confirm="Remove this nation and its images? This cannot be undone." data-confirm-label="Remove">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_nation">
                    <input type="hidden" name="nation_id" value="<?= e((string) $cn['NationID']) ?>">
                    <button type="submit" class="btn-icon danger" title="Remove nation" aria-label="Remove nation"><?= ui_icon('trash') ?></button>
                  </form>
                <?php else: ?>
                  <span class="muted">Delete its packages first</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php
$nf = static fn (string $k): string => e((string) ($nationForm[$k] ?? ''));
$imgField = static function (string $key, string $label, bool $required, string $help = ''): string {
    return '<div class="form-field"><label for="img_' . $key . '">' . e($label) . ($required ? ' <span class="required">*</span>' : ' <small>(optional)</small>') . '</label>'
         . '<input id="img_' . $key . '" class="form-input" type="file" name="nation_img[' . $key . ']" accept="image/jpeg,image/png,image/webp"' . ($required ? ' required' : '') . '>'
         . ($help !== '' ? '<p class="file-help">' . e($help) . '</p>' : '') . '</div>';
};
?>
<dialog id="nation-dialog" class="nation-dialog" data-open="<?= $nationErrors ? '1' : '0' ?>">
  <form method="post" enctype="multipart/form-data" data-validate action="<?= e(url('director/packages.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create_nation">
    <h2 class="portal-section-title">Create a New Nation</h2>
    <p class="file-help">Add the details and pictures once. The nation page, destination card, catalog filter and package form are created automatically. JPG, PNG or WEBP, up to 5 MB each.</p>

    <?php if ($nationErrors): ?>
      <div class="alert alert-error" role="alert"><ul><?php foreach ($nationErrors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>Please choose the image files again.</div>
    <?php endif; ?>

    <div class="form-field"><label for="nation_name">Nation name <span class="required">*</span></label>
      <input id="nation_name" class="form-input" type="text" name="nation_name" maxlength="60" value="<?= $nf('nation_name') ?>" required></div>
    <div class="form-field"><label for="nation_tagline">Tagline <span class="required">*</span></label>
      <input id="nation_tagline" class="form-input" type="text" name="nation_tagline" maxlength="150" value="<?= $nf('nation_tagline') ?>" required></div>
    <div class="form-field"><label for="nation_about">About this nation <span class="required">*</span></label>
      <textarea id="nation_about" class="form-input" name="nation_about" rows="3" maxlength="1500" required><?= $nf('nation_about') ?></textarea></div>
    <div class="form-field"><label for="nation_color">Theme color</label>
      <input id="nation_color" type="color" name="nation_color" value="<?= e(preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($nationForm['nation_color'] ?? '')) ? (string) $nationForm['nation_color'] : '#5B7DB1') ?>"></div>

    <?= $imgField('card', 'Destination card image', true, 'Any scenic photo (portrait works best). The gold frame, emblem and nation name are added automatically.') ?>
    <?= $imgField('hero', 'Hero banner image', true, 'Wide image at the top of the nation page.') ?>
    <?= $imgField('stop_1', 'Featured stop 1', true, 'Finished card artwork (picture with its title and description), like the other nation pages.') ?>
    <div class="form-field"><label for="stop_alt_1">Stop 1 caption</label><input id="stop_alt_1" class="form-input" type="text" name="stop_alt_1" maxlength="80" value="<?= $nf('stop_alt_1') ?>"></div>
    <?= $imgField('stop_2', 'Featured stop 2', true) ?>
    <div class="form-field"><label for="stop_alt_2">Stop 2 caption</label><input id="stop_alt_2" class="form-input" type="text" name="stop_alt_2" maxlength="80" value="<?= $nf('stop_alt_2') ?>"></div>
    <?= $imgField('stop_3', 'Featured stop 3', true) ?>
    <div class="form-field"><label for="stop_alt_3">Stop 3 caption</label><input id="stop_alt_3" class="form-input" type="text" name="stop_alt_3" maxlength="80" value="<?= $nf('stop_alt_3') ?>"></div>
    <?= $imgField('stops_bg', 'Featured stops background', false, 'Shown faded behind the Featured Stops section, like the other nation pages.') ?>
    <?= $imgField('icon', 'Element icon', false, 'Small symbol beside headings and in the middle of the destination card. Defaults to the Celestia logo.') ?>
    <?= $imgField('emblem', 'Emblem / watermark', false) ?>

    <div class="dialog-actions">
      <button type="button" class="btn btn-light" data-close-nation-dialog>Cancel</button>
      <button type="submit" class="btn btn-dark">Create nation</button>
    </div>
  </form>
</dialog>
<script src="<?= e(url('js/nation-modal.js')) ?>" defer></script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
