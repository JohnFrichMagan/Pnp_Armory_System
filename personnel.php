<?php
require_once 'includes/auth_check.php';
requireRole('Armory Officer');

$message = '';
$error = '';

// Handle Add/Edit/Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add') {
            $name = trim($_POST['name']);
            $rank = $_POST['rank'];
            $unit = trim($_POST['unit']);
            
            if(empty($name) || empty($rank) || empty($unit)) {
                $error = 'All fields are required';
            } else {
                $stmt = $pdo->prepare("INSERT INTO personnel (name, rank, unit) VALUES (?, ?, ?)");
                if ($stmt->execute([$name, $rank, $unit])) {
                    $new_id = $pdo->lastInsertId();
                    logActivity($_SESSION['user_id'], 'Add', 'personnel', $new_id, "Added personnel: $name");
                    header("Location: personnel.php?success=1");
                    exit;
                } else {
                    $error = 'Failed to add personnel';
                }
            }
        } elseif ($action === 'edit') {
            $id = $_POST['id'];
            $name = trim($_POST['name']);
            $rank = $_POST['rank'];
            $unit = trim($_POST['unit']);
            
            $stmt = $pdo->prepare("UPDATE personnel SET name=?, rank=?, unit=? WHERE id=?");
            if ($stmt->execute([$name, $rank, $unit, $id])) {
                logActivity($_SESSION['user_id'], 'Edit', 'personnel', $id, "Edited personnel: $name");
                header("Location: personnel.php?updated=1");
                exit;
            } else {
                $error = 'Failed to update personnel';
            }
        } elseif ($action === 'delete') {
            $id = $_POST['id'];
            // Check if has active assignments
            $check = $pdo->prepare("SELECT id FROM assignments WHERE personnel_id = ? AND returned_at IS NULL");
            $check->execute([$id]);
            if ($check->fetch()) {
                header("Location: personnel.php?error=assigned");
                exit;
            } else {
                $stmt = $pdo->prepare("DELETE FROM personnel WHERE id=?");
                if ($stmt->execute([$id])) {
                    logActivity($_SESSION['user_id'], 'Delete', 'personnel', $id, "Deleted personnel ID: $id");
                    header("Location: personnel.php?deleted=1");
                    exit;
                } else {
                    header("Location: personnel.php?error=delete");
                    exit;
                }
            }
        }
    }
}

// Get search parameter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Get personnel with search
if(!empty($search)) {
    $stmt = $pdo->prepare("SELECT * FROM personnel WHERE name LIKE ? OR rank LIKE ? OR unit LIKE ? ORDER BY id DESC");
    $search_param = "%$search%";
    $stmt->execute([$search_param, $search_param, $search_param]);
} else {
    $stmt = $pdo->query("SELECT * FROM personnel ORDER BY id DESC");
}
$personnel = $stmt->fetchAll();

$total_personnel = count($personnel);

// Get statistics
$total_all = $pdo->query("SELECT COUNT(*) FROM personnel")->fetchColumn();

// Get active assignments count per personnel
$active_assignments = $pdo->query("SELECT COUNT(*) FROM assignments WHERE returned_at IS NULL")->fetchColumn();

// Get available personnel (not currently assigned to any active firearm)
$stmt = $pdo->prepare("SELECT COUNT(DISTINCT p.id) FROM personnel p 
                       LEFT JOIN assignments a ON p.id = a.personnel_id AND a.returned_at IS NULL 
                       WHERE a.id IS NULL");
$stmt->execute();
$available_personnel = $stmt->fetchColumn();

include 'includes/header.php';
?>

<style>
    .stat-card-personnel {
        background: white;
        border-radius: 20px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        transition: all 0.3s ease;
        border: 2px solid transparent;
    }
    
    .stat-card-personnel:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 40px rgba(0,0,0,0.1);
    }
    
    .stat-icon-personnel {
        width: 50px;
        height: 50px;
        border-radius: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        margin-bottom: 15px;
    }
    
    .stat-number-personnel {
        font-size: 28px;
        font-weight: 700;
        margin-bottom: 5px;
    }
    
    .personnel-card {
        background: white;
        border-radius: 15px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        transition: all 0.3s ease;
        border-left: 4px solid #667eea;
    }
    
    .personnel-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    }
    
    .rank-badge {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }
    
    .action-buttons {
        opacity: 0.7;
        transition: opacity 0.3s ease;
    }
    
    .personnel-card:hover .action-buttons {
        opacity: 1;
    }
    
    /* Modal Styles */
    .modal-edit {
        display: none;
        position: fixed;
        z-index: 9999;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.6);
        animation: fadeIn 0.3s ease;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    
    .modal-edit-content {
        background-color: #fff;
        margin: 5% auto;
        border-radius: 20px;
        width: 90%;
        max-width: 500px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        animation: slideDown 0.3s ease;
    }
    
    @keyframes slideDown {
        from {
            transform: translateY(-50px);
            opacity: 0;
        }
        to {
            transform: translateY(0);
            opacity: 1;
        }
    }
    
    .modal-edit-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 20px 25px;
        border-radius: 20px 20px 0 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .modal-edit-header h3 {
        margin: 0;
        font-size: 1.5rem;
    }
    
    .modal-edit-close {
        color: white;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
        transition: 0.3s;
        line-height: 1;
    }
    
    .modal-edit-close:hover {
        transform: scale(1.1);
        opacity: 0.8;
    }
    
    .modal-edit-body {
        padding: 25px;
    }
    
    .modal-edit-footer {
        padding: 15px 25px;
        background: #f8f9fa;
        border-radius: 0 0 20px 20px;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }
    
    .form-group-edit {
        margin-bottom: 20px;
    }
    
    .form-group-edit label {
        font-weight: 600;
        margin-bottom: 8px;
        display: block;
        color: #2c3e50;
    }
    
    .form-group-edit input,
    .form-group-edit select {
        width: 100%;
        padding: 10px 15px;
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        font-size: 14px;
        transition: all 0.3s ease;
    }
    
    .form-group-edit input:focus,
    .form-group-edit select:focus {
        border-color: #667eea;
        outline: none;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }
    
    .btn-edit-submit {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border: none;
        padding: 10px 25px;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.3s ease;
        font-weight: 600;
    }
    
    .btn-edit-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    }
    
    .btn-edit-cancel {
        background: #6c757d;
        color: white;
        border: none;
        padding: 10px 25px;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.3s ease;
        font-weight: 600;
    }
    
    .btn-edit-cancel:hover {
        background: #5a6268;
        transform: translateY(-2px);
    }
    
    @media (max-width: 768px) {
        .personnel-card {
            margin-bottom: 15px;
        }
        .stat-number-personnel {
            font-size: 24px;
        }
    }
</style>

<div class="row">
    <div class="col-12">
        <div class="dashboard-header" style="background: linear-gradient(135deg, #1e2a3a 0%, #0f1a24 100%);">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="welcome-message">
                        <i class="fas fa-users me-3"></i>Personnel Management
                    </h1>
                    <p class="welcome-subtitle">
                        <i class="fas fa-id-card me-2"></i>Manage and track all PNP personnel in the system
                    </p>
                </div>
                <div class="col-md-4 text-end">
                    <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addPersonnelModal">
                        <i class="fas fa-plus-circle me-2"></i>Add New Personnel
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="stat-card-personnel">
            <div class="stat-icon-personnel" style="background: linear-gradient(135deg, #667eea20 0%, #764ba220 100%); color: #667eea;">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-number-personnel"><?php echo $total_all; ?></div>
            <div class="text-muted">Total Personnel</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card-personnel">
            <div class="stat-icon-personnel" style="background: linear-gradient(135deg, #10b98120 0%, #05966920 100%); color: #10b981;">
                <i class="fas fa-user-check"></i>
            </div>
            <div class="stat-number-personnel"><?php echo $available_personnel; ?></div>
            <div class="text-muted">Available Personnel</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card-personnel">
            <div class="stat-icon-personnel" style="background: linear-gradient(135deg, #3498db20 0%, #2980b920 100%); color: #3498db;">
                <i class="fas fa-exchange-alt"></i>
            </div>
            <div class="stat-number-personnel"><?php echo $active_assignments; ?></div>
            <div class="text-muted">Active Assignments</div>
        </div>
    </div>
</div>

<!-- Search Bar -->
<div class="card-modern mb-4">
    <div class="card-header-modern">
        <i class="fas fa-search me-2" style="color: #667eea;"></i>
        Search Personnel
    </div>
    <div class="card-body p-4">
        <form method="GET" id="searchForm">
            <div class="row g-3">
                <div class="col-md-10">
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control" name="search" placeholder="Search by name, rank, or unit..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search me-2"></i>Search
                    </button>
                </div>
            </div>
        </form>
        
        <?php if($search): ?>
        <div class="mt-3">
            <span class="text-muted">Active Filters:</span>
            <span class="badge bg-primary me-2">
                Search: <?php echo htmlspecialchars($search); ?>
                <a href="personnel.php" class="text-white ms-1" style="text-decoration: none;">&times;</a>
            </span>
            <a href="personnel.php" class="text-decoration-none small">Clear All</a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Alert Messages -->
<?php if(isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i>Personnel added successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if(isset($_GET['updated'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i>Personnel updated successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if(isset($_GET['deleted'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i>Personnel deleted successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if(isset($_GET['error']) && $_GET['error'] == 'assigned'): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i>Cannot delete personnel with active firearm assignments!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if($message): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Personnel Display -->
<div class="row">
    <div class="col-12">
        <div class="card-modern">
            <div class="card-header-modern">
                <i class="fas fa-list me-2" style="color: #667eea;"></i>
                Personnel Directory
                <span class="badge bg-primary float-end ms-2">Total: <?php echo $total_personnel; ?> records</span>
                <?php if($total_personnel > 0): ?>
                <span class="badge bg-secondary float-end">Showing <?php echo $total_personnel; ?> of <?php echo $total_all; ?></span>
                <?php endif; ?>
            </div>
            <div class="card-body p-4">
                <?php if($total_personnel > 0): ?>
                    <div class="row">
                        <?php foreach($personnel as $person): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="personnel-card">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h5 class="mb-1"><?php echo htmlspecialchars($person['name']); ?></h5>
                                        <span class="rank-badge">
                                            <i class="fas fa-star me-1"></i><?php echo htmlspecialchars($person['rank']); ?>
                                        </span>
                                    </div>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-outline-info" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($person)); ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deletePersonnel(<?php echo $person['id']; ?>, '<?php echo htmlspecialchars($person['name']); ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="mb-2">
                                    <strong>Unit:</strong>
                                    <span><?php echo htmlspecialchars($person['unit']); ?></span>
                                </div>
                                
                                <div class="mb-2">
                                    <strong>Status:</strong>
                                    <?php
                                    // Check if personnel has active assignment
                                    $check = $pdo->prepare("SELECT id FROM assignments WHERE personnel_id = ? AND returned_at IS NULL");
                                    $check->execute([$person['id']]);
                                    $has_active = $check->fetch();
                                    ?>
                                    <span class="badge bg-<?php echo $has_active ? 'warning' : 'success'; ?> ms-2">
                                        <i class="fas fa-<?php echo $has_active ? 'user-clock' : 'user-check'; ?> me-1"></i>
                                        <?php echo $has_active ? 'Assigned' : 'Available'; ?>
                                    </span>
                                </div>
                                
                                <div class="mt-3">
                                    <small class="text-muted">
                                        <i class="fas fa-id-card me-1"></i> ID: #<?php echo $person['id']; ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-users fa-4x text-muted mb-3"></i>
                        <h4>No Personnel Found</h4>
                        <p class="text-muted">Click the "Add New Personnel" button to start adding personnel records.</p>
                        <?php if($total_all == 0 && !isset($_POST['action'])): ?>
                            <button class="btn btn-info mt-2" onclick="addSampleData()">
                                <i class="fas fa-database me-2"></i>Add Sample Data for Testing
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal-edit">
    <div class="modal-edit-content">
        <div class="modal-edit-header">
            <h3>
                <i class="fas fa-edit me-2"></i>Edit Personnel
            </h3>
            <span class="modal-edit-close" onclick="closeEditModal()">&times;</span>
        </div>
        <form method="POST" id="editForm">
            <div class="modal-edit-body">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="form-group-edit">
                    <label for="edit_name">
                        <i class="fas fa-user me-1"></i>Full Name *
                    </label>
                    <input type="text" id="edit_name" name="name" required placeholder="Enter full name">
                </div>
                
                <div class="form-group-edit">
                    <label for="edit_rank">
                        <i class="fas fa-star me-1"></i>Rank *
                    </label>
                    <select id="edit_rank" name="rank" required>
                        <option value="PO1">PO1 - Police Officer 1</option>
                        <option value="PO2">PO2 - Police Officer 2</option>
                        <option value="PO3">PO3 - Police Officer 3</option>
                        <option value="SPO1">SPO1 - Senior Police Officer 1</option>
                        <option value="SPO2">SPO2 - Senior Police Officer 2</option>
                        <option value="SPO3">SPO3 - Senior Police Officer 3</option>
                        <option value="INSP">INSP - Inspector</option>
                        <option value="PCAPT">PCAPT - Police Captain</option>
                        <option value="PMAJ">PMAJ - Police Major</option>
                        <option value="PLTCOL">PLTCOL - Police Lieutenant Colonel</option>
                        <option value="PCOL">PCOL - Police Colonel</option>
                    </select>
                </div>
                
                <div class="form-group-edit">
                    <label for="edit_unit">
                        <i class="fas fa-building me-1"></i>Unit *
                    </label>
                    <input type="text" id="edit_unit" name="unit" required placeholder="e.g., Station 1, HQ Unit">
                </div>
            </div>
            <div class="modal-edit-footer">
                <button type="button" class="btn-edit-cancel" onclick="closeEditModal()">
                    <i class="fas fa-times me-2"></i>Cancel
                </button>
                <button type="submit" class="btn-edit-submit">
                    <i class="fas fa-save me-2"></i>Update Personnel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addPersonnelModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                    <h5 class="modal-title">
                        <i class="fas fa-plus-circle me-2"></i>Add New Personnel
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            <i class="fas fa-user me-1"></i>Full Name *
                        </label>
                        <input type="text" class="form-control form-control-lg" name="name" required placeholder="e.g., Juan Dela Cruz">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            <i class="fas fa-star me-1"></i>Rank *
                        </label>
                        <select class="form-control form-control-lg" name="rank" required>
                            <option value="">Select Rank</option>
                            <option value="PO1">PO1 - Police Officer 1</option>
                            <option value="PO2">PO2 - Police Officer 2</option>
                            <option value="PO3">PO3 - Police Officer 3</option>
                            <option value="SPO1">SPO1 - Senior Police Officer 1</option>
                            <option value="SPO2">SPO2 - Senior Police Officer 2</option>
                            <option value="SPO3">SPO3 - Senior Police Officer 3</option>
                            <option value="INSP">INSP - Inspector</option>
                            <option value="PCAPT">PCAPT - Police Captain</option>
                            <option value="PMAJ">PMAJ - Police Major</option>
                            <option value="PLTCOL">PLTCOL - Police Lieutenant Colonel</option>
                            <option value="PCOL">PCOL - Police Colonel</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            <i class="fas fa-building me-1"></i>Unit *
                        </label>
                        <input type="text" class="form-control form-control-lg" name="unit" required placeholder="e.g., Station 1, HQ Unit">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-lg" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Cancel
                    </button>
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save me-2"></i>Add Personnel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Open edit modal with personnel data
function openEditModal(personnel) {
    document.getElementById('edit_id').value = personnel.id;
    document.getElementById('edit_name').value = personnel.name;
    document.getElementById('edit_rank').value = personnel.rank;
    document.getElementById('edit_unit').value = personnel.unit;
    
    document.getElementById('editModal').style.display = 'block';
    document.body.style.overflow = 'hidden';
}

// Close edit modal
function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('editModal');
    if (event.target == modal) {
        closeEditModal();
    }
}

function deletePersonnel(id, name) {
    if(confirm(`⚠️ Are you sure you want to delete ${name}?\n\nThis action cannot be undone.`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="${id}">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function addSampleData() {
    if(confirm('Add sample personnel data for testing? This will add 5 sample personnel records to the database.')) {
        window.location.href = 'add_sample_personnel.php';
    }
}

// Auto-hide alerts after 5 seconds
setTimeout(function() {
    $('.alert').fadeOut('slow');
}, 5000);
</script>

<?php include 'includes/footer.php'; ?>