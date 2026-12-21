-- Adds the optional featured-stops background image for custom nations. Run once.
ALTER TABLE `NATION` ADD COLUMN `StopsBgPath` VARCHAR(255) NULL DEFAULT NULL AFTER `PackagePhotoPath`;
