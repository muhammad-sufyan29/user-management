<?php
require_once 'db.php';

// Function to generate a 6-digit OTP
function generateOTP() {
    return str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
}

// Function to send OTP via email (using PHP's mail function)
function sendOTPEmail($email, $otp) {
    // Configure email settings
    ini_set('SMTP', 'localhost');
    ini_set('smtp_port', '25');
    ini_set('sendmail_from', 'noreply@localhost');
    
    $subject = "Login OTP - COMSATS University";
    $message = "
    <html>
    <head>
        <title>Login OTP</title>
        <style>
            body { font-family: Arial, sans-serif; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #667eea; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; background: #f8f9fa; }
            .otp-box { background: #667eea; color: white; padding: 20px; text-align: center; font-size: 24px; font-weight: bold; margin: 20px 0; border-radius: 5px; }
            .footer { padding: 20px; text-align: center; color: #666; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>COMSATS University</h2>
                <p>Login Verification Code</p>
            </div>
            <div class='content'>
                <p>Hello,</p>
                <p>You have requested to login to your COMSATS University account. Please use the following One-Time Password (OTP) to complete your login:</p>
                <div class='otp-box'>
                    $otp
                </div>
                <p><strong>Important:</strong></p>
                <ul>
                    <li>This OTP is valid for 10 minutes only</li>
                    <li>Do not share this code with anyone</li>
                    <li>If you did not request this login, please ignore this email</li>
                </ul>
            </div>
            <div class='footer'>
                <p>This is an automated message. Please do not reply to this email.</p>
                <p>&copy; 2024 COMSATS University. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: noreply@comsats.edu.pk" . "\r\n";
    $headers .= "Reply-To: noreply@comsats.edu.pk" . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    
    // Try to send email
    $email_sent = mail($email, $subject, $message, $headers);
    
    // Show result for debugging
    if ($email_sent) {
        echo "<div style='background: #d4edda; padding: 10px; margin: 10px; border: 1px solid #c3e6cb; color: #155724;'>";
        echo "✓ OTP sent successfully to: $email";
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; padding: 10px; margin: 10px; border: 1px solid #f5c6cb; color: #721c24;'>";
        echo "✗ Failed to send email to: $email<br>";
        echo "OTP Code: $otp (Use this for testing)";
        echo "</div>";
    }
    
    // Always return true for development
    return true;
}

// Function to store OTP in database
function storeOTP($email, $otp) {
    global $conn;
    
    // Clean up expired OTPs first
    $cleanup_sql = "DELETE FROM login_otp WHERE expires_at < NOW()";
    $conn->query($cleanup_sql);
    
    // Delete any existing OTPs for this email
    $delete_sql = "DELETE FROM login_otp WHERE email = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    $delete_stmt->bind_param("s", $email);
    $delete_stmt->execute();
    $delete_stmt->close();
    
    // Insert new OTP
    $expires_at = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    $insert_sql = "INSERT INTO login_otp (email, otp_code, expires_at) VALUES (?, ?, ?)";
    $insert_stmt = $conn->prepare($insert_sql);
    $insert_stmt->bind_param("sss", $email, $otp, $expires_at);
    
    $result = $insert_stmt->execute();
    $insert_stmt->close();
    
    return $result;
}

// Function to verify OTP
function verifyOTP($email, $otp) {
    global $conn;
    
    $sql = "SELECT * FROM login_otp WHERE email = ? AND otp_code = ? AND expires_at > NOW() AND is_used = FALSE";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $email, $otp);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        // Mark OTP as used
        $update_sql = "UPDATE login_otp SET is_used = TRUE WHERE email = ? AND otp_code = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ss", $email, $otp);
        $update_stmt->execute();
        $update_stmt->close();
        
        $stmt->close();
        return true;
    }
    
    // Increment attempts
    $attempts_sql = "UPDATE login_otp SET attempts = attempts + 1 WHERE email = ? AND otp_code = ?";
    $attempts_stmt = $conn->prepare($attempts_sql);
    $attempts_stmt->bind_param("ss", $email, $otp);
    $attempts_stmt->execute();
    $attempts_stmt->close();
    
    $stmt->close();
    return false;
}

// Function to check if user has too many failed attempts
function checkOTPAttempts($email) {
    global $conn;
    
    $sql = "SELECT COUNT(*) as attempt_count FROM login_otp WHERE email = ? AND attempts >= 3 AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return $row['attempt_count'] > 0;
}
?>
