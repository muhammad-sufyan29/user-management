<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';


date_default_timezone_set("Asia/Karachi");

// ✅ Connect to database
$conn = new mysqli("localhost", "root", "", "user_management");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ✅ Current day and time
$day = date("D"); // e.g. Mon, Tue, Wed...
$now = date("H:i");
$time_plus_30 = date("H:i", strtotime("+30 minutes"));

// ✅ Fetch classes starting within next 30 minutes
$sql = "
    SELECT * FROM timetable
    WHERE day = ?
    AND STR_TO_DATE(SUBSTRING_INDEX(time_slot, '-', 1), '%H:%i')
        BETWEEN STR_TO_DATE(?, '%H:%i') AND STR_TO_DATE(?, '%H:%i')
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $day, $now, $time_plus_30);
$stmt->execute();
$result = $stmt->get_result();

$already_sent = [];
$sent_count = 0;

while ($class = $result->fetch_assoc()) {
    $semester = $class['class_name'];  // e.g., "BSE-8"
    $course   = $class['course'];
    $faculty  = $class['faculty'];
    $room     = $class['room'];
    $time     = $class['time_slot'];

    // Avoid duplicate notifications for same class
    $key = $semester . "_" . $course . "_" . $time;
    if (in_array($key, $already_sent)) continue;
    $already_sent[] = $key;

    // ✅ Fetch student emails from 'user' table
    $sql2 = "SELECT DISTINCT email, name FROM users WHERE user_type = 'student' AND Semester = ?";
    $stmt2 = $conn->prepare($sql2);
    $stmt2->bind_param("s", $semester);
    $stmt2->execute();
    $students = $stmt2->get_result();

    while ($student = $students->fetch_assoc()) {
        $studentEmail = $student['email'];
        $studentName  = $student['name'];

        $mail = new PHPMailer(true);
        try {
            // ✅ SMTP settings
            $mail->isSMTP();
            $mail->Host = "smtp.gmail.com";
            $mail->SMTPAuth = true;
            $mail->Username = "m.sufyan5154@gmail.com";
            $mail->Password = "veny tdpg nnyl pedm"; // Gmail App Password
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->setFrom("m.sufyan5154@gmail.com", "CUI Attock Notifications");
            $mail->addAddress($studentEmail, $studentName);

            // ✅ Email content
            $mail->isHTML(true);
            $mail->Subject = "Upcoming Class Notification";
            $mail->Body = "
                Dear <b>$studentName</b>,<br><br>
                You have an upcoming class:<br><br>
                <b>Course:</b> $course<br>
                <b>Faculty:</b> $faculty<br>
                <b>Room:</b> $room<br>
                <b>Time:</b> $time<br><br>
                Please be on time.<br><br>
                Regards,<br>
                Department of Computer Science<br>
                <small>This is an automated email. Please do not reply.</small>
            ";

            $mail->send();
            $sent_count++;
        } catch (Exception $e) {
            error_log("Mailer Error ({$studentEmail}): {$mail->ErrorInfo}");
        }
    }
}

$conn->close();
echo "✅ Total student notifications sent: $sent_count\n";
?>
