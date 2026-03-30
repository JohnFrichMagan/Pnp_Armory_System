<?php
require_once 'includes/auth_check.php';
requireRole('Armory Officer');

$message = '';
$error = '';

// Debug mode - set to false in production
$debug = true;

// Handle Add/Edit/Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add') {
            $serial = trim($_POST['serial_number']);
            $type = $_POST['type'];
            $model = trim($_POST['model']);
            $status = $_POST['status'];
            $date_acquired = $_POST['date_acquired'];
            
            // Validate inputs
            if(empty($serial) || empty($type) || empty($model) || empty($date_acquired)) {
                $error = 'All fields are required';
            } else {
                // Check if serial exists
                $check = $pdo->prepare("SELECT id FROM firearms WHERE serial_number = ?");
                $check->execute([$serial]);
                if ($check->fetch()) {
                    $error = 'Serial number already exists';
                } else {
                    $stmt = $pdo->prepare("INSERT INTO firearms (serial_number, type, model, status, date_acquired) VALUES (?, ?, ?, ?, ?)");
                    if ($stmt->execute([$serial, $type, $model, $status, $date_acquired])) {
                        $new_id = $pdo->lastInsertId();
                        logActivity($_SESSION['user_id'], 'Add', 'firearms', $new_id, "Added firearm: $serial - $model");
                        $message = 'Firearm added successfully';
                        header("Location: firearms.php?success=1");
                        exit;
                    } else {
                        $error = 'Failed to add firearm';
                    }
                }
            }
        } elseif ($action === 'edit') {
            $id = $_POST['id'];
            $serial = trim($_POST['serial_number']);
            $type = $_POST['type'];
            $model = trim($_POST['model']);
            $status = $_POST['status'];
            $date_acquired = $_POST['date_acquired'];
            
            // Check if serial exists for other firearms
            $check = $pdo->prepare("SELECT id FROM firearms WHERE serial_number = ? AND id != ?");
            $check->execute([$serial, $id]);
            if ($check->fetch()) {
                $error = 'Serial number already exists';
                header("Location: firearms.php?error=duplicate");
                exit;
            } else {
                $stmt = $pdo->prepare("UPDATE firearms SET serial_number=?, type=?, model=?, status=?, date_acquired=? WHERE id=?");
                if ($stmt->execute([$serial, $type, $model, $status, $date_acquired, $id])) {
                    logActivity($_SESSION['user_id'], 'Edit', 'firearms', $id, "Edited firearm: $serial");
                    header("Location: firearms.php?updated=1");
                    exit;
                } else {
                    $error = 'Failed to update firearm';
                    header("Location: firearms.php?error=update");
                    exit;
                }
            }
        } elseif ($action === 'delete') {
            $id = $_POST['id'];
            $check = $pdo->prepare("SELECT id FROM assignments WHERE firearm_id = ? AND returned_at IS NULL");
            $check->execute([$id]);
            if ($check->fetch()) {
                $error = 'Cannot delete assigned firearm';
                header("Location: firearms.php?error=assigned");
                exit;
            } else {
                $stmt = $pdo->prepare("DELETE FROM firearms WHERE id=?");
                if ($stmt->execute([$id])) {
                    logActivity($_SESSION['user_id'], 'Delete', 'firearms', $id, "Deleted firearm ID: $id");
                    header("Location: firearms.php?deleted=1");
                    exit;
                } else {
                    header("Location: firearms.php?error=delete");
                    exit;
                }
            }
        }
    }
}

// Get search parameter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';

// Build query with filters
$sql = "SELECT * FROM firearms WHERE 1=1";
$params = [];

if(!empty($search)) {
    $sql .= " AND (serial_number LIKE ? OR type LIKE ? OR model LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if(!empty($status_filter)) {
    $sql .= " AND status = ?";
    $params[] = $status_filter;
}

$sql .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$firearms = $stmt->fetchAll();

$total_firearms = count($firearms);

// Get statistics for cards
$total_all = $pdo->query("SELECT COUNT(*) FROM firearms")->fetchColumn();
$total_available = $pdo->query("SELECT COUNT(*) FROM firearms WHERE status = 'Available'")->fetchColumn();
$total_assigned = $pdo->query("SELECT COUNT(*) FROM firearms WHERE status = 'Assigned'")->fetchColumn();
$total_maintenance = $pdo->query("SELECT COUNT(*) FROM firearms WHERE status = 'Maintenance'")->fetchColumn();

include 'includes/header.php';
?>

<style>
    .stat-card-firearm {
        background: white;
        border-radius: 20px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        transition: all 0.3s ease;
        cursor: pointer;
        border: 2px solid transparent;
    }
    
    .stat-card-firearm:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 40px rgba(0,0,0,0.1);
    }
    
    .stat-card-firearm.active {
        border-color: #667eea;
        background: linear-gradient(135deg, #667eea08 0%, #764ba208 100%);
    }
    
    .stat-icon-firearm {
        width: 50px;
        height: 50px;
        border-radius: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        margin-bottom: 15px;
    }
    
    .stat-number-firearm {
        font-size: 28px;
        font-weight: 700;
        margin-bottom: 5px;
    }
    
    .filter-badge {
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .filter-badge:hover {
        transform: scale(1.05);
    }
    
    .firearm-card {
        background: white;
        border-radius: 15px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        transition: all 0.3s ease;
        border-left: 4px solid;
    }
    
    .firearm-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    }
    
    .status-badge {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    
    /* Improved Button Styles */
    .action-buttons {
        display: flex;
        gap: 8px;
        opacity: 0.8;
        transition: opacity 0.3s ease;
    }
    
    .firearm-card:hover .action-buttons {
        opacity: 1;
    }
    
    .btn-action {
        padding: 6px 12px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 500;
        transition: all 0.3s ease;
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    
    .btn-action i {
        font-size: 12px;
    }
    
    .btn-edit {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }
    
    .btn-edit:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        color: white;
    }
    
    .btn-delete {
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        color: white;
    }
    
    .btn-delete:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
        color: white;
    }
    
    .btn-view {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
    }
    
    .btn-view:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
        color: white;
    }
    
    .btn-primary-custom {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border: none;
        padding: 10px 24px;
        border-radius: 12px;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .btn-primary-custom:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
    }
    
    .btn-outline-custom {
        background: transparent;
        border: 2px solid #667eea;
        color: #667eea;
        padding: 10px 24px;
        border-radius: 12px;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .btn-outline-custom:hover {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        transform: translateY(-2px);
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
        max-width: 600px;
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
        max-height: 70vh;
        overflow-y: auto;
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
        display: inline-flex;
        align-items: center;
        gap: 8px;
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
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    
    .btn-edit-cancel:hover {
        background: #5a6268;
        transform: translateY(-2px);
    }
    
    .header-buttons {
        display: flex;
        gap: 12px;
        justify-content: flex-end;
        align-items: center;
    }
    
    @media (max-width: 768px) {
        .firearm-card {
            margin-bottom: 15px;
        }
        .stat-number-firearm {
            font-size: 24px;
        }
        .modal-edit-content {
            width: 95%;
            margin: 10% auto;
        }
        .header-buttons {
            margin-top: 15px;
            justify-content: center;
        }
        .action-buttons {
            flex-direction: column;
            gap: 5px;
        }
        .btn-action {
            padding: 4px 8px;
            font-size: 11px;
        }
    }
</style>

<div class="row">
    <div class="col-12">
        <div class="dashboard-header" style="background: linear-gradient(135deg, #1e2a3a 0%, #0f1a24 100%);">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="welcome-message">
                        <i class="fas fa-gun me-3"></i>Firearms Management
                    </h1>
                    <p class="welcome-subtitle">
                        <i class="fas fa-database me-2"></i>Manage and track all firearms in the armory inventory
                    </p>
                </div>
                <div class="col-md-4">
                    <div class="header-buttons">
                        <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addFirearmModal">
                            <i class="fas fa-plus-circle me-2"></i>Add New Firearm
                        </button>
                        <?php if($total_all == 0 && $debug && !isset($_POST['action'])): ?>
                        <button class="btn btn-outline-custom" onclick="addSampleData()">
                            <i class="fas fa-database me-2"></i>Sample Data
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="stat-card-firearm filter-badge" data-status="all" onclick="filterByStatus('all')">
            <div class="stat-icon-firearm" style="background: linear-gradient(135deg, #667eea20 0%, #764ba220 100%); color: #667eea;">
                <i class="fas fa-gun"></i>
            </div>
            <div class="stat-number-firearm"><?php echo $total_all; ?></div>
            <div class="text-muted">Total Firearms</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card-firearm filter-badge" data-status="Available" onclick="filterByStatus('Available')">
            <div class="stat-icon-firearm" style="background: linear-gradient(135deg, #10b98120 0%, #05966920 100%); color: #10b981;">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-number-firearm"><?php echo $total_available; ?></div>
            <div class="text-muted">Available</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card-firearm filter-badge" data-status="Assigned" onclick="filterByStatus('Assigned')">
            <div class="stat-icon-firearm" style="background: linear-gradient(135deg, #3498db20 0%, #2980b920 100%); color: #3498db;">
                <i class="fas fa-user-check"></i>
            </div>
            <div class="stat-number-firearm"><?php echo $total_assigned; ?></div>
            <div class="text-muted">Assigned</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card-firearm filter-badge" data-status="Maintenance" onclick="filterByStatus('Maintenance')">
            <div class="stat-icon-firearm" style="background: linear-gradient(135deg, #ef444420 0%, #dc262620 100%); color: #ef4444;">
                <i class="fas fa-tools"></i>
            </div>
            <div class="stat-number-firearm"><?php echo $total_maintenance; ?></div>
            <div class="text-muted">Maintenance</div>
        </div>
    </div>
</div>

<!-- Search and Filter Bar -->
<div class="card-modern mb-4">
    <div class="card-header-modern">
        <i class="fas fa-search me-2" style="color: #667eea;"></i>
        Search & Filter
    </div>
    <div class="card-body p-4">
        <form method="GET" id="filterForm">
            <div class="row g-3">
                <div class="col-md-10">
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control" name="search" placeholder="Search by serial number, type, or model..." value="<?php echo htmlspecialchars($search); ?>">
                        <?php if($status_filter): ?>
                        <input type="hidden" name="status" value="<?php echo htmlspecialchars($status_filter); ?>">
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary-custom w-100">
                        <i class="fas fa-search me-2"></i>Search
                    </button>
                </div>
            </div>
        </form>
        
        <?php if($search || $status_filter): ?>
        <div class="mt-3">
            <span class="text-muted">Active Filters:</span>
            <?php if($search): ?>
            <span class="badge bg-primary me-2">
                Search: <?php echo htmlspecialchars($search); ?>
                <a href="?<?php echo $status_filter ? 'status='.$status_filter : ''; ?>" class="text-white ms-1" style="text-decoration: none;">&times;</a>
            </span>
            <?php endif; ?>
            <?php if($status_filter): ?>
            <span class="badge bg-info me-2">
                Status: <?php echo $status_filter; ?>
                <a href="?<?php echo $search ? 'search='.urlencode($search) : ''; ?>" class="text-white ms-1" style="text-decoration: none;">&times;</a>
            </span>
            <?php endif; ?>
            <?php if($search || $status_filter): ?>
            <a href="firearms.php" class="text-decoration-none small">Clear All</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Alert Messages -->
<?php if(isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i>Firearm added successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if(isset($_GET['updated'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i>Firearm updated successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if(isset($_GET['deleted'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i>Firearm deleted successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if(isset($_GET['error']) && $_GET['error'] == 'duplicate'): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i>Serial number already exists!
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

<!-- Firearms Display -->
<div class="row">
    <div class="col-12">
        <div class="card-modern">
            <div class="card-header-modern">
                <i class="fas fa-list me-2" style="color: #667eea;"></i>
                Firearms Inventory
                <span class="badge bg-primary float-end ms-2">Total: <?php echo $total_firearms; ?> records</span>
                <?php if($total_firearms > 0): ?>
                <span class="badge bg-secondary float-end">Showing <?php echo $total_firearms; ?> of <?php echo $total_all; ?></span>
                <?php endif; ?>
            </div>
            <div class="card-body p-4">
                <?php if($total_firearms > 0): ?>
                    <div class="row">
                        <?php foreach($firearms as $firearm): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="firearm-card" style="border-left-color: <?php 
                                echo $firearm['status'] == 'Available' ? '#10b981' : 
                                     ($firearm['status'] == 'Assigned' ? '#3498db' : '#ef4444'); 
                            ?>;">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h5 class="mb-1"><?php echo htmlspecialchars($firearm['model']); ?></h5>
                                        <small class="text-muted"><?php echo htmlspecialchars($firearm['type']); ?></small>
                                    </div>
                                    <div class="action-buttons">
                                        <button class="btn-action btn-edit" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($firearm)); ?>)">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button class="btn-action btn-delete" onclick="deleteFirearm(<?php echo $firearm['id']; ?>, '<?php echo htmlspecialchars($firearm['serial_number']); ?>')">
                                            <i class="fas fa-trash-alt"></i> Delete
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="mb-2">
                                    <strong>Serial Number:</strong>
                                    <code><?php echo htmlspecialchars($firearm['serial_number']); ?></code>
                                </div>
                                
                                <div class="mb-2">
                                    <strong>Status:</strong>
                                    <span class="status-badge bg-<?php 
                                        echo $firearm['status'] == 'Available' ? 'success' : 
                                             ($firearm['status'] == 'Assigned' ? 'primary' : 'warning'); 
                                    ?> text-white ms-2">
                                        <i class="fas fa-<?php 
                                            echo $firearm['status'] == 'Available' ? 'check-circle' : 
                                                 ($firearm['status'] == 'Assigned' ? 'user-check' : 'tools'); 
                                        ?> me-1"></i>
                                        <?php echo $firearm['status']; ?>
                                    </span>
                                </div>
                                
                                <div class="mb-2">
                                    <strong>Date Acquired:</strong>
                                    <span><?php echo date('F d, Y', strtotime($firearm['date_acquired'])); ?></span>
                                </div>
                                
                                <div class="mt-3">
                                    <small class="text-muted">
                                        <i class="fas fa-id-card me-1"></i> ID: #<?php echo $firearm['id']; ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-gun fa-4x text-muted mb-3"></i>
                        <h4>No Firearms Found</h4>
                        <p class="text-muted">Click the "Add New Firearm" button to start adding firearms to the inventory.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Edit Modal - Popup in Center -->
<div id="editModal" class="modal-edit">
    <div class="modal-edit-content">
        <div class="modal-edit-header">
            <h3>
                <i class="fas fa-edit me-2"></i>Edit Firearm
            </h3>
            <span class="modal-edit-close" onclick="closeEditModal()">&times;</span>
        </div>
        <form method="POST" id="editForm">
            <div class="modal-edit-body">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="form-group-edit">
                    <label for="edit_serial_number">
                        <i class="fas fa-barcode me-1"></i>Serial Number *
                    </label>
                    <input type="text" id="edit_serial_number" name="serial_number" required placeholder="e.g., PNP-2024-001">
                </div>
                
                <div class="form-group-edit">
                    <label for="edit_type">
                        <i class="fas fa-tag me-1"></i>Type *
                    </label>
                    <select id="edit_type" name="type" required>
                        <option value="Pistol">🔫 Pistol</option>
                        <option value="Rifle">🔫 Rifle</option>
                        <option value="Shotgun">🔫 Shotgun</option>
                        <option value="Submachine Gun">🔫 Submachine Gun</option>
                    </select>
                </div>
                
                <div class="form-group-edit">
                    <label for="edit_model">
                        <i class="fas fa-cogs me-1"></i>Model *
                    </label>
                    <input type="text" id="edit_model" name="model" required placeholder="e.g., Glock 17, M16">
                </div>
                
                <div class="form-group-edit">
                    <label for="edit_status">
                        <i class="fas fa-chart-line me-1"></i>Status *
                    </label>
                    <select id="edit_status" name="status" required>
                        <option value="Available">✅ Available</option>
                        <option value="Assigned">👤 Assigned</option>
                        <option value="Maintenance">🔧 Maintenance</option>
                    </select>
                </div>
                
                <div class="form-group-edit">
                    <label for="edit_date_acquired">
                        <i class="fas fa-calendar-alt me-1"></i>Date Acquired *
                    </label>
                    <input type="date" id="edit_date_acquired" name="date_acquired" required>
                </div>
            </div>
            <div class="modal-edit-footer">
                <button type="button" class="btn-edit-cancel" onclick="closeEditModal()">
                    <i class="fas fa-times me-2"></i>Cancel
                </button>
                <button type="submit" class="btn-edit-submit">
                    <i class="fas fa-save me-2"></i>Update Firearm
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addFirearmModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                    <h5 class="modal-title">
                        <i class="fas fa-plus-circle me-2"></i>Add New Firearm
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="serial_number" class="form-label fw-bold">
                                <i class="fas fa-barcode me-1"></i>Serial Number *
                            </label>
                            <input type="text" class="form-control form-control-lg" id="serial_number" name="serial_number" required placeholder="e.g., PNP-2024-001">
                            <small class="text-muted">Unique identifier for the firearm</small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="type" class="form-label fw-bold">
                                <i class="fas fa-tag me-1"></i>Type *
                            </label>
                            <select class="form-control form-control-lg" id="type" name="type" required>
                                <option value="">Select Type</option>
                                <option value="Pistol">🔫 Pistol</option>
                                <option value="Rifle">🔫 Rifle</option>
                                <option value="Shotgun">🔫 Shotgun</option>
                                <option value="Submachine Gun">🔫 Submachine Gun</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="model" class="form-label fw-bold">
                                <i class="fas fa-cogs me-1"></i>Model *
                            </label>
                            <input type="text" class="form-control form-control-lg" id="model" name="model" required placeholder="e.g., Glock 17, M16">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="status" class="form-label fw-bold">
                                <i class="fas fa-chart-line me-1"></i>Status *
                            </label>
                            <select class="form-control form-control-lg" id="status" name="status" required>
                                <option value="Available" selected>✅ Available</option>
                                <option value="Assigned">👤 Assigned</option>
                                <option value="Maintenance">🔧 Maintenance</option>
                            </select>
                        </div>
                        
                        <div class="col-md-12 mb-3">
                            <label for="date_acquired" class="form-label fw-bold">
                                <i class="fas fa-calendar-alt me-1"></i>Date Acquired *
                            </label>
                            <input type="date" class="form-control form-control-lg" id="date_acquired" name="date_acquired" required value="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-lg" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Cancel
                    </button>
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save me-2"></i>Add Firearm
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Open edit modal with firearm data
function openEditModal(firearm) {
    document.getElementById('edit_id').value = firearm.id;
    document.getElementById('edit_serial_number').value = firearm.serial_number;
    document.getElementById('edit_type').value = firearm.type;
    document.getElementById('edit_model').value = firearm.model;
    document.getElementById('edit_status').value = firearm.status;
    document.getElementById('edit_date_acquired').value = firearm.date_acquired;
    
    document.getElementById('editModal').style.display = 'block';
    document.body.style.overflow = 'hidden'; // Prevent scrolling
}

// Close edit modal
function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
    document.body.style.overflow = 'auto'; // Re-enable scrolling
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('editModal');
    if (event.target == modal) {
        closeEditModal();
    }
}

function deleteFirearm(id, serial) {
    if(confirm(`⚠️ Are you sure you want to delete firearm ${serial}?\n\nThis action cannot be undone.`)) {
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
    if(confirm('Add sample firearm data for testing? This will add 5 sample firearms to the database.')) {
        window.location.href = 'add_sample_firearms.php';
    }
}

function filterByStatus(status) {
    const currentSearch = '<?php echo addslashes($search); ?>';
    if(status === 'all') {
        window.location.href = `firearms.php${currentSearch ? '?search=' + encodeURIComponent(currentSearch) : ''}`;
    } else {
        window.location.href = `firearms.php?status=${status}${currentSearch ? '&search=' + encodeURIComponent(currentSearch) : ''}`;
    }
}

// Highlight active filter
document.addEventListener('DOMContentLoaded', function() {
    const currentStatus = '<?php echo $status_filter; ?>';
    if(currentStatus) {
        const cards = document.querySelectorAll('.stat-card-firearm');
        cards.forEach(card => {
            if(card.getAttribute('data-status') === currentStatus) {
                card.classList.add('active');
            }
        });
    } else {
        const allCard = document.querySelector('[data-status="all"]');
        if(allCard) allCard.classList.add('active');
    }
});

// Auto-hide alerts after 5 seconds
setTimeout(function() {
    $('.alert').fadeOut('slow');
}, 5000);
</script>

<?php include 'includes/footer.php'; ?>