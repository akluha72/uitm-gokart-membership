# Wireframes — Velocity Karting Club

Low-fidelity wireframes for the main pages (report section *3.1 Wireframe*).
These describe the layout; take matching screenshots of the finished pages for
the report.

Every page shares a **consistent layout**: a fixed top navigation bar (with the
club logo, main links, theme toggle and login/logout), the page content in a
centered container, and a footer with quick links and contact details.

---

## 1. Home / Welcome (`index.php`)

```
+--------------------------------------------------------------+
|  [LOGO] Velocity Karting   Home About Staff Policy   [Login] |
+--------------------------------------------------------------+
|                                                              |
|        ===========  HERO BANNER  ===========                 |
|            "FEEL THE SPEED"                                  |
|         [ Become a Member ]  [ Learn More ]                 |
|        =====================================                 |
|                                                              |
|   [ 1600 Members ]  [ 900 Sessions ]  [ Best Lap 0:51 ]     |
|                                                              |
|   MEMBERSHIP PLANS                                           |
|   +----------+  +----------+  +----------+                   |
|   | Rookie   |  | Racer    |  | Pro      |                   |
|   | RM120/yr |  | RM250/yr |  | RM480/yr |                   |
|   | perks... |  | perks... |  | perks... |                   |
|   | [Choose] |  | [Choose] |  | [Choose] |                   |
|   +----------+  +----------+  +----------+                   |
+--------------------------------------------------------------+
|  FOOTER: quick links | contact | copyright                   |
+--------------------------------------------------------------+
```

## 2. Registration (`register.php`)

```
+----------------------------------------+
|            JOIN THE GRID                |
|  +----------------------------------+  |
|  | Username        | Full Name      |  |
|  | Email           | Phone          |  |
|  | IC Number       | Date of Birth  |  |
|  | Address ....................... |  |
|  | Membership Plan [ dropdown v ]   |  |
|  | Password  [strength bar] [eye]   |  |
|  | Confirm Password                 |  |
|  |        [ Create Account ]        |  |
|  +----------------------------------+  |
|  Already a member? Log in              |
+----------------------------------------+
```
Live JavaScript validation, password strength meter, show/hide toggle.

## 3. Login (`login.php`)

```
+--------------------------------+
|         MEMBER LOGIN           |
|  Username or Email [________]  |
|  Password  [__________] [eye]  |
|  [x] Remember me for 30 days   |
|         [   Login   ]          |
|  New here? Create an account   |
+--------------------------------+
```

## 4. Member Dashboard (`member/dashboard.php`)

```
+--------------------------------------------------------------+
|  Welcome, <name>               Last visit: 2026-07-08 10:11  |
+--------------------------------------------------------------+
|  [ Racer Membership · Active · expires 12 Mar 2027 ] [Renew] |
+--------------------------------------------------------------+
|  [ Best Lap 0:52 ]  [ Upcoming 2 ]  [ Member since 2025 ]   |
+--------------------------------------------------------------+
|  Recent Payments (table)   |   Upcoming Bookings (table)     |
+--------------------------------------------------------------+
```

## 5. Membership Payment (`member/payment.php`)

```
+----------------------------------------+
|         MEMBERSHIP PAYMENT             |
|  Plan  [ Pro — RM480/year   v ]        |
|  +----------------------------------+  |
|  | Amount due:            RM 480.00 |  |
|  +----------------------------------+  |
|  ( ) FPX Online Banking  ( ) Card      |
|  --- FPX: [ Bank dropdown v ] ---      |
|  --- Card: number / expiry / cvv ---   |
|         [ 🔒 Pay RM 480.00 ]           |
+----------------------------------------+
```
Card number auto-formats + Luhn-checked in JS; amount updates live; a
"Processing…" spinner simulates the gateway before recording the payment.

## 6. Admin — Members (`admin/members.php`)

```
+--------------------------------------------------------------+
|  MANAGE MEMBERS                                              |
|  [ search q ........ ] [tier v] [status v] [ Search ]        |
|  Found 1601 members.                                        |
|  +------+----------+--------+-------+------+--------+------+  |
|  | ID   | Name     | Email  | Tier  | Exp  | Status | ⚙   |  |
|  |------+----------+--------+-------+------+--------+------|  |
|  | 42   | Tan ...  | ...    | Racer | date | active |✎⏸🗑 |  |
|  +------+----------+--------+-------+------+--------+------+  |
|          << Prev  1 2 3 ... 81  Next >>                      |
+--------------------------------------------------------------+
```

## 7. Admin — Payments (`admin/payments.php`)

```
+--------------------------------------------------------------+
|  MEMBERSHIP PAYMENTS                                        |
|  [ search name/ref ...... ] [ status v ] [ Search Payments ] |
|  [Records: 2445]  [Total Paid (filtered): RM 512,340.00]     |
|  +-----------+---------+------+--------+--------+---------+   |
|  | Reference | Member  | Amt  | Method | Status | Date    |   |
|  +-----------+---------+------+--------+--------+---------+   |
|          << Prev  1 2 3 ...  Next >>                          |
+--------------------------------------------------------------+
```

## 8. Admin — Dashboard (`admin/dashboard.php`)

```
+--------------------------------------------------------------+
|  [Total 1601] [Active 1040] [Revenue RM..] [Bookings today]  |
+--------------------------------------------------------------+
|  Monthly Revenue (bar chart)     |  Members by Tier (donut)  |
+--------------------------------------------------------------+
|  Payment status breakdown        |  quick action buttons     |
+--------------------------------------------------------------+
```
