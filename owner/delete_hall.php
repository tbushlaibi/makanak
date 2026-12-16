<?php
// owner/delete_hall.php - Deletes one of the owner's halls (POST only)
// The database deletes the hall's facilities, occasions, bookings and
// blocked dates automatically (ON DELETE CASCADE).
include '../includes/connect.php';
include '../includes/auth.php';
require_role(['owner']);

// Only accept POST, so a link or a typed URL can never delete a hall
if ($_SERVER['REQUEST_METHOD'] != 'POST' || !isset($_POST['id'])) {
    header("Location: dashboard.php");
    exit;
}

// Find the hall, but only if it belongs to this owner
$stmt = $conn->prepare("SELECT * FROM halls WHERE id = ? AND owner_id = ?");
$stmt->execute([$_POST['id'], $_SESSION['user_id']]);
$hall = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$hall) {
    set_flash("Hall not found.", 'error');
    header("Location: dashboard.php");
    exit;
}

// Delete the row (the owner check is in the SQL too)
$stmt = $conn->prepare("DELETE FROM halls WHERE id = ? AND owner_id = ?");
$stmt->execute([$hall['id'], $_SESSION['user_id']]);

// Delete the picture file from the uploads folder
if ($hall['image'] && file_exists('../uploads/' . $hall['image'])) {
    unlink('../uploads/' . $hall['image']);
}

set_flash("The hall \"" . $hall['name'] . "\" was deleted.");
header("Location: dashboard.php");
exit;
?>
