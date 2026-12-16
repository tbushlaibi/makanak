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
-- ids: 1 admin, 2 and 4 are owners, the rest are customers
INSERT INTO users (full_name, email, phone, password, role) VALUES
('Site Admin',        'admin@makanak.bh',    '33000000', '$2y$10$3zSC7kfu0cDMEllebdQLp.x5lK53Bl7zv1RgKo9cj3yLFYs4rQQge', 'admin'),
('Ahmed Owner',       'owner@makanak.bh',    '33111111', '$2y$10$3zSC7kfu0cDMEllebdQLp.x5lK53Bl7zv1RgKo9cj3yLFYs4rQQge', 'owner'),
('Fatima Customer',   'customer@makanak.bh', '33222222', '$2y$10$3zSC7kfu0cDMEllebdQLp.x5lK53Bl7zv1RgKo9cj3yLFYs4rQQge', 'customer'),
('Yousif Al Mahmood', 'owner2@makanak.bh',   '36444444', '$2y$10$3zSC7kfu0cDMEllebdQLp.x5lK53Bl7zv1RgKo9cj3yLFYs4rQQge', 'owner'),
('Ali Hasan',         'ali@makanak.bh',      '39555555', '$2y$10$3zSC7kfu0cDMEllebdQLp.x5lK53Bl7zv1RgKo9cj3yLFYs4rQQge', 'customer'),
('Noora Ahmed',       'noora@makanak.bh',    '34666666', '$2y$10$3zSC7kfu0cDMEllebdQLp.x5lK53Bl7zv1RgKo9cj3yLFYs4rQQge', 'customer'),
('Hussain Jaffar',    'hussain@makanak.bh',  '33777777', '$2y$10$3zSC7kfu0cDMEllebdQLp.x5lK53Bl7zv1RgKo9cj3yLFYs4rQQge', 'customer');

INSERT INTO facilities (name) VALUES
('Parking'), ('Air Conditioning'), ('Catering'), ('Stage'),
('Sound System'), ('Separate Ladies Section'), ('Prayer Room'), ('Wheelchair Access');

INSERT INTO occasion_types (name) VALUES
('Wedding'), ('Condolence (Fatiha)'), ('Graduation'), ('Family Gathering'), ('Engagement'), ('Other');

-- 10 approved halls over the 4 governorates, 1 pending (id 3) and 1 rejected (id 12)
INSERT INTO halls (owner_id, name, governorate, area, capacity, price, description, status, created_at) VALUES
(2, 'Al Nakheel Hall',       'Northern', 'Saar',       400,  850.000, 'Large hall with a garden entrance, suitable for weddings and big family events.', 'approved', '2026-10-01 10:00:00'),
(2, 'Pearl Hall',            'Muharraq', 'Busaiteen',  150,  300.000, 'Medium hall close to the airport road, good for graduations and gatherings.', 'approved', '2026-10-03 11:00:00'),
(2, 'Riffa Majlis',          'Southern', 'Riffa',      100,  150.000, 'Traditional majlis style hall, suitable for condolences and small gatherings.', 'pending', '2026-12-10 09:30:00'),
(4, 'Seef Grand Ballroom',   'Capital',  'Seef',       600, 1500.000, 'Our biggest ballroom with a full stage, lighting and a separate ladies section. Ideal for large weddings.', 'approved', '2026-10-12 14:00:00'),
(4, 'Juffair Events Hall',   'Capital',  'Juffair',    250,  550.000, 'Modern hall with catering kitchen and sound system, good for graduations and parties.', 'approved', '2026-10-20 16:00:00'),
(2, 'Manama Community Hall', 'Capital',  'Manama',     120,  120.000, 'Simple and affordable hall in the centre of Manama, often used for fatiha and family gatherings.', 'approved', '2026-10-25 08:00:00'),
(4, 'Arad Bay Hall',         'Muharraq', 'Arad',       300,  650.000, 'Hall with a sea view next to Arad Bay, suitable for weddings and engagements.', 'approved', '2026-11-02 12:00:00'),
(2, 'Budaiya Garden Hall',   'Northern', 'Budaiya',    200,  400.000, 'Indoor hall with an outdoor garden area for evening events.', 'approved', '2026-11-08 17:00:00'),
(4, 'Isa Town Majlis',       'Southern', 'Isa Town',    80,   90.000, 'Small majlis for condolences and family visits. Prayer room on site.', 'approved', '2026-11-15 10:30:00'),
(2, 'Sitra Family Hall',     'Capital',  'Sitra',      180,  250.000, 'Family friendly hall with a separate ladies section and sound system.', 'approved', '2026-11-22 13:00:00'),
(4, 'Hamad Town Hall',       'Northern', 'Hamad Town', 350,  600.000, 'Spacious hall with stage and catering, wheelchair access at the main entrance.', 'approved', '2026-12-01 15:00:00'),
(4, 'Zallaq Beach Hall',     'Southern', 'Zallaq',     220,  700.000, 'Beach side hall. Pictures and licence still missing.', 'rejected', '2026-12-05 09:00:00');

INSERT INTO hall_facilities (hall_id, facility_id) VALUES
(1,1),(1,2),(1,3),(1,4),(1,5),(1,6),
(2,1),(2,2),(2,5),(2,7),
(3,1),(3,2),(3,7),
(4,1),(4,2),(4,3),(4,4),(4,5),(4,6),(4,7),(4,8),
(5,1),(5,2),(5,3),(5,5),(5,8),
(6,1),(6,2),(6,7),(6,8),
(7,1),(7,2),(7,3),(7,4),(7,5),
(8,1),(8,2),(8,3),(8,6),
(9,1),(9,2),(9,7),
(10,1),(10,2),(10,5),(10,6),(10,7),
(11,1),(11,2),(11,3),(11,4),(11,5),(11,6),(11,8),
(12,1),(12,3),(12,4);

INSERT INTO hall_occasions (hall_id, occasion_id) VALUES
(1,1),(1,4),(1,5),
(2,3),(2,4),(2,6),
(3,2),(3,4),
(4,1),(4,3),(4,5),(4,6),
(5,3),(5,4),(5,5),(5,6),
(6,2),(6,4),(6,6),
(7,1),(7,4),(7,5),
(8,1),(8,4),(8,5),
(9,2),(9,4),
(10,2),(10,4),(10,6),
(11,1),(11,3),(11,4),(11,5),
(12,1),(12,5);

-- Bookings in every status (demo period: December 2026 to February 2027).
-- Bookings 1 and 2 ask for the same hall, date and slot, so accepting one
-- should automatically reject the other.
INSERT INTO bookings (hall_id, customer_id, occasion_id, event_date, time_slot, guests, notes, status) VALUES
(1,  3, 1, '2027-01-15', 'Evening', 350, 'Wedding reception, we need the stage.', 'pending'),
(1,  5, 5, '2027-01-15', 'Evening', 200, 'Engagement party.', 'pending'),
(1,  6, 4, '2026-12-26', 'Evening', 150, NULL, 'accepted'),
(2,  3, 3, '2027-01-08', 'Morning', 120, 'Graduation lunch for my son.', 'accepted'),
(2,  7, 4, '2027-01-08', 'Evening',  90, NULL, 'pending'),
(4,  5, 1, '2027-02-05', 'Evening', 550, 'Wedding, ladies section needed.', 'accepted'),
(4,  6, 5, '2027-02-05', 'Evening', 300, NULL, 'rejected'),
(5,  7, 3, '2026-12-30', 'Morning', 200, NULL, 'cancelled'),
(6,  3, 2, '2026-12-21', 'Morning', 100, 'Fatiha, morning only.', 'accepted'),
(6,  6, 2, '2026-12-22', 'Morning',  80, NULL, 'pending'),
(7,  5, 4, '2027-01-22', 'Evening', 250, NULL, 'pending'),
(8,  7, 5, '2027-01-29', 'Evening', 180, NULL, 'accepted'),
(9,  3, 2, '2027-01-03', 'Morning',  60, NULL, 'cancelled'),
(10, 6, 4, '2027-02-12', 'Morning', 150, NULL, 'rejected'),
(11, 5, 1, '2027-02-19', 'Evening', 320, NULL, 'pending'),
(1,  3, 4, '2026-12-05', 'Evening', 200, NULL, 'accepted'),
(5,  3, 4, '2027-01-10', 'Evening', 120, 'Birthday dinner for the family.', 'pending');

-- Days the owners closed their halls
INSERT INTO blocked_dates (hall_id, blocked_date) VALUES
(1, '2026-12-31'), (1, '2027-01-01'),
(2, '2027-01-20'),
(4, '2027-01-25'),
(6, '2026-12-25'),
(8, '2027-02-01');
