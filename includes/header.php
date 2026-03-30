<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PNP Armory Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --sidebar-width: 260px;
        }
        body {
            background-color: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .wrapper {
            display: flex;
            width: 100%;
            align-items: stretch;
        }
        #sidebar {
            min-width: var(--sidebar-width);
            max-width: var(--sidebar-width);
            background: #1e2a3a;
            color: #fff;
            transition: all 0.3s;
            min-height: 100vh;
            position: fixed;
        }
        #sidebar.active {
            margin-left: -260px;
        }
        #sidebar .sidebar-header {
            padding: 20px;
            background: #0f1a24;
            text-align: center;
            border-bottom: 1px solid #2c3e50;
        }
        #sidebar .sidebar-header h3 {
            margin: 0;
            font-size: 1.3rem;
        }
        #sidebar ul.components {
            padding: 20px 0;
        }
        #sidebar ul li a {
            padding: 12px 20px;
            font-size: 1rem;
            display: block;
            color: #ddd;
            text-decoration: none;
            transition: 0.3s;
        }
        #sidebar ul li a:hover {
            color: #fff;
            background: #2c3e50;
        }
        #sidebar ul li.active > a {
            color: #fff;
            background: #2c3e50;
            border-left: 4px solid #3498db;
        }
        #sidebar ul li a i {
            margin-right: 10px;
            width: 20px;
        }
        #content {
            width: 100%;
            margin-left: var(--sidebar-width);
            transition: all 0.3s;
        }
        .navbar {
            background: #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
            padding: 15px;
        }
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        .card-header {
            background: #fff;
            border-bottom: 1px solid #edf2f7;
            padding: 15px 20px;
            font-weight: 600;
        }
        .btn-primary {
            background: #2c3e50;
            border-color: #2c3e50;
        }
        .btn-primary:hover {
            background: #1e2a3a;
            border-color: #1e2a3a;
        }
        .stat-card {
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 0 20px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            font-size: 2.5rem;
            color: #3498db;
        }
        @media (max-width: 768px) {
            #sidebar {
                margin-left: -260px;
            }
            #sidebar.active {
                margin-left: 0;
            }
            #content {
                margin-left: 0;
            }
            #sidebarCollapse span {
                display: none;
            }
        }
        .badge-status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
        }
        .footer {
            background: #fff;
            padding: 15px;
            text-align: center;
            margin-top: 30px;
            border-top: 1px solid #edf2f7;
        }
    </style>
</head>
<body>
<div class="wrapper">
    <nav id="sidebar">
        <div class="sidebar-header">
            <h3><i class="fas fa-shield-alt me-2"></i>PNP Armory</h3>
        </div>
        <ul class="list-unstyled components">
            <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </li>
            <?php if(hasRole('Admin') || hasRole('Armory Officer')): ?>
            <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'firearms.php' ? 'active' : ''; ?>">
                <a href="firearms.php"><i class="fas fa-gun"></i> Firearms</a>
            </li>
            <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'personnel.php' ? 'active' : ''; ?>">
                <a href="personnel.php"><i class="fas fa-users"></i> Personnel</a>
            </li>
            <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'assignments.php' ? 'active' : ''; ?>">
                <a href="assignments.php"><i class="fas fa-exchange-alt"></i> Assignments</a>
            </li>
            <?php endif; ?>
            <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
                <a href="reports.php"><i class="fas fa-file-alt"></i> Reports</a>
            </li>
            <?php if(hasRole('Admin')): ?>
            <li class="<?php echo basename($_SERVER['PHP_SELF']) == 'logs.php' ? 'active' : ''; ?>">
                <a href="logs.php"><i class="fas fa-history"></i> Activity Logs</a>
            </li>
            <?php endif; ?>
        </ul>
    </nav>
    <div id="content">
        <nav class="navbar navbar-expand-lg">
            <div class="container-fluid">
                <button type="button" id="sidebarCollapse" class="btn btn-light">
                    <i class="fas fa-bars"></i> <span>Menu</span>
                </button>
                <div class="ms-auto">
                    <div class="dropdown">
                        <button class="btn btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['name'] ?? 'User'); ?>
                            <span class="badge bg-secondary ms-1"><?php echo $_SESSION['role'] ?? ''; ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>
        <div class="container-fluid p-4">