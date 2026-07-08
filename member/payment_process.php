<?php
/**
 * Processes a simulated membership payment.
 * Validates input server-side, records the payment, extends the
 * member's expiry by one year, then redirects to the receipt.
 */
require_once __DIR__ . '/../includes/auth.php';
require_login();
if (is_admin()) {
    redirect('/admin/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/member/payment.php');
}

$user    = current_user();
$tier_id = (int)($_POST['tier_id'] ?? 0);
$method  = ($_POST['method'] ?? '') === 'card' ? 'card' : 'fpx';

// Validate the selected tier server-side.
$stmt = $pdo->prepare('SELECT * FROM membership_tiers WHERE id = ?');
$stmt->execute([$tier_id]);
$tier = $stmt->fetch();

if (!$tier) {
    flash_set('danger', 'Invalid membership plan selected.');
    redirect('/member/payment.php');
}

// Basic server-side check of card details (defence in depth; JS also checks).
if ($method === 'card') {
    $card = preg_replace('/\D/', '', $_POST['card_number'] ?? '');
    if (strlen($card) < 13 || strlen($card) > 19 || !luhn_check($card)) {
        flash_set('danger', 'Card payment could not be verified. Please try again.');
        redirect('/member/payment.php');
    }
}

// Generate a unique reference number.
$reference = 'VKC' . date('Ymd') . strtoupper(bin2hex(random_bytes(3)));

// Record the payment (status = paid for this simulated gateway).
$stmt = $pdo->prepare(
    'INSERT INTO payments (user_id, tier_id, amount, method, reference_no, status, paid_at)
     VALUES (?, ?, ?, ?, ?, "paid", NOW())'
);
$stmt->execute([$user['id'], $tier_id, $tier['annual_fee'], $method, $reference]);
$payment_id = (int)$pdo->lastInsertId();

// Extend membership: if still active, add a year to the current expiry;
// otherwise start a fresh year from today. Also set the chosen tier.
$base   = ($user['membership_expiry'] && $user['membership_expiry'] >= date('Y-m-d'))
    ? $user['membership_expiry'] : date('Y-m-d');
$newExpiry = (new DateTime($base))->modify('+1 year')->format('Y-m-d');

$stmt = $pdo->prepare('UPDATE users SET tier_id = ?, membership_expiry = ?, status = "active" WHERE id = ?');
$stmt->execute([$tier_id, $newExpiry, $user['id']]);

flash_set('success', 'Payment successful! Your membership is now active.');
redirect('/member/receipt.php?id=' . $payment_id);


/** Luhn checksum for card numbers (server-side mirror of the JS check). */
function luhn_check(string $digits): bool
{
    $sum = 0;
    $double = false;
    for ($i = strlen($digits) - 1; $i >= 0; $i--) {
        $d = (int)$digits[$i];
        if ($double) {
            $d *= 2;
            if ($d > 9) { $d -= 9; }
        }
        $sum += $d;
        $double = !$double;
    }
    return $sum % 10 === 0;
}
