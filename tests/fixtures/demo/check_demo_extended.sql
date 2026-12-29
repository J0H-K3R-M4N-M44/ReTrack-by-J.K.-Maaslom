-- Extended read-only checks for the current 60-table RepairTrack demo schema.
-- Run after create_demo_database.sql and seed_demo.sql. Every violations value must be 0.
USE repairtrack_demo;
SET time_zone = '+00:00';

SELECT 'repair_bill_payments' AS table_name, COUNT(*) AS actual_rows, 3 AS expected_rows FROM repair_bill_payments
UNION ALL SELECT 'repair_qa_reviews', COUNT(*), 2 FROM repair_qa_reviews
UNION ALL SELECT 'repair_part_requests', COUNT(*), 1 FROM repair_part_requests
UNION ALL SELECT 'repair_bill_changes', COUNT(*), 1 FROM repair_bill_changes
UNION ALL SELECT 'staff_activity_reads', COUNT(*), 2 FROM staff_activity_reads
UNION ALL SELECT 'stock_reservations', COUNT(*), 1 FROM stock_reservations
UNION ALL SELECT 'stock_quarantines', COUNT(*), 1 FROM stock_quarantines
UNION ALL SELECT 'stock_quarantine_dispositions', COUNT(*), 1 FROM stock_quarantine_dispositions
UNION ALL SELECT 'stock_count_reviews', COUNT(*), 1 FROM stock_count_reviews
UNION ALL SELECT 'stock_transfer_loss_cases', COUNT(*), 1 FROM stock_transfer_loss_cases
UNION ALL SELECT 'stock_transfer_recoveries', COUNT(*), 1 FROM stock_transfer_recoveries
UNION ALL SELECT 'stock_transfer_evidence', COUNT(*), 1 FROM stock_transfer_evidence
UNION ALL SELECT 'part_acquisition_cost_records', COUNT(*), 1 FROM part_acquisition_cost_records
UNION ALL SELECT 'stock_transfer_loss_valuations', COUNT(*), 1 FROM stock_transfer_loss_valuations
UNION ALL SELECT 'inventory_stocktakes', COUNT(*), 1 FROM inventory_stocktakes
UNION ALL SELECT 'inventory_stocktake_lines', COUNT(*), 1 FROM inventory_stocktake_lines
UNION ALL SELECT 'customer_interaction_threads', COUNT(*), 1 FROM customer_interaction_threads
UNION ALL SELECT 'customer_interaction_messages', COUNT(*), 2 FROM customer_interaction_messages
UNION ALL SELECT 'customer_interaction_reads', COUNT(*), 0 FROM customer_interaction_reads
UNION ALL SELECT 'mail_delivery_queue', COUNT(*), 0 FROM mail_delivery_queue
UNION ALL SELECT 'invalid_customer_thread_response_states', COUNT(*), 0 FROM customer_interaction_threads WHERE response_state NOT IN ('NEW','IN_REVIEW','WAITING_CUSTOMER','WAITING_INTERNAL','RESOLVED')
UNION ALL SELECT 'invalid_customer_interaction_message_visibility', COUNT(*), 0 FROM customer_interaction_messages WHERE visibility NOT IN ('CUSTOMER','INTERNAL')
UNION ALL SELECT 'delivery_runs', COUNT(*), 1 FROM delivery_runs
UNION ALL SELECT 'delivery_run_items', COUNT(*), 1 FROM delivery_run_items
UNION ALL SELECT 'delivery_attempts', COUNT(*), 2 FROM delivery_attempts
UNION ALL SELECT 'delivery_cash_remittances', COUNT(*), 1 FROM delivery_cash_remittances
UNION ALL SELECT 'delivery_remittance_resolutions', COUNT(*), 1 FROM delivery_remittance_resolutions
UNION ALL SELECT 'courier_locations', COUNT(*), 1 FROM courier_locations
UNION ALL SELECT 'repair_bill_exception_requests', COUNT(*), 1 FROM repair_bill_exception_requests
UNION ALL SELECT 'shop_settings', COUNT(*), 4 FROM shop_settings
UNION ALL SELECT 'intake_terms_versions', COUNT(*), 1 FROM intake_terms_versions
UNION ALL SELECT 'device_catalog', COUNT(*), 6 FROM device_catalog
ORDER BY table_name;

SELECT check_name, violations FROM (
  SELECT 'QA history includes failed and passed review' AS check_name,
    (SELECT CASE WHEN COUNT(DISTINCT result)=2 THEN 0 ELSE 1 END FROM repair_qa_reviews) AS violations
  UNION ALL SELECT 'open part request has no premature reviewer',
    (SELECT COUNT(*) FROM repair_part_requests WHERE status='OPEN'
      AND (reviewed_by_user_id IS NOT NULL OR reviewed_at IS NOT NULL OR resolved_by_user_id IS NOT NULL OR resolved_at IS NOT NULL))
  UNION ALL SELECT 'stock reservation references an existing quote item and shelf',
    (SELECT COUNT(*) FROM stock_reservations r
      LEFT JOIN repair_quote_items q ON q.quote_item_id=r.quote_item_id
      LEFT JOIN branch_inventory i ON i.branch_id=r.branch_id AND i.part_id=r.part_id
      WHERE q.quote_item_id IS NULL OR i.part_id IS NULL OR r.quantity<=0)
  UNION ALL SELECT 'quarantine disposition is valid',
    (SELECT COUNT(*) FROM stock_quarantines q
      LEFT JOIN stock_quarantine_dispositions d ON d.quarantine_id=q.quarantine_id
      WHERE d.disposition_id IS NULL OR (d.decision='SCRAP' AND d.release_movement_id IS NOT NULL))
  UNION ALL SELECT 'stock count review remains pending without approval',
    (SELECT COUNT(*) FROM stock_count_reviews WHERE status='PENDING'
      AND (reviewed_by_user_id IS NOT NULL OR reviewed_at IS NOT NULL OR adjustment_movement_id IS NOT NULL))
  UNION ALL SELECT 'transfer loss has linked recovery and evidence',
    (SELECT CASE WHEN EXISTS (SELECT 1 FROM stock_transfer_loss_cases l
      JOIN stock_transfer_recoveries r ON r.loss_case_id=l.loss_case_id
      JOIN stock_transfer_evidence e ON e.loss_case_id=l.loss_case_id)
      THEN 0 ELSE 1 END)
  UNION ALL SELECT 'pending acquisition cost has no reviewer',
    (SELECT COUNT(*) FROM part_acquisition_cost_records WHERE status='PENDING'
      AND (reviewed_by_user_id IS NOT NULL OR reviewed_at IS NOT NULL))
  UNION ALL SELECT 'loss valuation matches its verified cost record',
    (SELECT COUNT(*) FROM stock_transfer_loss_valuations v
      JOIN part_acquisition_cost_records c ON c.cost_record_id=v.part_acquisition_cost_id
      WHERE v.status<>'PENDING' OR v.cost_basis<>'VERIFIED_COST_RECORD' OR v.currency<>'PHP'
        OR v.exposure_php <> v.remaining_quantity*v.unit_cost_php OR c.unit_cost_php<>v.unit_cost_php)
  UNION ALL SELECT 'stocktake line belongs to open stocktake',
    (SELECT COUNT(*) FROM inventory_stocktake_lines l
      JOIN inventory_stocktakes s ON s.stocktake_id=l.stocktake_id
      WHERE s.status<>'OPEN' OR l.opening_on_hand<0 OR l.opening_reserved<0)
  UNION ALL SELECT 'customer conversation contains customer and staff messages',
    (SELECT CASE WHEN COUNT(DISTINCT sender_type)=2 THEN 0 ELSE 1 END
      FROM customer_interaction_messages)
  UNION ALL SELECT 'delivery item belongs to the run ticket',
    (SELECT COUNT(*) FROM delivery_run_items i
      JOIN delivery_runs r ON r.delivery_run_id=i.delivery_run_id
      JOIN ticket_devices d ON d.ticket_device_id=i.ticket_device_id
      WHERE d.ticket_id<>r.ticket_id)
  UNION ALL SELECT 'failed delivery attempt contains no handover or cash',
    (SELECT COUNT(*) FROM delivery_attempts WHERE outcome<>'DELIVERED'
      AND (recipient_name IS NOT NULL OR recipient_relationship IS NOT NULL OR condition_confirmed<>0 OR cash_received IS NOT NULL))
  UNION ALL SELECT 'remittance resolution references its delivery remittance',
    (SELECT COUNT(*) FROM delivery_remittance_resolutions x
      LEFT JOIN delivery_cash_remittances r ON r.remittance_id=x.remittance_id
      WHERE r.remittance_id IS NULL OR CHAR_LENGTH(TRIM(x.decision_note))=0)
  UNION ALL SELECT 'courier location matches delivery run and ticket',
    (SELECT COUNT(*) FROM courier_locations c
      JOIN delivery_runs r ON r.delivery_run_id=c.delivery_run_id
      WHERE c.ticket_id<>r.ticket_id OR c.user_id<>r.courier_user_id)
  UNION ALL SELECT 'active intake terms snapshot has valid sha256',
    (SELECT COUNT(*) FROM intake_terms_versions
      WHERE is_active=1 AND body_sha256 <> SHA2(body_text, 256))
  UNION ALL SELECT 'COD payment matches a completed delivery attempt',
    (SELECT COUNT(*) FROM repair_bill_payments p
      JOIN delivery_attempts a ON a.delivery_attempt_id=p.delivery_attempt_id
      JOIN delivery_runs r ON r.delivery_run_id=a.delivery_run_id
      WHERE p.payment_method='CASH_ON_DELIVERY'
        AND (a.outcome<>'DELIVERED' OR a.cash_received<>p.amount OR r.run_status<>'COMPLETED'))
  UNION ALL SELECT 'pending bill exception has no decision or execution',
    (SELECT COUNT(*) FROM repair_bill_exception_requests
      WHERE status='PENDING' AND (decided_by_user_id IS NOT NULL OR decided_at IS NOT NULL
        OR executed_at IS NOT NULL OR result_bill_change_id IS NOT NULL))
  UNION ALL SELECT 'bill correction history references a valid issued bill',
    (SELECT COUNT(*) FROM repair_bill_changes c
      LEFT JOIN repair_bills b ON b.bill_id=c.bill_id
      WHERE b.bill_id IS NULL OR c.change_type NOT IN ('CORRECTION','REFUND'))
) checks
ORDER BY violations DESC, check_name;
