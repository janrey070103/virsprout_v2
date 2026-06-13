<?php
/**
 * Admin Authentication Helper
 * Include this file at the top of admin pages to ensure only authenticated admins can access
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is authenticated as admin
 * Redirects to login if not authenticated
 */
function requireAdminAuth() {
    // Must have admin_id (admins table has separate IDs from users table)
    if (!isset($_SESSION['admin_id'])) {
        header('Location: ' . SITE_URL . '/admin/auth/login.php');
        exit();
    }
}

/**
 * Check if user is authenticated as admin (returns boolean)
 * @return bool
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

/**
 * Get current admin's ID
 * @return int|null
 */
function getAdminId() {
    return $_SESSION['admin_id'] ?? null;
}

/**
 * Get current admin's email
 * @return string|null
 */
function getAdminEmail() {
    return $_SESSION['admin_email'] ?? null;
}

/**
 * Get current admin's name
 * @return string|null
 */
function getAdminName() {
    return $_SESSION['admin_name'] ?? $_SESSION['admin_username'] ?? null;
}

/**
 * Get current admin's role
 * @return string|null
 */
function getAdminRole() {
    return $_SESSION['admin_role'] ?? null;
}

/**
 * Check if current admin is super admin
 * @return bool
 */
function isSuperAdmin() {
    return ($_SESSION['admin_role'] ?? 'staff') === 'super_admin';
}

/**
 * Require super admin privileges
 * Redirects if not super admin
 */
function requireSuperAdmin() {
    if (!isSuperAdmin()) {
        header('Location: ' . SITE_URL . '/admin/index.php');
        exit();
    }
}

/**
 * Log admin activity for audit trail
 * @param PDO $pdo Database connection
 * @param string $action Action performed
 * @param string $details Additional details
 */
function logAdminActivity($pdo, $action, $details = '') {
    try {
        $admin_id = getAdminId();
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $stmt = $pdo->prepare(
            "INSERT INTO audit_logs (user_id, user_type, action, details, ip_address, user_agent, created_at) 
             VALUES (?, 'admin', ?, ?, ?, ?, NOW())"
        );
        $stmt->execute([$admin_id, $action, $details, $ip_address, $user_agent]);
    } catch (PDOException $e) {
        error_log("Audit log error: " . $e->getMessage());
    }
}

/**
 * Validate admin session
 * Checks if session is still valid and admin exists
 * @param PDO $pdo Database connection
 * @return bool
 */
function validateAdminSession($pdo) {
    if (!isAdminLoggedIn()) {
        return false;
    }
    
    try {
        $stmt = $pdo->prepare(
            "SELECT id, archived FROM admin_users WHERE id = ?"
        );
        $stmt->execute([getAdminId()]);
        $admin = $stmt->fetch();
        
        if (!$admin || $admin['archived'] == 1) {
            // Admin doesn't exist or is archived - destroy session
            session_destroy();
            return false;
        }
        
        return true;
    } catch (PDOException $e) {
        error_log("Session validation error: " . $e->getMessage());
        return false;
    }
}

// Automatically check authentication when this file is included
// To use: require_once '../includes/admin_auth.php';
// This will redirect to login if not authenticated
requireAdminAuth();
?>
