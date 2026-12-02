-- ============================================================================
-- HOTEL RESERVATION & BOOKING MANAGEMENT SYSTEM
-- MySQL 8.0+ (MySQL Workbench 8.0) | Riphah BSSE 4th Semester Database Project
--
--
-- HOW TO RUN (MySQL Workbench):
--   1. File > Open SQL Script... > choose this file
--   2. Click the lightning bolt with NOTHING selected.
--   3. Refresh the SCHEMAS panel to see hotel_reservation_db.
--
-- DEMO LOGIN ACCOUNTS (password for all four is  ChangeMe123!  ):
--   admin@hotel.com (ADMIN), staff@hotel.com (STAFF),
--   ali@example.com and ayesha@example.com (CUSTOMER)
-- ============================================================================

DROP DATABASE IF EXISTS hotel_reservation_db;
CREATE DATABASE hotel_reservation_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hotel_reservation_db;

-- ============================================================================
-- 1. TABLES (11)
-- ============================================================================
CREATE TABLE users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(25) UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('ADMIN','STAFF','CUSTOMER') NOT NULL DEFAULT 'CUSTOMER',
  account_status ENUM('ACTIVE','INACTIVE','BLOCKED') NOT NULL DEFAULT 'ACTIVE',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_users_role_status (role, account_status)
) ENGINE=InnoDB;

CREATE TABLE room_types (
  room_type_id INT AUTO_INCREMENT PRIMARY KEY,
  type_name VARCHAR(60) NOT NULL UNIQUE,
  description VARCHAR(500),
  capacity TINYINT UNSIGNED NOT NULL,
  base_price DECIMAL(10,2) NOT NULL,
  CONSTRAINT chk_room_capacity CHECK (capacity BETWEEN 1 AND 12),
  CONSTRAINT chk_room_price CHECK (base_price > 0)
) ENGINE=InnoDB;

CREATE TABLE rooms (
  room_id INT AUTO_INCREMENT PRIMARY KEY,
  room_number VARCHAR(10) NOT NULL UNIQUE,
  room_type_id INT NOT NULL,
  floor_no TINYINT,
  status ENUM('AVAILABLE','MAINTENANCE','INACTIVE') NOT NULL DEFAULT 'AVAILABLE',
  notes VARCHAR(500),
  CONSTRAINT fk_rooms_type FOREIGN KEY (room_type_id)
    REFERENCES room_types (room_type_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_rooms_type_status (room_type_id, status)
) ENGINE=InnoDB;

CREATE TABLE staff_profiles (
  staff_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  job_title VARCHAR(80) NOT NULL,
  hire_date DATE,
  salary DECIMAL(10,2),
  CONSTRAINT fk_staff_user FOREIGN KEY (user_id)
    REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_staff_salary CHECK (salary IS NULL OR salary >= 0)
) ENGINE=InnoDB;

CREATE TABLE reservations (
  reservation_id INT AUTO_INCREMENT PRIMARY KEY,
  booking_code VARCHAR(20) NOT NULL UNIQUE,
  customer_id INT NOT NULL,
  handled_by INT NULL,
  check_in DATE NOT NULL,
  check_out DATE NOT NULL,
  adults TINYINT UNSIGNED NOT NULL DEFAULT 1,
  children TINYINT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('PENDING','CONFIRMED','CHECKED_IN','CHECKED_OUT','CANCELLED','REJECTED')
    NOT NULL DEFAULT 'PENDING',
  special_request VARCHAR(500),
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_res_customer FOREIGN KEY (customer_id)
    REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_res_staff FOREIGN KEY (handled_by)
    REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_res_dates CHECK (check_out > check_in),
  CONSTRAINT chk_res_guests CHECK (adults >= 1),
  INDEX idx_res_dates_status (check_in, check_out, status),
  INDEX idx_res_customer (customer_id)
) ENGINE=InnoDB;

CREATE TABLE reservation_rooms (
  reservation_room_id INT AUTO_INCREMENT PRIMARY KEY,
  reservation_id INT NOT NULL,
  room_id INT NOT NULL,
  nightly_rate DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_rr_reservation FOREIGN KEY (reservation_id)
    REFERENCES reservations (reservation_id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_rr_room FOREIGN KEY (room_id)
    REFERENCES rooms (room_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT uq_res_room UNIQUE (reservation_id, room_id),
  CONSTRAINT chk_rr_rate CHECK (nightly_rate > 0),
  INDEX idx_rr_room (room_id)
) ENGINE=InnoDB;

CREATE TABLE payments (
  payment_id INT AUTO_INCREMENT PRIMARY KEY,
  reservation_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  payment_method ENUM('CASH','CARD','BANK_TRANSFER','ONLINE') NOT NULL,
  payment_status ENUM('PENDING','PAID','FAILED','REFUNDED') NOT NULL DEFAULT 'PENDING',
  transaction_ref VARCHAR(100) UNIQUE,
  paid_at DATETIME NULL,
  received_by INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_payment_res FOREIGN KEY (reservation_id)
    REFERENCES reservations (reservation_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_payment_staff FOREIGN KEY (received_by)
    REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_payment_amount CHECK (amount > 0),
  INDEX idx_payment_res_status (reservation_id, payment_status)
) ENGINE=InnoDB;

CREATE TABLE services (
  service_id INT AUTO_INCREMENT PRIMARY KEY,
  service_name VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(300),
  price DECIMAL(10,2) NOT NULL,
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  CONSTRAINT chk_service_price CHECK (price >= 0)
) ENGINE=InnoDB;

CREATE TABLE reservation_services (
  reservation_service_id INT AUTO_INCREMENT PRIMARY KEY,
  reservation_id INT NOT NULL,
  service_id INT NOT NULL,
  quantity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  unit_price DECIMAL(10,2) NOT NULL,
  service_date DATE NOT NULL,
  CONSTRAINT fk_rs_res FOREIGN KEY (reservation_id)
    REFERENCES reservations (reservation_id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_rs_service FOREIGN KEY (service_id)
    REFERENCES services (service_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_rs_qty CHECK (quantity > 0),
  CONSTRAINT chk_rs_price CHECK (unit_price >= 0),
  INDEX idx_rs_res (reservation_id)
) ENGINE=InnoDB;

CREATE TABLE reviews (
  review_id INT AUTO_INCREMENT PRIMARY KEY,
  reservation_id INT NOT NULL UNIQUE,
  customer_id INT NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comments VARCHAR(1000),
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_review_res FOREIGN KEY (reservation_id)
    REFERENCES reservations (reservation_id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_review_customer FOREIGN KEY (customer_id)
    REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_review_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
  log_id BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action_type VARCHAR(50) NOT NULL,
  table_name VARCHAR(64) NOT NULL,
  record_id BIGINT NULL,
  details VARCHAR(1000),
  logged_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id)
    REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX idx_audit_table_time (table_name, logged_at)
) ENGINE=InnoDB;

-- ============================================================================
-- 2. STORED FUNCTIONS (2)
-- ============================================================================
DELIMITER //
CREATE FUNCTION fn_nights(p_check_in DATE, p_check_out DATE)
RETURNS INT DETERMINISTIC
BEGIN
  RETURN DATEDIFF(p_check_out, p_check_in);
END//

CREATE FUNCTION fn_reservation_total(p_reservation_id INT)
RETURNS DECIMAL(12,2) READS SQL DATA
BEGIN
  DECLARE v_rooms DECIMAL(12,2) DEFAULT 0;
  DECLARE v_services DECIMAL(12,2) DEFAULT 0;
  DECLARE v_nights INT DEFAULT 0;
  SELECT COALESCE(SUM(rr.nightly_rate), 0),
         COALESCE(MAX(fn_nights(r.check_in, r.check_out)), 0)
    INTO v_rooms, v_nights
    FROM reservation_rooms rr
    JOIN reservations r ON r.reservation_id = rr.reservation_id
    WHERE rr.reservation_id = p_reservation_id;
  SELECT COALESCE(SUM(quantity * unit_price), 0) INTO v_services
    FROM reservation_services WHERE reservation_id = p_reservation_id;
  RETURN (v_rooms * v_nights) + v_services;
END//
DELIMITER ;

-- ============================================================================
-- 3. TRIGGERS (5)
-- ============================================================================
DELIMITER //
CREATE TRIGGER trg_reservation_dates_bi BEFORE INSERT ON reservations
FOR EACH ROW
BEGIN
  IF NEW.check_out <= NEW.check_in THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Check-out must be after check-in';
  END IF;
END//

CREATE TRIGGER trg_reservation_dates_bu BEFORE UPDATE ON reservations
FOR EACH ROW
BEGIN
  IF NEW.check_out <= NEW.check_in THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Check-out must be after check-in';
  END IF;
END//

CREATE TRIGGER trg_reservation_room_bi BEFORE INSERT ON reservation_rooms
FOR EACH ROW
BEGIN
  DECLARE v_in DATE;
  DECLARE v_out DATE;
  DECLARE v_status VARCHAR(20);
  SELECT check_in, check_out, status INTO v_in, v_out, v_status
    FROM reservations WHERE reservation_id = NEW.reservation_id;
  IF v_status IN ('CANCELLED','REJECTED','CHECKED_OUT') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot assign a room to this reservation status';
  END IF;
  IF EXISTS (
    SELECT 1 FROM reservation_rooms rr
    JOIN reservations r ON r.reservation_id = rr.reservation_id
    WHERE rr.room_id = NEW.room_id
      AND r.status IN ('PENDING','CONFIRMED','CHECKED_IN')
      AND r.check_in < v_out AND r.check_out > v_in
  ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Room is already reserved for overlapping dates';
  END IF;
END//

CREATE TRIGGER trg_payment_bi BEFORE INSERT ON payments
FOR EACH ROW
BEGIN
  IF NEW.amount <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment amount must be greater than zero';
  END IF;
  IF NEW.payment_status = 'PAID' AND NEW.paid_at IS NULL THEN
    SET NEW.paid_at = CURRENT_TIMESTAMP;
  END IF;
END//

CREATE TRIGGER trg_payment_ai AFTER INSERT ON payments
FOR EACH ROW
BEGIN
  INSERT INTO audit_logs (user_id, action_type, table_name, record_id, details)
  VALUES (NEW.received_by, 'PAYMENT_CREATED', 'payments', NEW.payment_id,
          CONCAT('Reservation ', NEW.reservation_id, ' amount ', NEW.amount));
END//
DELIMITER ;

-- ============================================================================
-- 4. VIEWS (4)
-- ============================================================================
CREATE OR REPLACE VIEW vw_booking_details AS
SELECT r.reservation_id, r.booking_code, r.customer_id, u.full_name AS customer_name,
       u.email, r.check_in, r.check_out, r.created_at,
       fn_nights(r.check_in, r.check_out) AS nights,
       r.adults, r.children, r.status,
       GROUP_CONCAT(DISTINCT rm.room_number ORDER BY rm.room_number SEPARATOR ', ') AS rooms,
       COALESCE(SUM(rr.nightly_rate), 0) AS nightly_room_total
FROM reservations r
JOIN users u ON u.user_id = r.customer_id
LEFT JOIN reservation_rooms rr ON rr.reservation_id = r.reservation_id
LEFT JOIN rooms rm ON rm.room_id = rr.room_id
GROUP BY r.reservation_id, r.booking_code, r.customer_id, u.full_name, u.email,
         r.check_in, r.check_out, r.created_at, r.adults, r.children, r.status;

CREATE OR REPLACE VIEW vw_payment_summary AS
SELECT r.reservation_id, r.booking_code,
       COALESCE(SUM(CASE WHEN p.payment_status = 'PAID' THEN p.amount ELSE 0 END), 0) AS paid_amount,
       COALESCE(SUM(CASE WHEN p.payment_status = 'PENDING' THEN p.amount ELSE 0 END), 0) AS pending_amount
FROM reservations r
LEFT JOIN payments p ON p.reservation_id = r.reservation_id
GROUP BY r.reservation_id, r.booking_code;

CREATE OR REPLACE VIEW vw_room_inventory AS
SELECT rm.room_id, rm.room_number, rt.type_name, rt.capacity, rt.base_price,
       rm.floor_no, rm.status
FROM rooms rm
JOIN room_types rt ON rt.room_type_id = rm.room_type_id;

CREATE OR REPLACE VIEW vw_monthly_revenue AS
SELECT DATE_FORMAT(p.paid_at, '%Y-%m') AS revenue_month,
       SUM(p.amount) AS total_revenue, COUNT(*) AS payment_count
FROM payments p
WHERE p.payment_status = 'PAID'
GROUP BY DATE_FORMAT(p.paid_at, '%Y-%m');

-- ============================================================================
-- 5. STORED PROCEDURES (4)
-- ============================================================================
DELIMITER //
CREATE PROCEDURE sp_search_available_rooms(IN p_check_in DATE, IN p_check_out DATE, IN p_guests INT)
BEGIN
  IF p_check_out <= p_check_in THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid date range';
  END IF;
  SELECT rm.room_id, rm.room_number, rt.type_name, rt.capacity, rt.base_price
  FROM rooms rm
  JOIN room_types rt ON rt.room_type_id = rm.room_type_id
  WHERE rm.status = 'AVAILABLE' AND rt.capacity >= p_guests
    AND NOT EXISTS (
      SELECT 1 FROM reservation_rooms rr
      JOIN reservations r ON r.reservation_id = rr.reservation_id
      WHERE rr.room_id = rm.room_id
        AND r.status IN ('PENDING','CONFIRMED','CHECKED_IN')
        AND r.check_in < p_check_out AND r.check_out > p_check_in
    )
  ORDER BY rt.base_price;
END//

CREATE PROCEDURE sp_update_reservation_status(IN p_reservation_id INT, IN p_status VARCHAR(20), IN p_staff_id INT)
BEGIN
  IF p_status NOT IN ('PENDING','CONFIRMED','CHECKED_IN','CHECKED_OUT','CANCELLED','REJECTED') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid reservation status';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM reservations WHERE reservation_id = p_reservation_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Reservation not found';
  END IF;
  UPDATE reservations SET status = p_status, handled_by = p_staff_id
  WHERE reservation_id = p_reservation_id;
  INSERT INTO audit_logs (user_id, action_type, table_name, record_id, details)
  VALUES (p_staff_id, 'STATUS_UPDATED', 'reservations', p_reservation_id,
          CONCAT('New status: ', p_status));
END//

CREATE PROCEDURE sp_customer_booking_history(IN p_customer_id INT)
BEGIN
  SELECT * FROM vw_booking_details
  WHERE customer_id = p_customer_id
  ORDER BY check_in DESC;
END//

CREATE PROCEDURE sp_monthly_revenue_report(IN p_year INT)
BEGIN
  SELECT revenue_month, total_revenue, payment_count
  FROM vw_monthly_revenue
  WHERE LEFT(revenue_month, 4) = CAST(p_year AS CHAR)
  ORDER BY revenue_month;
END//
DELIMITER ;

-- ============================================================================
-- 6. SAMPLE DATA
-- ============================================================================

-- 6.1 Room types, rooms and services
INSERT INTO room_types (type_name, description, capacity, base_price) VALUES
('Standard', 'Comfortable standard room', 2, 8000.00),
('Deluxe',   'Spacious room with upgraded facilities', 3, 12000.00),
('Suite',    'Premium suite with separate sitting area', 4, 20000.00);

INSERT INTO rooms (room_number, room_type_id, floor_no, status) VALUES
('101', (SELECT room_type_id FROM room_types WHERE type_name = 'Standard'), 1, 'AVAILABLE'),
('102', (SELECT room_type_id FROM room_types WHERE type_name = 'Standard'), 1, 'AVAILABLE'),
('201', (SELECT room_type_id FROM room_types WHERE type_name = 'Deluxe'),   2, 'AVAILABLE'),
('301', (SELECT room_type_id FROM room_types WHERE type_name = 'Suite'),    3, 'AVAILABLE');

INSERT INTO services (service_name, description, price) VALUES
('Breakfast',      'Daily breakfast', 1500.00),
('Airport Pickup', 'One-way airport transfer', 3000.00),
('Laundry',        'Laundry service per order', 800.00);

-- 6.2 Demo users (password for all: ChangeMe123!)
INSERT INTO users (full_name, email, phone, password_hash, role) VALUES
('Admin User',   'admin@hotel.com',     '0300-1111111', '$2y$12$8/xDkbFHQDnGeuWYJEqgL.Ou10OZe0BAXi8kq5IIsvK0S9nhjzQSO', 'ADMIN'),
('Sara Khan',    'staff@hotel.com',     '0300-2222222', '$2y$12$8/xDkbFHQDnGeuWYJEqgL.Ou10OZe0BAXi8kq5IIsvK0S9nhjzQSO', 'STAFF'),
('Ali Raza',     'ali@example.com',     '0300-3333333', '$2y$12$8/xDkbFHQDnGeuWYJEqgL.Ou10OZe0BAXi8kq5IIsvK0S9nhjzQSO', 'CUSTOMER'),
('Ayesha Malik', 'ayesha@example.com',  '0300-4444444', '$2y$12$8/xDkbFHQDnGeuWYJEqgL.Ou10OZe0BAXi8kq5IIsvK0S9nhjzQSO', 'CUSTOMER');

INSERT INTO staff_profiles (user_id, job_title, hire_date, salary) VALUES
(2, 'Front Desk Manager', '2024-03-15', 90000.00);

-- 6.3 Reservations (user_id 3 = Ali, 4 = Ayesha)
INSERT INTO reservations (booking_code, customer_id, handled_by, check_in, check_out, adults, children, status, special_request) VALUES
('BK-2026-0001', 3, NULL, '2026-11-10', '2026-11-13', 2, 0, 'CONFIRMED', 'Late check-in'),
('BK-2026-0002', 4, NULL, '2026-11-20', '2026-11-23', 2, 1, 'CONFIRMED', 'Extra bed'),
('BK-2026-0003', 3, NULL, '2026-12-10', '2026-12-14', 3, 0, 'PENDING',   'High floor'),
('BK-2026-0004', 4, NULL, '2026-12-20', '2026-12-22', 2, 0, 'PENDING',   NULL),
('BK-2026-0005', 3, NULL, '2026-10-05', '2026-10-07', 1, 0, 'CONFIRMED', NULL);

-- Rooms: 1 = 101, 2 = 102, 3 = 201, 4 = 301 (the triggers check for overlapping dates)
INSERT INTO reservation_rooms (reservation_id, room_id, nightly_rate) VALUES
(1, 1,  8000.00),
(2, 3, 12000.00),
(3, 4, 20000.00),
(4, 2,  8000.00),
(5, 1,  8000.00);

-- Staff (user 2) updates statuses through the stored procedure (also writes audit_logs)
CALL sp_update_reservation_status(1, 'CHECKED_OUT', 2);
CALL sp_update_reservation_status(2, 'CHECKED_OUT', 2);
CALL sp_update_reservation_status(3, 'CONFIRMED',   2);
CALL sp_update_reservation_status(5, 'CANCELLED',   2);

INSERT INTO reservation_services (reservation_id, service_id, quantity, unit_price, service_date) VALUES
(1, 1, 3, 1500.00, '2026-11-10'),
(2, 2, 1, 3000.00, '2026-11-20'),
(2, 3, 1,  800.00, '2026-11-21');

INSERT INTO payments (reservation_id, amount, payment_method, payment_status, transaction_ref, paid_at, received_by) VALUES
(1, 28500.00, 'CARD',          'PAID',     'TXN-1001', '2026-11-13 11:00:00', 2),
(2, 39800.00, 'BANK_TRANSFER', 'PAID',     'TXN-1002', '2026-11-23 12:00:00', 2),
(3, 30000.00, 'ONLINE',        'PAID',     'TXN-1003', '2026-12-01 09:15:00', 2),
(3, 50000.00, 'CASH',          'PENDING',  NULL,       NULL,                  2),
(5,  3000.00, 'CARD',          'REFUNDED', 'TXN-1004', NULL,                  2);

INSERT INTO reviews (reservation_id, customer_id, rating, comments) VALUES
(1, 3, 5, 'Excellent stay and very friendly staff.'),
(2, 4, 4, 'Clean room and good service.');

-- ============================================================================
-- 7. PROJECT QUERIES (JOIN, LEFT JOIN, GROUP BY, HAVING, SUBQUERY)
-- ============================================================================
-- A. All rooms
SELECT * FROM vw_room_inventory ORDER BY room_number;

-- B. Reservation details
SELECT * FROM vw_booking_details ORDER BY reservation_id DESC;

-- C. Paid / pending totals per reservation
SELECT * FROM vw_payment_summary;

-- D. Monthly revenue
SELECT * FROM vw_monthly_revenue ORDER BY revenue_month DESC;

-- E. Customers with more than one reservation
SELECT u.user_id, u.full_name, COUNT(r.reservation_id) AS booking_count
FROM users u
JOIN reservations r ON r.customer_id = u.user_id
GROUP BY u.user_id, u.full_name
HAVING COUNT(r.reservation_id) > 1;

-- F. Revenue by payment method
SELECT payment_method, SUM(amount) AS total
FROM payments
WHERE payment_status = 'PAID'
GROUP BY payment_method;

-- G. Room types with room count (LEFT JOIN keeps types that have no rooms)
SELECT rt.type_name, COUNT(rm.room_id) AS room_count
FROM room_types rt
LEFT JOIN rooms rm ON rm.room_type_id = rt.room_type_id
GROUP BY rt.room_type_id, rt.type_name;

-- H. Reservations with no payment
SELECT r.booking_code, r.status
FROM reservations r
LEFT JOIN payments p ON p.reservation_id = r.reservation_id
WHERE p.payment_id IS NULL;

-- I. JOIN: each room with its room type
SELECT rm.room_number, rt.type_name, rt.capacity, rt.base_price, rm.status
FROM rooms AS rm
INNER JOIN room_types AS rt ON rt.room_type_id = rm.room_type_id
ORDER BY rm.room_number;

-- J. Aggregate: count rooms by status
SELECT status, COUNT(*) AS total_rooms
FROM rooms
GROUP BY status;

-- K. Subquery: room types priced above the average base price
SELECT type_name, base_price
FROM room_types
WHERE base_price > (SELECT AVG(base_price) FROM room_types);

-- L. Function tests
SELECT fn_nights('2026-12-01', '2026-12-04') AS sample_nights;
SELECT reservation_id, booking_code, fn_reservation_total(reservation_id) AS total_bill
FROM reservations
ORDER BY reservation_id;

-- M. Stored procedure tests
CALL sp_search_available_rooms('2026-12-10', '2026-12-12', 2);
CALL sp_customer_booking_history(3);
CALL sp_monthly_revenue_report(2026);

-- N. Audit trail written by the triggers and procedures
SELECT * FROM audit_logs ORDER BY logged_at DESC, log_id DESC;

-- ============================================================================
-- 8. CRUD DEMONSTRATION (creates, reads, updates and deletes a test service)
-- ============================================================================
-- CREATE
INSERT INTO services (service_name, description, price)
VALUES ('Spa Access', 'Spa and sauna access per person', 2500.00);
-- READ
SELECT * FROM services WHERE service_name = 'Spa Access';
-- UPDATE
UPDATE services SET price = 3000.00 WHERE service_name = 'Spa Access';
SELECT service_name, price FROM services WHERE service_name = 'Spa Access';
-- DELETE
DELETE FROM services WHERE service_name = 'Spa Access';
SELECT COUNT(*) AS spa_rows_left FROM services WHERE service_name = 'Spa Access';

-- ============================================================================
-- 9. STRUCTURE VERIFICATION
-- ============================================================================
-- Expect 11 base tables
SELECT COUNT(*) AS total_tables
FROM information_schema.tables
WHERE table_schema = 'hotel_reservation_db' AND table_type = 'BASE TABLE';

SHOW TABLES;

-- Expect 4 views
SHOW FULL TABLES WHERE Table_type = 'VIEW';

-- Expect 5 triggers
SHOW TRIGGERS;

-- Expect 4 procedures
SELECT ROUTINE_NAME, ROUTINE_TYPE
FROM information_schema.routines
WHERE routine_schema = 'hotel_reservation_db' AND routine_type = 'PROCEDURE'
ORDER BY ROUTINE_NAME;

-- Expect 2 functions
SELECT ROUTINE_NAME, ROUTINE_TYPE
FROM information_schema.routines
WHERE routine_schema = 'hotel_reservation_db' AND routine_type = 'FUNCTION'
ORDER BY ROUTINE_NAME;

-- ============================================================================
-- 10. TRIGGER PROOF (optional: run ONE line at a time, each should show an error)
-- ============================================================================
-- Overlapping booking of room 301 (already booked 10-14 Dec):
-- INSERT INTO reservations (booking_code, customer_id, check_in, check_out) VALUES ('BK-TEST-1', 4, '2026-12-11', '2026-12-12');
-- INSERT INTO reservation_rooms (reservation_id, room_id, nightly_rate) VALUES (LAST_INSERT_ID(), 4, 20000.00);
-- Invalid dates:
-- INSERT INTO reservations (booking_code, customer_id, check_in, check_out) VALUES ('BK-TEST-2', 4, '2026-12-12', '2026-12-10');
