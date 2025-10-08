<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'head') {
    header("Location: index.php");
    exit();
}

$message = "";
if (isset($_POST['send_notifications'])) {
    use PHPMailer\PHPMailer\PHPMailer;
    use PHPMailer\PHPMailer\Exception;

    require 'vendor/autoload.php'; // PHPMailer

    // DB connection
    $conn = new mysqli("localhost", "root", "", "user_management");
    if ($conn->connect_error) {
        $message = "Connection failed: " . $conn->connect_error;
    } else {
        date_default_timezone_set("Asia/Karachi");

        // Current day and time
        $day = date("D"); // Mon, Tue, Wed, Thu, Fri
        $now = date("H:i");
        $time_plus_30 = date("H:i", strtotime("+30 minutes"));

        // 🔹 Fetch all classes happening in the next 30 minutes
        $sql = "SELECT * FROM timetable
                WHERE day = ?
                AND STR_TO_DATE(SUBSTRING_INDEX(time_slot, '-', 1), '%H:%i')
                    BETWEEN STR_TO_DATE(?, '%H:%i') AND STR_TO_DATE(?, '%H:%i')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $day, $now, $time_plus_30);
        $stmt->execute();
        $result = $stmt->get_result();

        // 🔹 To prevent duplicate notifications
        $already_sent = [];
        $sent_count = 0;

        while ($class = $result->fetch_assoc()) {
            $semester = $class['class_name']; // e.g. BCS-01, BSE-01
            $course   = $class['course'];
            $faculty  = $class['faculty'];
            $room     = $class['room'];
            $time     = $class['time_slot'];

            // 🔹 Check if we already sent for this semester+course+time
            $key = $semester . "_" . $course . "_" . $time;
            if (in_array($key, $already_sent)) {
                continue;
            }
            $already_sent[] = $key;

            // 🔹 Fetch all students of that semester
            $sql2 = "SELECT DISTINCT email FROM students WHERE semester = ?";
            $stmt2 = $conn->prepare($sql2);
            $stmt2->bind_param("s", $semester);
            $stmt2->execute();
            $students = $stmt2->get_result();

            while ($student = $students->fetch_assoc()) {
                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host = "smtp.gmail.com";  // Or your mail server
                    $mail->SMTPAuth = true;
                    $mail->Username = "m.sufyan5154@gmail.com";
                    $mail->Password = "veny tdpg nnyl pedm"; // Use Gmail App Password
                    $mail->SMTPSecure = "tls";
                    $mail->Port = 587;

                    $mail->setFrom("m.sufyan5154@gmail.com", "CUI Attock Notifications");
                    $mail->addAddress($student['email']);

                    $mail->isHTML(true);
                    $mail->Subject = "Upcoming Class Notification";
                    $mail->Body = "
                        Dear Student,<br><br>
                        You have a class in <b>$course</b> with <b>$faculty</b><br>
                        Room: <b>$room</b><br>
                        Time: <b>$time</b><br><br>
                        Please be on time.<br><br>
                        Regards,<br>
                        Department of CS
                    ";

                    $mail->send();
                    $sent_count++;
                } catch (Exception $e) {
                    error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
                }
            }
        }
        $conn->close();
        $message = "✅ Timetable notifications sent successfully. Total emails sent: $sent_count";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Send Timetable Notifications</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/dashboard.css" rel="stylesheet">
  <link href="css/dashboard_part2.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <span class="navbar-brand project-title"><img src="comsats_logo.png" alt="COMSATS Logo">Comsats University Automation System</span>
    <span class="navbar-brand ms-3">Send Timetable Notifications</span>
    <div class="d-flex">
      <a href="logout.php" class="btn btn-light">Logout</a>
  </div>
</div>
</nav>

<div class="dashboard-container">
  <h2 class="mb-4">Send Timetable Notifications</h2>

  <?php if ($message): ?>
    <div class="alert alert-success"><?php echo $message; ?></div>
  <?php endif; ?>

  <div class="row justify-content-center">
    <div class="col-md-8">
      <div class="card">
        <div class="card-header bg-warning text-dark">Send Notifications</div>
        <div class="card-body">
          <p>This will send email notifications to students for classes starting in the next 30 minutes.</p>
          <form method="POST">
            <button type="submit" name="send_notifications" class="btn btn-primary">Send Timetable Notifications</button>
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
