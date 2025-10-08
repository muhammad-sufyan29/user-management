<?php
// Start the session
session_start();

require_once 'db.php'; // Make sure this connects to your database
require_once 'otp_functions.php'; // Include OTP functions

function redirect_with_alert($message, $location = 'index.php') {
    echo "<script>alert('$message'); window.location.href='$location';</script>";
    exit();
}

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get and sanitize user inputs
    $login_input = trim($_POST['login_input'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($login_input) || empty($password)) {
        redirect_with_alert('Please fill in all fields!');
    }

    // Determine login field (email or phone)
    $field = '';
    if (filter_var($login_input, FILTER_VALIDATE_EMAIL)) {
        $field = "email";
    } elseif (preg_match('/^\+?\d{10,15}$/', $login_input)) {
        $field = "phone";
    } else {
        redirect_with_alert('Please enter a valid Email or Phone number!');
    }

    // Prepare a safe query
    $sql = "SELECT * FROM users WHERE $field = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $login_input);
    $stmt->execute();
    $result = $stmt->get_result();

    // Check if user exists
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        // Verify the password
        if (password_verify($password, $user['password'])) {
            // Password is correct, now send OTP
            $user_email = $user['email'];
            
            // Check if user has too many failed attempts
            if (checkOTPAttempts($user_email)) {
                redirect_with_alert('Too many failed attempts. Please try again after 1 hour.');
            }
            
            // Generate OTP
            $otp = generateOTP();
            
            // Store OTP in database
            if (storeOTP($user_email, $otp)) {
                // Send OTP via email
                sendOTPEmail($user_email, $otp);
                
                // Store email and OTP in session for OTP verification
                $_SESSION['temp_email'] = $user_email;
                $_SESSION['temp_user_data'] = $user; // Store user data temporarily
                $_SESSION['temp_otp'] = $otp; // Store OTP for display
                
                // Redirect to OTP verification page
                header("Location: verify_otp.php");
                exit();
            } else {
                redirect_with_alert('Failed to generate OTP. Please try again.');
            }
        } else {
            redirect_with_alert('Incorrect password!');
        }
    } else {
        redirect_with_alert('No user found with this Email or Phone!');
    }
} else {
    header("Location: index.php");
    exit();
}
?>