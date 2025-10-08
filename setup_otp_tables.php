<?php
require_once 'db.php';

echo "<h2>Setting up OTP and Password Change Tables</h2>";

// Read and execute the OTP database SQL
$sql_file = 'otp_database.sql';
if (file_exists($sql_file)) {
    $sql_content = file_get_contents($sql_file);
    
    // Split SQL statements
    $statements = array_filter(array_map('trim', explode(';', $sql_content)));
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            if ($conn->query($statement)) {
                echo "<p style='color: green;'>✓ Successfully executed: " . substr($statement, 0, 50) . "...</p>";
            } else {
                echo "<p style='color: red;'>✗ Error executing: " . substr($statement, 0, 50) . "...<br>Error: " . $conn->error . "</p>";
            }
        }
    }
} else {
    echo "<p style='color: red;'>SQL file not found: $sql_file</p>";
}

echo "<h3>Setup Complete!</h3>";
echo "<p>You can now:</p>";
echo "<ul>";
echo "<li>Login with OTP verification</li>";
echo "<li>Change passwords from all dashboards</li>";
echo "<li>Resend OTP if needed</li>";
echo "</ul>";
echo "<p><a href='index.php'>Go to Login Page</a></p>";
?>
