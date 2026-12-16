# Makanak – Database notes

These notes describe the `makanak` database (file: `database/makanak.sql`). They are meant to help with the report and the ER diagram.

The database has **8 tables**: 6 for the main things in the system and 2 link tables for the many-to-many relationships.

---

## 1. Tables

PK = primary key, FK = foreign key, UQ = unique.

### `users`
All people who use the site. One table for every role; the `role` column says what they can do.

| Column | Type | Key | Notes |
|---|---|---|---|
| `id` | INT AUTO_INCREMENT | PK | |
| `full_name` | VARCHAR(100) | | |
| `email` | VARCHAR(100) | UQ | Used to log in, cannot be changed |
| `phone` | VARCHAR(20) | | 8 digits (checked in PHP) |
| `password` | VARCHAR(255) | | Hash from `password_hash()`, never plain text |
| `role` | ENUM('customer','owner','admin') | | Default `customer` |
| `created_at` | TIMESTAMP | | Default now |

### `halls`
A hall that an owner lists on the site.

| Column | Type | Key | Notes |
|---|---|---|---|
| `id` | INT AUTO_INCREMENT | PK | |
| `owner_id` | INT | FK → `users.id` | ON DELETE CASCADE |
| `name` | VARCHAR(100) | | |
| `governorate` | ENUM('Capital','Muharraq','Northern','Southern') | index | |
| `area` | VARCHAR(100) | | e.g. Saar, Riffa |
| `capacity` | INT | index | Maximum guests (1 to 1000 in the hall form; the sample halls are 120 to 400) |
| `venue_type` | ENUM('Events Hall','Community Hall','Multipurpose Hall','Condolence Hall') NOT NULL DEFAULT 'Events Hall' | index | Used by the Venue type filter on the home page |
| `phone` | VARCHAR(20) | | Optional hall phone, saved as `+973 1234 5678`. Shown on the hall page as a tap-to-call link. The owner's own name and phone are never shown on the public page. |
| `map_url` | VARCHAR(500) | | Optional link to the hall's Google Maps listing (only Google Maps hosts are accepted). Shown as a "View on Google Maps" button. |
| `price` | DECIMAL(10,3) | index | BHD per slot (Morning or Evening), 3 decimals like the Bahraini dinar. A full day costs `price × 1.5` |
| `description` | TEXT | | |
| `image` | VARCHAR(255) | | File name inside `uploads/`, or NULL |
| `status` | ENUM('pending','approved','rejected') | index | New halls start as `pending` |
| `created_at` | TIMESTAMP | | Used for "newest first" |

### `facilities`
List of facilities a hall can have (Parking, Air Conditioning, Catering, …).

| Column | Type | Key |
|---|---|---|
| `id` | INT AUTO_INCREMENT | PK |
| `name` | VARCHAR(50) | UQ |

### `hall_facilities` (link table)
Which hall has which facility.

| Column | Type | Key |
|---|---|---|
| `hall_id` | INT | PK (part 1), FK → `halls.id` ON DELETE CASCADE |
| `facility_id` | INT | PK (part 2), FK → `facilities.id` ON DELETE CASCADE |

### `occasion_types`
List of occasions (Wedding, Funeral / Condolence (Fatiha), Graduation, Family Gathering, Engagement, Other). A funeral and a condolence (Fatiha) are the same event in Bahrain, so there is only one occasion for both. The venue type `Condolence Hall` (in `halls`) is a different thing: it describes the place, not the event.

| Column | Type | Key |
|---|---|---|
| `id` | INT AUTO_INCREMENT | PK |
| `name` | VARCHAR(50) | UQ |

### `hall_occasions` (link table)
Which occasions a hall accepts.

| Column | Type | Key |
|---|---|---|
| `hall_id` | INT | PK (part 1), FK → `halls.id` ON DELETE CASCADE |
| `occasion_id` | INT | PK (part 2), FK → `occasion_types.id` ON DELETE CASCADE |

### `bookings`
A customer's request to book a hall on one date and slot.

| Column | Type | Key | Notes |
|---|---|---|---|
| `id` | INT AUTO_INCREMENT | PK | |
| `hall_id` | INT | FK → `halls.id` | ON DELETE CASCADE |
| `customer_id` | INT | FK → `users.id` | ON DELETE CASCADE |
| `occasion_id` | INT | FK → `occasion_types.id` | |
| `event_date` | DATE | index (with `hall_id`) | |
| `time_slot` | ENUM('Morning','Evening','Full Day') | | A Full Day uses both the Morning and the Evening |
| `guests` | INT | | 1 to the hall's capacity (checked in PHP) |
| `notes` | TEXT | | Optional, max 500 characters |
| `total_price` | DECIMAL(10,3) NOT NULL | | Worked out by PHP when the booking is made: the hall price, or price × `FULL_DAY_MULTIPLIER` (1.5) for a Full Day |
| `status` | ENUM('pending','accepted','rejected','cancelled') | | Default `pending` |
| `created_at` | TIMESTAMP | | When the request was sent |

Clash rule (checked in PHP): two bookings of the same hall on the same date **clash** if they have the same slot, or if one of them is `Full Day`. Morning and Evening do not clash with each other.

| New request | Morning booked | Evening booked | Full Day booked |
|---|---|---|---|
| Morning | clash | ok | clash |
| Evening | ok | clash | clash |
| Full Day | clash | clash | clash |

The rule is written once, in `slots_clash()` in `includes/booking_rules.php`, and used by the booking form (`hall.php`), the calendar, the availability API and the owner's Accept button. A pending or accepted booking holds its slot; when the owner accepts a booking, every pending booking that clashes with it is rejected automatically.

### `blocked_dates`
Days an owner closes a hall.

| Column | Type | Key |
|---|---|---|
| `hall_id` | INT | PK (part 1), FK → `halls.id` ON DELETE CASCADE |
| `blocked_date` | DATE | PK (part 2) |

### Indexes (Scalability & Optimization)

| Index | Used by |
|---|---|
| `idx_halls_governorate`, `idx_halls_price`, `idx_halls_capacity` | Home page filters |
| `idx_halls_venue_type` | Venue type filter on the home page |
| `idx_halls_status` | Only approved halls are public; admin status filter |
| `idx_bookings_hall_date` on `(hall_id, event_date)` | Calendar, availability API, double-booking check |
| Primary keys of the link tables | Facility and occasion filters, hall details |
| `UNIQUE (email)` | Login and "email already registered" check |

---

## 2. ER diagram (Chen notation)

### Entities

| Entity | Type | Key attribute (underline) | Other attributes |
|---|---|---|---|
| USER | Strong | `id` | full_name, email, phone, password, role, created_at |
| HALL | Strong | `id` | name, governorate, area, venue_type, capacity, price, phone, map_url, description, image, status, created_at |
| FACILITY | Strong | `id` | name |
| OCCASION_TYPE | Strong | `id` | name |
| BOOKING | Associative entity (diamond inside a rectangle) | `id` | event_date, time_slot, guests, notes, total_price, status, created_at |
| BLOCKED_DATE | Weak (double rectangle) | partial key `blocked_date` (dashed underline) | – |

Derived attributes you can show with a dashed oval (they are calculated by queries, not stored): number of pending requests of a hall, number of halls / bookings of a user.

### Relationships and cardinalities

| Relationship (diamond) | Between | Cardinality | Participation |
|---|---|---|---|
| OWNS | USER (owner) – HALL | 1 : N | HALL **total** (every hall has an owner, double line). USER partial (customers and admins own no halls). |
| HAS | HALL – FACILITY | M : N (table `hall_facilities`) | Both partial (a hall can have no facilities, a facility can be unused). |
| SUITABLE_FOR | HALL – OCCASION_TYPE | M : N (table `hall_occasions`) | HALL **total** (the hall form needs at least one occasion). OCCASION_TYPE partial. |
| BOOKING (associative entity) | USER (customer) – HALL | M : N | Each BOOKING row belongs to exactly one customer and one hall: BOOKING **total** to both. USER and HALL partial (a customer may have no bookings, a hall may have none). |
| FOR | BOOKING – OCCASION_TYPE | N : 1 | BOOKING **total** (every booking has an occasion). OCCASION_TYPE partial. |
| CLOSED_ON (identifying, double diamond) | HALL – BLOCKED_DATE | 1 : N | BLOCKED_DATE **total** (cannot exist without its hall). HALL partial. |

How to read the BOOKING part: a customer can book many halls and a hall can be booked by many customers, so USER–HALL is M:N. The relationship has its own attributes (date, slot, guests, status), so it becomes the associative entity BOOKING. In the tables this is the same as two 1:N relationships: USER 1:N BOOKING and HALL 1:N BOOKING.

Why BLOCKED_DATE is weak: a date alone ("2027-01-01") does not identify anything. It is only unique together with its hall, so its key is `(hall_id, blocked_date)` and it is deleted with the hall.

Note: USER has a `role` attribute instead of separate CUSTOMER / OWNER / ADMIN entities. In the diagram you can label the two lines from USER as "owner" (OWNS) and "customer" (BOOKING).

---

## 3. Normalization (1NF, 2NF, 3NF)

### 1NF – one value in each cell
A hall has many facilities and accepts many occasions. A first idea would be a column like `facilities = 'Parking, Catering, Stage'` in `halls`. That breaks 1NF (a list in one cell) and makes the facility filter impossible to do properly.

Instead each facility of a hall is its own row in `hall_facilities` (`hall_id`, `facility_id`), and the same for `hall_occasions`. Blocked days are rows in `blocked_dates`, not a list of dates in `halls`. Every column in every table holds one value.

### 2NF – no partial dependency on a composite key
The tables with a composite primary key are `hall_facilities (hall_id, facility_id)`, `hall_occasions (hall_id, occasion_id)` and `blocked_dates (hall_id, blocked_date)`.

If we stored the facility name in `hall_facilities`, it would depend only on `facility_id` (part of the key), not on the whole key. So the name lives in `facilities`, and the link tables only hold the two key columns. The same for occasion names in `occasion_types`. Hall details (name, price, …) depend only on `hall_id`, so they are in `halls`, not in the link tables.

### 3NF – no transitive dependency
Non-key columns depend only on the key of their own table:

- `bookings` stores `hall_id` and `customer_id`, not the hall name, the customer name or the owner's phone. Those depend on the hall / customer, not on the booking, so they are read with a JOIN.
- `bookings.total_price` looks like a copy of `halls.price`, but it is not a transitive dependency: it is the price **at the time of booking** (and × 1.5 for a full day). If the owner changes the hall price later, old bookings must keep the price the customer agreed to, so it has to be stored in the booking.
- `halls` stores `owner_id`, not the owner's name or phone (they would depend on `owner_id`, which depends on the hall's `id`).
- Occasion and facility names are stored once in their own tables.

Benefit: if a customer changes their phone in `profile.php`, it is updated in one row and every page shows the new number (no update anomaly). Deleting the last booking of a hall does not delete the hall (no deletion anomaly). A hall can be added before anyone books it (no insertion anomaly).

**One design choice to mention:** in `halls`, the governorate could be worked out from the area (Saar is always in the Northern governorate), which is a small transitive dependency. We kept `governorate` as a column because `area` is free text typed by the owner, and storing the governorate directly makes the governorate filter simple and indexable. A stricter 3NF design would add an `areas (id, name, governorate)` table and store `area_id` in `halls`.
