<?php
require_once 'includes/auth_check.php';

$report_type = $_GET['type'] ?? 'inventory';
$export = isset($_GET['export']) ? $_GET['export'] : false;

// Handle export
if ($export === 'pdf') {
    // For PDF export, we'd need a library like Dompdf
    // For now, we'll just show a message
    $export_message = "PDF export requires additional library. Please use print or CSV instead.";
} elseif ($export === 'csv') {
    // Handle CSV export
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="report_' . $report_type . '_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    if ($report_type == 'inventory') {
        fputcsv($output, ['Serial Number', 'Type', 'Model', 'Status', 'Date Acquired']);
        $stmt = $pdo->query("SELECT * FROM firearms ORDER BY id DESC");
        while($row = $stmt->fetch()) {
            fputcsv($output, [
                $row['serial_number'],
                $row['type'],
                $row['model'],
                $row['status'],
                $row['date_acquired']
            ]);
        }
    } else {
        fputcsv($output, ['Firearm', 'Assigned To', 'Assigned Date', 'Returned Date']);
        $sql = "SELECT a.*, f.serial_number, f.model, p.name as personnel_name, p.rank 
                FROM assignments a 
                JOIN firearms f ON a.firearm_id = f.id 
                JOIN personnel p ON a.personnel_id = p.id 
                WHERE 1=1";
        $params = [];
        
        if(!empty($_GET['from_date'])) {
            $sql .= " AND DATE(a.assigned_at) >= ?";
            $params[] = $_GET['from_date'];
        }
        if(!empty($_GET['to_date'])) {
            $sql .= " AND DATE(a.assigned_at) <= ?";
            $params[] = $_GET['to_date'];
        }
        
        $sql .= " ORDER BY a.assigned_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        while($row = $stmt->fetch()) {
            fputcsv($output, [
                $row['serial_number'] . ' - ' . $row['model'],
                $row['rank'] . ' ' . $row['personnel_name'],
                $row['assigned_at'],
                $row['returned_at'] ?? 'Still Assigned'
            ]);
        }
    }
    fclose($output);
    exit;
}

// Get statistics for cards
$total_firearms = $pdo->query("SELECT COUNT(*) FROM firearms")->fetchColumn();
$total_assignments = $pdo->query("SELECT COUNT(*) FROM assignments")->fetchColumn();
$active_assignments = $pdo->query("SELECT COUNT(*) FROM assignments WHERE returned_at IS NULL")->fetchColumn();

include 'includes/header.php';
?>

<style>
    .report-card {
        background: white;
        border-radius: 20px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        transition: all 0.3s ease;
    }
    
    .report-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 40px rgba(0,0,0,0.1);
    }
    
    .stat-icon-report {
        width: 50px;
        height: 50px;
        border-radius: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        margin-bottom: 15px;
    }
    
    .stat-number-report {
        font-size: 28px;
        font-weight: 700;
        margin-bottom: 5px;
    }
    
    .btn-export {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
        border: none;
        transition: all 0.3s ease;
    }
    
    .btn-export:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(16, 185, 129, 0.4);
        color: white;
    }
    
    .btn-print {
        background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
        color: white;
        border: none;
        transition: all 0.3s ease;
    }
    
    .btn-print:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(52, 152, 219, 0.4);
        color: white;
    }
    
    .report-table {
        border-radius: 15px;
        overflow: hidden;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    }
    
    .report-table thead {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }
    
    .report-table th {
        border: none;
        padding: 15px;
        font-weight: 600;
    }
    
    .report-table td {
        padding: 12px 15px;
        vertical-align: middle;
    }
    
    .report-table tbody tr:hover {
        background-color: #f8f9fa;
        transition: 0.3s;
    }
    
    .badge-status {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    
    .summary-box {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-radius: 15px;
        padding: 20px;
        margin-top: 20px;
    }
    
    @media print {
        .btn, .btn-export, .btn-print, .stat-card-report, .nav-tabs, .footer, .sidebar, .navbar {
            display: none !important;
        }
        #content {
            margin-left: 0 !important;
            padding: 0 !important;
        }
        .report-card {
            box-shadow: none !important;
            padding: 0 !important;
        }
        .report-table thead {
            background: #333 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>

<div class="row">
    <div class="col-12">
        <div class="dashboard-header" style="background: linear-gradient(135deg, #1e2a3a 0%, #0f1a24 100%);">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="welcome-message">
                        <i class="fas fa-file-alt me-3"></i>Reports & Analytics
                    </h1>
                    <p class="welcome-subtitle">
                        <i class="fas fa-chart-line me-2"></i>Generate and export detailed reports
                    </p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="btn-group">
                        <button class="btn btn-light" onclick="window.print()">
                            <i class="fas fa-print me-2"></i>Print
                        </button>
                        <div class="btn-group">
                            <button type="button" class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown">
                                <i class="fas fa-download me-2"></i>Export
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="?type=<?php echo $report_type; ?>&export=csv<?php echo isset($_GET['from_date']) ? '&from_date='.$_GET['from_date'] : ''; ?><?php echo isset($_GET['to_date']) ? '&to_date='.$_GET['to_date'] : ''; ?>">
                                    <i class="fas fa-file-csv me-2"></i>CSV Format
                                </a></li>
                                <li><a class="dropdown-item" href="#" onclick="alert('PDF export requires additional setup. Please use print or CSV instead.'); return false;">
                                    <i class="fas fa-file-pdf me-2"></i>PDF Format
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="#" onclick="copyToClipboard(); return false;">
                                    <i class="fas fa-copy me-2"></i>Copy to Clipboard
                                </a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="stat-card-report">
            <div class="stat-icon-report" style="background: linear-gradient(135deg, #667eea20 0%, #764ba220 100%); color: #667eea;">
                <i class="fas fa-gun"></i>
            </div>
            <div class="stat-number-report"><?php echo $total_firearms; ?></div>
            <div class="text-muted">Total Firearms</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card-report">
            <div class="stat-icon-report" style="background: linear-gradient(135deg, #10b98120 0%, #05966920 100%); color: #10b981;">
                <i class="fas fa-exchange-alt"></i>
            </div>
            <div class="stat-number-report"><?php echo $total_assignments; ?></div>
            <div class="text-muted">Total Assignments</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card-report">
            <div class="stat-icon-report" style="background: linear-gradient(135deg, #f59e0b20 0%, #d9770620 100%); color: #f59e0b;">
                <i class="fas fa-user-check"></i>
            </div>
            <div class="stat-number-report"><?php echo $active_assignments; ?></div>
            <div class="text-muted">Active Assignments</div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="report-card">
            <div class="card-header-modern">
                <ul class="nav nav-tabs card-header-tabs">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $report_type == 'inventory' ? 'active' : ''; ?>" href="reports.php?type=inventory">
                            <i class="fas fa-gun me-2"></i> Firearm Inventory Report
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $report_type == 'assignments' ? 'active' : ''; ?>" href="reports.php?type=assignments">
                            <i class="fas fa-history me-2"></i> Assignment History Report
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $report_type == 'summary' ? 'active' : ''; ?>" href="reports.php?type=summary">
                            <i class="fas fa-chart-pie me-2"></i> Summary Report
                        </a>
                    </li>
                </ul>
            </div>
            <div class="card-body p-4">
                <?php if($report_type == 'inventory'): ?>
                    <!-- Inventory Report -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h4 class="mb-1">Firearm Inventory Report</h4>
                            <small class="text-muted">Generated on <?php echo date('F d, Y H:i:s'); ?></small>
                        </div>
                        <div class="input-group w-auto">
                            <input type="text" id="inventorySearch" class="form-control" placeholder="Search inventory..." style="width: 250px;">
                            <button class="btn btn-outline-primary" onclick="searchInventory()">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table report-table" id="inventoryTable">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Serial Number</th>
                                    <th>Type</th>
                                    <th>Model</th>
                                    <th>Status</th>
                                    <th>Date Acquired</th>
                                    <th>Age</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $counter = 1;
                                $stmt = $pdo->query("SELECT * FROM firearms ORDER BY id DESC");
                                while($row = $stmt->fetch()):
                                    $acquired_date = new DateTime($row['date_acquired']);
                                    $now = new DateTime();
                                    $age = $acquired_date->diff($now)->y;
                                ?>
                                <tr>
                                    <td><?php echo $counter++; ?></td>
                                    <td><strong><?php echo htmlspecialchars($row['serial_number']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['type']); ?></td>
                                    <td><?php echo htmlspecialchars($row['model']); ?></td>
                                    <td>
                                        <span class="badge-status bg-<?php 
                                            echo $row['status'] == 'Available' ? 'success' : 
                                                 ($row['status'] == 'Assigned' ? 'primary' : 'warning'); 
                                        ?>">
                                            <i class="fas fa-<?php 
                                                echo $row['status'] == 'Available' ? 'check-circle' : 
                                                     ($row['status'] == 'Assigned' ? 'user-check' : 'tools'); 
                                            ?> me-1"></i>
                                            <?php echo $row['status']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('F d, Y', strtotime($row['date_acquired'])); ?></td>
                                    <td><?php echo $age; ?> years</td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="summary-box mt-4">
                        <h5><i class="fas fa-chart-bar me-2"></i>Inventory Summary</h5>
                        <div class="row mt-3">
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h3 class="text-primary"><?php echo $total_firearms; ?></h3>
                                    <small class="text-muted">Total Firearms</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h3 class="text-success"><?php 
                                        $available = $pdo->query("SELECT COUNT(*) FROM firearms WHERE status = 'Available'")->fetchColumn();
                                        echo $available;
                                    ?></h3>
                                    <small class="text-muted">Available</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h3 class="text-primary"><?php 
                                        $assigned = $pdo->query("SELECT COUNT(*) FROM firearms WHERE status = 'Assigned'")->fetchColumn();
                                        echo $assigned;
                                    ?></h3>
                                    <small class="text-muted">Assigned</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h3 class="text-warning"><?php 
                                        $maintenance = $pdo->query("SELECT COUNT(*) FROM firearms WHERE status = 'Maintenance'")->fetchColumn();
                                        echo $maintenance;
                                    ?></h3>
                                    <small class="text-muted">Maintenance</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                <?php elseif($report_type == 'assignments'): ?>
                    <!-- Assignment History Report -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h4 class="mb-1">Assignment History Report</h4>
                            <small class="text-muted">Generated on <?php echo date('F d, Y H:i:s'); ?></small>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <form method="GET" class="row g-3">
                            <input type="hidden" name="type" value="assignments">
                            <div class="col-md-3">
                                <label class="form-label fw-bold">From Date</label>
                                <input type="date" name="from_date" class="form-control" value="<?php echo $_GET['from_date'] ?? ''; ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">To Date</label>
                                <input type="date" name="to_date" class="form-control" value="<?php echo $_GET['to_date'] ?? ''; ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">Status</label>
                                <select name="status" class="form-control">
                                    <option value="">All</option>
                                    <option value="active" <?php echo isset($_GET['status']) && $_GET['status'] == 'active' ? 'selected' : ''; ?>>Active Only</option>
                                    <option value="returned" <?php echo isset($_GET['status']) && $_GET['status'] == 'returned' ? 'selected' : ''; ?>>Returned Only</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">&nbsp;</label>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-filter me-2"></i>Apply Filters
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table report-table">
                            <thead>
                                
                                    <th>Firearm</th>
                                    <th>Model</th>
                                    <th>Assigned To</th>
                                    <th>Rank</th>
                                    <th>Assigned Date</th>
                                    <th>Returned Date</th>
                                    <th>Duration</th>
                                
                            </thead>
                            <tbody>
                                <?php
                                $sql = "SELECT a.*, f.serial_number, f.model, p.name as personnel_name, p.rank 
                                        FROM assignments a 
                                        JOIN firearms f ON a.firearm_id = f.id 
                                        JOIN personnel p ON a.personnel_id = p.id 
                                        WHERE 1=1";
                                $params = [];
                                
                                if(!empty($_GET['from_date'])) {
                                    $sql .= " AND DATE(a.assigned_at) >= ?";
                                    $params[] = $_GET['from_date'];
                                }
                                if(!empty($_GET['to_date'])) {
                                    $sql .= " AND DATE(a.assigned_at) <= ?";
                                    $params[] = $_GET['to_date'];
                                }
                                if(isset($_GET['status']) && $_GET['status'] == 'active') {
                                    $sql .= " AND a.returned_at IS NULL";
                                }
                                if(isset($_GET['status']) && $_GET['status'] == 'returned') {
                                    $sql .= " AND a.returned_at IS NOT NULL";
                                }
                                
                                $sql .= " ORDER BY a.assigned_at DESC";
                                $stmt = $pdo->prepare($sql);
                                $stmt->execute($params);
                                
                                $has_data = false;
                                while($row = $stmt->fetch()):
                                    $has_data = true;
                                    $assigned = new DateTime($row['assigned_at']);
                                    $returned = $row['returned_at'] ? new DateTime($row['returned_at']) : new DateTime();
                                    $duration = $assigned->diff($returned);
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($row['serial_number']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['model']); ?></td>
                                    <td><?php echo htmlspecialchars($row['personnel_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['rank']); ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($row['assigned_at'])); ?></td>
                                    <td>
                                        <?php if($row['returned_at']): ?>
                                            <span class="text-success"><?php echo date('M d, Y H:i', strtotime($row['returned_at'])); ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Still Assigned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $duration->days . ' days, ' . $duration->h . ' hours'; ?></td>
                                </tr>
                                <?php endwhile; ?>
                                <?php if(!$has_data): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No assignment records found for the selected criteria.</p>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="summary-box mt-4">
                        <h5><i class="fas fa-chart-line me-2"></i>Assignment Statistics</h5>
                        <div class="row mt-3">
                            <div class="col-md-4">
                                <div class="text-center">
                                    <h3 class="text-primary"><?php 
                                        $total = $pdo->query("SELECT COUNT(*) FROM assignments")->fetchColumn();
                                        echo $total;
                                    ?></h3>
                                    <small class="text-muted">Total Assignments</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-center">
                                    <h3 class="text-success"><?php 
                                        $avg_duration = $pdo->query("SELECT AVG(DATEDIFF(returned_at, assigned_at)) FROM assignments WHERE returned_at IS NOT NULL")->fetchColumn();
                                        echo round($avg_duration, 1);
                                    ?></h3>
                                    <small class="text-muted">Average Assignment Duration (days)</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-center">
                                    <h3 class="text-warning"><?php 
                                        $most_active = $pdo->query("SELECT COUNT(*) as count, personnel_id FROM assignments GROUP BY personnel_id ORDER BY count DESC LIMIT 1")->fetchColumn();
                                        echo $most_active ?: 0;
                                    ?></h3>
                                    <small class="text-muted">Most Active Personnel</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                <?php else: ?>
                    <!-- Summary Report -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h4 class="mb-1">Executive Summary Report</h4>
                            <small class="text-muted">Overall system statistics and analytics</small>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="summary-box">
                                <h5><i class="fas fa-chart-pie me-2"></i>Firearm Status Distribution</h5>
                                <canvas id="statusChart" height="250"></canvas>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="summary-box">
                                <h5><i class="fas fa-chart-line me-2"></i>Monthly Activity</h5>
                                <canvas id="monthlyChart" height="250"></canvas>
                            </div>
                        </div>
                    </div>
                    
                    <div class="summary-box mt-4">
                        <h5><i class="fas fa-info-circle me-2"></i>System Overview</h5>
                        <div class="row mt-3">
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h3><?php echo $total_firearms; ?></h3>
                                    <small>Total Firearms</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h3><?php echo $total_personnel; ?></h3>
                                    <small>Total Personnel</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h3><?php echo $total_assignments; ?></h3>
                                    <small>Total Assignments</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h3><?php echo $active_assignments; ?></h3>
                                    <small>Active Assignments</small>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Search inventory function
function searchInventory() {
    const input = document.getElementById('inventorySearch');
    const filter = input.value.toUpperCase();
    const table = document.getElementById('inventoryTable');
    const tr = table.getElementsByTagName('tr');
    
    for (let i = 1; i < tr.length; i++) {
        const td = tr[i].getElementsByTagName('td');
        let found = false;
        for (let j = 1; j < td.length - 1; j++) {
            if (td[j]) {
                const txtValue = td[j].textContent || td[j].innerText;
                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    found = true;
                    break;
                }
            }
        }
        tr[i].style.display = found ? '' : 'none';
    }
}

// Copy table to clipboard
function copyToClipboard() {
    let tableHtml = '';
    const tables = document.querySelectorAll('.report-table');
    tables.forEach(table => {
        tableHtml += table.outerHTML;
    });
    
    const temp = document.createElement('textarea');
    temp.value = tableHtml.replace(/<[^>]*>/g, '\t').replace(/\t+/g, '\t').replace(/\n\s*\n/g, '\n');
    document.body.appendChild(temp);
    temp.select();
    document.execCommand('copy');
    document.body.removeChild(temp);
    
    alert('Report copied to clipboard!');
}

// Charts for summary report
<?php if($report_type == 'summary'): ?>
const statusCtx = document.getElementById('statusChart').getContext('2d');
new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: ['Available', 'Assigned', 'Maintenance'],
        datasets: [{
            data: [
                <?php echo $pdo->query("SELECT COUNT(*) FROM firearms WHERE status = 'Available'")->fetchColumn(); ?>,
                <?php echo $pdo->query("SELECT COUNT(*) FROM firearms WHERE status = 'Assigned'")->fetchColumn(); ?>,
                <?php echo $pdo->query("SELECT COUNT(*) FROM firearms WHERE status = 'Maintenance'")->fetchColumn(); ?>
            ],
            backgroundColor: ['#10b981', '#3498db', '#f59e0b'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
new Chart(monthlyCtx, {
    type: 'bar',
    data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        datasets: [{
            label: 'Assignments',
            data: [
                <?php
                $monthly = [];
                for($i = 1; $i <= 12; $i++) {
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM assignments WHERE MONTH(assigned_at) = ? AND YEAR(assigned_at) = YEAR(CURDATE())");
                    $stmt->execute([$i]);
                    $monthly[] = $stmt->fetchColumn();
                }
                echo implode(',', $monthly);
                ?>
            ],
            backgroundColor: '#667eea',
            borderRadius: 10
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});
<?php endif; ?>

// Auto-hide alerts after 5 seconds
setTimeout(function() {
    $('.alert').fadeOut('slow');
}, 5000);
</script>

<?php include 'includes/footer.php'; ?>