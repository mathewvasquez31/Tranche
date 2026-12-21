<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/booking_service.php';

$user = require_role('Customer');
$pdo  = get_pdo();

$departureId = filter_input(INPUT_GET, 'departure', FILTER_VALIDATE_INT) ?: 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $departureId = filter_input(INPUT_POST, 'departure_id', FILTER_VALIDATE_INT) ?: $departureId;
}

$departure = $departureId > 0 ? get_departure_for_booking($pdo, $departureId) : null;
$errors    = [];

$paxCount = 1;
$leadIndex = 0;
$specialRequests = '';
$submittedPassengers = [];

if ($departure && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $slotsLeft = (int) $departure['slots_left'];
    $paxCountRaw = $_POST['passenger_count'] ?? '';
    if ($err = validate_positive_int($paxCountRaw, 1, max(1, $slotsLeft), 'Number of passengers')) {
        $errors[] = $err;
    } else {
        $paxCount = (int) $paxCountRaw;
    }

    $rawPax = $_POST['passengers'] ?? [];
    if (!is_array($rawPax)) {
        $rawPax = [];
    }
    // Trim array to requested passenger_count so stray fields aren't processed
    $rawPax = array_slice(array_values($rawPax), 0, $paxCount);
    $submittedPassengers = $rawPax;
    $leadIndex = $_POST['lead_index'] ?? 0;
    $specialRequests = (string) ($_POST['special_requests'] ?? '');

    if ($slotsLeft < 1) {
        $errors[] = 'This departure is fully booked.';
    } elseif (count($rawPax) !== $paxCount) {
        $errors[] = 'Please complete all passenger forms matching your group size.';
    } else {
        $validated = validate_passengers_input($rawPax, $leadIndex, (string) $departure['EndDate']);
        $errors = array_merge($errors, $validated['errors']);
    }

    if (empty($errors) && isset($validated)) {
        $result = create_booking($pdo, $user, $departureId, $validated['passengers'], $specialRequests);
        if ($result['ok']) {
            set_flash(
                'success',
                sprintf(
                    'Booking submitted! Booking Reference: %s | Invoice Reference: %s (%s). Confirmation logged to email.',
                    $result['booking_ref'],
                    $result['invoice_ref'],
                    peso($result['total'])
                )
            );
            redirect('customer/booking_view.php?id=' . $result['booking_id']);
        } else {
            $errors = $result['errors'];
        }
    }
}

// Pre-populate first passenger with customer account name on initial GET
if (empty($submittedPassengers)) {
    $submittedPassengers = [[
        'full_name'       => $user['FullName'],
        'birth_date'      => '',
        'sex'             => 'Female',
        'nationality'     => 'Filipino',
        'passport_number' => '',
        'passport_expiry' => '',
    ]];
}

$pageTitle = 'Book a Tour';
require __DIR__ . '/../includes/header.php';
?>

<div class="portal-header-bar">
  <div>
    <p class="eyebrow">Customer Portal</p>
    <h1 class="portal-title">Book a Tour</h1>
    <p class="portal-subtitle">Submit a Pending booking request and receive your booking &amp; invoice references.</p>
  </div>
  <a href="<?= e(url('customer/my_bookings.php')) ?>" class="btn btn-light">My Bookings</a>
</div>

<?php if (!$departure): ?>
  <div class="portal-card">
    <h2 class="portal-section-title">Choose an Upcoming Departure</h2>
    <?php $openDepartures = get_open_departures_for_selector($pdo); ?>
    <?php if (empty($openDepartures)): ?>
      <div class="empty-state">
        <p>No upcoming departures are currently open for booking.</p>
        <a href="<?= e(url('catalog.php')) ?>" class="btn btn-dark btn-xs">Browse Package Catalog</a>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="portal-table">
          <thead>
            <tr>
              <th>Nation</th>
              <th>Package</th>
              <th>Dates</th>
              <th>Price / Person</th>
              <th>Slots Left</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($openDepartures as $opt): ?>
              <?php $left = max(0, (int) $opt['slots_left']); ?>
              <tr>
                <td><?= e($opt['NationName']) ?></td>
                <td><?= e($opt['PackageName']) ?></td>
                <td><?= e(format_date_range($opt['TravelDate'], $opt['EndDate'])) ?></td>
                <td><?= e(peso($opt['PricePerPerson'])) ?></td>
                <td><?= $left > 0 ? e((string) $left) . ' / ' . e((string) $opt['Capacity']) : 'Fully booked' ?></td>
                <td>
                  <?php if ($left > 0): ?>
                    <a href="<?= e(url('customer/book.php?departure=' . (int) $opt['DepartureID'])) ?>" class="btn btn-dark btn-xs">Select</a>
                  <?php else: ?>
                    <span class="badge badge-expired">Fully booked</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
<?php else: ?>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error" role="alert">
      <strong>Please fix the following before submitting:</strong>
      <ul>
        <?php foreach ($errors as $err): ?>
          <li><?= e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <div class="portal-card">
    <h2 class="portal-section-title">Selected Departure</h2>
    <div class="grid-3">
      <div>
        <p class="kpi-label">Package</p>
        <p><strong><?= e($departure['NationName']) ?> &mdash; <?= e($departure['PackageName']) ?></strong></p>
      </div>
      <div>
        <p class="kpi-label">Travel Dates</p>
        <p><strong><?= e(format_date_range($departure['TravelDate'], $departure['EndDate'])) ?></strong></p>
      </div>
      <div>
        <p class="kpi-label">Price &amp; Slots</p>
        <p>
          <strong><?= e(peso($departure['PricePerPerson'])) ?></strong> / person
          &middot;
          <?php if ((int) $departure['slots_left'] > 0): ?>
            <span class="badge badge-confirmed"><?= e((string) $departure['slots_left']) ?> slots left</span>
          <?php else: ?>
            <span class="badge badge-rejected">Fully booked</span>
          <?php endif; ?>
        </p>
      </div>
    </div>
  </div>

  <?php if ((int) $departure['slots_left'] < 1): ?>
    <div class="alert alert-error">
      This departure is fully booked and cannot accept new bookings.
      <a href="<?= e(url('customer/book.php')) ?>">Choose another departure</a>.
    </div>
  <?php else: ?>
    <form method="post" action="<?= e(url('customer/book.php?departure=' . (int) $departure['DepartureID'])) ?>" class="portal-card" id="booking-form" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="departure_id" value="<?= e((string) $departure['DepartureID']) ?>">

      <h2 class="portal-section-title">1. Account Contact Details</h2>
      <div class="portal-card-white grid-3">
        <div>
          <p class="kpi-label">Account Holder</p>
          <p><strong><?= e($user['FullName']) ?></strong></p>
        </div>
        <div>
          <p class="kpi-label">Email</p>
          <p><strong><?= e($user['Email']) ?></strong></p>
        </div>
        <div>
          <p class="kpi-label">Mobile Number</p>
          <p><strong><?= e($user['MobileNumber']) ?></strong></p>
        </div>
      </div>

      <h2 class="portal-section-title">2. Travelers &amp; Passenger Manifest</h2>
      <div class="form-field" style="max-width: 260px;">
        <label for="passenger_count">Number of Passengers (1 to <?= e((string) $departure['slots_left']) ?>) <span class="required">*</span></label>
        <input
          class="form-input"
          type="number"
          id="passenger_count"
          name="passenger_count"
          min="1"
          max="<?= e((string) $departure['slots_left']) ?>"
          value="<?= e((string) $paxCount) ?>"
          required
        >
      </div>

      <div id="passengers-container">
        <?php for ($i = 0; $i < $paxCount; $i++): ?>
          <?php $px = $submittedPassengers[$i] ?? []; ?>
          <div class="passenger-block" data-pax-index="<?= $i ?>">
            <div class="passenger-block-head">
              <h3 class="passenger-block-title">Passenger <?= $i + 1 ?></h3>
              <label class="lead-radio">
                <input type="radio" name="lead_index" value="<?= $i ?>" <?= ((int) $leadIndex === $i) ? 'checked' : '' ?> required>
                Lead Passenger
              </label>
            </div>
            <div class="grid-3">
              <div class="form-field">
                <label>Full Name <span class="required">*</span></label>
                <input class="form-input" type="text" name="passengers[<?= $i ?>][full_name]" maxlength="100" value="<?= e((string) ($px['full_name'] ?? '')) ?>" required>
              </div>
              <div class="form-field">
                <label>Birth Date <span class="required">*</span></label>
                <input class="form-input" type="date" name="passengers[<?= $i ?>][birth_date]" value="<?= e((string) ($px['birth_date'] ?? '')) ?>" required>
              </div>
              <div class="form-field">
                <label>Sex <span class="required">*</span></label>
                <select class="form-input" name="passengers[<?= $i ?>][sex]" required>
                  <?php foreach (ALLOWED_SEX_VALUES as $sexOpt): ?>
                    <option value="<?= e($sexOpt) ?>" <?= (($px['sex'] ?? '') === $sexOpt) ? 'selected' : '' ?>><?= e($sexOpt) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-field">
                <label>Nationality <span class="required">*</span></label>
                <input class="form-input" type="text" name="passengers[<?= $i ?>][nationality]" maxlength="60" value="<?= e((string) ($px['nationality'] ?? 'Filipino')) ?>" required>
              </div>
              <div class="form-field">
                <label>Passport Number <span class="required">*</span></label>
                <input class="form-input" type="text" name="passengers[<?= $i ?>][passport_number]" maxlength="30" value="<?= e((string) ($px['passport_number'] ?? '')) ?>" required>
              </div>
              <div class="form-field">
                <label>Passport Expiry (after <?= e($departure['EndDate']) ?>) <span class="required">*</span></label>
                <input class="form-input" type="date" name="passengers[<?= $i ?>][passport_expiry]" min="<?= e(date('Y-m-d', strtotime($departure['EndDate'] . ' +1 day'))) ?>" value="<?= e((string) ($px['passport_expiry'] ?? '')) ?>" required>
              </div>
            </div>
          </div>
        <?php endfor; ?>
      </div>

      <h2 class="portal-section-title">3. Special Requests (Optional)</h2>
      <div class="form-field">
        <textarea class="form-input" name="special_requests" rows="3" maxlength="1000" placeholder="Dietary preferences, accessibility needs, or notes..."><?= e($specialRequests) ?></textarea>
      </div>

      <div class="booking-submit">
        <p class="booking-note">Submitting creates a <strong>Pending</strong> booking and a <strong>Draft</strong> invoice. Slots are held only after Director approval.</p>
        <div class="booking-total">
          <p class="total-label">Estimated Total</p>
          <p class="total-amount" id="est-total"><?= e(peso((float) $departure['PricePerPerson'] * $paxCount)) ?></p>
          <p class="total-calc" id="est-calc"><?= e(peso($departure['PricePerPerson'])) ?> &times; <?= e((string) $paxCount) ?></p>
        </div>
        <button type="submit" class="btn btn-dark">Submit Booking Request &rarr;</button>
      </div>
    </form>

    <script nonce="<?= e(csp_nonce()) ?>">
    (function () {
      var unitPrice = <?= json_encode((float) $departure['PricePerPerson']) ?>;
      var maxSlots  = <?= json_encode((int) $departure['slots_left']) ?>;
      var minExpiry = <?= json_encode(date('Y-m-d', strtotime($departure['EndDate'] . ' +1 day'))) ?>;
      var countInput = document.getElementById("passenger_count");
      var container  = document.getElementById("passengers-container");
      var estTotal   = document.getElementById("est-total");
      var estCalc    = document.getElementById("est-calc");

      function formatPeso(n) {
        return "₱" + Number(n).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      }

      function buildBlock(index) {
        var div = document.createElement("div");
        div.className = "passenger-block";
        div.setAttribute("data-pax-index", String(index));
        div.innerHTML =
          '<div class="passenger-block-head">' +
            '<h3 class="passenger-block-title">Passenger ' + (index + 1) + '</h3>' +
            '<label class="lead-radio">' +
              '<input type="radio" name="lead_index" value="' + index + '" required> Lead Passenger' +
            '</label>' +
          '</div>' +
          '<div class="grid-3">' +
            '<div class="form-field"><label>Full Name <span class="required">*</span></label>' +
              '<input class="form-input" type="text" name="passengers[' + index + '][full_name]" maxlength="100" required></div>' +
            '<div class="form-field"><label>Birth Date <span class="required">*</span></label>' +
              '<input class="form-input" type="date" name="passengers[' + index + '][birth_date]" required></div>' +
            '<div class="form-field"><label>Sex <span class="required">*</span></label>' +
              '<select class="form-input" name="passengers[' + index + '][sex]" required>' +
                '<option value="Male">Male</option><option value="Female" selected>Female</option><option value="Other">Other</option>' +
              '</select></div>' +
            '<div class="form-field"><label>Nationality <span class="required">*</span></label>' +
              '<input class="form-input" type="text" name="passengers[' + index + '][nationality]" maxlength="60" value="Filipino" required></div>' +
            '<div class="form-field"><label>Passport Number <span class="required">*</span></label>' +
              '<input class="form-input" type="text" name="passengers[' + index + '][passport_number]" maxlength="30" required></div>' +
            '<div class="form-field"><label>Passport Expiry <span class="required">*</span></label>' +
              '<input class="form-input" type="date" name="passengers[' + index + '][passport_expiry]" min="' + minExpiry + '" required></div>' +
          '</div>';
        return div;
      }

      function syncPassengers() {
        var n = parseInt(countInput.value, 10);
        if (isNaN(n) || n < 1) n = 1;
        if (n > maxSlots) n = maxSlots;

        var current = container.querySelectorAll(".passenger-block").length;
        while (current < n) {
          container.appendChild(buildBlock(current));
          current++;
        }
        while (current > n) {
          container.removeChild(container.lastElementChild);
          current--;
        }

        if (!container.querySelector('input[name="lead_index"]:checked')) {
          var firstRadio = container.querySelector('input[name="lead_index"]');
          if (firstRadio) firstRadio.checked = true;
        }

        estTotal.textContent = formatPeso(unitPrice * n);
        estCalc.textContent = formatPeso(unitPrice) + " × " + n;
      }

      countInput.addEventListener("input", syncPassengers);
      countInput.addEventListener("change", syncPassengers);
    })();
    </script>
  <?php endif; ?>

<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
