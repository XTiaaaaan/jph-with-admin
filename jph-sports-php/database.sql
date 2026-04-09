-- ============================================================
--  JPH Sports Complex – Full Database Schema (v3)
--  Includes original tables + admin panel + email verification
--  Import via phpMyAdmin or: mysql -u root -p < database.sql
--
--  !! IMPORTANT: If you get errors like "Table 'admins' doesn't exist",
--  you imported an older version of this file. Drop the database and
--  re-import this complete file:
--    1. In phpMyAdmin: drop 'jph_sports', then import this file.
--    2. Or run: mysql -u root -p -e "DROP DATABASE IF EXISTS jph_sports;"
--               mysql -u root -p < database.sql
--
--  Admin login is now done through the MAIN login page (login.php).
--  Use admin email (e.g. admin@jph.com) and password to access admin panel.
-- ============================================================
 
CREATE DATABASE IF NOT EXISTS jph_sports CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE jph_sports;
 
-- ============================================================
-- USERS
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    first_name         VARCHAR(80)  NOT NULL,
    last_name          VARCHAR(80)  NOT NULL,
    email              VARCHAR(160) NOT NULL UNIQUE,
    phone              VARCHAR(20)  DEFAULT NULL,
    password_hash      VARCHAR(255) NOT NULL,
    email_verified     TINYINT(1)   DEFAULT 0,
    is_student         TINYINT(1)   DEFAULT 0,
    student_verified   TINYINT(1)   DEFAULT 0,
    student_id_number  VARCHAR(60)  DEFAULT NULL,
    school_name        VARCHAR(160) DEFAULT NULL,
    created_at         TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at         TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
 
-- ============================================================
-- EMAIL VERIFICATIONS
-- ============================================================
CREATE TABLE IF NOT EXISTS email_verifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    email      VARCHAR(255) NOT NULL,
    token      VARCHAR(64)  NOT NULL,
    expires_at DATETIME     NOT NULL,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
 
-- ============================================================
-- BOOKINGS
-- ============================================================
CREATE TABLE IF NOT EXISTS bookings (
    id            INT          AUTO_INCREMENT PRIMARY KEY,
    user_id       INT          NOT NULL,
    court_name    VARCHAR(120) NOT NULL,
    sport         VARCHAR(60)  NOT NULL,
    booking_date  DATE         NOT NULL,
    time_slot     VARCHAR(60)  NOT NULL,
    venue_type    VARCHAR(80)  DEFAULT NULL,
    base_price    DECIMAL(10,2) NOT NULL,
    equipment_fee DECIMAL(10,2) DEFAULT 100.00,
    vat_amount    DECIMAL(10,2) DEFAULT 0.00,
    discount_code VARCHAR(40)  DEFAULT NULL,
    discount_amt  DECIMAL(10,2) DEFAULT 0.00,
    total_amount  DECIMAL(10,2) NOT NULL,
    status        ENUM('pending','confirmed','cancelled','completed') DEFAULT 'pending',
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
 
-- ============================================================
-- PAYMENTS
-- ============================================================
CREATE TABLE IF NOT EXISTS payments (
    id              INT          AUTO_INCREMENT PRIMARY KEY,
    booking_id      INT          NOT NULL,
    user_id         INT          NOT NULL,
    payment_method  ENUM('gcash','paymaya','paypal','bank') NOT NULL,
    amount          DECIMAL(10,2) NOT NULL,
    receipt_email   VARCHAR(160) DEFAULT NULL,
    proof_filename  VARCHAR(255) DEFAULT NULL,
    discount_code   VARCHAR(40)  DEFAULT NULL,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    status          ENUM('pending','paid','refunded','failed') DEFAULT 'pending',
    reference_no    VARCHAR(40)  DEFAULT NULL,
    paid_at         TIMESTAMP    NULL DEFAULT NULL,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE
) ENGINE=InnoDB;
 
-- ============================================================
-- SUPPORT TICKETS
-- ============================================================
CREATE TABLE IF NOT EXISTS support_tickets (
    id         INT          AUTO_INCREMENT PRIMARY KEY,
    user_id    INT          NOT NULL,
    subject    VARCHAR(200) NOT NULL,
    category   VARCHAR(80)  DEFAULT NULL,
    message    TEXT         NOT NULL,
    status     ENUM('open','in_progress','resolved','closed') DEFAULT 'open',
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
 
-- ============================================================
-- SCHEDULES
-- ============================================================
CREATE TABLE IF NOT EXISTS schedules (
    id          INT          AUTO_INCREMENT PRIMARY KEY,
    court_id    VARCHAR(30)  NOT NULL,
    court_name  VARCHAR(120) NOT NULL,
    sport       VARCHAR(60)  NOT NULL,
    slot_date   DATE         NOT NULL,
    time_slot   VARCHAR(60)  NOT NULL,
    hour_index  INT          NOT NULL,
    is_occupied TINYINT(1)   DEFAULT 0,
    booking_id  INT          DEFAULT NULL,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL
) ENGINE=InnoDB;
 
-- ============================================================
-- ANNOUNCEMENTS
-- ============================================================
CREATE TABLE IF NOT EXISTS announcements (
    id         INT          AUTO_INCREMENT PRIMARY KEY,
    title      VARCHAR(200) NOT NULL,
    body       TEXT         NOT NULL,
    badge_type  VARCHAR(40)  DEFAULT 'Important',
    badge_color VARCHAR(40)  DEFAULT 'bg-yellow text-dark',
    icon       VARCHAR(60)  DEFAULT 'bi-megaphone-fill',
    post_date  DATE         NOT NULL,
    is_active  TINYINT(1)   DEFAULT 1,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
 
-- ============================================================
-- ADMINS
-- ============================================================
CREATE TABLE IF NOT EXISTS admins (
    id            INT          AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(80)  NOT NULL UNIQUE,
    full_name     VARCHAR(160) NOT NULL,
    email         VARCHAR(160) DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin','super_admin') DEFAULT 'admin',
    is_active     TINYINT(1)   DEFAULT 1,
    last_login    TIMESTAMP    NULL DEFAULT NULL,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
 
-- ============================================================
-- DISCOUNT CODES
-- ============================================================
CREATE TABLE IF NOT EXISTS discount_codes (
    id               INT           AUTO_INCREMENT PRIMARY KEY,
    code             VARCHAR(40)   NOT NULL UNIQUE,
    discount_type    ENUM('percentage','fixed') NOT NULL DEFAULT 'percentage',
    discount_value   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    min_order_amount DECIMAL(10,2) DEFAULT 0.00,
    max_uses         INT           DEFAULT 0,
    used_count       INT           DEFAULT 0,
    expires_at       DATETIME      DEFAULT NULL,
    is_active        TINYINT(1)    DEFAULT 1,
    description      VARCHAR(255)  DEFAULT NULL,
    created_at       TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
 
-- ============================================================
-- SEED DATA
-- ============================================================
 
-- Users (password: 123456) — email_verified = 1 so they can log in
INSERT IGNORE INTO users (first_name, last_name, email, phone, password_hash, email_verified) VALUES
('Test', 'User', 'test@user.com', '09389382916',
 '$2y$12$V0RFoIfKDt.YgHsOMdJgcuGWafl8WooO0cJG5WL/IS9cqkqnXjgaK', 1);
 
-- User (password: Demo1234!)
INSERT IGNORE INTO users (first_name, last_name, email, phone, password_hash, email_verified) VALUES
('Christian Joshua', 'Lacerna', 'demo@jph.com', '09389382916',
 '$2y$12$8aoB/uBD6bxVf2QxUy/RLO.5G9ep1jD5spcAAFskwT0brf8t98.gi', 1);
 
-- Admin accounts (password for both: 123456 — CHANGE AFTER FIRST LOGIN)
INSERT IGNORE INTO admins (username, full_name, email, password_hash, role) VALUES
('superadmin', 'Super Administrator', 'superadmin@jph.com',
 '$2y$12$V0RFoIfKDt.YgHsOMdJgcuGWafl8WooO0cJG5WL/IS9cqkqnXjgaK',
 'super_admin');
 
INSERT IGNORE INTO admins (username, full_name, email, password_hash, role) VALUES
('admin', 'JPH Admin', 'admin@jph.com',
 '$2y$12$uXRHr1e3Lb3Vdr3tqTxC5.kM0IX1nLImKlFYyUMNLUm2.ZkCBC8da',
 'admin');
 
-- Announcements
INSERT IGNORE INTO announcements (title, body, badge_type, badge_color, icon, post_date) VALUES
('Court Maintenance Schedule',
 'Basketball Court #3 will be undergoing maintenance from March 25-27. We apologize for any inconvenience.',
 'Important', 'bg-yellow text-dark', 'bi-megaphone-fill', '2026-03-22'),
('Monthly Tournament — April 2026',
 'Sign up for our upcoming monthly badminton and basketball tournament. Limited slots available!',
 'Event', 'bg-success', 'bi-star-fill', '2026-04-05');
 
-- Bookings
INSERT IGNORE INTO bookings (user_id, court_name, sport, booking_date, time_slot, base_price, equipment_fee, vat_amount, total_amount, status) VALUES
(1, 'Basketball & Volleyball Court #1', 'basketball', '2026-04-10', '9:00 AM - 10:00 AM', 200.00, 100.00, 36.00, 336.00, 'confirmed'),
(1, 'Badminton Court #2', 'badminton', '2026-04-15', '3:00 PM - 4:00 PM', 300.00, 100.00, 48.00, 448.00, 'confirmed'),
(1, 'Tennis Court 1', 'tennis', '2026-03-15', '6:00 PM - 7:00 PM', 300.00, 100.00, 48.00, 448.00, 'completed'),
(1, 'Volleyball Court 1', 'volleyball', '2026-03-01', '2:00 PM - 3:00 PM', 200.00, 100.00, 36.00, 336.00, 'cancelled');
 
-- Payments
INSERT IGNORE INTO payments (booking_id, user_id, payment_method, amount, receipt_email, status, reference_no, paid_at) VALUES
(1, 1, 'gcash',   336.00, 'test@user.com', 'paid',     'JPH-20260410-001', NOW()),
(2, 1, 'paymaya', 448.00, 'test@user.com', 'paid',     'JPH-20260415-002', NOW()),
(3, 1, 'gcash',   448.00, 'test@user.com', 'paid',     'JPH-20260315-003', NOW()),
(4, 1, 'bank',    336.00, 'test@user.com', 'refunded', 'JPH-20260301-004', NOW());
 
-- Discount codes
INSERT IGNORE INTO discount_codes (code, discount_type, discount_value, min_order_amount, max_uses, expires_at, description) VALUES
('WELCOME20',  'percentage', 20.00, 0.00,   0,  NULL,                    'New user welcome discount'),
('SAVE50',     'fixed',      50.00, 300.00, 100, '2026-12-31 23:59:59', 'Flat 50 off orders over 300'),
('STUDENT15',  'percentage', 15.00, 0.00,   0,  '2026-06-30 23:59:59', 'Student discount code'),
('SUMMER2026', 'percentage', 10.00, 200.00, 50, '2026-08-31 23:59:59', 'Summer season promo');