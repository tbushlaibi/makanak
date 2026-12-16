<?php
// customer/dashboard.php - Customer sees their booking requests and can cancel them
include '../includes/connect.php';
include '../includes/auth.php';
require_role(['customer']);

$today = date('Y-m-d');

// ---------- Cancel a booking (POST) ----------
// A booking can be cancelled while it is pending, or when it is accepted
// and the date is still in the future. It is never deleted, only marked as cancelled.
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cancel_id'])) {
    $stmt = $conn->prepare("UPDATE bookings SET status = 'cancelled'
                            WHERE id = ? AND customer_id = ?
                            AND (status = 'pending' OR (status = 'accepted' AND event_date > ?))");
    $stmt->execute([$_POST['cancel_id'], $_SESSION['user_id'], $today]);

    // rowCount() tells us if a row was really changed
    if ($stmt->rowCount() == 1) {
        set_flash("Your booking was cancelled.");
    } else {
        set_flash("This booking cannot be cancelled.", 'error');
    }
    header("Location: dashboard.php");
    exit;
}

// ---------- List the customer's bookings ----------
$stmt = $conn->prepare("SELECT bookings.*, halls.name AS hall_name, occasion_types.name AS occasion_name
                        FROM bookings
                        INNER JOIN halls ON bookings.hall_id = halls.id
                        INNER JOIN occasion_types ON bookings.occasion_id = occasion_types.id
                        WHERE bookings.customer_id = ?
                        ORDER BY bookings.event_date DESC
                        LIMIT 100");
$stmt->execute([$_SESSION['user_id']]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Numbers for the stat cards at the top
$pending_count  = 0;
$upcoming_count = 0;
foreach ($bookings as $b) {
    if ($b['status'] == 'pending') {
        $pending_count++;
    }
    if ($b['status'] == 'accepted' && $b['event_date'] > $today) {
        $upcoming_count++;
    }
}

$page_title = "My Bookings";
include '../includes/header.php';
?>
<h1>My Bookings</h1>
<?php show_flash(); ?>

<section class="stats">
    <div class="stat"><span class="stat-icon"><?= icon('calendar') ?></span><div><strong><?= count($bookings) ?></strong><span>All bookings</span></div></div>
    <div class="stat"><span class="stat-icon"><?= icon('clock') ?></span><div><strong><?= $pending_count ?></strong><span>Waiting for the owner</span></div></div>
    <div class="stat"><span class="stat-icon"><?= icon('check') ?></span><div><strong><?= $upcoming_count ?></strong><span>Accepted and coming up</span></div></div>
</section>

<?php if (count($bookings) == 0): ?>
    <p>You have no bookings yet. <a href="../index.php">Browse halls</a> to make one.</p>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Hall</th><th>Date</th><th>Slot</th><th>Occasion</th><th>Guests</th><th>Total (BHD)</th><th>Status</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php foreach ($bookings as $b): ?>
            <tr>
                <td><a href="../hall.php?id=<?= (int)$b['hall_id'] ?>"><?= e($b['hall_name']) ?></a></td>
                <td><?= e($b['event_date']) ?></td>
                <td><?= e($b['time_slot']) ?></td>
                <td><?= e($b['occasion_name']) ?></td>
                <td><?= (int)$b['guests'] ?></td>
                <td><?= number_format($b['total_price'], 3) ?></td>
                <td><span class="badge badge-<?= e($b['status']) ?>"><?= e($b['status']) ?></span></td>
                <td>
                    <?php if ($b['status'] == 'pending' || ($b['status'] == 'accepted' && $b['event_date'] > $today)): ?>
                        <form method="POST" action="" class="inline-form" onsubmit="return confirm('Cancel this booking?');">
                            <input type="hidden" name="cancel_id" value="<?= (int)$b['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-small">Cancel</button>
                        </form>
                    <?php else: ?>
                        <span class="muted">-</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>
