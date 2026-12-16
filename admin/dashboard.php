<?php
// admin/dashboard.php - Platform overview and halls waiting for approval
include '../includes/connect.php';
include '../includes/auth.php';
require_role(['admin']);

// Simple statistics ("monitor platform activity")
$total_users    = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_halls    = $conn->query("SELECT COUNT(*) FROM halls WHERE status = 'approved'")->fetchColumn();
$pending_halls  = $conn->query("SELECT COUNT(*) FROM halls WHERE status = 'pending'")->fetchColumn();
$total_bookings = $conn->query("SELECT COUNT(*) FROM bookings")->fetchColumn();

// Halls waiting for approval
$stmt = $conn->prepare("SELECT halls.*, users.full_name AS owner_name
                        FROM halls
                        INNER JOIN users ON halls.owner_id = users.id
                        WHERE halls.status = 'pending'
                        ORDER BY halls.created_at");
$stmt->execute();
$pending = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Admin Dashboard";
include '../includes/header.php';
?>
<h1>Admin Dashboard</h1>

<section class="stats">
    <div class="stat"><span><?= $total_users ?></span>Users</div>
    <div class="stat"><span><?= $total_halls ?></span>Approved halls</div>
    <div class="stat"><span><?= $pending_halls ?></span>Halls to review</div>
    <div class="stat"><span><?= $total_bookings ?></span>Bookings</div>
</section>

<h2>Halls waiting for approval</h2>
<?php if (count($pending) == 0): ?>
    <p>Nothing to review right now.</p>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Hall</th><th>Owner</th><th>Area</th><th>Capacity</th><th>Price (BHD)</th></tr>
        </thead>
        <tbody>
        <?php foreach ($pending as $h): ?>
            <tr>
                <td><?= e($h['name']) ?></td>
                <td><?= e($h['owner_name']) ?></td>
                <td><?= e($h['area']) ?>, <?= e($h['governorate']) ?></td>
                <td><?= (int)$h['capacity'] ?></td>
                <td><?= number_format($h['price'], 3) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>
<!-- Next: approve/reject buttons and a users.php page to manage users -->
<?php include '../includes/footer.php'; ?>
