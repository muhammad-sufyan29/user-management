<?php
// Setup script for Timetable Module
// This script creates the necessary database tables for the timetable management system

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "user_management";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h2>Timetable Module Database Setup</h2>";
echo "<p>Setting up database tables for the timetable management system...</p>";

// Read and execute the SQL file
$sqlFile = 'timetable_database.sql';
if (file_exists($sqlFile)) {
    $sql = file_get_contents($sqlFile);
    
    // Split SQL into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    $successCount = 0;
    $errorCount = 0;
    
    foreach ($statements as $statement) {
        if (!empty($statement) && !preg_match('/^--/', $statement)) {
            if ($conn->query($statement)) {
                $successCount++;
                echo "<p style='color: green;'>✓ Executed: " . substr($statement, 0, 50) . "...</p>";
            } else {
                $errorCount++;
                echo "<p style='color: red;'>✗ Error: " . $conn->error . "</p>";
            }
        }
    }
    
    echo "<hr>";
    echo "<h3>Setup Summary</h3>";
    echo "<p><strong>Successful queries:</strong> $successCount</p>";
    echo "<p><strong>Failed queries:</strong> $errorCount</p>";
    
    if ($errorCount == 0) {
        echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<h4 style='color: #155724;'>✓ Setup Complete!</h4>";
        echo "<p style='color: #155724;'>The timetable module database has been successfully set up. You can now:</p>";
        echo "<ul style='color: #155724;'>";
        echo "<li>Upload room timetable PDFs as Head of Department</li>";
        echo "<li>Find free slots and book rooms as Faculty</li>";
        echo "<li>View personal timetable as Student</li>";
        echo "<li>Manage room allocations as Head of Department</li>";
        echo "</ul>";
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<h4 style='color: #721c24;'>⚠ Setup Incomplete</h4>";
        echo "<p style='color: #721c24;'>Some database operations failed. Please check the errors above and try again.</p>";
        echo "</div>";
    }
    
} else {
    echo "<p style='color: red;'>Error: SQL file 'timetable_database.sql' not found!</p>";
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Timetable Module Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background-color: #f8f9fa;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .btn {
            margin: 10px 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="text-center mt-4">
            <a href="faculty_dashboard.php" class="btn btn-primary">Go to Faculty Dashboard</a>
            <a href="student_dashboard.php" class="btn btn-success">Go to Student Dashboard</a>
            <a href="head_dashboard.php" class="btn btn-warning">Go to Head Dashboard</a>
        </div>
        
        <div class="mt-4">
            <h4>Next Steps:</h4>
            <ol>
                <li><strong>For Head of Department:</strong> Upload room timetable PDF using the Room Management system</li>
                <li><strong>For Faculty:</strong> Use Find Free Slots to book rooms for classes</li>
                <li><strong>For Students:</strong> View your personal timetable with room and faculty information</li>
            </ol>
        </div>
    </div>
</body>
</html>


