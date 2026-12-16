<?php
// api/availability.php - Returns which slots of a hall are taken on one day (JSON)
// Used by js/booking.js when the customer changes the date in the booking form.
// Example:  api/availability.php?hall_id=1&date=2027-01-15
// Answer:   {"status":"success","taken":["Evening"],"blocked":false}
include '../includes/connect.php';
include '../includes/auth.php';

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

// Slots that already have a pending or accepted booking
$stmt = $conn->prepare("SELECT DISTINCT time_slot FROM bookings
                        WHERE hall_id = ? AND event_date = ?
                        AND status IN ('pending', 'accepted')");
$stmt->execute([$hall_id, $date]);
$taken = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $taken[] = $row['time_slot'];
}

// Is the whole day closed by the owner?
$stmt = $conn->prepare("SELECT * FROM blocked_dates WHERE hall_id = ? AND blocked_date = ?");
$stmt->execute([$hall_id, $date]);
$blocked = $stmt->fetch() ? true : false;

echo json_encode(['status' => 'success', 'taken' => $taken, 'blocked' => $blocked]);
?>
