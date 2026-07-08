<?php
/**
 * AJAX endpoint: returns the list of already-booked time slots for a given
 * date as JSON, so the booking page can disable them (fetch API).
 */
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authorised']);
    exit;
}

$date = $_GET['date'] ?? '';
// Validate the date format strictly.
$d = DateTime::createFromFormat('Y-m-d', $date);
if (!$d || $d->format('Y-m-d') !== $date) {
    echo json_encode(['taken' => []]);
    exit;
}

$stmt = $pdo->prepare(
    "SELECT time_slot FROM bookings WHERE booking_date = ? AND status = 'booked'"
);
$stmt->execute([$date]);

echo json_encode(['taken' => $stmt->fetchAll(PDO::FETCH_COLUMN)]);
