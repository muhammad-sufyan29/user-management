<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

include ("db.php");  // Assuming this file contains the database connection code

$message = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $category = $_POST['category'];
    $feedback_text = $_POST['feedback_text'];
    $user_role = $_POST['user_role'];

    // Generate a unique ID for anonymous user (could be random or hashed ID)
    $anonymous_user_id = uniqid('anonymous_', true);

    // Insert feedback into database
    $query = "INSERT INTO feedback (feedback_text, category, user_role, anonymous_user_id)
              VALUES (?, ?, ?, ?)";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssss", $feedback_text, $category, $user_role, $anonymous_user_id);

    if ($stmt->execute()) {
        $message = "Feedback submitted successfully!";
    } else {
        $message = "Error submitting feedback: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Submit Feedback</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/dashboard.css" rel="stylesheet">
  <link href="css/dashboard_part2.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <span class="navbar-brand project-title"><img src="comsats_logo.png" alt="COMSATS Logo">Comsats University Automation System</span>
    <span class="navbar-brand ms-3">Submit Feedback</span>
    <div class="d-flex">
      <a href="logout.php" class="btn btn-light">Logout</a>
  </div>
</div>
</nav>

<div class="dashboard-container">
  <h2 class="mb-4">Submit Your Feedback</h2>

  <?php if ($message): ?>
    <div class="alert alert-success"><?php echo $message; ?></div>
  <?php endif; ?>

  <div class="row justify-content-center">
    <div class="col-md-8">
      <div class="card">
        <div class="card-header bg-secondary text-white">Feedback Form</div>
        <div class="card-body">
          <form action="submit_feedback.php" method="POST">
            <div class="mb-3">
              <label for="category" class="form-label">Feedback Category:</label>
              <select name="category" id="category" class="form-select" required>
                <option value="Courses">Courses</option>
                <option value="Exams">Exams</option>
                <option value="Sports">Sports</option>
                <option value="Admin Services">Admin Services</option>
              </select>
            </div>

            <div class="mb-3">
              <label for="feedback_text" class="form-label">Your Feedback:</label>
              <textarea name="feedback_text" id="feedback_text" class="form-control" rows="5" required></textarea>
            </div>

            <div class="mb-3">
              <label for="user_role" class="form-label">Your Role:</label>
              <select name="user_role" id="user_role" class="form-select" required>
                <option value="Student">Student</option>
                <option value="Faculty">Faculty</option>
              </select>
            </div>

            <button type="submit" class="btn btn-primary">Submit Feedback</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<footer class="footer">
  &copy; 2024 COMSATS University. All rights reserved.
</footer>

</body>
</html>
