# ICT600 Project Report — DRAFT

## Velocity Karting Club: Online Membership System

> **How to use this draft:** fill in the front-page details and group member
> names, replace every *[SCREENSHOT: …]* marker with a real screenshot from the
> running system, then export to PDF for submission. Source-code excerpts are
> already included from the actual project files.

---

## Front Page

- **Course:** ICT600
- **Project Title:** Velocity Karting Club — Online Membership System
- **Semester:** 20262 (March 2026 – July 2026)
- **Group Members:** _[Name 1, Name 2, Name 3, Name 4, (Name 5)]_
- **Lecturer:** _[Lecturer name]_
- **Date:** _[submission date]_

---

## Table of Contents

1. Introduction
2. System Requirement
3. System Design
   - 3.1 Wireframe
   - 3.2 ERD
4. Implementation
   - 4.1 Membership Registration
   - 4.2 Login & Security
   - 4.3 Online Membership Payment
   - 4.4 Admin Member Management & Payment Search
   - 4.5 Track Booking (AJAX) & Leaderboard
5. Conclusion
   - 5.1 System Weaknesses and Strengths
   - 5.2 Recommended System Improvements
6. References
7. Appendixes

---

## 1. Introduction

Velocity Karting Club is a fictitious go-karting club based in Shah Alam,
Selangor. As the club grew past a thousand members, manual paper-based
membership records and cash fee collection became slow and error-prone. This
project delivers an **online membership system** that lets the public register
as members, pay their annual membership fee online, book track sessions, and
track their lap times, while giving administrators tools to manage members and
monitor fee payments.

The system is a web application built with HTML, CSS, JavaScript and PHP, backed
by a MySQL database. It demonstrates client-side and server-side data
persistence (cookies, sessions and a relational database), secure
authentication, and complete CRUD operations.

**Objectives**
- Provide an easy public-facing site with membership information.
- Allow members to self-register, manage their profile, and pay fees online.
- Give administrators a searchable view of members and payments.
- Store all data securely and persistently in a MySQL database.

---

## 2. System Requirement

### 2.1 Functional Requirements

| # | Requirement | Status |
|---|-------------|--------|
| 1 | Public pages: welcome, about, staff directory, web site policy | Implemented |
| 2 | Membership registration | Implemented |
| 3 | Registered member can view and update profile | Implemented |
| 4 | Member can pay membership fee by online payment | Implemented |
| 5 | Administrator can view members | Implemented |
| 6 | Administrator can view payments; search by member name and payment status | Implemented |
| + | (Extra) Track session booking with live availability | Implemented |
| + | (Extra) Lap times and club leaderboard | Implemented |
| + | (Extra) Admin dashboard with statistics and charts | Implemented |

### 2.2 Non-Functional Requirements

- **Security** — password login, hashed passwords, prepared statements, output
  escaping, role-based access (members vs. administrator), and input filtering.
- **Consistency** — a shared header/footer gives every page the same navigation,
  colours and layout (racing black/red theme via Bootstrap 5).
- **Simplicity** — clean forms, clear calls to action, minimal clicks.
- **Structure / Navigation** — a persistent navigation bar with role-aware menus.
- **Functionality** — all functional requirements provided and tested.
- **Data persistence** — cookies (remember-me, theme, last visit), sessions
  (login state) and a MySQL database (all records).

### 2.3 Software & Hardware

- **Development:** Laragon (Apache, PHP 8.2, MySQL 8), any modern browser.
- **Languages/Tools:** HTML5, CSS3, JavaScript, PHP (PDO), Bootstrap 5, Chart.js.
- **Data volume:** 1,600+ member records seeded for realistic testing.

---

## 3. System Design

### 3.1 Wireframe

See `docs/wireframes.md`. *[SCREENSHOT: paste each wireframe or the rendered pages here]*

### 3.2 ERD

See `docs/ERD.md` — render the Mermaid diagram at <https://mermaid.live> and
paste the exported image here. The database has six tables:
`membership_tiers`, `users`, `payments`, `bookings`, `lap_times`, `staff`.

*[SCREENSHOT: ERD image]*

---

## 4. Implementation

Each function below includes a description, a screenshot placeholder, and a
representative source-code excerpt from the project.

### 4.1 Membership Registration

**Description.** A visitor fills the registration form, choosing a membership
tier. Input is validated on both the client (JavaScript) and the server (PHP).
Passwords are hashed before storage; the new member is logged in and sent to the
payment page.

*[SCREENSHOT: register.php form + a validation error state]*

**Source code (server-side validation & secure insert — `register.php`):**
```php
if (!valid_username($old['username'])) { $errors['username'] = '...'; }
if (!valid_email($old['email']))       { $errors['email'] = '...'; }
if (!valid_password($password))        { $errors['password'] = '...'; }
// ...
$stmt = $pdo->prepare(
    'INSERT INTO users (username, email, password, full_name, phone, ic_no,
                        dob, address, role, tier_id, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, "member", ?, "active")'
);
$stmt->execute([
    $old['username'], $old['email'],
    password_hash($password, PASSWORD_DEFAULT),   // hashed password
    $old['full_name'], $old['phone'], $old['ic_no'],
    $old['dob'] ?: null, $old['address'] ?: null, $old['tier_id'],
]);
```

### 4.2 Login & Security

**Description.** Members and administrators log in from one form. On success a
session is created; an optional "remember me" cookie enables auto-login for 30
days. Access to member and admin areas is protected by guard functions. This
function demonstrates all three persistence mechanisms and the security NFR.

*[SCREENSHOT: login.php + a logged-in dashboard]*

**Source code (password verification & session — `login.php` / `includes/auth.php`):**
```php
$stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1');
$stmt->execute([$username, $username]);
$user = $stmt->fetch();

if ($user && password_verify($password, $user['password'])) {
    auth_login($user, $remember);              // sets session + optional cookie
    redirect($user['role'] === 'admin' ? '/admin/dashboard.php'
                                        : '/member/dashboard.php');
}
```
```php
function require_admin(): void {
    require_login();
    if (!is_admin()) { redirect('/member/dashboard.php'); } // role guard
}
```

### 4.3 Online Membership Payment

**Description.** The member selects a plan and pays with a simulated FPX or card
gateway. The amount updates live; card numbers are Luhn-validated in JavaScript
and again on the server. A successful payment is recorded with a unique
reference number and extends the member's expiry date by one year. A printable
receipt is generated.

*[SCREENSHOT: payment.php (card view) + receipt.php]*

**Source code (record payment & extend membership — `member/payment_process.php`):**
```php
$reference = 'VKC' . date('Ymd') . strtoupper(bin2hex(random_bytes(3)));
$stmt = $pdo->prepare(
    'INSERT INTO payments (user_id, tier_id, amount, method, reference_no, status, paid_at)
     VALUES (?, ?, ?, ?, ?, "paid", NOW())'
);
$stmt->execute([$user['id'], $tier_id, $tier['annual_fee'], $method, $reference]);

$base = ($user['membership_expiry'] && $user['membership_expiry'] >= date('Y-m-d'))
      ? $user['membership_expiry'] : date('Y-m-d');
$newExpiry = (new DateTime($base))->modify('+1 year')->format('Y-m-d');
$pdo->prepare('UPDATE users SET tier_id = ?, membership_expiry = ?, status = "active" WHERE id = ?')
    ->execute([$tier_id, $newExpiry, $user['id']]);
```

**Source code (client-side Luhn check — `assets/js/main.js`):**
```javascript
function luhnValid(cardNumber) {
  const digits = cardNumber.replace(/\D/g, "");
  let sum = 0, double = false;
  for (let i = digits.length - 1; i >= 0; i--) {
    let d = parseInt(digits[i], 10);
    if (double) { d *= 2; if (d > 9) d -= 9; }
    sum += d; double = !double;
  }
  return sum % 10 === 0;
}
```

### 4.4 Admin Member Management & Payment Search

**Description.** Administrators view a paginated list of all 1,600+ members and
can search by name/email, filter by tier and status, and edit, activate,
deactivate or delete members (full CRUD). The payments page lets the admin
**search by member name and filter by payment status** (paid/pending/failed) —
requirement #6 — and shows the filtered total revenue.

*[SCREENSHOT: admin/members.php (with search) + admin/payments.php (status filter)]*

**Source code (parameterised search by name AND status — `admin/payments.php`):**
```php
$where = ['1=1']; $params = [];
if ($search !== '') {
    $where[] = '(u.full_name LIKE ? OR u.username LIKE ? OR p.reference_no LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if ($status !== '') { $where[] = 'p.status = ?'; $params[] = $status; }
$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT p.*, u.full_name, u.username, t.name AS tier_name
      FROM payments p JOIN users u ON u.id = p.user_id
      JOIN membership_tiers t ON t.id = p.tier_id
      WHERE $whereSql ORDER BY p.paid_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
```

### 4.5 Track Booking (AJAX) & Leaderboard

**Description.** Members book a track session; when they pick a date, JavaScript
uses the Fetch API to ask a PHP endpoint which slots are already taken and
disables them — a clear JavaScript + PHP integration. Lap times recorded by
admins are shown on a club leaderboard, formatted in JavaScript from
milliseconds to `M:SS.mmm`.

*[SCREENSHOT: member/bookings.php (slot list) + member/leaderboard.php]*

**Source code (AJAX fetch of taken slots — `member/bookings.php`):**
```javascript
const res  = await fetch(`.../member/booking_slots.php?date=${date}`);
const data = await res.json();
ALL_SLOTS.forEach((slot) => {
  const opt = document.createElement("option");
  opt.value = slot;
  opt.disabled = data.taken.includes(slot);   // grey out booked slots
  opt.textContent = opt.disabled ? `${slot} (fully booked)` : slot;
  slotSelect.appendChild(opt);
});
```
**Source code (JSON endpoint — `member/booking_slots.php`):**
```php
$stmt = $pdo->prepare("SELECT time_slot FROM bookings
                        WHERE booking_date = ? AND status = 'booked'");
$stmt->execute([$date]);
echo json_encode(['taken' => $stmt->fetchAll(PDO::FETCH_COLUMN)]);
```

---

## 5. Conclusion

### 5.1 System Weaknesses and Strengths

**Strengths**
- Meets all functional and non-functional requirements, plus useful extras
  (booking, leaderboard, analytics dashboard).
- Secure by design: hashed passwords, prepared statements, output escaping,
  role-based access and dual client/server validation.
- Consistent, responsive, mobile-friendly interface with a dark-mode option.
- Demonstrates all three data-persistence layers (cookie, session, database).
- Realistic scale — over 1,600 seeded members with pagination and search.

**Weaknesses**
- The payment gateway is **simulated**; it does not connect to a real bank/FPX,
  so no real funds move.
- No automated e-mail (e.g. payment receipt or expiry reminders).
- No "forgot password" self-service reset flow.
- The remember-me token, while hashed, is a simple single-token scheme.

### 5.2 Recommended System Improvements

- Integrate a real payment gateway (e.g. ToyyibPay/Billplz/Stripe) with webhooks.
- Add e-mail notifications for receipts and membership-expiry reminders.
- Add password reset via e-mail and optional two-factor authentication.
- Add a member-facing booking calendar and QR-code check-in at the track.
- Deploy to Microsoft Azure with HTTPS and automated database backups.

---

## 6. References (APA)

- The PHP Group. (2026). *PHP Manual: PDO & password hashing*. https://www.php.net/manual/
- Bootstrap. (2026). *Bootstrap 5 documentation*. https://getbootstrap.com/
- Chart.js. (2026). *Chart.js documentation*. https://www.chartjs.org/docs/
- Oracle. (2026). *MySQL 8.0 Reference Manual*. https://dev.mysql.com/doc/
- Mozilla. (2026). *MDN Web Docs: Fetch API*. https://developer.mozilla.org/

_(Adjust dates/authors to match APA 7th edition as required by your lecturer.)_

---

## 7. Appendixes

- Appendix A: `database/schema.sql` (table definitions).
- Appendix B: Default login accounts (see README).
- Appendix C: Full source code (project folder).
