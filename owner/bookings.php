<?php
// owner/bookings.php - All booking requests for the owner's halls, with Accept / Reject
include '../includes/connect.php';
include '../includes/auth.php';
include '../includes/booking_rules.php';
require_role(['owner']);

$owner_id = $_SESSION['user_id'];
$today    = date('Y-m-d');
$statuses = ['pending', 'accepted', 'rejected', 'cancelled'];

// ---------- Accept or reject a request (POST) ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['booking_id'], $_POST['action'])) {
    $back = $_POST['back'] ?? '';   // the status tab to go back to
    if (!in_array($back, $statuses)) {
        $back = 'pending';
    }

    // Load the booking, only if it is pending and for one of this owner's halls
    $stmt = $conn->prepare("SELECT bookings.* FROM bookings
                            INNER JOIN halls ON bookings.hall_id = halls.id
                            WHERE bookings.id = ? AND halls.owner_id = ? AND bookings.status = 'pending'");
    $stmt->execute([$_POST['booking_id'], $owner_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        set_flash("This request was not found or was already answered.", 'error');
    } elseif ($_POST['action'] == 'reject') {
        $stmt = $conn->prepare("UPDATE bookings SET status = 'rejected' WHERE id = ?");
        $stmt->execute([$booking['id']]);
        set_flash("The request was rejected.");
    } elseif ($_POST['action'] == 'accept') {
        // The other bookings on the same day whose slot clashes with this one
        // (same slot, or one of them is Full Day - see includes/booking_rules.php)
        $accepted_clash = false;
        $pending_clash  = [];
        foreach (bookings_on_day($conn, $booking['hall_id'], $booking['event_date']) as $other) {
            if ($other['id'] == $booking['id'] || !slots_clash($booking['time_slot'], $other['time_slot'])) {
                continue;
            }
            if ($other['status'] == 'accepted') {
                $accepted_clash = true;
            } else {
                $pending_clash[] = $other['id'];
            }
        }

        if ($accepted_clash) {
            set_flash("Cannot accept: another booking that uses this time is already accepted for this date.", 'error');
        } elseif ($booking['event_date'] <= $today) {
            set_flash("Cannot accept: the date of this request has already passed.", 'error');
        } else {
            $stmt = $conn->prepare("UPDATE bookings SET status = 'accepted' WHERE id = ?");
            $stmt->execute([$booking['id']]);

            // Reject the other pending requests that clash with the accepted one
            $auto_rejected = 0;
            $stmt = $conn->prepare("UPDATE bookings SET status = 'rejected' WHERE id = ? AND status = 'pending'");
            foreach ($pending_clash as $other_id) {
                $stmt->execute([$other_id]);
                $auto_rejected += $stmt->rowCount();
            }

            $text = "The request was accepted.";
            if ($auto_rejected > 0) {
                $text .= " $auto_rejected other request(s) for the same date and time were rejected automatically.";
            }
            set_flash($text);
        }
    }

    header("Location: bookings.php?status=" . $back);
    exit;
}

// ---------- List the bookings (filtered by status with GET) ----------
$status = $_GET['status'] ?? 'pending';
if ($status != 'all' && !in_array($status, $statuses)) {
    $status = 'pending';
}

$sql = "SELECT bookings.*, halls.name AS hall_name, users.full_name AS customer_name,
               users.phone AS customer_phone, occasion_types.name AS occasion_name
        FROM bookings
        INNER JOIN halls ON bookings.hall_id = halls.id
        INNER JOIN users ON bookings.customer_id = users.id
        INNER JOIN occasion_types ON bookings.occasion_id = occasion_types.id
        WHERE halls.owner_id = ?";
$params = [$owner_id];
if ($status != 'all') {
    $sql .= " AND bookings.status = ?";
    $params[] = $status;
}
$sql .= " ORDER BY bookings.event_date, bookings.time_slot LIMIT 200";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Booking Requests";
include '../includes/header.php';
?>
<h1>Booking Requests</h1>
<?php show_flash(); ?>

<!-- Status filter -->
<nav class="tabs">
    <?php foreach (['pending', 'accepted', 'rejected', 'cancelled', 'all'] as $s): ?>
        <a href="bookings.php?status=<?= $s ?>" class="<?= $status == $s ? 'active' : '' ?>"><?= ucfirst($s) ?></a>
    <?php endforeach; ?>
</nav>

<?php if (count($bookings) == 0): ?>
    <p>No <?= $status == 'all' ? '' : e($status) ?> bookings.</p>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Hall</th><th>Customer</th><th>Phone</th><th>Date</th><th>Slot</th><th>Occasion</th><th>Guests</th><th>Total (BHD)</th><th>Notes</th><th>Status</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php foreach ($bookings as $b): ?>
            <tr>
                <td><?= e($b['hall_name']) ?></td>
                <td><?= e($b['customer_name']) ?></td>
                <td><?= e($b['customer_phone']) ?></td>
                <td><?= e($b['event_date']) ?></td>
                <td><?= e($b['time_slot']) ?></td>
                <td><?= e($b['occasion_name']) ?></td>
                <td><?= (int)$b['guests'] ?></td>
                <td><?= number_format($b['total_price'], 3) ?></td>
                <td class="notes"><?= e($b['notes']) ?></td>
                <td><span class="badge badge-<?= e($b['status']) ?>"><?= e($b['status']) ?></span></td>
                <td>
                    <?php if ($b['status'] == 'pending'): ?>
                        <div class="actions">
                            <form method="POST" action="" class="inline-form" onsubmit="return confirm('Accept this booking?');">
                                <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                                <input type="hidden" name="back" value="<?= e($status) ?>">
                                <button type="submit" name="action" value="accept" class="btn btn-success btn-small">Accept</button>
                            </form>
                            <form method="POST" action="" class="inline-form" onsubmit="return confirm('Reject this booking?');">
                                <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                                <input type="hidden" name="back" value="<?= e($status) ?>">
                                <button type="submit" name="action" value="reject" class="btn btn-danger btn-small">Reject</button>
                            </form>
                        </div>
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
