-- Covering prefix index for branch-scoped intake make/model suggestions (WP-3).
-- Safe to rerun on an existing RepairTrack database (MariaDB 10.4+ and MySQL 8.0+).
SET @schema_name = DATABASE();
DELIMITER $$
DROP PROCEDURE IF EXISTS migrate_intake_device_suggestion_index$$
CREATE PROCEDURE migrate_intake_device_suggestion_index()
BEGIN
  IF DATABASE() IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Select the RepairTrack database first.';
  END IF;

  -- Normalize any historical leading/trailing whitespace so prefix B-tree lookups stay exact.
  UPDATE ticket_devices
  SET make_snapshot = TRIM(make_snapshot)
  WHERE make_snapshot IS NOT NULL AND make_snapshot <> TRIM(make_snapshot);

  UPDATE ticket_devices
  SET model_snapshot = TRIM(model_snapshot)
  WHERE model_snapshot IS NOT NULL AND model_snapshot <> TRIM(model_snapshot);

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'ticket_devices'
      AND INDEX_NAME = 'idx_ticket_device_make_model'
  ) THEN
    ALTER TABLE ticket_devices
      ADD KEY idx_ticket_device_make_model (make_snapshot, model_snapshot, ticket_id);
  END IF;
END$$
CALL migrate_intake_device_suggestion_index()$$
DROP PROCEDURE migrate_intake_device_suggestion_index$$
DELIMITER ;
