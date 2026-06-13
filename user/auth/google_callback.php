<?php
// Google OAuth Callback Handler
require_once '../../includes/config.php';
require_once '../../includes/db.php';
require_once '../../includes/helpers.php';

session_start();

// Check if we have an authorization code
if (!isset($_GET['code'])) {
    $_SESSION['login_error'] = 'Google authentication failed. Please try again.';
    header('Location: login.php');
    exit();
}

$auth_code = $_GET['code'];

try {
    // Exchange authorization code for access token
    $token_url = 'https://oauth2.googleapis.com/token';
    $token_data = [
        'code' => $auth_code,
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'grant_type' => 'authorization_code'
    ];
    
    $ch = curl_init($token_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($token_data));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // For local development
    
    $token_response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code !== 200) {
        throw new Exception('Failed to obtain access token from Google');
    }
    
    $token_info = json_decode($token_response, true);
    
    if (!isset($token_info['access_token'])) {
        throw new Exception('Invalid token response from Google');
    }
    
    $access_token = $token_info['access_token'];
    
    // Get user information from Google
    $user_info_url = 'https://www.googleapis.com/oauth2/v2/userinfo';
    $ch = curl_init($user_info_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $access_token
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // For local development
    
    $user_info_response = curl_exec($ch);
    curl_close($ch);
    
    $google_user = json_decode($user_info_response, true);
    
    if (!isset($google_user['id']) || !isset($google_user['email'])) {
        throw new Exception('Failed to retrieve user information from Google');
    }
    
    $google_id = $google_user['id'];
    $email = $google_user['email'];
    $name = $google_user['name'] ?? $google_user['email'];
    $verified_email = $google_user['verified_email'] ?? false;
    
    // CRITICAL: Check if Google email is verified
    if (!$verified_email) {
        $_SESSION['login_error'] = 'Your Google account email is not verified. Please verify your email with Google first.';
        header('Location: login.php');
        exit();
    }
    
    // Check if this Google account is already linked to a user
    $stmt = $pdo->prepare("SELECT id, name, first_name, last_name, email, email_verified, archived FROM users WHERE google_id = ?");
    $stmt->execute([$google_id]);
    $existing_google_user = $stmt->fetch();
    
    if ($existing_google_user) {
        // Google account already exists in our database
        if ($existing_google_user['archived'] == 1) {
            $_SESSION['login_error'] = 'This account has been deactivated. Please contact support.';
            header('Location: login.php');
            exit();
        }
        
        // Check if user is verified in our system
        if ($existing_google_user['email_verified'] == 0) {
            $_SESSION['login_error'] = 'Your account is not verified. Please complete the email verification process first.';
            header('Location: login.php');
            exit();
        }
        
        // Log in existing verified user
        $_SESSION['user_id'] = $existing_google_user['id'];
        $_SESSION['user_email'] = $existing_google_user['email'];
        $_SESSION['user_name'] = $existing_google_user['name'];
        $_SESSION['user_first_name'] = $existing_google_user['first_name'] ?? '';
        $_SESSION['user_last_name'] = $existing_google_user['last_name'] ?? '';
        
        header('Location: ../home.php');
        exit();
    }
    
    // Check if email already exists (linked to password-based account)
    $stmt = $pdo->prepare("SELECT id, name, first_name, last_name, email_verified, google_id, archived FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $existing_email_user = $stmt->fetch();
    
    if ($existing_email_user) {
        // Email exists in our system
        if ($existing_email_user['google_id']) {
            // This should not happen (already checked above), but handle it
            $_SESSION['login_error'] = 'This Google account is already associated with another user account.';
            header('Location: login.php');
            exit();
        }
        
        // Check if the existing email-based account is verified
        if ($existing_email_user['email_verified'] == 0) {
            $_SESSION['login_error'] = 'Your account exists but is not verified. Please verify your email through the regular login process first.';
            header('Location: login.php');
            exit();
        }
        
        // Link Google account to existing verified email-based account
        $stmt = $pdo->prepare("UPDATE users SET google_id = ?, oauth_provider = 'google' WHERE id = ?");
        $stmt->execute([$google_id, $existing_email_user['id']]);
        
        if ($existing_email_user['archived'] == 1) {
            $_SESSION['login_error'] = 'This account has been deactivated. Please contact support.';
            header('Location: login.php');
            exit();
        }
        
        // Log in the user
        $_SESSION['user_id'] = $existing_email_user['id'];
        $_SESSION['user_email'] = $email;
        $_SESSION['user_name'] = $existing_email_user['name'];
        $_SESSION['user_first_name'] = $existing_email_user['first_name'] ?? '';
        $_SESSION['user_last_name'] = $existing_email_user['last_name'] ?? '';
        
        header('Location: ../home.php');
        exit();
    }
    
    // BLOCK: User does not exist in our system
    // Google OAuth can only be used to login to accounts that were first created via signup
    $_SESSION['login_error'] = 'No account found with this email. Please sign up first using the regular registration form before using Google login.';
    header('Location: login.php');
    exit();
    
} catch (Exception $e) {
    error_log("Google OAuth error: " . $e->getMessage());
    $_SESSION['login_error'] = 'An error occurred during Google authentication. Please try again.';
    header('Location: login.php');
    exit();
}
?>
