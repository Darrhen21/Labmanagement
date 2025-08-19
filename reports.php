<?php
// Check if user is logged in and is a head admin
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'headadmin') {
    header("Location: index.php");
    exit;
}

// Include database connection
require_once 'config/database.php';

// Initialize variables
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$priority_filter = isset($_GET['priority']) ? $_GET['priority'] : '';

// Build query with filters
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(title LIKE :search OR description LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($status_filter)) {
    $where_conditions[] = "status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($priority_filter)) {
    $where_conditions[] = "priority = :priority";
    $params[':priority'] = $priority_filter;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get incidents with user and computer information
$sql = "SELECT i.*, u.full_name as user_name, c.computer_name 
        FROM incidents i 
        LEFT JOIN users u ON i.user_id = u.id 
        LEFT JOIN computers c ON i.computer_id = c.id 
        $where_clause 
        ORDER BY i.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$incidents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open_count,
    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_count,
    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_count,
    SUM(CASE WHEN priority = 'high' THEN 1 ELSE 0 END) as high_priority_count
    FROM incidents";
$stats_stmt = $conn->query($stats_sql);
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - SmartLab</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <style>
        :root {
            --primary: #10b981;
            --primary-dark: #059669;
            --secondary: #1f2937;
            --light-bg: #f9fafb;
        }
        
        body {
            background-color: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .bg-green-600 {
            background-color: var(--primary) !important;
        }
        
        .bg-green-700 {
            background-color: var(--primary-dark) !important;
        }
        
        .text-green-700 {
            color: var(--primary-dark) !important;
        }
        
        .hover\:bg-green-700:hover {
            background-color: var(--primary-dark) !important;
        }
        
        .sidebar {
            background-color: #1b4d3e;
            min-height: 100vh;
            color: white;
        }
        
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 0.75rem 1rem;
            border-radius: 0.375rem;
            margin-bottom: 0.25rem;
        }
        
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
        }
        
        .sidebar .nav-link i {
            width: 1.5rem;
        }
        
        .content-wrapper {
            min-height: 100vh;
        }
        
        .card {
            border: none;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            border-radius: 0.5rem;
        }
        
        .card-header {
            background-color: white;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            font-weight: 600;
        }
        
        .form-control, .form-select {
            border-radius: 0.375rem;
            padding: 0.5rem 0.75rem;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(16, 185, 129, 0.25);
        }
        
        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
        }
        
        .table th {
            font-weight: 600;
            color: #4b5563;
        }
        
        .badge-status {
            font-size: 0.75rem;
            padding: 0.35em 0.65em;
        }
        
        .badge-open {
            background-color: #dc3545;
        }
        
        .badge-in-progress {
            background-color: #ffc107;
            color: #000;
        }
        
        .badge-resolved {
            background-color: #198754;
        }
        
        .badge-priority {
            font-size: 0.75rem;
            padding: 0.35em 0.65em;
        }
        
        .badge-high {
            background-color: #dc3545;
        }
        
        .badge-medium {
            background-color: #fd7e14;
        }
        
        .badge-low {
            background-color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0 sidebar">
                <div class="d-flex flex-column p-3">
                    <a href="head_admin_dashboard.php" class="d-flex align-items-center mb-3 mb-md-0 me-md-auto text-white text-decoration-none">
                        <i class="fas fa-laptop-code fs-4 me-2"></i>
                        <span class="fs-4 fw-bold">SmartLab</span>
                    </a>
                    <hr>
                    <ul class="nav nav-pills flex-column mb-auto">
                        <li class="nav-item">
                            <a href="head_admin_dashboard.php" class="nav-link">
                                <i class="fas fa-tachometer-alt"></i>
                                <span class="ms-2">Dashboard</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="ManageUsers.php" class="nav-link">
                                <i class="fas fa-users"></i>
                                <span class="ms-2">Manage Users</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link">
                                <i class="fas fa-desktop"></i>
                                <span class="ms-2">Lab Resources</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link">
                                <i class="fas fa-calendar-alt"></i>
                                <span class="ms-2">Schedules</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="reports.php" class="nav-link active">
                                <i class="fas fa-chart-bar"></i>
                                <span class="ms-2">Reports</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link">
                                <i class="fas fa-cog"></i>
                                <span class="ms-2">Settings</span>
                            </a>
                        </li>
                    </ul>
                    <hr>
                    <div class="dropdown">
                        <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle" id="dropdownUser1" data-bs-toggle="dropdown" aria-expanded="false">
                            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['full_name']); ?>&background=10b981&color=ffffff" alt="User" width="32" height="32" class="rounded-circle me-2">
                            <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-dark text-small shadow" aria-labelledby="dropdownUser1">
                            <li><a class="dropdown-item" href="#">Profile</a></li>
                            <li><a class="dropdown-item" href="#">Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">Sign out</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 content-wrapper">
                <div class="container-fluid py-4">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1 class="h3 mb-0">Incident Reports</h1>
                        <div class="d-flex align-items-center">
                            <span class="me-3"><?php echo htmlspecialchars($_SESSION['email']); ?></span>
                            <a href="logout.php" class="btn btn-outline-danger btn-sm">
                                <i class="fas fa-sign-out-alt me-1"></i> Logout
                            </a>
                        </div>
                    </div>
                    
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card mb-3">
                                <div class="card-body d-flex align-items-center">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                        <i class="fas fa-exclamation-triangle text-primary fs-4"></i>
                                    </div>
                                    <div>
                                        <h6 class="card-title mb-0">Total Incidents</h6>
                                        <h2 class="mb-0"><?php echo $stats['total']; ?></h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card mb-3">
                                <div class="card-body d-flex align-items-center">
                                    <div class="rounded-circle bg-danger bg-opacity-10 p-3 me-3">
                                        <i class="fas fa-folder-open text-danger fs-4"></i>
                                    </div>
                                    <div>
                                        <h6 class="card-title mb-0">Open</h6>
                                        <h2 class="mb-0"><?php echo $stats['open_count']; ?></h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card mb-3">
                                <div class="card-body d-flex align-items-center">
                                    <div class="rounded-circle bg-warning bg-opacity-10 p-3 me-3">
                                        <i class="fas fa-clock text-warning fs-4"></i>
                                    </div>
                                    <div>
                                        <h6 class="card-title mb-0">In Progress</h6>
                                        <h2 class="mb-0"><?php echo $stats['in_progress_count']; ?></h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card mb-3">
                                <div class="card-body d-flex align-items-center">
                                    <div class="rounded-circle bg-success bg-opacity-10 p-3 me-3">
                                        <i class="fas fa-check-circle text-success fs-4"></i>
                                    </div>
                                    <div>
                                        <h6 class="card-title mb-0">Resolved</h6>
                                        <h2 class="mb-0"><?php echo $stats['resolved_count']; ?></h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Filters and Search -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" action="reports.php" class="row g-3">
                                <div class="col-md-4">
                                    <label for="search" class="form-label">Search</label>
                                    <input type="text" class="form-control" id="search" name="search" 
                                           placeholder="Search by title or description..." 
                                           value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="">All Statuses</option>
                                        <option value="open" <?php echo $status_filter === 'open' ? 'selected' : ''; ?>>Open</option>
                                        <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                        <option value="resolved" <?php echo $status_filter === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="priority" class="form-label">Priority</label>
                                    <select class="form-select" id="priority" name="priority">
                                        <option value="">All Priorities</option>
                                        <option value="high" <?php echo $priority_filter === 'high' ? 'selected' : ''; ?>>High</option>
                                        <option value="medium" <?php echo $priority_filter === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                        <option value="low" <?php echo $priority_filter === 'low' ? 'selected' : ''; ?>>Low</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">&nbsp;</label>
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">Filter</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Incidents Table -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Incident Reports</h5>
                            <span class="badge bg-secondary"><?php echo count($incidents); ?> incidents</span>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Title</th>
                                            <th>Description</th>
                                            <th>Status</th>
                                            <th>Priority</th>
                                            <th>Reporter</th>
                                            <th>Computer</th>
                                            <th>Created</th>
                                            <th>Updated</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($incidents) > 0): ?>
                                            <?php foreach ($incidents as $incident): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($incident['id']); ?></td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($incident['title']); ?></strong>
                                                    </td>
                                                    <td>
                                                        <div style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" 
                                                             title="<?php echo htmlspecialchars($incident['description']); ?>">
                                                            <?php echo htmlspecialchars($incident['description']); ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <?php 
                                                        $status_class = '';
                                                        switch ($incident['status']) {
                                                            case 'open':
                                                                $status_class = 'badge-open';
                                                                break;
                                                            case 'in_progress':
                                                                $status_class = 'badge-in-progress';
                                                                break;
                                                            case 'resolved':
                                                                $status_class = 'badge-resolved';
                                                                break;
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $status_class; ?> badge-status">
                                                            <?php echo ucfirst(str_replace('_', ' ', htmlspecialchars($incident['status']))); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php 
                                                        $priority_class = '';
                                                        switch ($incident['priority']) {
                                                            case 'high':
                                                                $priority_class = 'badge-high';
                                                                break;
                                                            case 'medium':
                                                                $priority_class = 'badge-medium';
                                                                break;
                                                            case 'low':
                                                                $priority_class = 'badge-low';
                                                                break;
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $priority_class; ?> badge-priority">
                                                            <?php echo ucfirst(htmlspecialchars($incident['priority'])); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($incident['user_name'] ?? 'Unknown'); ?></td>
                                                    <td><?php echo htmlspecialchars($incident['computer_name'] ?? 'N/A'); ?></td>
                                                    <td><?php echo date('M d, Y H:i', strtotime($incident['created_at'])); ?></td>
                                                    <td><?php echo date('M d, Y H:i', strtotime($incident['updated_at'])); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="9" class="text-center">No incidents found</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</body>
</html>
