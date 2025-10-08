<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'head') {
    header("Location: index.php");
    exit();
}

$message = "";
if (isset($_POST['send_notifications'])) {
    //// PHPMailer ////
    use PHPMailer\PHPMailer\PHPMailer;
    use PHPMailer\PHPMailer\Exception;

    require __DIR__ . '/phpmailer/src/Exception.php';
    require __DIR__ . '/phpmailer/src/PHPMailer.php';
    require __DIR__ . '/phpmailer/src/SMTP.php';

    //// DB ////
    $host = "localhost";
    $user = "root";
    $pass = "";
    $db   = "user_management";
    $conn = new mysqli($host, $user, $pass, $db);
    if ($conn->connect_error) {
        $message = "DB connect error: " . $conn->connect_error;
    } else {
        function sendEmail($to, $subj, $html) {
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'm.sufyan5154@gmail.com';     // your Gmail
                $mail->Password   = 'veny tdpg nnyl pedm';// Gmail App Password (NOT your Gmail pwd)
                $mail->SMTPSecure = 'tls';
                $mail->Port       = 587;

                $mail->setFrom('m.sufyan5154@gmail.com', 'Exam Notifications');
                $mail->addAddress($to);

                $mail->isHTML(true);
                $mail->Subject = $subj;
                $mail->Body    = $html;

                $mail->send();
                return true;
            } catch (Exception $e) {
                // Optionally log $mail->ErrorInfo
                return false;
            }
        }

        // We notify 24 hours in advance by DATE (the day before)
        // => any hour cron runs on the previous day will send once.
        $targetDate = date('Y-m-d', strtotime('+1 day'));

        // Join with users by normalized name (trim + lowercase)
        $sql = "
        SELECT s.id, s.teacher_name, s.slot_number, s.exam_date, s.room, u.email
        FROM exam_schedule s
        JOIN users u
          ON LOWER(TRIM(s.teacher_name)) = LOWER(TRIM(u.name))
        WHERE s.notified = 0
          AND s.exam_date = ?
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $targetDate);
        $stmt->execute();
        $res = $stmt->get_result();

        $sent_count = 0;
        while ($row = $res->fetch_assoc()) {
            if (empty($row['email'])) continue;

            $subject = "Exam Reminder - " . date('D, d M Y', strtotime($row['exam_date']));
            $body = "
              Dear {$row['teacher_name']},<br><br>
              This is a reminder that you have an exam <b>tomorrow</b>.<br>
              <b>Date:</b> {$row['exam_date']}<br>
              <b>Slot:</b> {$row['slot_number']}<br>
              <b>Room:</b> {$row['room']}<br><br>
              Please be on time.<br><br>
              Regards,<br>
              Exam Committee
            ";

            if (sendEmail($row['email'], $subject, $body)) {
                // mark notified + log
                $upd = $conn->prepare("UPDATE exam_schedule SET notified = 1 WHERE id = ?");
                $upd->bind_param("i", $row['id']);
                $upd->execute();

                $log = $conn->prepare("INSERT INTO email_logs (schedule_id, to_email) VALUES (?, ?)");
                $log->bind_param("is", $row['id'], $row['email']);
                $log->execute();
                $sent_count++;
            }
        }
        $conn->close();
        $message = "✅ Notification run complete. Total emails sent: $sent_count";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Send Exam Notifications</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/dashboard.css" rel="stylesheet">
  <link href="css/dashboard_part2.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <span class="navbar-brand project-title"><img src="comsats_logo.png" alt="COMSATS Logo">Comsats University Automation System</span>
    <span class="navbar-brand ms-3">Send Exam Notifications</span>
    <div class="d-flex">
      <a href="logout.php" class="btn btn-light">Logout</a>
  </div>
</div>
</nav>

<div class="dashboard-container">
  <h2 class="mb-4">Send Exam Notifications</h2>

  <?php if ($message): ?>
    <div class="alert alert-success"><?php echo $message; ?></div>
  <?php endif; ?>

  <div class="row justify-content-center">
    <div class="col-md-8">
      <div class="card">
        <div class="card-header bg-danger text-white">Send Notifications</div>
        <div class="card-body">
          <p>This will send email reminders to faculty for exams scheduled for tomorrow.</p>
          <form method="POST">
            <button type="submit" name="send_notifications" class="btn btn-primary">Send Exam Notifications</button>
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
