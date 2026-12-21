-- Adds template-driven nation pages. Run once on an existing database (schema.sql already includes this for fresh installs).
ALTER TABLE `NATION`
  ADD COLUMN `Slug`             VARCHAR(60)  NULL DEFAULT NULL AFTER `ImagePath`,
  ADD COLUMN `Tagline`          VARCHAR(150) NULL DEFAULT NULL AFTER `Slug`,
  ADD COLUMN `ThemeColor`       CHAR(7)      NULL DEFAULT NULL AFTER `Tagline`,
  ADD COLUMN `HeroImagePath`    VARCHAR(255) NULL DEFAULT NULL AFTER `ThemeColor`,
  ADD COLUMN `ElementIconPath`  VARCHAR(255) NULL DEFAULT NULL AFTER `HeroImagePath`,
  ADD COLUMN `EmblemPath`       VARCHAR(255) NULL DEFAULT NULL AFTER `ElementIconPath`,
  ADD COLUMN `PackagePhotoPath` VARCHAR(255) NULL DEFAULT NULL AFTER `EmblemPath`,
  ADD COLUMN `StopImages`       TEXT         NULL DEFAULT NULL AFTER `PackagePhotoPath`,
  ADD UNIQUE KEY `uk_nation_slug` (`Slug`);
