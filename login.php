<?php
// login.php - Log in and save the user in the session
include 'includes/connect.php';
include 'includes/auth.php';

$message = "";
$email = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validation
    $flag = true;
    if (empty($email) || empty($password)) {
        $flag = false;
        $message .= "Please enter your email and password.<br/>";
    }

    if ($flag) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        // password_verify compares the typed password with the stored hash
        if ($row && password_verify($password, $row['password'])) {
            session_regenerate_id(true);          // new session id after login (security)
            $_SESSION['user_id']   = $row['id'];
            $_SESSION['full_name'] = $row['full_name'];
            $_SESSION['role']      = $row['role'];

            // Send each role to its own dashboard
            if ($row['role'] == 'admin') {
                header("Location: admin/dashboard.php");
            } elseif ($row['role'] == 'owner') {
                header("Location: owner/dashboard.php");
            } else {
                header("Location: index.php");
            }
            exit;
        } else {
            $message = "Wrong email or password.";
        }
    }
}

$page_title = "Login";
include 'includes/header.php';
?>
<section class="form-box">
    <h1>Log in</h1>

    <?php if (isset($_GET['registered'])): ?>
        <div class="alert alert-success">Account created. You can log in now.</div>
    <?php endif; ?>
    <?php if ($message): ?>
        <div class="alert alert-error"><?= $message ?></div>
    <?php endif; ?>

    <form method="POST" action="" class="validate-form" novalidate>
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>

        <button type="submit" class="btn">Log in</button>
    </form>
    <p>New to Makanak? <a href="register.php">Create an account</a></p>
</section>
<?php include 'includes/footer.php'; ?>
