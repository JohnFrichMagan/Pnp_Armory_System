<?php
require_once 'includes/auth_check.php';
requireRole('Armory Officer');

$message = '';
$error = '';

// Handle assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'assign') {
            $firearm_id = $_POST['firearm_id'];
            $personnel_id = $_POST['personnel_id'];
            
            // Check if firearm is available
            $check = $pdo->prepare("SELECT status, serial_number FROM firearms WHERE id = ?");
            $check->execute([$firearm_id]);
            $firearm = $check->fetch();
            
            if (!$firearm) {
                $error = 'Firearm not found';
            } elseif ($firearm['status'] !== 'Available') {
                $error = 'Firearm is not available for assignment (Current status: ' . $firearm['status'] . ')';
            } else {
                $stmt = $pdo->prepare("INSERT INTO assignments (firearm_id, personnel_id) VALUES (?, ?)");
                if ($stmt->execute([$firearm_id, $personnel_id])) {
                    // Update firearm status
                    $pdo->prepare("UPDATE firearms SET status = 'Assigned' WHERE id = ?")->execute([$firearm_id]);
                    
                    // Get personnel details
                    $personnel_info = $pdo->prepare("SELECT name FROM personnel WHERE id = ?");
                    $personnel_info->execute([$personnel_id]);
                    $personnel = $personnel_info->fetch();
                    
                    logActivity($_SESSION['user_id'], 'Assign', 'assignments', $pdo->lastInsertId(), 
                              "Assigned firearm {$firearm['serial_number']} to {$personnel['name']}");
                    $message = 'Firearm assigned successfully';
                    
                    // Refresh the page to show updated list
                    header("Location: assignments.php?success=1");
                    exit;
                } else {
                    $error = 'Failed to assign firearm: ' . implode(', ', $stmt->errorInfo());
                }
            }
        } elseif ($action === 'return') {
            $assignment_id = $_POST['assignment_id'];
            $firearm_id = $_POST['firearm_id'];
            
            $stmt = $pdo->prepare("UPDATE assignments SET returned_at = NOW() WHERE id = ? AND returned_at IS NULL");
            if ($stmt->execute([$assignment_id])) {
                // Update firearm status
                $pdo->prepare("UPDATE firearms SET status = 'Available' WHERE id = ?")->execute([$firearm_id]);
                logActivity($_SESSION['user_id'], 'Return', 'assignments', $assignment_id, "Returned firearm");
                $message = 'Firearm returned successfully';
                header("Location: assignments.php?returned=1");
                exit;
            } else {
                $error = 'Failed to return firearm';
            }
        }
    }
}

// Check if tables have data
$total_firearms = $pdo->query("SELECT COUNT(*) FROM firearms")->fetchColumn();
$available_firearms = $pdo->query("SELECT COUNT(*) FROM firearms WHERE status = 'Available'")->fetchColumn();
$total_personnel = $pdo->query("SELECT COUNT(*) FROM personnel")->fetchColumn();

// Debug: Show warning if no data
if($total_firearms == 0) {
    $error_display = "No firearms found in the database. Please add firearms first.";
} elseif($available_firearms == 0 && $total_firearms > 0) {
    $error_display = "No available firearms. All firearms are either assigned or under maintenance. Please return some firearms first.";
} elseif($total_personnel == 0) {
    $error_display = "No personnel found. Please add personnel records first.";
}

// Get active assignments
$stmt = $pdo->query("SELECT a.*, f.serial_number, f.type, f.model, f.status as firearm_status, p.name as personnel_name, p.rank 
                     FROM assignments a 
                     JOIN firearms f ON a.firearm_id = f.id 
                     JOIN personnel p ON a.personnel_id = p.id 
                     WHERE a.returned_at IS NULL 
                     ORDER BY a.assigned_at DESC");
$active_assignments = $stmt->fetchAll();

// Get available firearms (only those with status 'Available')
$firearms = $pdo->query("SELECT * FROM firearms WHERE status = 'Available' ORDER BY serial_number")->fetchAll();

// Get all personnel (including those with assignments)
$personnel = $pdo->query("SELECT * FROM personnel ORDER BY name")->fetchAll();

// Get all firearms for debugging/info
$all_firearms = $pdo->query("SELECT id, serial_number, type, model, status FROM firearms ORDER BY serial_number")->fetchAll();

include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Firearm Assignments</h2>
            <?php if($available_firearms > 0 && $total_personnel > 0): ?>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#assignModal">
                <i class="fas fa-plus"></i> New Assignment
            </button>
            <?php endif; ?>
        </div>
        
        <?php if(isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> Firearm assigned successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if(isset($_GET['returned'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> Firearm returned successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if(isset($error_display)): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="fas fa-info-circle"></i> <?php echo $error_display; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Total Firearms</h6>
                                <h3 class="mb-0"><?php echo $total_firearms; ?></h3>
                            </div>
                            <i class="fas fa-gun fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Available Firearms</h6>
                                <h3 class="mb-0"><?php echo $available_firearms; ?></h3>
                            </div>
                            <i class="fas fa-check-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Active Assignments</h6>
                                <h3 class="mb-0"><?php echo count($active_assignments); ?></h3>
                            </div>
                            <i class="fas fa-exchange-alt fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Total Personnel</h6>
                                <h3 class="mb-0"><?php echo $total_personnel; ?></h3>
                            </div>
                            <i class="fas fa-users fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Firearms Status Overview -->
        <?php if($total_firearms > 0 && $available_firearms == 0 && count($active_assignments) > 0): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> 
            <strong>All firearms are currently assigned.</strong> To assign a new firearm, please return an assigned firearm first.
            <button class="btn btn-sm btn-warning ms-2" onclick="showAllFirearms()">View All Firearms</button>
        </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <i class="fas fa-exchange-alt me-2"></i> Active Assignments
                <span class="badge bg-primary float-end"><?php echo count($active_assignments); ?> Active</span>
            </div>
            <div class="card-body">
                <?php if(count($active_assignments) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover table-striped">
                        <thead class="table-dark">
                            <tr>
                                <th>Firearm</th>
                                <th>Type</th>
                                <th>Model</th>
                                <th>Assigned To</th>
                                <th>Rank</th>
                                <th>Assigned Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($active_assignments as $assignment): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($assignment['serial_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($assignment['type']); ?></td>
                                <td><?php echo htmlspecialchars($assignment['model']); ?></td>
                                <td><?php echo htmlspecialchars($assignment['personnel_name']); ?></td>
                                <td><?php echo htmlspecialchars($assignment['rank']); ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($assignment['assigned_at'])); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick="returnFirearm(<?php echo $assignment['id']; ?>, <?php echo $assignment['firearm_id']; ?>)">
                                        <i class="fas fa-undo"></i> Return
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                        <h4>No Active Assignments</h4>
                        <p class="text-muted">All firearms are currently available in the armory.</p>
                        <?php if($available_firearms > 0 && $total_personnel > 0): ?>
                            <button class="btn btn-primary mt-2" data-bs-toggle="modal" data-bs-target="#assignModal">
                                <i class="fas fa-plus"></i> Create New Assignment
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- All Firearms Status (Collapsible) -->
        <?php if($total_firearms > 0): ?>
        <div class="card mt-4">
            <div class="card-header" style="cursor: pointer;" onclick="toggleFirearmsList()">
                <i class="fas fa-list me-2"></i> All Firearms Status 
                <i class="fas fa-chevron-down float-end" id="toggleIcon"></i>
            </div>
            <div class="card-body" id="firearmsList" style="display: none;">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Serial Number</th>
                                <th>Type</th>
                                <th>Model</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($all_firearms as $firearm): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($firearm['serial_number']); ?></td>
                                <td><?php echo htmlspecialchars($firearm['type']); ?></td>
                                <td><?php echo htmlspecialchars($firearm['model']); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $firearm['status'] == 'Available' ? 'success' : 
                                             ($firearm['status'] == 'Assigned' ? 'primary' : 'warning'); 
                                    ?>">
                                        <?php echo $firearm['status']; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Assign Modal -->
<div class="modal fade" id="assignModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Assign Firearm to Personnel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="assign">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Select Firearm *</label>
                        <select class="form-control" name="firearm_id" required>
                            <option value="">Choose firearm...</option>
                            <?php if(count($firearms) > 0): ?>
                                <?php foreach($firearms as $firearm): ?>
                                <option value="<?php echo $firearm['id']; ?>">
                                    <?php echo htmlspecialchars($firearm['serial_number'] . ' - ' . $firearm['model'] . ' (' . $firearm['type'] . ')'); ?>
                                </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="" disabled>No available firearms</option>
                            <?php endif; ?>
                        </select>
                        <?php if(count($firearms) == 0): ?>
                            <small class="text-danger">No available firearms. Please return some firearms or add new ones.</small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Select Personnel *</label>
                        <select class="form-control" name="personnel_id" required>
                            <option value="">Choose personnel...</option>
                            <?php if(count($personnel) > 0): ?>
                                <?php foreach($personnel as $person): ?>
                                <option value="<?php echo $person['id']; ?>">
                                    <?php echo htmlspecialchars($person['rank'] . ' ' . $person['name'] . ' - ' . $person['unit']); ?>
                                </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="" disabled>No personnel records found</option>
                            <?php endif; ?>
                        </select>
                        <?php if(count($personnel) == 0): ?>
                            <small class="text-danger">No personnel records. Please add personnel first.</small>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" <?php echo (count($firearms) == 0 || count($personnel) == 0) ? 'disabled' : ''; ?>>
                        Assign Firearm
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function returnFirearm(assignment_id, firearm_id) {
    if(confirm('Return this firearm to armory?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="return">
            <input type="hidden" name="assignment_id" value="${assignment_id}">
            <input type="hidden" name="firearm_id" value="${firearm_id}">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function toggleFirearmsList() {
    const list = document.getElementById('firearmsList');
    const icon = document.getElementById('toggleIcon');
    if(list.style.display === 'none') {
        list.style.display = 'block';
        icon.classList.remove('fa-chevron-down');
        icon.classList.add('fa-chevron-up');
    } else {
        list.style.display = 'none';
        icon.classList.remove('fa-chevron-up');
        icon.classList.add('fa-chevron-down');
    }
}

function showAllFirearms() {
    toggleFirearmsList();
}

// Auto-hide alerts after 5 seconds
setTimeout(function() {
    $('.alert').fadeOut('slow');
}, 5000);
</script>

<?php include 'includes/footer.php'; ?>