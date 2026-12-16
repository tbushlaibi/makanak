<?php
// admin/users.php - All users with role filter, search and delete
include '../includes/connect.php';
include '../includes/auth.php';
require_role(['admin']);

$admin_id = $_SESSION['user_id'];

// ---------- Delete a user (POST) ----------
// An admin can never delete their own account or another admin.
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_id'])) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_POST['delete_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        set_flash("User not found.", 'error');
    } elseif ($user['id'] == $admin_id) {
        set_flash("You cannot delete your own account.", 'error');
    } elseif ($user['role'] == 'admin') {
        set_flash("Admin accounts cannot be deleted.", 'error');
    } else {
        // Remember the pictures of this user's halls, to delete the files after the rows
        $stmt = $conn->prepare("SELECT image FROM halls WHERE owner_id = ? AND image IS NOT NULL");
        $stmt->execute([$user['id']]);
        $images = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Their halls and bookings are deleted by ON DELETE CASCADE.
        // The SQL checks the rules again (not an admin, not me).
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role <> 'admin' AND id <> ?");
        $stmt->execute([$user['id'], $admin_id]);

        foreach ($images as $img) {
            delete_hall_picture($img['image']);   // demo pictures are kept
        }
        set_flash("The user " . $user['full_name'] . " was deleted.");
    }
    header("Location: users.php");
    exit;
}

// ---------- Search and filter (GET) ----------
$search = trim($_GET['search'] ?? '');
$role   = $_GET['role'] ?? '';

// Number of halls and bookings of each user, using LEFT JOIN + COUNT + GROUP BY.
// DISTINCT is needed because joining two tables repeats rows.
$sql = "SELECT users.*, COUNT(DISTINCT halls.id) AS hall_count, COUNT(DISTINCT bookings.id) AS booking_count
        FROM users
        LEFT JOIN halls ON halls.owner_id = users.id
        LEFT JOIN bookings ON bookings.customer_id = users.id
        WHERE 1 = 1";
$params = [];

if ($search != '') {
    $sql .= " AND (users.full_name LIKE ? OR users.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if (in_array($role, ['customer', 'owner', 'admin'])) {
    $sql .= " AND users.role = ?";
    $params[] = $role;
}
$sql .= " GROUP BY users.id ORDER BY users.created_at DESC, users.id DESC LIMIT 200";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Users";
include '../includes/header.php';
?>
<h1>Users</h1>
<?php show_flash(); ?>

<form method="GET" action="" class="filter-bar">
    <div class="field field-grow">
        <label for="search">Search</label>
        <input type="text" id="search" name="search" placeholder="Name or email" value="<?= e($search) ?>">
    </div>
    <div class="field">
        <label for="role">Role</label>
        <select id="role" name="role">
            <option value="">All roles</option>
            <?php foreach (['customer', 'owner', 'admin'] as $r): ?>
                <option value="<?= $r ?>" <?= $role == $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn">Search</button>
    <a href="users.php" class="btn btn-light">Clear</a>
</form>

<p class="results-count"><?= count($users) ?> <?= count($users) == 1 ? 'user' : 'users' ?> found</p>

<?php if (count($users) > 0): ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Halls</th><th>Bookings</th><th>Joined</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= e($u['full_name']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e($u['phone']) ?></td>
                <td><?= e(ucfirst($u['role'])) ?></td>
                <td><?= (int)$u['hall_count'] ?></td>
                <td><?= (int)$u['booking_count'] ?></td>
                <td><?= e(date('Y-m-d', strtotime($u['created_at']))) ?></td>
                <td>
                    <?php if ($u['role'] != 'admin' && $u['id'] != $admin_id): ?>
                        <form method="POST" action="" class="inline-form"
                              onsubmit="return confirm('Delete this user? Their halls and bookings will be deleted too.');">
                            <input type="hidden" name="delete_id" value="<?= (int)$u['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-small">Delete</button>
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
