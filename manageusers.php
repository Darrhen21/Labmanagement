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
$success_message = "";
$error_message = "";
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$role_filter = isset($_GET['role']) ? $_GET['role'] : '';

// Handle user deletion
if (isset($_POST['delete_user']) && isset($_POST['user_id'])) {
    $user_id = $_POST['user_id'];
    
    // Prevent deleting self
    if ($user_id == $_SESSION['user_id']) {
        $error_message = "You cannot delete your own account";
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = :user_id");
        $stmt->bindParam(':user_id', $user_id);
        
        if ($stmt->execute()) {
            $success_message = "User deleted successfully";
        } else {
            $error_message = "Error deleting user";
        }
    }
}

// Handle user update
if (isset($_POST['update_user'])) {
    $user_id = $_POST['user_id'];
    $username = trim($_POST['username']);
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $student_id = trim($_POST['student_id'] ?? '');
    $course = $_POST['course'] ?? '';
    $year_level = $_POST['year_level'] ?? '';
    
    // Validate input
    if (empty($username) || empty($full_name) || empty($email) || empty($role)) {
        $error_message = "Please fill in all required fields";
    } else {
        // Check if username or email already exists (excluding current user)
        $stmt = $conn->prepare("SELECT id FROM users WHERE (username = :username OR email = :email) AND id != :user_id");
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $error_message = "Username or email already exists";
        } else {
            // Update user
            $current_time = date('Y-m-d H:i:s');
            $stmt = $conn->prepare("UPDATE users SET username = :username, full_name = :full_name, email = :email, role = :role, student_id = :student_id, course = :course, year_level = :year_level, updated_at = :updated_at WHERE id = :user_id");
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':full_name', $full_name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':role', $role);
            $stmt->bindParam(':student_id', $student_id);
            $stmt->bindParam(':course', $course);
            $stmt->bindParam(':year_level', $year_level);
            $stmt->bindParam(':updated_at', $current_time);
            $stmt->bindParam(':user_id', $user_id);
            
            if ($stmt->execute()) {
                $success_message = "User updated successfully";
            } else {
                $error_message = "Error updating user";
            }
        }
    }
}

// Build query with filters
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(username LIKE :search OR full_name LIKE :search OR email LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($role_filter)) {
    $where_conditions[] = "role = :role";
    $params[':role'] = $role_filter;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get users
$sql = "SELECT * FROM users $where_clause ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN role = 'student' THEN 1 ELSE 0 END) as student_count,
    SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admin_count,
    SUM(CASE WHEN role = 'headadmin' THEN 1 ELSE 0 END) as headadmin_count
    FROM users";
$stats_stmt = $conn->query($stats_sql);
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Function to sanitize input
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - SmartLab</title>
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
        
        .badge-role {
            font-size: 0.75rem;
            padding: 0.35em 0.65em;
        }
        
        .badge-admin {
            background-color: #3b82f6;
        }
        
        .badge-student {
            background-color: #10b981;
        }
        
        .badge-headadmin {
            background-color: #8b5cf6;
        }
        
        .action-buttons {
            white-space: nowrap;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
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
                            <a href="ManageUsers.php" class="nav-link active">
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
                            <a href="reports.php" class="nav-link">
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
                        <h1 class="h3 mb-0">Manage Users</h1>
                        <div class="d-flex align-items-center">
                            <span class="me-3"><?php echo htmlspecialchars($_SESSION['email']); ?></span>
                            <a href="logout.php" class="btn btn-outline-danger btn-sm">
                                <i class="fas fa-sign-out-alt me-1"></i> Logout
                            </a>
                        </div>
                    </div>
                    
                    <!-- Status Messages -->
                    <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card mb-3">
                                <div class="card-body d-flex align-items-center">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                        <i class="fas fa-users text-primary fs-4"></i>
                                    </div>
                                    <div>
                                        <h6 class="card-title mb-0">Total Users</h6>
                                        <h2 class="mb-0"><?php echo $stats['total']; ?></h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card mb-3">
                                <div class="card-body d-flex align-items-center">
                                    <div class="rounded-circle bg-success bg-opacity-10 p-3 me-3">
                                        <i class="fas fa-user-graduate text-success fs-4"></i>
                                    </div>
                                    <div>
                                        <h6 class="card-title mb-0">Students</h6>
                                        <h2 class="mb-0"><?php echo $stats['student_count']; ?></h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card mb-3">
                                <div class="card-body d-flex align-items-center">
                                    <div class="rounded-circle bg-info bg-opacity-10 p-3 me-3">
                                        <i class="fas fa-chalkboard-teacher text-info fs-4"></i>
                                    </div>
                                    <div>
                                        <h6 class="card-title mb-0">Admins</h6>
                                        <h2 class="mb-0"><?php echo $stats['admin_count']; ?></h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card mb-3">
                                <div class="card-body d-flex align-items-center">
                                    <div class="rounded-circle bg-warning bg-opacity-10 p-3 me-3">
                                        <i class="fas fa-crown text-warning fs-4"></i>
                                    </div>
                                    <div>
                                        <h6 class="card-title mb-0">Head Admins</h6>
                                        <h2 class="mb-0"><?php echo $stats['headadmin_count']; ?></h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Filters and Search -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" action="ManageUsers.php" class="row g-3">
                                <div class="col-md-6">
                                    <label for="search" class="form-label">Search</label>
                                    <input type="text" class="form-control" id="search" name="search" 
                                           placeholder="Search by username, name, or email..." 
                                           value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                                <div class="col-md-4">
                                    <label for="role" class="form-label">Role</label>
                                    <select class="form-select" id="role" name="role">
                                        <option value="">All Roles</option>
                                        <option value="student" <?php echo $role_filter === 'student' ? 'selected' : ''; ?>>Student</option>
                                        <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                        <option value="headadmin" <?php echo $role_filter === 'headadmin' ? 'selected' : ''; ?>>Head Admin</option>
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
                    
                    <!-- Users Table -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Users</h5>
                            <span class="badge bg-secondary"><?php echo count($users); ?> users</span>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Username</th>
                                            <th>Email</th>
                                            <th>Role</th>
                                            <th>Student Info</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($users) > 0): ?>
                                            <?php foreach ($users as $user): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user['full_name']); ?>&background=10b981&color=ffffff" 
                                                                 alt="User" class="user-avatar me-2">
                                                            <strong><?php echo htmlspecialchars($user['full_name']); ?></strong>
                                                        </div>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                    <td>
                                                        <?php 
                                                        $role_class = '';
                                                        switch ($user['role']) {
                                                            case 'student':
                                                                $role_class = 'badge-student';
                                                                break;
                                                            case 'admin':
                                                                $role_class = 'badge-admin';
                                                                break;
                                                            case 'headadmin':
                                                                $role_class = 'badge-headadmin';
                                                                break;
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $role_class; ?> badge-role">
                                                            <?php echo ucfirst(htmlspecialchars($user['role'])); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if ($user['role'] === 'student'): ?>
                                                            <small>
                                                                ID: <?php echo htmlspecialchars($user['student_id'] ?? 'N/A'); ?><br>
                                                                <?php echo htmlspecialchars($user['course'] ?? 'N/A'); ?> - Year <?php echo htmlspecialchars($user['year_level'] ?? 'N/A'); ?>
                                                            </small>
                                                        <?php else: ?>
                                                            <span class="text-muted">N/A</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                                    <td class="action-buttons">
                                                        <button type="button" class="btn btn-sm btn-outline-primary me-1" 
                                                                onclick="editUser(<?php echo htmlspecialchars(json_encode($user)); ?>)">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                        <button type="button" class="btn btn-sm btn-outline-danger" 
                                                                onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['full_name']); ?>')">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="7" class="text-center">No users found</td>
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
    
    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editUserModalLabel">Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="ManageUsers.php" id="editUserForm">
                    <div class="modal-body">
                        <input type="hidden" name="update_user" value="1">
                        <input type="hidden" name="user_id" id="edit_user_id">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_username" class="form-label">Username <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="edit_username" name="username" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="edit_full_name" name="full_name" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_email" class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="edit_email" name="email" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_role" class="form-label">Role <span class="text-danger">*</span></label>
                                    <select class="form-select" id="edit_role" name="role" required>
                                        <option value="student">Student</option>
                                        <option value="admin">Admin</option>
                                        <option value="headadmin">Head Admin</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Student-specific fields -->
                        <div id="editStudentFields">
                            <hr>
                            <h6>Student Information</h6>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="edit_student_id" class="form-label">Student ID</label>
                                        <input type="text" class="form-control" id="edit_student_id" name="student_id">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="edit_course" class="form-label">Course</label>
                                        <select class="form-select" id="edit_course" name="course">
                                            <option value="">Select course</option>
                                            <option value="BSCS">BS Computer Science</option>
                                            <option value="BSIT">BS Information Technology</option>
                                            <option value="BSIS">BS Information Systems</option>
                                            <option value="BSEMC">BS Entertainment and Multimedia Computing</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="edit_year_level" class="form-label">Year Level</label>
                                        <select class="form-select" id="edit_year_level" name="year_level">
                                            <option value="">Select year level</option>
                                            <option value="1">1st Year</option>
                                            <option value="2">2nd Year</option>
                                            <option value="3">3rd Year</option>
                                            <option value="4">4th Year</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteUserModal" tabindex="-1" aria-labelledby="deleteUserModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteUserModalLabel">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete user <strong id="deleteUserName"></strong>?</p>
                    <p class="text-danger">This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" action="ManageUsers.php" style="display: inline;">
                        <input type="hidden" name="delete_user" value="1">
                        <input type="hidden" name="user_id" id="delete_user_id">
                        <button type="submit" class="btn btn-danger">Delete User</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
        function editUser(user) {
            // Populate the edit form
            $('#edit_user_id').val(user.id);
            $('#edit_username').val(user.username);
            $('#edit_full_name').val(user.full_name);
            $('#edit_email').val(user.email);
            $('#edit_role').val(user.role);
            $('#edit_student_id').val(user.student_id || '');
            $('#edit_course').val(user.course || '');
            $('#edit_year_level').val(user.year_level || '');
            
            // Show/hide student fields based on role
            toggleStudentFields(user.role);
            
            // Show the modal
            $('#editUserModal').modal('show');
        }
        
        function deleteUser(userId, userName) {
            $('#delete_user_id').val(userId);
            $('#deleteUserName').text(userName);
            $('#deleteUserModal').modal('show');
        }
        
        function toggleStudentFields(role) {
            if (role === 'student') {
                $('#editStudentFields').show();
            } else {
                $('#editStudentFields').hide();
            }
        }
        
        $(document).ready(function() {
            // Handle role change in edit form
            $('#edit_role').change(function() {
                toggleStudentFields($(this).val());
            });
            
            // Auto-dismiss alerts after 5 seconds
            setTimeout(function() {
                $('.alert').alert('close');
            }, 5000);
        });
    </script>
</body>
</html>
