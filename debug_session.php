<?php
session_start();

echo "<h2>Session Debug Information</h2>";
echo "<pre>";
echo "Session ID: " . session_id() . "\n";
echo "Session Data:\n";
print_r($_SESSION);
echo "</pre>";

if (isset($_SESSION['user_id'])) {
    include 'db.php';
    
    $query = "SELECT * FROM users WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $user_data = mysqli_fetch_assoc($result);
        echo "<h3>Database User Data:</h3>";
        echo "<pre>";
        print_r($user_data);
        echo "</pre>";
        
        echo "<h3>Comparison:</h3>";
        echo "<table border='1'>";
        echo "<tr><th>Field</th><th>Session</th><th>Database</th><th>Match</th></tr>";
        echo "<tr><td>ID</td><td>" . $_SESSION['user_id'] . "</td><td>" . $user_data['id'] . "</td><td>" . ($_SESSION['user_id'] == $user_data['id'] ? 'YES' : 'NO') . "</td></tr>";
        echo "<tr><td>Name</td><td>" . ($_SESSION['user_name'] ?? 'NOT SET') . "</td><td>" . $user_data['name'] . "</td><td>" . (($_SESSION['user_name'] ?? '') == $user_data['name'] ? 'YES' : 'NO') . "</td></tr>";
        echo "<tr><td>User Type</td><td>" . ($_SESSION['user_type'] ?? 'NOT SET') . "</td><td>" . $user_data['user_type'] . "</td><td>" . (($_SESSION['user_type'] ?? '') == $user_data['user_type'] ? 'YES' : 'NO') . "</td></tr>";
        echo "<tr><td>Email</td><td>" . ($_SESSION['user_email'] ?? 'NOT SET') . "</td><td>" . $user_data['email'] . "</td><td>" . (($_SESSION['user_email'] ?? '') == $user_data['email'] ? 'YES' : 'NO') . "</td></tr>";
        echo "</table>";
    }
    
    mysqli_stmt_close($stmt);
}

echo "<br><a href='index.php'>Back to Login</a>";
?>




