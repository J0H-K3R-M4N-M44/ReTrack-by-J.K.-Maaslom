-- Intentionally invalid writes: all row changes are rolled back.
-- Must run separately, after setup and seed, in a disposable demo database.
USE repairtrack_demo;
SET @previous_sql_mode = @@SESSION.sql_mode;
SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION';
DROP PROCEDURE IF EXISTS test_demo_constraints;
DELIMITER //
CREATE PROCEDURE test_demo_constraints()
BEGIN
  DECLARE error_number INT DEFAULT 0;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SET SESSION sql_mode = @previous_sql_mode;
    RESIGNAL;
  END;
  IF DATABASE() <> 'repairtrack_demo' OR @@FOREIGN_KEY_CHECKS <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Use repairtrack_demo with foreign key checks enabled.';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM users WHERE user_id=1 AND email='admin@example.test') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Seed the demo database before testing constraints.';
  END IF;
  START TRANSACTION;

  -- Expected rejection: duplicate branch code.
  SAVEPOINT invalid_write;
  SET error_number = 0;
  BEGIN
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION, SQLWARNING
      GET DIAGNOSTICS CONDITION 1 error_number = MYSQL_ERRNO;
    INSERT INTO branches (branch_code,branch_name) VALUES ('DEMO-1','Invalid duplicate');
  END;
  ROLLBACK TO SAVEPOINT invalid_write;
  IF error_number NOT IN (1062) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'FAIL: duplicate branch code was not rejected as expected.';
  END IF;
  SELECT 'duplicate branch code' AS test_name, 'PASS' AS result, error_number AS expected_error;

  -- Expected rejection: orphan customer contact.
  SAVEPOINT invalid_write;
  SET error_number = 0;
  BEGIN
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION, SQLWARNING
      GET DIAGNOSTICS CONDITION 1 error_number = MYSQL_ERRNO;
    INSERT INTO customer_contacts (customer_id,contact_type,contact_value,normalized_value) VALUES (999999,'EMAIL','invalid@example.test','invalid@example.test');
  END;
  ROLLBACK TO SAVEPOINT invalid_write;
  IF error_number NOT IN (1452) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'FAIL: orphan customer contact was not rejected as expected.';
  END IF;
  SELECT 'orphan customer contact' AS test_name, 'PASS' AS result, error_number AS expected_error;

  -- Expected rejection: negative stock.
  SAVEPOINT invalid_write;
  SET error_number = 0;
  BEGIN
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION, SQLWARNING
      GET DIAGNOSTICS CONDITION 1 error_number = MYSQL_ERRNO;
    UPDATE branch_inventory SET quantity_on_hand=-1 WHERE branch_id=1 AND part_id=1;
  END;
  ROLLBACK TO SAVEPOINT invalid_write;
  IF error_number NOT IN (3819, 4025) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'FAIL: negative stock was not rejected as expected.';
  END IF;
  SELECT 'negative stock' AS test_name, 'PASS' AS result, error_number AS expected_error;

  -- Expected rejection: zero quote quantity.
  SAVEPOINT invalid_write;
  SET error_number = 0;
  BEGIN
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION, SQLWARNING
      GET DIAGNOSTICS CONDITION 1 error_number = MYSQL_ERRNO;
    UPDATE repair_quote_items SET quantity=0 WHERE quote_item_id=1;
  END;
  ROLLBACK TO SAVEPOINT invalid_write;
  IF error_number NOT IN (3819, 4025) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'FAIL: zero quote quantity was not rejected as expected.';
  END IF;
  SELECT 'zero quote quantity' AS test_name, 'PASS' AS result, error_number AS expected_error;

  -- Expected rejection: incomplete issued ticket.
  SAVEPOINT invalid_write;
  SET error_number = 0;
  BEGIN
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION, SQLWARNING
      GET DIAGNOSTICS CONDITION 1 error_number = MYSQL_ERRNO;
    INSERT INTO repair_tickets (record_stage,intake_branch_id,accepted_by_user_id,arrival_method) VALUES ('ISSUED',1,3,'WALK_IN');
  END;
  ROLLBACK TO SAVEPOINT invalid_write;
  IF error_number NOT IN (3819, 4025) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'FAIL: incomplete issued ticket was not rejected as expected.';
  END IF;
  SELECT 'incomplete issued ticket' AS test_name, 'PASS' AS result, error_number AS expected_error;

  -- Expected rejection: same-branch transfer.
  SAVEPOINT invalid_write;
  SET error_number = 0;
  BEGIN
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION, SQLWARNING
      GET DIAGNOSTICS CONDITION 1 error_number = MYSQL_ERRNO;
    INSERT INTO device_transfers (transfer_code,from_branch_id,to_branch_id,initiated_by_user_id,dispatched_at) VALUES ('DEMO-INVALID-TRANSFER',1,1,2,UTC_TIMESTAMP());
  END;
  ROLLBACK TO SAVEPOINT invalid_write;
  IF error_number NOT IN (3819, 4025) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'FAIL: same-branch transfer was not rejected as expected.';
  END IF;
  SELECT 'same-branch transfer' AS test_name, 'PASS' AS result, error_number AS expected_error;

  -- Expected rejection: accepted acknowledgment without signature.
  SAVEPOINT invalid_write;
  SET error_number = 0;
  BEGIN
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION, SQLWARNING
      GET DIAGNOSTICS CONDITION 1 error_number = MYSQL_ERRNO;
    INSERT INTO ticket_device_acknowledgments (ticket_device_id,customer_name_at_signing,policy_version,accepted,recorded_at) VALUES (1,'Invalid demo','INVALID-TEST',1,UTC_TIMESTAMP());
  END;
  ROLLBACK TO SAVEPOINT invalid_write;
  IF error_number NOT IN (3819, 4025) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'FAIL: accepted acknowledgment without signature was not rejected as expected.';
  END IF;
  SELECT 'accepted acknowledgment without signature' AS test_name, 'PASS' AS result, error_number AS expected_error;

  -- Expected rejection: invalid role enum.
  SAVEPOINT invalid_write;
  SET error_number = 0;
  BEGIN
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION, SQLWARNING
      GET DIAGNOSTICS CONDITION 1 error_number = MYSQL_ERRNO;
    UPDATE users SET role='NOT_A_ROLE' WHERE user_id=2;
  END;
  ROLLBACK TO SAVEPOINT invalid_write;
  IF error_number NOT IN (1265, 1406) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'FAIL: invalid role enum was not rejected as expected.';
  END IF;
  SELECT 'invalid role enum' AS test_name, 'PASS' AS result, error_number AS expected_error;

  -- Expected rejection: required name missing.
  SAVEPOINT invalid_write;
  SET error_number = 0;
  BEGIN
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION, SQLWARNING
      GET DIAGNOSTICS CONDITION 1 error_number = MYSQL_ERRNO;
    INSERT INTO customers (full_name,normalized_name) VALUES (NULL,'invalid');
  END;
  ROLLBACK TO SAVEPOINT invalid_write;
  IF error_number NOT IN (1048) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'FAIL: required name missing was not rejected as expected.';
  END IF;
  SELECT 'required name missing' AS test_name, 'PASS' AS result, error_number AS expected_error;


  -- Expected rejection: negative repair part request.
  SAVEPOINT invalid_write;
  SET error_number = 0;
  BEGIN
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION, SQLWARNING
      GET DIAGNOSTICS CONDITION 1 error_number = MYSQL_ERRNO;
    INSERT INTO repair_part_requests (ticket_device_id,branch_id,part_description,quantity,reason,requested_by_user_id) VALUES (2,1,'Invalid part',-1,'Negative quantity',2);
  END;
  ROLLBACK TO SAVEPOINT invalid_write;
  IF error_number NOT IN (3819, 4025) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'FAIL: negative repair part request was not rejected as expected.';
  END IF;
  SELECT 'negative repair part request' AS test_name, 'PASS' AS result, error_number AS expected_error;

  -- Expected rejection: zero stock reservation.
  SAVEPOINT invalid_write;
  SET error_number = 0;
  BEGIN
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION, SQLWARNING
      GET DIAGNOSTICS CONDITION 1 error_number = MYSQL_ERRNO;
    INSERT INTO stock_reservations (quote_item_id,branch_id,part_id,quantity,reserved_by) VALUES (2,1,1,0,2);
  END;
  ROLLBACK TO SAVEPOINT invalid_write;
  IF error_number NOT IN (3819, 4025) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'FAIL: zero stock reservation was not rejected as expected.';
  END IF;
  SELECT 'zero stock reservation' AS test_name, 'PASS' AS result, error_number AS expected_error;

  -- Expected rejection: negative stocktake opening balance.
  SAVEPOINT invalid_write;
  SET error_number = 0;
  BEGIN
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION, SQLWARNING
      GET DIAGNOSTICS CONDITION 1 error_number = MYSQL_ERRNO;
    UPDATE inventory_stocktake_lines SET opening_on_hand=-1 WHERE stocktake_id=1 AND part_id=1;
  END;
  ROLLBACK TO SAVEPOINT invalid_write;
  IF error_number NOT IN (3819, 4025) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'FAIL: negative stocktake opening balance was not rejected as expected.';
  END IF;
  SELECT 'negative stocktake opening balance' AS test_name, 'PASS' AS result, error_number AS expected_error;

  -- Expected rejection: stocktake signed without reviewer.
  SAVEPOINT invalid_write;
  SET error_number = 0;
  BEGIN
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION, SQLWARNING
      GET DIAGNOSTICS CONDITION 1 error_number = MYSQL_ERRNO;
    UPDATE inventory_stocktakes SET status='SIGNED_OFF' WHERE stocktake_id=1;
  END;
  ROLLBACK TO SAVEPOINT invalid_write;
  IF error_number NOT IN (3819, 4025) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'FAIL: stocktake signed without reviewer was not rejected as expected.';
  END IF;
  SELECT 'stocktake signed without reviewer' AS test_name, 'PASS' AS result, error_number AS expected_error;

  -- Expected rejection: quarantine release without movement.
  SAVEPOINT invalid_write;
  SET error_number = 0;
  BEGIN
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION, SQLWARNING
      GET DIAGNOSTICS CONDITION 1 error_number = MYSQL_ERRNO;
    UPDATE stock_quarantines
       SET disposition_decision='RELEASE',
           release_movement_id=NULL,
           disposition_approved_by_user_id=2,
           disposition_reason='Invalid release',
           disposition_approved_at=UTC_TIMESTAMP()
     WHERE quarantine_id=1;
  END;
  ROLLBACK TO SAVEPOINT invalid_write;
  IF error_number NOT IN (3819, 4025) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'FAIL: quarantine release without movement was not rejected as expected.';
  END IF;
  SELECT 'quarantine release without movement' AS test_name, 'PASS' AS result, error_number AS expected_error;

  -- Expected rejection: failed delivery attempt with cash.
  SAVEPOINT invalid_write;
  SET error_number = 0;
  BEGIN
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION, SQLWARNING
      GET DIAGNOSTICS CONDITION 1 error_number = MYSQL_ERRNO;
    INSERT INTO delivery_attempts (delivery_run_id,attempt_no,outcome,note,condition_confirmed,cash_received,recorded_by_user_id,attempted_at) VALUES (1,99,'CUSTOMER_UNAVAILABLE','Invalid cash on failed attempt',0,100,5,UTC_TIMESTAMP());
  END;
  ROLLBACK TO SAVEPOINT invalid_write;
  IF error_number NOT IN (3819, 4025) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'FAIL: failed delivery attempt with cash was not rejected as expected.';
  END IF;
  SELECT 'failed delivery attempt with cash' AS test_name, 'PASS' AS result, error_number AS expected_error;

  -- Expected rejection: zero-value payment.
  SAVEPOINT invalid_write;
  SET error_number = 0;
  BEGIN
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION, SQLWARNING
      GET DIAGNOSTICS CONDITION 1 error_number = MYSQL_ERRNO;
    INSERT INTO repair_bill_payments (bill_id,payment_method,amount,request_key,received_by_user_id,received_at) VALUES (1,'COUNTER_CASH',0,REPEAT('g',64),2,UTC_TIMESTAMP());
  END;
  ROLLBACK TO SAVEPOINT invalid_write;
  IF error_number NOT IN (3819, 4025) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'FAIL: zero-value payment was not rejected as expected.';
  END IF;
  SELECT 'zero-value payment' AS test_name, 'PASS' AS result, error_number AS expected_error;

  -- Expected rejection: void request with amount.
  SAVEPOINT invalid_write;
  SET error_number = 0;
  BEGIN
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION, SQLWARNING
      GET DIAGNOSTICS CONDITION 1 error_number = MYSQL_ERRNO;
    INSERT INTO repair_bill_exception_requests (bill_id,branch_id,action_type,requested_amount,reason,bill_version_hash,request_key,requested_by_user_id,requested_at) VALUES (1,1,'VOID',100,'Invalid void amount',REPEAT('h',64),REPEAT('i',64),2,UTC_TIMESTAMP());
  END;
  ROLLBACK TO SAVEPOINT invalid_write;
  IF error_number NOT IN (3819, 4025) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'FAIL: void request with amount was not rejected as expected.';
  END IF;
  SELECT 'void request with amount' AS test_name, 'PASS' AS result, error_number AS expected_error;

  -- Expected rejection: zero acquisition cost.
  SAVEPOINT invalid_write;
  SET error_number = 0;
  BEGIN
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION, SQLWARNING
      GET DIAGNOSTICS CONDITION 1 error_number = MYSQL_ERRNO;
    INSERT INTO part_acquisition_cost_records (branch_id,part_id,unit_cost_php,source_type,supplier_name,document_reference,document_date,explanation,prepared_by_user_id,prepared_at) VALUES (1,1,0,'SUPPLIER_INVOICE','Demo Supplier','INVALID-COST',CURDATE(),'Invalid zero cost',2,UTC_TIMESTAMP());
  END;
  ROLLBACK TO SAVEPOINT invalid_write;
  IF error_number NOT IN (3819, 4025) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'FAIL: zero acquisition cost was not rejected as expected.';
  END IF;
  SELECT 'zero acquisition cost' AS test_name, 'PASS' AS result, error_number AS expected_error;

  -- Expected rejection: duplicate active stocktake.
  SAVEPOINT invalid_write;
  SET error_number = 0;
  BEGIN
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION, SQLWARNING
      GET DIAGNOSTICS CONDITION 1 error_number = MYSQL_ERRNO;
    INSERT INTO inventory_stocktakes (branch_id,period_ym,status,opened_by_user_id,opened_at) VALUES (1,'2026-12','OPEN',2,UTC_TIMESTAMP());
  END;
  ROLLBACK TO SAVEPOINT invalid_write;
  IF error_number NOT IN (1062) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'FAIL: duplicate active stocktake was not rejected as expected.';
  END IF;
  SELECT 'duplicate active stocktake' AS test_name, 'PASS' AS result, error_number AS expected_error;

  -- Expected rejection: duplicate payment idempotency key.
  SAVEPOINT invalid_write;
  SET error_number = 0;
  BEGIN
    DECLARE CONTINUE HANDLER FOR SQLEXCEPTION, SQLWARNING
      GET DIAGNOSTICS CONDITION 1 error_number = MYSQL_ERRNO;
    INSERT INTO repair_bill_payments (bill_id,payment_method,amount,request_key,received_by_user_id,received_at) VALUES (1,'COUNTER_CASH',100,REPEAT('d',64),2,UTC_TIMESTAMP());
  END;
  ROLLBACK TO SAVEPOINT invalid_write;
  IF error_number NOT IN (1062) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'FAIL: duplicate payment idempotency key was not rejected as expected.';
  END IF;
  SELECT 'duplicate payment idempotency key' AS test_name, 'PASS' AS result, error_number AS expected_error;
  ROLLBACK;
END//
DELIMITER ;
CALL test_demo_constraints();
DROP PROCEDURE test_demo_constraints;
SET SESSION sql_mode = @previous_sql_mode;
