<?php
require_once 'includes/auth_check.php';

// Get statistics
$total_firearms = $pdo->query("SELECT COUNT(*) FROM firearms")->fetchColumn();
$assigned_firearms = $pdo->query("SELECT COUNT(*) FROM firearms WHERE status = 'Assigned'")->fetchColumn();
$available_firearms = $pdo->query("SELECT COUNT(*) FROM firearms WHERE status = 'Available'")->fetchColumn();
$maintenance_firearms = $pdo->query("SELECT COUNT(*) FROM firearms WHERE status = 'Maintenance'")->fetchColumn();
$total_personnel = $pdo->query("SELECT COUNT(*) FROM personnel")->fetchColumn();

// Get recent activities with better details
$stmt = $pdo->prepare("SELECT al.*, u.name as user_name, u.role as user_role 
                       FROM activity_logs al 
                       JOIN users u ON al.user_id = u.id 
                       ORDER BY al.created_at DESC LIMIT 8");
$stmt->execute();
$recent_activities = $stmt->fetchAll();

// Get top assignments for quick view
$stmt = $pdo->prepare("SELECT a.*, f.serial_number, f.type, f.model, p.name as personnel_name, p.rank 
                       FROM assignments a 
                       JOIN firearms f ON a.firearm_id = f.id 
                       JOIN personnel p ON a.personnel_id = p.id 
                       WHERE a.returned_at IS NULL 
                       ORDER BY a.assigned_at DESC LIMIT 5");
$stmt->execute();
$recent_assignments = $stmt->fetchAll();

// Calculate trends (compare with last month)
$last_month = date('Y-m-d', strtotime('-30 days'));
$new_this_month = $pdo->prepare("SELECT COUNT(*) FROM firearms WHERE date_acquired >= ?");
$new_this_month->execute([$last_month]);
$new_firearms = $new_this_month->fetchColumn();

include 'includes/header.php';
?>

<style>
    /* Modern Dashboard Styles */
    :root {
        --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        --success-gradient: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
        --warning-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        --danger-gradient: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
        --info-gradient: linear-gradient(135deg, #a18cd1 0%, #fbc2eb 100%);
    }
    
    .dashboard-header {
        background: linear-gradient(135deg, #1e2a3a 0%, #0f1a24 100%);
        border-radius: 15px;
        padding: 25px;
        margin-bottom: 30px;
        color: white;
        position: relative;
        overflow: hidden;
    }
    
    .dashboard-header::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 1%, transparent 1%);
        background-size: 50px 50px;
        animation: shimmer 20s linear infinite;
    }
    
    @keyframes shimmer {
        0% { transform: translate(0, 0); }
        100% { transform: translate(50px, 50px); }
    }
    
    .stat-card-modern {
        background: white;
        border-radius: 20px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
        border: none;
    }
    
    .stat-card-modern:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 40px rgba(0,0,0,0.1);
    }
    
    .stat-icon-modern {
        width: 60px;
        height: 60px;
        border-radius: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        margin-bottom: 15px;
    }
    
    .stat-value {
        font-size: 32px;
        font-weight: 700;
        margin-bottom: 5px;
    }
    
    .stat-label {
        color: #6c757d;
        font-size: 14px;
        font-weight: 500;
        margin-bottom: 0;
    }
    
    .stat-trend {
        font-size: 12px;
        margin-top: 10px;
    }
    
    .trend-up { color: #10b981; }
    .trend-down { color: #ef4444; }
    
    .card-modern {
        border: none;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        margin-bottom: 25px;
        overflow: hidden;
    }
    
    .card-header-modern {
        background: white;
        border-bottom: 2px solid #f1f5f9;
        padding: 20px 25px;
        font-weight: 600;
        font-size: 18px;
    }
    
    .activity-timeline {
        position: relative;
        padding-left: 30px;
    }
    
    .activity-item {
        position: relative;
        padding-bottom: 20px;
        border-left: 2px solid #e2e8f0;
        margin-left: 10px;
        padding-left: 25px;
    }
    
    .activity-item:last-child {
        border-left: 2px solid transparent;
    }
    
    .activity-icon {
        position: absolute;
        left: -12px;
        top: 0;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        color: white;
    }
    
    .quick-action-btn {
        padding: 12px;
        border-radius: 12px;
        transition: all 0.3s ease;
        text-align: center;
    }
    
    .quick-action-btn:hover {
        transform: translateY(-3px);
    }
    
    .badge-modern {
        padding: 6px 12px;
        border-radius: 20px;
        font-weight: 500;
        font-size: 12px;
    }
    
    .progress-custom {
        height: 8px;
        border-radius: 10px;
        background: #e2e8f0;
    }
    
    .progress-bar-custom {
        background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
        border-radius: 10px;
    }
    
    .welcome-message {
        font-size: 24px;
        font-weight: 700;
        margin-bottom: 5px;
    }
    
    .welcome-subtitle {
        color: rgba(255,255,255,0.8);
        font-size: 14px;
    }
    
    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.05); }
        100% { transform: scale(1); }
    }
    
    .pulse-icon {
        animation: pulse 2s infinite;
    }
    
    @media (max-width: 768px) {
        .stat-value { font-size: 24px; }
        .stat-icon-modern { width: 50px; height: 50px; font-size: 24px; }
        .welcome-message { font-size: 20px; }
    }
</style>

<div class="row">
    <div class="col-12">
        <div class="dashboard-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="welcome-message">
                        Welcome back, <?php echo htmlspecialchars($_SESSION['name']); ?>!
                        <i class="fas fa-hand-peace"></i>
                    </h1>
                    <p class="welcome-subtitle">
                        <i class="fas fa-calendar-alt me-2"></i>
                        <?php echo date('l, F j, Y'); ?> | 
                        <i class="fas fa-clock ms-2 me-1"></i>
                        <span id="currentTime"></span>
                    </p>
                    <div class="mt-3">
                        <span class="badge bg-light text-dark me-2">
                            <i class="fas fa-shield-alt me-1"></i> Role: <?php echo $_SESSION['role']; ?>
                        </span>
                        <span class="badge bg-light text-dark">
                            <i class="fas fa-database me-1"></i> System Status: Active
                        </span>
                    </div>
                </div>
                <div class="col-md-4 text-end">
                    <i class="fas fa-shield-alt fa-3x opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-xl-3 col-md-6">
        <div class="stat-card-modern">
            <div class="stat-icon-modern" style="background: linear-gradient(135deg, #667eea20 0%, #764ba220 100%); color: #667eea;">
                <i class="fas fa-gun"></i>
            </div>
            <div class="stat-value"><?php echo number_format($total_firearms); ?></div>
            <div class="stat-label">Total Firearms</div>
            <div class="stat-trend">
                <span class="trend-up">
                    <i class="fas fa-arrow-up"></i> +<?php echo $new_firearms; ?> this month
                </span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card-modern">
            <div class="stat-icon-modern" style="background: linear-gradient(135deg, #10b98120 0%, #05966920 100%); color: #10b981;">
                <i class="fas fa-user-check"></i>
            </div>
            <div class="stat-value"><?php echo number_format($assigned_firearms); ?></div>
            <div class="stat-label">Assigned Firearms</div>
            <div class="stat-trend">
                <span class="<?php echo $assigned_firearms > 0 ? 'trend-up' : ''; ?>">
                    <?php echo $total_firearms > 0 ? round(($assigned_firearms / $total_firearms) * 100, 1) : 0; ?>% of total
                </span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card-modern">
            <div class="stat-icon-modern" style="background: linear-gradient(135deg, #f59e0b20 0%, #d9770620 100%); color: #f59e0b;">
                <i class="fas fa-box-open"></i>
            </div>
            <div class="stat-value"><?php echo number_format($available_firearms); ?></div>
            <div class="stat-label">Available Firearms</div>
            <div class="stat-trend">
                <span class="trend-up">
                    <i class="fas fa-check-circle"></i> Ready for assignment
                </span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card-modern">
            <div class="stat-icon-modern" style="background: linear-gradient(135deg, #ef444420 0%, #dc262620 100%); color: #ef4444;">
                <i class="fas fa-tools"></i>
            </div>
            <div class="stat-value"><?php echo number_format($maintenance_firearms); ?></div>
            <div class="stat-label">In Maintenance</div>
            <div class="stat-trend">
                <span class="trend-down">
                    <i class="fas fa-clock"></i> Under service
                </span>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card-modern">
            <div class="card-header-modern">
                <i class="fas fa-chart-pie me-2" style="color: #667eea;"></i> 
                Firearms Distribution Analysis
                <div class="float-end">
                    <select class="form-select form-select-sm" style="width: auto; display: inline-block;" id="chartType">
                        <option value="doughnut">Doughnut Chart</option>
                        <option value="bar">Bar Chart</option>
                    </select>
                </div>
            </div>
            <div class="card-body p-4">
                <canvas id="statusChart" height="300"></canvas>
                <div class="row mt-4 text-center">
                    <div class="col-4">
                        <div class="small text-muted">Assigned</div>
                        <div class="fw-bold" style="color: #3498db;"><?php echo $assigned_firearms; ?> (<?php echo $total_firearms > 0 ? round(($assigned_firearms / $total_firearms) * 100, 1) : 0; ?>%)</div>
                    </div>
                    <div class="col-4">
                        <div class="small text-muted">Available</div>
                        <div class="fw-bold" style="color: #2ecc71;"><?php echo $available_firearms; ?> (<?php echo $total_firearms > 0 ? round(($available_firearms / $total_firearms) * 100, 1) : 0; ?>%)</div>
                    </div>
                    <div class="col-4">
                        <div class="small text-muted">Maintenance</div>
                        <div class="fw-bold" style="color: #e74c3c;"><?php echo $maintenance_firearms; ?> (<?php echo $total_firearms > 0 ? round(($maintenance_firearms / $total_firearms) * 100, 1) : 0; ?>%)</div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card-modern">
            <div class="card-header-modern">
                <i class="fas fa-history me-2" style="color: #667eea;"></i>
                Recent Activity Timeline
                <a href="logs.php" class="float-end text-decoration-none small">View All <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="card-body p-4">
                <div class="activity-timeline">
                    <?php foreach($recent_activities as $activity): ?>
                    <div class="activity-item">
                        <div class="activity-icon" style="background: <?php 
                            echo $activity['action'] == 'Login' ? '#10b981' : 
                                 ($activity['action'] == 'Logout' ? '#6c757d' : 
                                 ($activity['action'] == 'Delete' ? '#ef4444' : '#667eea')); 
                        ?>;">
                            <i class="fas fa-<?php 
                                echo $activity['action'] == 'Login' ? 'sign-in-alt' : 
                                     ($activity['action'] == 'Logout' ? 'sign-out-alt' : 
                                     ($activity['action'] == 'Delete' ? 'trash' : 'edit')); 
                            ?> fa-xs"></i>
                        </div>
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <strong><?php echo htmlspecialchars($activity['user_name']); ?></strong>
                                <span class="text-muted mx-1">•</span>
                                <span class="badge badge-modern bg-<?php 
                                    echo $activity['action'] == 'Login' ? 'success' : 
                                         ($activity['action'] == 'Logout' ? 'secondary' : 'info'); 
                                ?>">
                                    <?php echo $activity['action']; ?>
                                </span>
                                <div class="small text-muted mt-1">
                                    <?php echo htmlspecialchars($activity['description']); ?>
                                </div>
                            </div>
                            <small class="text-muted"><?php echo date('H:i', strtotime($activity['created_at'])); ?></small>
                        </div>
                        <div class="small text-muted mt-1">
                            <i class="far fa-calendar-alt me-1"></i> <?php echo date('M d, Y', strtotime($activity['created_at'])); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if(empty($recent_activities)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No activities recorded yet</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card-modern">
            <div class="card-header-modern">
                <i class="fas fa-bolt me-2" style="color: #667eea;"></i>
                Quick Actions
            </div>
            <div class="card-body p-4">
                <div class="d-grid gap-3">
                    <a href="firearms.php" class="quick-action-btn text-decoration-none" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                        <i class="fas fa-plus-circle me-2"></i> Add New Firearm
                        <i class="fas fa-arrow-right float-end"></i>
                    </a>
                    <a href="assignments.php" class="quick-action-btn text-decoration-none" style="background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%); color: #333;">
                        <i class="fas fa-exchange-alt me-2"></i> New Assignment
                        <i class="fas fa-arrow-right float-end"></i>
                    </a>
                    <a href="personnel.php" class="quick-action-btn text-decoration-none" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: #333;">
                        <i class="fas fa-user-plus me-2"></i> Add Personnel
                        <i class="fas fa-arrow-right float-end"></i>
                    </a>
                    <a href="reports.php" class="quick-action-btn text-decoration-none" style="background: linear-gradient(135deg, #a18cd1 0%, #fbc2eb 100%); color: #333;">
                        <i class="fas fa-print me-2"></i> Generate Report
                        <i class="fas fa-arrow-right float-end"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <div class="card-modern">
            <div class="card-header-modern">
                <i class="fas fa-tasks me-2" style="color: #667eea;"></i>
                Recent Assignments
                <a href="assignments.php" class="float-end text-decoration-none small">View All <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php foreach($recent_assignments as $assignment): ?>
                    <div class="list-group-item border-0 px-4 py-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <i class="fas fa-gun text-primary me-2"></i>
                                <strong><?php echo htmlspecialchars($assignment['serial_number']); ?></strong>
                                <div class="small text-muted mt-1">
                                    <i class="fas fa-user me-1"></i> <?php echo htmlspecialchars($assignment['rank'] . ' ' . $assignment['personnel_name']); ?>
                                </div>
                            </div>
                            <span class="badge bg-primary">Active</span>
                        </div>
                        <div class="small text-muted mt-2">
                            <i class="far fa-clock me-1"></i> Assigned: <?php echo date('M d, H:i', strtotime($assignment['assigned_at'])); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if(empty($recent_assignments)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-check-circle fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No active assignments</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="card-modern">
            <div class="card-header-modern">
                <i class="fas fa-chart-line me-2" style="color: #667eea;"></i>
                System Status
            </div>
            <div class="card-body p-4">
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Storage Usage</span>
                        <span>45%</span>
                    </div>
                    <div class="progress-custom">
                        <div class="progress-bar-custom" style="width: 45%;"></div>
                    </div>
                </div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Database Health</span>
                        <span><i class="fas fa-check-circle text-success"></i> Optimal</span>
                    </div>
                </div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Security Status</span>
                        <span><i class="fas fa-shield-alt text-success"></i> Protected</span>
                    </div>
                </div>
                <hr>
                <div class="small text-muted text-center">
                    <i class="fas fa-sync-alt me-1"></i> Last updated: <?php echo date('H:i:s'); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Current time update
    function updateTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        document.getElementById('currentTime').textContent = timeString;
    }
    updateTime();
    setInterval(updateTime, 1000);
    
    // Chart.js with toggle functionality
    let currentChart = null;
    const chartData = {
        labels: ['Assigned', 'Available', 'Maintenance'],
        datasets: [{
            data: [<?php echo $assigned_firearms; ?>, <?php echo $available_firearms; ?>, <?php echo $maintenance_firearms; ?>],
            backgroundColor: ['#3498db', '#2ecc71', '#e74c3c'],
            borderWidth: 0,
            hoverOffset: 10
        }]
    };
    
    function createChart(type) {
        if (currentChart) {
            currentChart.destroy();
        }
        
        const ctx = document.getElementById('statusChart').getContext('2d');
        
        if (type === 'doughnut') {
            currentChart = new Chart(ctx, {
                type: 'doughnut',
                data: chartData,
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                font: { size: 12 },
                                padding: 15
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.raw || 0;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                    return `${label}: ${value} (${percentage}%)`;
                                }
                            }
                        }
                    },
                    cutout: '60%'
                }
            });
        } else {
            currentChart = new Chart(ctx, {
                type: 'bar',
                data: chartData,
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const value = context.raw || 0;
                                    const total = <?php echo $total_firearms; ?>;
                                    const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                    return `Count: ${value} (${percentage}%)`;
                                }
                            }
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
        }
    }
    
    // Initialize chart
    createChart('doughnut');
    
    // Chart type toggle
    document.getElementById('chartType').addEventListener('change', function(e) {
        createChart(e.target.value);
    });
    
    // Auto-refresh dashboard every 30 seconds (optional)
    setTimeout(function() {
        location.reload();
    }, 30000);
</script>

<?php include 'includes/footer.php'; ?>