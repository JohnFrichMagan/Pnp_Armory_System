<?php
require_once 'includes/auth_check.php';
requireRole('Admin');

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filter
$filter_user = isset($_GET['user']) ? $_GET['user'] : '';
$filter_action = isset($_GET['action']) ? $_GET['action'] : '';
$filter_date = isset($_GET['date']) ? $_GET['date'] : '';

// Build the base query
$sql = "SELECT al.*, u.name as user_name 
        FROM activity_logs al 
        JOIN users u ON al.user_id = u.id 
        WHERE 1=1";
$params = [];

if(!empty($filter_user)) {
    $sql .= " AND al.user_id = ?";
    $params[] = $filter_user;
}
if(!empty($filter_action)) {
    $sql .= " AND al.action = ?";
    $params[] = $filter_action;
}
if(!empty($filter_date)) {
    $sql .= " AND DATE(al.created_at) = ?";
    $params[] = $filter_date;
}

$sql .= " ORDER BY al.created_at DESC LIMIT $limit OFFSET $offset";

// Execute query with parameters
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Get total count for pagination (without LIMIT/OFFSET)
$count_sql = "SELECT COUNT(*) as total FROM activity_logs al WHERE 1=1";
$count_params = [];

if(!empty($filter_user)) {
    $count_sql .= " AND al.user_id = ?";
    $count_params[] = $filter_user;
}
if(!empty($filter_action)) {
    $count_sql .= " AND al.action = ?";
    $count_params[] = $filter_action;
}
if(!empty($filter_date)) {
    $count_sql .= " AND DATE(al.created_at) = ?";
    $count_params[] = $filter_date;
}

$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($count_params);
$total_result = $count_stmt->fetch();
$total = $total_result['total'];
$total_pages = ceil($total / $limit);

// Get users for filter
$users = $pdo->query("SELECT id, name FROM users ORDER BY name")->fetchAll();

include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <h2 class="mb-4">Activity Logs</h2>
        
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-filter me-2"></i> Filter Logs
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3" id="filterForm">
                    <div class="col-md-3">
                        <label>User</label>
                        <select name="user" class="form-control">
                            <option value="">All Users</option>
                            <?php foreach($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>" <?php echo $filter_user == $user['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($user['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label>Action</label>
                        <select name="action" class="form-control">
                            <option value="">All Actions</option>
                            <option value="Login" <?php echo $filter_action == 'Login' ? 'selected' : ''; ?>>Login</option>
                            <option value="Logout" <?php echo $filter_action == 'Logout' ? 'selected' : ''; ?>>Logout</option>
                            <option value="Add" <?php echo $filter_action == 'Add' ? 'selected' : ''; ?>>Add</option>
                            <option value="Edit" <?php echo $filter_action == 'Edit' ? 'selected' : ''; ?>>Edit</option>
                            <option value="Delete" <?php echo $filter_action == 'Delete' ? 'selected' : ''; ?>>Delete</option>
                            <option value="Assign" <?php echo $filter_action == 'Assign' ? 'selected' : ''; ?>>Assign</option>
                            <option value="Return" <?php echo $filter_action == 'Return' ? 'selected' : ''; ?>>Return</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label>Date</label>
                        <input type="date" name="date" class="form-control" value="<?php echo $filter_date; ?>">
                    </div>
                    <div class="col-md-3">
                        <label>&nbsp;</label>
                        <button type="submit" class="btn btn-primary d-block">Apply Filter</button>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <i class="fas fa-list me-2"></i> System Logs
                <span class="badge bg-secondary float-end">Total: <?php echo $total; ?> records</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                             <tr>
                                <th>Date & Time</th>
                                <th>User</th>
                                <th>Action</th>
                                <th>Table</th>
                                <th>Description</th>
                             </tr>
                        </thead>
                        <tbody>
                            <?php foreach($logs as $log): ?>
                            <tr>
                                <td><?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars($log['user_name']); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $log['action'] == 'Login' ? 'success' : 
                                             ($log['action'] == 'Logout' ? 'secondary' : 
                                             ($log['action'] == 'Delete' ? 'danger' : 'info')); 
                                    ?>">
                                        <?php echo $log['action']; ?>
                                    </span>
                                </td>
                                <td><?php echo $log['table_name'] ?: '-'; ?></td>
                                <td><?php echo htmlspecialchars($log['description']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($logs)): ?>
                            <tr>
                                <td colspan="5" class="text-center">No logs found</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if($total_pages > 1): ?>
                <nav aria-label="Page navigation">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $page-1; ?>&user=<?php echo urlencode($filter_user); ?>&action=<?php echo urlencode($filter_action); ?>&date=<?php echo urlencode($filter_date); ?>">
                                <i class="fas fa-chevron-left"></i> Previous
                            </a>
                        </li>
                        
                        <?php
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        if($start_page > 1) {
                            echo '<li class="page-item"><a class="page-link" href="?page=1&user=' . urlencode($filter_user) . '&action=' . urlencode($filter_action) . '&date=' . urlencode($filter_date) . '">1</a></li>';
                            if($start_page > 2) {
                                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            }
                        }
                        
                        for($i = $start_page; $i <= $end_page; $i++): 
                        ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&user=<?php echo urlencode($filter_user); ?>&action=<?php echo urlencode($filter_action); ?>&date=<?php echo urlencode($filter_date); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php
                        if($end_page < $total_pages) {
                            if($end_page < $total_pages - 1) {
                                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            }
                            echo '<li class="page-item"><a class="page-link" href="?page=' . $total_pages . '&user=' . urlencode($filter_user) . '&action=' . urlencode($filter_action) . '&date=' . urlencode($filter_date) . '">' . $total_pages . '</a></li>';
                        }
                        ?>
                        
                        <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $page+1; ?>&user=<?php echo urlencode($filter_user); ?>&action=<?php echo urlencode($filter_action); ?>&date=<?php echo urlencode($filter_date); ?>">
                                Next <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
                <?php endif; ?>
                
                <div class="text-center mt-3">
                    <small class="text-muted">Showing <?php echo count($logs); ?> of <?php echo $total; ?> records</small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Preserve filter values when resetting page
document.querySelectorAll('.pagination a, .page-link').forEach(link => {
    link.addEventListener('click', function(e) {
        const url = new URL(this.href);
        const params = new URLSearchParams(window.location.search);
        
        // Preserve existing filters
        if(params.get('user')) url.searchParams.set('user', params.get('user'));
        if(params.get('action')) url.searchParams.set('action', params.get('action'));
        if(params.get('date')) url.searchParams.set('date', params.get('date'));
        
        this.href = url.toString();
    });
});
</script>

<?php include 'includes/footer.php'; ?>