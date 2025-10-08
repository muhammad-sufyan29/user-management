<?php
session_start();
include 'db.php';  // Database connection

// Securely check role from session (lowercase check)
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['user_type']) !== 'head') {
    header("Location: index.php");
    exit();
}

// Fetch pending feedback
$query = "SELECT * FROM feedback WHERE status = 'Pending' ORDER BY feedback_date DESC";
$result = $conn->query($query);

$feedbacks = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $feedbacks[] = $row;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>View Feedback</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/dashboard.css" rel="stylesheet">
  <link href="css/dashboard_part2.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <span class="navbar-brand project-title"><img src="comsats_logo.png" alt="COMSATS Logo">Comsats University Automation System</span>
    <span class="navbar-brand ms-3">View Feedback</span>
    <div class="d-flex">
        <a href="head_dashboard.php" class="btn btn-light me-2">Back to Dashboard</a>
      <a href="logout.php" class="btn btn-light">Logout</a>
  </div>
</div>
</nav>

<div class="dashboard-container">
  <h2 class="mb-4">Pending Feedback</h2>

  <?php if (count($feedbacks) > 0): ?>
    <div class="row">
      <?php foreach ($feedbacks as $row): ?>
        <div class="col-md-6 mb-4">
          <div class="card h-100">
            <div class="card-header bg-secondary text-white">
              <?php echo htmlspecialchars($row['category']); ?>
            </div>
            <div class="card-body">
              <p><strong>Feedback:</strong> <?php echo htmlspecialchars($row['feedback_text']); ?></p>
              <p><strong>Submitted On:</strong> <?php echo $row['feedback_date']; ?></p>
              <button class="btn btn-primary btn-sm" onclick="markAsViewed(<?php echo $row['id']; ?>)">Mark as Viewed</button>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="alert alert-info">No pending feedback found.</div>
  <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
function markAsViewed(feedbackId) {
    // AJAX to mark feedback as viewed
    const xhr = new XMLHttpRequest();
    xhr.open('POST', 'mark_as_viewed.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onload = function() {
        if (xhr.status === 200) {
            alert('Feedback marked as viewed');
            location.reload(); // reload page after marking
        }
    };
    xhr.send('feedback_id=' + feedbackId);
}
</script>

<footer class="footer">
  &copy; 2024 COMSATS University. All rights reserved.
</footer>

</body>
</html>
