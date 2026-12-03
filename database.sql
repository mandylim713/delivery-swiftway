-- ============================================================
--  Swift-Way Delivery — delivery.swift-waylogistics.online
--  Database Schema (swiftway_delivery · MySQL 8 / MariaDB 10.3+ / Railway Ready)
-- ============================================================

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_settings (
    setting_key VARCHAR(64) PRIMARY KEY,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS parcels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tracking_number VARCHAR(32) NOT NULL UNIQUE,
    carrier VARCHAR(32) NOT NULL DEFAULT 'swiftway',
    sender_name VARCHAR(120) NOT NULL,
    sender_phone VARCHAR(30),
    sender_email VARCHAR(120),
    sender_address TEXT NOT NULL,
    recipient_name VARCHAR(120) NOT NULL,
    recipient_phone VARCHAR(30),
    recipient_email VARCHAR(120),
    recipient_address TEXT NOT NULL,
    current_location VARCHAR(160),
    weight DECIMAL(8,2),
    pieces INT DEFAULT 1,
    shipping_cost VARCHAR(40),
    description TEXT,
    service_type ENUM('standard','express','overnight','freight') DEFAULT 'standard',
    status ENUM('pending','picked_up','in_transit','out_for_delivery','delivered','failed','returned') DEFAULT 'pending',
    estimated_delivery DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_parcels_status (status),
    INDEX idx_parcels_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tracking_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parcel_id INT NOT NULL,
    status VARCHAR(120) NOT NULL,
    location VARCHAR(160),
    description TEXT,
    event_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parcel_id) REFERENCES parcels(id) ON DELETE CASCADE,
    INDEX idx_events_parcel_time (parcel_id, event_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default site settings
INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES
('site_name', 'Swift-Way Delivery'),
('site_domain', 'delivery.swift-waylogistics.online'),
('site_tagline', 'Multi-Carrier Global Dispatch & Live Tracking'),
('support_email', 'support@swift-waylogistics.online'),
('support_phone', '+1 (800) 555-0194'),
('office_address', '420 Commerce Plaza, Dallas, TX 75201'),
('office_hours', 'Mon–Sat: 7:00 AM – 9:00 PM'),
('tracking_prefix', 'SWL');

-- Default admin account: admin / admin123
INSERT IGNORE INTO admins (username, password, full_name) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Operations Admin');

-- Sample shipments
INSERT IGNORE INTO parcels
(tracking_number, carrier, sender_name, sender_phone, sender_email, sender_address, recipient_name, recipient_phone, recipient_email, recipient_address, current_location, weight, pieces, shipping_cost, description, service_type, status, estimated_delivery)
VALUES
('SWL202600001', 'swiftway', 'Marcus Sterling', '+1 (214) 555-0142', 'm.sterling@example.com', '420 Commerce Plaza, Dallas, TX 75201, USA', 'Elena Vance', '+1 (212) 555-0188', 'elena.vance@example.com', '88 Hudson Yards, New York, NY 10001, USA', 'Memphis Regional Air Hub, TN', 4.20, 1, '$84.00', 'Commercial Electronics — Precision Diagnostic Unit', 'express', 'in_transit', DATE_ADD(CURDATE(), INTERVAL 2 DAY)),
('DHL202600002', 'dhl', 'Clara Lindqvist', '+44 20 7946 0921', 'clara@nordictrade.co.uk', '14 Bishopsgate, London EC2N 4BQ, UK', 'David Okafor', '+1 (404) 555-0165', 'd.okafor@example.com', '250 Peachtree St NW, Atlanta, GA 30303, USA', 'Atlanta Downtown Delivery Hub, GA', 1.40, 1, '$125.00', 'Priority Legal & Trade Documentation', 'overnight', 'out_for_delivery', CURDATE()),
('FDX202600003', 'fedex', 'Kenji Takahashi', '+1 (310) 555-0129', 'k.takahashi@pacificgoods.com', '900 Wilshire Blvd, Los Angeles, CA 90017, USA', 'Sophia Morales', '+1 (305) 555-0174', 'sophia.m@example.com', '1200 Brickell Ave, Miami, FL 33131, USA', 'Miami Brickell Station, FL', 18.50, 3, '$210.00', 'Retail Apparel & Sample Collection (3 Cartons)', 'freight', 'delivered', DATE_SUB(CURDATE(), INTERVAL 1 DAY));

INSERT INTO tracking_events (parcel_id, status, location, description, event_time)
SELECT p.id, 'Shipment Created', 'Dallas Commerce Hub, TX', 'Waybill issued and shipment manifest registered', DATE_SUB(NOW(), INTERVAL 36 HOUR)
FROM parcels p WHERE p.tracking_number = 'SWL202600001'
AND NOT EXISTS (SELECT 1 FROM tracking_events te WHERE te.parcel_id = p.id);

INSERT INTO tracking_events (parcel_id, status, location, description, event_time)
SELECT p.id, 'Picked Up', 'Dallas Commerce Hub, TX', 'Collected by Swift-Way Express courier and scanned into dispatch', DATE_SUB(NOW(), INTERVAL 28 HOUR)
FROM parcels p WHERE p.tracking_number = 'SWL202600001'
AND (SELECT COUNT(*) FROM tracking_events te WHERE te.parcel_id = p.id) = 1;

INSERT INTO tracking_events (parcel_id, status, location, description, event_time)
SELECT p.id, 'Departed Origin Facility', 'DFW Air Cargo Terminal, TX', 'Loaded onto priority air freight corridor', DATE_SUB(NOW(), INTERVAL 16 HOUR)
FROM parcels p WHERE p.tracking_number = 'SWL202600001'
AND (SELECT COUNT(*) FROM tracking_events te WHERE te.parcel_id = p.id) = 2;

INSERT INTO tracking_events (parcel_id, status, location, description, event_time)
SELECT p.id, 'In Transit — Sorting Hub', 'Memphis Regional Air Hub, TN', 'Cleared regional sorting; scheduled for New York line-haul', DATE_SUB(NOW(), INTERVAL 4 HOUR)
FROM parcels p WHERE p.tracking_number = 'SWL202600001'
AND (SELECT COUNT(*) FROM tracking_events te WHERE te.parcel_id = p.id) = 3;

INSERT INTO tracking_events (parcel_id, status, location, description, event_time)
SELECT p.id, 'Shipment Created', 'London Heathrow Gateway, UK', 'International overnight waybill created', DATE_SUB(NOW(), INTERVAL 30 HOUR)
FROM parcels p WHERE p.tracking_number = 'DHL202600002'
AND NOT EXISTS (SELECT 1 FROM tracking_events te WHERE te.parcel_id = p.id);

INSERT INTO tracking_events (parcel_id, status, location, description, event_time)
SELECT p.id, 'Customs Cleared', 'Hartsfield-Jackson International Hub, GA', 'Import customs inspection completed and released', DATE_SUB(NOW(), INTERVAL 10 HOUR)
FROM parcels p WHERE p.tracking_number = 'DHL202600002'
AND (SELECT COUNT(*) FROM tracking_events te WHERE te.parcel_id = p.id) = 1;

INSERT INTO tracking_events (parcel_id, status, location, description, event_time)
SELECT p.id, 'Out for Delivery', 'Atlanta Downtown Delivery Hub, GA', 'With courier vehicle #SW-408 for final delivery today', DATE_SUB(NOW(), INTERVAL 2 HOUR)
FROM parcels p WHERE p.tracking_number = 'DHL202600002'
AND (SELECT COUNT(*) FROM tracking_events te WHERE te.parcel_id = p.id) = 2;

INSERT INTO tracking_events (parcel_id, status, location, description, event_time)
SELECT p.id, 'Shipment Created', 'Los Angeles Freight Terminal, CA', '3-piece freight consignment registered', DATE_SUB(NOW(), INTERVAL 96 HOUR)
FROM parcels p WHERE p.tracking_number = 'FDX202600003'
AND NOT EXISTS (SELECT 1 FROM tracking_events te WHERE te.parcel_id = p.id);

INSERT INTO tracking_events (parcel_id, status, location, description, event_time)
SELECT p.id, 'In Transit', 'Houston Freight Interchange, TX', 'Consignment transferred to Southeast freight corridor', DATE_SUB(NOW(), INTERVAL 48 HOUR)
FROM parcels p WHERE p.tracking_number = 'FDX202600003'
AND (SELECT COUNT(*) FROM tracking_events te WHERE te.parcel_id = p.id) = 1;

INSERT INTO tracking_events (parcel_id, status, location, description, event_time)
SELECT p.id, 'Delivered', 'Miami Brickell Station, FL', 'Signed and received by Sophia Morales (Front Desk)', DATE_SUB(NOW(), INTERVAL 18 HOUR)
FROM parcels p WHERE p.tracking_number = 'FDX202600003'
AND (SELECT COUNT(*) FROM tracking_events te WHERE te.parcel_id = p.id) = 2;
