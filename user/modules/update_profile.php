<?php
// Update Profile Handler
require_once '../../includes/config.php';
require_once '../../includes/db.php';
require_once '../../includes/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../profile.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$first_name = sanitizeInput($_POST['first_name'] ?? '');
$last_name = sanitizeInput($_POST['last_name'] ?? '');
$phone = sanitizeInput($_POST['phone'] ?? '');
$facebook_link = sanitizeInput($_POST['facebook_link'] ?? '');
$address_detail = sanitizeInput($_POST['address_detail'] ?? '');

// Build full name from first_name and last_name for backward compatibility
$name = trim($first_name . ' ' . $last_name);

// Password change fields (optional)
$current_password = $_POST['current_password'] ?? '';
$new_password = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

// Validation
if (empty($first_name) || empty($last_name)) {
    $_SESSION['profile_error'] = 'First name and last name are required.';
    header('Location: ../profile.php');
    exit();
}

// Password change validation (only if user is trying to change password)
if (!empty($current_password) || !empty($new_password) || !empty($confirm_password)) {
    // If any password field is filled, all must be filled
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $_SESSION['profile_error'] = 'All password fields are required to change password.';
        header('Location: ../profile.php');
        exit();
    }
    
    // Check password length
    if (strlen($new_password) < 8) {
        $_SESSION['profile_error'] = 'New password must be at least 8 characters long.';
        header('Location: ../profile.php');
        exit();
    }
    
    // Check if new passwords match
    if ($new_password !== $confirm_password) {
        $_SESSION['profile_error'] = 'New passwords do not match.';
        header('Location: ../profile.php');
        exit();
    }
    
    // Check if new password is same as current
    if ($current_password === $new_password) {
        $_SESSION['profile_error'] = 'New password must be different from current password.';
        header('Location: ../profile.php');
        exit();
    }
}

try {
    $pdo->beginTransaction();
    
    // If password change is requested, verify current password first
    $password_changed = false;
    if (!empty($current_password)) {
        // Fetch current password hash from database
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if (!$user) {
            throw new Exception('User not found.');
        }
        
        // Verify current password
        if (!password_verify($current_password, $user['password'])) {
            throw new Exception('Current password is incorrect.');
        }
        
        $password_changed = true;
    }
    
    // Handle profile image upload
    $profile_img = null;
    if (isset($_FILES['profile_img']) && $_FILES['profile_img']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../../uploads/profiles/';
        
        // Create directory if it doesn't exist
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file = $_FILES['profile_img'];
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
        
        // Validate file type
        if (!in_array($file_ext, $allowed_ext)) {
            throw new Exception('Invalid file type. Only JPG, PNG, and GIF are allowed.');
        }
        
        // Validate file size (5MB max)
        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception('File size must not exceed 5MB.');
        }
        
        // Generate unique filename
        $new_filename = 'profile_' . $user_id . '_' . time() . '.' . $file_ext;
        $upload_path = $upload_dir . $new_filename;
        
        // Delete old profile image if exists
        $stmt = $pdo->prepare("SELECT profile_img FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $old_img = $stmt->fetchColumn();
        
        if ($old_img && file_exists($upload_dir . $old_img)) {
            unlink($upload_dir . $old_img);
        }
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
            throw new Exception('Failed to upload image.');
        }
        
        $profile_img = $new_filename;
    }
    
    // Update user data (including first_name and last_name for new structure)
    if ($profile_img) {
        $stmt = $pdo->prepare(
            "UPDATE users SET name = ?, first_name = ?, last_name = ?, phone = ?, facebook_link = ?, address_detail = ?, profile_img = ? WHERE id = ?"
        );
        $stmt->execute([$name, $first_name, $last_name, $phone, $facebook_link, $address_detail, $profile_img, $user_id]);
    } else {
        $stmt = $pdo->prepare(
            "UPDATE users SET name = ?, first_name = ?, last_name = ?, phone = ?, facebook_link = ?, address_detail = ? WHERE id = ?"
        );
        $stmt->execute([$name, $first_name, $last_name, $phone, $facebook_link, $address_detail, $user_id]);
    }
    
    // Update session name variables
    $_SESSION['user_name'] = $name;
    $_SESSION['user_first_name'] = $first_name;
    $_SESSION['user_last_name'] = $last_name;
    
    // Update password if requested
    if ($password_changed) {
        $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$new_password_hash, $user_id]);
        error_log("Password changed successfully for user ID: $user_id");
    }
    
    $pdo->commit();
    
    if ($password_changed) {
        $_SESSION['profile_success'] = 'Profile and password updated successfully!';
    } else {
        $_SESSION['profile_success'] = 'Profile updated successfully!';
    }
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Profile update error: " . $e->getMessage());
    $_SESSION['profile_error'] = $e->getMessage();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Profile update error: " . $e->getMessage());
    $_SESSION['profile_error'] = 'An error occurred while updating your profile.';
}

header('Location: ../profile.php');
exit();
?>
