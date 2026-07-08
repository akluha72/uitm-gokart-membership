<?php
/**
 * Shared helper functions: input filtering, output escaping, flash messages.
 */

/** Escape a value for safe HTML output (XSS protection). */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Trim and collapse whitespace from a text input. */
function clean_text(string $value): string
{
    return trim(preg_replace('/\s+/', ' ', $value));
}

/** Validate an e-mail address. Returns filtered email or false. */
function valid_email(string $email)
{
    return filter_var(trim($email), FILTER_VALIDATE_EMAIL);
}

/** Validate a Malaysian phone number, e.g. 012-3456789 or 0123456789. */
function valid_phone(string $phone): bool
{
    return (bool)preg_match('/^01[0-9]-?[0-9]{7,8}$|^0[3-9][0-9]?-?[0-9]{7,8}$/', trim($phone));
}

/** Validate a Malaysian IC number, e.g. 990101-14-5678 or 990101145678. */
function valid_ic(string $ic): bool
{
    return (bool)preg_match('/^[0-9]{6}-?[0-9]{2}-?[0-9]{4}$/', trim($ic));
}

/** Validate a username: 4-20 chars, letters/digits/underscore. */
function valid_username(string $username): bool
{
    return (bool)preg_match('/^[A-Za-z0-9_]{4,20}$/', trim($username));
}

/** Password policy: at least 8 chars with a letter and a digit. */
function valid_password(string $password): bool
{
    return strlen($password) >= 8
        && preg_match('/[A-Za-z]/', $password)
        && preg_match('/[0-9]/', $password);
}

/** Store a one-time flash message in the session. */
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Return and clear the flash message, or null. */
function flash_get(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/** Format an amount as Malaysian Ringgit. */
function money(float $amount): string
{
    return 'RM ' . number_format($amount, 2);
}

/** Format milliseconds as a lap time string M:SS.mmm */
function lap_time(int $ms): string
{
    $minutes = intdiv($ms, 60000);
    $seconds = intdiv($ms % 60000, 1000);
    $millis  = $ms % 1000;
    return sprintf('%d:%02d.%03d', $minutes, $seconds, $millis);
}

/** Redirect helper (path is relative to BASE_URL). */
function redirect(string $path): void
{
    header('Location: ' . BASE_URL . $path);
    exit;
}
