<?php
// Start session for user authentication
session_start();

// Include database connection
require_once 'config/database.php';

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userRole = isset($_SESSION['role']) ? $_SESSION['role'] : '';

// Determine which page to display
$page = isset($_GET['page']) ? $_GET['page'] : 'home';

// If not logged in and trying to access protected pages, redirect to login
if (!$isLoggedIn && !in_array($page, ['home', 'login', 'head_admin_login', 'about'])) {
    header('Location: index.php?page=login');
    exit;
}

// If logged in and trying to access login page, redirect to dashboard
if ($isLoggedIn && $page == 'login') {
    header('Location: index.php?page=' . ($userRole == 'admin' ? 'admin_dashboard' : 'student_dashboard'));
    exit;
}

// Include header with the new design
include_once 'includes/header.php';

// Load the appropriate page
switch ($page) {
    case 'home':
        include 'pages/home.php';
        break;
    case 'login':
        include 'pages/login.php';
        break;
    case 'about':
        include 'pages/about.php';
        break;
    case 'admin_dashboard':
        if ($userRole == 'admin') {
            include 'pages/admin/dashboard.php';
        } else {
            include 'pages/error.php';
        }
        break;
    case 'admin_monitoring':
        if ($userRole == 'admin') {
            include 'pages/admin/monitoring.php';
        } else {
            include 'pages/error.php';
        }
        break;
    case 'admin_incidents':
        if ($userRole == 'admin') {
            include 'pages/admin/incidents.php';
        } else {
            include 'pages/error.php';
        }
        break;
    case 'admin_users':
        if ($userRole == 'admin') {
            include 'pages/admin/users.php';
        } else {
            include 'pages/error.php';
        }
        break;
    case 'admin_reports':
        if ($userRole == 'admin') {
            include 'pages/admin/reports.php';
        } else {
            include 'pages/error.php';
        }
        break;
    case 'admin_settings':
        if ($userRole == 'admin') {
            include 'pages/admin/settings.php';
        } else {
            include 'pages/error.php';
        }
        break;
    case 'student_dashboard':
        if ($userRole == 'student') {
            include 'pages/student/dashboard.php';
        } else {
            include 'pages/error.php';
        }
        break;
    case 'head_admin_login':
        include 'pages/head_admin_login.php';
        break;
    case 'logout':
        // Destroy session and redirect to login
        session_destroy();
        header('Location: index.php?page=login');
        exit;
        break;
    default:
        include 'pages/error.php';
        break;
}

// Include footer
include_once 'includes/footer.php';
?>
