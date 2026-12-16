<?php
// owner/dashboard.php - Hall owner sees their halls and pending booking requests
include '../includes/connect.php';
include '../includes/auth.php';
require_role(['owner']);

// The owner's halls
$stmt = $conn->prepare("SELECT * FROM halls WHERE owner_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$halls = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Booking requests waiting for a decision
$stmt = $conn->prepare("SELECT bookings.*, halls.name AS hall_name, users.full_name AS customer_name
                        FROM bookings
                        INNER JOIN halls ON bookings.hall_id = halls.id
                        INNER JOIN users ON bookings.customer_id = users.id
                        WHERE halls.owner_id = ? AND bookings.status = 'pending'
                        ORDER BY bookings.event_date");
$stmt->execute([$_SESSION['user_id']]);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "My Halls";
include '../includes/header.php';
?>
<h1>My Halls</h1>
<!-- hall_form.php (add / edit a hall) is the next page to build -->
<p><a class="btn" href="hall_form.php">Add a new hall</a></p>

<div class="table-wrap">
<table>
    <thead>
        <tr><th>Name</th><th>Area</th><th>Capacity</th><th>Price (BHD)</th><th>Status</th></tr>
    </thead>
    <tbody>
    <?php foreach ($halls as $h): ?>
        <tr>
            <td><?= e($h['name']) ?></td>
            <td><?= e($h['area']) ?></td>
            <td><?= (int)$h['capacity'] ?></td>
            <td><?= number_format($h['price'], 3) ?></td>
            <td><span class="badge badge-<?= e($h['status']) ?>"><?= e($h['status']) ?></span></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<h2>Booking requests</h2>
<?php if (count($requests) == 0): ?>
    <p>No requests waiting for your answer.</p>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Hall</th><th>Customer</th><th>Date</th><th>Slot</th><th>Guests</th></tr>
        </thead>
        <tbody>
        <?php foreach ($requests as $r): ?>
            <tr>
                <td><?= e($r['hall_name']) ?></td>
                <td><?= e($r['customer_name']) ?></td>
                <td><?= e($r['event_date']) ?></td>
                <td><?= e($r['time_slot']) ?></td>
                <td><?= (int)$r['guests'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>
