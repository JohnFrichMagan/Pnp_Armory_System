<?php
require_once 'config/db_connect.php';

// Add some personnel if none exist
$personnel_count = $pdo->query("SELECT COUNT(*) FROM personnel")->fetchColumn();
if($personnel_count == 0) {
    $sample_personnel = [
        ['Juan Dela Cruz', 'PO1', 'Station 1'],
        ['Maria Santos', 'PO2', 'Station 2'],
        ['Jose Reyes', 'SPO1', 'HQ Unit']
    ];
    
    foreach($sample_personnel as $p) {
        $stmt = $pdo->prepare("INSERT INTO personnel (name, rank, unit) VALUES (?, ?, ?)");
        $stmt->execute($p);
    }
    echo "Added " . count($sample_personnel) . " personnel records.<br>";
}

// Add some firearms if none exist
$firearms_count = $pdo->query("SELECT COUNT(*) FROM firearms")->fetchColumn();
if($firearms_count == 0) {
    $sample_firearms = [
        ['PNP-2024-001', 'Pistol', 'Glock 17', 'Available', '2024-01-15'],
        ['PNP-2024-002', 'Rifle', 'M16', 'Available', '2024-01-20'],
        ['PNP-2024-003', 'Shotgun', 'Remington 870', 'Available', '2024-02-10']
    ];
    
    foreach($sample_firearms as $f) {
        $stmt = $pdo->prepare("INSERT INTO firearms (serial_number, type, model, status, date_acquired) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute($f);
    }
    echo "Added " . count($sample_firearms) . " firearm records.<br>";
}

echo "<br><a href='assignments.php'>Go to Assignments Page</a>";
?>