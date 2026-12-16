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
-- Read this file as UTF-8 (some hall names use the en dash)
SET NAMES utf8mb4;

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
    price        DECIMAL(10,3) NOT NULL,          -- price per slot in BHD (full day = price x 1.5)
    venue_type   ENUM('Events Hall','Community Hall','Multipurpose Hall','Condolence Hall') NOT NULL DEFAULT 'Events Hall',
    phone        VARCHAR(20)  DEFAULT NULL,       -- hall phone, e.g. +973 1712 3456 (optional)
    map_url      VARCHAR(500) DEFAULT NULL,       -- link to the hall's Google Maps listing (optional)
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
CREATE INDEX idx_halls_venue_type  ON halls(venue_type);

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
-- A 'Full Day' booking uses both the Morning and the Evening.
-- total_price is worked out when the booking is made (hall price, or
-- price x 1.5 for a full day) and saved, so later price changes
-- do not change old bookings.
-- ------------------------------------------------------------
CREATE TABLE bookings (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    hall_id      INT NOT NULL,
    customer_id  INT NOT NULL,
    occasion_id  INT NOT NULL,
    event_date   DATE NOT NULL,
    time_slot    ENUM('Morning','Evening','Full Day') NOT NULL,
    guests       INT NOT NULL,
    notes        TEXT,
    total_price  DECIMAL(10,3) NOT NULL,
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
('Wedding'), ('Condolence (Fatiha)'), ('Graduation'), ('Family Gathering'), ('Engagement'), ('Other'),
('Funeral / Burial Gathering');

-- 10 real halls in Bahrain (names and areas from Google Maps).
-- Capacity, price, facilities and occasions are sample values for the demo.
-- 9 approved halls over the 4 governorates and 1 pending (id 3) for the admin demo.
INSERT INTO halls (owner_id, name, governorate, area, capacity, price, description, image, status, created_at) VALUES
(2, 'Fatima Kanoo Hall',                       'Capital',  'Manama',      500,  650.000, 'A well known banquet hall in Manama with a large open floor, cream walls and crystal chandeliers. Majlis seating runs along the walls, so the room works for both wedding receptions and condolence gatherings.', 'seed_hall_01.jpg', 'approved', '2026-10-01 10:00:00'),
(4, 'Al Dhahrani Events Hall',                 'Northern', 'Zayed Town',  400,  350.000, 'A bright events hall in Zayed Town with marble floors, rows of crystal chandeliers and long sofa seating. It suits weddings, engagements and family gatherings, and is often used for condolences in the area.', 'seed_hall_02.jpg', 'approved', '2026-10-05 11:00:00'),
(2, 'Bahrain Limo Hall',                       'Muharraq', 'Al Hidd',     250,  300.000, 'A neighbourhood wedding hall in Al Hidd with a decorated stage for the bride and groom and a separate ladies section. A practical choice for medium sized weddings, engagements and graduation parties.', 'seed_hall_03.jpg', 'pending', '2026-12-12 09:30:00'),
(4, 'Marmaris Hall 5 & 6',                     'Capital',  'Manama',     1200, 1200.000, 'One of the large luxury wedding halls in Manama, on Highway 35. The hall has a marble aisle, flower arches, hanging crystal decoration and lounge seating, with full catering and a stage. Best for big weddings and engagement parties.', 'seed_hall_04.jpg', 'approved', '2026-10-12 14:00:00'),
(2, 'Ebrahim Kanoo Events Hall',               'Capital',  'Manama',      600,  500.000, 'An elegant events hall in Manama with a carved stone front and a traditional arched entrance. The main hall hosts weddings and condolences as well as cultural and community events, with a stage and sound system.', 'seed_hall_05.jpg', 'approved', '2026-10-20 16:00:00'),
(4, 'Shaikhan bin Ahmed Al Farsi Events Hall', 'Southern', 'Riffa',       800,  450.000, 'A spacious events hall in Riffa with a mosque next door and a very large car park. The main hall has rows of majlis seating under chandeliers and can also be set with round tables for dinners.', 'seed_hall_06.jpg', 'approved', '2026-10-25 08:00:00'),
(2, 'Sabika Al-Ansari Multipurpose Hall',      'Southern', 'Isa Town',    700,  400.000, 'A multipurpose hall in Isa Town attached to a large mosque, finished with carved gold ceilings and marble floors. It is used for weddings, condolences and community gatherings, with a separate section for ladies.', 'seed_hall_07.jpg', 'approved', '2026-11-02 12:00:00'),
(4, 'Al Hassan Hall – Busaiteen',              'Muharraq', 'Busaiteen',   300,  120.000, 'A community hall in Busaiteen that is part of a large mosque complex with a Quran centre. It is mainly used for condolences and family gatherings, and has plenty of parking away from the houses.', 'seed_hall_08.jpg', 'approved', '2026-11-08 17:00:00'),
(2, 'Al Bujairiya Hall – East Hidd',           'Muharraq', 'East Hidd',   350,  280.000, 'A new and modern hall in East Hidd next to the local mosque. It is mostly used for condolences and funeral gatherings, with bright rooms, long rows of sofas and a separate ladies section.', 'seed_hall_09.jpg', 'approved', '2026-11-15 10:30:00'),
(4, 'West Riffa Community Events Hall',        'Southern', 'West Riffa',  450,  180.000, 'A community events hall for the families of West Riffa, in a white two storey building with arched windows. It is mainly used for condolences, local wedding receptions and family gatherings at a low price.', 'seed_hall_10.jpg', 'approved', '2026-11-22 13:00:00');

-- Venue types (every other hall keeps the default 'Events Hall')
UPDATE halls SET venue_type = 'Multipurpose Hall' WHERE id IN (5, 7);
UPDATE halls SET venue_type = 'Community Hall'    WHERE id IN (8, 10);
UPDATE halls SET venue_type = 'Condolence Hall'   WHERE id = 9;

-- Phone numbers and map links, both taken from each hall's Google Maps listing.
-- Halls 5, 7 and 8 show no phone number on Google Maps, so their phone stays NULL.
UPDATE halls SET phone = '+973 3903 7990', map_url = 'https://maps.google.com/?cid=3594214859724216403'  WHERE id = 1;
UPDATE halls SET phone = '+973 3200 1137', map_url = 'https://maps.google.com/?cid=3985018892558685943'  WHERE id = 2;
UPDATE halls SET phone = '+973 3945 2227', map_url = 'https://maps.google.com/?cid=1586300917959800205'  WHERE id = 3;
UPDATE halls SET phone = '+973 6666 2111', map_url = 'https://maps.google.com/?cid=14631945038150248201' WHERE id = 4;
UPDATE halls SET phone = NULL,             map_url = 'https://maps.google.com/?cid=11156664565821994254' WHERE id = 5;
UPDATE halls SET phone = '+973 3230 0996', map_url = 'https://maps.google.com/?cid=18341627260284443611' WHERE id = 6;
UPDATE halls SET phone = NULL,             map_url = 'https://maps.google.com/?cid=16561543538063358209' WHERE id = 7;
UPDATE halls SET phone = NULL,             map_url = 'https://maps.google.com/?cid=3551015612503881459'  WHERE id = 8;
UPDATE halls SET phone = '+973 6699 3388', map_url = 'https://maps.google.com/?cid=1345574837797583994'  WHERE id = 9;
UPDATE halls SET phone = '+973 3392 8589', map_url = 'https://maps.google.com/?cid=15797109503864906510' WHERE id = 10;

-- Facility ids: 1 Parking, 2 Air Conditioning, 3 Catering, 4 Stage,
-- 5 Sound System, 6 Separate Ladies Section, 7 Prayer Room, 8 Wheelchair Access
INSERT INTO hall_facilities (hall_id, facility_id) VALUES
(1,1),(1,2),(1,3),(1,7),(1,8),
(2,1),(2,2),(2,3),(2,7),(2,8),
(3,1),(3,2),(3,4),(3,5),(3,6),(3,8),
(4,1),(4,2),(4,3),(4,4),(4,5),(4,6),(4,8),
(5,1),(5,2),(5,3),(5,4),(5,5),(5,7),
(6,1),(6,2),(6,3),(6,5),(6,7),(6,8),
(7,1),(7,2),(7,3),(7,6),(7,7),(7,8),
(8,1),(8,2),(8,6),(8,7),(8,8),
(9,1),(9,2),(9,3),(9,6),(9,7),(9,8),
(10,1),(10,2),(10,3),(10,5),(10,7);

-- Occasion ids: 1 Wedding, 2 Condolence (Fatiha), 3 Graduation,
-- 4 Family Gathering, 5 Engagement, 6 Other, 7 Funeral / Burial Gathering
INSERT INTO hall_occasions (hall_id, occasion_id) VALUES
(1,1),(1,2),(1,4),(1,5),
(2,1),(2,2),(2,4),(2,5),
(3,1),(3,3),(3,4),(3,5),(3,6),
(4,1),(4,3),(4,5),(4,6),
(5,1),(5,2),(5,3),(5,4),(5,6),
(6,1),(6,2),(6,4),(6,5),(6,6),
(7,1),(7,2),(7,3),(7,4),(7,6),
(8,2),(8,4),(8,6),
(9,2),(9,4),(9,6),
(10,1),(10,2),(10,4),(10,6),
-- 7 = Funeral / Burial Gathering (halls near a mosque or used for condolences)
(1,7),(2,7),(6,7),(7,7),(8,7),(9,7),(10,7);

-- Bookings in every status (demo period: mid December 2026 to February 2027).
-- total_price = hall price, or hall price x 1.5 for a Full Day.
-- Bookings 1 and 2 ask for the same hall, date and slot, so accepting one
-- should automatically reject the other.
-- Bookings 20, 21 and 22 are on the same day of hall 2: accepting the
-- Full Day request (20) rejects the Morning and Evening requests automatically.
INSERT INTO bookings (hall_id, customer_id, occasion_id, event_date, time_slot, guests, notes, total_price, status) VALUES
(1,  3, 1, '2027-01-15', 'Evening',   400, 'Wedding reception for my brother.', 650.000, 'pending'),
(1,  5, 5, '2027-01-15', 'Evening',   250, 'Engagement party.', 650.000, 'pending'),
(1,  6, 4, '2026-12-26', 'Evening',   200, NULL, 650.000, 'accepted'),
(5,  3, 3, '2027-01-08', 'Morning',   300, 'Graduation lunch for my son.', 500.000, 'accepted'),
(5,  7, 4, '2027-01-08', 'Evening',   150, NULL, 500.000, 'pending'),
(4,  5, 1, '2027-02-05', 'Evening',  1000, 'Wedding, ladies section needed.', 1200.000, 'accepted'),
(4,  6, 5, '2027-02-05', 'Evening',   400, NULL, 1200.000, 'rejected'),
(2,  7, 4, '2026-12-30', 'Morning',   200, NULL, 350.000, 'cancelled'),
(8,  3, 2, '2026-12-21', 'Morning',   250, 'Fatiha, morning only.', 120.000, 'accepted'),
(8,  6, 2, '2026-12-22', 'Morning',   200, NULL, 120.000, 'pending'),
(9,  5, 4, '2027-01-22', 'Evening',   300, NULL, 280.000, 'pending'),
(6,  7, 1, '2027-01-29', 'Evening',   700, NULL, 450.000, 'accepted'),
(10, 3, 2, '2027-01-03', 'Morning',   300, NULL, 180.000, 'cancelled'),
(7,  3, 4, '2027-02-12', 'Morning',   400, NULL, 400.000, 'rejected'),
(2,  5, 1, '2027-02-19', 'Evening',   380, NULL, 350.000, 'pending'),
(1,  3, 4, '2026-12-14', 'Evening',   200, NULL, 650.000, 'accepted'),
(6,  3, 4, '2027-01-10', 'Evening',   300, 'Birthday dinner for the family.', 450.000, 'pending'),
(4,  7, 1, '2027-01-14', 'Full Day', 1100, 'Full day wedding: lunch for the families and the evening party.', 1800.000, 'accepted'),
(6,  3, 1, '2027-02-18', 'Full Day',  330, 'Wedding with lunch and dinner.', 675.000, 'pending'),
(2,  6, 1, '2027-01-28', 'Full Day',  380, 'Wedding for the whole day.', 525.000, 'pending'),
(2,  5, 4, '2027-01-28', 'Morning',   150, NULL, 350.000, 'pending'),
(2,  7, 5, '2027-01-28', 'Evening',   200, NULL, 350.000, 'pending'),
(7,  5, 2, '2027-01-05', 'Full Day',  500, NULL, 600.000, 'cancelled');

-- Days the owners closed their halls
INSERT INTO blocked_dates (hall_id, blocked_date) VALUES
(1, '2026-12-31'), (1, '2027-01-01'),
(5, '2027-01-20'),
(4, '2027-01-25'),
(8, '2026-12-25'),
(6, '2027-02-01');
