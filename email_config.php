<?php
// Email configuration for XAMPP
// Add this to your php.ini file or create a separate config

// SMTP Configuration
ini_set('SMTP', 'localhost');
ini_set('smtp_port', '25');
ini_set('sendmail_from', 'noreply@localhost');

// Alternative: Use Gmail SMTP (recommended)
function sendOTPWithGmail($email, $otp) {
    // You'll need to install PHPMailer for this
    // For now, let's use a simple approach
    
    $subject = "Login OTP - COMSATS University";
    $message = "Your OTP is: $otp\n\nThis OTP is valid for 10 minutes.\n\nDo not share this code with anyone.";
    
    $headers = "From: noreply@comsats.edu.pk\r\n";
    $headers .= "Reply-To: noreply@comsats.edu.pk\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    
    return mail($email, $subject, $message, $headers);
}

// Test email function
function testEmail() {
    $test_email = "your-email@gmail.com"; // Change this to your email
    $otp = "123456";
    
    if (sendOTPWithGmail($test_email, $otp)) {
        echo "Email sent successfully!";
    } else {
        echo "Email failed to send.";
    }
}

// Uncomment the line below to test
// testEmail();
?>
