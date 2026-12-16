# Makanak – Hall Booking Platform

Makanak is a web platform for finding and booking halls in Bahrain for weddings, condolences (fatiha), graduations, family gatherings and other occasions. Customers compare halls and send booking requests, hall owners manage their halls and requests, and administrators approve halls and manage users.

**Course:** ITCS330 – Database Driven Websites (2026–2027, First Semester)
**Stack:** HTML, CSS, JavaScript, PHP (PDO), MySQL – running on XAMPP

---

## 1. Run it on your computer

1. Install [XAMPP](https://www.apachefriends.org/) and open the **XAMPP Control Panel**. Start **Apache** and **MySQL**.
2. Clone this repo **inside `htdocs`** so the folder is `C:\xampp\htdocs\makanak`:
   ```
   cd C:\xampp\htdocs
   git clone https://github.com/tbushlaibi/makanak.git
   ```
3. Open <http://localhost/phpmyadmin> → **Import** → choose `database/makanak.sql` → **Import**.
   This creates the `makanak` database with test data. (Or from a terminal: `C:\xampp\mysql\bin\mysql.exe -u root < database\makanak.sql`)
4. Open <http://localhost/makanak>.

Importing the file again resets the database to the starting test data.

### Test accounts

All test accounts use the password **`Password123`** (local testing only).

| Role     | Name              | Email                 | Notes |
|----------|-------------------|-----------------------|-------|
| Admin    | Site Admin        | admin@makanak.bh      | The only admin. Admins cannot register, they come from the SQL file. |
| Owner    | Ahmed Owner       | owner@makanak.bh      | 5 halls, including the pending *Bahrain Limo Hall* |
| Owner    | Yousif Al Mahmood | owner2@makanak.bh     | 5 halls |
| Customer | Fatima Customer   | customer@makanak.bh   | Has bookings in every status |
| Customer | Ali Hasan         | ali@makanak.bh        | |
| Customer | Noora Ahmed       | noora@makanak.bh      | |
| Customer | Hussain Jaffar    | hussain@makanak.bh    | |

The test data covers December 2026 to February 2027: 10 real halls in Bahrain (9 approved in all 4 governorates and 1 pending, with pictures in `uploads/seed_hall_*.jpg`), bookings in every status (pending, accepted, rejected, cancelled) and some blocked dates.

**About the sample halls:** the halls are real places in Bahrain. Their names, areas, pictures, phone numbers and Google Maps links come from each hall's public Google Maps listing (7 halls list a phone number; halls 5, 7 and 8 do not, so their page shows "Phone not listed"). The **prices, capacities (120 to 400 guests), facilities, occasions and descriptions are sample values** made up for this course project. Picture sources are listed in [`docs/image-sources.md`](docs/image-sources.md).

---

## 2. Folder structure

```
makanak/
├── index.php              Home page: search, filter and sort approved halls
├── hall.php               Hall details, month calendar and booking form
├── profile.php            Edit name/phone and change password (all roles)
├── register.php           Sign up (customer or hall owner)
├── login.php              Log in (redirects by role)
├── logout.php             Log out
├── api/
│   └── availability.php   JSON: which slots of a hall are taken on a date (Morning / Evening / Full Day)
├── customer/
│   └── dashboard.php      My bookings + cancel
├── owner/
│   ├── dashboard.php      My halls (view, edit, delete, blocked dates) + pending requests
│   ├── hall_form.php      Add / edit a hall with facilities, occasions and a picture
│   ├── delete_hall.php    Deletes a hall (POST only)
│   ├── bookings.php       All requests for my halls, accept / reject, status filter
│   └── blocked_dates.php  Close or re-open days for one hall
├── admin/
│   ├── dashboard.php      Statistics + approve / reject pending halls
│   ├── halls.php          All halls: search, status filter, view, delete
│   ├── users.php          All users: role filter, search, delete
│   └── bookings.php       All bookings (read only) with status filter
├── includes/
│   ├── connect.php        PDO database connection
│   ├── auth.php           Sessions, require_role(), e(), set_flash() / show_flash(), FULL_DAY_MULTIPLIER,
│   │                      venue types, delete_hall_picture() (never deletes the seed_hall_* demo pictures)
│   ├── booking_rules.php  The slot clash rule (Full Day), bookings of a day, booking price
│   ├── icons.php          Small hand-drawn SVG icons (location, people, phone, map, facilities, …)
│   ├── header.php         Shared header, navigation for each role (current page highlighted), web font
│   └── footer.php         Shared footer
├── css/style.css          All styles: colour variables, flexbox, grid and media queries (480px / 768px)
├── js/main.js             Form validation for every form, mobile menu button, Facilities dropdown count
├── js/booking.js          fetch() availability check + live total price on the booking form
├── img/placeholder.svg    Picture shown when a hall has no photo
├── uploads/               Hall pictures (only the sample seed_hall_*.jpg files are in git)
├── database/makanak.sql   Database schema + test data
└── docs/                  Notes for the report (database and architecture)
```

---

## 3. Database

| Table             | Purpose                                         | Relationship                 |
|-------------------|-------------------------------------------------|------------------------------|
| `users`           | Customers, owners and admins (`role` column)    |                              |
| `halls`           | Hall details (incl. venue type, phone and Google Maps link), owned by one owner | users 1 : N halls |
| `facilities`      | Parking, A/C, catering, …                       |                              |
| `hall_facilities` | Which hall has which facility                   | halls M : N facilities       |
| `occasion_types`  | Wedding, Funeral / Condolence (Fatiha), graduation, … |                        |
| `hall_occasions`  | Which occasions a hall accepts                  | halls M : N occasion_types   |
| `bookings`        | A customer's request for a hall on a date and slot (Morning, Evening or Full Day) with the total price | users 1 : N bookings, halls 1 : N bookings |
| `blocked_dates`   | Days the owner marks as unavailable             | halls 1 : N blocked_dates    |

Indexes are added on the columns used for searching and filtering (`governorate`, `price`, `capacity`, `venue_type`, `status`) and on `bookings(hall_id, event_date)` for the calendar. More detail (keys, ER cardinalities, normalization) is in [`docs/database.md`](docs/database.md).

---

## 4. Project requirements checklist

| Requirement | Status | Where |
|---|---|---|
| User registration | ✅ | `register.php` (customer or owner, never admin) |
| User login / logout | ✅ | `login.php`, `logout.php` |
| **Insert** | ✅ | `register.php`, `owner/hall_form.php` (add hall), `hall.php` (booking), `owner/blocked_dates.php` (block date) |
| **Read** | ✅ | `index.php`, `hall.php`, all dashboards, `admin/halls.php`, `admin/users.php`, `admin/bookings.php` |
| **Update** | ✅ | `owner/hall_form.php` (edit hall), `profile.php`, `owner/bookings.php` (accept/reject), `admin/dashboard.php` (approve/reject hall), `customer/dashboard.php` (cancel booking) |
| **Delete** | ✅ | `owner/delete_hall.php`, `owner/blocked_dates.php` (unblock), `admin/halls.php`, `admin/users.php` |
| Form validation & error handling | ✅ | PHP `$flag` / `$message` on every form + `js/main.js`; friendly "not found" pages for bad ids |
| Session management | ✅ | `includes/auth.php`, flash messages, `session_regenerate_id()` in `login.php` |
| Role-based access control | ✅ | `require_role()` on every protected page; ownership checks inside the SQL |
| Search & filter | ✅ | `index.php` (name/area, governorate, price, guests, occasion, venue type, facilities dropdown, sort), `admin/halls.php`, `admin/users.php`, `owner/bookings.php`, `admin/bookings.php` |
| Responsive design | ✅ | `css/style.css` (480px / 768px breakpoints, menu button on small screens), every page checked at 375, 768 and 1280 px as each role with nothing scrolling sideways |
| Scalability & optimization | ✅ | Indexes in `database/makanak.sql`, `LIMIT` on lists, JOINs and `GROUP BY` instead of queries in loops |
| Security | ✅ | `password_hash()`, prepared statements everywhere, `e()` on output, POST for changes, ownership checks, safe image upload (`getimagesize()`, size limit, random file name) |
| AJAX (fetch + JSON) | ✅ | `api/availability.php` + `js/booking.js` |
| Venue types + funeral occasion | ✅ | `halls.venue_type` (select in `owner/hall_form.php`, badge on `hall.php` and the home cards, column in `admin/halls.php`, filter on `index.php`); one occasion *Funeral / Condolence (Fatiha)* |
| Hall phone + Google Maps link | ✅ | `halls.phone` and `halls.map_url`; optional fields with validation in `owner/hall_form.php` (Bahrain number saved as `+973 1234 5678`, Google Maps hosts only); tap-to-call link and "View on Google Maps" button on `hall.php`. The public hall page never shows the owner's name or phone. |
| One funeral occasion | ✅ | *Funeral / Condolence (Fatiha)* in `occasion_types` (the venue type *Condolence Hall* is kept, it describes the place) |
| Demo pictures kept | ✅ | `delete_hall_picture()` in `includes/auth.php`: deleting a hall or owner, or replacing a picture, never deletes a `seed_hall_*` file |
| Design | ✅ | Plain CSS only (no framework), one web font (Readex Pro) with a system fallback, hand-written SVG icons in `includes/icons.php`, hero with a hall photo, hall cards, stat cards |
| Availability calendar | ✅ | `hall.php` (Full Day bookings fill the whole day) |
| Full-day booking (1.5× price) | ✅ | `includes/booking_rules.php` (clash rule + price), `hall.php`, `api/availability.php`, `js/booking.js` (live total), `owner/bookings.php` (accept + auto-reject); total price shown in all booking tables |

---

## 5. How to demo (order for the video)

1. **Visitor** – open the home page: the hero search and the hall cards (price, venue type, area, capacity). Search "Riffa", then filter by governorate, occasion (try *Funeral / Condolence (Fatiha)*), venue type (try *Community Hall*) and the **Facilities** dropdown (tick two: the button shows "Facilities (2)"), and sort by price. Search for something like "zzz" to show the empty state. Open a hall: big picture, facility chips, the phone link and **View on Google Maps** (opens a new tab), and the calendar (use the arrow to show January). Open *Ebrahim Kanoo Events Hall* to show "Phone not listed". Show that the booking card asks you to log in. Make the window narrow to show the mobile **Menu** button.
2. **Register** – create a new customer account. Show a validation error first (short phone, passwords not matching), then register and log in.
3. **Customer** – open *Fatima Kanoo Hall*, go to January 2027 in the calendar. In the booking form pick 15 Jan 2027: Evening and Full Day are disabled because of an Evening request (fetch check). Choose *Full Day* and show the total change to 675.000 BHD (450 × 1.5). Pick 1 Jan 2027: the day is closed. Try 999 guests (error: max 400), then send a valid request. It appears as *pending* in **My Bookings**; cancel it. Edit the profile.
4. **Owner** (`owner@makanak.bh`) – dashboard stat cards. **Add a new hall** with a picture, a venue type, a phone (e.g. `1712 3456`, saved as `+973 1712 3456`) and a Google Maps link (try `https://example.com` first to show "Please paste a Google Maps link."): it shows as *pending*. Edit it and change the venue type. Open **Blocked dates** for *Fatima Kanoo Hall* and block a date (try 26 Dec 2026 to see the warning about an accepted booking). In **Booking Requests**, accept the request for 15 Jan 2027 Evening: the other request for the same slot is rejected automatically. Reject another request. Delete a hall (if you delete one of the sample halls, its picture file stays in `uploads/`, so re-importing the SQL brings it back complete).
   Then log in as `owner2@makanak.bh` and open *Al Dhahrani Events Hall* in January: 28 Jan shows *Full day*. In **Booking Requests** accept the Full Day request for 28 Jan 2027: the Morning and Evening requests for that day are rejected automatically.
5. **Admin** (`admin@makanak.bh`) – dashboard statistics. **Approve** the new hall, then show it on the home page. **Reject** *Bahrain Limo Hall* (or approve it). In **Halls** search and filter by status. In **Users** filter by role, search "noora", delete a customer, and show there is no Delete button for the admin. Open **Bookings** and filter by status.
6. **Security** – while logged in as a customer, open `/makanak/admin/users.php` (no permission). Log out and open `/makanak/owner/dashboard.php` (sent to login). Search for `' OR 1=1 --` on the home page (no results, no error).

Re-import `database/makanak.sql` before recording so the data is fresh.

---

## 6. How we work as a team

1. **Always pull before you start:** `git pull`
2. Work on your own branch:
   ```
   git checkout -b feature/booking
   ```
3. Commit small, clear changes:
   ```
   git add .
   git commit -m "Add booking form to hall page"
   git push -u origin feature/booking
   ```
4. Open a **Pull Request** on GitHub and ask a teammate to review it before merging into `main`.
5. **If you change the database**, update `database/makanak.sql` in the same commit, so everyone can re-import it.

### Coding rules (same style as the lectures)

- Connect with `include 'includes/connect.php';` (PDO).
- Always use `prepare()` + `execute([...])` – never put user input directly in SQL.
- PHP logic at the top of the page, HTML at the bottom.
- Validate with `$flag` / `$message` and show the message above the form.
- Print user data with `e($value)` to prevent XSS.
- Use `POST` for insert/update/delete and `GET` for search, then `header("Location: ...")` after saving.
- Show one-time messages after a redirect with `set_flash()` / `show_flash()`.
- Protect pages with `require_role(['owner'])`, etc.
