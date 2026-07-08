-- =====================================================================
-- Velocity Karting Club - Online Membership System
-- Database schema (MySQL / MariaDB)
-- Import this file FIRST, then import seed.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS velocity_karting
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE velocity_karting;

-- ---------------------------------------------------------------------
-- Membership tiers
-- ---------------------------------------------------------------------
CREATE TABLE membership_tiers (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(50)  NOT NULL,
  annual_fee  DECIMAL(8,2) NOT NULL,
  description VARCHAR(255) NOT NULL,
  perks       TEXT         NOT NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Users (members + administrators)
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username          VARCHAR(50)  NOT NULL UNIQUE,
  email             VARCHAR(120) NOT NULL UNIQUE,
  password          VARCHAR(255) NOT NULL,
  full_name         VARCHAR(120) NOT NULL,
  phone             VARCHAR(20)  NOT NULL,
  ic_no             VARCHAR(14)  NOT NULL,
  dob               DATE         DEFAULT NULL,
  address           VARCHAR(255) DEFAULT NULL,
  role              ENUM('member','admin') NOT NULL DEFAULT 'member',
  tier_id           INT UNSIGNED DEFAULT NULL,
  membership_expiry DATE         DEFAULT NULL,
  status            ENUM('active','inactive') NOT NULL DEFAULT 'active',
  remember_token    VARCHAR(64)  DEFAULT NULL,
  created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_tier FOREIGN KEY (tier_id)
    REFERENCES membership_tiers (id) ON DELETE SET NULL,
  INDEX idx_users_name (full_name),
  INDEX idx_users_role (role)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Membership fee payments
-- ---------------------------------------------------------------------
CREATE TABLE payments (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED NOT NULL,
  tier_id      INT UNSIGNED NOT NULL,
  amount       DECIMAL(8,2) NOT NULL,
  method       ENUM('fpx','card') NOT NULL,
  reference_no VARCHAR(30)  NOT NULL UNIQUE,
  status       ENUM('paid','pending','failed') NOT NULL DEFAULT 'paid',
  paid_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_payments_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_payments_tier FOREIGN KEY (tier_id)
    REFERENCES membership_tiers (id),
  INDEX idx_payments_status (status)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Track session bookings
-- ---------------------------------------------------------------------
CREATE TABLE bookings (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED NOT NULL,
  booking_date DATE         NOT NULL,
  time_slot    VARCHAR(20)  NOT NULL,
  kart_type    ENUM('standard','junior','pro') NOT NULL DEFAULT 'standard',
  status       ENUM('booked','completed','cancelled') NOT NULL DEFAULT 'booked',
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_bookings_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE,
  INDEX idx_bookings_date (booking_date)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Lap time records (for the leaderboard)
-- ---------------------------------------------------------------------
CREATE TABLE lap_times (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED NOT NULL,
  session_date DATE         NOT NULL,
  lap_time_ms  INT UNSIGNED NOT NULL,
  recorded_by  INT UNSIGNED DEFAULT NULL,
  notes        VARCHAR(150) DEFAULT NULL,
  CONSTRAINT fk_laptimes_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_laptimes_admin FOREIGN KEY (recorded_by)
    REFERENCES users (id) ON DELETE SET NULL,
  INDEX idx_laptimes_time (lap_time_ms)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Staff directory (public page)
-- ---------------------------------------------------------------------
CREATE TABLE staff (
  id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name     VARCHAR(120) NOT NULL,
  position VARCHAR(80)  NOT NULL,
  email    VARCHAR(120) NOT NULL,
  phone    VARCHAR(20)  NOT NULL,
  photo    VARCHAR(120) DEFAULT NULL
) ENGINE=InnoDB;

-- =====================================================================
-- Base data
-- =====================================================================

INSERT INTO membership_tiers (name, annual_fee, description, perks) VALUES
('Rookie', 120.00, 'Entry level membership for casual karters.',
 '10% discount on track sessions; Free helmet rental; Member-only events'),
('Racer', 250.00, 'For regular drivers who want more track time.',
 '20% discount on track sessions; Free helmet & suit rental; Priority booking; Member-only events'),
('Pro', 480.00, 'Serious racers. Maximum perks and priority.',
 '35% discount on track sessions; Free full gear rental; Priority booking; Free lap timing analysis; Pit garage access; Member-only events');

-- Default admin account. Username: admin  Password: Admin@123
-- Default demo member.   Username: demo   Password: Demo@123
-- (password hashes are generated by PHP password_hash() - see seed.sql)

INSERT INTO staff (name, position, email, phone, photo) VALUES
('Ahmad Faizal bin Rahman', 'Club Manager',       'faizal@velocitykarting.my',  '03-5544 1200', NULL),
('Siti Nurhaliza binti Omar', 'Membership Officer','nurhaliza@velocitykarting.my','03-5544 1201', NULL),
('Lim Wei Jian', 'Track Marshal & Safety Officer', 'weijian@velocitykarting.my', '03-5544 1202', NULL),
('Priya a/p Subramaniam', 'Race Coach',            'priya@velocitykarting.my',   '03-5544 1203', NULL),
('Mohd Hafiz bin Ismail', 'Kart Technician',       'hafiz@velocitykarting.my',   '03-5544 1204', NULL);
