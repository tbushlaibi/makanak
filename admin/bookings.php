<?php
// admin/bookings.php - Read-only list of all bookings on the platform, with a status filter
include '../includes/connect.php';
include '../includes/auth.php';
require_role(['admin']);

$status = $_GET['status'] ?? 'all';
if (!in_array($status, ['all', 'pending', 'accepted', 'rejected', 'cancelled'])) {
    $status = 'all';
}

$sql = "SELECT bookings.*, halls.name AS hall_name, users.full_name AS customer_name,
               occasion_types.name AS occasion_name
        FROM bookings
        INNER JOIN halls ON bookings.hall_id = halls.id
        INNER JOIN users ON bookings.customer_id = users.id
        INNER JOIN occasion_types ON bookings.occasion_id = occasion_types.id";
$params = [];
if ($status != 'all') {
    $sql .= " WHERE bookings.status = ?";
    $params[] = $status;
}
$sql .= " ORDER BY bookings.event_date DESC LIMIT 200";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "All bookings";
include '../includes/header.php';
?>
<h1>All bookings</h1>

<!-- Status filter -->
<nav class="tabs">
    <?php foreach (['all', 'pending', 'accepted', 'rejected', 'cancelled'] as $s): ?>
        <a href="bookings.php?status=<?= $s ?>" class="<?= $status == $s ? 'active' : '' ?>"><?= ucfirst($s) ?></a>
    <?php endforeach; ?>
</nav>

<p class="results-count"><?= count($bookings) ?> <?= count($bookings) == 1 ? 'booking' : 'bookings' ?></p>

<?php if (count($bookings) > 0): ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Hall</th><th>Customer</th><th>Date</th><th>Slot</th><th>Occasion</th><th>Guests</th><th>Total (BHD)</th><th>Status</th><th>Requested on</th></tr>
        </thead>
        <tbody>
        <?php foreach ($bookings as $b): ?>
            <tr>
                <td><a href="../hall.php?id=<?= (int)$b['hall_id'] ?>"><?= e($b['hall_name']) ?></a></td>
                <td><?= e($b['customer_name']) ?></td>
                <td><?= e($b['event_date']) ?></td>
                <td><?= e($b['time_slot']) ?></td>
                <td><?= e($b['occasion_name']) ?></td>
                <td><?= (int)$b['guests'] ?></td>
                <td><?= number_format($b['total_price'], 3) ?></td>
                <td><span class="badge badge-<?= e($b['status']) ?>"><?= e($b['status']) ?></span></td>
                <td><?= e(date('Y-m-d', strtotime($b['created_at']))) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>
