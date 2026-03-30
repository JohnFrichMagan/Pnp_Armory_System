<?php
// Run this file once to generate admin password hash
// Save as hash_password.php in root, run via browser, then delete

require_once 'config/db_connect.php';

$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "Password hash for 'admin123':<br>";
echo "<strong>$hash</strong><br><br>";

echo "UPDATE users SET password = '$hash' WHERE id = 1;";
?>