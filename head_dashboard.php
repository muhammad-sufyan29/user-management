<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'head') {
    header("Location: index.php");
    exit();
}

// Database connection
include 'db.php';

// Simple session check - don't modify session data
if (empty($_SESSION['user_name'])) {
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

// Handle PDF upload
$uploadMessage = '';
$uploadMessageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['room_pdf']) && isset($_POST['upload_pdf'])) {
    $targetDir = "uploads/";
    $fileName = basename($_FILES["room_pdf"]["name"]);
    $targetFile = $targetDir . $fileName;
    $fileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
    
    // Check if file is a PDF
    if ($fileType != "pdf") {
        $uploadMessage = "Sorry, only PDF files are allowed.";
        $uploadMessageType = "danger";
    } else {
        // Delete old PDF from folder and DB
        $getOld = $conn->query("SELECT file_name, file_path FROM room_timetables ORDER BY uploaded_at DESC LIMIT 1");
        if ($getOld && $getOld->num_rows > 0) {
            $oldFile = $getOld->fetch_assoc();
            if (file_exists($oldFile['file_path'])) {
                unlink($oldFile['file_path']);
            }
            $conn->query("DELETE FROM room_timetables");
            $conn->query("DELETE FROM room_schedule");
        }
        
        // Upload new file
        if (move_uploaded_file($_FILES["room_pdf"]["tmp_name"], $targetFile)) {
            $fileSize = filesize($targetFile);
            $stmt = $conn->prepare("INSERT INTO room_timetables (file_name, file_path, uploaded_by, file_size, is_processed) VALUES (?, ?, ?, ?, FALSE)");
            $uploadedBy = $_SESSION['user_id'];
            $stmt->bind_param("ssii", $fileName, $targetFile, $uploadedBy, $fileSize);
            
            if ($stmt->execute()) {
                // Include the enhanced PDF processor
                include_once 'pdf_room_processor.php';
                
                // Process PDF to extract room data
                $result = processRoomPDFToDatabase($targetFile, $conn);
                
                if ($result['success']) {
                    // Update processing status
                    $conn->query("UPDATE room_timetables SET is_processed = TRUE WHERE file_path = '$targetFile'");
                    $uploadMessage = "Room timetable uploaded and processed successfully! Found " . $result['rooms_found'] . " rooms with " . $result['rooms_processed'] . " total slots (" . $result['occupied_slots_found'] . " occupied).";
                    $uploadMessageType = "success";
                } else {
                    $uploadMessage = "PDF uploaded but processing failed: " . $result['error'];
                    $uploadMessageType = "warning";
                }
            } else {
                $uploadMessage = "Database error occurred.";
                $uploadMessageType = "danger";
            }
        } else {
            $uploadMessage = "Sorry, there was an error uploading your file.";
            $uploadMessageType = "danger";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>HOD Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/dashboard.css" rel="stylesheet">
  <link href="css/dashboard_part2.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <span class="navbar-brand project-title"><img src="comsats_logo.png" alt="COMSATS Logo">Comsats University Automation System</span>
    <span class="navbar-brand ms-3">Head Dashboard</span>
    <div class="d-flex">
      <a href="change_password.php" class="btn btn-outline-light me-2">Change Password</a>
      <a href="logout.php" class="btn btn-light">Logout</a>
  </div>
</div>
</nav>

<div class="dashboard-container">
  <h2 class="mb-4">Welcome, Head of Department!</h2>

  <?php if ($uploadMessage): ?>
    <div class="alert alert-<?php echo $uploadMessageType; ?> alert-dismissible fade show" role="alert">
      <?php echo htmlspecialchars($uploadMessage); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <!-- Room Statistics -->
  <?php
  $roomStats = [];
  $statsQuery = "SELECT 
                  COUNT(*) as total_rooms,
                  SUM(CASE WHEN is_allocated = TRUE THEN 1 ELSE 0 END) as allocated_rooms,
                  SUM(CASE WHEN is_allocated = FALSE THEN 1 ELSE 0 END) as free_rooms
                 FROM room_schedule";
  $statsResult = $conn->query($statsQuery);
  if ($statsResult && $statsResult->num_rows > 0) {
      $roomStats = $statsResult->fetch_assoc();
  }
  ?>

  <?php if (!empty($roomStats)): ?>
  <div class="row mb-4">
    <div class="col-md-4">
      <div class="card bg-primary text-white">
        <div class="card-body text-center">
          <h3><?php echo $roomStats['total_rooms']; ?></h3>
          <p class="mb-0">Total Room Slots</p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card bg-warning text-white">
        <div class="card-body text-center">
          <h3><?php echo $roomStats['allocated_rooms']; ?></h3>
          <p class="mb-0">Allocated Rooms</p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card bg-success text-white">
        <div class="card-body text-center">
          <h3><?php echo $roomStats['free_rooms']; ?></h3>
          <p class="mb-0">Available Rooms</p>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="row">

    <!-- General Timetable Upload -->
    <div class="col-md-6 mb-4">
      <div class="card h-100">
        <div class="card-header bg-primary text-white">General Timetable Upload</div>
        <div class="card-body">
          <p>Upload the main university timetable PDF for all classes.</p>
          <a href="upload_pdf.php" class="btn btn-primary btn-sm mb-2">
            <i class="fas fa-upload"></i> Upload Main Timetable
          </a>
          <a href="view.php" class="btn btn-outline-primary btn-sm mb-2">View Timetable</a>
          <small class="text-muted d-block">Upload the complete university timetable PDF</small>
        </div>
      </div>
    </div>

    <!-- Room Management & PDF Upload -->
    <div class="col-md-6 mb-4">
      <div class="card h-100">
        <div class="card-header bg-success text-white">Room Management & PDF Upload</div>
        <div class="card-body">
          <p>Upload room availability PDF and manage room allocations.</p>
          
          <!-- Direct PDF Upload Form -->
          <form method="post" enctype="multipart/form-data" id="pdfUploadForm" class="mb-3">
            <div class="input-group">
              <input type="file" name="room_pdf" class="form-control" accept="application/pdf" required>
              <button type="submit" name="upload_pdf" class="btn btn-success">
                <i class="fas fa-upload"></i> Upload Room PDF
              </button>
            </div>
            <small class="text-muted">Upload room availability PDF to update free room list</small>
          </form>
          
          <div class="d-grid gap-2">
            <a href="room_status_dashboard.php" class="btn btn-info btn-sm">Live Room Status</a>
            <a href="room_timetable_management.php" class="btn btn-outline-success btn-sm">Advanced Room Management</a>
            <a href="manage_allocations.php" class="btn btn-warning btn-sm">Approve Bookings</a>
          </div>
        </div>
      </div>
    </div>

    <!-- Exam Control -->
    <div class="col-md-6 mb-4">
      <div class="card h-100">
        <div class="card-header bg-info text-white">Exam Management</div>
        <div class="card-body">
          <p>Create and modify exam/event notices.</p>
          <a href="upload_excel.php" class="btn btn-info btn-sm">Manage Notifications</a>
        </div>
      </div>
    </div>

    <!-- Messages and Broadcast -->
    <div class="col-md-6 mb-4">
      <div class="card h-100">
        <div class="card-header bg-warning text-dark">Messaging & Communication</div>
        <div class="card-body">
          <p>Send group or broadcast messages to students and faculty.</p>
          <a href="chat.php" class="btn btn-primary btn-sm">Open Chat</a>
          <a href="chat_monitor.php" class="btn btn-warning btn-sm">Monitor Chats</a>
          <span id="chatNotificationBadge" class="badge bg-danger ms-2" style="display: none;">0</span>
        </div>
      </div>
    </div>

    <!-- News and Announcements -->
    <div class="col-md-6 mb-4">
      <div class="card h-100">
        <div class="card-header bg-danger text-white">Univeristy News</div>
        <div class="card-body">
          <p>Publish and edit university news and events.</p>
          <a href="announcements.php" class="btn btn-danger btn-sm">Manage Student News</a>
          <a href="faculty_announcements.php" class="btn btn-danger btn-sm"> Manage Faculty News</a>
        </div>
      </div>
    </div>

    <!-- Feedback Management -->
    <div class="col-md-6 mb-4">
      <div class="card h-100">
        <div class="card-header bg-secondary text-white">Feedback Management</div>
        <div class="card-body">
          <p>Analyze feedback from students and faculty.</p>
          <a href="view_feedback.php" class="btn btn-secondary btn-sm">View Feedback</a>
          <a href="feedback_analytics.php" class="btn btn-secondary btn-sm">Feedback Analysis</a>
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
