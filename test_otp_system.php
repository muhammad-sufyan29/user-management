<?php
require_once 'otp_functions.php';

echo "<h2>OTP System Test</h2>";

// Test OTP generation
$otp = generateOTP();
echo "<p>Generated OTP: <strong>$otp</strong></p>";

// Test email format (you can change this to your email for testing)
$test_email = "test@example.com";
echo "<p>Test Email: <strong>$test_email</strong></p>";

// Test OTP storage
if (storeOTP($test_email, $otp)) {
    echo "<p style='color: green;'>✓ OTP stored successfully in database</p>";
} else {
    echo "<p style='color: red;'>✗ Failed to store OTP in database</p>";
}

// Test OTP verification
if (verifyOTP($test_email, $otp)) {
    echo "<p style='color: green;'>✓ OTP verification successful</p>";
} else {
    echo "<p style='color: red;'>✗ OTP verification failed</p>";
}

// Test with wrong OTP
if (verifyOTP($test_email, "123456")) {
    echo "<p style='color: red;'>✗ Wrong OTP was accepted (this should not happen)</p>";
} else {
    echo "<p style='color: green;'>✓ Wrong OTP correctly rejected</p>";
}

echo "<h3>Test Complete!</h3>";
echo "<p><a href='index.php'>Go to Login Page</a></p>";
?>
