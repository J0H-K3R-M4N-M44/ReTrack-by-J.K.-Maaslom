-- RepairTrack Sample Seed Data
-- Default password for all staff accounts: password123
-- Hash generated via password_hash('password123', PASSWORD_BCRYPT)

USE `repairtrack`;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE operational_logs;
TRUNCATE TABLE ticket_events;
TRUNCATE TABLE `audit_logs`;
TRUNCATE TABLE `login_attempts`;




TRUNCATE TABLE `payments`;
TRUNCATE TABLE `invoices`;
TRUNCATE TABLE `receipt_items`;
TRUNCATE TABLE `receipts`;
TRUNCATE TABLE `quote_items`;
TRUNCATE TABLE `quotes`;

TRUNCATE TABLE `tickets`;
TRUNCATE TABLE `customers`;
TRUNCATE TABLE `users`;
TRUNCATE TABLE `branches`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Branches (2)
INSERT INTO `branches` (`id`, `name`, `code`, `address`, `contact_number`, `email`, `is_active`) VALUES
(1, 'Manila Main Branch', 'MNL-01', '128 Espana Blvd, Sampaloc, Manila', '02-8555-0101', 'manila@repairtrack.local', 1),
(2, 'Cebu City Branch', 'CEB-02', '45 Osmena Blvd, Cebu City', '032-412-0202', 'cebu@repairtrack.local', 1);

-- 2. Staff Accounts (1 Admin, 2 Cashiers, 3 Technicians)
-- All passwords: password123
INSERT INTO `users` (`id`, `branch_id`, `full_name`, `email`, `password_hash`, `role`, `is_active`) VALUES
(1, NULL, 'Alex Rivera (Admin)', 'admin@repairtrack.local', '$2y$10$3QOV6rm5eMd23mAwliTTE.h8yj8tDkY/234D96E43vnTk78Zwa.mO', 'admin', 1),
(2, 1, 'Maria Santos', 'cashier.mnl@repairtrack.local', '$2y$10$3QOV6rm5eMd23mAwliTTE.h8yj8tDkY/234D96E43vnTk78Zwa.mO', 'cashier', 1),
(3, 2, 'Carlo Mendoza', 'cashier.ceb@repairtrack.local', '$2y$10$3QOV6rm5eMd23mAwliTTE.h8yj8tDkY/234D96E43vnTk78Zwa.mO', 'cashier', 1),
(4, 1, 'Juan Dela Cruz', 'tech1.mnl@repairtrack.local', '$2y$10$3QOV6rm5eMd23mAwliTTE.h8yj8tDkY/234D96E43vnTk78Zwa.mO', 'technician', 1),
(5, 1, 'Paolo Reyes', 'tech2.mnl@repairtrack.local', '$2y$10$3QOV6rm5eMd23mAwliTTE.h8yj8tDkY/234D96E43vnTk78Zwa.mO', 'technician', 1),
(6, 2, 'Liza Bautista', 'tech1.ceb@repairtrack.local', '$2y$10$3QOV6rm5eMd23mAwliTTE.h8yj8tDkY/234D96E43vnTk78Zwa.mO', 'technician', 1);

-- 3. Customers (15)
INSERT INTO `customers` (`id`, `full_name`, `contact_number`, `email`) VALUES
(1, 'Miguel Tan', '09171234501', 'miguel.tan@example.com'),
(2, 'Sofia Lim', '09171234502', 'sofia.lim@example.com'),
(3, 'Rafael Ong', '09171234503', 'rafael.ong@example.com'),
(4, 'Camille Garcia', '09171234504', 'camille.garcia@example.com'),
(5, 'Gabriel Villanueva', '09171234505', 'gabriel.v@example.com'),
(6, 'Hannah Aquino', '09171234506', 'hannah.aquino@example.com'),
(7, 'Daniel Ramos', '09171234507', 'daniel.ramos@example.com'),
(8, 'Patricia Cruz', '09171234508', 'patricia.cruz@example.com'),
(9, 'Kevin Navarro', '09171234509', 'kevin.navarro@example.com'),
(10, 'Bianca Flores', '09171234510', 'bianca.flores@example.com'),
(11, 'Joshua Soriano', '09171234511', 'joshua.soriano@example.com'),
(12, 'Angela Mercado', '09171234512', 'angela.mercado@example.com'),
(13, 'Mark Castaneda', '09171234513', 'mark.castaneda@example.com'),
(14, 'Nicole Morales', '09171234514', 'nicole.morales@example.com'),
(15, 'Christian Dizon', '09171234515', 'christian.dizon@example.com');

-- 4. Tickets (15 tickets covering all 13 statuses + extra released for charts)
INSERT INTO `tickets` (
    `id`, `ticket_code`, `portal_pin`, `branch_id`, `customer_id`, `cashier_id`, `technician_id`, `release_handler_id`,
    `device_type`, `brand`, `model`, `serial_imei`, `accessories`, `reported_issue`, `intake_type`,
    `courier_name`, `courier_tracking_no`, `arrival_condition_notes`, `status`,
    `repair_started_at`, `repair_completed_at`, `unrepairable_reason`, `diagnostic_fee`,
    `release_method`, `delivery_courier`, `delivery_tracking_no`, `release_verification_note`, `released_at`, `created_at`
) VALUES
-- 1. Received
(1, 'A3F9C', '4501', 1, 1, 2, 4, NULL, 'Smartphone', 'Apple', 'iPhone 13 Pro', '359201118823401', 'Silicone case', 'Cracked screen and ghost touch', 'Walk-in', NULL, NULL, NULL, 'Received', NULL, NULL, NULL, 0.00, NULL, NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 1 HOUR)),
-- 2. Diagnosing
(2, 'B7E2D', '4502', 1, 2, 2, 4, NULL, 'Laptop', 'Lenovo', 'ThinkPad X1 Carbon', 'PF3K9201', '65W USB-C Charger', 'Not turning on, charging LED blinks amber', 'Walk-in', NULL, NULL, NULL, 'Diagnosing', NULL, NULL, NULL, 0.00, NULL, NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 6 HOUR)),
-- 3. Awaiting Admin Validation
(3, 'C4D8A', '4503', 1, 3, 2, 5, NULL, 'Laptop', 'Apple', 'MacBook Air M2', 'C02YM492Q6L4', 'MagSafe cable, sleeve', 'Battery drains in 1 hour and keyboard keys stick', 'Mail-in', 'LBC Express', 'LBC-8829103', 'Box intact, minor scratches on bottom lid', 'Awaiting Admin Validation', NULL, NULL, NULL, 300.00, NULL, NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
-- 4. Awaiting Customer Approval (also has quote expiring soon for demo)
(4, 'D9A1F', '4504', 1, 4, 2, 4, NULL, 'Smartphone', 'Samsung', 'Galaxy S23 Ultra', '354890221190404', 'S-Pen', 'Broken OLED display and loose USB-C port', 'Walk-in', NULL, NULL, NULL, 'Awaiting Customer Approval', NULL, NULL, NULL, 300.00, NULL, NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
-- 5. In Repair
(5, 'E2B6C', '4505', 1, 5, 2, 5, NULL, 'Laptop', 'ASUS', 'ROG Zephyrus G14', 'N4NRKD001928', '240W Power Brick', 'Overheating and random shutdowns under load', 'Walk-in', NULL, NULL, NULL, 'In Repair', DATE_SUB(NOW(), INTERVAL 14 HOUR), NULL, NULL, 300.00, NULL, NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 3 DAY)),
-- 6. Waiting for Parts
(6, 'F5C3E', '4506', 2, 6, 3, 6, NULL, 'Tablet', 'Apple', 'iPad Air 5th Gen', 'DLX82910442', 'None', 'Charging IC failure, no power draw', 'Walk-in', NULL, NULL, NULL, 'Waiting for Parts', DATE_SUB(NOW(), INTERVAL 2 DAY), NULL, NULL, 300.00, NULL, NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 4 DAY)),
-- 7. Repaired - For Validation
(7, '1A8E4', '4507', 1, 7, 2, 4, NULL, 'Smartphone', 'Xiaomi', '13T Pro', '867291044810207', 'Original box', 'Replaced LCD assembly and battery', 'Walk-in', NULL, NULL, NULL, 'Repaired - For Validation', DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 2 HOUR), NULL, 300.00, NULL, NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
-- 8. Unrepairable - Ready for Return
(8, '2B7F9', '4508', 2, 8, 3, 6, 3, 'Smartphone', 'OnePlus', '11 5G', '869102938475608', 'None', 'Severe salt-water motherboard corrosion', 'Mail-in', 'J&T Express', 'JT-77482910', 'Device arrived damp inside pouch', 'Unrepairable - Ready for Return', NULL, NULL, 'Severe multi-layer PCB corrosion around CPU and PMIC; board unrecoverable.', 300.00, NULL, NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
-- 9. Denied - Ready for Return
(9, '3C6A2', '4509', 1, 9, 2, 5, 2, 'Laptop', 'Dell', 'XPS 13 9310', '9K2M1X3', 'Charger', 'Motherboard short circuit', 'Walk-in', NULL, NULL, NULL, 'Denied - Ready for Return', NULL, NULL, NULL, 300.00, NULL, NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 6 DAY)),
-- 10. Quote Expired
(10, '4D5B8', '4510', 2, 10, 3, 6, 3, 'Desktop', 'Custom', 'Mini-ITX Gaming PC', 'SN-ITX-9920', 'Power cord', 'GPU artifacting and PSU clicking', 'Walk-in', NULL, NULL, NULL, 'Quote Expired', NULL, NULL, NULL, 300.00, NULL, NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 9 DAY)),
-- 11. Ready for Pickup
(11, '5E4C1', '4511', 1, 11, 2, 4, 2, 'Smartphone', 'Apple', 'iPhone 14', '359001234567811', 'Clear case', 'Battery replacement + speaker cleaning', 'Walk-in', NULL, NULL, NULL, 'Ready for Pickup', DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY), NULL, 300.00, 'Pickup', NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 6 DAY)),
-- 12. Out for Delivery
(12, '6F3D7', '4512', 2, 12, 3, 6, 3, 'Laptop', 'HP', 'Pavilion 15', '5CD2190KLM', 'Adapter, laptop bag', 'SSD upgrade and hinges repair', 'Mail-in', 'LBC Express', 'LBC-5519201', 'Good condition, loose left hinge', 'Out for Delivery', DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY), NULL, 300.00, 'Delivery', 'LBC Express', 'LBC-OUT-99201', NULL, NULL, DATE_SUB(NOW(), INTERVAL 7 DAY)),
-- 13. Released (This month - Manila)
(13, '7A2E6', '4513', 1, 13, 2, 4, 2, 'Laptop', 'Apple', 'MacBook Pro 14 M1', 'C02G8102MD6T', 'MagSafe charger', 'Display flex cable replacement', 'Walk-in', NULL, NULL, NULL, 'Released', DATE_SUB(NOW(), INTERVAL 8 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY), NULL, 300.00, 'Pickup', NULL, NULL, 'Verified Ticket Code + PIN & Gov ID', DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 10 DAY)),
-- 14. Released (This month - Cebu)
(14, '8B1F5', '4514', 2, 14, 3, 6, 3, 'Smartphone', 'Samsung', 'Galaxy Z Flip 4', '358129044123414', 'None', 'Inner screen protector & hinge alignment', 'Walk-in', NULL, NULL, NULL, 'Released', DATE_SUB(NOW(), INTERVAL 12 DAY), DATE_SUB(NOW(), INTERVAL 10 DAY), NULL, 300.00, 'Pickup', NULL, NULL, 'Verified Ticket Code + PIN', DATE_SUB(NOW(), INTERVAL 9 DAY), DATE_SUB(NOW(), INTERVAL 14 DAY)),
-- 15. Released (Earlier this month - Manila)
(15, '9C0A4', '4515', 1, 15, 2, 5, 1, 'Gaming Console', 'Sony', 'PlayStation 5', 'S01-8829102-A', 'Power cord', 'HDMI port replacement & thermal cleaning', 'Walk-in', NULL, NULL, NULL, 'Released', DATE_SUB(NOW(), INTERVAL 16 DAY), DATE_SUB(NOW(), INTERVAL 14 DAY), NULL, 300.00, 'Pickup', NULL, NULL, 'Released personally by Admin after PIN verification', DATE_SUB(NOW(), INTERVAL 13 DAY), DATE_SUB(NOW(), INTERVAL 18 DAY));

-- 5. Ticket Status History (sample trail)
INSERT INTO ticket_events (kind, ticket_id, old_status, new_status, actor_user_id, actor_role, body, created_at) VALUES
('status', 1, NULL, 'Received', 2, 'cashier', 'Device checked in at Manila Main Branch', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
('status', 2, NULL, 'Received', 2, 'cashier', 'Walk-in intake completed', DATE_SUB(NOW(), INTERVAL 6 HOUR)),
('status', 2, 'Received', 'Diagnosing', 4, 'technician', 'Started power rail and motherboard diagnostics', DATE_SUB(NOW(), INTERVAL 4 HOUR)),
('status', 3, NULL, 'Received', 2, 'cashier', 'Mail-in package received via LBC', DATE_SUB(NOW(), INTERVAL 1 DAY)),
('status', 3, 'Received', 'Diagnosing', 5, 'technician', 'Checked battery health (48%) and topcase', DATE_SUB(NOW(), INTERVAL 20 HOUR)),
('status', 3, 'Diagnosing', 'Awaiting Admin Validation', 5, 'technician', 'Submitted quote v1 for admin approval', DATE_SUB(NOW(), INTERVAL 12 HOUR)),
('status', 4, NULL, 'Received', 2, 'cashier', 'Walk-in intake', DATE_SUB(NOW(), INTERVAL 2 DAY)),
('status', 4, 'Received', 'Diagnosing', 4, 'technician', 'Inspected OLED and charging daughterboard', DATE_SUB(NOW(), INTERVAL 40 HOUR)),
('status', 4, 'Diagnosing', 'Awaiting Admin Validation', 4, 'technician', 'Quote prepared with optional screen protector upgrade', DATE_SUB(NOW(), INTERVAL 30 HOUR)),
('status', 4, 'Awaiting Admin Validation', 'Awaiting Customer Approval', 1, 'admin', 'Quote verified and approved for customer review', DATE_SUB(NOW(), INTERVAL 24 HOUR)),
('status', 5, NULL, 'Received', 2, 'cashier', 'Walk-in intake', DATE_SUB(NOW(), INTERVAL 3 DAY)),
('status', 5, 'Awaiting Customer Approval', 'In Repair', 5, 'technician', 'Customer approved quote; started thermal repaste and fan replacement', DATE_SUB(NOW(), INTERVAL 14 HOUR)),
('status', 6, 'In Repair', 'Waiting for Parts', 6, 'technician', 'Ordered CD3217 charging IC from supplier', DATE_SUB(NOW(), INTERVAL 1 DAY)),
('status', 7, 'In Repair', 'Repaired - For Validation', 4, 'technician', 'LCD & battery installed, passed QC test', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
('status', 8, 'Diagnosing', 'Unrepairable - Ready for Return', 6, 'technician', 'Severe liquid corrosion on mainboard', DATE_SUB(NOW(), INTERVAL 4 DAY)),
('status', 9, 'Awaiting Customer Approval', 'Denied - Ready for Return', NULL, 'customer', 'Customer declined repair quote', DATE_SUB(NOW(), INTERVAL 5 DAY)),
('status', 10, 'Awaiting Customer Approval', 'Quote Expired', NULL, 'system', 'Quote expired after 7 days with no response', DATE_SUB(NOW(), INTERVAL 1 DAY)),
('status', 11, 'Repaired - For Validation', 'Ready for Pickup', 2, 'cashier', 'Invoice paid; customer selected Pickup', DATE_SUB(NOW(), INTERVAL 1 DAY)),
('status', 12, 'Repaired - For Validation', 'Out for Delivery', 3, 'cashier', 'Dispatched via LBC Express LBC-OUT-99201', DATE_SUB(NOW(), INTERVAL 1 DAY)),
('status', 13, 'Ready for Pickup', 'Released', 2, 'cashier', 'Device released to customer', DATE_SUB(NOW(), INTERVAL 5 DAY)),
('status', 14, 'Ready for Pickup', 'Released', 3, 'cashier', 'Device released to customer', DATE_SUB(NOW(), INTERVAL 9 DAY)),
('status', 15, 'Ready for Pickup', 'Released', 1, 'admin', 'Device released personally by Admin', DATE_SUB(NOW(), INTERVAL 13 DAY));

-- 6. Quotes
INSERT INTO `quotes` (`id`, `ticket_id`, `technician_id`, `version`, `status`, `admin_id`, `admin_remarks`, `subtotal`, `approved_total`, `diagnostic_fee`, `expires_at`, `created_at`) VALUES
(1, 3, 5, 1, 'Pending Admin Validation', NULL, NULL, 9800.00, 9800.00, 300.00, DATE_ADD(NOW(), INTERVAL 7 DAY), DATE_SUB(NOW(), INTERVAL 12 HOUR)),
(2, 4, 4, 1, 'Awaiting Customer Approval', 1, 'Pricing looks accurate.', 12800.00, 12800.00, 300.00, DATE_ADD(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 30 HOUR)),
(3, 5, 5, 1, 'Approved by Customer', 1, 'Approved.', 4200.00, 4200.00, 300.00, DATE_ADD(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)),
(4, 7, 4, 1, 'Approved by Customer', 1, 'Approved.', 6500.00, 6500.00, 300.00, DATE_ADD(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY)),
(5, 9, 5, 1, 'Denied by Customer', 1, 'Approved.', 18500.00, 0.00, 300.00, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY)),
(6, 10, 6, 1, 'Expired', 1, 'Approved.', 14000.00, 0.00, 300.00, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 8 DAY)),
(7, 11, 4, 1, 'Approved by Customer', 1, 'Approved.', 3800.00, 3800.00, 300.00, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY)),
(8, 12, 6, 1, 'Approved by Customer', 1, 'Approved.', 5600.00, 5600.00, 300.00, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY)),
(9, 13, 4, 1, 'Approved by Customer', 1, 'Approved.', 11500.00, 11500.00, 300.00, DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 9 DAY)),
(10, 14, 6, 1, 'Approved by Customer', 1, 'Approved.', 6200.00, 6200.00, 300.00, DATE_SUB(NOW(), INTERVAL 6 DAY), DATE_SUB(NOW(), INTERVAL 13 DAY)),
(11, 15, 5, 1, 'Approved by Customer', 1, 'Approved.', 4500.00, 4500.00, 300.00, DATE_SUB(NOW(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 17 DAY));

-- 7. Quote Items
INSERT INTO `quote_items` (`quote_id`, `item_type`, `description`, `qty`, `unit_price`, `line_total`, `is_optional`, `customer_accepted`) VALUES
-- Quote 1 (Ticket 3 - Awaiting Admin Validation)
(1, 'Part', 'OEM MacBook Air M2 Battery Pack', 1, 5800.00, 5800.00, 0, 1),
(1, 'Labor', 'Battery replacement & keyboard ultrasonic cleaning', 1, 2500.00, 2500.00, 0, 1),
(1, 'Upgrade', 'Thermal pad & internal dust deep clean', 1, 1500.00, 1500.00, 1, 1),
-- Quote 2 (Ticket 4 - Awaiting Customer Approval - has optional upgrades!)
(2, 'Part', 'Original Samsung S23 Ultra OLED Assembly', 1, 9500.00, 9500.00, 0, 1),
(2, 'Part', 'USB-C Sub-board Replacement', 1, 1200.00, 1200.00, 0, 1),
(2, 'Labor', 'Screen & charging port installation', 1, 1500.00, 1500.00, 0, 1),
(2, 'Upgrade', 'UV Tempered Glass Screen Protector', 1, 600.00, 600.00, 1, 1),
-- Quote 3 (Ticket 5 - In Repair)
(3, 'Part', 'Replacement CPU/GPU Cooling Fan Pair', 1, 2200.00, 2200.00, 0, 1),
(3, 'Service', 'Liquid metal / PTM7950 thermal repaste', 1, 1200.00, 1200.00, 0, 1),
(3, 'Labor', 'Full teardown and thermal calibration', 1, 800.00, 800.00, 0, 1),
-- Quote 4 (Ticket 7 - Repaired - For Validation)
(4, 'Part', 'Xiaomi 13T Pro AMOLED Screen', 1, 4500.00, 4500.00, 0, 1),
(4, 'Part', 'Replacement 5000mAh Battery', 1, 1000.00, 1000.00, 0, 1),
(4, 'Labor', 'Screen & battery replacement labor', 1, 1000.00, 1000.00, 0, 1),
-- Quote 7..11
(7, 'Part', 'iPhone 14 Original Capacity Battery', 1, 2800.00, 2800.00, 0, 1),
(7, 'Labor', 'Battery swap & speaker mesh cleaning', 1, 1000.00, 1000.00, 0, 1),
(8, 'Part', '512GB NVMe SSD', 1, 3100.00, 3100.00, 0, 1),
(8, 'Service', 'Hinge bracket reinforcement & OS migration', 1, 2500.00, 2500.00, 0, 1),
(9, 'Part', 'MacBook Pro 14 Display Flex Assembly', 1, 8500.00, 8500.00, 0, 1),
(9, 'Labor', 'Micro-soldering & display calibration', 1, 3000.00, 3000.00, 0, 1),
(10, 'Service', 'Hinge realignment & OEM inner protector', 1, 6200.00, 6200.00, 0, 1),
(11, 'Part', 'PS5 HDMI 2.1 Port IC', 1, 1500.00, 1500.00, 0, 1),
(11, 'Labor', 'Micro-soldering HDMI port & cleaning', 1, 3000.00, 3000.00, 0, 1);

-- 8. Technician Receipt for Ticket 7 (intentional small mismatch for Cashier Validation demo!)
INSERT INTO `receipts` (`id`, `ticket_id`, `quote_id`, `technician_id`, `notes`, `total_amount`, `has_mismatch`, `created_at`) VALUES
(1, 7, 4, 4, 'Added waterproof adhesive frame seal during reassembly.', 6800.00, 1, DATE_SUB(NOW(), INTERVAL 2 HOUR));

INSERT INTO `receipt_items` (`receipt_id`, `item_type`, `description`, `qty`, `unit_price`, `line_total`) VALUES
(1, 'Part', 'Xiaomi 13T Pro AMOLED Screen', 1, 4500.00, 4500.00),
(1, 'Part', 'Replacement 5000mAh Battery', 1, 1000.00, 1000.00),
(1, 'Labor', 'Screen & battery replacement labor', 1, 1000.00, 1000.00),
(1, 'Part', 'Waterproof Frame Adhesive Seal', 1, 300.00, 300.00);

-- 9. Sample Invoices & Payments (for Admin Analytics Charts & Cashier/Admin tables)
INSERT INTO `invoices` (`id`, `invoice_number`, `ticket_id`, `branch_id`, `cashier_id`, `subtotal`, `diagnostic_fee`, `total_amount`, `amount_paid`, `payment_status`, `created_at`) VALUES
(1, 'INV-2026-0001', 15, 1, 2, 4500.00, 0.00, 4500.00, 4500.00, 'Paid', DATE_SUB(NOW(), INTERVAL 13 DAY)),
(2, 'INV-2026-0002', 14, 2, 3, 6200.00, 0.00, 6200.00, 6200.00, 'Paid', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(3, 'INV-2026-0003', 13, 1, 2, 11500.00, 0.00, 11500.00, 11500.00, 'Paid', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(4, 'INV-2026-0004', 12, 2, 3, 5600.00, 0.00, 5600.00, 5600.00, 'Paid', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(5, 'INV-2026-0005', 11, 1, 2, 3800.00, 0.00, 3800.00, 3800.00, 'Paid', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(6, 'INV-2026-0006', 9, 1, 2, 0.00, 300.00, 300.00, 300.00, 'Paid', DATE_SUB(NOW(), INTERVAL 4 DAY));

INSERT INTO `payments` (`invoice_id`, `ticket_id`, `recorded_by_user_id`, `payment_method`, `amount`, `reference_no`, `paid_at`) VALUES
(1, 15, 2, 'GCash', 4500.00, 'GC-99281726', DATE_SUB(NOW(), INTERVAL 13 DAY)),
(2, 14, 3, 'Card', 6200.00, 'POS-441029', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(3, 13, 2, 'Bank Transfer', 11500.00, 'BPI-7728192', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(4, 12, 3, 'Maya', 5600.00, 'MY-5519203', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(5, 11, 2, 'Cash', 3800.00, 'CASH-0011', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(6, 9, 2, 'Cash', 300.00, 'DIAG-0009', DATE_SUB(NOW(), INTERVAL 4 DAY));

-- 10. Sample Progress Notes & Chat Messages
INSERT INTO ticket_events (kind, ticket_id, note_user_id, body, is_visible_to_customer, created_at) VALUES
('note', 5, 5, 'Disassembled chassis and cleaned old dried thermal compound. Installing new cooling fans now.', 1, DATE_SUB(NOW(), INTERVAL 10 HOUR)),
('note', 5, 5, 'Running 30-minute thermal stress test; CPU temp dropped from 98C to 74C.', 1, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
('note', 6, 6, 'Replacement charging IC ordered; ETA 2 business days.', 1, DATE_SUB(NOW(), INTERVAL 20 HOUR));

INSERT INTO ticket_events (kind, ticket_id, actor_role, actor_user_id, sender_name, body, created_at) VALUES
('message', 4, 'technician', 4, 'Juan Dela Cruz', 'Hi Camille! Your Galaxy S23 Ultra quote is ready. Let me know if you want the optional UV tempered glass included.', DATE_SUB(NOW(), INTERVAL 22 HOUR)),
('message', 4, 'customer', NULL, 'Camille Garcia', 'Thanks Juan! How long will the repair take once I approve?', DATE_SUB(NOW(), INTERVAL 20 HOUR)),
('message', 4, 'technician', 4, 'Juan Dela Cruz', 'We have the OLED in stock, so it takes about 1 business day after approval.', DATE_SUB(NOW(), INTERVAL 19 HOUR)),
('message', 5, 'technician', 5, 'Paolo Reyes', 'Hi Gabriel, your ROG G14 fans are installed and temperatures look great so far!', DATE_SUB(NOW(), INTERVAL 2 HOUR));

-- 11. Sample Audit Logs
INSERT INTO `audit_logs` (`user_id`, `actor_role`, `actor_name`, `action`, `entity_type`, `entity_id`, `ticket_id`, `details`, `ip_address`, `created_at`) VALUES
(2, 'cashier', 'Maria Santos', 'TICKET_CREATED', 'ticket', 1, 1, 'Created ticket A3F9C for Miguel Tan', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(1, 'admin', 'Alex Rivera (Admin)', 'QUOTE_APPROVED', 'quote', 2, 4, 'Approved quote #2 for ticket D9A1F', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 24 HOUR)),
(2, 'cashier', 'Maria Santos', 'PAYMENT_RECORDED', 'invoice', 5, 11, 'Recorded Cash payment of PHP 3800.00', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 1 DAY));
