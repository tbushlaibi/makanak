<?php
// api/availability.php - Returns which slots of a hall cannot be booked on one day (JSON)
// Used by js/booking.js when the customer changes the date in the booking form.
// Example:  api/availability.php?hall_id=1&date=2027-01-15
// Answer:   {"status":"success","taken":["Evening","Full Day"],"blocked":false}
// A slot is "taken" when it clashes with a pending or accepted booking:
// e.g. a Morning booking makes Morning and Full Day taken.
include '../includes/connect.php';
include '../includes/auth.php';
include '../includes/booking_rules.php';

header('Content-Type: application/json');

$hall_id = $_GET['hall_id'] ?? '';
$date    = $_GET['date'] ?? '';

// Check the input before using it
$parts = explode('-', $date);
if (!ctype_digit($hall_id)) {
    echo json_encode(['status' => 'error', 'message' => 'Hall id is required']);
    exit;
}
if (count($parts) != 3 || !checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0])) {
    echo json_encode(['status' => 'error', 'message' => 'Date must be in the format YYYY-MM-DD']);
    exit;
}

// Bookings that already hold a slot on this day
$day_bookings = bookings_on_day($conn, $hall_id, $date);

// A slot is taken if it clashes with any of these bookings
$taken = [];
foreach ($all_slots as $slot) {
    foreach ($day_bookings as $b) {
        if (slots_clash($slot, $b['time_slot'])) {
            $taken[] = $slot;
            break;
        }
    }
}

// Is the whole day closed by the owner?
$stmt = $conn->prepare("SELECT * FROM blocked_dates WHERE hall_id = ? AND blocked_date = ?");
$stmt->execute([$hall_id, $date]);
$blocked = $stmt->fetch() ? true : false;

echo json_encode(['status' => 'success', 'taken' => $taken, 'blocked' => $blocked]);
?>
