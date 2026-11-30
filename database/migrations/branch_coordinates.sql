-- Optional map coordinates for repair-shop branches.
-- Safe to rerun on an existing RepairTrack database.
SET @schema_name = DATABASE();
DELIMITER $$
DROP PROCEDURE IF EXISTS migrate_branch_coordinates$$
CREATE PROCEDURE migrate_branch_coordinates()
BEGIN
  IF DATABASE() IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Select the RepairTrack database first.';
  END IF;
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'branches' AND COLUMN_NAME = 'latitude'
  ) THEN
    ALTER TABLE branches ADD COLUMN latitude DECIMAL(10,7) NULL AFTER email;
  END IF;
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'branches' AND COLUMN_NAME = 'longitude'
  ) THEN
    ALTER TABLE branches ADD COLUMN longitude DECIMAL(10,7) NULL AFTER latitude;
  END IF;
END$$
CALL migrate_branch_coordinates()$$
DROP PROCEDURE migrate_branch_coordinates$$
DELIMITER ;
