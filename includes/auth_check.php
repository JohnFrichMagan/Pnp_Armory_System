<?php
require_once __DIR__ . '/../config/db_connect.php';

// Check session timeout (30 minutes)
$timeout = 1800; // 30 minutes
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
    session_unset();
    session_destroy();
    header('Location: /pnp-armory/login.php?timeout=1');
    exit;
}
$_SESSION['last_activity'] = time();

requireAuth();
?>