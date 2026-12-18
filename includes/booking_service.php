<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';

const SLOT_HOLDING_STATUSES = [
    'Awaiting Payment',
    'Payment Under Review',
    'Confirmed',
    'Completed',
];

const ALL_BOOKING_STATUSES = [
    'Pending',
    'Awaiting Payment',
    'Payment Under Review',
    'Confirmed',
    'Completed',
    'Rejected',
    'Expired',
    'Cancelled',
];

const ALLOWED_SEX_VALUES = ['Male', 'Female', 'Other'];
const ALLOWED_PAYMENT_METHODS = ['GCash', 'Bank Transfer'];

function status_badge_class(string $status): string
{
    return match ($status) {
        'Pending'              => 'badge-pending',
        'Awaiting Payment'     => 'badge-awaiting',
        'Payment Under Review' => 'badge-review',
        'Confirmed'            => 'badge-confirmed',
        'Completed'            => 'badge-completed',
        'Rejected'             => 'badge-rejected',
        'Expired'              => 'badge-expired',
        'Cancelled'            => 'badge-cancelled',
        default                => 'badge-expired',
    };
}

function payment_instructions(): array
{
    return [
        [
            'channel' => 'GCash',
            'account_name' => 'Celestia Travels and Tours',
            'account_number' => '0917-000-0001 (Placeholder)',
            'notes' => 'Send the exact invoice total and capture a clear screenshot showing the reference number, amount, and date.',
        ],
        [
            'channel' => 'Bank Transfer',
            'account_name' => 'Celestia Travels and Tours',
            'account_number' => 'BPI Savings 0012-3456-78 (Placeholder)',
            'notes' => 'Transfer the exact invoice total via InstaPay/PESONet and upload the confirmation slip (JPG, PNG, or PDF).',
        ],
    ];
}

function compute_slots_held(PDO $pdo, int $departureId): int
{
    $stmt = $pdo->prepare(
        "SELECT COALESCE(COUNT(ps.PassengerID), 0) AS held
         FROM BOOKING b
         JOIN PASSENGER ps ON ps.BookingID = b.BookingID
         WHERE b.DepartureID = ?
           AND b.BookingStatus IN ('Awaiting Payment', 'Payment Under Review', 'Confirmed', 'Completed')"
    );
    $stmt->execute([$departureId]);
    return (int) $stmt->fetchColumn();
}

function get_departure_for_booking(PDO $pdo, int $departureId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT d.DepartureID, d.PackageID, d.TravelDate, d.EndDate, d.Capacity, d.DepartureStatus,
                p.PackageName, p.Description, p.Inclusions, p.PricePerPerson, p.DurationDays, p.ImagePath, p.IsActive,
                n.NationName
         FROM DEPARTURE d
         JOIN TOURPACKAGE p ON p.PackageID = d.PackageID
         JOIN NATION n ON n.NationID = p.NationID
         WHERE d.DepartureID = ?
           AND p.IsActive = 1
           AND d.DepartureStatus = 'Open'
           AND d.TravelDate >= CURDATE()
         LIMIT 1"
    );
    $stmt->execute([$departureId]);
    $dep = $stmt->fetch();
    if (!$dep) {
        return null;
    }

    $held = compute_slots_held($pdo, $departureId);
    $dep['slots_held'] = $held;
    $dep['slots_left'] = max(0, (int) $dep['Capacity'] - $held);
    return $dep;
}

function get_open_departures_for_selector(PDO $pdo): array
{
    $stmt = $pdo->query(
        "SELECT d.DepartureID, d.TravelDate, d.EndDate, d.Capacity,
                p.PackageName, p.PricePerPerson, p.DurationDays, n.NationName,
                (d.Capacity - COALESCE(held.cnt, 0)) AS slots_left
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
         WHERE p.IsActive = 1
           AND d.DepartureStatus = 'Open'
           AND d.TravelDate >= CURDATE()
         ORDER BY d.TravelDate ASC"
    );
    return $stmt->fetchAll();
}

function validate_passengers_input(array $rawPassengers, mixed $leadIndex, string $tripEndDate): array
{
    $errors = [];
    $clean  = [];
    $today  = date('Y-m-d');

    if (empty($rawPassengers) || !is_array($rawPassengers)) {
        return ['errors' => ['At least one passenger is required.'], 'passengers' => []];
    }

    $count = count($rawPassengers);
    if ($leadIndex === '' || $leadIndex === null || filter_var($leadIndex, FILTER_VALIDATE_INT) === false) {
        $errors[] = 'Please select one lead passenger.';
        $leadIdxInt = -1;
    } else {
        $leadIdxInt = (int) $leadIndex;
        if ($leadIdxInt < 0 || $leadIdxInt >= $count) {
            $errors[] = 'Lead passenger selection is out of range.';
        }
    }

    foreach (array_values($rawPassengers) as $idx => $row) {
        $num = $idx + 1;
        $fullName       = trim((string) ($row['full_name'] ?? ''));
        $birthDate      = trim((string) ($row['birth_date'] ?? ''));
        $sex            = trim((string) ($row['sex'] ?? ''));
        $nationality    = trim((string) ($row['nationality'] ?? ''));
        $passportNumber = strtoupper(trim((string) ($row['passport_number'] ?? '')));
        $passportExpiry = trim((string) ($row['passport_expiry'] ?? ''));

        if ($err = validate_name($fullName, 2, 100)) {
            $errors[] = "Passenger {$num}: {$err}";
        }

        if ($err = validate_ymd_date($birthDate, 'Birth date')) {
            $errors[] = "Passenger {$num}: {$err}";
        } elseif ($birthDate > $today || $birthDate < '1900-01-01') {
            $errors[] = "Passenger {$num}: Birth date must be between 1900-01-01 and today.";
        }

        if ($err = validate_enum($sex, ALLOWED_SEX_VALUES, 'sex')) {
            $errors[] = "Passenger {$num}: {$err}";
        }

        $natLen = mb_strlen($nationality, 'UTF-8');
        if ($natLen < 2 || $natLen > 60) {
            $errors[] = "Passenger {$num}: Nationality must be between 2 and 60 characters.";
        }

        if ($passportNumber === '' || !preg_match('/^[A-Z0-9\-]{5,30}$/', $passportNumber)) {
            $errors[] = "Passenger {$num}: Passport number must be 5–30 letters, digits, or hyphens.";
        }

        if ($err = validate_ymd_date($passportExpiry, 'Passport expiry')) {
            $errors[] = "Passenger {$num}: {$err}";
        } elseif ($passportExpiry <= $tripEndDate) {
            $errors[] = "Passenger {$num}: Passport expiry date must be after the trip end date ({$tripEndDate}).";
        }

        $clean[] = [
            'passenger_id'    => isset($row['passenger_id']) ? (int) $row['passenger_id'] : 0,
            'full_name'       => $fullName,
            'birth_date'      => $birthDate,
            'sex'             => $sex,
            'nationality'     => $nationality,
            'passport_number' => $passportNumber,
            'passport_expiry' => $passportExpiry,
            'is_lead'         => ($idx === $leadIdxInt) ? 1 : 0,
        ];
    }

    return ['errors' => $errors, 'passengers' => $clean];
}

function create_booking(
    PDO $pdo,
    array $customer,
    int $departureId,
    array $passengers,
    string $specialRequests
): array {
    $specialRequests = trim($specialRequests);
    if (mb_strlen($specialRequests, 'UTF-8') > 1000) {
        return ['ok' => false, 'errors' => ['Special requests must be 1000 characters or less.']];
    }

    $paxCount = count($passengers);
    if ($paxCount < 1) {
        return ['ok' => false, 'errors' => ['At least one passenger is required.']];
    }

    try {
        $pdo->beginTransaction();

        // Lock departure row to serialize concurrent capacity checks
        $depStmt = $pdo->prepare(
            "SELECT d.DepartureID, d.PackageID, d.TravelDate, d.EndDate, d.Capacity, d.DepartureStatus,
                    p.PackageName, p.PricePerPerson, p.DurationDays, p.IsActive, n.NationName
             FROM DEPARTURE d
             JOIN TOURPACKAGE p ON p.PackageID = d.PackageID
             JOIN NATION n ON n.NationID = p.NationID
             WHERE d.DepartureID = ?
             FOR UPDATE"
        );
        $depStmt->execute([$departureId]);
        $dep = $depStmt->fetch();

        if (!$dep || (int) $dep['IsActive'] !== 1 || $dep['DepartureStatus'] !== 'Open' || $dep['TravelDate'] < date('Y-m-d')) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['This departure is no longer open for booking.']];
        }

        $slotsHeld = compute_slots_held($pdo, $departureId);
        $slotsLeft = (int) $dep['Capacity'] - $slotsHeld;
        if ($paxCount > $slotsLeft) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ["Only {$slotsLeft} slot(s) remain for this departure."]];
        }

        // Insert booking with unique reference retry on duplicate key
        $bookingId  = 0;
        $bookingRef = '';
        $insertBooking = $pdo->prepare(
            "INSERT INTO BOOKING (UserID, DepartureID, BookingReference, SpecialRequests, BookingStatus, CreatedAt)
             VALUES (?, ?, ?, ?, 'Pending', NOW())"
        );

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $candidateRef = generate_booking_reference();
            try {
                $insertBooking->execute([
                    (int) $customer['UserID'],
                    $departureId,
                    $candidateRef,
                    $specialRequests !== '' ? $specialRequests : null,
                ]);
                $bookingId  = (int) $pdo->lastInsertId();
                $bookingRef = $candidateRef;
                break;
            } catch (PDOException $ex) {
                if ((string) $ex->getCode() !== '23000' || $attempt === 9) {
                    throw $ex;
                }
            }
        }

        // Copy price at booking time; create Draft invoice with unique INV-YYYY-NNNNN
        $unitPrice   = (float) $dep['PricePerPerson'];
        $totalAmount = round($unitPrice * $paxCount, 2);

        $maxStmt = $pdo->query('SELECT COALESCE(MAX(InvoiceID), 0) AS max_id FROM INVOICE FOR UPDATE');
        $seqBase = (int) $maxStmt->fetchColumn() + 1;

        $invoiceId  = 0;
        $invoiceRef = '';
        $insertInvoice = $pdo->prepare(
            "INSERT INTO INVOICE (BookingID, InvoiceReference, InvoiceStatus, TotalAmount, IssuedDate, DueDate, RefundAmount, RefundStatus)
             VALUES (?, ?, 'Draft', ?, CURDATE(), NULL, 0.00, 'None')"
        );

        for ($attempt = 0; $attempt < 15; $attempt++) {
            $candidateInv = generate_invoice_reference($seqBase + $attempt);
            try {
                $insertInvoice->execute([$bookingId, $candidateInv, $totalAmount]);
                $invoiceId  = (int) $pdo->lastInsertId();
                $invoiceRef = $candidateInv;
                break;
            } catch (PDOException $ex) {
                if ((string) $ex->getCode() !== '23000' || $attempt === 14) {
                    throw $ex;
                }
            }
        }

        $nights = max(0, (int) $dep['DurationDays'] - 1);
        $durLabel = $dep['DurationDays'] . 'D/' . $nights . 'N';
        $lineDesc = sprintf(
            'Package fare: %s (%s), %s',
            $dep['PackageName'],
            $durLabel,
            format_date_range($dep['TravelDate'], $dep['EndDate'])
        );

        $insertLine = $pdo->prepare(
            "INSERT INTO INVOICELINEITEM (InvoiceID, Description, Quantity, UnitPrice, Amount)
             VALUES (?, ?, ?, ?, ?)"
        );
        $insertLine->execute([$invoiceId, $lineDesc, $paxCount, $unitPrice, $totalAmount]);

        $insertPax = $pdo->prepare(
            "INSERT INTO PASSENGER (BookingID, FullName, BirthDate, Sex, Nationality, PassportNumber, PassportExpiry, IsLead)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        foreach ($passengers as $pax) {
            $insertPax->execute([
                $bookingId,
                $pax['full_name'],
                $pax['birth_date'],
                $pax['sex'],
                $pax['nationality'],
                $pax['passport_number'],
                $pax['passport_expiry'],
                $pax['is_lead'],
            ]);
        }

        $insertHist = $pdo->prepare(
            "INSERT INTO BOOKINGSTATUSHISTORY (BookingID, OldStatus, NewStatus, ChangedAt, ChangedBy, Remarks)
             VALUES (?, NULL, 'Pending', NOW(), ?, 'Booking submitted by customer.')"
        );
        $insertHist->execute([$bookingId, (int) $customer['UserID']]);

        $pdo->commit();

        // Must-priority email: Booking received with booking ref + invoice ref
        $mailBody = "Hello " . $customer['FullName'] . ",\n\n"
            . "We have received your booking request for " . $dep['PackageName'] . ".\n"
            . "Booking Reference: " . $bookingRef . "\n"
            . "Invoice Reference: " . $invoiceRef . " (Draft)\n"
            . "Travel Dates: " . format_date_range($dep['TravelDate'], $dep['EndDate']) . "\n"
            . "Passengers: " . $paxCount . "\n"
            . "Invoice Total: " . peso($totalAmount) . "\n\n"
            . "Your booking is currently Pending Director review. No slots are held until approval.\n";

        send_mail(
            (string) $customer['Email'],
            (string) $customer['FullName'],
            'Booking Received: ' . $bookingRef . ' (' . $invoiceRef . ')',
            $mailBody
        );

        return [
            'ok'          => true,
            'booking_id'  => $bookingId,
            'booking_ref' => $bookingRef,
            'invoice_ref' => $invoiceRef,
            'total'       => $totalAmount,
        ];
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'errors' => ['Unable to submit booking right now. Please try again.']];
    }
}

/* ---------- Customer Queries & Actions ---------- */

function get_customer_bookings(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        "SELECT b.BookingID, b.BookingReference, b.BookingStatus, b.CreatedAt,
                d.TravelDate, d.EndDate,
                p.PackageName, n.NationName,
                i.InvoiceReference, i.InvoiceStatus, i.TotalAmount, i.DueDate,
                (SELECT COUNT(*) FROM PASSENGER ps WHERE ps.BookingID = b.BookingID) AS passenger_count
         FROM BOOKING b
         JOIN DEPARTURE d ON d.DepartureID = b.DepartureID
         JOIN TOURPACKAGE p ON p.PackageID = d.PackageID
         JOIN NATION n ON n.NationID = p.NationID
         JOIN INVOICE i ON i.BookingID = b.BookingID
         WHERE b.UserID = ?
         ORDER BY b.CreatedAt DESC, b.BookingID DESC"
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function get_booking_children(PDO $pdo, int $bookingId, int $invoiceId): array
{
    $lineStmt = $pdo->prepare(
        'SELECT LineItemID, Description, Quantity, UnitPrice, Amount FROM INVOICELINEITEM WHERE InvoiceID = ? ORDER BY LineItemID ASC'
    );
    $lineStmt->execute([$invoiceId]);

    $payStmt = $pdo->prepare(
        "SELECT py.PaymentID, py.PaymentMethod, py.ReferenceNo, py.FilePath, py.SubmittedAt,
                py.VerificationStatus, py.VerifiedAt, py.AdminRemarks,
                u.FullName AS VerifierName
         FROM PAYMENT py
         LEFT JOIN USER u ON u.UserID = py.VerifiedBy
         WHERE py.InvoiceID = ?
         ORDER BY py.SubmittedAt DESC, py.PaymentID DESC"
    );
    $payStmt->execute([$invoiceId]);

    $paxStmt = $pdo->prepare(
        'SELECT PassengerID, FullName, BirthDate, Sex, Nationality, PassportNumber, PassportExpiry, IsLead
         FROM PASSENGER
         WHERE BookingID = ?
         ORDER BY IsLead DESC, PassengerID ASC'
    );
    $paxStmt->execute([$bookingId]);

    $histStmt = $pdo->prepare(
        "SELECT h.HistoryID, h.OldStatus, h.NewStatus, h.ChangedAt, h.Remarks, u.FullName AS ActorName
         FROM BOOKINGSTATUSHISTORY h
         LEFT JOIN USER u ON u.UserID = h.ChangedBy
         WHERE h.BookingID = ?
         ORDER BY h.ChangedAt DESC, h.HistoryID DESC"
    );
    $histStmt->execute([$bookingId]);

    return [
        'line_items' => $lineStmt->fetchAll(),
        'payments'   => $payStmt->fetchAll(),
        'passengers' => $paxStmt->fetchAll(),
        'history'    => $histStmt->fetchAll(),
    ];
}

function get_customer_booking_detail(PDO $pdo, int $bookingId, int $userId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT b.*, d.TravelDate, d.EndDate, d.Capacity, d.DepartureStatus,
                p.PackageName, p.DurationDays, n.NationName,
                i.InvoiceID, i.InvoiceReference, i.InvoiceStatus, i.TotalAmount,
                i.IssuedDate, i.DueDate, i.PaidAt, i.RefundAmount, i.RefundStatus,
                u.FullName AS CustomerName, u.Email AS CustomerEmail, u.MobileNumber AS CustomerMobile
         FROM BOOKING b
         JOIN USER u ON u.UserID = b.UserID
         JOIN DEPARTURE d ON d.DepartureID = b.DepartureID
         JOIN TOURPACKAGE p ON p.PackageID = d.PackageID
         JOIN NATION n ON n.NationID = p.NationID
         JOIN INVOICE i ON i.BookingID = b.BookingID
         WHERE b.BookingID = ? AND b.UserID = ?
         LIMIT 1"
    );
    $stmt->execute([$bookingId, $userId]);
    $booking = $stmt->fetch();
    if (!$booking) {
        return null;
    }

    return array_merge($booking, get_booking_children($pdo, $bookingId, (int) $booking['InvoiceID']));
}

function update_customer_passengers(
    PDO $pdo,
    int $bookingId,
    int $userId,
    array $rawPassengers,
    mixed $leadIndex
): array {
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "SELECT b.BookingID, b.BookingStatus, d.EndDate
             FROM BOOKING b
             JOIN DEPARTURE d ON d.DepartureID = b.DepartureID
             WHERE b.BookingID = ? AND b.UserID = ?
             FOR UPDATE"
        );
        $stmt->execute([$bookingId, $userId]);
        $booking = $stmt->fetch();

        if (!$booking) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Booking not found.']];
        }

        if (!in_array($booking['BookingStatus'], ['Pending', 'Awaiting Payment'], true)) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Passenger records are read-only once payment is submitted or finalized.']];
        }

        $existingStmt = $pdo->prepare('SELECT PassengerID FROM PASSENGER WHERE BookingID = ? ORDER BY IsLead DESC, PassengerID ASC');
        $existingStmt->execute([$bookingId]);
        $existingIds = array_map('intval', $existingStmt->fetchAll(PDO::FETCH_COLUMN));

        if (count($rawPassengers) !== count($existingIds)) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['You cannot add or remove passengers. Contact the Director instead.']];
        }

        $validated = validate_passengers_input($rawPassengers, $leadIndex, (string) $booking['EndDate']);
        if (!empty($validated['errors'])) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => $validated['errors']];
        }

        $upd = $pdo->prepare(
            "UPDATE PASSENGER
             SET FullName = ?, BirthDate = ?, Sex = ?, Nationality = ?, PassportNumber = ?, PassportExpiry = ?, IsLead = ?
             WHERE PassengerID = ? AND BookingID = ?"
        );

        foreach ($validated['passengers'] as $idx => $pax) {
            $paxId = $pax['passenger_id'];
            if (!in_array($paxId, $existingIds, true)) {
                $pdo->rollBack();
                return ['ok' => false, 'errors' => ['Invalid passenger identifier.']];
            }
            $upd->execute([
                $pax['full_name'],
                $pax['birth_date'],
                $pax['sex'],
                $pax['nationality'],
                $pax['passport_number'],
                $pax['passport_expiry'],
                $pax['is_lead'],
                $paxId,
                $bookingId,
            ]);
        }

        $pdo->commit();
        return ['ok' => true];
    } catch (Throwable) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'errors' => ['Unable to update passenger records.']];
    }
}

function submit_payment_proof(
    PDO $pdo,
    int $bookingId,
    int $userId,
    string $paymentMethod,
    string $referenceNo,
    array $file
): array {
    $errors = [];
    $paymentMethod = trim($paymentMethod);
    $referenceNo   = trim($referenceNo);

    if ($err = validate_enum($paymentMethod, ALLOWED_PAYMENT_METHODS, 'payment method')) {
        $errors[] = $err;
    }
    if ($referenceNo === '' || mb_strlen($referenceNo, 'UTF-8') > 60) {
        $errors[] = 'Payment reference number is required (max 60 characters).';
    }

    if (empty($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $errors[] = 'Please upload a valid receipt file (JPG, PNG, or PDF, max 5 MB).';
    } else {
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > 5 * 1024 * 1024) {
            $errors[] = 'Payment proof file must be between 1 byte and 5 MB.';
        }
    }

    if (!empty($errors)) {
        return ['ok' => false, 'errors' => $errors];
    }

    $tmpPath = (string) $file['tmp_name'];
    $finfo   = new finfo(FILEINFO_MIME_TYPE);
    $mime    = $finfo->file($tmpPath);

    $extMap = [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'application/pdf' => 'pdf',
    ];
    if (!isset($extMap[$mime])) {
        return ['ok' => false, 'errors' => ['Invalid file type. Only JPG, PNG, or PDF files are accepted.']];
    }

    if ($mime === 'image/jpeg' || $mime === 'image/png') {
        if (@getimagesize($tmpPath) === false) {
            return ['ok' => false, 'errors' => ['Uploaded image file could not be verified.']];
        }
    }

    $ext = $extMap[$mime];
    $uploadDir = dirname(__DIR__) . '/uploads/payment_proofs';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0750, true);
    }

    $randomName   = bin2hex(random_bytes(16)) . '.' . $ext;
    $destAbsolute = $uploadDir . '/' . $randomName;
    $destRelative = 'uploads/payment_proofs/' . $randomName;

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "SELECT b.BookingID, b.BookingStatus, i.InvoiceID, i.DueDate,
                    (i.DueDate IS NOT NULL AND i.DueDate > NOW()) AS deadline_valid
             FROM BOOKING b
             JOIN INVOICE i ON i.BookingID = b.BookingID
             WHERE b.BookingID = ? AND b.UserID = ?
             FOR UPDATE"
        );
        $stmt->execute([$bookingId, $userId]);
        $row = $stmt->fetch();

        if (!$row) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Booking not found.']];
        }

        if ($row['BookingStatus'] !== 'Awaiting Payment') {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Payment proof can only be uploaded while the booking is Awaiting Payment.']];
        }

        if ((int) $row['deadline_valid'] !== 1) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['The payment deadline has already passed.']];
        }

        if (!move_uploaded_file($tmpPath, $destAbsolute)) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Failed to store the uploaded proof file.']];
        }

        $insPay = $pdo->prepare(
            "INSERT INTO PAYMENT (InvoiceID, VerifiedBy, PaymentMethod, ReferenceNo, FilePath, SubmittedAt, VerificationStatus)
             VALUES (?, NULL, ?, ?, ?, NOW(), 'Pending')"
        );
        $insPay->execute([(int) $row['InvoiceID'], $paymentMethod, $referenceNo, $destRelative]);

        $updBook = $pdo->prepare("UPDATE BOOKING SET BookingStatus = 'Payment Under Review' WHERE BookingID = ?");
        $updBook->execute([$bookingId]);

        $insHist = $pdo->prepare(
            "INSERT INTO BOOKINGSTATUSHISTORY (BookingID, OldStatus, NewStatus, ChangedAt, ChangedBy, Remarks)
             VALUES (?, 'Awaiting Payment', 'Payment Under Review', NOW(), ?, ?)"
        );
        $insHist->execute([$bookingId, $userId, $paymentMethod . ' proof uploaded (Ref: ' . $referenceNo . ').']);

        $pdo->commit();
        return ['ok' => true];
    } catch (Throwable) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if (is_file($destAbsolute)) {
            @unlink($destAbsolute);
        }
        return ['ok' => false, 'errors' => ['Unable to process payment proof upload.']];
    }
}

/* ---------- Director Queries & Actions ---------- */

function get_director_kpis(PDO $pdo): array
{
    $totalBookings     = (int) $pdo->query('SELECT COUNT(*) FROM BOOKING')->fetchColumn();
    $pendingBookings   = (int) $pdo->query("SELECT COUNT(*) FROM BOOKING WHERE BookingStatus = 'Pending'")->fetchColumn();
    $confirmedBookings = (int) $pdo->query("SELECT COUNT(*) FROM BOOKING WHERE BookingStatus = 'Confirmed'")->fetchColumn();
    $activePackages    = (int) $pdo->query('SELECT COUNT(*) FROM TOURPACKAGE WHERE IsActive = 1')->fetchColumn();

    $totalRevenue = (float) $pdo->query(
        "SELECT COALESCE(
            SUM(CASE WHEN b.BookingStatus IN ('Confirmed', 'Completed') THEN i.TotalAmount ELSE 0 END)
            - SUM(CASE WHEN i.RefundStatus = 'Refunded' THEN i.RefundAmount ELSE 0 END),
            0.00
         ) AS total_revenue
         FROM BOOKING b
         JOIN INVOICE i ON i.BookingID = b.BookingID"
    )->fetchColumn();

    return [
        'total_bookings'     => $totalBookings,
        'pending_bookings'   => $pendingBookings,
        'confirmed_bookings' => $confirmedBookings,
        'active_packages'    => $activePackages,
        'total_revenue'      => $totalRevenue,
    ];
}

function get_director_packages_filter_list(PDO $pdo): array
{
    return $pdo->query('SELECT PackageID, PackageName, IsActive FROM TOURPACKAGE ORDER BY PackageName ASC')->fetchAll();
}

function get_director_booking_queue(PDO $pdo, array $filters, string $sortKey, string $sortDir): array
{
    $sortColumns = [
        'default'     => null,
        'booking_ref' => 'b.BookingReference',
        'invoice_ref' => 'i.InvoiceReference',
        'customer'    => 'u.FullName',
        'package'     => 'p.PackageName',
        'travel_date' => 'd.TravelDate',
        'passengers'  => 'passenger_count',
        'status'      => 'b.BookingStatus',
        'total'       => 'i.TotalAmount',
        'created'     => 'b.CreatedAt',
    ];

    if (!array_key_exists($sortKey, $sortColumns)) {
        $sortKey = 'default';
    }
    $dir = strtoupper($sortDir) === 'ASC' ? 'ASC' : 'DESC';

    $where  = [];
    $params = [];

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[]  = '(b.BookingReference LIKE ? OR i.InvoiceReference LIKE ? OR u.FullName LIKE ? OR u.Email LIKE ?)';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $status = trim((string) ($filters['status'] ?? ''));
    if ($status !== '' && in_array($status, ALL_BOOKING_STATUSES, true)) {
        $where[]  = 'b.BookingStatus = ?';
        $params[] = $status;
    }

    $packageId = $filters['package_id'] ?? '';
    if ($packageId !== '' && filter_var($packageId, FILTER_VALIDATE_INT) !== false) {
        $where[]  = 'p.PackageID = ?';
        $params[] = (int) $packageId;
    }

    $dateFrom = trim((string) ($filters['date_from'] ?? ''));
    if ($dateFrom !== '' && validate_ymd_date($dateFrom) === null) {
        $where[]  = 'd.TravelDate >= ?';
        $params[] = $dateFrom;
    }

    $dateTo = trim((string) ($filters['date_to'] ?? ''));
    if ($dateTo !== '' && validate_ymd_date($dateTo) === null) {
        $where[]  = 'd.TravelDate <= ?';
        $params[] = $dateTo;
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    if ($sortKey === 'default') {
        $orderSql = "ORDER BY (b.BookingStatus = 'Pending') DESC,
                              CASE WHEN b.BookingStatus = 'Pending' THEN b.CreatedAt END ASC,
                              b.CreatedAt DESC,
                              b.BookingID DESC";
    } else {
        $orderSql = 'ORDER BY ' . $sortColumns[$sortKey] . ' ' . $dir . ', b.BookingID DESC';
    }

    $sql = "SELECT b.BookingID, b.BookingReference, b.BookingStatus, b.CreatedAt,
                   i.InvoiceReference, i.InvoiceStatus, i.TotalAmount, i.DueDate,
                   u.FullName AS CustomerName, u.Email AS CustomerEmail,
                   p.PackageName, n.NationName,
                   d.TravelDate, d.EndDate,
                   (SELECT COUNT(*) FROM PASSENGER ps WHERE ps.BookingID = b.BookingID) AS passenger_count
            FROM BOOKING b
            JOIN USER u ON u.UserID = b.UserID
            JOIN DEPARTURE d ON d.DepartureID = b.DepartureID
            JOIN TOURPACKAGE p ON p.PackageID = d.PackageID
            JOIN NATION n ON n.NationID = p.NationID
            JOIN INVOICE i ON i.BookingID = b.BookingID
            {$whereSql}
            {$orderSql}";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function get_director_unpaid_bookings(PDO $pdo): array
{
    $stmt = $pdo->query(
        "SELECT b.BookingID, b.BookingReference, u.FullName AS CustomerName, u.Email AS CustomerEmail,
                p.PackageName, d.TravelDate, d.EndDate,
                i.InvoiceReference, i.TotalAmount, i.DueDate,
                (i.DueDate IS NOT NULL AND i.DueDate <= NOW()) AS is_overdue
         FROM BOOKING b
         JOIN USER u ON u.UserID = b.UserID
         JOIN DEPARTURE d ON d.DepartureID = b.DepartureID
         JOIN TOURPACKAGE p ON p.PackageID = d.PackageID
         JOIN INVOICE i ON i.BookingID = b.BookingID
         WHERE b.BookingStatus = 'Awaiting Payment'
         ORDER BY (i.DueDate <= NOW()) DESC, i.DueDate ASC"
    );
    return $stmt->fetchAll();
}

function get_director_booking_detail(PDO $pdo, int $bookingId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT b.*, d.DepartureID, d.TravelDate, d.EndDate, d.Capacity, d.DepartureStatus,
                p.PackageName, p.DurationDays, n.NationName,
                i.InvoiceID, i.InvoiceReference, i.InvoiceStatus, i.TotalAmount,
                i.IssuedDate, i.DueDate, i.PaidAt, i.RefundAmount, i.RefundStatus,
                u.FullName AS CustomerName, u.Email AS CustomerEmail, u.MobileNumber AS CustomerMobile,
                (CURDATE() >= d.EndDate) AS trip_ended
         FROM BOOKING b
         JOIN USER u ON u.UserID = b.UserID
         JOIN DEPARTURE d ON d.DepartureID = b.DepartureID
         JOIN TOURPACKAGE p ON p.PackageID = d.PackageID
         JOIN NATION n ON n.NationID = p.NationID
         JOIN INVOICE i ON i.BookingID = b.BookingID
         WHERE b.BookingID = ?
         LIMIT 1"
    );
    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch();
    if (!$booking) {
        return null;
    }

    $booking['slots_held'] = compute_slots_held($pdo, (int) $booking['DepartureID']);
    $booking['slots_left'] = max(0, (int) $booking['Capacity'] - $booking['slots_held']);

    return array_merge($booking, get_booking_children($pdo, $bookingId, (int) $booking['InvoiceID']));
}

function director_reject_booking(PDO $pdo, int $bookingId, int $directorId, string $reason): array
{
    $reason = trim($reason);
    if (mb_strlen($reason, 'UTF-8') < 3 || mb_strlen($reason, 'UTF-8') > 1000) {
        return ['ok' => false, 'errors' => ['Rejection reason is required (3–1000 characters).']];
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT BookingStatus FROM BOOKING WHERE BookingID = ? FOR UPDATE');
        $stmt->execute([$bookingId]);
        $row = $stmt->fetch();

        if (!$row) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Booking not found.']];
        }
        if ($row['BookingStatus'] !== 'Pending') {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Only Pending bookings can be rejected.']];
        }

        $pdo->prepare(
            "UPDATE BOOKING SET BookingStatus = 'Rejected', RejectionReason = ?, ReviewedAt = NOW() WHERE BookingID = ?"
        )->execute([$reason, $bookingId]);

        $pdo->prepare("UPDATE INVOICE SET InvoiceStatus = 'Void' WHERE BookingID = ?")->execute([$bookingId]);

        $pdo->prepare(
            "INSERT INTO BOOKINGSTATUSHISTORY (BookingID, OldStatus, NewStatus, ChangedAt, ChangedBy, Remarks)
             VALUES (?, 'Pending', 'Rejected', NOW(), ?, ?)"
        )->execute([$bookingId, $directorId, $reason]);

        $pdo->commit();
        return ['ok' => true, 'message' => 'Booking rejected and invoice voided.'];
    } catch (Throwable) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'errors' => ['Unable to reject booking.']];
    }
}

function director_approve_booking(PDO $pdo, int $bookingId, int $directorId, string $dueDateRaw): array
{
    $dueDateRaw = trim($dueDateRaw);
    $tz = new DateTimeZone('Asia/Manila');
    $dueObj = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $dueDateRaw, $tz)
        ?: DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $dueDateRaw, $tz);

    if (!$dueObj) {
        return ['ok' => false, 'errors' => ['Please enter a valid future payment deadline.']];
    }

    $now = new DateTimeImmutable('now', $tz);
    if ($dueObj <= $now) {
        return ['ok' => false, 'errors' => ['Payment deadline must be strictly in the future.']];
    }
    $dueSql = $dueObj->format('Y-m-d H:i:s');

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT BookingID, DepartureID, BookingStatus FROM BOOKING WHERE BookingID = ? FOR UPDATE');
        $stmt->execute([$bookingId]);
        $booking = $stmt->fetch();

        if (!$booking) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Booking not found.']];
        }
        if ($booking['BookingStatus'] !== 'Pending') {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Only Pending bookings can be approved.']];
        }

        // Lock departure row before re-checking remaining slots
        $depStmt = $pdo->prepare('SELECT Capacity FROM DEPARTURE WHERE DepartureID = ? FOR UPDATE');
        $depStmt->execute([(int) $booking['DepartureID']]);
        $capacity = (int) $depStmt->fetchColumn();

        $paxStmt = $pdo->prepare('SELECT COUNT(*) FROM PASSENGER WHERE BookingID = ?');
        $paxStmt->execute([$bookingId]);
        $paxCount = (int) $paxStmt->fetchColumn();

        $slotsHeld = compute_slots_held($pdo, (int) $booking['DepartureID']);
        $slotsLeft = $capacity - $slotsHeld;
        if ($paxCount > $slotsLeft) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ["Cannot approve: booking needs {$paxCount} slot(s), only {$slotsLeft} remain."]];
        }

        $pdo->prepare(
            "UPDATE BOOKING SET BookingStatus = 'Awaiting Payment', ReviewedAt = NOW() WHERE BookingID = ?"
        )->execute([$bookingId]);

        $pdo->prepare(
            "UPDATE INVOICE SET InvoiceStatus = 'Unpaid', DueDate = ? WHERE BookingID = ?"
        )->execute([$dueSql, $bookingId]);

        $pdo->prepare(
            "INSERT INTO BOOKINGSTATUSHISTORY (BookingID, OldStatus, NewStatus, ChangedAt, ChangedBy, Remarks)
             VALUES (?, 'Pending', 'Awaiting Payment', NOW(), ?, ?)"
        )->execute([$bookingId, $directorId, 'Approved; payment deadline set to ' . $dueSql . '.']);

        $pdo->commit();
        return ['ok' => true, 'message' => 'Booking approved. Slots are now held until ' . $dueSql . '.'];
    } catch (Throwable) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'errors' => ['Unable to approve booking.']];
    }
}

function director_verify_proof(PDO $pdo, int $bookingId, int $directorId, string $remarks = ''): array
{
    $remarks = trim($remarks);
    if (mb_strlen($remarks, 'UTF-8') > 1000) {
        return ['ok' => false, 'errors' => ['Remarks must be 1000 characters or less.']];
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "SELECT b.BookingStatus, i.InvoiceID
             FROM BOOKING b
             JOIN INVOICE i ON i.BookingID = b.BookingID
             WHERE b.BookingID = ?
             FOR UPDATE"
        );
        $stmt->execute([$bookingId]);
        $row = $stmt->fetch();

        if (!$row) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Booking not found.']];
        }
        if ($row['BookingStatus'] !== 'Payment Under Review') {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Proof verification is only allowed for Payment Under Review bookings.']];
        }

        $payStmt = $pdo->prepare(
            "SELECT PaymentID FROM PAYMENT WHERE InvoiceID = ? AND VerificationStatus = 'Pending' ORDER BY PaymentID DESC LIMIT 1 FOR UPDATE"
        );
        $payStmt->execute([(int) $row['InvoiceID']]);
        $paymentId = $payStmt->fetchColumn();
        if (!$paymentId) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['No pending payment proof found for this booking.']];
        }

        $pdo->prepare(
            "UPDATE PAYMENT
             SET VerificationStatus = 'Verified', VerifiedBy = ?, VerifiedAt = NOW(), AdminRemarks = ?
             WHERE PaymentID = ?"
        )->execute([$directorId, $remarks !== '' ? $remarks : 'Verified by Director.', (int) $paymentId]);

        $pdo->prepare(
            "UPDATE BOOKING SET BookingStatus = 'Confirmed', ReviewedAt = NOW() WHERE BookingID = ?"
        )->execute([$bookingId]);

        $pdo->prepare(
            "UPDATE INVOICE SET InvoiceStatus = 'Paid', PaidAt = NOW() WHERE InvoiceID = ?"
        )->execute([(int) $row['InvoiceID']]);

        $pdo->prepare(
            "INSERT INTO BOOKINGSTATUSHISTORY (BookingID, OldStatus, NewStatus, ChangedAt, ChangedBy, Remarks)
             VALUES (?, 'Payment Under Review', 'Confirmed', NOW(), ?, ?)"
        )->execute([$bookingId, $directorId, $remarks !== '' ? $remarks : 'Payment proof verified.']);

        $pdo->commit();
        return ['ok' => true, 'message' => 'Payment verified. Booking is now Confirmed and invoice marked Paid.'];
    } catch (Throwable) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'errors' => ['Unable to verify payment proof.']];
    }
}

function director_reject_proof(PDO $pdo, int $bookingId, int $directorId, string $remarks): array
{
    $remarks = trim($remarks);
    if (mb_strlen($remarks, 'UTF-8') < 3 || mb_strlen($remarks, 'UTF-8') > 1000) {
        return ['ok' => false, 'errors' => ['Rejection remarks are required (3–1000 characters).']];
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "SELECT b.BookingStatus, i.InvoiceID
             FROM BOOKING b
             JOIN INVOICE i ON i.BookingID = b.BookingID
             WHERE b.BookingID = ?
             FOR UPDATE"
        );
        $stmt->execute([$bookingId]);
        $row = $stmt->fetch();

        if (!$row) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Booking not found.']];
        }
        if ($row['BookingStatus'] !== 'Payment Under Review') {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Only Payment Under Review bookings can have a proof rejected.']];
        }

        $payStmt = $pdo->prepare(
            "SELECT PaymentID FROM PAYMENT WHERE InvoiceID = ? AND VerificationStatus = 'Pending' ORDER BY PaymentID DESC LIMIT 1 FOR UPDATE"
        );
        $payStmt->execute([(int) $row['InvoiceID']]);
        $paymentId = $payStmt->fetchColumn();
        if (!$paymentId) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['No pending payment proof found for this booking.']];
        }

        $pdo->prepare(
            "UPDATE PAYMENT
             SET VerificationStatus = 'Rejected', VerifiedBy = ?, VerifiedAt = NOW(), AdminRemarks = ?
             WHERE PaymentID = ?"
        )->execute([$directorId, $remarks, (int) $paymentId]);

        $pdo->prepare(
            "UPDATE BOOKING SET BookingStatus = 'Awaiting Payment', ReviewedAt = NOW() WHERE BookingID = ?"
        )->execute([$bookingId]);

        $pdo->prepare(
            "INSERT INTO BOOKINGSTATUSHISTORY (BookingID, OldStatus, NewStatus, ChangedAt, ChangedBy, Remarks)
             VALUES (?, 'Payment Under Review', 'Awaiting Payment', NOW(), ?, ?)"
        )->execute([$bookingId, $directorId, 'Payment proof rejected: ' . $remarks]);

        $pdo->commit();
        return ['ok' => true, 'message' => 'Payment proof rejected. Booking returned to Awaiting Payment.'];
    } catch (Throwable) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'errors' => ['Unable to reject payment proof.']];
    }
}

function director_mark_expired(PDO $pdo, int $bookingId, int $directorId): array
{
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT BookingStatus FROM BOOKING WHERE BookingID = ? FOR UPDATE');
        $stmt->execute([$bookingId]);
        $row = $stmt->fetch();

        if (!$row) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Booking not found.']];
        }
        if ($row['BookingStatus'] !== 'Awaiting Payment') {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Only Awaiting Payment bookings can be marked Expired.']];
        }

        $pdo->prepare(
            "UPDATE BOOKING SET BookingStatus = 'Expired', ReviewedAt = NOW() WHERE BookingID = ?"
        )->execute([$bookingId]);

        $pdo->prepare("UPDATE INVOICE SET InvoiceStatus = 'Void' WHERE BookingID = ?")->execute([$bookingId]);

        $pdo->prepare(
            "INSERT INTO BOOKINGSTATUSHISTORY (BookingID, OldStatus, NewStatus, ChangedAt, ChangedBy, Remarks)
             VALUES (?, 'Awaiting Payment', 'Expired', NOW(), ?, 'Marked expired by Director; slots released.')"
        )->execute([$bookingId, $directorId]);

        $pdo->commit();
        return ['ok' => true, 'message' => 'Booking marked Expired, invoice voided, and slots released.'];
    } catch (Throwable) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'errors' => ['Unable to mark booking expired.']];
    }
}

function director_mark_completed(PDO $pdo, int $bookingId, int $directorId): array
{
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "SELECT b.BookingStatus, d.EndDate, (CURDATE() >= d.EndDate) AS trip_ended
             FROM BOOKING b
             JOIN DEPARTURE d ON d.DepartureID = b.DepartureID
             WHERE b.BookingID = ?
             FOR UPDATE"
        );
        $stmt->execute([$bookingId]);
        $row = $stmt->fetch();

        if (!$row) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Booking not found.']];
        }
        if ($row['BookingStatus'] !== 'Confirmed') {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Only Confirmed bookings can be marked Completed.']];
        }
        if ((int) $row['trip_ended'] !== 1) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['Cannot mark Completed before the trip end date (' . $row['EndDate'] . ').']];
        }

        $pdo->prepare(
            "UPDATE BOOKING SET BookingStatus = 'Completed', CompletedAt = NOW() WHERE BookingID = ?"
        )->execute([$bookingId]);

        $pdo->prepare(
            "INSERT INTO BOOKINGSTATUSHISTORY (BookingID, OldStatus, NewStatus, ChangedAt, ChangedBy, Remarks)
             VALUES (?, 'Confirmed', 'Completed', NOW(), ?, 'Trip marked Completed by Director.')"
        )->execute([$bookingId, $directorId]);

        $pdo->commit();
        return ['ok' => true, 'message' => 'Booking marked Completed.'];
    } catch (Throwable) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'errors' => ['Unable to mark booking completed.']];
    }
}
