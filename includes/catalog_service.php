<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/booking_service.php';

const ALLOWED_INQUIRY_TYPES = [
    'Package Inquiry',
    'Booking Concern',
    'Payments',
    'General Inquiry',
];

/* ============================================================================
   PUBLIC CATALOG & PACKAGE DETAILS
   ============================================================================ */

function get_all_nations(PDO $pdo): array
{
    return $pdo->query('SELECT NationID, NationName, Description, ImagePath, Slug, ThemeColor, ElementIconPath FROM NATION ORDER BY NationID ASC')->fetchAll();
}

function get_published_faqs(PDO $pdo): array
{
    return $pdo->query('SELECT FaqID, Question, Answer FROM FAQ WHERE IsPublished = 1 ORDER BY SortOrder ASC, FaqID ASC')->fetchAll();
}

function get_displayed_reviews(PDO $pdo): array
{
    return $pdo->query(
        "SELECT r.ReviewID, r.Rating, r.ReviewMessage, r.ReviewDate, u.FullName
         FROM REVIEW r
         JOIN BOOKING b ON b.BookingID = r.BookingID
         JOIN USER u ON u.UserID = b.UserID
         WHERE r.IsDisplayed = 1
         ORDER BY r.ReviewDate DESC, r.ReviewID DESC"
    )->fetchAll();
}

function get_public_catalog_packages(PDO $pdo, array $filters): array
{
    $where  = ['p.IsActive = 1'];
    $params = [];

    $nationId = $filters['nation'] ?? '';
    if ($nationId !== '' && filter_var($nationId, FILTER_VALIDATE_INT) !== false) {
        $where[]  = 'p.NationID = ?';
        $params[] = (int) $nationId;
    }

    $priceRange = trim((string) ($filters['price_range'] ?? ''));
    if ($priceRange === 'under_15000') {
        $where[] = 'p.PricePerPerson < 15000';
    } elseif ($priceRange === '15000_18000') {
        $where[] = 'p.PricePerPerson BETWEEN 15000 AND 18000';
    } elseif ($priceRange === 'above_18000') {
        $where[] = 'p.PricePerPerson > 18000';
    }

    $duration = $filters['duration'] ?? '';
    if ($duration !== '' && filter_var($duration, FILTER_VALIDATE_INT) !== false) {
        $where[]  = 'p.DurationDays = ?';
        $params[] = (int) $duration;
    }

    $month = trim((string) ($filters['month'] ?? ''));
    $monthValid = ($month !== '' && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month));

    $availOnly = (($filters['available_only'] ?? '') === '1');

    // Compute upcoming departures (TravelDate >= CURDATE(), DepartureStatus = 'Open')
    // and slots left per departure cleanly using prepared statements.
    $whereSql = implode(' AND ', $where);

    $sql = "SELECT p.PackageID, p.NationID, p.PackageName, p.Description, p.PricePerPerson,
                   p.DurationDays, p.ImagePath, n.NationName
            FROM TOURPACKAGE p
            JOIN NATION n ON n.NationID = p.NationID
            WHERE {$whereSql}
            ORDER BY p.NationID ASC, p.PricePerPerson ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $packages = $stmt->fetchAll();

    // Fetch upcoming departures with slots_left
    $depStmt = $pdo->query(
        "SELECT d.DepartureID, d.PackageID, d.TravelDate, d.EndDate, d.Capacity,
                (d.Capacity - COALESCE(held.cnt, 0)) AS slots_left
         FROM DEPARTURE d
         LEFT JOIN (
             SELECT b.DepartureID, COUNT(ps.PassengerID) AS cnt
             FROM BOOKING b
             JOIN PASSENGER ps ON ps.BookingID = b.BookingID
             WHERE b.BookingStatus IN ('Awaiting Payment', 'Payment Under Review', 'Confirmed', 'Completed')
             GROUP BY b.DepartureID
         ) held ON held.DepartureID = d.DepartureID
         WHERE d.DepartureStatus = 'Open'
           AND d.TravelDate >= CURDATE()
         ORDER BY d.TravelDate ASC"
    );
    $allDeps = $depStmt->fetchAll();

    $depsByPkg = [];
    foreach ($allDeps as $d) {
        $depsByPkg[(int) $d['PackageID']][] = $d;
    }

    $result = [];
    foreach ($packages as $pkg) {
        $pid  = (int) $pkg['PackageID'];
        $deps = $depsByPkg[$pid] ?? [];

        if ($monthValid) {
            $deps = array_values(array_filter($deps, static fn ($d) => str_starts_with((string) $d['TravelDate'], $month)));
            if (empty($deps)) {
                continue;
            }
        }

        if ($availOnly) {
            $deps = array_values(array_filter($deps, static fn ($d) => (int) $d['slots_left'] > 0));
            if (empty($deps)) {
                continue;
            }
        }

        $nextDep = $deps[0] ?? null;
        $pkg['next_departure'] = $nextDep ? $nextDep['TravelDate'] : null;
        $pkg['next_end_date']  = $nextDep ? $nextDep['EndDate'] : null;
        $pkg['next_dep_id']    = $nextDep ? (int) $nextDep['DepartureID'] : null;
        $pkg['slots_left']     = $nextDep ? max(0, (int) $nextDep['slots_left']) : 0;
        $result[] = $pkg;
    }

    return $result;
}

function get_public_package_detail(PDO $pdo, int $packageId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT p.*, n.NationName
         FROM TOURPACKAGE p
         JOIN NATION n ON n.NationID = p.NationID
         WHERE p.PackageID = ? AND p.IsActive = 1
         LIMIT 1"
    );
    $stmt->execute([$packageId]);
    $pkg = $stmt->fetch();
    if (!$pkg) {
        return null;
    }

    $itinStmt = $pdo->prepare(
        'SELECT DayNumber, Destination, ActivityDescription FROM ITINERARYITEM WHERE PackageID = ? ORDER BY DayNumber ASC'
    );
    $itinStmt->execute([$packageId]);
    $pkg['itinerary'] = $itinStmt->fetchAll();

    $depStmt = $pdo->prepare(
        "SELECT d.DepartureID, d.TravelDate, d.EndDate, d.Capacity, d.DepartureStatus,
                (d.Capacity - COALESCE(held.cnt, 0)) AS slots_left
         FROM DEPARTURE d
         LEFT JOIN (
             SELECT b.DepartureID, COUNT(ps.PassengerID) AS cnt
             FROM BOOKING b
             JOIN PASSENGER ps ON ps.BookingID = b.BookingID
             WHERE b.BookingStatus IN ('Awaiting Payment', 'Payment Under Review', 'Confirmed', 'Completed')
             GROUP BY b.DepartureID
         ) held ON held.DepartureID = d.DepartureID
         WHERE d.PackageID = ?
           AND d.DepartureStatus = 'Open'
           AND d.TravelDate >= CURDATE()
         ORDER BY d.TravelDate ASC"
    );
    $depStmt->execute([$packageId]);
    $pkg['departures'] = $depStmt->fetchAll();

    return $pkg;
}

function get_nation_page_data(PDO $pdo, string $nationName): ?array
{
    $stmt = $pdo->prepare('SELECT PackageID FROM TOURPACKAGE p JOIN NATION n ON n.NationID = p.NationID WHERE n.NationName = ? AND p.IsActive = 1 ORDER BY p.PackageID ASC LIMIT 1');
    $stmt->execute([$nationName]);
    $pkgId = $stmt->fetchColumn();
    if (!$pkgId) {
        return null;
    }
    return get_public_package_detail($pdo, (int) $pkgId);
}

/* ============================================================================
   DIRECTOR PACKAGE CRUD
   ============================================================================ */

function get_admin_packages(PDO $pdo): array
{
    return $pdo->query(
        "SELECT p.*, n.NationName,
                (SELECT COUNT(*) FROM DEPARTURE d WHERE d.PackageID = p.PackageID) AS departure_count,
                (SELECT COUNT(*) FROM BOOKING b JOIN DEPARTURE d2 ON d2.DepartureID = b.DepartureID WHERE d2.PackageID = p.PackageID) AS booking_count,
                (SELECT COUNT(*) FROM BOOKING b2 JOIN DEPARTURE d3 ON d3.DepartureID = b2.DepartureID
                 WHERE d3.PackageID = p.PackageID
                   AND b2.BookingStatus IN ('Awaiting Payment', 'Payment Under Review', 'Confirmed', 'Completed')) AS held_booking_count
         FROM TOURPACKAGE p
         JOIN NATION n ON n.NationID = p.NationID
         ORDER BY p.IsActive DESC, n.NationID ASC, p.PackageID ASC"
    )->fetchAll();
}

function get_admin_package_by_id(PDO $pdo, int $packageId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM TOURPACKAGE WHERE PackageID = ? LIMIT 1');
    $stmt->execute([$packageId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }

    $itin = $pdo->prepare('SELECT DayNumber, Destination, ActivityDescription FROM ITINERARYITEM WHERE PackageID = ? ORDER BY DayNumber ASC');
    $itin->execute([$packageId]);
    $row['itinerary'] = $itin->fetchAll();
    return $row;
}

function validate_package_input(array $data): array
{
    $errors = [];
    $nationId = filter_var($data['nation_id'] ?? '', FILTER_VALIDATE_INT);
    $name     = trim((string) ($data['package_name'] ?? ''));
    $desc     = trim((string) ($data['description'] ?? ''));
    $incl     = trim((string) ($data['inclusions'] ?? ''));
    $excl     = trim((string) ($data['exclusions'] ?? ''));
    $priceRaw = trim((string) ($data['price_per_person'] ?? ''));
    $durRaw   = $data['duration_days'] ?? '';
    $imgPath  = trim((string) ($data['image_path'] ?? ''));
    $isActive = isset($data['is_active']) && (string) $data['is_active'] === '1' ? 1 : 0;

    if (!$nationId || $nationId < 1) {
        $errors[] = 'Please select a valid nation.';
    }
    if ($name === '' || mb_strlen($name, 'UTF-8') > 120) {
        $errors[] = 'Package name is required (max 120 characters).';
    }
    if ($desc === '') {
        $errors[] = 'Description is required.';
    }
    if ($incl === '') {
        $errors[] = 'Inclusions are required.';
    }
    if (!is_numeric($priceRaw) || (float) $priceRaw <= 0) {
        $errors[] = 'Price per person must be a positive number.';
    }
    if ($err = validate_positive_int($durRaw, 1, 30, 'Duration (days)')) {
        $errors[] = $err;
    }
    if ($imgPath === '' || mb_strlen($imgPath, 'UTF-8') > 255) {
        $errors[] = 'Cover image path is required (max 255 characters).';
    }

    return [
        'errors' => $errors,
        'clean'  => [
            'nation_id'        => (int) $nationId,
            'package_name'     => $name,
            'description'      => $desc,
            'inclusions'       => $incl,
            'exclusions'       => $excl !== '' ? $excl : null,
            'price_per_person' => round((float) $priceRaw, 2),
            'duration_days'    => (int) $durRaw,
            'image_path'       => $imgPath,
            'is_active'        => $isActive,
        ],
    ];
}

function director_save_itinerary_lines(PDO $pdo, int $packageId, string $itineraryText): void
{
    $pdo->prepare('DELETE FROM ITINERARYITEM WHERE PackageID = ?')->execute([$packageId]);
    $lines = preg_split('/\r\n|\r|\n/', trim($itineraryText)) ?: [];
    $day = 1;
    $ins = $pdo->prepare('INSERT INTO ITINERARYITEM (PackageID, DayNumber, Destination, ActivityDescription) VALUES (?, ?, ?, ?)');
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        $parts = explode('|', $line, 2);
        $dest  = mb_substr(trim($parts[0]), 0, 120, 'UTF-8');
        $act   = isset($parts[1]) ? trim($parts[1]) : $dest;
        if ($dest === '') {
            continue;
        }
        $ins->execute([$packageId, $day, $dest, $act !== '' ? $act : $dest]);
        $day++;
    }
}

function director_create_package(PDO $pdo, array $data): array
{
    $data = apply_package_image_fallback($pdo, $data);
    $val = validate_package_input($data);
    if (!empty($val['errors'])) {
        return ['ok' => false, 'errors' => $val['errors']];
    }
    $c = $val['clean'];

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'INSERT INTO TOURPACKAGE (NationID, PackageName, Description, Inclusions, Exclusions, PricePerPerson, DurationDays, ImagePath, IsActive)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $c['nation_id'], $c['package_name'], $c['description'], $c['inclusions'],
            $c['exclusions'], $c['price_per_person'], $c['duration_days'], $c['image_path'], $c['is_active'],
        ]);
        $pkgId = (int) $pdo->lastInsertId();
        director_save_itinerary_lines($pdo, $pkgId, (string) ($data['itinerary_lines'] ?? ''));
        $pdo->commit();
        return ['ok' => true, 'message' => 'Tour package created.'];
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ((string) $ex->getCode() === '23000') {
            return ['ok' => false, 'errors' => ['A package with that name already exists for the selected nation.']];
        }
        return ['ok' => false, 'errors' => ['Unable to create package.']];
    }
}

function director_update_package(PDO $pdo, int $packageId, array $data): array
{
    $data = apply_package_image_fallback($pdo, $data);
    $val = validate_package_input($data);
    if (!empty($val['errors'])) {
        return ['ok' => false, 'errors' => $val['errors']];
    }
    $c = $val['clean'];

    try {
        $pdo->beginTransaction();
        $curStmt = $pdo->prepare('SELECT DurationDays FROM TOURPACKAGE WHERE PackageID = ? FOR UPDATE');
        $curStmt->execute([$packageId]);
        $existing = $curStmt->fetch();
        if (!$existing) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Package not found.']];
        }

        if ((int) $existing['DurationDays'] !== $c['duration_days']) {
            $heldStmt = $pdo->prepare(
                "SELECT COUNT(*) FROM BOOKING b
                 JOIN DEPARTURE d ON d.DepartureID = b.DepartureID
                 WHERE d.PackageID = ?
                   AND b.BookingStatus IN ('Awaiting Payment', 'Payment Under Review', 'Confirmed', 'Completed')"
            );
            $heldStmt->execute([$packageId]);
            if ((int) $heldStmt->fetchColumn() > 0) {
                $pdo->rollBack();
                return ['ok' => false, 'errors' => ['Cannot change DurationDays while any departure of this package has slot-holding bookings.']];
            }
            // Keep existing empty/non-held departures' EndDate synchronized with new DurationDays
            $depsToShift = $pdo->prepare('SELECT DepartureID, TravelDate FROM DEPARTURE WHERE PackageID = ? FOR UPDATE');
            $depsToShift->execute([$packageId]);
            $updDepEnd = $pdo->prepare('UPDATE DEPARTURE SET EndDate = ? WHERE DepartureID = ?');
            foreach ($depsToShift->fetchAll() as $depRow) {
                $newEnd = date('Y-m-d', strtotime((string) $depRow['TravelDate'] . ' +' . ($c['duration_days'] - 1) . ' days'));
                $updDepEnd->execute([$newEnd, (int) $depRow['DepartureID']]);
            }
        }

        $stmt = $pdo->prepare(
            'UPDATE TOURPACKAGE
             SET NationID = ?, PackageName = ?, Description = ?, Inclusions = ?, Exclusions = ?,
                 PricePerPerson = ?, DurationDays = ?, ImagePath = ?, IsActive = ?
             WHERE PackageID = ?'
        );
        $stmt->execute([
            $c['nation_id'], $c['package_name'], $c['description'], $c['inclusions'],
            $c['exclusions'], $c['price_per_person'], $c['duration_days'], $c['image_path'], $c['is_active'],
            $packageId,
        ]);

        if (isset($data['itinerary_lines'])) {
            director_save_itinerary_lines($pdo, $packageId, (string) $data['itinerary_lines']);
        }

        $pdo->commit();
        return ['ok' => true, 'message' => 'Tour package updated. New price applies to future bookings only.'];
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ((string) $ex->getCode() === '23000') {
            return ['ok' => false, 'errors' => ['A package with that name already exists for the selected nation.']];
        }
        return ['ok' => false, 'errors' => ['Unable to update package.']];
    }
}

function director_toggle_package_active(PDO $pdo, int $packageId, int $active): array
{
    $stmt = $pdo->prepare('UPDATE TOURPACKAGE SET IsActive = ? WHERE PackageID = ?');
    $stmt->execute([$active ? 1 : 0, $packageId]);
    if ($stmt->rowCount() === 0) {
        return ['ok' => false, 'errors' => ['Package not found or no change.']];
    }
    return ['ok' => true, 'message' => $active ? 'Package activated and visible in catalog.' : 'Package deactivated and hidden from catalog.'];
}

function director_delete_package(PDO $pdo, int $packageId): array
{
    try {
        $pdo->beginTransaction();
        $chk = $pdo->prepare(
            'SELECT COUNT(*) FROM BOOKING b JOIN DEPARTURE d ON d.DepartureID = b.DepartureID WHERE d.PackageID = ?'
        );
        $chk->execute([$packageId]);
        if ((int) $chk->fetchColumn() > 0) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Cannot delete package because bookings exist. Deactivate it instead to preserve history.']];
        }

        $del = $pdo->prepare('DELETE FROM TOURPACKAGE WHERE PackageID = ?');
        $del->execute([$packageId]);
        $pdo->commit();
        return ['ok' => true, 'message' => 'Package and its empty departures deleted.'];
    } catch (Throwable) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'errors' => ['Unable to delete package.']];
    }
}

/* ============================================================================
   DIRECTOR DEPARTURE CRUD (Non-overlapping across ALL packages)
   ============================================================================ */

function get_admin_departures(PDO $pdo): array
{
    return $pdo->query(
        "SELECT d.*, p.PackageName, p.DurationDays, n.NationName,
                COALESCE(held.cnt, 0) AS slots_held,
                (d.Capacity - COALESCE(held.cnt, 0)) AS slots_left,
                (SELECT COUNT(*) FROM BOOKING b_all WHERE b_all.DepartureID = d.DepartureID) AS booking_count
         FROM DEPARTURE d
         JOIN TOURPACKAGE p ON p.PackageID = d.PackageID
         JOIN NATION n ON n.NationID = p.NationID
         LEFT JOIN (
             SELECT b.DepartureID, COUNT(ps.PassengerID) AS cnt
             FROM BOOKING b
             JOIN PASSENGER ps ON ps.BookingID = b.BookingID
             WHERE b.BookingStatus IN ('Awaiting Payment', 'Payment Under Review', 'Confirmed', 'Completed')
             GROUP BY b.DepartureID
         ) held ON held.DepartureID = d.DepartureID
         ORDER BY d.TravelDate DESC, d.DepartureID DESC"
    )->fetchAll();
}

function director_check_departure_overlap(PDO $pdo, string $startDate, string $endDate, int $excludeDepartureId = 0): ?array
{
    $stmt = $pdo->prepare(
        "SELECT d.DepartureID, d.TravelDate, d.EndDate, p.PackageName
         FROM DEPARTURE d
         JOIN TOURPACKAGE p ON p.PackageID = d.PackageID
         WHERE d.DepartureID != ?
           AND d.TravelDate <= ?
           AND d.EndDate >= ?
         LIMIT 1"
    );
    $stmt->execute([$excludeDepartureId, $endDate, $startDate]);
    $hit = $stmt->fetch();
    return $hit ?: null;
}

function director_create_departure(PDO $pdo, int $packageId, string $travelDate, mixed $capacityRaw): array
{
    $errors = [];
    if ($packageId < 1) {
        $errors[] = 'Please select a package.';
    }
    if ($err = validate_ymd_date($travelDate, 'Travel date')) {
        $errors[] = $err;
    } elseif ($travelDate < date('Y-m-d')) {
        $errors[] = 'Travel date cannot be in the past.';
    }
    if ($err = validate_positive_int($capacityRaw, 1, 500, 'Capacity')) {
        $errors[] = $err;
    }
    if (!empty($errors)) {
        return ['ok' => false, 'errors' => $errors];
    }

    try {
        $pdo->beginTransaction();
        $pkgStmt = $pdo->prepare('SELECT DurationDays, PackageName FROM TOURPACKAGE WHERE PackageID = ? LIMIT 1');
        $pkgStmt->execute([$packageId]);
        $pkg = $pkgStmt->fetch();
        if (!$pkg) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Selected package not found.']];
        }

        $endDate = date('Y-m-d', strtotime($travelDate . ' +' . ((int) $pkg['DurationDays'] - 1) . ' days'));

        // Lock departures table check or rows to enforce Director single-trip schedule rule
        $overlap = director_check_departure_overlap($pdo, $travelDate, $endDate, 0);
        if ($overlap) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => [sprintf(
                'Schedule overlap blocked: conflicts with %s (%s to %s). Director can run only one trip at a time.',
                $overlap['PackageName'],
                $overlap['TravelDate'],
                $overlap['EndDate']
            )]];
        }

        $ins = $pdo->prepare(
            "INSERT INTO DEPARTURE (PackageID, TravelDate, EndDate, Capacity, DepartureStatus)
             VALUES (?, ?, ?, ?, 'Open')"
        );
        $ins->execute([$packageId, $travelDate, $endDate, (int) $capacityRaw]);
        $pdo->commit();
        return ['ok' => true, 'message' => "Departure scheduled ({$travelDate} to {$endDate})."];
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ((string) $ex->getCode() === '23000') {
            return ['ok' => false, 'errors' => ['A departure already exists starting on that date.']];
        }
        return ['ok' => false, 'errors' => ['Unable to create departure.']];
    }
}

function director_update_departure(PDO $pdo, int $departureId, string $travelDate, mixed $capacityRaw, string $depStatus): array
{
    $errors = [];
    if ($err = validate_ymd_date($travelDate, 'Travel date')) {
        $errors[] = $err;
    }
    if ($err = validate_positive_int($capacityRaw, 1, 500, 'Capacity')) {
        $errors[] = $err;
    }
    if ($err = validate_enum($depStatus, ['Open', 'Closed', 'Completed'], 'departure status')) {
        $errors[] = $err;
    }
    if (!empty($errors)) {
        return ['ok' => false, 'errors' => $errors];
    }

    $capacity = (int) $capacityRaw;

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'SELECT d.*, p.DurationDays FROM DEPARTURE d JOIN TOURPACKAGE p ON p.PackageID = d.PackageID WHERE d.DepartureID = ? FOR UPDATE'
        );
        $stmt->execute([$departureId]);
        $cur = $stmt->fetch();
        if (!$cur) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Departure not found.']];
        }

        $slotsHeld = compute_slots_held($pdo, $departureId);
        if ($capacity < $slotsHeld) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ["Capacity cannot be lower than the {$slotsHeld} slot(s) already held."]];
        }

        $bookingCountStmt = $pdo->prepare('SELECT COUNT(*) FROM BOOKING WHERE DepartureID = ?');
        $bookingCountStmt->execute([$departureId]);
        $bookingCount = (int) $bookingCountStmt->fetchColumn();

        $newEndDate = (string) $cur['EndDate'];
        if ($travelDate !== (string) $cur['TravelDate']) {
            if ($bookingCount > 0) {
                $pdo->rollBack();
                return ['ok' => false, 'errors' => ['Travel date cannot be changed because this departure already has bookings.']];
            }
            $newEndDate = date('Y-m-d', strtotime($travelDate . ' +' . ((int) $cur['DurationDays'] - 1) . ' days'));
            $overlap = director_check_departure_overlap($pdo, $travelDate, $newEndDate, $departureId);
            if ($overlap) {
                $pdo->rollBack();
                return ['ok' => false, 'errors' => [sprintf(
                    'Schedule overlap blocked: conflicts with %s (%s to %s).',
                    $overlap['PackageName'],
                    $overlap['TravelDate'],
                    $overlap['EndDate']
                )]];
            }
        }

        $upd = $pdo->prepare(
            'UPDATE DEPARTURE SET TravelDate = ?, EndDate = ?, Capacity = ?, DepartureStatus = ? WHERE DepartureID = ?'
        );
        $upd->execute([$travelDate, $newEndDate, $capacity, $depStatus, $departureId]);
        $pdo->commit();
        return ['ok' => true, 'message' => 'Departure updated.'];
    } catch (PDOException) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'errors' => ['Unable to update departure.']];
    }
}

function director_delete_departure(PDO $pdo, int $departureId): array
{
    try {
        $pdo->beginTransaction();
        $chk = $pdo->prepare('SELECT COUNT(*) FROM BOOKING WHERE DepartureID = ?');
        $chk->execute([$departureId]);
        if ((int) $chk->fetchColumn() > 0) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Cannot delete departure because bookings exist.']];
        }
        $pdo->prepare('DELETE FROM DEPARTURE WHERE DepartureID = ?')->execute([$departureId]);
        $pdo->commit();
        return ['ok' => true, 'message' => 'Departure deleted and dates freed.'];
    } catch (Throwable) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'errors' => ['Unable to delete departure.']];
    }
}

/* ============================================================================
   DIRECTOR PASSENGER MANAGEMENT (Manifest, Edit, Delete pre-payment)
   ============================================================================ */

function get_departure_manifest(PDO $pdo, int $departureId): array
{
    $stmt = $pdo->prepare(
        "SELECT ps.*, b.BookingID, b.BookingReference, b.BookingStatus, u.FullName AS AccountOwner
         FROM PASSENGER ps
         JOIN BOOKING b ON b.BookingID = ps.BookingID
         JOIN USER u ON u.UserID = b.UserID
         WHERE b.DepartureID = ?
           AND b.BookingStatus IN ('Awaiting Payment', 'Payment Under Review', 'Confirmed', 'Completed')
         ORDER BY b.BookingID ASC, ps.IsLead DESC, ps.PassengerID ASC"
    );
    $stmt->execute([$departureId]);
    return $stmt->fetchAll();
}

function get_all_admin_passengers(PDO $pdo, string $q = ''): array
{
    $where = '';
    $params = [];
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where = 'WHERE (ps.FullName LIKE ? OR ps.PassportNumber LIKE ? OR b.BookingReference LIKE ?)';
        $params = [$like, $like, $like];
    }

    $stmt = $pdo->prepare(
        "SELECT ps.*, b.BookingID, b.BookingReference, b.BookingStatus,
                d.TravelDate, d.EndDate, p.PackageName, n.NationName
         FROM PASSENGER ps
         JOIN BOOKING b ON b.BookingID = ps.BookingID
         JOIN DEPARTURE d ON d.DepartureID = b.DepartureID
         JOIN TOURPACKAGE p ON p.PackageID = d.PackageID
         JOIN NATION n ON n.NationID = p.NationID
         {$where}
         ORDER BY b.CreatedAt DESC, b.BookingID DESC, ps.IsLead DESC, ps.PassengerID ASC"
    );
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function director_update_passenger(PDO $pdo, int $passengerId, array $data): array
{
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'SELECT ps.PassengerID, ps.BookingID, d.EndDate
             FROM PASSENGER ps
             JOIN BOOKING b ON b.BookingID = ps.BookingID
             JOIN DEPARTURE d ON d.DepartureID = b.DepartureID
             WHERE ps.PassengerID = ?
             FOR UPDATE'
        );
        $stmt->execute([$passengerId]);
        $row = $stmt->fetch();
        if (!$row) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Passenger not found.']];
        }

        $fullName       = trim((string) ($data['full_name'] ?? ''));
        $birthDate      = trim((string) ($data['birth_date'] ?? ''));
        $sex            = trim((string) ($data['sex'] ?? ''));
        $nationality    = trim((string) ($data['nationality'] ?? ''));
        $passportNumber = strtoupper(trim((string) ($data['passport_number'] ?? '')));
        $passportExpiry = trim((string) ($data['passport_expiry'] ?? ''));
        $isLead         = isset($data['is_lead']) && (string) $data['is_lead'] === '1' ? 1 : 0;

        $errors = [];
        if ($err = validate_name($fullName, 2, 100)) {
            $errors[] = $err;
        }
        $today = date('Y-m-d');
        if ($err = validate_ymd_date($birthDate, 'Birth date')) {
            $errors[] = $err;
        } elseif ($birthDate > $today || $birthDate < '1900-01-01') {
            $errors[] = 'Birth date must be between 1900-01-01 and today.';
        }
        if ($err = validate_enum($sex, ALLOWED_SEX_VALUES, 'sex')) {
            $errors[] = $err;
        }
        $natLen = mb_strlen($nationality, 'UTF-8');
        if ($natLen < 2 || $natLen > 60) {
            $errors[] = 'Nationality must be between 2 and 60 characters.';
        }
        if ($passportNumber === '' || !preg_match('/^[A-Z0-9\-]{5,30}$/', $passportNumber)) {
            $errors[] = 'Passport number must be 5–30 letters, digits, or hyphens.';
        }
        if ($err = validate_ymd_date($passportExpiry, 'Passport expiry')) {
            $errors[] = $err;
        } elseif ($passportExpiry <= (string) $row['EndDate']) {
            $errors[] = 'Passport expiry must be after the trip end date (' . $row['EndDate'] . ').';
        }

        if (!empty($errors)) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => $errors];
        }

        $bookingId = (int) $row['BookingID'];
        if ($isLead === 1) {
            $pdo->prepare('UPDATE PASSENGER SET IsLead = 0 WHERE BookingID = ?')->execute([$bookingId]);
        } else {
            // Ensure another lead remains if unsetting
            $otherLead = $pdo->prepare('SELECT COUNT(*) FROM PASSENGER WHERE BookingID = ? AND PassengerID != ? AND IsLead = 1');
            $otherLead->execute([$bookingId, $passengerId]);
            if ((int) $otherLead->fetchColumn() === 0) {
                $isLead = 1; // Keep at least one lead passenger
            }
        }

        $pdo->prepare(
            'UPDATE PASSENGER
             SET FullName = ?, BirthDate = ?, Sex = ?, Nationality = ?, PassportNumber = ?, PassportExpiry = ?, IsLead = ?
             WHERE PassengerID = ?'
        )->execute([$fullName, $birthDate, $sex, $nationality, $passportNumber, $passportExpiry, $isLead, $passengerId]);

        $pdo->commit();
        return ['ok' => true, 'message' => 'Passenger record updated.', 'booking_id' => $bookingId];
    } catch (Throwable) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'errors' => ['Unable to update passenger record.']];
    }
}

function director_delete_passenger(PDO $pdo, int $passengerId, int $directorId, ?int $newLeadId = null): array
{
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'SELECT ps.PassengerID, ps.BookingID, ps.FullName, ps.IsLead, b.BookingStatus, i.InvoiceID
             FROM PASSENGER ps
             JOIN BOOKING b ON b.BookingID = ps.BookingID
             JOIN INVOICE i ON i.BookingID = b.BookingID
             WHERE ps.PassengerID = ?
             FOR UPDATE'
        );
        $stmt->execute([$passengerId]);
        $row = $stmt->fetch();

        if (!$row) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Passenger not found.']];
        }

        $bookingId = (int) $row['BookingID'];
        if (!in_array($row['BookingStatus'], ['Pending', 'Awaiting Payment'], true)) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Passengers cannot be deleted from Payment Under Review onward.']];
        }

        $othersStmt = $pdo->prepare('SELECT PassengerID FROM PASSENGER WHERE BookingID = ? AND PassengerID != ? ORDER BY PassengerID ASC');
        $othersStmt->execute([$bookingId, $passengerId]);
        $remainingIds = array_map('intval', $othersStmt->fetchAll(PDO::FETCH_COLUMN));

        if (count($remainingIds) < 1) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['At least one passenger must remain on the booking. Cancel the booking instead.']];
        }

        if ((int) $row['IsLead'] === 1) {
            if ($newLeadId === null || !in_array($newLeadId, $remainingIds, true)) {
                $pdo->rollBack();
                return ['ok' => false, 'errors' => ['Deleting the lead passenger requires selecting a new lead passenger from the remaining travelers.']];
            }
            $pdo->prepare('UPDATE PASSENGER SET IsLead = 1 WHERE PassengerID = ? AND BookingID = ?')->execute([$newLeadId, $bookingId]);
        }

        $pdo->prepare('DELETE FROM PASSENGER WHERE PassengerID = ? AND BookingID = ?')->execute([$passengerId, $bookingId]);

        $newQty = count($remainingIds);
        $invoiceId = (int) $row['InvoiceID'];

        // Recalculate fare line item and invoice total
        $lineStmt = $pdo->prepare('SELECT LineItemID, UnitPrice FROM INVOICELINEITEM WHERE InvoiceID = ? ORDER BY LineItemID ASC LIMIT 1 FOR UPDATE');
        $lineStmt->execute([$invoiceId]);
        $line = $lineStmt->fetch();
        if ($line) {
            $newAmount = round((float) $line['UnitPrice'] * $newQty, 2);
            $pdo->prepare('UPDATE INVOICELINEITEM SET Quantity = ?, Amount = ? WHERE LineItemID = ?')
                ->execute([$newQty, $newAmount, (int) $line['LineItemID']]);
        }

        $sumStmt = $pdo->prepare('SELECT COALESCE(SUM(Amount), 0) FROM INVOICELINEITEM WHERE InvoiceID = ?');
        $sumStmt->execute([$invoiceId]);
        $newTotal = round((float) $sumStmt->fetchColumn(), 2);

        $pdo->prepare('UPDATE INVOICE SET TotalAmount = ? WHERE InvoiceID = ?')->execute([$newTotal, $invoiceId]);

        $pdo->prepare(
            'INSERT INTO BOOKINGSTATUSHISTORY (BookingID, OldStatus, NewStatus, ChangedAt, ChangedBy, Remarks)
             VALUES (?, ?, ?, NOW(), ?, ?)'
        )->execute([
            $bookingId,
            $row['BookingStatus'],
            $row['BookingStatus'],
            $directorId,
            'Director removed passenger ' . $row['FullName'] . '; invoice recalculated to ' . peso($newTotal) . '.',
        ]);

        $pdo->commit();
        return ['ok' => true, 'message' => 'Passenger removed and invoice recalculated to ' . peso($newTotal) . '.', 'booking_id' => $bookingId];
    } catch (Throwable) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'errors' => ['Unable to remove passenger.']];
    }
}

/* ============================================================================
   INQUIRY SERVICE (Submit, List, Reply + send_mail, Close)
   ============================================================================ */

function submit_inquiry(PDO $pdo, ?int $userId, array $data): array
{
    $fullName = trim((string) ($data['name'] ?? ''));
    $mobile   = trim((string) ($data['phone'] ?? ''));
    $email    = trim((string) ($data['email'] ?? ''));
    $type     = trim((string) ($data['inquiry_type'] ?? ''));
    $message  = trim((string) ($data['message'] ?? ''));

    $errors = [];
    if ($err = validate_name($fullName, 2, 100)) {
        $errors['name'] = $err;
    }
    if ($err = validate_ph_mobile($mobile)) {
        $errors['phone'] = $err;
    }
    if ($err = validate_email_addr($email, 100)) {
        $errors['email'] = $err;
    }
    if ($err = validate_enum($type, ALLOWED_INQUIRY_TYPES, 'inquiry type')) {
        $errors['inquiry_type'] = $err;
    }
    $msgLen = mb_strlen($message, 'UTF-8');
    if ($msgLen < 10 || $msgLen > 1000) {
        $errors['message'] = 'Message must be between 10 and 1000 characters.';
    }

    if (!empty($errors)) {
        return ['ok' => false, 'errors' => $errors];
    }

    try {
        $pdo->beginTransaction();
        $maxId = (int) $pdo->query('SELECT COALESCE(MAX(InquiryID), 0) FROM INQUIRY FOR UPDATE')->fetchColumn();
        $ref = sprintf('INQ-%s-%04d', date('Y'), $maxId + 1);

        $ins = $pdo->prepare(
            "INSERT INTO INQUIRY (UserID, InquiryReference, FullName, MobileNumber, EmailAddress, InquiryType, Message, InquiryDate, InquiryStatus)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), 'New')"
        );
        for ($i = 0; $i < 5; $i++) {
            $tryRef = sprintf('INQ-%s-%04d', date('Y'), $maxId + 1 + $i);
            try {
                $ins->execute([$userId, $tryRef, $fullName, $mobile, $email, $type, $message]);
                $ref = $tryRef;
                break;
            } catch (PDOException $ex) {
                if ((string) $ex->getCode() !== '23000' || $i === 4) {
                    throw $ex;
                }
            }
        }
        $pdo->commit();

        send_mail(
            $email,
            $fullName,
            'Inquiry Received: ' . $ref,
            "Hello {$fullName},\n\n"
            . "Thank you for contacting Celestia Travels and Tours.\n"
            . "Your inquiry reference is: {$ref}\n"
            . "Inquiry Type: {$type}\n\n"
            . "We will review your message and reply to this email address soon.\n\n"
            . "Warm regards,\nCelestia Travels and Tours"
        );

        return ['ok' => true, 'reference' => $ref];
    } catch (Throwable) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'errors' => ['general' => 'Unable to submit inquiry right now.']];
    }
}

function get_admin_inquiries(PDO $pdo, string $statusFilter = ''): array
{
    $where  = '';
    $params = [];
    if ($statusFilter !== '' && in_array($statusFilter, ['New', 'Answered', 'Closed'], true)) {
        $where  = 'WHERE i.InquiryStatus = ?';
        $params = [$statusFilter];
    }

    $stmt = $pdo->prepare(
        "SELECT i.*
         FROM INQUIRY i
         {$where}
         ORDER BY (i.InquiryStatus = 'New') DESC, i.InquiryDate DESC, i.InquiryID DESC"
    );
    $stmt->execute($params);
    $inquiries = $stmt->fetchAll();

    $replyStmt = $pdo->query('SELECT ReplyID, InquiryID, ReplyContent, SentAt FROM INQUIRYREPLY ORDER BY SentAt ASC, ReplyID ASC');
    $repliesByInq = [];
    foreach ($replyStmt->fetchAll() as $r) {
        $repliesByInq[(int) $r['InquiryID']][] = $r;
    }

    foreach ($inquiries as &$inq) {
        $inq['replies'] = $repliesByInq[(int) $inq['InquiryID']] ?? [];
    }
    return $inquiries;
}

function director_reply_inquiry(PDO $pdo, int $inquiryId, string $replyContent): array
{
    $replyContent = trim($replyContent);
    if (mb_strlen($replyContent, 'UTF-8') < 3 || mb_strlen($replyContent, 'UTF-8') > 2000) {
        return ['ok' => false, 'errors' => ['Reply content is required (3–2000 characters).']];
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT InquiryID, InquiryReference, FullName, EmailAddress, InquiryStatus FROM INQUIRY WHERE InquiryID = ? FOR UPDATE');
        $stmt->execute([$inquiryId]);
        $inq = $stmt->fetch();
        if (!$inq) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Inquiry not found.']];
        }

        $pdo->prepare('INSERT INTO INQUIRYREPLY (InquiryID, ReplyContent, SentAt) VALUES (?, ?, NOW())')
            ->execute([$inquiryId, $replyContent]);

        $pdo->prepare("UPDATE INQUIRY SET InquiryStatus = 'Answered' WHERE InquiryID = ?")
            ->execute([$inquiryId]);

        $pdo->commit();

        send_mail(
            (string) $inq['EmailAddress'],
            (string) $inq['FullName'],
            'Reply to Your Inquiry ' . $inq['InquiryReference'],
            "Hello " . $inq['FullName'] . ",\n\n"
            . "Regarding inquiry " . $inq['InquiryReference'] . ":\n\n"
            . $replyContent . "\n\n"
            . "Warm regards,\nCelestia Travels and Tours"
        );

        return ['ok' => true, 'message' => 'Reply saved and logged to email.'];
    } catch (Throwable) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'errors' => ['Unable to send reply.']];
    }
}

function director_close_inquiry(PDO $pdo, int $inquiryId): array
{
    $stmt = $pdo->prepare("UPDATE INQUIRY SET InquiryStatus = 'Closed' WHERE InquiryID = ?");
    $stmt->execute([$inquiryId]);
    if ($stmt->rowCount() === 0) {
        return ['ok' => false, 'errors' => ['Inquiry not found or already closed.']];
    }
    return ['ok' => true, 'message' => 'Inquiry marked Closed.'];
}


/* ============================================================================
   CUSTOM NATIONS (template-driven pages: nation.php?slug=...)
   ============================================================================ */

const NATION_IMAGE_DIR = 'assets/nations';

/** Link for a nation card: custom nations use the shared template, the original seven keep their own pages. */
function nation_url(array $n): string
{
    if (!empty($n['Slug'])) {
        return url('nation.php?slug=' . rawurlencode((string) $n['Slug']));
    }
    return url(strtolower((string) $n['NationName']) . '.php');
}

function get_nation_by_slug(PDO $pdo, string $slug): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM NATION WHERE Slug = ? LIMIT 1');
    $stmt->execute([$slug]);
    return $stmt->fetch() ?: null;
}

function get_custom_nations(PDO $pdo): array
{
    return $pdo->query(
        'SELECT n.NationID, n.NationName, n.Slug, n.ImagePath,
                (SELECT COUNT(*) FROM TOURPACKAGE p WHERE p.NationID = n.NationID) AS package_count
         FROM NATION n WHERE n.Slug IS NOT NULL ORDER BY n.NationID ASC'
    )->fetchAll();
}

/** A blank package cover image falls back to the nation's own package photo (or its card image). */
function apply_package_image_fallback(PDO $pdo, array $data): array
{
    if (trim((string) ($data['image_path'] ?? '')) !== '') {
        return $data;
    }
    $nationId = filter_var($data['nation_id'] ?? '', FILTER_VALIDATE_INT);
    if ($nationId === false) {
        return $data;
    }
    $stmt = $pdo->prepare('SELECT COALESCE(PackagePhotoPath, ImagePath) FROM NATION WHERE NationID = ?');
    $stmt->execute([$nationId]);
    $path = $stmt->fetchColumn();
    if ($path) {
        $data['image_path'] = (string) $path;
    }
    return $data;
}

/**
 * Validate and store one uploaded image under assets/nations/<slug>/.
 * Returns [relativePath|null, errorMessage|null].
 */
function save_nation_image(array $file, string $slug, string $label, bool $required, string $base = NATION_IMAGE_DIR): array
{
    $code = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($code === UPLOAD_ERR_NO_FILE) {
        return $required ? [null, "{$label} is required."] : [null, null];
    }
    if ($code !== UPLOAD_ERR_OK || empty($file['tmp_name']) || !is_uploaded_file((string) $file['tmp_name'])) {
        return [null, "{$label} could not be uploaded (max 5 MB)."];
    }
    $tmp  = (string) $file['tmp_name'];
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > 5 * 1024 * 1024) {
        return [null, "{$label} must be 5 MB or smaller."];
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($ext === null || @getimagesize($tmp) === false) {
        return [null, "{$label} must be a JPG, PNG, or WEBP image."];
    }
    if (preg_match('/<\?(php|=)/i', (string) file_get_contents($tmp, false, null, 0, 5 * 1024 * 1024))) {
        return [null, "{$label} contains unsafe content."];
    }
    $dir = dirname(__DIR__) . '/' . $base . ($slug !== '' ? '/' . $slug : '');
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        return [null, "{$label} could not be saved."];
    }
    $name = preg_replace('/[^a-z0-9]+/', '-', strtolower($label)) . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($tmp, $dir . '/' . $name)) {
        return [null, "{$label} could not be saved."];
    }
    return [$base . ($slug !== '' ? '/' . $slug : '') . '/' . $name, null];
}

function remove_nation_image_folder(string $slug): void
{
    if (!preg_match('/^[a-z0-9-]{1,60}$/', $slug)) {
        return;
    }
    $dir = dirname(__DIR__) . '/' . NATION_IMAGE_DIR . '/' . $slug;
    if (!is_dir($dir)) {
        return;
    }
    foreach (glob($dir . '/*') ?: [] as $f) {
        if (is_file($f)) {
            @unlink($f);
        }
    }
    @rmdir($dir);
}

/** Director: add a new nation with its card, hero, featured-stop images and theme. */
function director_create_nation(PDO $pdo, array $post, array $files): array
{
    $errors  = [];
    $name    = trim((string) ($post['nation_name'] ?? ''));
    $about   = trim((string) ($post['nation_about'] ?? ''));
    $tagline = trim((string) ($post['nation_tagline'] ?? ''));
    $color   = trim((string) ($post['nation_color'] ?? '#5B7DB1'));

    if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 60 || !preg_match("/^[\p{L}\p{N}][\p{L}\p{N}\p{M} '\-]*$/u", $name)) {
        $errors[] = 'Nation name must be 2 to 60 characters (letters, numbers, spaces, apostrophes or hyphens).';
    }
    $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
    if ($slug === '' || strlen($slug) > 60) {
        $errors[] = 'Nation name must contain letters or numbers (A-Z) so its page address can be created.';
    }
    $len = mb_strlen($about, 'UTF-8');
    if ($len < 20 || $len > 1500) {
        $errors[] = 'About text must be between 20 and 1500 characters.';
    }
    $tl = mb_strlen($tagline, 'UTF-8');
    if ($tl < 3 || $tl > 150) {
        $errors[] = 'Tagline must be between 3 and 150 characters.';
    }
    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
        $errors[] = 'Theme color must be a valid color.';
    }
    if (!$errors) {
        $dup = $pdo->prepare('SELECT COUNT(*) FROM NATION WHERE NationName = ? OR Slug = ?');
        $dup->execute([$name, $slug]);
        if ((int) $dup->fetchColumn() > 0) {
            $errors[] = 'A nation with this name already exists.';
        }
    }
    $stopAlts = [];
    for ($i = 1; $i <= 3; $i++) {
        $alt = trim((string) ($post["stop_alt_{$i}"] ?? ''));
        if (mb_strlen($alt, 'UTF-8') > 80) {
            $errors[] = "Featured stop {$i} caption must be 80 characters or fewer.";
        }
        $stopAlts[$i] = $alt !== '' ? $alt : "Featured stop {$i}";
    }
    if ($errors) {
        return ['ok' => false, 'errors' => $errors];
    }

    $specs = [
        'card'    => ['Destination card image', true],
        'hero'    => ['Hero banner image', true],
        'stop_1'  => ['Featured stop 1 image', true],
        'stop_2'  => ['Featured stop 2 image', true],
        'stop_3'  => ['Featured stop 3 image', true],
        'icon'    => ['Element icon', false],
        'emblem'  => ['Emblem', false],
        'stops_bg' => ['Featured stops background', false],
    ];
    $paths = [];
    foreach ($specs as $key => [$label, $required]) {
        [$path, $err] = save_nation_image($files[$key] ?? ['error' => UPLOAD_ERR_NO_FILE], $slug, $label, $required);
        if ($err) {
            $errors[] = $err;
        }
        $paths[$key] = $path;
    }
    if ($errors) {
        remove_nation_image_folder($slug);
        return ['ok' => false, 'errors' => $errors];
    }

    $stops = [];
    for ($i = 1; $i <= 3; $i++) {
        $stops[] = ['img' => $paths["stop_{$i}"], 'alt' => $stopAlts[$i]];
    }
    try {
        $pdo->prepare(
            'INSERT INTO NATION (NationName, Description, ImagePath, Slug, Tagline, ThemeColor, HeroImagePath, ElementIconPath, EmblemPath, StopsBgPath, StopImages)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $name, $about, $paths['card'], $slug, $tagline, strtoupper($color), $paths['hero'], $paths['icon'], $paths['emblem'], $paths['stops_bg'],
            json_encode($stops, JSON_UNESCAPED_SLASHES),
        ]);
    } catch (PDOException $ex) {
        remove_nation_image_folder($slug);
        error_log('create nation failed: ' . $ex->getMessage());
        return ['ok' => false, 'errors' => ['The nation could not be saved. It may already exist.']];
    }
    return ['ok' => true, 'message' => "Nation \"{$name}\" created. It now appears in the catalog, destination cards and package form.", 'nation_id' => (int) $pdo->lastInsertId()];
}

/** Director: remove a custom nation that has no packages. The original seven cannot be removed. */
function director_delete_nation(PDO $pdo, int $nationId): array
{
    $stmt = $pdo->prepare('SELECT NationName, Slug FROM NATION WHERE NationID = ?');
    $stmt->execute([$nationId]);
    $n = $stmt->fetch();
    if (!$n) {
        return ['ok' => false, 'errors' => ['Nation not found.']];
    }
    if (empty($n['Slug'])) {
        return ['ok' => false, 'errors' => ['The original nations cannot be removed.']];
    }
    $cnt = $pdo->prepare('SELECT COUNT(*) FROM TOURPACKAGE WHERE NationID = ?');
    $cnt->execute([$nationId]);
    $c = (int) $cnt->fetchColumn();
    if ($c > 0) {
        return ['ok' => false, 'errors' => ["Cannot remove {$n['NationName']}: it still has {$c} package(s). Delete or move them first."]];
    }
    $pdo->prepare('DELETE FROM NATION WHERE NationID = ? AND Slug IS NOT NULL')->execute([$nationId]);
    remove_nation_image_folder((string) $n['Slug']);
    return ['ok' => true, 'message' => "Nation \"{$n['NationName']}\" removed."];
}

/** Turn $_FILES['nation_img'] (name[key], tmp_name[key], ...) into [key => file array]. */
function nation_files(array $f): array
{
    $out = [];
    foreach (array_keys((array) ($f['name'] ?? [])) as $k) {
        $out[$k] = [
            'name' => $f['name'][$k] ?? '', 'type' => $f['type'][$k] ?? '', 'tmp_name' => $f['tmp_name'][$k] ?? '',
            'error' => $f['error'][$k] ?? UPLOAD_ERR_NO_FILE, 'size' => $f['size'][$k] ?? 0,
        ];
    }
    return $out;
}
