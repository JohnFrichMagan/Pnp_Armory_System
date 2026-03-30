<?php
require_once 'includes/auth_check.php';
requireRole('Armory Officer');

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM personnel WHERE id = ?");
$stmt->execute([$id]);
$person = $stmt->fetch();

if(!$person) {
    header('Location: personnel.php?error=notfound');
    exit;
}

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    if(!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid token';
    } else {
        $name = trim($_POST['name']);
        $rank = $_POST['rank'];
        $unit = trim($_POST['unit']);
        
        $stmt = $pdo->prepare("UPDATE personnel SET name=?, rank=?, unit=? WHERE id=?");
        if($stmt->execute([$name, $rank, $unit, $id])) {
            logActivity($_SESSION['user_id'], 'Edit', 'personnel', $id, "Edited personnel: $name");
            header('Location: personnel.php?message=updated');
            exit;
        }
    }
}

include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-6 mx-auto">
        <div class="card">
            <div class="card-header">
                <h5>Edit Personnel</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="mb-3">
                        <label>Full Name *</label>
                        <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($person['name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label>Rank *</label>
                        <select class="form-control" name="rank" required>
                            <option value="PO1" <?php echo $person['rank'] == 'PO1' ? 'selected' : ''; ?>>PO1</option>
                            <option value="PO2" <?php echo $person['rank'] == 'PO2' ? 'selected' : ''; ?>>PO2</option>
                            <option value="PO3" <?php echo $person['rank'] == 'PO3' ? 'selected' : ''; ?>>PO3</option>
                            <option value="SPO1" <?php echo $person['rank'] == 'SPO1' ? 'selected' : ''; ?>>SPO1</option>
                            <option value="SPO2" <?php echo $person['rank'] == 'SPO2' ? 'selected' : ''; ?>>SPO2</option>
                            <option value="SPO3" <?php echo $person['rank'] == 'SPO3' ? 'selected' : ''; ?>>SPO3</option>
                            <option value="INSP" <?php echo $person['rank'] == 'INSP' ? 'selected' : ''; ?>>INSP</option>
                            <option value="PCAPT" <?php echo $person['rank'] == 'PCAPT' ? 'selected' : ''; ?>>PCAPT</option>
                            <option value="PMAJ" <?php echo $person['rank'] == 'PMAJ' ? 'selected' : ''; ?>>PMAJ</option>
                            <option value="PLTCOL" <?php echo $person['rank'] == 'PLTCOL' ? 'selected' : ''; ?>>PLTCOL</option>
                            <option value="PCOL" <?php echo $person['rank'] == 'PCOL' ? 'selected' : ''; ?>>PCOL</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Unit *</label>
                        <input type="text" class="form-control" name="unit" value="<?php echo htmlspecialchars($person['unit']); ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Update Personnel</button>
                    <a href="personnel.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>