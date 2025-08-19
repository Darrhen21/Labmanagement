<?php
// Include database connection
require_once 'config/database.php';

// Set page variable for sidebar and header
$page = 'admin_profile';

// TODO: Replace this with actual session-based authentication
// For now, we'll use a URL parameter or default to user ID 1
$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 1;

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_profile') {
    try {
        $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
        $stmt->execute([
            $_POST['full_name'],
            $_POST['email'],
            $user_id
        ]);
        $success_message = "Profile updated successfully!";
    } catch (PDOException $e) {
        $error_message = "Error updating profile: " . $e->getMessage();
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'change_password') {
    try {
        // Get current user data to verify current password
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $current_user = $stmt->fetch();
        
        if (password_verify($_POST['current_password'], $current_user['password'])) {
            if ($_POST['new_password'] === $_POST['confirm_password']) {
                $hashed_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $user_id]);
                $success_message = "Password changed successfully!";
            } else {
                $error_message = "New passwords do not match!";
            }
        } else {
            $error_message = "Current password is incorrect!";
        }
    } catch (PDOException $e) {
        $error_message = "Error changing password: " . $e->getMessage();
    }
}

// Fetch user data
try {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        die("User not found!");
    }
} catch (PDOException $e) {
    die("Error fetching user data: " . $e->getMessage());
}

// Get user statistics
try {
    // Count incidents reported by this user
    $stmt = $conn->prepare("SELECT COUNT(*) as incident_count FROM incidents WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $incident_count = $stmt->fetch()['incident_count'];
    
    // Count active sessions (if user is currently using a computer)
    $stmt = $conn->prepare("SELECT COUNT(*) as active_sessions FROM sessions WHERE user_id = ? AND status = 'active'");
    $stmt->execute([$user_id]);
    $active_sessions = $stmt->fetch()['active_sessions'];
    
    // Get recent incidents
    $stmt = $conn->prepare("SELECT * FROM incidents WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$user_id]);
    $recent_incidents = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $incident_count = 0;
    $active_sessions = 0;
    $recent_incidents = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Account - SmartLab Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body class="bg-gray-50">
    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <?php include 'admin-sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Header -->
            <?php include 'admin-header.php'; ?>
            
            <!-- Page Content -->
            <main class="flex-1 overflow-y-auto p-6">
                <div class="max-w-4xl mx-auto space-y-6">
                    <!-- Page Header -->
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                        <div>
                            <h2 class="text-2xl font-bold text-gray-800">Profile Account</h2>
                            <p class="mt-1 text-sm text-gray-500">Manage your personal information and account settings</p>
                        </div>
                        <div class="mt-4 md:mt-0">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                <i class="fas fa-circle text-green-500 mr-2 text-xs"></i>
                                <?php echo ucfirst($user['role']); ?> Account
                            </span>
                        </div>
                    </div>

                    <!-- Success/Error Messages -->
                    <?php if (isset($success_message)): ?>
                    <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                        <div class="flex items-center">
                            <i class="fas fa-check-circle text-green-500 mr-3"></i>
                            <span class="text-green-800"><?php echo $success_message; ?></span>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (isset($error_message)): ?>
                    <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-circle text-red-500 mr-3"></i>
                            <span class="text-red-800"><?php echo $error_message; ?></span>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Profile Overview Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-gray-500">Incidents Reported</p>
                                    <h3 class="text-2xl font-bold mt-1 text-gray-800"><?php echo $incident_count; ?></h3>
                                </div>
                                <div class="bg-blue-100 p-3 rounded-full">
                                    <i class="fas fa-exclamation-triangle text-blue-600"></i>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-gray-500">Active Sessions</p>
                                    <h3 class="text-2xl font-bold mt-1 text-gray-800"><?php echo $active_sessions; ?></h3>
                                </div>
                                <div class="bg-green-100 p-3 rounded-full">
                                    <i class="fas fa-desktop text-green-600"></i>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-gray-500">Member Since</p>
                                    <h3 class="text-lg font-bold mt-1 text-gray-800"><?php echo date('M Y', strtotime($user['created_at'])); ?></h3>
                                </div>
                                <div class="bg-purple-100 p-3 rounded-full">
                                    <i class="fas fa-calendar text-purple-600"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <!-- Profile Information -->
                        <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                            <div class="p-6 border-b border-gray-100">
                                <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                                    <i class="fas fa-user text-green-600"></i>
                                    Profile Information
                                </h3>
                                <p class="text-sm text-gray-500 mt-1">Update your personal information</p>
                            </div>
                            <form method="POST" class="p-6 space-y-4">
                                <input type="hidden" name="action" value="update_profile">
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Full Name</label>
                                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500" required>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500" required>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Role</label>
                                    <input type="text" value="<?php echo ucfirst($user['role']); ?>" 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50" readonly>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Account Created</label>
                                    <input type="text" value="<?php echo date('F j, Y \a\t g:i A', strtotime($user['created_at'])); ?>" 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50" readonly>
                                </div>
                                
                                <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white py-2 px-4 rounded-lg transition-colors duration-200 flex items-center justify-center gap-2">
                                    <i class="fas fa-save"></i>
                                    Update Profile
                                </button>
                            </form>
                        </div>

                        <!-- Change Password -->
                        <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                            <div class="p-6 border-b border-gray-100">
                                <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                                    <i class="fas fa-lock text-red-600"></i>
                                    Change Password
                                </h3>
                                <p class="text-sm text-gray-500 mt-1">Update your account password</p>
                            </div>
                            <form method="POST" class="p-6 space-y-4">
                                <input type="hidden" name="action" value="change_password">
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Current Password</label>
                                    <input type="password" name="current_password" 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500" required>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                                    <input type="password" name="new_password" 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500" required>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Confirm New Password</label>
                                    <input type="password" name="confirm_password" 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500" required>
                                </div>
                                
                                <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white py-2 px-4 rounded-lg transition-colors duration-200 flex items-center justify-center gap-2">
                                    <i class="fas fa-key"></i>
                                    Change Password
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <?php if (!empty($recent_incidents)): ?>
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                        <div class="p-6 border-b border-gray-100">
                            <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                                <i class="fas fa-history text-blue-600"></i>
                                Recent Incidents
                            </h3>
                            <p class="text-sm text-gray-500 mt-1">Your recently reported incidents</p>
                        </div>
                        <div class="p-6">
                            <div class="space-y-4">
                                <?php foreach ($recent_incidents as $incident): ?>
                                <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                                    <div class="flex items-center gap-3">
                                        <div class="w-2 h-2 rounded-full <?php 
                                            echo $incident['status'] == 'open' ? 'bg-red-500' : 
                                                ($incident['status'] == 'investigating' ? 'bg-yellow-500' : 'bg-green-500'); 
                                        ?>"></div>
                                        <div>
                                            <h4 class="font-medium text-gray-800"><?php echo htmlspecialchars($incident['title']); ?></h4>
                                            <p class="text-sm text-gray-500"><?php echo date('M j, Y', strtotime($incident['created_at'])); ?></p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-1 text-xs font-medium rounded-full <?php 
                                            echo $incident['priority'] == 'critical' ? 'bg-red-100 text-red-800' :
                                                ($incident['priority'] == 'high' ? 'bg-orange-100 text-orange-800' :
                                                ($incident['priority'] == 'medium' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800'));
                                        ?>">
                                            <?php echo ucfirst($incident['priority']); ?>
                                        </span>
                                        <span class="px-2 py-1 text-xs font-medium rounded-full <?php 
                                            echo $incident['status'] == 'open' ? 'bg-red-100 text-red-800' : 
                                                ($incident['status'] == 'investigating' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800'); 
                                        ?>">
                                            <?php echo ucfirst($incident['status']); ?>
                                        </span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="mt-4 text-center">
                                <a href="incidents.php" class="text-green-600 hover:text-green-700 font-medium text-sm">
                                    View All Incidents →
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <script>
    $(document).ready(function() {
        // Add form validation
        $('form').on('submit', function(e) {
            const form = $(this);
            const action = form.find('input[name="action"]').val();
            
            if (action === 'change_password') {
                const newPassword = form.find('input[name="new_password"]').val();
                const confirmPassword = form.find('input[name="confirm_password"]').val();
                
                if (newPassword !== confirmPassword) {
                    e.preventDefault();
                    alert('New passwords do not match!');
                    return false;
                }
                
                if (newPassword.length < 6) {
                    e.preventDefault();
                    alert('Password must be at least 6 characters long!');
                    return false;
                }
            }
        });
        
        // Add loading state to buttons
        $('button[type="submit"]').on('click', function() {
            const button = $(this);
            const originalText = button.html();
            button.html('<i class="fas fa-spinner fa-spin mr-2"></i>Processing...');
            button.prop('disabled', true);
            
            // Re-enable after form submission
            setTimeout(function() {
                button.html(originalText);
                button.prop('disabled', false);
            }, 3000);
        });
    });
    </script>
</body>
</html>
