<?php
// header.php - Top of every page (navigation changes depending on the role)
// Pages set $page_title before including this file.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= isset($page_title) ? e($page_title) . " | " : "" ?>Makanak</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
</head>
<body>
<header class="site-header">
    <a class="logo" href="<?= BASE_URL ?>/index.php">Makanak</a>
    <nav>
        <?php if (!is_logged_in()): ?>
            <!-- Visitors -->
            <a href="<?= BASE_URL ?>/index.php">Halls</a>
            <a href="<?= BASE_URL ?>/login.php">Login</a>
            <a href="<?= BASE_URL ?>/register.php">Register</a>
        <?php else: ?>
            <?php if ($_SESSION['role'] == 'customer'): ?>
                <a href="<?= BASE_URL ?>/index.php">Halls</a>
                <a href="<?= BASE_URL ?>/customer/dashboard.php">My Bookings</a>
            <?php elseif ($_SESSION['role'] == 'owner'): ?>
                <a href="<?= BASE_URL ?>/owner/dashboard.php">My Halls</a>
                <a href="<?= BASE_URL ?>/owner/bookings.php">Booking Requests</a>
            <?php elseif ($_SESSION['role'] == 'admin'): ?>
                <a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a>
                <a href="<?= BASE_URL ?>/admin/halls.php">Halls</a>
                <a href="<?= BASE_URL ?>/admin/users.php">Users</a>
                <a href="<?= BASE_URL ?>/admin/bookings.php">Bookings</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/profile.php">Profile</a>
            <a href="<?= BASE_URL ?>/logout.php">Logout (<?= e($_SESSION['full_name']) ?>)</a>
        <?php endif; ?>
    </nav>
</header>
<main class="container">
