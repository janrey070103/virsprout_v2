<?php
// Gmail Client for sending emails
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendEmail($to, $subject, $body, $altBody = '') {
    // Check if SMTP is properly configured
    if (SMTP_USER === 'your-email@gmail.com' || SMTP_PASS === 'your-password' || SMTP_PASS === 'your-app-password') {
        error_log("Email not sent - SMTP not configured. Would send to: $to");
        return true; // Return true in development mode
    }
    
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USER;
        $mail->Password = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;
        
        // Enable verbose debug output for troubleshooting
        $mail->SMTPDebug = 0; // Set to 2 for detailed debugging
        $mail->Debugoutput = function($str, $level) {
            error_log("SMTP Debug level $level: $str");
        };
        
        // Set timeout to prevent hanging
        $mail->Timeout = 30;
        
        // Recipients
        $mail->setFrom(SMTP_USER, SITE_NAME);
        $mail->addAddress($to);
        
        // Content
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->AltBody = $altBody ?: strip_tags($body);
        
        $mail->send();
        error_log("Email sent successfully to: $to");
        return true;
    } catch (Exception $e) {
        error_log("Email sending failed to $to: {$mail->ErrorInfo}");
        error_log("Exception: " . $e->getMessage());
        return false;
    }
}

function sendOTPEmail($to, $name, $otp) {
    // Check if SMTP is properly configured
    if (SMTP_USER === 'your-email@gmail.com' || SMTP_PASS === 'your-password' || SMTP_PASS === 'your-app-password') {
        // Development mode: Log to error log only (DO NOT save OTP to file for security)
        error_log("[DEV MODE] OTP email would be sent to: $to (OTP not logged for security)");
        return true;
    }
    
    // Production mode: Send actual email
    error_log("Attempting to send OTP email to: $to");
    
    $subject = "Welcome to " . SITE_NAME . " - Verify Your Email";
    
    $body = "
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #1f2937; background-color: #f3f4f6; }
            .email-wrapper { background-color: #f3f4f6; padding: 40px 20px; }
            .email-container { max-width: 600px; margin: 0 auto; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
            .header { background: linear-gradient(135deg, #3B82F6 0%, #2563EB 100%); color: white; padding: 40px 30px; text-align: center; }
            .logo { font-size: 48px; margin-bottom: 10px; }
            .header h1 { font-size: 28px; font-weight: 700; margin-bottom: 8px; }
            .header p { font-size: 16px; opacity: 0.95; }
            .content { padding: 40px 30px; background: #ffffff; }
            .greeting { font-size: 20px; font-weight: 600; color: #1f2937; margin-bottom: 16px; }
            .message { font-size: 15px; color: #4b5563; line-height: 1.8; margin-bottom: 24px; }
            .otp-section { background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); border: 3px solid #f59e0b; padding: 30px; text-align: center; margin: 30px 0; border-radius: 10px; }
            .otp-label { font-size: 14px; color: #92400e; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 12px; }
            .otp-code { font-size: 42px; font-weight: 900; color: #3B82F6; letter-spacing: 8px; font-family: 'Courier New', monospace; margin: 16px 0; text-shadow: 2px 2px 4px rgba(0,0,0,0.1); }
            .otp-validity { font-size: 13px; color: #92400e; margin-top: 12px; }
            .warning-box { background: #fee2e2; border-left: 4px solid #ef4444; padding: 16px; margin: 24px 0; border-radius: 6px; }
            .warning-box strong { color: #991b1b; }
            .warning-box p { font-size: 14px; color: #7f1d1d; margin: 4px 0; }
            .info-box { background: #dbeafe; border-left: 4px solid #3b82f6; padding: 16px; margin: 24px 0; border-radius: 6px; }
            .info-box p { font-size: 14px; color: #1e40af; margin: 4px 0; }
            .footer { background: #f9fafb; padding: 30px; text-align: center; border-top: 1px solid #e5e7eb; }
            .footer-brand { font-size: 18px; font-weight: 700; color: #3B82F6; margin-bottom: 8px; }
            .footer-tagline { font-size: 13px; color: #6b7280; margin-bottom: 16px; }
            .footer-links { margin: 16px 0; }
            .footer-links a { color: #3b82f6; text-decoration: none; margin: 0 10px; font-size: 13px; }
            .footer-copyright { font-size: 12px; color: #9ca3af; margin-top: 16px; }
            .social-icons { margin: 16px 0; }
            .social-icons a { display: inline-block; margin: 0 8px; color: #6b7280; font-size: 20px; }
        </style>
    </head>
    <body>
        <div class='email-wrapper'>
            <div class='email-container'>
                <!-- Header -->
                <div class='header'>
                    <div class='logo'>🌱</div>
                    <h1>Welcome to " . SITE_NAME . "!</h1>
                    <p>You're one step away from making a difference</p>
                </div>
                
                <!-- Main Content -->
                <div class='content'>
                    <p class='greeting'>Hello " . htmlspecialchars($name) . "! 👋</p>
                    
                    <p class='message'>
                        Thank you for joining <strong>" . SITE_NAME . "</strong>, a community dedicated to making a positive impact through donations and volunteering. We're excited to have you on board!
                    </p>
                    
                    <p class='message'>
                        To complete your registration and activate your account, please verify your email address by entering the One-Time Password (OTP) code below:
                    </p>
                    
                    <!-- OTP Section -->
                    <div class='otp-section'>
                        <div class='otp-label'>Your Verification Code</div>
                        <div class='otp-code'>" . $otp . "</div>
                        <div class='otp-validity'>⏱️ Valid for 10 minutes only</div>
                    </div>
                    
                    <!-- Security Warning -->
                    <div class='warning-box'>
                        <strong>⚠️ Important Security Notice:</strong>
                        <p>• Never share this code with anyone, including " . SITE_NAME . " staff</p>
                        <p>• This code will expire in 10 minutes</p>
                        <p>• If you didn't request this code, please ignore this email</p>
                    </div>
                    
                    <!-- Info Box -->
                    <div class='info-box'>
                        <p>💡 <strong>What's Next?</strong></p>
                        <p>After verification, you'll have access to:</p>
                        <p>✓ Browse and join volunteer events</p>
                        <p>✓ Make secure donations to causes you care about</p>
                        <p>✓ Track your impact and contributions</p>
                        <p>✓ Connect with a community of changemakers</p>
                    </div>
                    
                    <p class='message'>
                        Need help? Feel free to reach out to our support team at any time.
                    </p>
                </div>
                
                <!-- Footer -->
                <div class='footer'>
                    <div class='footer-brand'>🌱 " . SITE_NAME . "</div>
                    <div class='footer-tagline'>Making a difference through donations and volunteering</div>
                    
                    <div class='footer-links'>
                        <a href='#'>About Us</a> • 
                        <a href='#'>Contact</a> • 
                        <a href='#'>Privacy Policy</a> • 
                        <a href='#'>Terms of Service</a>
                    </div>
                    
                    <div class='footer-copyright'>
                        © " . date('Y') . " " . SITE_NAME . ". All rights reserved.
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $altBody = "\n" . 
    "=================================================================\n" .
    "  WELCOME TO " . strtoupper(SITE_NAME) . "!\n" .
    "=================================================================\n\n" .
    "Hello $name!\n\n" .
    "Thank you for joining " . SITE_NAME . ", a community dedicated to\n" .
    "making a positive impact through donations and volunteering.\n\n" .
    "To complete your registration, please verify your email address\n" .
    "by entering the One-Time Password (OTP) code below:\n\n" .
    "---------------------------------------------------------------\n" .
    "  YOUR VERIFICATION CODE: $otp\n" .
    "  Valid for: 10 minutes\n" .
    "---------------------------------------------------------------\n\n" .
    "IMPORTANT SECURITY NOTICE:\n" .
    "- Never share this code with anyone\n" .
    "- This code will expire in 10 minutes\n" .
    "- If you didn't request this code, please ignore this email\n\n" .
    "WHAT'S NEXT?\n" .
    "After verification, you'll have access to:\n" .
    "✓ Browse and join volunteer events\n" .
    "✓ Make secure donations to causes you care about\n" .
    "✓ Track your impact and contributions\n" .
    "✓ Connect with a community of changemakers\n\n" .
    "Need help? Contact our support team.\n\n" .
    "=================================================================\n" .
    "© " . date('Y') . " " . SITE_NAME . ". All rights reserved.\n" .
    "Making a difference through donations and volunteering.\n" .
    "=================================================================\n";
    
    return sendEmail($to, $subject, $body, $altBody);
}

function sendPasswordResetOTP($to, $name, $otp) {
    // Check if SMTP is properly configured
    if (SMTP_USER === 'your-email@gmail.com' || SMTP_PASS === 'your-password' || SMTP_PASS === 'your-app-password') {
        // Development mode: Log to error log only (DO NOT save OTP to file for security)
        error_log("[DEV MODE] Password reset OTP email would be sent to: $to (OTP not logged for security)");
        return true;
    }
    
    // Production mode: Send actual email
    error_log("Attempting to send password reset OTP email to: $to");
    
    $subject = "Password Reset Request - " . SITE_NAME;
    
    $body = "
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #1f2937; background-color: #f3f4f6; }
            .email-wrapper { background-color: #f3f4f6; padding: 40px 20px; }
            .email-container { max-width: 600px; margin: 0 auto; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
            .header { background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; padding: 40px 30px; text-align: center; }
            .logo { font-size: 48px; margin-bottom: 10px; }
            .header h1 { font-size: 28px; font-weight: 700; margin-bottom: 8px; }
            .header p { font-size: 16px; opacity: 0.95; }
            .content { padding: 40px 30px; background: #ffffff; }
            .greeting { font-size: 20px; font-weight: 600; color: #1f2937; margin-bottom: 16px; }
            .message { font-size: 15px; color: #4b5563; line-height: 1.8; margin-bottom: 24px; }
            .otp-section { background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); border: 3px solid #10b981; padding: 30px; text-align: center; margin: 30px 0; border-radius: 10px; }
            .otp-label { font-size: 14px; color: #064e3b; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 12px; }
            .otp-code { font-size: 42px; font-weight: 900; color: #10b981; letter-spacing: 8px; font-family: 'Courier New', monospace; margin: 16px 0; text-shadow: 2px 2px 4px rgba(0,0,0,0.1); }
            .otp-validity { font-size: 13px; color: #064e3b; margin-top: 12px; }
            .warning-box { background: #fee2e2; border-left: 4px solid #ef4444; padding: 16px; margin: 24px 0; border-radius: 6px; }
            .warning-box strong { color: #991b1b; }
            .warning-box p { font-size: 14px; color: #7f1d1d; margin: 4px 0; }
            .info-box { background: #dbeafe; border-left: 4px solid #3b82f6; padding: 16px; margin: 24px 0; border-radius: 6px; }
            .info-box p { font-size: 14px; color: #1e40af; margin: 4px 0; }
            .footer { background: #f9fafb; padding: 30px; text-align: center; border-top: 1px solid #e5e7eb; }
            .footer-brand { font-size: 18px; font-weight: 700; color: #10b981; margin-bottom: 8px; }
            .footer-tagline { font-size: 13px; color: #6b7280; margin-bottom: 16px; }
            .footer-copyright { font-size: 12px; color: #9ca3af; margin-top: 16px; }
        </style>
    </head>
    <body>
        <div class='email-wrapper'>
            <div class='email-container'>
                <!-- Header -->
                <div class='header'>
                    <div class='logo'>🔒</div>
                    <h1>Password Reset Request</h1>
                    <p>We received a request to reset your password</p>
                </div>
                
                <!-- Main Content -->
                <div class='content'>
                    <p class='greeting'>Hello " . htmlspecialchars($name) . "! 👋</p>
                    
                    <p class='message'>
                        We received a request to reset your password for your <strong>" . SITE_NAME . "</strong> account.
                    </p>
                    
                    <p class='message'>
                        To proceed with resetting your password, please enter the One-Time Password (OTP) code below:
                    </p>
                    
                    <!-- OTP Section -->
                    <div class='otp-section'>
                        <div class='otp-label'>Your Password Reset Code</div>
                        <div class='otp-code'>" . $otp . "</div>
                        <div class='otp-validity'>⏱️ Valid for 10 minutes only</div>
                    </div>
                    
                    <!-- Security Warning -->
                    <div class='warning-box'>
                        <strong>⚠️ Important Security Notice:</strong>
                        <p>• If you did NOT request this password reset, please ignore this email</p>
                        <p>• Never share this code with anyone, including " . SITE_NAME . " staff</p>
                        <p>• This code will expire in 10 minutes</p>
                        <p>• Contact support if you notice suspicious activity</p>
                    </div>
                    
                    <!-- Info Box -->
                    <div class='info-box'>
                        <p>🔐 <strong>What happens next?</strong></p>
                        <p>After entering this code, you'll be able to create a new password for your account.</p>
                    </div>
                </div>
                
                <!-- Footer -->
                <div class='footer'>
                    <div class='footer-brand'>🌱 " . SITE_NAME . "</div>
                    <div class='footer-tagline'>Making a difference through donations and volunteering</div>
                    <div class='footer-copyright'>
                        © " . date('Y') . " " . SITE_NAME . ". All rights reserved.
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $altBody = "\n" . 
    "=================================================================\n" .
    "  PASSWORD RESET REQUEST - " . strtoupper(SITE_NAME) . "\n" .
    "=================================================================\n\n" .
    "Hello $name!\n\n" .
    "We received a request to reset your password for your\n" .
    SITE_NAME . " account.\n\n" .
    "To proceed with resetting your password, please enter the\n" .
    "One-Time Password (OTP) code below:\n\n" .
    "---------------------------------------------------------------\n" .
    "  YOUR PASSWORD RESET CODE: $otp\n" .
    "---------------------------------------------------------------\n\n" .
    "⚠️ IMPORTANT SECURITY NOTICE:\n" .
    "  • If you did NOT request this, please ignore this email\n" .
    "  • Never share this code with anyone\n" .
    "  • This code will expire in 10 minutes\n" .
    "  • Contact support if you notice suspicious activity\n\n" .
    "This is an automated message. Please do not reply.\n\n" .
    "© " . date('Y') . " " . SITE_NAME . ". All rights reserved.\n" .
    "=================================================================\n";
    
    return sendEmail($to, $subject, $body, $altBody);
}
?>
