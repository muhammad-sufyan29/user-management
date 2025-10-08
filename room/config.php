$host = 'localhost';
$db = 'university_system';
$user = 'root';
$pass = '';
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Upload Handler (upload.php)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['room_pdf'])) {
    $targetDir = "uploads/";
    $fileName = basename($_FILES["room_pdf"]["name"]);
    $targetFile = $targetDir . $fileName;

    // Delete old PDF from folder and DB
    $getOld = $conn->query("SELECT file_name FROM room_timetables ORDER BY uploaded_at DESC LIMIT 1");
    if ($getOld && $getOld->num_rows > 0) {
        $oldFile = $getOld->fetch_assoc()['file_name'];
        if (file_exists("uploads/$oldFile")) unlink("uploads/$oldFile");
        $conn->query("DELETE FROM room_timetables");
        $conn->query("DELETE FROM room_schedule");
    }

    // Upload new file
    if (move_uploaded_file($_FILES["room_pdf"]["tmp_name"], $targetFile)) {
        $stmt = $conn->prepare("INSERT INTO room_timetables (file_name, uploaded_by, uploaded_at) VALUES (?, ?, NOW())");
        $uploaded_by = "head1"; // Static for now
        $stmt->bind_param("ss", $fileName, $uploaded_by);
        $stmt->execute();

        // Trigger Python script to parse the PDF
        $cmd = escapeshellcmd("python parse_pdf.py uploads/$fileName");
        shell_exec($cmd);

        echo "<p style='color:green;'>New timetable uploaded and parsed successfully.</p>";
    } else {
        echo "<p style='color:red;'>Upload failed.</p>";
    }
}
?>

<!-- HTML Upload Form -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Upload Room Timetable</title>
    <style>
        body { font-family: Arial; padding: 30px; }
        form { border: 1px solid #ccc; padding: 20px; max-width: 500px; }
        input[type="submit"] { margin-top: 10px; background: green; color: white; padding: 10px 20px; border: none; }
        a { display: block; margin-top: 30px; color: blue; }
    </style>
</head>
<body>
    <h2>Faculty Head - Upload Room Timetable (PDF)</h2>
    <form method="post" enctype="multipart/form-data">
        <label>Select PDF:</label><br>
        <input type="file" name="room_pdf" accept="application/pdf" required><br><br>
        <input type="submit" value="Upload Timetable">
    </form>
    <a href="free_slots.php">Go to Free Slot Finder</a>
</body>
</html>