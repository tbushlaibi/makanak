# Makanak – System architecture

These notes explain how the website is built and how a request travels through it. They are meant to help with the report.

---

## 1. Technologies

| Layer | Technology | Where |
|---|---|---|
| Structure | HTML5 | PHP pages print the HTML |
| Style | CSS3 (custom properties, flexbox, grid, media queries), one web font (Readex Pro) with a system fallback, hand-written SVG icons | `css/style.css`, `includes/icons.php` |
| Client logic | Plain JavaScript (DOM, events, `fetch`) | `js/main.js`, `js/booking.js` |
| Server logic | PHP 8 with PDO | `*.php` |
| Database | MySQL / MariaDB | `database/makanak.sql` |
| Web server | Apache (XAMPP) | `C:\xampp\htdocs\makanak` |

No frameworks or libraries are used.

---

## 2. Folder layout

```
makanak/
├── index.php, hall.php, profile.php      Public / shared pages
├── register.php, login.php, logout.php   Authentication
├── api/availability.php                  The only JSON endpoint
├── customer/                             Pages for role = customer
├── owner/                                Pages for role = owner
├── admin/                                Pages for role = admin
├── includes/                             Code shared by every page
│   ├── connect.php                       Creates the PDO connection $conn
│   ├── auth.php                          Session start, require_role(), e(), flash messages, FULL_DAY_MULTIPLIER
│   ├── booking_rules.php                 Slot clash rule, bookings of a day, booking price
│   ├── icons.php                         icon() and facility_icon(): small inline SVG icons
│   ├── header.php                        <head> + navigation (changes by role, current page highlighted)
│   └── footer.php                        Footer + js/main.js
├── css/, js/, img/                       Static files
├── uploads/                              Hall pictures uploaded by owners
└── database/makanak.sql                  Creates the database + test data
```

Every page has the same shape (the lecture pattern): PHP logic at the top, HTML at the bottom.

```php
<?php
include '../includes/connect.php';   // $conn (PDO)
include '../includes/auth.php';      // session + helpers
require_role(['owner']);             // stop here if not allowed

// 1. handle POST (insert / update / delete), then redirect
// 2. read data for the page with prepared SELECT queries

$page_title = "My Halls";
include '../includes/header.php';
?>
<!-- 3. HTML that prints the data with e() -->
<?php include '../includes/footer.php'; ?>
```

---

## 3. Request flow

```
Browser ──HTTP──► Apache ──► PHP page ──PDO──► MySQL
   ▲                            │                │
   └──────── HTML page ◄────────┴──── rows ◄─────┘
```

1. The user clicks a link or submits a form. The browser sends a **GET** request (view, search, filter) or a **POST** request (insert, update, delete) to Apache.
2. Apache runs the PHP file, for example `owner/bookings.php`.
3. The page includes `connect.php` (opens the PDO connection) and `auth.php` (starts the session and loads the helper functions), then calls `require_role()`.
4. For a POST, the page validates the input (`$flag` / `$message`), checks ownership, runs `INSERT` / `UPDATE` / `DELETE` with `prepare()` + `execute()`, saves a flash message and redirects with `header("Location: ...")`. This is the Post/Redirect/Get pattern, so refreshing the page does not send the form again.
5. For a GET, the page runs `SELECT` queries (with JOINs) and gets the rows with `fetchAll(PDO::FETCH_ASSOC)`.
6. The HTML part loops over the rows and prints them through `e()`. Apache sends the finished HTML back to the browser.

### The AJAX request (fetch + JSON)

The booking form on `hall.php` uses one small API, like in chapter 4.4:

```
change date ─► js/booking.js ─fetch─► api/availability.php?hall_id=1&date=2027-01-15
                                         │  SELECT the day's bookings, SELECT blocked day
            ◄─ {"status":"success","taken":["Evening","Full Day"],"blocked":false} ◄─┘
disable "Evening" and "Full Day" in the slot list and show a message (no page reload)
```

A slot counts as taken when it clashes with a pending or accepted booking that day (see `slots_clash()` in `includes/booking_rules.php`): an Evening booking blocks Evening and Full Day, a Full Day booking blocks all three. `js/booking.js` also shows the total price under the form when the slot changes (price, or price × 1.5 for a full day); the real price is calculated again on the server.

The server still checks everything again when the form is submitted, because JavaScript can be switched off or changed by the user.

### File upload

`owner/hall_form.php` uses `<form enctype="multipart/form-data">`. PHP receives the file in `$_FILES['image']`, checks it, then `move_uploaded_file()` saves it as `uploads/hall_xxxxx.jpg`. Only the file name is stored in `halls.image`.

---

## 4. Sessions and roles

- `includes/auth.php` calls `session_start()` on every page.
- `login.php` checks the email and password with `password_verify()`. On success it calls `session_regenerate_id(true)` (new session id, against session fixation) and saves `user_id`, `full_name` and `role` in `$_SESSION`.
- `require_role(['owner'])` is the first line after the includes on every protected page:
  - not logged in → redirect to `login.php`
  - logged in with another role → HTTP 403 "You do not have permission to open this page."
- `includes/header.php` shows different navigation links for each role.
- `logout.php` empties `$_SESSION` and calls `session_destroy()`.
- Flash messages: `set_flash()` saves a message in `$_SESSION['flash']` before a redirect, `show_flash()` prints it once on the next page and removes it.

| Role | Folder / pages |
|---|---|
| Visitor | `index.php`, `hall.php`, `login.php`, `register.php` |
| Customer | `customer/dashboard.php`, booking form on `hall.php`, `profile.php` |
| Owner | everything in `owner/`, `profile.php`, preview of own pending halls on `hall.php` |
| Admin | everything in `admin/`, `profile.php`, preview of any hall on `hall.php` |

Admins cannot register: `register.php` only accepts `customer` or `owner`. The admin account comes from the SQL file.

---

## 5. Where each security measure lives

| Measure | How | Where |
|---|---|---|
| Password hashing | `password_hash()` on register / change password, `password_verify()` on login and when checking the current password | `register.php`, `login.php`, `profile.php` |
| SQL injection prevention | Every query with user input uses `prepare()` with `?` placeholders and `execute([...])`. Sort options and status values are checked against a fixed list. | all pages, e.g. `index.php` |
| XSS prevention | Every value from the database or the user is printed with `e()` (`htmlspecialchars`) | `includes/auth.php`, all pages |
| Role-based access | `require_role()` on every protected page | `includes/auth.php` |
| Ownership checks | Inside the SQL, e.g. `DELETE FROM halls WHERE id = ? AND owner_id = ?`, `UPDATE bookings ... WHERE id = ? AND customer_id = ?` | `owner/*.php`, `customer/dashboard.php` |
| Admin safety | An admin cannot delete their own account or another admin (checked in PHP and in the SQL) | `admin/users.php` |
| Changes only with POST | Insert / update / delete only run on POST; destructive buttons ask `confirm()` first | all forms; `owner/delete_hall.php` refuses GET |
| Safe image upload | Max 2 MB, `getimagesize()` must say JPG/PNG/WEBP, extension taken from the real image type, random name with `uniqid('hall_')`, old file deleted when replaced (except the `seed_hall_*` demo pictures, see `delete_hall_picture()`) | `owner/hall_form.php`, `includes/auth.php` |
| Safe links | The Google Maps link must pass `filter_var(..., FILTER_VALIDATE_URL)`, use http/https and a Google Maps host, so a `javascript:` link cannot be saved; it opens with `rel="noopener"` | `owner/hall_form.php`, `hall.php` |
| Privacy | The public hall page shows only the hall's own phone, never the owner's name or account phone | `hall.php` |
| Server-side validation | `$flag` / `$message` checks on every form (JavaScript checks in `js/main.js` are only for speed) | all forms |
| Tampered requests | Unexpected list values in the URL or form (e.g. `?id[]=1`) are removed before the page runs | `includes/auth.php` |
| Friendly errors | Missing or invalid ids show a "not found" message instead of a PHP warning | `hall.php`, `owner/hall_form.php`, `owner/blocked_dates.php` |
| Session security | `session_regenerate_id(true)` after login, full session destroy on logout | `login.php`, `logout.php` |

---

## 6. Optimization

- Indexes on the columns used in `WHERE` and `ORDER BY` (see `docs/database.md`).
- Lists that can grow use `LIMIT` (home page 50, admin and owner lists 200).
- Counts are done in SQL with `LEFT JOIN` + `COUNT()` + `GROUP BY` (pending requests per hall, halls and bookings per user) instead of running a query for every row.
- The calendar loads all bookings of the month with one query and builds the table in PHP.
