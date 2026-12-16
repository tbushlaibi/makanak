-- ============================================================
-- Makanak - Hall Booking Platform
-- ITCS330 Database Driven Websites - Course Project
--
-- How to use:
--   1. Start Apache and MySQL in the XAMPP Control Panel
--   2. Open http://localhost/phpmyadmin
--   3. Click "Import", choose this file, then click "Import" (Go)
--
-- This file creates the database, all tables and some test data.
-- Running it again resets the database to this starting state.
-- ============================================================

DROP DATABASE IF EXISTS makanak;
CREATE DATABASE makanak CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE makanak;

-- ------------------------------------------------------------
-- USERS: customers, hall owners and administrators
-- ------------------------------------------------------------
CREATE TABLE users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(100) NOT NULL,
    email       VARCHAR(100) NOT NULL UNIQUE,
    phone       VARCHAR(20)  NOT NULL,
    password    VARCHAR(255) NOT NULL,            -- stored as a hash, never plain text
    role        ENUM('customer','owner','admin') NOT NULL DEFAULT 'customer',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
-- HALLS: each hall belongs to one owner (1:N)
-- ------------------------------------------------------------
CREATE TABLE halls (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    owner_id     INT NOT NULL,
    name         VARCHAR(100) NOT NULL,
    governorate  ENUM('Capital','Muharraq','Northern','Southern') NOT NULL,
    area         VARCHAR(100) NOT NULL,           -- e.g. Riffa, Saar, Juffair
    capacity     INT NOT NULL,
    price        DECIMAL(10,3) NOT NULL,          -- price per booking in BHD
    description  TEXT,
    image        VARCHAR(255) DEFAULT NULL,       -- file name inside the uploads/ folder
    status       ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Indexes used by search and filter (Scalability & Optimization requirement)
CREATE INDEX idx_halls_governorate ON halls(governorate);
CREATE INDEX idx_halls_price       ON halls(price);
CREATE INDEX idx_halls_capacity    ON halls(capacity);
CREATE INDEX idx_halls_status      ON halls(status);

-- ------------------------------------------------------------
-- FACILITIES and HALL_FACILITIES (M:N)
-- A hall has many facilities, a facility is found in many halls.
-- ------------------------------------------------------------
CREATE TABLE facilities (
    id    INT AUTO_INCREMENT PRIMARY KEY,
    name  VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE hall_facilities (
    hall_id      INT NOT NULL,
    facility_id  INT NOT NULL,
    PRIMARY KEY (hall_id, facility_id),           -- composite key
    FOREIGN KEY (hall_id)     REFERENCES halls(id)      ON DELETE CASCADE,
    FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- OCCASION_TYPES and HALL_OCCASIONS (M:N)
-- ------------------------------------------------------------
CREATE TABLE occasion_types (
    id    INT AUTO_INCREMENT PRIMARY KEY,
    name  VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE hall_occasions (
    hall_id      INT NOT NULL,
    occasion_id  INT NOT NULL,
    PRIMARY KEY (hall_id, occasion_id),
    FOREIGN KEY (hall_id)     REFERENCES halls(id)          ON DELETE CASCADE,
    FOREIGN KEY (occasion_id) REFERENCES occasion_types(id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- BOOKINGS: a customer books a hall for a date and slot
-- (associative entity between USERS (customer) and HALLS)
-- ------------------------------------------------------------
CREATE TABLE bookings (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    hall_id      INT NOT NULL,
    customer_id  INT NOT NULL,
    occasion_id  INT NOT NULL,
    event_date   DATE NOT NULL,
    time_slot    ENUM('Morning','Evening') NOT NULL,
    guests       INT NOT NULL,
    notes        TEXT,
    status       ENUM('pending','accepted','rejected','cancelled') NOT NULL DEFAULT 'pending',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hall_id)     REFERENCES halls(id)          ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES users(id)          ON DELETE CASCADE,
    FOREIGN KEY (occasion_id) REFERENCES occasion_types(id)
);

-- Used by the availability calendar and double-booking check
CREATE INDEX idx_bookings_hall_date ON bookings(hall_id, event_date);

-- ------------------------------------------------------------
-- BLOCKED_DATES: days the owner marks as unavailable
-- ------------------------------------------------------------
CREATE TABLE blocked_dates (
    hall_id       INT  NOT NULL,
    blocked_date  DATE NOT NULL,
    PRIMARY KEY (hall_id, blocked_date),
    FOREIGN KEY (hall_id) REFERENCES halls(id) ON DELETE CASCADE
);

-- ============================================================
-- TEST DATA
-- All test accounts use the password:  Password123
-- (for local testing only)
-- ============================================================
INSERT INTO users (full_name, email, phone, password, role) VALUES
('Site Admin',     'admin@makanak.bh',    '33000000', '$2y$10$3zSC7kfu0cDMEllebdQLp.x5lK53Bl7zv1RgKo9cj3yLFYs4rQQge', 'admin'),
('Ahmed Owner',    'owner@makanak.bh',    '33111111', '$2y$10$3zSC7kfu0cDMEllebdQLp.x5lK53Bl7zv1RgKo9cj3yLFYs4rQQge', 'owner'),
('Fatima Customer','customer@makanak.bh', '33222222', '$2y$10$3zSC7kfu0cDMEllebdQLp.x5lK53Bl7zv1RgKo9cj3yLFYs4rQQge', 'customer');

INSERT INTO facilities (name) VALUES
('Parking'), ('Air Conditioning'), ('Catering'), ('Stage'),
('Sound System'), ('Separate Ladies Section'), ('Prayer Room'), ('Wheelchair Access');

INSERT INTO occasion_types (name) VALUES
('Wedding'), ('Condolence (Fatiha)'), ('Graduation'), ('Family Gathering'), ('Engagement'), ('Other');

INSERT INTO halls (owner_id, name, governorate, area, capacity, price, description, status) VALUES
(2, 'Al Nakheel Hall', 'Northern', 'Saar',  400, 850.000, 'Large hall with a garden entrance, suitable for weddings and big family events.', 'approved'),
(2, 'Pearl Hall',      'Muharraq', 'Busaiteen', 150, 300.000, 'Medium hall close to the airport road, good for graduations and gatherings.', 'approved'),
(2, 'Riffa Majlis',    'Southern', 'Riffa', 100, 150.000, 'Traditional majlis style hall, suitable for condolences and small gatherings.', 'pending');

INSERT INTO hall_facilities (hall_id, facility_id) VALUES
(1,1),(1,2),(1,3),(1,4),(1,5),(1,6),
(2,1),(2,2),(2,5),(2,7),
(3,1),(3,2),(3,7);

INSERT INTO hall_occasions (hall_id, occasion_id) VALUES
(1,1),(1,4),(1,5),
(2,3),(2,4),(2,6),
(3,2),(3,4);
