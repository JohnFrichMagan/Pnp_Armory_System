<?php
require_once 'config/db_connect.php';

if (isset($_SESSION['user_id'])) {
    logActivity($_SESSION['user_id'], 'Logout', 'users', $_SESSION['user_id'], 'User logged out');
}

session_destroy();
header('Location: login.php');
exit;
?>