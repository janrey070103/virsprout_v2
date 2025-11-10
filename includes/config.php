<?php
// Configuration File
define('DB_HOST', 'localhost');
define('DB_NAME', 'virsprout_v2_db');
define('DB_USER', 'root');
define('DB_PASS', '');

define('SITE_URL', 'http://localhost/virsprout_v2');
define('SITE_NAME', 'Virsprout');

// Email Configuration
// To get Gmail App Password:
// 1. Go to: https://myaccount.google.com/apppasswords
// 2. Select 'Mail' and your device
// 3. Copy the 16-character password (no spaces)
// 4. Paste it below in SMTP_PASS
// IMPORTANT: Replace 'your-email@gmail.com' with your actual Gmail address below
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', getenv('SMTP_USER') ?: '');
define('SMTP_PASS', getenv('SMTP_PASS') ?: '');

// Google OAuth Configuration
define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: '');
define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '');
define('GOOGLE_REDIRECT_URI', SITE_URL . '/user/auth/google_callback.php');

// Other configurations
date_default_timezone_set('UTC');
?>
