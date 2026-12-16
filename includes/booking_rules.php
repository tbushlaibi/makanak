<?php
// booking_rules.php - The rules for time slots, clashes and prices.
// Include it after connect.php and auth.php on every page that checks bookings:
//   hall.php (calendar + booking form), api/availability.php, owner/bookings.php

// The three slots a customer can book
$all_slots = ['Morning', 'Evening', 'Full Day'];

// THE clash rule (used everywhere):
// Two bookings on the same hall and date clash if they have the same slot,
// or if one of them is 'Full Day'. Morning and Evening do not clash.
function slots_clash($slot_a, $slot_b) {
    return $slot_a == $slot_b || $slot_a == 'Full Day' || $slot_b == 'Full Day';
}

// Returns the bookings of one hall on one date that hold a slot
// (pending or accepted). Each row has id, time_slot and status.
function bookings_on_day($conn, $hall_id, $date) {
    $stmt = $conn->prepare("SELECT id, time_slot, status FROM bookings
                            WHERE hall_id = ? AND event_date = ?
                            AND status IN ('pending', 'accepted')");
    $stmt->execute([$hall_id, $date]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Price of one booking: the hall price is per slot,
// a full day costs the price times FULL_DAY_MULTIPLIER (see auth.php)
function booking_price($hall_price, $slot) {
    if ($slot == 'Full Day') {
        return round($hall_price * FULL_DAY_MULTIPLIER, 3);
    }
    return round($hall_price, 3);
}
?>
