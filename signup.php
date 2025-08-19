<?php
// Start session for user authentication
session_start();

// Include database connection
require_once 'config/database.php';

// Set variables to hide navbar and footer
$hideNavbar = true;
$hideFooter = true;

// Initialize variables
$error = "";
$success = "";

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $username = sanitize($_POST['username']);
    $password = sanitize($_POST['password']);
    $confirm_password = sanitize($_POST['confirm_password']);
    $full_name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $role = isset($_POST['role']) ? sanitize($_POST['role']) : ''; // Get role from form with null check
    
    // Validate form data
    if (empty($username) || empty($password) || empty($confirm_password) || empty($full_name) || empty($email) || empty($role)) {
        $error = "All fields are required";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } else {
        // Check if username already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = :username");
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $error = "Username already exists";
        } else {
            // Check if email already exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = :email");
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $error = "Email already exists";
            } else {
                // Hash the password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                try {
                    // Begin transaction
                    $conn->beginTransaction();
                    
                    // Debug - print the role value
                    error_log("Role selected: " . $role);
                    
                    // Explicitly list all columns including role
                    $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, email, role, created_at, updated_at) 
                                           VALUES (:username, :password, :full_name, :email, :role, NOW(), NOW())");
                    $stmt->bindParam(':username', $username);
                    $stmt->bindParam(':password', $hashed_password);
                    $stmt->bindParam(':full_name', $full_name);
                    $stmt->bindParam(':email', $email);
                    $stmt->bindParam(':role', $role);
                    
                    $result = $stmt->execute();
                    
                    if ($result) {
                        // Get the last inserted ID
                        $lastId = $conn->lastInsertId();
                        
                        // Verify the role was inserted correctly
                        $verifyStmt = $conn->prepare("SELECT role FROM users WHERE id = :id");
                        $verifyStmt->bindParam(':id', $lastId);
                        $verifyStmt->execute();
                        $userData = $verifyStmt->fetch(PDO::FETCH_ASSOC);
                        
                        $conn->commit();
                        
                        $success = "Account created successfully with role: " . $role . ". You can now <a href='index.php?page=login' class='text-green-700 hover:underline'>login</a>.";
                        $success .= "<br><small>Debug: Role in database: " . ($userData['role'] ?? 'NULL') . "</small>";
                    } else {
                        $conn->rollBack();
                        $error = "Error creating account. Please try again.";
                    }
                } catch (PDOException $e) {
                    $conn->rollBack();
                    $error = "Database error: " . $e->getMessage();
                    error_log("Database error in signup: " . $e->getMessage());
                }
            }
        }
    }
}

// Function to sanitize input data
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
    <title>User Signup - SmartLab</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #10b981;
            --primary-dark: #059669;
            --secondary-color: #1f2937;
        }
        
        body {
            background-color: #f3f4f6;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .min-h-screen {
            min-height: 100vh;
        }
        
        .text-green-700 {
            color: var(--primary-color);
        }
        
        .bg-green-600 {
            background-color: var(--primary-color);
        }
        
        .hover\:bg-green-700:hover {
            background-color: var(--primary-dark);
        }
        
        .rounded-md {
            border-radius: 0.375rem;
        }
        
        .shadow-md {
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(16, 185, 129, 0.25);
        }
    </style>
</head>
<body>
    <div class="min-h-screen d-flex align-items-center justify-content-center p-4">
        <div class="w-100" style="max-width: 500px;">
            <div class="text-center mb-4">
                <a href="index.php" class="d-inline-flex align-items-center gap-2 text-decoration-none">
                    <i class="fas fa-laptop-code fs-3 text-green-700"></i>
                    <span class="fs-3 fw-bold text-green-700">SmartLab</span>
                </a>
                <h1 class="fs-3 fw-bold mt-3">User Registration</h1>
                <p class="text-muted">Create an account for the laboratory system</p>
            </div>

            <?php if (!empty($error)): ?>
            <div class="alert alert-danger mb-4">
                <strong>Error:</strong> <?php echo $error; ?>
            </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
            <div class="alert alert-success mb-4">
                <?php echo $success; ?>
            </div>
            <?php else: ?>
            <div class="bg-white rounded-md shadow-md overflow-hidden">
                <div class="p-4">
                    <h2 class="fs-4 fw-bold mb-3">User Signup</h2>
                    <p class="text-muted mb-4">Fill in the details to create an account</p>
                    
                    <form method="POST" action="" id="signupForm">
                        <div class="mb-3">
                            <label for="username" class="form-label fw-medium">Username</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-user text-muted"></i>
                                </span>
                                <input type="text" id="username" name="username" placeholder="Enter username" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="full_name" class="form-label fw-medium">Full Name</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-id-card text-muted"></i>
                                </span>
                                <input type="text" id="full_name" name="full_name" placeholder="Enter your full name" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label fw-medium">Email</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-envelope text-muted"></i>
                                </span>
                                <input type="email" id="email" name="email" placeholder="Enter your email" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="role" class="form-label fw-medium">Role</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-user-tag text-muted"></i>
                                </span>
                                <select id="role" name="role" class="form-select" required>
                                    <option value="">Select a role</option>
                                    <option value="headadmin">Head Admin</option>
                                    <option value="admin">Admin</option>
                                    <option value="staff">Staff</option>
                                    <option value="student">Student</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label fw-medium">Password</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-lock text-muted"></i>
                                </span>
                                <input type="password" id="password" name="password" placeholder="Enter password (min. 8 characters)" class="form-control" required>
                            </div>
                            <div id="passwordStrength" class="mt-1"></div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="confirm_password" class="form-label fw-medium">Confirm Password</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-lock text-muted"></i>
                                </span>
                                <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" class="form-control" required>
                            </div>
                            <div id="passwordMatch" class="mt-1"></div>
                        </div>
                        
                        <button type="submit" class="btn bg-green-600 hover:bg-green-700 text-white w-100 py-2">Create Account</button>
                    </form>
                </div>
            </div>
            <?php endif; ?>

            <div class="text-center mt-4">
                <p class="text-muted small">
                    Already have an account? <a href="head_admin_login.php" class="text-green-700 text-decoration-none">Sign in</a>
                </p>
                <p class="text-muted small mt-2">© 2023 Universidad de Manila - SmartLab</p>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script>
        $(document).ready(function() {
            // Password strength checker
            $('#password').keyup(function() {
                var password = $(this).val();
                var strength = 0;
                
                if (password.length < 8) {
                    $('#passwordStrength').html('<span class="text-danger">Password must be at least 8 characters</span>');
                    return;
                }
                
                if (password.match(/[a-z]+/)) {
                    strength += 1;
                }
                if (password.match(/[A-Z]+/)) {
                    strength += 1;
                }
                if (password.match(/[0-9]+/)) {
                    strength += 1;
                }
                if (password.match(/[^a-zA-Z0-9]+/)) {
                    strength += 1;
                }
                
                switch (strength) {
                    case 1:
                        $('#passwordStrength').html('<span class="text-danger">Weak password</span>');
                        break;
                    case 2:
                        $('#passwordStrength').html('<span class="text-warning">Medium password</span>');
                        break;
                    case 3:
                        $('#passwordStrength').html('<span class="text-info">Good password</span>');
                        break;
                    case 4:
                        $('#passwordStrength').html('<span class="text-success">Strong password</span>');
                        break;
                }
            });
            
            // Password match checker
            $('#confirm_password').keyup(function() {
                var password = $('#password').val();
                var confirmPassword = $(this).val();
                
                if (password === confirmPassword) {
                    $('#passwordMatch').html('<span class="text-success">Passwords match</span>');
                } else {
                    $('#passwordMatch').html('<span class="text-danger">Passwords do not match</span>');
                }
            });
            
            // Form validation
            $('#signupForm').submit(function(e) {
                var password = $('#password').val();
                var confirmPassword = $('#confirm_password').val();
                var role = $('#role').val();
                
                if (password.length < 8) {
                    e.preventDefault();
                    alert('Password must be at least 8 characters long');
                    return false;
                }
                
                if (password !== confirmPassword) {
                    e.preventDefault();
                    alert('Passwords do not match');
                    return false;
                }
                
                if (!role) {
                    e.preventDefault();
                    alert('Please select a role');
                    return false;
                }
                
                // Log the role value to console for debugging
                console.log("Selected role:", role);
                
                return true;
            });
        });
    </script>
</body>
</html>