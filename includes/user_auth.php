<?php
/**
 * User Authentication Helper
 * Include this file at the top of user pages to ensure only authenticated regular users can access
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is authenticated as regular user
 * Redirects to login if not authenticated
 * Note: Admins are in separate admin_users table, so only regular users have user_id
 */
function requireUserAuth() {
    // Check if user_id is set (users table only contains regular users now)
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . SITE_URL . '/user/auth/login.php');
        exit();
    }
    
    // If admin_id is set, redirect to admin panel
    if (isset($_SESSION['admin_id'])) {
        header('Location: ' . SITE_URL . '/admin/index.php');
        exit();
    }
}

/**
 * Check if regular user is logged in (returns boolean)
 * @return bool
 */
function isUserLoggedIn() {
    return isset($_SESSION['user_id']) && !isset($_SESSION['admin_id']);
}

/**
 * Get current user's ID
 * @return int|null
 */
function getUserId() {
    return isUserLoggedIn() ? $_SESSION['user_id'] : null;
}

/**
 * Get current user's email
 * @return string|null
 */
function getUserEmail() {
    return isUserLoggedIn() ? ($_SESSION['user_email'] ?? null) : null;
}

/**
 * Get current user's name
 * @return string|null
 */
function getUserName() {
    return isUserLoggedIn() ? ($_SESSION['user_name'] ?? null) : null;
}

/**
 * Get current user's first name
 * @return string|null
 */
function getUserFirstName() {
    return isUserLoggedIn() ? ($_SESSION['user_first_name'] ?? null) : null;
}

/**
 * Get current user's last name
 * @return string|null
 */
function getUserLastName() {
    return isUserLoggedIn() ? ($_SESSION['user_last_name'] ?? null) : null;
}

/**
 * Parse a full name into first name and last name
 * @param string $fullName
 * @return array ['first_name' => string, 'last_name' => string]
 */
function parseFullName($fullName) {
    $parts = explode(' ', trim($fullName), 2);
    return [
        'first_name' => $parts[0] ?? '',
        'last_name' => $parts[1] ?? ''
    ];
}

/**
 * Build full name from first and last name
 * @param string $firstName
 * @param string $lastName
 * @return string
 */
function buildFullName($firstName, $lastName) {
    return trim($firstName . ' ' . $lastName);
}

/**
 * Validate user session
 * Checks if session is still valid and user exists
 * @param PDO $pdo Database connection
 * @return bool
 */
function validateUserSession($pdo) {
    if (!isUserLoggedIn()) {
        return false;
    }
    
    try {
        // Query users table (no role column anymore)
        $stmt = $pdo->prepare(
            "SELECT id, archived FROM users WHERE id = ?"
        );
        $stmt->execute([getUserId()]);
        $user = $stmt->fetch();
        
        if (!$user || $user['archived'] == 1) {
            // User doesn't exist or is archived - destroy session
            session_destroy();
            return false;
        }
        
        return true;
    } catch (PDOException $e) {
        error_log("User session validation error: " . $e->getMessage());
        return false;
    }
}

// Automatically check authentication when this file is included
// To use: require_once '../includes/user_auth.php';
// This will redirect to login if not authenticated or redirect admins to admin panel
requireUserAuth();
?>
