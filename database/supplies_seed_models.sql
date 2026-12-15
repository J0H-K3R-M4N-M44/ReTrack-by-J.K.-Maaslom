-- RepairTrack Comprehensive Supplies Seed for All Existing Device Models
-- Idempotent (INSERT IGNORE + targeted normalization updates).
-- Covers all 42 catalog models + ticket models across Manila (branch 1) & Cebu (branch 2).

USE `repairtrack`;

-- 1. Normalize earlier seed compatible_device values to exact comma-separated model tokens / Universal tags
UPDATE `supplies` SET `compatible_device` = 'Apple iPhone 13, Apple iPhone 13 Pro' WHERE `sku` = 'BAT-IP13-OEM';
UPDATE `supplies` SET `compatible_device` = 'Universal: Smartphone' WHERE `sku` = 'CHG-USBC-UNI';
UPDATE `supplies` SET `compatible_device` = 'Universal: Laptop, Universal: Desktop' WHERE `sku` = 'SSD-NVME-1TB';
UPDATE `supplies` SET `compatible_device` = 'Apple MacBook Air M1, Apple MacBook Air M2, Apple MacBook Pro 14 M1' WHERE `sku` = 'FAN-MBA-M1';
UPDATE `supplies` SET `compatible_device` = 'Apple iPhone 13, Apple iPhone 13 Pro' WHERE `sku` = 'GLS-IP13-BACK';

-- 2. Seed Model-Specific & Universal Supplies for Branch 1 (Manila Main) and Branch 2 (Cebu City)
INSERT IGNORE INTO `supplies`
    (`branch_id`, `sku`, `name`, `category`, `compatible_device`, `supplier_name`, `cost_price`, `selling_price`, `stock_qty`, `reserved_qty`, `reorder_level`, `is_active`)
SELECT b.id, v.sku, v.name, v.category, v.compat, v.supplier, v.cost_price, v.selling_price,
       CASE WHEN b.id = 1 THEN v.qty_mnl ELSE v.qty_ceb END AS stock_qty,
       0 AS reserved_qty,
       v.reorder_level,
       1 AS is_active
FROM `branches` b
CROSS JOIN (
    -- ===================== iOS (iPhone / iPad) =====================
    SELECT 'SCR-IP14-OLED' AS sku, 'iPhone 14 OLED Display Assembly' AS name, 'Screen' AS category, 'Apple iPhone 14' AS compat, 'MetroParts PH' AS supplier, 3800.00 AS cost_price, 6200.00 AS selling_price, 5 AS qty_mnl, 3 AS qty_ceb, 2 AS reorder_level
    UNION ALL SELECT 'BAT-IP14-OEM',   'iPhone 14 Original Battery Pack',           'Battery',       'Apple iPhone 14',            'PowerCell Supply',  980.00, 1900.00, 7, 4, 3
    UNION ALL SELECT 'SCR-IP14PM-OLED','iPhone 14 Pro Max ProMotion OLED Screen',   'Screen',        'Apple iPhone 14 Pro Max',    'MetroParts PH',    6800.00, 10500.00, 3, 0, 2
    UNION ALL SELECT 'BAT-IP14PM-OEM', 'iPhone 14 Pro Max High-Capacity Battery',   'Battery',       'Apple iPhone 14 Pro Max',    'PowerCell Supply', 1150.00, 2200.00, 5, 3, 2
    UNION ALL SELECT 'SCR-IP15P-OLED', 'iPhone 15 Pro Super Retina OLED',           'Screen',        'Apple iPhone 15 Pro',        'MetroParts PH',    7400.00, 11500.00, 4, 2, 2
    UNION ALL SELECT 'BAT-IP15P-OEM',  'iPhone 15 Pro Original Battery',            'Battery',       'Apple iPhone 15 Pro',        'PowerCell Supply', 1250.00, 2400.00, 6, 3, 2
    UNION ALL SELECT 'SCR-IP16PM-OLED','iPhone 16 Pro Max LTPO OLED Assembly',      'Screen',        'Apple iPhone 16 Pro Max',    'MetroParts PH',    9200.00, 14200.00, 2, 0, 2
    UNION ALL SELECT 'BAT-IP16PM-OEM', 'iPhone 16 Pro Max Battery Pack',            'Battery',       'Apple iPhone 16 Pro Max',    'PowerCell Supply', 1450.00, 2800.00, 4, 2, 2
    UNION ALL SELECT 'SCR-IPADA5-LCD', 'iPad Air 5th Gen Liquid Retina Display',    'Screen',        'Apple iPad Air 5th Gen',     'MacSource PH',     5400.00, 8600.00, 3, 2, 2
    UNION ALL SELECT 'BAT-IPADA5-OEM', 'iPad Air 5th Gen Internal Battery',         'Battery',       'Apple iPad Air 5th Gen',     'MacSource PH',     1650.00, 3100.00, 4, 2, 2
    UNION ALL SELECT 'SCR-IPADP11-M2', 'iPad Pro 11 M2 Liquid Retina Assembly',     'Screen',        'Apple iPad Pro 11 M2',       'MacSource PH',     7900.00, 12200.00, 2, 1, 2
    UNION ALL SELECT 'BAT-IPADP11-M2', 'iPad Pro 11 M2 Battery Replacement',        'Battery',       'Apple iPad Pro 11 M2',       'MacSource PH',     1900.00, 3500.00, 3, 2, 2

    -- ===================== Android Smartphones =====================
    UNION ALL SELECT 'SCR-PIX8P-OLED', 'Google Pixel 8 Pro LTPO OLED Screen',       'Screen',        'Google Pixel 8 Pro',         'KoreaTech Parts',  5900.00, 9200.00, 3, 1, 2
    UNION ALL SELECT 'BAT-PIX8P-OEM',  'Google Pixel 8 Pro Replacement Battery',    'Battery',       'Google Pixel 8 Pro',         'PowerCell Supply', 1100.00, 2100.00, 4, 2, 2
    UNION ALL SELECT 'SCR-OP11-AMOL',  'OnePlus 11 5G Fluid AMOLED Display',        'Screen',        'OnePlus 11 5G, OnePlus OnePlus 11 5G', 'MetroParts PH', 4800.00, 7600.00, 3, 2, 2
    UNION ALL SELECT 'BAT-OP11-OEM',   'OnePlus 11 5G Dual-Cell Battery',           'Battery',       'OnePlus 11 5G, OnePlus OnePlus 11 5G', 'PowerCell Supply', 1050.00, 2000.00, 5, 3, 2
    UNION ALL SELECT 'SCR-OPPO-R11',   'OPPO Reno 11 Curved AMOLED Screen',         'Screen',        'OPPO Reno 11, OPPO OPPO Reno 11', 'MetroParts PH', 3100.00, 5200.00, 4, 2, 2
    UNION ALL SELECT 'BAT-OPPO-R11',   'OPPO Reno 11 5000mAh Battery',              'Battery',       'OPPO Reno 11, OPPO OPPO Reno 11', 'PowerCell Supply', 780.00, 1550.00, 6, 4, 3
    UNION ALL SELECT 'SCR-A55-AMOL',   'Samsung Galaxy A55 5G Super AMOLED',        'Screen',        'Samsung Galaxy A55 5G',      'KoreaTech Parts',  3400.00, 5600.00, 5, 3, 2
    UNION ALL SELECT 'BAT-A55-OEM',    'Samsung Galaxy A55 5G Battery Pack',        'Battery',       'Samsung Galaxy A55 5G',      'PowerCell Supply',  820.00, 1650.00, 6, 4, 3
    UNION ALL SELECT 'BAT-S23U-OEM',   'Samsung Galaxy S23 Ultra 5000mAh Battery',  'Battery',       'Samsung Galaxy S23 Ultra',   'PowerCell Supply', 1150.00, 2250.00, 5, 3, 2
    UNION ALL SELECT 'SCR-S24U-AMOL',  'Samsung Galaxy S24 Ultra Dynamic AMOLED',   'Screen',        'Samsung Galaxy S24 Ultra',   'KoreaTech Parts',  8200.00, 12800.00, 3, 0, 2
    UNION ALL SELECT 'BAT-S24U-OEM',   'Samsung Galaxy S24 Ultra Battery Pack',     'Battery',       'Samsung Galaxy S24 Ultra',   'PowerCell Supply', 1250.00, 2400.00, 4, 2, 2
    UNION ALL SELECT 'SCR-ZFLIP4-FLD', 'Samsung Galaxy Z Flip 4 Foldable Display',  'Screen',        'Samsung Galaxy Z Flip 4',    'KoreaTech Parts',  9400.00, 14500.00, 2, 0, 2
    UNION ALL SELECT 'BAT-ZFLIP4-SET', 'Samsung Galaxy Z Flip 4 Dual Battery Set',  'Battery',       'Samsung Galaxy Z Flip 4',    'PowerCell Supply', 1400.00, 2700.00, 4, 2, 2
    UNION ALL SELECT 'SCR-VIVO-V30',   'Vivo V30 120Hz AMOLED Display',             'Screen',        'Vivo V30, Vivo Vivo V30',    'MetroParts PH',    3200.00, 5400.00, 4, 2, 2
    UNION ALL SELECT 'BAT-VIVO-V30',   'Vivo V30 5000mAh Replacement Battery',      'Battery',       'Vivo V30, Vivo Vivo V30',    'PowerCell Supply',  790.00, 1600.00, 5, 3, 2
    UNION ALL SELECT 'SCR-POCOF6-AMOL','Xiaomi POCO F6 CrystalRes AMOLED Screen',   'Screen',        'Xiaomi POCO F6',             'MetroParts PH',    3300.00, 5500.00, 4, 2, 2
    UNION ALL SELECT 'BAT-POCOF6-OEM', 'Xiaomi POCO F6 5000mAh Battery',            'Battery',       'Xiaomi POCO F6',             'PowerCell Supply',  800.00, 1600.00, 6, 3, 2
    UNION ALL SELECT 'SCR-RN13P-AMOL', 'Redmi Note 13 Pro AMOLED Assembly',         'Screen',        'Xiaomi Redmi Note 13 Pro',   'MetroParts PH',    2800.00, 4700.00, 5, 3, 2
    UNION ALL SELECT 'BAT-RN13P-OEM',  'Redmi Note 13 Pro 5100mAh Battery',         'Battery',       'Xiaomi Redmi Note 13 Pro',   'PowerCell Supply',  760.00, 1500.00, 6, 4, 3
    UNION ALL SELECT 'SCR-X13TP-AMOL', 'Xiaomi 13T Pro 144Hz AMOLED Screen',        'Screen',        'Xiaomi 13T Pro, Xiaomi Xiaomi 13T Pro', 'MetroParts PH', 4100.00, 6700.00, 3, 2, 2
    UNION ALL SELECT 'BAT-X13TP-OEM',  'Xiaomi 13T Pro 5000mAh Battery',            'Battery',       'Xiaomi 13T Pro, Xiaomi Xiaomi 13T Pro', 'PowerCell Supply', 920.00, 1800.00, 5, 3, 2
    UNION ALL SELECT 'SCR-INT-S26U',   'Intel Super 26 Ultra Display Assembly',     'Screen',        'Intel Super 26 Ultra',       'MetroParts PH',    3600.00, 5900.00, 2, 1, 2
    UNION ALL SELECT 'BAT-INT-S26U',   'Intel Super 26 Ultra Battery Pack',         'Battery',       'Intel Super 26 Ultra',       'PowerCell Supply',  950.00, 1850.00, 3, 2, 2

    -- ===================== MacBook =====================
    UNION ALL SELECT 'SCR-MBA-M1',     'MacBook Air M1 A2337 Retina Display',       'Screen',        'Apple MacBook Air M1',       'MacSource PH',     8900.00, 13800.00, 3, 2, 2
    UNION ALL SELECT 'BAT-MBA-M1',     'MacBook Air M1 A2389 Original Battery',     'Battery',       'Apple MacBook Air M1',       'MacSource PH',     2600.00, 4500.00, 5, 3, 2
    UNION ALL SELECT 'SCR-MBA-M2',     'MacBook Air M2 A2681 Liquid Retina Screen', 'Screen',        'Apple MacBook Air M2',       'MacSource PH',    10500.00, 16200.00, 3, 1, 2
    UNION ALL SELECT 'SCR-MBA-M3',     'MacBook Air M3 Liquid Retina Display',      'Screen',        'Apple MacBook Air M3',       'MacSource PH',    11200.00, 17400.00, 2, 0, 2
    UNION ALL SELECT 'BAT-MBA-M3',     'MacBook Air M3 Battery Pack',               'Battery',       'Apple MacBook Air M3',       'MacSource PH',     2950.00, 5100.00, 4, 2, 2
    UNION ALL SELECT 'SCR-MBP14-M1',   'MacBook Pro 14 M1 Liquid Retina XDR Screen','Screen',        'Apple MacBook Pro 14 M1',    'MacSource PH',    14800.00, 22500.00, 2, 1, 2
    UNION ALL SELECT 'BAT-MBP14-M1',   'MacBook Pro 14 M1 A2519 Battery Pack',      'Battery',       'Apple MacBook Pro 14 M1',    'MacSource PH',     3400.00, 5800.00, 4, 2, 2
    UNION ALL SELECT 'SCR-MBP14-M3',   'MacBook Pro 14 M3 Liquid Retina XDR Screen','Screen',        'Apple MacBook Pro 14 M3',    'MacSource PH',    16500.00, 24900.00, 0, 0, 2
    UNION ALL SELECT 'BAT-MBP14-M3',   'MacBook Pro 14 M3 Battery Pack',            'Battery',       'Apple MacBook Pro 14 M3',    'MacSource PH',     3700.00, 6200.00, 3, 1, 2

    -- ===================== Windows Laptops =====================
    UNION ALL SELECT 'SCR-NITRO5-144', 'Acer Nitro 5 15.6 FHD 144Hz IPS Panel',     'Screen',        'Acer Nitro 5',               'LapParts Manila',  3900.00, 6400.00, 4, 2, 2
    UNION ALL SELECT 'BAT-NITRO5-OEM', 'Acer Nitro 5 AP18E8M Battery Pack',         'Battery',       'Acer Nitro 5',               'LapParts Manila',  1850.00, 3200.00, 4, 2, 2
    UNION ALL SELECT 'SCR-SWIFTG14',   'Acer Swift Go 14 OLED Display Panel',       'Screen',        'Acer Swift Go 14',           'LapParts Manila',  4600.00, 7400.00, 3, 1, 2
    UNION ALL SELECT 'BAT-SWIFTG14',   'Acer Swift Go 14 Battery Pack',             'Battery',       'Acer Swift Go 14',           'LapParts Manila',  1900.00, 3300.00, 3, 2, 2
    UNION ALL SELECT 'SCR-ROG-G14',    'ASUS ROG Zephyrus G14 QHD 120Hz Panel',     'Screen',        'ASUS ROG Zephyrus G14',      'LapParts Manila',  5800.00, 9200.00, 2, 1, 2
    UNION ALL SELECT 'FAN-ROG-G14',    'ASUS ROG Zephyrus G14 Dual Cooling Fan',    'Cooling/Fan',   'ASUS ROG Zephyrus G14',      'LapParts Manila',  1250.00, 2400.00, 4, 2, 2
    UNION ALL SELECT 'SCR-TUF-A15',    'ASUS TUF Gaming A15 144Hz IPS Display',     'Screen',        'ASUS TUF Gaming A15',        'LapParts Manila',  3950.00, 6500.00, 4, 2, 2
    UNION ALL SELECT 'BAT-TUF-A15',    'ASUS TUF Gaming A15 90Wh Battery',          'Battery',       'ASUS TUF Gaming A15',        'LapParts Manila',  2100.00, 3600.00, 4, 2, 2
    UNION ALL SELECT 'SCR-ZENB14',     'ASUS Zenbook 14 OLED Display Panel',        'Screen',        'ASUS Zenbook 14',            'LapParts Manila',  5200.00, 8400.00, 3, 1, 2
    UNION ALL SELECT 'BAT-ZENB14',     'ASUS Zenbook 14 75Wh Battery Pack',         'Battery',       'ASUS Zenbook 14',            'LapParts Manila',  1950.00, 3400.00, 4, 2, 2
    UNION ALL SELECT 'SCR-INSP15',     'Dell Inspiron 15 FHD IPS Display',          'Screen',        'Dell Inspiron 15',           'LapParts Manila',  3200.00, 5400.00, 5, 3, 2
    UNION ALL SELECT 'BAT-INSP15',     'Dell Inspiron 15 3-Cell Battery',           'Battery',       'Dell Inspiron 15',           'LapParts Manila',  1600.00, 2900.00, 5, 3, 2
    UNION ALL SELECT 'SCR-XPS13-9310', 'Dell XPS 13 9310 InfinityEdge Display',     'Screen',        'Dell XPS 13 9310',           'LapParts Manila',  7400.00, 11800.00, 2, 1, 2
    UNION ALL SELECT 'BAT-XPS13-9310', 'Dell XPS 13 9310 52Wh Battery Pack',        'Battery',       'Dell XPS 13 9310',           'LapParts Manila',  2200.00, 3900.00, 4, 2, 2
    UNION ALL SELECT 'SCR-PAV15',      'HP Pavilion 15 FHD IPS Display',            'Screen',        'HP Pavilion 15',             'LapParts Manila',  3300.00, 5500.00, 4, 2, 2
    UNION ALL SELECT 'BAT-PAV15',      'HP Pavilion 15 HT03XL Battery Pack',        'Battery',       'HP Pavilion 15',             'LapParts Manila',  1550.00, 2800.00, 5, 3, 2
    UNION ALL SELECT 'SCR-VICTUS16',   'HP Victus 16 144Hz Gaming Display',         'Screen',        'HP Victus 16',               'LapParts Manila',  4400.00, 7200.00, 3, 1, 2
    UNION ALL SELECT 'FAN-VICTUS16',   'HP Victus 16 CPU/GPU Cooling Fan Pair',     'Cooling/Fan',   'HP Victus 16',               'LapParts Manila',  1100.00, 2100.00, 4, 2, 2
    UNION ALL SELECT 'SCR-IDEAPAD5',   'Lenovo IdeaPad Slim 5 FHD Display',         'Screen',        'Lenovo IdeaPad Slim 5',      'LapParts Manila',  3500.00, 5800.00, 4, 2, 2
    UNION ALL SELECT 'BAT-IDEAPAD5',   'Lenovo IdeaPad Slim 5 Battery Pack',        'Battery',       'Lenovo IdeaPad Slim 5',      'LapParts Manila',  1750.00, 3100.00, 4, 2, 2
    UNION ALL SELECT 'SCR-LEGION5P',   'Lenovo Legion 5 Pro 165Hz QHD Display',     'Screen',        'Lenovo Legion 5 Pro',        'LapParts Manila',  6400.00, 10200.00, 2, 1, 2
    UNION ALL SELECT 'FAN-LEGION5P',   'Lenovo Legion 5 Pro Thermal Fan Module',    'Cooling/Fan',   'Lenovo Legion 5 Pro',        'LapParts Manila',  1350.00, 2500.00, 3, 2, 2
    UNION ALL SELECT 'BAT-TP-X1C',     'ThinkPad X1 Carbon 57Wh Internal Battery',  'Battery',       'Lenovo ThinkPad X1 Carbon',  'LapParts Manila',  2350.00, 4100.00, 4, 2, 2

    -- ===================== Desktop PCs =====================
    UNION ALL SELECT 'PSU-ATX-750W',   '750W 80+ Gold Modular ATX Power Supply',    'Board/IC',      'Custom Build ATX Workstation, Custom ATX Workstation, Universal: Desktop', 'TechDistro PH', 3900.00, 5900.00, 4, 2, 2
    UNION ALL SELECT 'PSU-SFX-650W',   '650W 80+ Gold SFX Mini-ITX Power Supply',   'Board/IC',      'Custom Build Mini-ITX Gaming PC, Custom Mini-ITX Gaming PC', 'TechDistro PH', 4200.00, 6400.00, 3, 2, 2
    UNION ALL SELECT 'FAN-ITX-LP',     'Low-Profile Mini-ITX CPU Cooler & Paste',   'Cooling/Fan',   'Custom Build Mini-ITX Gaming PC, Custom Mini-ITX Gaming PC', 'TechDistro PH', 1400.00, 2500.00, 4, 2, 2
    UNION ALL SELECT 'PSU-OPTI-7010',  'Dell OptiPlex 7010 OEM 240W Power Supply',  'Board/IC',      'Dell OptiPlex 7010',         'TechDistro PH',    1800.00, 3200.00, 4, 2, 2
    UNION ALL SELECT 'RAM-DDR4-16G',   '16GB DDR4 3200MHz Desktop Memory Module',   'Storage/RAM',   'Universal: Desktop',         'TechDistro PH',    1950.00, 3200.00, 6, 4, 2

    -- ===================== Gaming Consoles =====================
    UNION ALL SELECT 'HDMI-PS5-PORT',  'PlayStation 5 HDMI 2.1 Port IC & Socket',   'Charging Port', 'Sony PlayStation 5, Sony PlayStation 5 Slim', 'ConsoleParts PH', 850.00, 2200.00, 6, 4, 3
    UNION ALL SELECT 'FAN-PS5-COOL',   'PlayStation 5 23-Blade Internal Fan',       'Cooling/Fan',   'Sony PlayStation 5, Sony PlayStation 5 Slim', 'ConsoleParts PH', 1650.00, 3100.00, 3, 2, 2
    UNION ALL SELECT 'HDMI-XBSX-PORT', 'Xbox Series X HDMI 2.1 Retimer & Port',     'Charging Port', 'Microsoft Xbox Series X',    'ConsoleParts PH',   950.00, 2400.00, 4, 2, 2
    UNION ALL SELECT 'FAN-XBSX-COOL',  'Xbox Series X Top Exhaust Cooling Fan',     'Cooling/Fan',   'Microsoft Xbox Series X',    'ConsoleParts PH',  1500.00, 2800.00, 3, 1, 2
    UNION ALL SELECT 'SCR-NSWOLED',    'Nintendo Switch OLED 7-inch Display',       'Screen',        'Nintendo Nintendo Switch OLED, Nintendo Switch OLED', 'ConsoleParts PH', 3400.00, 5600.00, 3, 2, 2
    UNION ALL SELECT 'CHG-NSWOLED',    'Nintendo Switch OLED USB-C & M92T36 IC',    'Charging Port', 'Nintendo Nintendo Switch OLED, Nintendo Switch OLED', 'ConsoleParts PH', 900.00, 2100.00, 5, 3, 2

    -- ===================== Universal Consumables & Upgrades =====================
    UNION ALL SELECT 'RAM-SODIMM-16G', '16GB DDR4/DDR5 Laptop SO-DIMM Upgrade',     'Storage/RAM',   'Universal: Laptop',          'TechDistro PH',    2100.00, 3500.00, 6, 4, 2
    UNION ALL SELECT 'THRM-PASTE-PRO', 'Thermal Paste & Pad Re-pasting Kit',        'Cooling/Fan',   'Universal: Laptop, Universal: Desktop, Universal: Gaming Console', 'TechDistro PH', 250.00, 650.00, 12, 8, 4
) v;
