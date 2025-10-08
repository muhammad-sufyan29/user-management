<?php
session_start();
require_once 'otp_functions.php';

// Check if email is in session
if (!isset($_SESSION['temp_email'])) {
    header("Location: index.php");
    exit();
}

$email = $_SESSION['temp_email'];
$message = '';
$message_type = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Check if user has too many failed attempts
    if (checkOTPAttempts($email)) {
        $message = 'Too many failed attempts. Please try again after 1 hour.';
        $message_type = 'error';
    } else {
        // Generate new OTP
        $otp = generateOTP();
        
        // Store OTP in database
        if (storeOTP($email, $otp)) {
            // Send OTP via email
            if (sendOTPEmail($email, $otp)) {
                $message = 'New OTP has been sent to your email!';
                $message_type = 'success';
            } else {
                $message = 'Failed to send OTP. Please try again.';
                $message_type = 'error';
            }
        } else {
            $message = 'Failed to generate OTP. Please try again.';
            $message_type = 'error';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resend OTP - COMSATS University</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/dashboard.css" rel="stylesheet">
    <link href="css/dashboard_part2.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .resend-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            padding: 2rem;
            width: 100%;
            max-width: 500px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
        }
        .email-display {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #667eea;
        }
        .navbar-brand.project-title {
            font-size: 1.2rem;
            font-weight: bold;
        }
        .navbar-brand.project-title img {
            height: 30px;
            margin-right: 10px;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <span class="navbar-brand project-title">
            <img src="comsats_logo.png" alt="COMSATS Logo">
            COMSATS University Automation System
        </span>
        <span class="navbar-brand ms-3">Resend OTP</span>
    </div>
</nav>
    <div class="resend-container">
        <div class="text-center mb-4">
            <h3 class="fw-bold">Resend OTP</h3>
            <p class="text-muted">Send a new verification code to your email</p>
            <div class="email-display">
                <strong><?php echo htmlspecialchars($email); ?></strong>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary">Send New OTP</button>
                <a href="verify_otp.php" class="btn btn-outline-secondary">Back to OTP Verification</a>
                <a href="index.php" class="btn btn-outline-secondary">Back to Login</a>
            </div>
        </form>
        
        <div class="text-center mt-3">
            <small class="text-muted">
                OTP is valid for 10 minutes only
            </small>
        </div>
    </div>

    <footer class="footer">
        &copy; 2024 COMSATS University. All rights reserved.
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
