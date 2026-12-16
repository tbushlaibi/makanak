<?php
// register.php - Create a new customer or hall owner account
include 'includes/connect.php';
include 'includes/auth.php';

$message = "";
$full_name = $email = $phone = $role = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get input
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';
    $cpassword = $_POST['cpassword'] ?? '';
    $role      = $_POST['role'] ?? '';

    // Validation
    $flag = true;
    if (empty($full_name) || empty($email) || empty($phone) || empty($password)) {
        $flag = false;
        $message .= "All fields are required.<br/>";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $flag = false;
        $message .= "Please enter a valid email address.<br/>";
    }
    if (!preg_match('/^[0-9]{8}$/', $phone)) {
        $flag = false;
        $message .= "Phone number must be 8 digits.<br/>";
    }
    if (strlen($password) < 8) {
        $flag = false;
        $message .= "Password must be at least 8 characters.<br/>";
    }
    if ($password != $cpassword) {
        $flag = false;
        $message .= "Password and Confirm password do not match.<br/>";
    }
    if (!in_array($role, ['customer', 'owner'])) {   // nobody can register as admin
        $flag = false;
        $message .= "Please choose an account type.<br/>";
    }

    // Check the email is not already used
    if ($flag) {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $flag = false;
            $message .= "This email is already registered.<br/>";
        }
    }

    // Insert the new user (password is hashed)
    if ($flag) {
        $stmt = $conn->prepare("INSERT INTO users (full_name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$full_name, $email, $phone, password_hash($password, PASSWORD_DEFAULT), $role]);
        header("Location: login.php?registered=1");
        exit;
    }
}

$page_title = "Register";
include 'includes/header.php';
?>
<section class="form-box">
    <h1>Create an account</h1>

    <?php if ($message): ?>
        <div class="alert alert-error"><?= $message ?></div>
    <?php endif; ?>

    <form method="POST" action="" class="validate-form" novalidate>
        <label for="full_name">Full name</label>
        <input type="text" id="full_name" name="full_name" value="<?= e($full_name) ?>" required>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required>

        <label for="phone">Phone (8 digits)</label>
        <input type="text" id="phone" name="phone" value="<?= e($phone) ?>" pattern="[0-9]{8}" title="Enter 8 digits, for example 33123456." required>

        <label for="password">Password (at least 8 characters)</label>
        <input type="password" id="password" name="password" minlength="8" required>

        <label for="cpassword">Confirm password</label>
        <input type="password" id="cpassword" name="cpassword" data-match="password" required>

        <label for="role">I want to</label>
        <select id="role" name="role" required>
            <option value="">-- Choose --</option>
            <option value="customer" <?= $role == 'customer' ? 'selected' : '' ?>>Book halls (Customer)</option>
            <option value="owner"    <?= $role == 'owner'    ? 'selected' : '' ?>>List my hall (Hall Owner)</option>
        </select>

        <button type="submit" class="btn">Create account</button>
    </form>
    <p>Already have an account? <a href="login.php">Log in</a></p>
</section>
<?php include 'includes/footer.php'; ?>
