-- ============================================================================
-- Celestia Travels and Tours — Database Schema (Tranche 4)
-- Target: MySQL 8.0+ / MariaDB 10.4+ (Laragon)
-- Engine: InnoDB | Charset: utf8mb4_unicode_ci
-- Authoritative spec: Workflow (Tranche 4) & CelestiaFinal ERD
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+08:00';
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `CANCELLATIONREQUEST`;
DROP TABLE IF EXISTS `REVIEW`;
DROP TABLE IF EXISTS `BOOKINGSTATUSHISTORY`;
DROP TABLE IF EXISTS `PASSENGER`;
DROP TABLE IF EXISTS `PAYMENT`;
DROP TABLE IF EXISTS `INVOICELINEITEM`;
DROP TABLE IF EXISTS `INVOICE`;
DROP TABLE IF EXISTS `BOOKING`;
DROP TABLE IF EXISTS `INQUIRYREPLY`;
DROP TABLE IF EXISTS `INQUIRY`;
DROP TABLE IF EXISTS `DEPARTURE`;
DROP TABLE IF EXISTS `ITINERARYITEM`;
DROP TABLE IF EXISTS `TOURPACKAGE`;
DROP TABLE IF EXISTS `FAQ`;
DROP TABLE IF EXISTS `NATION`;
DROP TABLE IF EXISTS `USER`;

-- ----------------------------------------------------------------------------
-- 1. USER (Customers & single seeded Director)
-- ----------------------------------------------------------------------------
CREATE TABLE `USER` (
  `UserID`       INT          NOT NULL AUTO_INCREMENT,
  `FullName`     VARCHAR(100) NOT NULL,
  `Email`        VARCHAR(100) NOT NULL,
  `MobileNumber` VARCHAR(20)  NOT NULL,
  `PasswordHash` VARCHAR(255) NOT NULL,
  `Role`         ENUM('Customer', 'Director') NOT NULL DEFAULT 'Customer',
  `CreatedAt`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `LastLogin`    DATETIME     NULL DEFAULT NULL,
  PRIMARY KEY (`UserID`),
  UNIQUE KEY `uk_user_email` (`Email`),
  KEY `idx_user_role` (`Role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. NATION (All 7 nations of Teyvat)
-- ----------------------------------------------------------------------------
CREATE TABLE `NATION` (
  `NationID`    INT          NOT NULL AUTO_INCREMENT,
  `NationName`  VARCHAR(60)  NOT NULL,
  `Description` TEXT         NOT NULL,
  `ImagePath`   VARCHAR(255) NOT NULL,
  `Slug`             VARCHAR(60)  NULL DEFAULT NULL,
  `Tagline`          VARCHAR(150) NULL DEFAULT NULL,
  `ThemeColor`       CHAR(7)      NULL DEFAULT NULL,
  `HeroImagePath`    VARCHAR(255) NULL DEFAULT NULL,
  `ElementIconPath`  VARCHAR(255) NULL DEFAULT NULL,
  `EmblemPath`       VARCHAR(255) NULL DEFAULT NULL,
  `PackagePhotoPath` VARCHAR(255) NULL DEFAULT NULL,
  `StopsBgPath`      VARCHAR(255) NULL DEFAULT NULL,
  `StopImages`       TEXT         NULL DEFAULT NULL,
  PRIMARY KEY (`NationID`),
  UNIQUE KEY `uk_nation_name` (`NationName`),
  UNIQUE KEY `uk_nation_slug` (`Slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. FAQ (Homepage FAQs, manageable by Director)
-- ----------------------------------------------------------------------------
CREATE TABLE `FAQ` (
  `FaqID`       INT          NOT NULL AUTO_INCREMENT,
  `Question`    VARCHAR(255) NOT NULL,
  `Answer`      TEXT         NOT NULL,
  `SortOrder`   INT          NOT NULL DEFAULT 0,
  `IsPublished` TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`FaqID`),
  KEY `idx_faq_published_order` (`IsPublished`, `SortOrder`),
  CONSTRAINT `chk_faq_sort_order` CHECK (`SortOrder` >= 0),
  CONSTRAINT `chk_faq_published`  CHECK (`IsPublished` IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. TOURPACKAGE (1+ packages per nation; deactivate if bookings exist)
-- ----------------------------------------------------------------------------
CREATE TABLE `TOURPACKAGE` (
  `PackageID`      INT            NOT NULL AUTO_INCREMENT,
  `NationID`       INT            NOT NULL,
  `PackageName`    VARCHAR(120)   NOT NULL,
  `Description`    TEXT           NOT NULL,
  `Inclusions`     TEXT           NOT NULL,
  `Exclusions`     TEXT           NULL,
  `PricePerPerson` DECIMAL(10, 2) NOT NULL,
  `DurationDays`   INT            NOT NULL,
  `ImagePath`      VARCHAR(255)   NOT NULL,
  `IsActive`       TINYINT(1)     NOT NULL DEFAULT 1,
  PRIMARY KEY (`PackageID`),
  UNIQUE KEY `uk_package_nation_name` (`NationID`, `PackageName`),
  KEY `idx_package_nation` (`NationID`),
  KEY `idx_package_catalog` (`IsActive`, `PricePerPerson`, `DurationDays`),
  CONSTRAINT `fk_package_nation`
    FOREIGN KEY (`NationID`) REFERENCES `NATION` (`NationID`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_package_price`    CHECK (`PricePerPerson` > 0),
  CONSTRAINT `chk_package_duration` CHECK (`DurationDays` >= 1),
  CONSTRAINT `chk_package_active`   CHECK (`IsActive` IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. ITINERARYITEM (Day-by-day stops per package)
-- ----------------------------------------------------------------------------
CREATE TABLE `ITINERARYITEM` (
  `ItineraryItemID`     INT          NOT NULL AUTO_INCREMENT,
  `PackageID`           INT          NOT NULL,
  `DayNumber`           INT          NOT NULL,
  `Destination`         VARCHAR(120) NOT NULL,
  `ActivityDescription` TEXT         NOT NULL,
  PRIMARY KEY (`ItineraryItemID`),
  UNIQUE KEY `uk_itinerary_package_day` (`PackageID`, `DayNumber`),
  CONSTRAINT `fk_itinerary_package`
    FOREIGN KEY (`PackageID`) REFERENCES `TOURPACKAGE` (`PackageID`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `chk_itinerary_day` CHECK (`DayNumber` >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. DEPARTURE (Slot inventory; non-overlapping across ALL packages)
--    ON DELETE CASCADE on PackageID allows deleting an unused package + its
--    empty departures, while BOOKING.DepartureID ON DELETE RESTRICT blocks
--    deleting any departure/package that already has bookings.
-- ----------------------------------------------------------------------------
CREATE TABLE `DEPARTURE` (
  `DepartureID`     INT  NOT NULL AUTO_INCREMENT,
  `PackageID`       INT  NOT NULL,
  `TravelDate`      DATE NOT NULL,
  `EndDate`         DATE NOT NULL,
  `Capacity`        INT  NOT NULL,
  `DepartureStatus` ENUM('Open', 'Closed', 'Completed') NOT NULL DEFAULT 'Open',
  PRIMARY KEY (`DepartureID`),
  UNIQUE KEY `uk_departure_travel_date` (`TravelDate`),
  KEY `idx_departure_package_date` (`PackageID`, `TravelDate`),
  KEY `idx_departure_status_dates` (`DepartureStatus`, `TravelDate`, `EndDate`),
  CONSTRAINT `fk_departure_package`
    FOREIGN KEY (`PackageID`) REFERENCES `TOURPACKAGE` (`PackageID`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `chk_departure_capacity` CHECK (`Capacity` >= 1),
  CONSTRAINT `chk_departure_dates`    CHECK (`EndDate` >= `TravelDate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. INQUIRY (Guest or Customer inquiries)
-- ----------------------------------------------------------------------------
CREATE TABLE `INQUIRY` (
  `InquiryID`        INT          NOT NULL AUTO_INCREMENT,
  `UserID`           INT          NULL DEFAULT NULL,
  `InquiryReference` VARCHAR(25)  NOT NULL,
  `FullName`         VARCHAR(100) NOT NULL,
  `MobileNumber`     VARCHAR(20)  NOT NULL,
  `EmailAddress`     VARCHAR(100) NOT NULL,
  `InquiryType`      VARCHAR(50)  NOT NULL,
  `Message`          TEXT         NOT NULL,
  `InquiryDate`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `InquiryStatus`    ENUM('New', 'Answered', 'Closed') NOT NULL DEFAULT 'New',
  PRIMARY KEY (`InquiryID`),
  UNIQUE KEY `uk_inquiry_reference` (`InquiryReference`),
  KEY `idx_inquiry_user` (`UserID`),
  KEY `idx_inquiry_status_date` (`InquiryStatus`, `InquiryDate`),
  CONSTRAINT `fk_inquiry_user`
    FOREIGN KEY (`UserID`) REFERENCES `USER` (`UserID`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `chk_inquiry_type`
    CHECK (`InquiryType` IN ('Package Inquiry', 'Booking Concern', 'Payments', 'General Inquiry'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. INQUIRYREPLY (Director replies to inquiries)
-- ----------------------------------------------------------------------------
CREATE TABLE `INQUIRYREPLY` (
  `ReplyID`      INT      NOT NULL AUTO_INCREMENT,
  `InquiryID`    INT      NOT NULL,
  `ReplyContent` TEXT     NOT NULL,
  `SentAt`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ReplyID`),
  KEY `idx_reply_inquiry` (`InquiryID`, `SentAt`),
  CONSTRAINT `fk_reply_inquiry`
    FOREIGN KEY (`InquiryID`) REFERENCES `INQUIRY` (`InquiryID`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. BOOKING (Owned by User; slots held from Awaiting Payment onward)
-- ----------------------------------------------------------------------------
CREATE TABLE `BOOKING` (
  `BookingID`        INT         NOT NULL AUTO_INCREMENT,
  `UserID`           INT         NOT NULL,
  `DepartureID`      INT         NOT NULL,
  `BookingReference` VARCHAR(20) NOT NULL,
  `SpecialRequests`  TEXT        NULL,
  `BookingStatus`    ENUM(
                       'Pending',
                       'Awaiting Payment',
                       'Payment Under Review',
                       'Confirmed',
                       'Completed',
                       'Rejected',
                       'Expired',
                       'Cancelled'
                     ) NOT NULL DEFAULT 'Pending',
  `RejectionReason`  TEXT        NULL,
  `ReviewedAt`       DATETIME    NULL DEFAULT NULL,
  `CompletedAt`      DATETIME    NULL DEFAULT NULL,
  `CreatedAt`        DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`BookingID`),
  UNIQUE KEY `uk_booking_reference` (`BookingReference`),
  KEY `idx_booking_user_created`     (`UserID`, `CreatedAt`),
  KEY `idx_booking_departure_status` (`DepartureID`, `BookingStatus`),
  KEY `idx_booking_status_created`   (`BookingStatus`, `CreatedAt`),
  CONSTRAINT `fk_booking_user`
    FOREIGN KEY (`UserID`) REFERENCES `USER` (`UserID`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_booking_departure`
    FOREIGN KEY (`DepartureID`) REFERENCES `DEPARTURE` (`DepartureID`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. INVOICE (1:1 with Booking; tracks status, deadline, and refunds)
-- ----------------------------------------------------------------------------
CREATE TABLE `INVOICE` (
  `InvoiceID`        INT            NOT NULL AUTO_INCREMENT,
  `BookingID`        INT            NOT NULL,
  `InvoiceReference` VARCHAR(25)    NOT NULL,
  `InvoiceStatus`    ENUM('Draft', 'Unpaid', 'Paid', 'Void') NOT NULL DEFAULT 'Draft',
  `TotalAmount`      DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `IssuedDate`       DATE           NOT NULL,
  `DueDate`          DATETIME       NULL DEFAULT NULL,
  `PaidAt`           DATETIME       NULL DEFAULT NULL,
  `RefundAmount`     DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `RefundStatus`     ENUM('None', 'Pending', 'Refunded') NOT NULL DEFAULT 'None',
  PRIMARY KEY (`InvoiceID`),
  UNIQUE KEY `uk_invoice_booking`   (`BookingID`),
  UNIQUE KEY `uk_invoice_reference` (`InvoiceReference`),
  KEY `idx_invoice_status_due` (`InvoiceStatus`, `DueDate`),
  CONSTRAINT `fk_invoice_booking`
    FOREIGN KEY (`BookingID`) REFERENCES `BOOKING` (`BookingID`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_invoice_total`  CHECK (`TotalAmount` >= 0),
  CONSTRAINT `chk_invoice_refund` CHECK (`RefundAmount` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. INVOICELINEITEM (Locked unit price at booking time)
-- ----------------------------------------------------------------------------
CREATE TABLE `INVOICELINEITEM` (
  `LineItemID`  INT            NOT NULL AUTO_INCREMENT,
  `InvoiceID`   INT            NOT NULL,
  `Description` VARCHAR(255)   NOT NULL,
  `Quantity`    INT            NOT NULL,
  `UnitPrice`   DECIMAL(10, 2) NOT NULL,
  `Amount`      DECIMAL(10, 2) NOT NULL,
  PRIMARY KEY (`LineItemID`),
  KEY `idx_lineitem_invoice` (`InvoiceID`),
  CONSTRAINT `fk_lineitem_invoice`
    FOREIGN KEY (`InvoiceID`) REFERENCES `INVOICE` (`InvoiceID`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `chk_lineitem_qty`    CHECK (`Quantity` >= 1),
  CONSTRAINT `chk_lineitem_unit`   CHECK (`UnitPrice` >= 0),
  CONSTRAINT `chk_lineitem_amount` CHECK (`Amount` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. PAYMENT (Proof uploads checked against an invoice)
-- ----------------------------------------------------------------------------
CREATE TABLE `PAYMENT` (
  `PaymentID`          INT          NOT NULL AUTO_INCREMENT,
  `InvoiceID`          INT          NOT NULL,
  `VerifiedBy`         INT          NULL DEFAULT NULL,
  `PaymentMethod`      ENUM('GCash', 'Bank Transfer') NOT NULL,
  `ReferenceNo`        VARCHAR(60)  NULL,
  `FilePath`           VARCHAR(255) NOT NULL,
  `SubmittedAt`        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `VerificationStatus` ENUM('Pending', 'Verified', 'Rejected') NOT NULL DEFAULT 'Pending',
  `VerifiedAt`         DATETIME     NULL DEFAULT NULL,
  `AdminRemarks`       TEXT         NULL,
  PRIMARY KEY (`PaymentID`),
  KEY `idx_payment_invoice_status` (`InvoiceID`, `VerificationStatus`),
  KEY `idx_payment_verifier` (`VerifiedBy`),
  CONSTRAINT `fk_payment_invoice`
    FOREIGN KEY (`InvoiceID`) REFERENCES `INVOICE` (`InvoiceID`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_payment_verifier`
    FOREIGN KEY (`VerifiedBy`) REFERENCES `USER` (`UserID`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. PASSENGER (Manifest: 1 row per traveler; 1 slot per passenger)
-- ----------------------------------------------------------------------------
CREATE TABLE `PASSENGER` (
  `PassengerID`    INT          NOT NULL AUTO_INCREMENT,
  `BookingID`      INT          NOT NULL,
  `FullName`       VARCHAR(100) NOT NULL,
  `BirthDate`      DATE         NOT NULL,
  `Sex`            ENUM('Male', 'Female', 'Other') NOT NULL,
  `Nationality`    VARCHAR(60)  NOT NULL,
  `PassportNumber` VARCHAR(30)  NOT NULL,
  `PassportExpiry` DATE         NOT NULL,
  `IsLead`         TINYINT(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (`PassengerID`),
  KEY `idx_passenger_booking` (`BookingID`, `IsLead`),
  CONSTRAINT `fk_passenger_booking`
    FOREIGN KEY (`BookingID`) REFERENCES `BOOKING` (`BookingID`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `chk_passenger_lead` CHECK (`IsLead` IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 14. BOOKINGSTATUSHISTORY (Audit trail for status transitions)
-- ----------------------------------------------------------------------------
CREATE TABLE `BOOKINGSTATUSHISTORY` (
  `HistoryID` INT         NOT NULL AUTO_INCREMENT,
  `BookingID` INT         NOT NULL,
  `OldStatus` VARCHAR(30) NULL,
  `NewStatus` VARCHAR(30) NOT NULL,
  `ChangedAt` DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ChangedBy` INT         NULL DEFAULT NULL,
  `Remarks`   TEXT        NULL,
  PRIMARY KEY (`HistoryID`),
  KEY `idx_history_booking` (`BookingID`, `ChangedAt`),
  KEY `idx_history_actor`   (`ChangedBy`),
  CONSTRAINT `fk_history_booking`
    FOREIGN KEY (`BookingID`) REFERENCES `BOOKING` (`BookingID`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_history_actor`
    FOREIGN KEY (`ChangedBy`) REFERENCES `USER` (`UserID`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 15. REVIEW (Post-completion customer reviews, hidden by default)
-- ----------------------------------------------------------------------------
CREATE TABLE `REVIEW` (
  `ReviewID`      INT      NOT NULL AUTO_INCREMENT,
  `BookingID`     INT      NOT NULL,
  `Rating`        INT      NOT NULL,
  `ReviewMessage` TEXT     NOT NULL,
  `ReviewDate`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `IsDisplayed`   TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`ReviewID`),
  UNIQUE KEY `uk_review_booking` (`BookingID`),
  KEY `idx_review_displayed` (`IsDisplayed`, `ReviewDate`),
  CONSTRAINT `fk_review_booking`
    FOREIGN KEY (`BookingID`) REFERENCES `BOOKING` (`BookingID`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_review_rating`    CHECK (`Rating` BETWEEN 1 AND 5),
  CONSTRAINT `chk_review_displayed` CHECK (`IsDisplayed` IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 16. CANCELLATIONREQUEST (Optional customer cancellation requests)
-- ----------------------------------------------------------------------------
CREATE TABLE `CANCELLATIONREQUEST` (
  `CancellationID`     INT      NOT NULL AUTO_INCREMENT,
  `BookingID`          INT      NOT NULL,
  `RequestDate`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `CancellationReason` TEXT     NOT NULL,
  `CancellationStatus` ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
  `ReviewedAt`         DATETIME NULL DEFAULT NULL,
  `DirectorRemarks`    TEXT     NULL,
  PRIMARY KEY (`CancellationID`),
  KEY `idx_cancellation_booking_status` (`BookingID`, `CancellationStatus`),
  CONSTRAINT `fk_cancellation_booking`
    FOREIGN KEY (`BookingID`) REFERENCES `BOOKING` (`BookingID`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
