<?php
// Log user activity
function logActivity($user_id, $action, $table_name = null, $record_id = null, $description = null) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, table_name, record_id, description) VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$user_id, $action, $table_name, $record_id, $description]);
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check user role
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// Redirect if not authenticated
function requireAuth() {
    if (!isLoggedIn()) {
        header('Location: /pnp-armory/login.php');
        exit;
    }
}

// Redirect if no specific role
function requireRole($role) {
    requireAuth();
    if (!hasRole($role) && $_SESSION['role'] !== 'Admin') {
        header('Location: dashboard.php?error=unauthorized');
        exit;
    }
}

// Generate CSRF token
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify CSRF token
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Get user name by ID
function getUserName($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    return $user ? $user['name'] : 'Unknown';
}
?>