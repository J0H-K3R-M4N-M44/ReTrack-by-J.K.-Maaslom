-- Schema Rework Slice 1: schema_migrations ledger, drop unused legacy tables,
-- convert all TIMESTAMP columns to UTC DATETIME, and ensure explicit FK indexes.
-- Safe to rerun on existing RepairTrack databases (MariaDB 10.4+ and MySQL 8.0+).
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS schema_migrations (
  migration_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  migration_name VARCHAR(120) NOT NULL,
  checksum_sha256 CHAR(64) NOT NULL,
  applied_at DATETIME NOT NULL,
  applied_by VARCHAR(120) NOT NULL DEFAULT 'cli',
  PRIMARY KEY (migration_id),
  UNIQUE KEY uq_schema_migrations_name (migration_name),
  KEY idx_schema_migrations_applied (applied_at)
) ENGINE=InnoDB;

DROP TABLE IF EXISTS mock_notification_log;
DROP TABLE IF EXISTS ticket_correction_notes;

DELIMITER $$
DROP PROCEDURE IF EXISTS migrate_schema_hardening_v2$$
CREATE PROCEDURE migrate_schema_hardening_v2()
BEGIN
  DECLARE done INT DEFAULT 0;
  DECLARE v_table VARCHAR(64);
  DECLARE v_col VARCHAR(64);
  DECLARE v_nullable VARCHAR(3);
  DECLARE v_default TEXT;
  DECLARE v_extra VARCHAR(255);
  DECLARE v_fk_name VARCHAR(64);
  DECLARE v_cols_sql TEXT;
  DECLARE v_idx_name VARCHAR(64);
  DECLARE v_sql TEXT;

  DECLARE ts_cur CURSOR FOR
    SELECT TABLE_NAME, COLUMN_NAME, IS_NULLABLE, COLUMN_DEFAULT, EXTRA
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND DATA_TYPE = 'timestamp'
    ORDER BY TABLE_NAME, ORDINAL_POSITION;

  DECLARE fk_cur CURSOR FOR
    SELECT k.TABLE_NAME,
           k.CONSTRAINT_NAME,
           GROUP_CONCAT(CONCAT('`', k.COLUMN_NAME, '`') ORDER BY k.ORDINAL_POSITION SEPARATOR ', ') AS cols_sql
    FROM information_schema.KEY_COLUMN_USAGE k
    JOIN information_schema.TABLE_CONSTRAINTS tc
      ON tc.CONSTRAINT_SCHEMA = k.TABLE_SCHEMA
     AND tc.TABLE_NAME = k.TABLE_NAME
     AND tc.CONSTRAINT_NAME = k.CONSTRAINT_NAME
     AND tc.CONSTRAINT_TYPE = 'FOREIGN KEY'
    WHERE k.TABLE_SCHEMA = DATABASE()
      AND EXISTS (
        SELECT 1 FROM information_schema.STATISTICS s
        WHERE s.TABLE_SCHEMA = k.TABLE_SCHEMA
          AND s.TABLE_NAME = k.TABLE_NAME
          AND s.INDEX_NAME = k.CONSTRAINT_NAME
      )
    GROUP BY k.TABLE_NAME, k.CONSTRAINT_NAME
    ORDER BY k.TABLE_NAME, k.CONSTRAINT_NAME;

  DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;

  IF DATABASE() IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Select the RepairTrack database first.';
  END IF;

  -- Step 1: Convert every TIMESTAMP column to DATETIME (UTC-safe, Year-2038-proof).
  OPEN ts_cur;
  ts_loop: LOOP
    FETCH ts_cur INTO v_table, v_col, v_nullable, v_default, v_extra;
    IF done = 1 THEN
      LEAVE ts_loop;
    END IF;
    SET v_sql = CONCAT(
      'ALTER TABLE `', v_table, '` MODIFY COLUMN `', v_col, '` DATETIME ',
      IF(v_nullable = 'NO', 'NOT NULL', 'NULL'),
      IF(LOWER(COALESCE(v_default, '')) LIKE '%current_timestamp%', ' DEFAULT CURRENT_TIMESTAMP', ''),
      IF(LOWER(COALESCE(v_extra, '')) LIKE '%on update current_timestamp%', ' ON UPDATE CURRENT_TIMESTAMP', '')
    );
    SET @rt_ddl = v_sql;
    PREPARE rt_stmt FROM @rt_ddl;
    EXECUTE rt_stmt;
    DEALLOCATE PREPARE rt_stmt;
  END LOOP;
  CLOSE ts_cur;

  -- Step 2: Replace implicit InnoDB FK indexes (INDEX_NAME = CONSTRAINT_NAME) with explicit idx_<fk> keys.
  SET done = 0;
  OPEN fk_cur;
  fk_loop: LOOP
    FETCH fk_cur INTO v_table, v_fk_name, v_cols_sql;
    IF done = 1 THEN
      LEAVE fk_loop;
    END IF;
    SET v_idx_name = LEFT(CONCAT('idx_', v_fk_name), 64);
    IF NOT EXISTS (
      SELECT 1 FROM information_schema.STATISTICS
      WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = v_table
        AND INDEX_NAME = v_idx_name
    ) THEN
      SET @rt_ddl = CONCAT('ALTER TABLE `', v_table, '` ADD KEY `', v_idx_name, '` (', v_cols_sql, ')');
      PREPARE rt_stmt FROM @rt_ddl;
      EXECUTE rt_stmt;
      DEALLOCATE PREPARE rt_stmt;
    END IF;
    IF EXISTS (
      SELECT 1 FROM information_schema.STATISTICS
      WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = v_table
        AND INDEX_NAME = v_fk_name
    ) AND v_fk_name <> 'PRIMARY' AND v_fk_name <> v_idx_name THEN
      SET @rt_ddl = CONCAT('ALTER TABLE `', v_table, '` DROP INDEX `', v_fk_name, '`');
      PREPARE rt_stmt FROM @rt_ddl;
      EXECUTE rt_stmt;
      DEALLOCATE PREPARE rt_stmt;
    END IF;
  END LOOP;
  CLOSE fk_cur;
END$$
CALL migrate_schema_hardening_v2()$$
DROP PROCEDURE migrate_schema_hardening_v2$$
DELIMITER ;
