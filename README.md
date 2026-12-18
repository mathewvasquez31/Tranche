# Celestia Travels and Tours (Tranche 4)

A PHP 8 + MariaDB/MySQL full-stack web application for **Celestia Travels and Tours** (Teyvat-themed travel agency), built with plain HTML, CSS, vanilla JS, and PDO prepared statements for Laragon.

---

## Project Layout

```text
celestia-travels/
├── assets/                   # Copy your existing images folder here
├── config/db.php             # PDO connection (utf8mb4, exceptions on, emulate prepares OFF)
├── css/
│   ├── styles.css            # Existing public theme stylesheet
│   └── portal.css            # Customer & Director portal extensions
├── customer/
│   ├── book.php              # Departure booking & passenger manifest form
│   ├── my_bookings.php       # Customer booking list + live countdowns
│   └── booking_view.php      # Invoice, payment proof upload, passenger edits
├── director/
│   ├── dashboard.php         # 5 live KPIs, booking queue, unpaid overdue monitor
│   ├── booking_view.php      # Approve/reject, proof review, expire, complete, passenger edits
│   ├── packages.php          # Tour package + itinerary CRUD
│   ├── departures.php        # Non-overlapping departure & slot capacity CRUD
│   ├── passengers.php        # Departure manifest, search, edit, pre-payment remove
│   └── inquiries.php         # Customer inquiry inbox, reply & email log, close
├── includes/
│   ├── auth.php              # Session management (30-min idle timeout), role guards, CSRF
│   ├── helpers.php           # e(), validators, peso(), references, send_mail()
│   ├── header.php / footer.php
│   ├── nation_page.php       # Shared template for the 7 nation pages
│   ├── booking_service.php   # Booking/invoice/status transactions & KPI queries
│   └── catalog_service.php   # Catalog filters, package/departure/passenger CRUD, inquiries
├── js/
│   ├── countdown.js          # Live deadline & departure countdown display
│   └── script.js             # Client-side validation mirroring server rules
├── sql/
│   ├── schema.sql            # 16-table InnoDB utf8mb4 schema
│   └── seed.sql              # Seed data (7 nations, 7 packages, 14 departures, 13 bookings)
├── storage/emails.log        # Simulated outbound email log (.htaccess protected)
├── uploads/payment_proofs/   # Uploaded receipts (.htaccess blocks script execution)
├── index.php / about.php / catalog.php / package.php
├── login.php / register.php / logout.php
└── mondstadt.php / liyue.php / inazuma.php / sumeru.php / fontaine.php / natlan.php / snezhnaya.php
```

---

## Local Setup (Laragon — Windows / Apache / MariaDB)

1. **Copy project files** into Laragon's web root (e.g., `C:\laragon\www\celestia-travels\`) and copy your existing `assets/` folder into that same directory so all images load.
2. **Start Laragon** (`Apache` and `MySQL/MariaDB`).
3. **Create the database & import SQL** (using HeidiSQL, phpMyAdmin, or Laragon Terminal):
   ```sql
   CREATE DATABASE celestia_travels CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   Import in this exact order:
   1. `sql/schema.sql`
   2. `sql/seed.sql`
4. **Verify database configuration** in `config/db.php` (defaults match Laragon):
   - Host: `127.0.0.1`
   - Port: `3306`
   - Database: `celestia_travels`
   - Username: `root`
   - Password: `""` (empty string)
   - Environment variables (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`) can override defaults if needed.
5. **Open in browser:**
   `http://localhost/celestia-travels/` (or `http://celestia-travels.test/` if Laragon auto-virtual hosts are enabled).

---

## Test Credentials (from `sql/seed.sql`)

| Role | Email | Password | Portal |
| :--- | :--- | :--- | :--- |
| **Director** | `director@celestiatravels.test` | `Director@2026!` | `director/dashboard.php` |
| **Customer 1** | `kazuha@example.com` | `Traveler@2026!` | `customer/my_bookings.php` |
| **Customer 2** | `klee@example.com` | `Traveler@2026!` | `customer/my_bookings.php` |
| **Customer 3** | `layla@example.com` | `Traveler@2026!` | `customer/my_bookings.php` |

> All seeded accounts use `PASSWORD_BCRYPT` hashes verified via `password_verify()`. No public Director registration exists.

---

## End-to-End Demo Path

1. **Guest Browse & Inquiry (`about.php`, `catalog.php`, `package.php`):**
   - Filter active packages in `catalog.php` by nation, price range, duration, month, or available slots.
   - Submit an inquiry on `about.php#contact` and observe the generated `INQ-YYYY-NNNN` reference (logged to `storage/emails.log`).
2. **Customer Journey (`register.php` / `login.php` -> `customer/book.php` -> `customer/my_bookings.php`):**
   - Log in as `kazuha@example.com`, pick an open departure in `package.php?id=1`, and submit a multi-passenger booking (`Pending` + `Draft` invoice).
   - View `My Bookings` for live countdowns (`CT-EXP003` is `< 24h` urgent red), upload a JPG/PNG/PDF receipt on `Awaiting Payment`, and edit passengers while `Pending`/`Awaiting Payment`.
3. **Director Journey (`director/dashboard.php` -> `director/packages.php`, `departures.php`, `passengers.php`, `inquiries.php`):**
   - Log in as `director@celestiatravels.test` and verify live KPIs (`13` Total Bookings, `2` Pending, `2` Confirmed, `7` Active Packages, `₱177,000.00` Total Revenue).
   - Approve/reject `Pending` bookings, verify/reject payment receipts, expire overdue `CT-EXP004`, test non-overlapping departure validation in `director/departures.php`, edit/remove pre-payment passengers, and reply to inquiries.
