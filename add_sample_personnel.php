<?php
require_once 'config/db_connect.php';
require_once 'includes/auth_check.php';
requireRole('Armory Officer');

// Sample personnel data
$sample_personnel = [
    ['Juan Dela Cruz', 'PO1', 'Station 1 - Community Relations'],
    ['Maria Santos', 'PO2', 'Station 2 - Investigation Unit'],
    ['Jose Reyes', 'SPO1', 'HQ - Special Operations'],
    ['Ana Rodriguez', 'INSP', 'Station 1 - Chief'],
    ['Carlos Mendoza', 'PO3', 'Station 3 - Patrol Unit'],
    ['Rosa Garcia', 'SPO2', 'HQ - Intelligence'],
    ['Fernando Lopez', 'PCAPT', 'Regional Office'],
    ['Isabella Cruz', 'PO1', 'Station 2 - Records Section']
];

$added = 0;
$errors = [];

foreach($sample_personnel as $person) {
    $stmt = $pdo->prepare("INSERT INTO personnel (name, rank, unit) VALUES (?, ?, ?)");
    if($stmt->execute($person)) {
        $added++;
        logActivity($_SESSION['user_id'], 'Add', 'personnel', $pdo->lastInsertId(), "Added sample personnel: {$person[0]}");
    } else {
        $errors[] = "Failed to add {$person[0]}";
    }
}

// Redirect back to personnel page
if($added > 0) {
    header("Location: personnel.php?success=1&added={$added}");
} else {
    header("Location: personnel.php?error=sample_failed");
}
exit;
?>