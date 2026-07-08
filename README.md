# Velocity Karting Club — Online Membership System

ICT600 group project. An online **go-karting club membership system** built with
HTML, CSS, JavaScript, **plain PHP** and **MySQL/MariaDB**.

---

## 1. Requirements

- [Laragon](https://laragon.org/) (or XAMPP) with **PHP 8.1+** and **MySQL 8 / MariaDB**
- A modern web browser

## 2. Setup (Laragon)

1. Copy this project folder into `C:\laragon\www\` (already done if you cloned here).
2. Start Laragon → **Start All** (Apache + MySQL).
3. Create the database and import the data using **phpMyAdmin**:
   - Open `http://localhost/phpmyadmin`
   - Go to the **SQL / Import** tab and run **`database/schema.sql`** first
     (this creates the `velocity_karting` database and all tables).
   - Then select the `velocity_karting` database and import **`database/seed.sql`**
     (this loads 1,600+ members and their payments, bookings and lap times).

   > Command-line alternative:
   > ```
   > mysql -u root < database/schema.sql
   > mysql -u root velocity_karting < database/seed.sql
   > ```

4. Open the site at:
   `http://localhost/lutfi-uitm-php-project/`

## 3. Configuration

Edit `includes/config.php` if your database credentials differ:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'velocity_karting');
define('DB_USER', 'root');
define('DB_PASS', '');
define('BASE_URL', '/lutfi-uitm-php-project'); // change when deploying to hosting
```

## 4. Default Login Accounts

| Role   | Username | Password    |
|--------|----------|-------------|
| Admin  | `admin`  | `Admin@123` |
| Member | `demo`   | `Demo@123`  |

All seeded members share the password `Member@123` (log in with any seeded
username, e.g. `tan5`, or search the members table in the admin panel).

## 5. Feature Map (assignment requirements)

| Requirement | Where |
|-------------|-------|
| Public pages (welcome, about, staff directory, site policy) | `index.php`, `about.php`, `staff.php`, `policy.php` |
| Membership registration | `register.php` |
| Member view/update profile | `member/profile.php` |
| Online membership payment | `member/payment.php` → `member/payment_process.php` → `member/receipt.php` |
| Admin view members | `admin/members.php` |
| Admin view payments + search by name & status | `admin/payments.php` |
| Extra: track session booking (AJAX) | `member/bookings.php`, `member/booking_slots.php`, `admin/bookings.php` |
| Extra: lap times + leaderboard | `admin/laptimes.php`, `member/leaderboard.php` |
| Extra: admin dashboard with charts | `admin/dashboard.php` |

## 6. Technology & Persistence

- **Frontend:** HTML5, Bootstrap 5 (CDN), custom CSS (`assets/css/style.css`),
  JavaScript (`assets/js/main.js` + inline page scripts), Chart.js for charts.
- **Backend:** plain PHP with PDO prepared statements.
- **Database:** MySQL (`velocity_karting`).
- **Data persistence (all three demonstrated):**
  - **Session** — logged-in user id/role.
  - **Cookies** — remember-me auto-login, dark/light theme, last-visit timestamp.
  - **Database** — users, payments, bookings, lap times.

## 7. Security

- Passwords hashed with `password_hash()` / verified with `password_verify()`.
- All queries use **PDO prepared statements** (SQL-injection safe).
- All output escaped with `htmlspecialchars()` (XSS safe) via the `e()` helper.
- Server-side input validation (email, phone, IC, username, password) in
  `includes/functions.php`, mirrored by client-side JavaScript validation.
- Role-based access control: `require_login()` and `require_admin()` guards.

## 8. Documentation (`docs/`)

- `docs/ERD.md` — Entity Relationship Diagram (Mermaid).
- `docs/wireframes.md` — page wireframes.
- `docs/report-draft.md` — draft of the group project report.

## 9. Submission checklist (zip for UFuture)

1. `lutfi-uitm-php-project/` — the system folder.
2. `database/schema.sql` + `database/seed.sql` — database & tables extraction.
3. Slide presentation (add separately).
4. Report (export `docs/report-draft.md` to PDF after filling in screenshots).
