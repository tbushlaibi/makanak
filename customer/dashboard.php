<?php
// customer/dashboard.php - Customer sees their booking requests and status
include '../includes/connect.php';
include '../includes/auth.php';
require_role(['customer']);

$stmt = $conn->prepare("SELECT bookings.*, halls.name AS hall_name
                        FROM bookings
                        INNER JOIN halls ON bookings.hall_id = halls.id
                        WHERE bookings.customer_id = ?
                        ORDER BY bookings.event_date DESC");
$stmt->execute([$_SESSION['user_id']]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "My Bookings";
include '../includes/header.php';
?>
<h1>My Bookings</h1>

<?php if (count($bookings) == 0): ?>
    <p>You have no bookings yet. <a href="../index.php">Browse halls</a> to make one.</p>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Hall</th><th>Date</th><th>Slot</th><th>Guests</th><th>Status</th></tr>
        </thead>
        <tbody>
        <?php foreach ($bookings as $b): ?>
            <tr>
                <td><?= e($b['hall_name']) ?></td>
                <td><?= e($b['event_date']) ?></td>
                <td><?= e($b['time_slot']) ?></td>
                <td><?= (int)$b['guests'] ?></td>
                <td><span class="badge badge-<?= e($b['status']) ?>"><?= e($b['status']) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>
