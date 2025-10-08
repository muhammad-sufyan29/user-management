<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'head') {
    header("Location: index.php");
    exit();
}

include 'db.php';

$query = "SELECT category, COUNT(*) AS feedback_count FROM feedback GROUP BY category";
$result = $conn->query($query);

$analytics = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $analytics[] = $row;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Feedback Analytics</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/dashboard.css" rel="stylesheet">
  <link href="css/dashboard_part2.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <span class="navbar-brand project-title"><img src="comsats_logo.png" alt="COMSATS Logo">Comsats University Automation System</span>
    <span class="navbar-brand ms-3">Feedback Analytics</span>
    <div class="d-flex">
      <a href="head_dashboard.php" class="btn btn-light me-2">Back to Dashboard</a>
      <a href="logout.php" class="btn btn-light">Logout</a>
  </div>
</div>
</nav>

<div class="dashboard-container">
  <h2 class="mb-4">Feedback Analytics</h2>

  <div class="mb-3">
  </div>

  <div class="row">
    <?php foreach ($analytics as $row): ?>
      <div class="col-md-4 mb-4">
        <div class="card h-100">
          <div class="card-header bg-info text-white">
            <?php echo htmlspecialchars($row['category']); ?>
          </div>
          <div class="card-body">
            <h5 class="card-title">Feedback Count: <?php echo $row['feedback_count']; ?></h5>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<footer class="footer">
  &copy; 2024 COMSATS University. All rights reserved.
</footer>

</body>
</html>
