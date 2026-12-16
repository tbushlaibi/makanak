<?php
// profile.php - Any logged-in user can update their name and phone, and change their password
include 'includes/connect.php';
include 'includes/auth.php';
require_role(['customer', 'owner', 'admin']);

$user_id = $_SESSION['user_id'];

// Load the current user's details
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// The account was deleted while the user was still logged in
if (!$user) {
    header("Location: logout.php");
    exit;
}

$full_name = $user['full_name'];
$phone     = $user['phone'];
$message   = "";    // errors for the details form
$pmessage  = "";    // errors for the password form

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // ---------- Form 1: update name and phone ----------
    if (isset($_POST['save_details'])) {
        $full_name = trim($_POST['full_name'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');

        // Validation
        $flag = true;
        if (empty($full_name)) {
            $flag = false;
            $message .= "Full name is required.<br/>";
        }
        if (strlen($full_name) > 100) {
            $flag = false;
            $message .= "Full name must be at most 100 characters.<br/>";
        }
        if (!preg_match('/^[0-9]{8}$/', $phone)) {
            $flag = false;
            $message .= "Phone number must be 8 digits.<br/>";
        }

        if ($flag) {
            $stmt = $conn->prepare("UPDATE users SET full_name = ?, phone = ? WHERE id = ?");
            $stmt->execute([$full_name, $phone, $user_id]);

            // Update the name shown in the navigation bar
            $_SESSION['full_name'] = $full_name;
            set_flash("Your details were saved.");
            header("Location: profile.php");
            exit;
        }
    }

    // ---------- Form 2: change password ----------
    if (isset($_POST['change_password'])) {
        $current   = $_POST['current_password'] ?? '';
        $password  = $_POST['password'] ?? '';
        $cpassword = $_POST['cpassword'] ?? '';

        // Validation
        $flag = true;
        if (empty($current) || empty($password) || empty($cpassword)) {
            $flag = false;
            $pmessage .= "All password fields are required.<br/>";
        }
        if (!password_verify($current, $user['password'])) {
            $flag = false;
            $pmessage .= "Your current password is wrong.<br/>";
        }
        if (strlen($password) < 8) {
            $flag = false;
            $pmessage .= "New password must be at least 8 characters.<br/>";
        }
        if ($password != $cpassword) {
            $flag = false;
            $pmessage .= "New password and Confirm password do not match.<br/>";
        }

        if ($flag) {
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $user_id]);
            set_flash("Your password was changed.");
            header("Location: profile.php");
            exit;
        }
    }
}

$page_title = "My Profile";
include 'includes/header.php';
?>
<section class="form-box wide">
    <h1>My Profile</h1>
    <?php show_flash(); ?>

    <h2>My details</h2>
    <?php if ($message): ?>
        <div class="alert alert-error"><?= $message ?></div>
    <?php endif; ?>

    <form method="POST" action="" class="validate-form" novalidate>
        <label for="email">Email (cannot be changed)</label>
        <input type="email" id="email" value="<?= e($user['email']) ?>" readonly>

        <label for="role">Account type</label>
        <input type="text" id="role" value="<?= e(ucfirst($user['role'])) ?>" readonly>

        <label for="full_name">Full name</label>
        <input type="text" id="full_name" name="full_name" value="<?= e($full_name) ?>" maxlength="100" required>

        <label for="phone">Phone (8 digits)</label>
        <input type="text" id="phone" name="phone" value="<?= e($phone) ?>" pattern="[0-9]{8}" title="Enter 8 digits, for example 33123456." required>

        <button type="submit" name="save_details" class="btn">Save details</button>
    </form>

    <h2>Change password</h2>
    <?php if ($pmessage): ?>
        <div class="alert alert-error"><?= $pmessage ?></div>
    <?php endif; ?>

    <form method="POST" action="" class="validate-form" novalidate>
        <label for="current_password">Current password</label>
        <input type="password" id="current_password" name="current_password" required>

        <label for="password">New password (at least 8 characters)</label>
        <input type="password" id="password" name="password" minlength="8" required>

        <label for="cpassword">Confirm new password</label>
        <input type="password" id="cpassword" name="cpassword" data-match="password" required>

        <button type="submit" name="change_password" class="btn">Change password</button>
    </form>
</section>
<?php include 'includes/footer.php'; ?>
