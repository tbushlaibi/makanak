<?php
// owner/blocked_dates.php - The owner closes or re-opens days for one hall
// Example: blocked_dates.php?hall_id=1
include '../includes/connect.php';
include '../includes/auth.php';
require_role(['owner']);

$owner_id = $_SESSION['user_id'];
$today    = date('Y-m-d');

// ---------- Load the hall (only if it belongs to this owner) ----------
$hall = false;
$hall_id = $_GET['hall_id'] ?? '';
if (ctype_digit($hall_id)) {
    $stmt = $conn->prepare("SELECT * FROM halls WHERE id = ? AND owner_id = ?");
    $stmt->execute([$hall_id, $owner_id]);
    $hall = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$hall) {
    $page_title = "Hall not found";
    include '../includes/header.php';
    echo '<h1>Hall not found</h1>';
    echo '<p>This hall does not exist or it is not yours. <a href="dashboard.php">Back to my halls</a></p>';
    include '../includes/footer.php';
    exit;
}

$message      = "";
$blocked_date = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // ---------- Block a new date ----------
    if (isset($_POST['add'])) {
        $blocked_date = $_POST['blocked_date'] ?? '';

        // Validation
        $flag  = true;
        $parts = explode('-', $blocked_date);
        if (count($parts) != 3 || !checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0])) {
            $flag = false;
            $message .= "Please choose a valid date.<br/>";
        } elseif ($blocked_date < $today) {
            $flag = false;
            $message .= "You can only block today or a future date.<br/>";
        }

        if ($flag) {
            $stmt = $conn->prepare("SELECT * FROM blocked_dates WHERE hall_id = ? AND blocked_date = ?");
            $stmt->execute([$hall['id'], $blocked_date]);
            if ($stmt->fetch()) {
                $flag = false;
                $message .= "This date is already blocked.<br/>";
            }
        }

        if ($flag) {
            $stmt = $conn->prepare("INSERT INTO blocked_dates (hall_id, blocked_date) VALUES (?, ?)");
            $stmt->execute([$hall['id'], $blocked_date]);

            // Warn the owner if customers already have accepted bookings on that day
            $stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE hall_id = ? AND event_date = ? AND status = 'accepted'");
            $stmt->execute([$hall['id'], $blocked_date]);
            $accepted = $stmt->fetchColumn();

            if ($accepted > 0) {
                set_flash("Date blocked. Warning: there are $accepted accepted booking(s) on $blocked_date. Please contact the customer(s).", 'warning');
            } else {
                set_flash("The date $blocked_date is now blocked.");
            }
            header("Location: blocked_dates.php?hall_id=" . $hall['id']);
            exit;
        }
    }

    // ---------- Unblock a date ----------
    if (isset($_POST['remove'])) {
        // The owner check is inside the SQL as well
        $stmt = $conn->prepare("DELETE FROM blocked_dates
                                WHERE hall_id = ? AND blocked_date = ?
                                AND hall_id IN (SELECT id FROM halls WHERE owner_id = ?)");
        $stmt->execute([$hall['id'], $_POST['remove'], $owner_id]);

        if ($stmt->rowCount() == 1) {
            set_flash("The date was unblocked.");
        } else {
            set_flash("This date was not blocked.", 'error');
        }
        header("Location: blocked_dates.php?hall_id=" . $hall['id']);
        exit;
    }
}

// ---------- Upcoming blocked dates, with the number of accepted bookings on each ----------
$stmt = $conn->prepare("SELECT blocked_dates.blocked_date, COUNT(bookings.id) AS accepted
                        FROM blocked_dates
                        LEFT JOIN bookings ON bookings.hall_id = blocked_dates.hall_id
                             AND bookings.event_date = blocked_dates.blocked_date
                             AND bookings.status = 'accepted'
                        WHERE blocked_dates.hall_id = ? AND blocked_dates.blocked_date >= ?
                        GROUP BY blocked_dates.blocked_date
                        ORDER BY blocked_dates.blocked_date");
$stmt->execute([$hall['id'], $today]);
$dates = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Blocked dates";
include '../includes/header.php';
?>
<h1>Blocked dates: <?= e($hall['name']) ?></h1>
<?php show_flash(); ?>
<p>Customers cannot book a hall on a blocked date. <a href="../hall.php?id=<?= (int)$hall['id'] ?>">See the calendar</a></p>

<section class="form-box">
    <h2>Block a date</h2>
    <?php if ($message): ?>
        <div class="alert alert-error"><?= $message ?></div>
    <?php endif; ?>
    <form method="POST" action="" class="validate-form" novalidate>
        <label for="blocked_date">Date</label>
        <input type="date" id="blocked_date" name="blocked_date" value="<?= e($blocked_date) ?>" min="<?= $today ?>" required>
        <button type="submit" name="add" class="btn">Block this date</button>
    </form>
</section>

<h2>Upcoming blocked dates</h2>
<?php if (count($dates) == 0): ?>
    <p>No blocked dates.</p>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Date</th><th>Day</th><th>Accepted bookings</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php foreach ($dates as $d): ?>
            <tr>
                <td><?= e($d['blocked_date']) ?></td>
                <td><?= date('l', strtotime($d['blocked_date'])) ?></td>
                <td>
                    <?php if ($d['accepted'] > 0): ?>
                        <span class="badge badge-pending"><?= (int)$d['accepted'] ?> - contact customer</span>
                    <?php else: ?>
                        0
                    <?php endif; ?>
                </td>
                <td>
                    <form method="POST" action="" class="inline-form" onsubmit="return confirm('Unblock this date?');">
                        <input type="hidden" name="remove" value="<?= e($d['blocked_date']) ?>">
                        <button type="submit" class="btn btn-danger btn-small">Unblock</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>
<p><a href="dashboard.php">&larr; Back to my halls</a></p>
<?php include '../includes/footer.php'; ?>
