<?php
// header.php - Top of every page (navigation changes depending on the role)
// Pages set $page_title before including this file.
include_once __DIR__ . '/icons.php';

// Prints one navigation link. The link of the page we are on gets
// class="active" so the CSS can highlight it.
function nav_link($path, $label) {
    $is_current = $_SERVER['SCRIPT_NAME'] == BASE_URL . $path;
    return '<a href="' . BASE_URL . $path . '"' . ($is_current ? ' class="active" aria-current="page"' : '') . '>' . $label . '</a>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= isset($page_title) ? e($page_title) . " | " : "" ?>Makanak</title>
    <!-- One web font (Readex Pro). If it cannot load, the CSS falls back to a system font. -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Readex+Pro:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
</head>
<body>
<header class="site-header" id="site-header">
    <div class="header-inner">
        <a class="logo" href="<?= BASE_URL ?>/index.php">
            Makanak <span class="logo-ar" lang="ar">مكانك</span>
        </a>

        <!-- Shown on small screens only: opens and closes the menu (js/main.js) -->
        <button type="button" class="menu-toggle" id="menu-toggle" aria-expanded="false" aria-controls="main-nav">
            <?= icon('menu') ?> Menu
        </button>

        <nav class="main-nav" id="main-nav">
            <?php if (!is_logged_in()): ?>
                <!-- Visitors -->
                <?= nav_link('/index.php', 'Halls') ?>
                <?= nav_link('/login.php', 'Log in') ?>
                <?= nav_link('/register.php', 'Register') ?>
            <?php else: ?>
                <?php if ($_SESSION['role'] == 'customer'): ?>
                    <?= nav_link('/index.php', 'Halls') ?>
                    <?= nav_link('/customer/dashboard.php', 'My Bookings') ?>
                <?php elseif ($_SESSION['role'] == 'owner'): ?>
                    <?= nav_link('/owner/dashboard.php', 'My Halls') ?>
                    <?= nav_link('/owner/bookings.php', 'Booking Requests') ?>
                <?php elseif ($_SESSION['role'] == 'admin'): ?>
                    <?= nav_link('/admin/dashboard.php', 'Dashboard') ?>
                    <?= nav_link('/admin/halls.php', 'Halls') ?>
                    <?= nav_link('/admin/users.php', 'Users') ?>
                    <?= nav_link('/admin/bookings.php', 'Bookings') ?>
                <?php endif; ?>
                <?= nav_link('/profile.php', icon('user') . ' ' . e($_SESSION['full_name'])) ?>
                <a href="<?= BASE_URL ?>/logout.php" class="nav-logout">Log out</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container">
