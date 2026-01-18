<?php
/**
 * Main Application Entry Point
 * Routes requests to appropriate pages/controllers
 */

session_start();

// Include required files
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/AssessmentTest.php';

// Initialize authentication
$auth = new Auth();

// Check requested page
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Check if user is authenticated for protected pages
$public_pages = ['login', 'register'];

if (!$auth->isAuthenticated() && !in_array($page, $public_pages)) {
    header('Location: ?page=login');
    exit;
}

// Route to appropriate page
$page_file = __DIR__ . '/pages/' . $page . '.php';

if (file_exists($page_file)) {
    include $page_file;
} else {
    // Default to dashboard if page not found
    include __DIR__ . '/pages/dashboard.php';
}

?>
