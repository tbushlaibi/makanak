<?php
// owner/dashboard.php - Hall owner sees their halls and pending booking requests
include '../includes/connect.php';
include '../includes/auth.php';
require_role(['owner']);

// The owner's halls, with the number of pending requests for each hall.
// LEFT JOIN keeps halls that have no requests (their count is 0).
$stmt = $conn->prepare("SELECT halls.*, COUNT(bookings.id) AS pending_count
                        FROM halls
                        LEFT JOIN bookings ON bookings.hall_id = halls.id AND bookings.status = 'pending'
                        WHERE halls.owner_id = ?
                        GROUP BY halls.id
                        ORDER BY halls.created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$halls = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Booking requests waiting for a decision (the newest 10, the rest are on bookings.php)
$stmt = $conn->prepare("SELECT bookings.*, halls.name AS hall_name, users.full_name AS customer_name
                        FROM bookings
                        INNER JOIN halls ON bookings.hall_id = halls.id
                        INNER JOIN users ON bookings.customer_id = users.id
                        WHERE halls.owner_id = ? AND bookings.status = 'pending'
                        ORDER BY bookings.event_date
                        LIMIT 10");
$stmt->execute([$_SESSION['user_id']]);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Numbers for the stat cards at the top
$approved_count = 0;
$waiting_count  = 0;
foreach ($halls as $h) {
    if ($h['status'] == 'approved') {
        $approved_count++;
    }
    $waiting_count += $h['pending_count'];
}

$page_title = "My Halls";
include '../includes/header.php';
?>
<h1>My Halls</h1>
<?php show_flash(); ?>

<section class="stats">
    <div class="stat"><span class="stat-icon"><?= icon('hall') ?></span><div><strong><?= count($halls) ?></strong><span>My halls</span></div></div>
    <div class="stat"><span class="stat-icon"><?= icon('check') ?></span><div><strong><?= $approved_count ?></strong><span>Approved halls</span></div></div>
    <div class="stat"><span class="stat-icon"><?= icon('clock') ?></span><div><strong><?= $waiting_count ?></strong><span>Requests waiting</span></div></div>
</section>

<p><a class="btn" href="hall_form.php">Add a new hall</a></p>

<?php if (count($halls) == 0): ?>
    <p>You have not added any halls yet.</p>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Name</th><th>Area</th><th>Capacity</th><th>Price (BHD)</th><th>Status</th><th>Pending requests</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($halls as $h): ?>
            <tr>
                <td><?= e($h['name']) ?></td>
                <td><?= e($h['area']) ?></td>
                <td><?= (int)$h['capacity'] ?></td>
                <td><?= number_format($h['price'], 3) ?></td>
                <td><span class="badge badge-<?= e($h['status']) ?>"><?= e($h['status']) ?></span></td>
                <td>
                    <?php if ($h['pending_count'] > 0): ?>
                        <a href="bookings.php?status=pending"><?= (int)$h['pending_count'] ?> waiting</a>
                    <?php else: ?>
                        0
                    <?php endif; ?>
                </td>
                <td>
                    <div class="actions">
                        <a class="btn btn-light btn-small" href="../hall.php?id=<?= (int)$h['id'] ?>">View</a>
                        <a class="btn btn-light btn-small" href="hall_form.php?id=<?= (int)$h['id'] ?>">Edit</a>
                        <a class="btn btn-light btn-small" href="blocked_dates.php?hall_id=<?= (int)$h['id'] ?>">Blocked dates</a>
                        <form method="POST" action="delete_hall.php" class="inline-form"
                              onsubmit="return confirm('Delete this hall? All its bookings will be deleted too.');">
                            <input type="hidden" name="id" value="<?= (int)$h['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-small">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>

<h2>Booking requests</h2>
<?php if (count($requests) == 0): ?>
    <p>No requests waiting for your answer.</p>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Hall</th><th>Customer</th><th>Date</th><th>Slot</th><th>Guests</th><th>Total (BHD)</th></tr>
        </thead>
        <tbody>
        <?php foreach ($requests as $r): ?>
            <tr>
                <td><?= e($r['hall_name']) ?></td>
                <td><?= e($r['customer_name']) ?></td>
                <td><?= e($r['event_date']) ?></td>
                <td><?= e($r['time_slot']) ?></td>
                <td><?= (int)$r['guests'] ?></td>
                <td><?= number_format($r['total_price'], 3) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>
<p><a class="btn btn-light" href="bookings.php">Accept or reject requests &rarr;</a></p>
<?php include '../includes/footer.php'; ?>
