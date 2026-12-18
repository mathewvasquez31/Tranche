# Celestia Travels and Tours — Handoff (Sessions A–D Complete)

## Completed Files

### Session A (Database & Seed)
- `/sql/schema.sql` (and `/schema.sql`) — 16-table InnoDB `utf8mb4_unicode_ci` schema matching `CelestiaFinal` ERD and `Workflow.pdf` (Tranche 4).
- `/sql/seed.sql` (and `/seed.sql`) — 1 Director (`Paimon`), 3 Customers (`Kaedehara Kazuha`, `Klee`, `Layla`), 7 nations, 7 packages, 21 itinerary items, 4 FAQs, 14 non-overlapping departures, 13 bookings across all 8 statuses, 2 expiring `Awaiting Payment` bookings (`+10h` and `-4h`), 13 invoices + line items, 28 passengers, 7 payment proofs, status history, 2 inquiries + 1 reply, and 3 pre-set displayed reviews.

### Session B (Foundation + Customer & Director Booking Portals)
- `/config/db.php` — PDO connection (`utf8mb4`, `ERRMODE_EXCEPTION`, `ATTR_EMULATE_PREPARES => false`, `+08:00` timezone).
- `/includes/helpers.php` — `e()`, `url()`, `redirect()`, `peso()`, `format_date_range()`, `iso_datetime()`, flash helpers, server validators, `CT-XXXXXX` / `INV-YYYY-NNNNN` generators, and `send_mail()` appending to `/storage/emails.log`.
- `/includes/auth.php` — `start_app_session()` (30-min idle timeout), `login_user()` (`session_regenerate_id(true)`), `logout_user()`, `current_user()`, `require_role()`, `csrf_token()`, `csrf_field()`, `verify_csrf()`.
- `/includes/header.php`, `/includes/footer.php` — Shared portal layout reusing `/css/styles.css` + `/css/portal.css` and loading `/js/countdown.js`.
- `/includes/booking_service.php` — Transactional booking submission (`SELECT ... FOR UPDATE` slot check), customer booking list/detail + passenger updates + payment proof upload (`finfo` MIME check + 5 MB limit), live KPI queries, searchable/filterable/allow-list sortable queue, unpaid overdue monitor, and transactional Director actions.
- `/customer/book.php`, `/customer/my_bookings.php`, `/customer/booking_view.php`
- `/director/dashboard.php`, `/director/booking_view.php` (updated in Session C with inline passenger edit/delete)
- `/uploads/payment_proofs/.htaccess`, `/storage/.htaccess`, `/storage/emails.log`, `/css/styles.css`, `/css/portal.css`, `/js/countdown.js`.

### Session C (Auth, Catalog, Public `.php` Pages, Director CRUD & Security Audit)
- `/login.php`, `/register.php`, `/logout.php` — Password-verified login (updates `LastLogin`), safe relative `?next=` redirect, Customer-only registration (`password_hash()`, unique email, welcome email log), and clean logout.
- `/catalog.php`, `/package.php` — Public catalog with combinable GET filters (nation, price range, duration, departure month, available slots only) and package details (itinerary, inclusions, upcoming open departures with live slot counts).
- `/includes/catalog_service.php` — Public catalog/nation queries, Package CRUD (DurationDays change guard when slot-holding bookings exist, delete blocked if bookings exist), Departure CRUD (non-overlapping check across all packages, capacity >= held slots guard), Director passenger management (manifest, edit, pre-payment remove + invoice recalculation + lead replacement), and Inquiry submit/reply/close + `send_mail()`.
- `/index.php`, `/about.php` — Homepage converted from `about.html`, reading DB nations, displayed reviews, and published FAQs, plus live CSRF-protected `#contact-form` inquiry submission.
- `/includes/nation_page.php`, `/mondstadt.php`, `/liyue.php`, `/inazuma.php`, `/sumeru.php`, `/fontaine.php`, `/natlan.php`, `/snezhnaya.php` — All 7 nation pages converted from `.html` to `.php`, pulling live package price/duration/inclusions and linking `Book Now!` to `/package.php?id=`.
- `/director/packages.php`, `/director/departures.php`, `/director/passengers.php`, `/director/inquiries.php` — Role-protected Director management pages.
- `/README.md` — Laragon setup, DB import, config, credentials, and demo walkthrough.

### Session D (Frontend Polish, Consistency, Responsive, Validation & States)
- `/includes/header.php`, `/includes/footer.php` — Full-bleed support (`$isFullBleedPage`) across `about.php` and all 7 nation pages (`includes/nation_page.php`) with role-aware navigation (`Login`/`Register` + Trip Status modal for guests, `My Bookings`/`Log Out` for Customers, full Director nav + `Log Out`), active page highlighting, flash alert banner, and unified `#trip-status-modal` (updated for Tranche 4 account-based access).
- `/js/script.js` (replaced legacy `js/inquiry.js` and removed retired `booking.html` / `booking-status.html` sample data) — Client-side validation mirroring server rules on `#contact-form`, `#login-form`, `#register-form`, `#booking-form` (including dynamically generated `.passenger-block`s), `#customer-passengers-form`, and `#proof-upload-form`.
- `/css/portal.css` — Added `.empty-state`, `.field-error`, `[aria-invalid="true"]`, `.btn-sm`, mobile `.user-nav-pill` toggle support at `max-width: 768px`, form/table responsive adjustments at `768px` and `480px`, and distinct status badge colors across all booking, invoice, departure, payment, and inquiry statuses.
- `/about.php`, `/includes/nation_page.php` — Converted to shared header/footer, live next-departure slot indicator on nation cards, `Book Now!` linked to `package.php?id=...`.
- `/login.php`, `/register.php`, `/catalog.php`, `/package.php`, `/customer/*.php`, `/director/*.php` — Added `.empty-state` containers on every empty list/table, inline `.field-error` + preserved `$_POST` entries on validation failures (including `customer/booking_view.php` proof upload & passenger edits, `director/booking_view.php`, `director/passengers.php`, and `director/inquiries.php`), and dynamic `input` + `change` total recalculation on `customer/book.php`.

## Security Audit Findings & Verification
- **Prepared Statements & Allow-lists:** Scanned all 31 `.php` files. Every dynamic SQL value uses PDO bound `?` parameters (`ATTR_EMULATE_PREPARES => false`). Queue sorting in `/includes/booking_service.php` uses a fixed `QUEUE_SORT_ALLOWLIST`.
- **Output Escaping & JS Safety:** All rendered DB and user values go through `e()` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`). Server values passed to JS use `json_encode()`.
- **Access Control & CSRF:** Every file under `/customer/` calls `require_role('Customer')`, every file under `/director/` calls `require_role('Director')`, and every POST handler verifies `verify_csrf()`. Ownership (`UserID = ?`) is enforced on customer booking reads, proof uploads, and passenger edits.
- **Static & Syntax Checks Verified in Container:**
  - Verified 0 remaining references to retired `.html` pages (`booking.html`, `booking-status.html`, `about.html`, nation `.html`) across all 31 PHP files and JS assets.
  - Verified all 6 form IDs referenced by `js/script.js` exist in PHP views, and passed `node --check` on `js/script.js` and `js/countdown.js`.
  - Verified responsive `@media (max-width: 768px)` and `@media (max-width: 480px)` rules in `css/styles.css` and `css/portal.css`.
  - **SQL Verification (SQLite simulation):** Schema, seed, catalog query (7 active packages), departure overlap guard, review/FAQ/inquiry counts, and all 5 Director KPI queries (`13 / 2 / 2 / 7 / 177000.00`) executed cleanly.
- **Not Runtime-Verified in Container (Run on Laragon before demo):**
  - `php` and `mysql`/`mariadb` CLI binaries and a live browser are not installed in this Linux container, so live PHP rendering, PDO MariaDB execution, file upload persistence, and visual/mobile (`768px` / `480px`) browser layout inspection could not be executed here. Copy `assets/` into the Laragon project root, import `sql/schema.sql` + `sql/seed.sql`, and click through both Customer and Director demo paths before presenting.

---

## Step-by-Step Guide: Exporting the ZIP & Running in Laragon

Yes—what is in the file explorer right now is the complete **Session D (latest)** version. Follow these steps after exporting the workspace as a `.zip`:

### Step 1: Extract into Laragon Web Root
1. Unzip the downloaded archive into your Laragon `www` directory, for example:
   `C:\laragon\www\celestia-travels\`
2. Make sure the PHP files sit directly inside `C:\laragon\www\celestia-travels\` (not nested inside an extra subfolder like `celestia-travels\celestia-travels\`).

### Step 2: Remove Unneeded AI Studio / Vite Files (Safe to Delete)
Because this workspace was hosted in AI Studio, the export includes Node/React/Vite wrapper files that the PHP app does **not** use. **Deleting `index.html` is especially important** so Apache opens `index.php` instead of a blank page.

**Safe to remove from `C:\laragon\www\celestia-travels\`:**
- `index.html` *(MUST remove or rename — Apache often loads `index.html` before `index.php`)*
- `src/` folder (`App.tsx`, `index.css`, `main.tsx`)
- `public/` folder
- `package.json`, `bun.lock`, `tsconfig.json`, `vite.config.ts`, `metadata.json`, `.env.example`
- `node_modules/`, `dist/`, `.aistudio/` *(if present in the zip)*
- Root `schema.sql` and `seed.sql` *(optional — these are Session A duplicates of `sql/schema.sql` and `sql/seed.sql`; keep the `sql/` folder)*
- `HANDOFF.md` *(keep for team reference if helpful, or remove before final clean hand-in)*

**Keep all of these (required for the PHP app):**
- Root `.php` files: `index.php`, `about.php`, `catalog.php`, `package.php`, `login.php`, `register.php`, `logout.php`, `mondstadt.php`, `liyue.php`, `inazuma.php`, `sumeru.php`, `fontaine.php`, `natlan.php`, `snezhnaya.php`
- Folders: `config/`, `includes/`, `customer/`, `director/`, `css/`, `js/`, `sql/`, `storage/`, `uploads/`
- Documentation: `README.md` (and `.gitignore` if using Git)

### Step 3: Copy Your `assets/` Images Folder
1. Copy the existing `assets/` folder from your original static site into:
   `C:\laragon\www\celestia-travels\assets\`
2. Verify that paths like `assets/homepage/celestia_logo.png`, `assets/homepage/genshin_background.png`, and `assets/mondstadt/mondstadt_tourpackagepic.png` exist inside it.

### Step 4: Start Laragon & Import the Database
1. Open **Laragon** and click **Start All** (starts **Apache** and **MySQL/MariaDB**; confirm PHP 8.x is selected under `Menu > PHP`).
2. Click **Database** in Laragon (opens HeidiSQL) or open **phpMyAdmin** (`http://localhost/phpmyadmin`).
3. Create the database:
   ```sql
   CREATE DATABASE celestia_travels CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
4. Select `celestia_travels`, then import these two files in order:
   1. `sql/schema.sql` *(creates all 16 tables and constraints)*
   2. `sql/seed.sql` *(loads the 7 nations, 7 packages, 14 departures, sample bookings, FAQs, reviews, and test accounts)*
5. Check `config/db.php` — it already defaults to Laragon's standard local settings (`host=127.0.0.1`, `port=3306`, `dbname=celestia_travels`, `user=root`, `pass=''`). Edit only if your MySQL password or port is different.

### Step 5: Open and Test in Browser
1. Open your browser and visit:
   - `http://localhost/celestia-travels/` *(or `http://celestia-travels.test/` if Laragon Virtual Hosts are enabled; reloads Apache if needed)*
2. Quick verification checklist:
   - **Public pages:** Browse `about.php`, all 7 nation pages, `catalog.php` filters, and `package.php?id=1`. Submit a test inquiry at `about.php#contact` and check `storage/emails.log`.
   - **Customer flow:** Log in at `login.php` with `kazuha@example.com` / `Traveler@2026!`, submit a booking, upload a JPG/PNG/PDF receipt on an `Awaiting Payment` booking, and check `My Bookings` countdowns.
   - **Director flow:** Log in at `login.php?role=Director` with `director@celestiatravels.test` / `Director@2026!`, verify live KPIs (`13 / 2 / 2 / 7 / ₱177,000.00`), create a package in `director/packages.php` and confirm it appears in `catalog.php`, approve a Pending booking, verify a payment proof, and edit a passenger record.

### Quick Troubleshooting
- **Blank white page at `http://localhost/celestia-travels/`:** `index.html` is still in the folder — delete `index.html`.
- **Database connection error (`SQLSTATE[HY000]`):** Make sure MySQL/MariaDB is running in Laragon, `celestia_travels` exists, and `config/db.php` credentials match your local MySQL setup.
- **Broken images:** Confirm the `assets/` folder is directly inside `C:\laragon\www\celestia-travels\assets\`.


