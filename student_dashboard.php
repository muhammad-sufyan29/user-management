   <?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    header("Location: index.php");
    exit();
}

// Simple session check - don't modify session data
if (empty($_SESSION['user_name'])) {
    include 'db.php';
    $verify_query = "SELECT name FROM users WHERE id = ?";
    $verify_stmt = mysqli_prepare($conn, $verify_query);
    mysqli_stmt_bind_param($verify_stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($verify_stmt);
    $verify_result = mysqli_stmt_get_result($verify_stmt);
    
    if ($verify_result && mysqli_num_rows($verify_result) > 0) {
        $user_data = mysqli_fetch_assoc($verify_result);
        $_SESSION['user_name'] = $user_data['name'];
    }
    
    mysqli_stmt_close($verify_stmt);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Student Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/dashboard.css" rel="stylesheet">
  <link href="css/dashboard_part2.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <span class="navbar-brand project-title"><img src="comsats_logo.png" alt="COMSATS Logo">Comsats University Automation System</span>
    <span class="navbar-brand ms-3">Student Dashboard</span>
    <div class="d-flex">
      <a href="change_password.php" class="btn btn-outline-light me-2">Change Password</a>
      <a href="logout.php" class="btn btn-light">Logout</a>
  </div>
</div>
</nav>

<div class="dashboard-container">
  <h2 class="mb-4">Welcome, Student!</h2>

  <div class="row">

    <!-- Timetable -->
    <div class="col-md-6 mb-4">
      <div class="card h-100">
        <div class="card-header bg-success text-white">Timetable</div>
        <div class="card-body">
          <p>View your weekly class schedule with room and faculty information.</p>
          <a href="view_timetable.php" class="btn btn-success btn-sm">View My Timetable</a>
          <a href="view.php" class="btn btn-outline-success btn-sm">View All Timetables</a>
        </div>
      </div>
    </div>

    <!-- Messages / Communication -->
    <div class="col-md-6 mb-4">
      <div class="card h-100">
        <div class="card-header bg-warning text-dark">Messages & Communication</div>
        <div class="card-body">
          <p>Directly message teachers, advisors, and HODs.</p>
          <a href="chat.php" class="btn btn-primary btn-sm">Open Chat</a>
          <span id="chatNotificationBadge" class="badge bg-danger ms-2" style="display: none;">0</span>
        </div>
      </div>
    </div>

    <!-- University News -->
    <div class="col-md-6 mb-4">
      <div class="card h-100">
        <div class="card-header bg-danger text-white">University News</div>
        <div class="card-body">
          <p>Stay updated with latest university News.</p>
          <a href="view_student_news.php" class="btn btn-danger btn-sm">View News</a>
        </div>
      </div>
    </div>

    <!-- Feedback System -->
    <div class="col-md-6 mb-4">
      <div class="card h-100">
        <div class="card-header bg-secondary text-white">Feedback System</div>
        <div class="card-body">
          <p>Submit feedback for classes, exams, and events.</p>
          <a href="submit_feedback.php" class="btn btn-secondary btn-sm">Give Feedback</a>
        </div>
      </div>
    </div>

   

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Check for new chat messages
function checkChatNotifications() {
    fetch('chat_notifications.php')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.hasNotifications) {
                const badge = document.getElementById('chatNotificationBadge');
                badge.textContent = data.unreadCount;
                badge.style.display = 'inline-block';
                
                // Show notification popup
                showNotification(data.latestMessage);
            } else {
                document.getElementById('chatNotificationBadge').style.display = 'none';
            }
        })
        .catch(error => console.error('Error checking notifications:', error));
}

function showNotification(message) {
    // Create notification popup
    const notification = document.createElement('div');
    notification.className = 'alert alert-info position-fixed';
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; max-width: 300px; cursor: pointer;';
    notification.innerHTML = `
        <div class="d-flex align-items-center">
            <i class="fas fa-comment-dots me-2"></i>
            <div>
                <strong>New message from ${message.sender}</strong>
                <div style="font-size: 0.9rem;">${message.text}</div>
            </div>
        </div>
    `;
    
    notification.onclick = () => {
        window.location.href = 'chat.php';
    };
    
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.parentNode.removeChild(notification);
        }
    }, 5000);
}

// Check notifications on page load and every 30 seconds
document.addEventListener('DOMContentLoaded', function() {
    checkChatNotifications();
    setInterval(checkChatNotifications, 30000);
});
</script>

<footer class="footer">
  &copy; 2024 COMSATS University. All rights reserved.
</footer>

</body>
</html>



