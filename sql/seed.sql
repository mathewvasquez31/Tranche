-- ============================================================================
-- Celestia Travels and Tours — Seed Data (Tranche 4)
-- Aligned with existing HTML/CSS/JS files (7 nations, 7 packages, 21 stops,
-- 4 FAQs, 3 pre-set reviews, and image asset paths).
-- Synthetic test data only (no real personal data).
--
-- Test Account Credentials (for README / QA):
--   Director: director@celestiatravels.test  /  Director@2026!
--   Customer: kazuha@example.com              /  Traveler@2026!
--   Customer: klee@example.com                /  Traveler@2026!
--   Customer: layla@example.com               /  Traveler@2026!
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+08:00';
SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE `CANCELLATIONREQUEST`;
TRUNCATE TABLE `REVIEW`;
TRUNCATE TABLE `BOOKINGSTATUSHISTORY`;
TRUNCATE TABLE `PASSENGER`;
TRUNCATE TABLE `PAYMENT`;
TRUNCATE TABLE `INVOICELINEITEM`;
TRUNCATE TABLE `INVOICE`;
TRUNCATE TABLE `BOOKING`;
TRUNCATE TABLE `INQUIRYREPLY`;
TRUNCATE TABLE `INQUIRY`;
TRUNCATE TABLE `DEPARTURE`;
TRUNCATE TABLE `ITINERARYITEM`;
TRUNCATE TABLE `TOURPACKAGE`;
TRUNCATE TABLE `FAQ`;
TRUNCATE TABLE `NATION`;
TRUNCATE TABLE `USER`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. USERS (1 Director + 3 Customers matching the 3 pre-set reviewers)
-- ----------------------------------------------------------------------------
INSERT INTO `USER` (`UserID`, `FullName`, `Email`, `MobileNumber`, `PasswordHash`, `Role`, `CreatedAt`, `LastLogin`) VALUES
(1, 'Paimon',            'director@celestiatravels.test', '09170000001', '$2y$10$97jCGCHmL9zU5YroQ7pmoOFMGR/C.kQbfolTif0b0hhzOoWd7.OnC', 'Director', DATE_SUB(NOW(), INTERVAL 35 DAY), DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(2, 'Kaedehara Kazuha',  'kazuha@example.com',            '09171000002', '$2y$10$j8Ww.UkjvwP0JhwJrJaUbuZ0/bpb7S37hCALsg.BvfDCO8Nq2Jl5y', 'Customer', DATE_SUB(NOW(), INTERVAL 34 DAY), DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(3, 'Klee',              'klee@example.com',              '09182000003', '$2y$10$Q9/BC2q12tZA/C3QLyNQkumzJzwQiA3UXOr9EASdF5CEhL5I0I9jm', 'Customer', DATE_SUB(NOW(), INTERVAL 28 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, 'Layla',             'layla@example.com',             '09193000004', '$2y$10$YGVUMuUHgrdSh4ENvxCvG.AmF5MCPMRWsp74xZ6EAk4EVoj4GYP6K', 'Customer', DATE_SUB(NOW(), INTERVAL 22 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY));

-- ----------------------------------------------------------------------------
-- 2. NATIONS (All 7 nations — descriptions & card images from HTML files)
-- ----------------------------------------------------------------------------
INSERT INTO `NATION` (`NationID`, `NationName`, `Description`, `ImagePath`) VALUES
(1, 'Mondstadt',
    'Known for its freedom, gentle winds, and scenic landscapes, Mondstadt is a charming nation guided by the Anemo Archon, Barbatos. Explore its historic landmarks, peaceful countryside, and enjoy its beloved local cuisine and lively culture.',
    'assets/homepage/Landing Page/card Mondstadt.png'),
(2, 'Liyue',
    'Known for its majestic mountains, bustling harbor, and rich traditions, Liyue is a nation shaped by ancient legends and enduring contracts under the guidance of the Geo Archon, Morax. Explore breathtaking landscapes, historic landmarks, vibrant markets, and renowned local cuisine.',
    'assets/homepage/Landing Page/card Liyue.png'),
(3, 'Inazuma',
    'Known for its stunning islands, vibrant culture, and powerful traditions, Inazuma is a nation surrounded by dramatic seas and guided by the Electro Archon, Raiden Ei. Discover serene shrines, historic landmarks, colorful streets, and distinctive local cuisine.',
    'assets/homepage/Landing Page/card Inazuma.png'),
(4, 'Sumeru',
    'Known for its lush landscapes, ancient forests, and pursuit of knowledge, Sumeru is a diverse nation where nature and wisdom intertwine under the guidance of the Dendro Archon, Nahida. Explore magnificent rainforests, desert wonders, ancient ruins, vibrant markets, and rich culinary traditions.',
    'assets/homepage/Landing Page/card sumeru.png'),
(5, 'Fontaine',
    'Known for its shimmering waterways, haute couture, and marvels of clockwork engineering, Fontaine is a picturesque nation of art and elegance watched over by the Hydro Archon, Furina. Explore grand opera houses, gilded courtrooms, cascading fountains, and refined culinary artistry.',
    'assets/homepage/Landing Page/card fontaine.png'),
(6, 'Natlan',
    'Known for its dramatic volcanic terrain, therapeutic thermal springs, and fierce tribal spirit, Natlan is an energetic nation of warriors guided by the Pyro Archon, Mavuika. Explore roaring stadiums, echoing canyons, soothing hot springs, and vibrant festival traditions.',
    'assets/homepage/Landing Page/card natlan.png'),
(7, 'Snezhnaya',
    'Known for its frost-bound architecture, imposing palaces, and unyielding winter grandeur, Snezhnaya is a formidable northern nation ruled by the Cryo Archon, the Tsaritsa. Explore towering ice fortresses, sprawling glacial valleys, remote outposts, and warm alpine hospitality beneath dancing auroras.',
    'assets/homepage/Landing Page/card snezhnaya.png');

-- ----------------------------------------------------------------------------
-- 3. FAQS (Exact 4 FAQs from about.html)
-- ----------------------------------------------------------------------------
INSERT INTO `FAQ` (`FaqID`, `Question`, `Answer`, `SortOrder`, `IsPublished`) VALUES
(1, 'What is included in each tour package?',
    'Each tour package features selected destinations, round-trip transportation, selected local food experience, guided tour of featured stops and travel assistance & support. Package prices and durations vary depending on the destination.',
    1, 1),
(2, 'What payment methods do you accept?',
    'We accept cash, GCash, and bank transfer for tour payments.',
    2, 1),
(3, 'How long does each tour package last?',
    'Tour duration depends on the selected destination. Available packages range from 3 to 5 days, with the specific duration shown on each nation''s page.',
    3, 1),
(4, 'Can I cancel my tour and request a refund?',
    'Yes. Cancellation and refund requests may be accepted depending on how early the request is made before the scheduled trip. Applicable cancellation fees and refund conditions will be discussed with the traveler before payment is confirmed.',
    4, 1);

-- ----------------------------------------------------------------------------
-- 4. TOUR PACKAGES (Exact 7 packages — 1 per nation, from HTML + script.js)
-- ----------------------------------------------------------------------------
INSERT INTO `TOURPACKAGE` (`PackageID`, `NationID`, `PackageName`, `Description`, `Inclusions`, `Exclusions`, `PricePerPerson`, `DurationDays`, `ImagePath`, `IsActive`) VALUES
(1, 1, 'Mondstadt Tour Package',
    'Windswept plains, the Grand Cathedral and Cider Lake — a gentle three-day escape on the Anemo breeze.',
    'Round-trip transportation; Guided tour of featured stops; Selected local food experience; Travel assistance & support',
    NULL, 12500.00, 3, 'assets/mondstadt/mondstadt_tourpackagepic.png', 1),
(2, 2, 'Liyue Tour Package',
    'Follow where the mountains call.',
    'Round-trip transportation; Guided tour of featured stops; Selected local food experience; Travel assistance & support',
    NULL, 15000.00, 4, 'assets/liyue/tour_package.jpg', 1),
(3, 3, 'Inazuma Tour Package',
    'Chase the spark of eternal thunder beyond the horizon.',
    'Round-trip transportation; Guided tour of featured stops; Selected local food experience; Travel assistance & support',
    NULL, 18000.00, 4, 'assets/inazuma/tour_packagepic.jpg', 1),
(4, 4, 'Sumeru Tour Package',
    'Wander where wisdom grows.',
    'Round-trip transportation; Guided tour of featured stops; Selected local food experience; Travel assistance & support',
    NULL, 14000.00, 3, 'assets/sumeru/tour_packagepic.jpg', 1),
(5, 5, 'Fontaine Tour Package',
    'Justice Flows Like Water.',
    'Round-trip transportation; Guided tour of featured stops; Selected local food experience; Travel assistance & support',
    NULL, 20000.00, 5, 'assets/fontaine/fontaine price card image.webp', 1),
(6, 6, 'Natlan Tour Package',
    'Where Legends Are Forged in Fire.',
    'Round-trip transportation; Guided tour of featured stops; Selected local food experience; Travel assistance & support',
    NULL, 16500.00, 4, 'assets/natlan/Natlan image price card.webp', 1),
(7, 7, 'Snezhnaya Tour Package',
    'Beneath the Aurora, Winter Reigns.',
    'Round-trip transportation; Guided tour of featured stops; Selected local food experience; Travel assistance & support',
    NULL, 22000.00, 5, 'assets/snezhnaya/snezhnaya price card image.webp', 1);

-- ----------------------------------------------------------------------------
-- 5. ITINERARY ITEMS (Exact featured stops from nation pages & script.js)
-- ----------------------------------------------------------------------------
INSERT INTO `ITINERARYITEM` (`PackageID`, `DayNumber`, `Destination`, `ActivityDescription`) VALUES
-- Mondstadt (3 stops)
(1, 1, 'Cider Lake',                     'Lakeside promenade and welcome local meal along Cider Lake.'),
(1, 2, 'Windrise',                       'Guided countryside walk beneath the great tree at Windrise.'),
(1, 3, 'Grand Cathedral of Mondstadt',   'Historic landmark tour of the Grand Cathedral and city plaza.'),
-- Liyue (3 stops)
(2, 1, 'Liyue Harbor',                   'Guided walk through Liyue Harbor''s bustling markets and docks.'),
(2, 2, 'Wangshu Inn',                    'Marshland transit and scenic dining stop at Wangshu Inn.'),
(2, 3, 'Mt. Aocang',                     'Highland sightseeing across Mt. Aocang''s misty peaks.'),
-- Inazuma (3 stops)
(3, 1, 'Narukami',                       'Island arrival and guided visit to the Grand Narukami Shrine.'),
(3, 2, 'Tenshukaku',                     'Historic castle grounds tour and traditional city street walk.'),
(3, 3, 'Ritou',                          'Coastal port stroll, artisan stops, and local culinary tasting.'),
-- Sumeru (3 stops)
(4, 1, 'Sumeru City Academy',            'Guided tour of Sumeru City and the Akademiya tree walkways.'),
(4, 2, 'Gandharva Ville',                'Rainforest boardwalk excursion through Gandharva Ville.'),
(4, 3, 'Caravan Ribat',                  'Border outpost vista between the rainforest and desert sands.'),
-- Fontaine (3 stops)
(5, 1, 'Fontaine of Lucine',             'Fountain promenade, gardens, and welcome lakeside lunch.'),
(5, 2, 'Opera Epiclese',                 'Guided visit to the grand Opera Epiclese hall and grounds.'),
(5, 3, 'Court of Fontaine',              'Aquabus ride, gilded avenues, and refined culinary tasting.'),
-- Natlan (3 stops)
(6, 1, 'Sacred Mountain',                'Guided trail excursion overlooking Natlan''s sacred volcanic peaks.'),
(6, 2, 'Children Canyon',                'Echoing canyon walk and local artisan market experience.'),
(6, 3, 'Flower Clan',                    'Highland thermal springs rest and festive tribal showcase.'),
-- Snezhnaya (3 stops)
(7, 1, 'Zapolyarny Palace',              'Guided exterior viewing of the grand frost-bound Zapolyarny Palace.'),
(7, 2, 'Korolevskiy Theater',            'Historic Korolevskiy Theater tour and warm alpine supper.'),
(7, 3, 'Borderland Town',                'Glacial valley outpost visit and aurora evening viewing.');

-- ----------------------------------------------------------------------------
-- 6. DEPARTURES (Non-overlapping across ALL 7 packages)
--    Deps 1..3: past completed trips (for the 3 pre-set reviews)
--    Deps 4..14: future non-overlapping trips (Dep 9 is full = Closed)
-- ----------------------------------------------------------------------------
INSERT INTO `DEPARTURE` (`DepartureID`, `PackageID`, `TravelDate`, `EndDate`, `Capacity`, `DepartureStatus`) VALUES
-- Past completed departures
(1,  1, DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 28 DAY), 10, 'Completed'),
(2,  1, DATE_SUB(CURDATE(), INTERVAL 24 DAY), DATE_SUB(CURDATE(), INTERVAL 22 DAY), 10, 'Completed'),
(3,  4, DATE_SUB(CURDATE(), INTERVAL 18 DAY), DATE_SUB(CURDATE(), INTERVAL 16 DAY), 10, 'Completed'),
-- Future non-overlapping departures
(4,  1, DATE_ADD(CURDATE(), INTERVAL 5 DAY),  DATE_ADD(CURDATE(), INTERVAL 7 DAY),  10, 'Open'),
(5,  2, DATE_ADD(CURDATE(), INTERVAL 8 DAY),  DATE_ADD(CURDATE(), INTERVAL 11 DAY), 12, 'Open'),
(6,  3, DATE_ADD(CURDATE(), INTERVAL 12 DAY), DATE_ADD(CURDATE(), INTERVAL 15 DAY), 10, 'Open'),
(7,  4, DATE_ADD(CURDATE(), INTERVAL 17 DAY), DATE_ADD(CURDATE(), INTERVAL 19 DAY),  8, 'Open'),
(8,  5, DATE_ADD(CURDATE(), INTERVAL 21 DAY), DATE_ADD(CURDATE(), INTERVAL 25 DAY), 10, 'Open'),
(9,  6, DATE_ADD(CURDATE(), INTERVAL 27 DAY), DATE_ADD(CURDATE(), INTERVAL 30 DAY),  2, 'Closed'),
(10, 7, DATE_ADD(CURDATE(), INTERVAL 32 DAY), DATE_ADD(CURDATE(), INTERVAL 36 DAY),  8, 'Open'),
(11, 2, DATE_ADD(CURDATE(), INTERVAL 38 DAY), DATE_ADD(CURDATE(), INTERVAL 41 DAY), 10, 'Open'),
(12, 3, DATE_ADD(CURDATE(), INTERVAL 43 DAY), DATE_ADD(CURDATE(), INTERVAL 46 DAY), 10, 'Open'),
(13, 1, DATE_ADD(CURDATE(), INTERVAL 48 DAY), DATE_ADD(CURDATE(), INTERVAL 50 DAY),  6, 'Open'),
(14, 6, DATE_ADD(CURDATE(), INTERVAL 52 DAY), DATE_ADD(CURDATE(), INTERVAL 55 DAY), 10, 'Open');

-- ----------------------------------------------------------------------------
-- 7. BOOKINGS (13 bookings across all 8 statuses + 2 expiring bookings)
-- ----------------------------------------------------------------------------
INSERT INTO `BOOKING` (`BookingID`, `UserID`, `DepartureID`, `BookingReference`, `SpecialRequests`, `BookingStatus`, `RejectionReason`, `ReviewedAt`, `CompletedAt`, `CreatedAt`) VALUES
(1,  2, 4,  'CT-PND001', 'Window seats on transport if available.', 'Pending',              NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(2,  3, 5,  'CT-PND002', 'Vegetarian meal option for one traveler.', 'Pending',              NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(3,  2, 6,  'CT-EXP003', 'Prefer morning shrine tour slot.',         'Awaiting Payment',     NULL, DATE_SUB(NOW(), INTERVAL 38 HOUR), NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(4,  4, 7,  'CT-EXP004', NULL,                                       'Awaiting Payment',     NULL, DATE_SUB(NOW(), INTERVAL 52 HOUR), NULL, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(5,  3, 8,  'CT-REV005', 'Quiet evening canal boat timing.',         'Payment Under Review', NULL, DATE_SUB(NOW(), INTERVAL 3 DAY),  NULL, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(6,  2, 9,  'CT-CNF006', 'Early check-in requested.',                'Confirmed',            NULL, DATE_SUB(NOW(), INTERVAL 5 DAY),  NULL, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(7,  4, 10, 'CT-CNF007', 'Extra blankets for aurora viewing.',       'Confirmed',            NULL, DATE_SUB(NOW(), INTERVAL 6 DAY),  NULL, DATE_SUB(NOW(), INTERVAL 7 DAY)),
(8,  2, 1,  'CT-CMP008', NULL,                                       'Completed',            NULL, DATE_SUB(NOW(), INTERVAL 32 DAY), DATE_SUB(NOW(), INTERVAL 28 DAY), DATE_SUB(NOW(), INTERVAL 34 DAY)),
(9,  3, 2,  'CT-CMP009', 'Near-lake lodging preferred.',             'Completed',            NULL, DATE_SUB(NOW(), INTERVAL 26 DAY), DATE_SUB(NOW(), INTERVAL 22 DAY), DATE_SUB(NOW(), INTERVAL 28 DAY)),
(10, 4, 3,  'CT-CMP010', 'Quiet stargazing room requested.',         'Completed',            NULL, DATE_SUB(NOW(), INTERVAL 20 DAY), DATE_SUB(NOW(), INTERVAL 16 DAY), DATE_SUB(NOW(), INTERVAL 22 DAY)),
(11, 4, 11, 'CT-REJ011', NULL,                                       'Rejected',             'Lead passenger passport expires before the trip return date. Please renew and resubmit.', DATE_SUB(NOW(), INTERVAL 4 DAY), NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(12, 3, 12, 'CT-EXR012', NULL,                                       'Expired',              NULL, DATE_SUB(NOW(), INTERVAL 7 DAY),  NULL, DATE_SUB(NOW(), INTERVAL 9 DAY)),
(13, 2, 13, 'CT-CAN013', 'Cancelled prior to payment.',              'Cancelled',            NULL, DATE_SUB(NOW(), INTERVAL 4 DAY),  NULL, DATE_SUB(NOW(), INTERVAL 6 DAY));

-- ----------------------------------------------------------------------------
-- 8. INVOICES (1:1 with Booking)
--    Booking 3: Due in +10 hours (red <24h countdown)
--    Booking 4: Due 4 hours ago (overdue / "Deadline passed")
-- ----------------------------------------------------------------------------
INSERT INTO `INVOICE` (`InvoiceID`, `BookingID`, `InvoiceReference`, `InvoiceStatus`, `TotalAmount`, `IssuedDate`, `DueDate`, `PaidAt`, `RefundAmount`, `RefundStatus`) VALUES
(1,  1,  'INV-2026-00001', 'Draft',  25000.00, CURDATE(),                         NULL,                                NULL, 0.00, 'None'),
(2,  2,  'INV-2026-00002', 'Draft',  45000.00, CURDATE(),                         NULL,                                NULL, 0.00, 'None'),
(3,  3,  'INV-2026-00003', 'Unpaid', 36000.00, DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_ADD(NOW(), INTERVAL 10 HOUR),  NULL, 0.00, 'None'),
(4,  4,  'INV-2026-00004', 'Unpaid', 28000.00, DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 4 HOUR),   NULL, 0.00, 'None'),
(5,  5,  'INV-2026-00005', 'Unpaid', 40000.00, DATE_SUB(CURDATE(), INTERVAL 4 DAY), DATE_ADD(NOW(), INTERVAL 2 DAY),    NULL, 0.00, 'None'),
(6,  6,  'INV-2026-00006', 'Paid',   33000.00, DATE_SUB(CURDATE(), INTERVAL 6 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY),    DATE_SUB(NOW(), INTERVAL 4 DAY),  0.00, 'None'),
(7,  7,  'INV-2026-00007', 'Paid',   66000.00, DATE_SUB(CURDATE(), INTERVAL 7 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY),    DATE_SUB(NOW(), INTERVAL 5 DAY),  0.00, 'None'),
(8,  8,  'INV-2026-00008', 'Paid',   25000.00, DATE_SUB(CURDATE(), INTERVAL 34 DAY),DATE_SUB(NOW(), INTERVAL 31 DAY),   DATE_SUB(NOW(), INTERVAL 31 DAY), 0.00, 'None'),
(9,  9,  'INV-2026-00009', 'Paid',   25000.00, DATE_SUB(CURDATE(), INTERVAL 28 DAY),DATE_SUB(NOW(), INTERVAL 25 DAY),   DATE_SUB(NOW(), INTERVAL 25 DAY), 0.00, 'None'),
(10, 10, 'INV-2026-00010', 'Paid',   28000.00, DATE_SUB(CURDATE(), INTERVAL 22 DAY),DATE_SUB(NOW(), INTERVAL 19 DAY),   DATE_SUB(NOW(), INTERVAL 19 DAY), 0.00, 'None'),
(11, 11, 'INV-2026-00011', 'Void',   30000.00, DATE_SUB(CURDATE(), INTERVAL 5 DAY), NULL,                                NULL, 0.00, 'None'),
(12, 12, 'INV-2026-00012', 'Void',   36000.00, DATE_SUB(CURDATE(), INTERVAL 9 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY),    NULL, 0.00, 'None'),
(13, 13, 'INV-2026-00013', 'Void',   25000.00, DATE_SUB(CURDATE(), INTERVAL 6 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY),    NULL, 0.00, 'None');

-- ----------------------------------------------------------------------------
-- 9. INVOICE LINE ITEMS (Fare line only, locked UnitPrice)
-- ----------------------------------------------------------------------------
INSERT INTO `INVOICELINEITEM` (`InvoiceID`, `Description`, `Quantity`, `UnitPrice`, `Amount`) VALUES
(1,  'Package fare: Mondstadt Tour Package (3D/2N)', 2, 12500.00, 25000.00),
(2,  'Package fare: Liyue Tour Package (4D/3N)',     3, 15000.00, 45000.00),
(3,  'Package fare: Inazuma Tour Package (4D/3N)',   2, 18000.00, 36000.00),
(4,  'Package fare: Sumeru Tour Package (3D/3N)',    2, 14000.00, 28000.00),
(5,  'Package fare: Fontaine Tour Package (5D/4N)',  2, 20000.00, 40000.00),
(6,  'Package fare: Natlan Tour Package (4D/3N)',    2, 16500.00, 33000.00),
(7,  'Package fare: Snezhnaya Tour Package (5D/4N)', 3, 22000.00, 66000.00),
(8,  'Package fare: Mondstadt Tour Package (3D/2N)', 2, 12500.00, 25000.00),
(9,  'Package fare: Mondstadt Tour Package (3D/2N)', 2, 12500.00, 25000.00),
(10, 'Package fare: Sumeru Tour Package (3D/3N)',    2, 14000.00, 28000.00),
(11, 'Package fare: Liyue Tour Package (4D/3N)',     2, 15000.00, 30000.00),
(12, 'Package fare: Inazuma Tour Package (4D/3N)',   2, 18000.00, 36000.00),
(13, 'Package fare: Mondstadt Tour Package (3D/2N)', 2, 12500.00, 25000.00);

-- ----------------------------------------------------------------------------
-- 10. PASSENGERS (28 travelers matching exact invoice quantities)
-- ----------------------------------------------------------------------------
INSERT INTO `PASSENGER` (`BookingID`, `FullName`, `BirthDate`, `Sex`, `Nationality`, `PassportNumber`, `PassportExpiry`, `IsLead`) VALUES
-- Booking 1 (2 pax)
(1,  'Kaedehara Kazuha', '1997-10-29', 'Male',   'Japanese', 'JP200001B', '2029-06-30', 1),
(1,  'Beidou Crux',      '1993-02-14', 'Female', 'Filipino', 'P1000002A', '2029-09-15', 0),
-- Booking 2 (3 pax)
(2,  'Klee',             '2002-07-27', 'Female', 'Filipino', 'P1000003A', '2029-08-20', 1),
(2,  'Alice Dodoco',     '1985-05-11', 'Female', 'Filipino', 'P1000004A', '2029-11-12', 0),
(2,  'Jean Gunnhildr',   '1995-03-14', 'Female', 'Filipino', 'P1000005A', '2030-01-19', 0),
-- Booking 3 (2 pax)
(3,  'Kaedehara Kazuha', '1997-10-29', 'Male',   'Japanese', 'JP200001B', '2029-06-30', 1),
(3,  'Yoimiya Naganohara','1999-06-21','Female', 'Japanese', 'JP200002B', '2029-04-10', 0),
-- Booking 4 (2 pax)
(4,  'Layla',            '2000-12-19', 'Female', 'Filipino', 'P1000006A', '2029-05-22', 1),
(4,  'Faruzan Haravatat','1994-08-20', 'Female', 'Filipino', 'P1000007A', '2028-12-31', 0),
-- Booking 5 (2 pax)
(5,  'Klee',             '2002-07-27', 'Female', 'Filipino', 'P1000003A', '2029-08-20', 1),
(5,  'Albedo Kreideprinz','1996-09-13','Male',   'Filipino', 'P1000008A', '2029-03-14', 0),
-- Booking 6 (2 pax)
(6,  'Kaedehara Kazuha', '1997-10-29', 'Male',   'Japanese', 'JP200001B', '2029-06-30', 1),
(6,  'Mavuika Suncrest', '1994-07-22', 'Female', 'Filipino', 'P1000009A', '2030-02-28', 0),
-- Booking 7 (3 pax)
(7,  'Layla',            '2000-12-19', 'Female', 'Filipino', 'P1000006A', '2029-05-22', 1),
(7,  'Childe Tartaglia', '1997-07-20', 'Male',   'Filipino', 'P1000010A', '2029-10-05', 0),
(7,  'Lynette Shadow',   '2000-02-02', 'Female', 'French',   'FR300001C', '2029-07-18', 0),
-- Booking 8 (2 pax - Completed, Review 1)
(8,  'Kaedehara Kazuha', '1997-10-29', 'Male',   'Japanese', 'JP200001B', '2029-06-30', 1),
(8,  'Tomo Windblade',   '1997-01-15', 'Male',   'Japanese', 'JP200003B', '2029-09-09', 0),
-- Booking 9 (2 pax - Completed, Review 2)
(9,  'Klee',             '2002-07-27', 'Female', 'Filipino', 'P1000003A', '2029-08-20', 1),
(9,  'Albedo Kreideprinz','1996-09-13','Male',   'Filipino', 'P1000008A', '2029-03-14', 0),
-- Booking 10 (2 pax - Completed, Review 3)
(10, 'Layla',            '2000-12-19', 'Female', 'Filipino', 'P1000006A', '2029-05-22', 1),
(10, 'Collei Forest',    '2001-05-08', 'Female', 'Filipino', 'P1000011A', '2029-04-14', 0),
-- Booking 11 (2 pax - Rejected)
(11, 'Layla',            '2000-12-19', 'Female', 'Filipino', 'P1000006A', '2026-10-01', 1),
(11, 'Tighnari Watcher', '1996-12-29', 'Male',   'Filipino', 'P1000012A', '2028-12-31', 0),
-- Booking 12 (2 pax - Expired)
(12, 'Klee',             '2002-07-27', 'Female', 'Filipino', 'P1000003A', '2029-08-20', 1),
(12, 'Razor Wolf',       '2000-09-09', 'Male',   'Filipino', 'P1000013A', '2029-12-01', 0),
-- Booking 13 (2 pax - Cancelled)
(13, 'Kaedehara Kazuha', '1997-10-29', 'Male',   'Japanese', 'JP200001B', '2029-06-30', 1),
(13, 'Barbara Gunnhildr','2001-07-05', 'Female', 'Filipino', 'P1000014A', '2029-11-11', 0);

-- ----------------------------------------------------------------------------
-- 11. PAYMENT PROOFS (Rejected, Pending, and Verified examples)
-- ----------------------------------------------------------------------------
INSERT INTO `PAYMENT` (`InvoiceID`, `VerifiedBy`, `PaymentMethod`, `ReferenceNo`, `FilePath`, `SubmittedAt`, `VerificationStatus`, `VerifiedAt`, `AdminRemarks`) VALUES
(3,  1,    'GCash',         'GC-88120934', 'uploads/payments/proof_b3_rejected.jpg',  DATE_SUB(NOW(), INTERVAL 18 HOUR), 'Rejected', DATE_SUB(NOW(), INTERVAL 15 HOUR), 'Receipt image cropped; reference number and date not visible. Please re-upload full screenshot.'),
(5,  NULL, 'GCash',         'GC-99234112', 'uploads/payments/proof_b5_pending.png',   DATE_SUB(NOW(), INTERVAL 5 HOUR),  'Pending',  NULL, NULL),
(6,  1,    'Bank Transfer', 'BT-44512098', 'uploads/payments/proof_b6_verified.pdf',  DATE_SUB(NOW(), INTERVAL 4 DAY),   'Verified', DATE_SUB(NOW(), INTERVAL 4 DAY),  'Verified against bank transfer statement.'),
(7,  1,    'GCash',         'GC-77123045', 'uploads/payments/proof_b7_verified.jpg',  DATE_SUB(NOW(), INTERVAL 5 DAY),   'Verified', DATE_SUB(NOW(), INTERVAL 5 DAY),  'Amount and reference matched.'),
(8,  1,    'GCash',         'GC-55419082', 'uploads/payments/proof_b8_verified.png',  DATE_SUB(NOW(), INTERVAL 31 DAY),  'Verified', DATE_SUB(NOW(), INTERVAL 31 DAY), 'Verified.'),
(9,  1,    'Bank Transfer', 'BT-33190421', 'uploads/payments/proof_b9_verified.pdf',  DATE_SUB(NOW(), INTERVAL 25 DAY),  'Verified', DATE_SUB(NOW(), INTERVAL 25 DAY), 'Verified.'),
(10, 1,    'GCash',         'GC-22871044', 'uploads/payments/proof_b10_verified.jpg', DATE_SUB(NOW(), INTERVAL 19 DAY),  'Verified', DATE_SUB(NOW(), INTERVAL 19 DAY), 'Verified.');

-- ----------------------------------------------------------------------------
-- 12. BOOKING STATUS HISTORY
-- ----------------------------------------------------------------------------
INSERT INTO `BOOKINGSTATUSHISTORY` (`BookingID`, `OldStatus`, `NewStatus`, `ChangedAt`, `ChangedBy`, `Remarks`) VALUES
(1,  NULL,                   'Pending',              DATE_SUB(NOW(), INTERVAL 6 HOUR),  2, 'Booking submitted by customer.'),
(2,  NULL,                   'Pending',              DATE_SUB(NOW(), INTERVAL 2 HOUR),  3, 'Booking submitted by customer.'),
(3,  NULL,                   'Pending',              DATE_SUB(NOW(), INTERVAL 2 DAY),   2, 'Booking submitted by customer.'),
(3,  'Pending',              'Awaiting Payment',     DATE_SUB(NOW(), INTERVAL 38 HOUR), 1, 'Approved; payment deadline set.'),
(3,  'Awaiting Payment',     'Payment Under Review', DATE_SUB(NOW(), INTERVAL 18 HOUR), 2, 'GCash proof uploaded.'),
(3,  'Payment Under Review', 'Awaiting Payment',     DATE_SUB(NOW(), INTERVAL 15 HOUR), 1, 'Receipt cropped; requested re-upload.'),
(4,  NULL,                   'Pending',              DATE_SUB(NOW(), INTERVAL 3 DAY),   4, 'Booking submitted by customer.'),
(4,  'Pending',              'Awaiting Payment',     DATE_SUB(NOW(), INTERVAL 52 HOUR), 1, 'Approved; payment deadline set.'),
(5,  NULL,                   'Pending',              DATE_SUB(NOW(), INTERVAL 4 DAY),   3, 'Booking submitted by customer.'),
(5,  'Pending',              'Awaiting Payment',     DATE_SUB(NOW(), INTERVAL 3 DAY),   1, 'Approved; payment deadline set.'),
(5,  'Awaiting Payment',     'Payment Under Review', DATE_SUB(NOW(), INTERVAL 5 HOUR),  3, 'GCash proof uploaded.'),
(6,  NULL,                   'Pending',              DATE_SUB(NOW(), INTERVAL 6 DAY),   2, 'Booking submitted by customer.'),
(6,  'Pending',              'Awaiting Payment',     DATE_SUB(NOW(), INTERVAL 5 DAY),   1, 'Approved.'),
(6,  'Awaiting Payment',     'Confirmed',            DATE_SUB(NOW(), INTERVAL 4 DAY),   1, 'Payment verified.'),
(7,  NULL,                   'Pending',              DATE_SUB(NOW(), INTERVAL 7 DAY),   4, 'Booking submitted by customer.'),
(7,  'Pending',              'Awaiting Payment',     DATE_SUB(NOW(), INTERVAL 6 DAY),   1, 'Approved.'),
(7,  'Awaiting Payment',     'Confirmed',            DATE_SUB(NOW(), INTERVAL 5 DAY),   1, 'Payment verified.'),
(8,  'Confirmed',            'Completed',            DATE_SUB(NOW(), INTERVAL 28 DAY),  1, 'Trip completed.'),
(9,  'Confirmed',            'Completed',            DATE_SUB(NOW(), INTERVAL 22 DAY),  1, 'Trip completed.'),
(10, 'Confirmed',            'Completed',            DATE_SUB(NOW(), INTERVAL 16 DAY),  1, 'Trip completed.'),
(11, 'Pending',              'Rejected',             DATE_SUB(NOW(), INTERVAL 4 DAY),   1, 'Passport expiry before return date.'),
(12, 'Awaiting Payment',     'Expired',              DATE_SUB(NOW(), INTERVAL 3 DAY),   1, 'Payment deadline passed.'),
(13, 'Awaiting Payment',     'Cancelled',            DATE_SUB(NOW(), INTERVAL 4 DAY),   1, 'Cancelled per customer request.');

-- ----------------------------------------------------------------------------
-- 13. INQUIRIES & REPLIES
-- ----------------------------------------------------------------------------
INSERT INTO `INQUIRY` (`InquiryID`, `UserID`, `InquiryReference`, `FullName`, `MobileNumber`, `EmailAddress`, `InquiryType`, `Message`, `InquiryDate`, `InquiryStatus`) VALUES
(1, NULL, 'INQ-2026-0001', 'Venti Bard',       '09175550101', 'venti@example.com',  'Package Inquiry', 'Do Mondstadt tours include stops around Cider Lake and Windrise?', DATE_SUB(NOW(), INTERVAL 3 DAY), 'Answered'),
(2, 2,    'INQ-2026-0002', 'Kaedehara Kazuha', '09171000002', 'kazuha@example.com', 'Payments',        'Can I upload a PDF bank transfer slip instead of a JPG screenshot?', DATE_SUB(NOW(), INTERVAL 8 HOUR), 'New');

INSERT INTO `INQUIRYREPLY` (`InquiryID`, `ReplyContent`, `SentAt`) VALUES
(1, 'Hi Venti! Yes, both Cider Lake and Windrise are included in our 3D/2N Mondstadt Tour Package.', DATE_SUB(NOW(), INTERVAL 2 DAY));

-- ----------------------------------------------------------------------------
-- 14. REVIEWS (Exact 3 pre-set reviews from about.html, shown by default)
-- ----------------------------------------------------------------------------
INSERT INTO `REVIEW` (`BookingID`, `Rating`, `ReviewMessage`, `ReviewDate`, `IsDisplayed`) VALUES
(8,  5, 'The gentle winds guided me to this agency, and their thoughtfully planned routes allowed me to wander without ever losing the poetry of the journey. Every destination offered a serene place to sit with my blade and listen to nature''s whispers, making for a truly harmonious voyage.', DATE_SUB(NOW(), INTERVAL 26 DAY), 1),
(9,  5, 'Paimon''s agency took Klee and Dodoco to the absolute best places, and we found so many shiny spots for fish blasting! The tour was so super organized that Master Jean didn''t even put me in solitary confinement afterwards, making it the most boom-tastic vacation ever!', DATE_SUB(NOW(), INTERVAL 20 DAY), 1),
(10, 4, 'I was so exhausted from writing my thesis that my sleepwalking self must have booked this trip, but the agency''s night-time stargazing itinerary was wonderfully quiet. For the first time in what feels like years, I didn''t have to stress about deadlines or planning.', DATE_SUB(NOW(), INTERVAL 14 DAY), 1);
