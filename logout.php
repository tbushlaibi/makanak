<?php
// logout.php - Destroy the session and go back to the home page
session_start();
$_SESSION = [];
session_destroy();
header("Location: index.php");
exit;
?>
