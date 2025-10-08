<?php
if ($_FILES['timetable_pdf']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = 'uploads/';
    $pdf_name = basename($_FILES['timetable_pdf']['name']);
    $target_path = $upload_dir . $pdf_name;

    if (!file_exists($upload_dir)) mkdir($upload_dir);

    if (move_uploaded_file($_FILES['timetable_pdf']['tmp_name'], $target_path)) {
        // Run Python parser
        $command = escapeshellcmd("python parse_timetable.py $target_path");
        $output = shell_exec($command);
        $data = json_decode($output, true);

        // DB connection
        include_once __DIR__ . '/../db.php';

        // Delete old records
        $conn->query("DELETE FROM room_schedule");

        // Insert new records
        foreach ($data as $row) {
            $stmt = $conn->prepare("INSERT INTO room_schedule (room_name, day_of_week, slot_number, class_name, subject, teacher) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssisss", $row['room_name'], $row['day_of_week'], $row['slot_number'], $row['class_name'], $row['subject'], $row['teacher']);
            $stmt->execute();
        }

        echo "<script>alert('Room timetable uploaded successfully'); window.location.href='upload_room_timetable.php';</script>";
    }
} else {
    echo "Upload error: " . $_FILES['timetable_pdf']['error'];
}
