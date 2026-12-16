<?php
// admin/dashboard.php - Platform overview and halls waiting for approval
include '../includes/connect.php';
include '../includes/auth.php';
require_role(['admin']);

// ---------- Approve or reject a pending hall (POST) ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['hall_id'], $_POST['action'])
    && in_array($_POST['action'], ['approve', 'reject'])) {
    if ($_POST['action'] == 'approve') {
        $new_status = 'approved';
    } else {
        $new_status = 'rejected';
    }

    // Only halls that are still pending can be changed here
    $stmt = $conn->prepare("UPDATE halls SET status = ? WHERE id = ? AND status = 'pending'");
    $stmt->execute([$new_status, $_POST['hall_id']]);

    if ($stmt->rowCount() == 1) {
        set_flash($new_status == 'approved' ? "The hall was approved and is now public." : "The hall was rejected.");
    } else {
        set_flash("This hall was not found or was already reviewed.", 'error');
    }
    header("Location: dashboard.php");
    exit;
}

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
                        ORDER BY halls.created_at
                        LIMIT 50");
$stmt->execute();
$pending = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Admin Dashboard";
include '../includes/header.php';
?>
<h1>Admin Dashboard</h1>
<?php show_flash(); ?>

<section class="stats">
    <div class="stat"><span class="stat-icon"><?= icon('user') ?></span><div><strong><?= $total_users ?></strong><span>Users</span></div></div>
    <div class="stat"><span class="stat-icon"><?= icon('hall') ?></span><div><strong><?= $total_halls ?></strong><span>Approved halls</span></div></div>
    <div class="stat"><span class="stat-icon"><?= icon('clock') ?></span><div><strong><?= $pending_halls ?></strong><span>Halls to review</span></div></div>
    <div class="stat"><span class="stat-icon"><?= icon('calendar') ?></span><div><strong><?= $total_bookings ?></strong><span>Bookings</span></div></div>
</section>

<p class="actions">
    <a class="btn btn-light" href="halls.php">Manage halls</a>
    <a class="btn btn-light" href="users.php">Manage users</a>
    <a class="btn btn-light" href="bookings.php">All bookings</a>
</p>

<h2>Halls waiting for approval</h2>
<?php if (count($pending) == 0): ?>
    <p>Nothing to review right now.</p>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Hall</th><th>Owner</th><th>Area</th><th>Capacity</th><th>Price (BHD)</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($pending as $h): ?>
            <tr>
                <td><a href="../hall.php?id=<?= (int)$h['id'] ?>"><?= e($h['name']) ?></a></td>
                <td><?= e($h['owner_name']) ?></td>
                <td><?= e($h['area']) ?>, <?= e($h['governorate']) ?></td>
                <td><?= (int)$h['capacity'] ?></td>
                <td><?= number_format($h['price'], 3) ?></td>
                <td>
                    <div class="actions">
                        <form method="POST" action="" class="inline-form" onsubmit="return confirm('Approve this hall? It will be shown to the public.');">
                            <input type="hidden" name="hall_id" value="<?= (int)$h['id'] ?>">
                            <button type="submit" name="action" value="approve" class="btn btn-success btn-small">Approve</button>
                        </form>
                        <form method="POST" action="" class="inline-form" onsubmit="return confirm('Reject this hall?');">
                            <input type="hidden" name="hall_id" value="<?= (int)$h['id'] ?>">
                            <button type="submit" name="action" value="reject" class="btn btn-danger btn-small">Reject</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>
