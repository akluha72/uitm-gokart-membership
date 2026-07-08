<?php
/**
 * Session + authentication layer.
 * Include this at the top of every page (header.php already does it).
 *
 * Data persistence demonstrated here:
 *  - SESSION : logged-in user id/role
 *  - COOKIE  : "remember me" auto-login token, last visit timestamp
 *  - DATABASE: users table (token stored hashed)
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Log a user in: set session + optional remember-me cookie. */
function auth_login(array $user, bool $remember = false): void
{
    global $pdo;

    session_regenerate_id(true); // prevent session fixation
    $_SESSION['user_id']   = (int)$user['id'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['full_name'] = $user['full_name'];

    if ($remember) {
        $token = bin2hex(random_bytes(32));
        $stmt  = $pdo->prepare('UPDATE users SET remember_token = ? WHERE id = ?');
        $stmt->execute([hash('sha256', $token), $user['id']]);
        // cookie value: userId:token, valid 30 days
        setcookie('vkc_remember', $user['id'] . ':' . $token, [
            'expires'  => time() + 60 * 60 * 24 * 30,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

/** Try auto-login from the remember-me cookie. */
function auth_check_remember(): void
{
    global $pdo;

    if (isset($_SESSION['user_id']) || empty($_COOKIE['vkc_remember'])) {
        return;
    }
    $parts = explode(':', $_COOKIE['vkc_remember'], 2);
    if (count($parts) !== 2 || !ctype_digit($parts[0])) {
        return;
    }
    [$id, $token] = $parts;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND status = 'active'");
    $stmt->execute([(int)$id]);
    $user = $stmt->fetch();

    if ($user && $user['remember_token']
        && hash_equals($user['remember_token'], hash('sha256', $token))) {
        auth_login($user, false); // session only; keep existing cookie
    }
}

/** Log out: clear session, remember cookie and DB token. */
function auth_logout(): void
{
    global $pdo;

    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare('UPDATE users SET remember_token = NULL WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
    }
    $_SESSION = [];
    session_destroy();
    setcookie('vkc_remember', '', time() - 3600, '/');
}

/** Is anyone logged in? */
function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

/** Is the logged-in user an administrator? */
function is_admin(): bool
{
    return is_logged_in() && $_SESSION['role'] === 'admin';
}

/** Fetch the full user row of the logged-in user (or null). */
function current_user(): ?array
{
    global $pdo;

    if (!is_logged_in()) {
        return null;
    }
    $stmt = $pdo->prepare(
        'SELECT u.*, t.name AS tier_name, t.annual_fee
           FROM users u
      LEFT JOIN membership_tiers t ON t.id = u.tier_id
          WHERE u.id = ?'
    );
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

/** Guard: page requires a logged-in member (or admin). */
function require_login(): void
{
    if (!is_logged_in()) {
        flash_set('warning', 'Please log in to access that page.');
        redirect('/login.php');
    }
}

/** Guard: page requires administrator role. */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        flash_set('danger', 'Administrator access only.');
        redirect('/member/dashboard.php');
    }
}

// Attempt cookie auto-login on every request, then track last visit (cookie demo)
auth_check_remember();
setcookie('vkc_last_visit', date('Y-m-d H:i:s'), [
    'expires' => time() + 60 * 60 * 24 * 365,
    'path'    => '/',
]);
