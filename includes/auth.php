<?php
// auth.php - Session and role-based access control helpers
// Include this at the top of any page (before any HTML).

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Base URL of the project (folder name inside htdocs)
define('BASE_URL', '/makanak');

// The hall price is per slot. A full day booking costs the price times this.
define('FULL_DAY_MULTIPLIER', 1.5);

// The kinds of venue a hall can be (same list as halls.venue_type in the database)
$venue_types = ['Events Hall', 'Community Hall', 'Multipurpose Hall', 'Condolence Hall'];

// Security: every value in the URL or in a form should be plain text.
// If someone edits the request to send a list instead (e.g. ?id[]=1),
// we remove it so the pages never crash. Only the checkbox lists
// 'facilities' and 'occasions' are allowed to be lists.
foreach ($_GET as $key => $value) {
    if (is_array($value) && !in_array($key, ['facilities', 'occasions'])) {
        unset($_GET[$key]);
    }
}
foreach ($_POST as $key => $value) {
    if (is_array($value) && !in_array($key, ['facilities', 'occasions'])) {
        unset($_POST[$key]);
    }
}

// Returns true if someone is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Stops the page unless the user is logged in AND has one of the allowed roles.
// Example:  require_role(['admin']);   or   require_role(['owner', 'admin']);
function require_role($roles) {
    if (!is_logged_in()) {
        header("Location: " . BASE_URL . "/login.php");
        exit;
    }
    if (!in_array($_SESSION['role'], $roles)) {
        http_response_code(403);
        die("You do not have permission to open this page.");
    }
}

// Escapes text before printing it in HTML (prevents XSS)
function e($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// Deletes a hall picture from the uploads folder.
// The demo pictures (names starting with "seed_hall_") are never deleted,
// so database/makanak.sql can always be imported again with its pictures.
function delete_hall_picture($file_name) {
    $file_name = basename((string)$file_name);   // never leave the uploads folder
    if ($file_name == '' || strpos($file_name, 'seed_hall_') === 0) {
        return;
    }
    $path = __DIR__ . '/../uploads/' . $file_name;
    if (file_exists($path)) {
        unlink($path);
    }
}

// Saves a one-time message in the session, to show it after a redirect
// Example:  set_flash("Hall saved.");  header("Location: dashboard.php");
// $type is 'success' (green), 'warning' (yellow) or 'error' (red)
function set_flash($text, $type = 'success') {
    $_SESSION['flash'] = ['text' => $text, 'type' => $type];
}

// Prints the saved message (if there is one) and then removes it,
// so it only appears once
function show_flash() {
    if (isset($_SESSION['flash'])) {
        $type = $_SESSION['flash']['type'];
        if ($type != 'error' && $type != 'warning') {
            $type = 'success';
        }
        echo '<div class="alert alert-' . $type . '">' . e($_SESSION['flash']['text']) . '</div>';
        unset($_SESSION['flash']);
    }
}
?>
