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
$name = sanitizeInput($_POST['name'] ?? '');
$address_detail = sanitizeInput($_POST['address_detail'] ?? '');

// Validation
if (empty($name)) {
    $_SESSION['profile_error'] = 'Name is required.';
    header('Location: ../profile.php');
    exit();
}

try {
    $pdo->beginTransaction();
    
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
    
    // Update user data
    if ($profile_img) {
        $stmt = $pdo->prepare(
            "UPDATE users SET name = ?, address_detail = ?, profile_img = ? WHERE id = ?"
        );
        $stmt->execute([$name, $address_detail, $profile_img, $user_id]);
    } else {
        $stmt = $pdo->prepare(
            "UPDATE users SET name = ?, address_detail = ? WHERE id = ?"
        );
        $stmt->execute([$name, $address_detail, $user_id]);
    }
    
    // Update session name
    $_SESSION['user_name'] = $name;
    
    $pdo->commit();
    
    $_SESSION['profile_success'] = 'Profile updated successfully!';
    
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
