<?php
// This file helps debug file paths and server configuration
// Place it in the root directory of your project

echo "<h1>PHP Debug Information</h1>";

echo "<h2>Server Information</h2>";
echo "<pre>";
echo "PHP Version: " . phpversion() . "\n";
echo "Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "\n";
echo "Script Filename: " . $_SERVER['SCRIPT_FILENAME'] . "\n";
echo "Request URI: " . $_SERVER['REQUEST_URI'] . "\n";
echo "</pre>";

echo "<h2>File System Check</h2>";
echo "<pre>";
$files_to_check = [
    'index.php',
    'pages/admin/index.php',
    'pages/admin/monitoring.php',
    'config/database.php',
    'includes/header.php',
    'includes/footer.php',
    'includes/admin-sidebar.php',
    '.htaccess'
];

foreach ($files_to_check as $file) {
    echo $file . ": " . (file_exists($file) ? "EXISTS" : "MISSING") . "\n";
}
echo "</pre>";

echo "<h2>Directory Structure</h2>";
echo "<pre>";
function list_directory($dir, $indent = 0) {
    $files = scandir($dir);
    foreach ($files as $file) {
        if ($file != '.' && $file != '..') {
            echo str_repeat('  ', $indent) . $file . (is_dir($dir . '/' . $file) ? '/' : '') . "\n";
            if (is_dir($dir . '/' . $file)) {
                list_directory($dir . '/' . $file, $indent + 1);
            }
        }
    }
}

list_directory('.');
echo "</pre>";

echo "<h2>Database Connection Test</h2>";
echo "<pre>";
require_once 'config/database.php';
if ($conn) {
    echo "Database connection: SUCCESS\n";
    
    // Test query
    try {
        $stmt = $conn->query("SELECT 1");
        echo "Test query: SUCCESS\n";
    } catch (PDOException $e) {
        echo "Test query: FAILED - " . $e->getMessage() . "\n";
    }
} else {
    echo "Database connection: FAILED\n";
}
echo "</pre>";

echo "<h2>Apache Modules</h2>";
echo "<pre>";
if (function_exists('apache_get_modules')) {
    $modules = apache_get_modules();
    echo "mod_rewrite: " . (in_array('mod_rewrite', $modules) ? "ENABLED" : "DISABLED") . "\n";
} else {
    echo "Unable to check Apache modules\n";
}
echo "</pre>";

echo "<h2>PHP Error Log</h2>";
echo "<pre>";
echo "Error log path: " . ini_get('error_log') . "\n";
echo "</pre>";
?>
