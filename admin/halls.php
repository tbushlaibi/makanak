<?php
// admin/halls.php - All halls with search, status filter, view and delete
include '../includes/connect.php';
include '../includes/auth.php';
require_role(['admin']);

// ---------- Delete a hall (POST) ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_id'])) {
    $stmt = $conn->prepare("SELECT * FROM halls WHERE id = ?");
    $stmt->execute([$_POST['delete_id']]);
    $hall = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($hall) {
        // Its facilities, occasions, bookings and blocked dates are deleted by ON DELETE CASCADE
        $stmt = $conn->prepare("DELETE FROM halls WHERE id = ?");
        $stmt->execute([$hall['id']]);

        // Delete the picture file too (demo pictures are kept, see includes/auth.php)
        delete_hall_picture($hall['image']);
        set_flash("The hall \"" . $hall['name'] . "\" was deleted.");
    } else {
        set_flash("Hall not found.", 'error');
    }
    header("Location: halls.php");
    exit;
}

// ---------- Search and filter (GET) ----------
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';

$sql = "SELECT halls.*, users.full_name AS owner_name
        FROM halls
        INNER JOIN users ON halls.owner_id = users.id
        WHERE 1 = 1";
$params = [];

if ($search != '') {
    $sql .= " AND (halls.name LIKE ? OR halls.area LIKE ? OR users.full_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if (in_array($status, ['pending', 'approved', 'rejected'])) {
    $sql .= " AND halls.status = ?";
    $params[] = $status;
}
$sql .= " ORDER BY halls.created_at DESC LIMIT 200";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$halls = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "All halls";
include '../includes/header.php';
?>
<h1>All halls</h1>
<?php show_flash(); ?>

<form method="GET" action="" class="filter-bar">
    <div class="field field-grow">
        <label for="search">Search</label>
        <input type="text" id="search" name="search" placeholder="Hall name, area or owner" value="<?= e($search) ?>">
    </div>
    <div class="field">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">All statuses</option>
            <?php foreach (['pending', 'approved', 'rejected'] as $s): ?>
                <option value="<?= $s ?>" <?= $status == $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn">Search</button>
    <a href="halls.php" class="btn btn-light">Clear</a>
</form>

<p class="results-count"><?= count($halls) ?> <?= count($halls) == 1 ? 'hall' : 'halls' ?> found</p>

<?php if (count($halls) > 0): ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Hall</th><th>Type</th><th>Owner</th><th>Area</th><th>Capacity</th><th>Price (BHD)</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($halls as $h): ?>
            <tr>
                <td><?= e($h['name']) ?></td>
                <td><?= e($h['venue_type']) ?></td>
                <td><?= e($h['owner_name']) ?></td>
                <td><?= e($h['area']) ?>, <?= e($h['governorate']) ?></td>
                <td><?= (int)$h['capacity'] ?></td>
                <td><?= number_format($h['price'], 3) ?></td>
                <td><span class="badge badge-<?= e($h['status']) ?>"><?= e($h['status']) ?></span></td>
                <td>
                    <div class="actions">
                        <a class="btn btn-light btn-small" href="../hall.php?id=<?= (int)$h['id'] ?>">View</a>
                        <form method="POST" action="" class="inline-form"
                              onsubmit="return confirm('Delete this hall? All its bookings will be deleted too.');">
                            <input type="hidden" name="delete_id" value="<?= (int)$h['id'] ?>">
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
<?php include '../includes/footer.php'; ?>
