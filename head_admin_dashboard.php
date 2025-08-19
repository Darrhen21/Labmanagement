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

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    $full_name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $role = sanitize($_POST['role']);
    $student_id = sanitize($_POST['student_id'] ?? '');
    $course = sanitize($_POST['course'] ?? '');
    $year_level = sanitize($_POST['year_level'] ?? '');
    
    // Validate form data
    if (empty($username) || empty($password) || empty($full_name) || empty($email) || empty($role)) {
        $error_message = "Please fill in all required fields";
    } else {
        // Check if username or email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = :username OR email = :email");
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $error_message = "Username or email already exists";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Current timestamp
            $current_time = date('Y-m-d H:i:s');
            
            // Insert new user
            $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, email, role, student_id, course, year_level, created_at, updated_at) 
                                   VALUES (:username, :password, :full_name, :email, :role, :student_id, :course, :year_level, :created_at, :updated_at)");
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':password', $hashed_password);
            $stmt->bindParam(':full_name', $full_name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':role', $role);
            $stmt->bindParam(':student_id', $student_id);
            $stmt->bindParam(':course', $course);
            $stmt->bindParam(':year_level', $year_level);
            $stmt->bindParam(':created_at', $current_time);
            $stmt->bindParam(':updated_at', $current_time);
            
            if ($stmt->execute()) {
                $success_message = "Account created successfully";
                // Clear form data
                $username = $password = $full_name = $email = $role = $student_id = $course = $year_level = "";
            } else {
                $error_message = "Error creating account: " . $stmt->errorInfo()[2];
            }
        }
    }
}

// Function to sanitize input
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Get recent accounts
$stmt = $conn->prepare("SELECT id, username, full_name, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 5");
$stmt->execute();
$recent_accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Head Admin Dashboard - SmartLab</title>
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
                            <a href="head_admin_dashboard.php" class="nav-link active">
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
                        <h1 class="h3 mb-0">Head Admin Dashboard</h1>
                        <div class="d-flex align-items-center">
                            <span class="me-3"><?php echo htmlspecialchars($_SESSION['email']); ?></span>
                            <a href="logout.php" class="btn btn-outline-danger btn-sm">
                                <i class="fas fa-sign-out-alt me-1"></i> Logout
                            </a>
                        </div>
                    </div>
                    
                    <!-- Status Cards -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card mb-3">
                                <div class="card-body d-flex align-items-center">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                        <i class="fas fa-users text-primary fs-4"></i>
                                    </div>
                                    <div>
                                        <h6 class="card-title mb-0">Total Users</h6>
                                        <h2 class="mb-0">
                                            <?php
                                            $stmt = $conn->query("SELECT COUNT(*) FROM users");
                                            echo $stmt->fetchColumn();
                                            ?>
                                        </h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card mb-3">
                                <div class="card-body d-flex align-items-center">
                                    <div class="rounded-circle bg-success bg-opacity-10 p-3 me-3">
                                        <i class="fas fa-user-graduate text-success fs-4"></i>
                                    </div>
                                    <div>
                                        <h6 class="card-title mb-0">Students</h6>
                                        <h2 class="mb-0">
                                            <?php
                                            $stmt = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'student'");
                                            echo $stmt->fetchColumn();
                                            ?>
                                        </h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card mb-3">
                                <div class="card-body d-flex align-items-center">
                                    <div class="rounded-circle bg-info bg-opacity-10 p-3 me-3">
                                       <i class="fas fa-chalkboard-teacher text-primary fs-4"></i>
                                    </div>
                                    <div>
                                        <h6 class="card-title mb-0">Professors</h6>
                                        <h2 class="mb-0">
                                            <?php
                                            $stmt = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
                                            echo $stmt->fetchColumn();
                                            ?>
                                        </h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <!-- Create Account Form -->
                        <div class="col-lg-6">
                            <div class="card mb-4">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">Create New Account</h5>
                                </div>
                                <div class="card-body">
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
                                    
                                    <form method="POST" action="head_admin_dashboard.php" id="createAccountForm">
                                        <div class="mb-3">
                                            <label for="role" class="form-label">Account Type <span class="text-danger">*</span></label>
                                            <select class="form-select" id="role" name="role" required>
                                                <option value="" selected disabled>Select account type</option>
                                                <option value="student">Student</option>
                                                <option value="admin">Admin</option>
                                            </select>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="username" name="username" required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="password" name="password" required>
                                                <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                                    <i class="fas fa-eye" id="toggleIcon"></i>
                                                </button>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="full_name" name="full_name" required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                            <input type="email" class="form-control" id="email" name="email" required>
                                        </div>
                                        
                                        <!-- Student-specific fields (hidden by default) -->
                                        <div id="studentFields" style="display: none;">
                                            <div class="mb-3">
                                                <label for="student_id" class="form-label">Student ID</label>
                                                <input type="text" class="form-control" id="student_id" name="student_id">
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="course" class="form-label">Course</label>
                                                <select class="form-select" id="course" name="course">
                                                    <option value="" selected disabled>Select course</option>
                                                    <option value="BSCS">BS Computer Science</option>
                                                    <option value="BSIT">BS Information Technology</option>
                                                    <option value="BSIS">BS Information Systems</option>
                                                    <option value="BSEMC">BS Entertainment and Multimedia Computing</option>
                                                </select>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="year_level" class="form-label">Year Level</label>
                                                <select class="form-select" id="year_level" name="year_level">
                                                    <option value="" selected disabled>Select year level</option>
                                                    <option value="1">1st Year</option>
                                                    <option value="2">2nd Year</option>
                                                    <option value="3">3rd Year</option>
                                                    <option value="4">4th Year</option>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <div class="d-grid gap-2">
                                            <button type="submit" class="btn btn-primary">Create Account</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Recent Accounts -->
                        <div class="col-lg-6">
                            <div class="card mb-4">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">Recent Accounts</h5>
                                    <a href="#" class="btn btn-sm btn-outline-primary">View All</a>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Name</th>
                                                    <th>Email</th>
                                                    <th>Role</th>
                                                    <th>Created</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (count($recent_accounts) > 0): ?>
                                                    <?php foreach ($recent_accounts as $account): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($account['full_name']); ?></td>
                                                            <td><?php echo htmlspecialchars($account['email']); ?></td>
                                                            <td>
                                                                <?php 
                                                                $role_class = '';
                                                                switch ($account['role']) {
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
                                                                    <?php echo ucfirst(htmlspecialchars($account['role'])); ?>
                                                                </span>
                                                            </td>
                                                            <td><?php echo date('M d, Y', strtotime($account['created_at'])); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <tr>
                                                        <td colspan="4" class="text-center">No accounts found</td>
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
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Toggle password visibility
            $('#togglePassword').click(function() {
                const passwordField = $('#password');
                const toggleIcon = $('#toggleIcon');
                
                if (passwordField.attr('type') === 'password') {
                    passwordField.attr('type', 'text');
                    toggleIcon.removeClass('fa-eye').addClass('fa-eye-slash');
                } else {
                    passwordField.attr('type', 'password');
                    toggleIcon.removeClass('fa-eye-slash').addClass('fa-eye');
                }
            });
            
            // Show/hide student fields based on role selection
            $('#role').change(function() {
                if ($(this).val() === 'student') {
                    $('#studentFields').slideDown();
                    $('#student_id, #course, #year_level').prop('required', true);
                } else {
                    $('#studentFields').slideUp();
                    $('#student_id, #course, #year_level').prop('required', false);
                }
            });
            
            // Form validation
            $('#createAccountForm').submit(function(e) {
                const username = $('#username').val();
                const password = $('#password').val();
                const full_name = $('#full_name').val();
                const email = $('#email').val();
                const role = $('#role').val();
                
                if (!username || !password || !full_name || !email || !role) {
                    e.preventDefault();
                    alert('Please fill in all required fields');
                    return false;
                }
                
                // Validate student fields if role is student
                if (role === 'student') {
                    const student_id = $('#student_id').val();
                    const course = $('#course').val();
                    const year_level = $('#year_level').val();
                    
                    if (!student_id || !course || !year_level) {
                        e.preventDefault();
                        alert('Please fill in all student information');
                        return false;
                    }
                }
                
                return true;
            });
            
            // Auto-dismiss alerts after 5 seconds
            setTimeout(function() {
                $('.alert').alert('close');
            }, 5000);
        });
    </script>
</body>
</html>
