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
   This creates the `makanak` database with test data.
4. Open <http://localhost/makanak>.

### Test accounts

All test accounts use the password **`Password123`** (local testing only).

| Role     | Email                 |
|----------|-----------------------|
| Admin    | admin@makanak.bh      |
| Owner    | owner@makanak.bh      |
| Customer | customer@makanak.bh   |

---

## 2. Folder structure

```
makanak/
├── index.php            Home page: browse, search and filter halls
├── register.php         Sign up (customer or hall owner)
├── login.php            Log in (redirects by role)
├── logout.php           Log out
├── includes/
│   ├── connect.php      PDO database connection
│   ├── auth.php         Sessions, require_role(), e() for safe output
│   ├── header.php       Shared header + navigation
│   └── footer.php       Shared footer
├── customer/            Pages only customers can open
├── owner/               Pages only hall owners can open
├── admin/               Pages only admins can open
├── css/style.css        All styles (flexbox + media queries)
├── js/main.js           Client-side form validation
├── img/                 Site images
├── uploads/             Hall pictures uploaded by owners (not tracked by git)
└── database/makanak.sql Database schema + test data
```

---

## 3. Database

| Table             | Purpose                                         | Relationship                 |
|-------------------|-------------------------------------------------|------------------------------|
| `users`           | Customers, owners and admins (`role` column)    |                              |
| `halls`           | Hall details, owned by one owner                | users 1 : N halls            |
| `facilities`      | Parking, A/C, catering, …                       |                              |
| `hall_facilities` | Which hall has which facility                   | halls M : N facilities       |
| `occasion_types`  | Wedding, condolence, graduation, …              |                              |
| `hall_occasions`  | Which occasions a hall accepts                  | halls M : N occasion_types   |
| `bookings`        | A customer's request for a hall on a date/slot  | users 1 : N bookings, halls 1 : N bookings |
| `blocked_dates`   | Days the owner marks as unavailable             | halls 1 : N blocked_dates    |

Indexes are added on the columns used for searching and filtering (`governorate`, `price`, `capacity`, `status`) and on `bookings(hall_id, event_date)` for the calendar.

---

## 4. Project requirements checklist

| Requirement                     | Status | Where |
|---------------------------------|--------|-------|
| User registration               | ✅ | `register.php` |
| User login / logout             | ✅ | `login.php`, `logout.php` |
| Read (display data)             | ✅ | `index.php`, dashboards |
| Insert                          | 🔲 | Add hall, make booking |
| Update                          | 🔲 | Edit hall, accept/reject booking, approve hall |
| Delete                          | 🔲 | Delete hall, cancel booking, remove user |
| Form validation & errors        | ✅ | PHP checks + `js/main.js` |
| Session management              | ✅ | `includes/auth.php` |
| Role-based access               | ✅ | `require_role()` on every dashboard |
| Search & filter                 | ✅ | `index.php` (more filters to add: facilities, occasion) |
| Responsive design               | ✅ | `css/style.css` (480px / 768px breakpoints) |
| Indexing                        | ✅ | `database/makanak.sql` |
| Password hashing                | ✅ | `password_hash()` / `password_verify()` |
| SQL injection prevention        | ✅ | PDO prepared statements everywhere |
| Availability calendar           | 🔲 | `hall.php` |
| Documentation + ER diagram      | 🔲 | Report |
| Video demo                      | 🔲 | – |

### Pages still to build

- `hall.php` – hall details, availability calendar (month table), booking form
- `owner/hall_form.php` – add / edit a hall with facilities, occasions and a picture
- `owner/` – accept / reject a booking, block dates, delete a hall
- `customer/` – cancel a pending booking
- `admin/` – approve / reject halls, `users.php` to manage users

---

## 5. How we work as a team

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
5. **If you change the database**, export it from phpMyAdmin (Export → SQL) and replace `database/makanak.sql` in the same commit, so everyone can re-import it.

### Coding rules (same style as the lectures)

- Connect with `include 'includes/connect.php';` (PDO).
- Always use `prepare()` + `execute([...])` – never put user input directly in SQL.
- PHP logic at the top of the page, HTML at the bottom.
- Validate with `$flag` / `$message` and show the message above the form.
- Print user data with `e($value)` to prevent XSS.
- Use `POST` for insert/update/delete and `GET` for search, then `header("Location: ...")` after saving.
- Protect pages with `require_role(['owner'])`, etc.
