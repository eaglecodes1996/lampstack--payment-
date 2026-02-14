<?php
/**
 * Admin Authentication Helper
 * 
 * Checks if user is logged in and has admin access
 * Redirects to login if not authenticated
 */

session_start();

// Check if user is logged in
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_username']) && $_SESSION['admin_logged_in'] === true;
}

// Require admin login - use this at the top of admin pages
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

// Get current admin user info
function getCurrentAdmin() {
    if (!isAdminLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['admin_id'],
        'username' => $_SESSION['admin_username'],
        'email' => $_SESSION['admin_email'] ?? '',
        'first_name' => $_SESSION['admin_first_name'] ?? '',
        'last_name' => $_SESSION['admin_last_name'] ?? '',
    ];
}

// Logout function
function adminLogout() {
    $_SESSION = array();
    
    // Destroy session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    session_destroy();
}
