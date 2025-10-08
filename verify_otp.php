<?php
session_start();
require_once 'otp_functions.php';

$message = '';
$message_type = '';

// Check if email is in session
if (!isset($_SESSION['temp_email'])) {
    header("Location: index.php");
    exit();
}

$email = $_SESSION['temp_email'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $otp = trim($_POST['otp'] ?? '');
    
    if (empty($otp)) {
        $message = 'Please enter the OTP!';
        $message_type = 'error';
    } elseif (!preg_match('/^\d{6}$/', $otp)) {
        $message = 'Please enter a valid 6-digit OTP!';
        $message_type = 'error';
    } else {
        // Check if user has too many failed attempts
        if (checkOTPAttempts($email)) {
            $message = 'Too many failed attempts. Please try again after 1 hour.';
            $message_type = 'error';
        } else {
            // Check if OTP matches session OTP (for development)
            if (isset($_SESSION['temp_otp']) && $otp === $_SESSION['temp_otp']) {
                // OTP verified, use stored user data
                if (isset($_SESSION['temp_user_data'])) {
                    $user = $_SESSION['temp_user_data'];
                    
                    // Save user info in session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_type'] = $user['user_type'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    
                    // Clear temp data
                    unset($_SESSION['temp_email']);
                    unset($_SESSION['temp_user_data']);
                    unset($_SESSION['temp_otp']);
                    
                    // Redirect based on role
                    switch ($user['user_type']) {
                        case 'head':
                            header("Location: head_dashboard.php");
                            exit();
                        case 'faculty':
                            header("Location: faculty_dashboard.php");
                            exit();
                        case 'student':
                            header("Location: student_dashboard.php");
                            exit();
                        default:
                            $message = 'Invalid user role assigned.';
                            $message_type = 'error';
                    }
                } else {
                    $message = 'Session expired. Please login again.';
                    $message_type = 'error';
                }
            } else {
                // Also try database verification as backup
                if (verifyOTP($email, $otp)) {
                    // OTP verified from database, use stored user data
                    if (isset($_SESSION['temp_user_data'])) {
                        $user = $_SESSION['temp_user_data'];
                        
                        // Save user info in session
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_type'] = $user['user_type'];
                        $_SESSION['user_name'] = $user['name'];
                        $_SESSION['user_email'] = $user['email'];
                        
                        // Clear temp data
                        unset($_SESSION['temp_email']);
                        unset($_SESSION['temp_user_data']);
                        unset($_SESSION['temp_otp']);
                        
                        // Redirect based on role
                        switch ($user['user_type']) {
                            case 'head':
                                header("Location: head_dashboard.php");
                                exit();
                            case 'faculty':
                                header("Location: faculty_dashboard.php");
                                exit();
                            case 'student':
                                header("Location: student_dashboard.php");
                                exit();
                            default:
                                $message = 'Invalid user role assigned.';
                                $message_type = 'error';
                        }
                    } else {
                        $message = 'Session expired. Please login again.';
                        $message_type = 'error';
                    }
                } else {
                    $message = 'Invalid or expired OTP!';
                    $message_type = 'error';
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - COMSATS University</title>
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
        .otp-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            padding: 2rem;
            width: 100%;
            max-width: 500px;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
        }
        .otp-input {
            text-align: center;
            font-size: 1.5rem;
            letter-spacing: 0.5rem;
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
        <span class="navbar-brand ms-3">OTP Verification</span>
    </div>
</nav>
    <div class="otp-container">
        <div class="text-center mb-4">
            <h3 class="fw-bold">Verify OTP</h3>
            <p class="text-muted">Enter the 6-digit code sent to your email</p>
            <div class="email-display">
                <strong><?php echo htmlspecialchars($email); ?></strong>
            </div>
            
            <?php if (isset($_SESSION['temp_otp'])): ?>
            <div style="background: #f8d7da; padding: 15px; margin: 15px 0; border: 1px solid #f5c6cb; color: #721c24; border-radius: 5px;">
                <strong>Development Mode - Your OTP Code:</strong><br>
                <span style="font-size: 24px; font-weight: bold; color: #d63384;"><?php echo $_SESSION['temp_otp']; ?></span><br>
                <small>Use this code to verify your login</small>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-4">
                <label for="otp" class="form-label">Enter OTP</label>
                <input type="text" class="form-control otp-input" id="otp" name="otp" 
                       maxlength="6" pattern="[0-9]{6}" required 
                       placeholder="000000" autocomplete="off">
                <div class="form-text">Enter the 6-digit code sent to your email</div>
            </div>
            
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary">Verify & Login</button>
                <a href="index.php" class="btn btn-outline-secondary">Back to Login</a>
            </div>
        </form>
        
        <div class="text-center mt-3">
            <small class="text-muted">
                Didn't receive the code? 
                <a href="resend_otp.php" class="text-decoration-none">Resend OTP</a>
            </small>
        </div>
    </div>

    <footer class="footer">
        &copy; 2024 COMSATS University. All rights reserved.
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-format OTP input
        document.getElementById('otp').addEventListener('input', function(e) {
            // Remove any non-numeric characters
            this.value = this.value.replace(/[^0-9]/g, '');
            
            // Limit to 6 digits
            if (this.value.length > 6) {
                this.value = this.value.slice(0, 6);
            }
        });
        
        // Auto-submit when 6 digits are entered
        document.getElementById('otp').addEventListener('input', function(e) {
            if (this.value.length === 6) {
                // Optional: Auto-submit after a short delay
                // setTimeout(() => {
                //     this.form.submit();
                // }, 500);
            }
        });
    </script>
</body>
</html>
