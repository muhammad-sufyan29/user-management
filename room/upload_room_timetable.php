<?php
// Upload and process Room Availability PDF (self-contained page in /room)
session_start();
include_once __DIR__ . '/../db.php';
include_once __DIR__ . '/../pdf_room_processor.php';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['room_pdf'])) {
    $targetDir = __DIR__ . '/../uploads/';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $fileName = basename($_FILES['room_pdf']['name']);
    $targetFile = $targetDir . $fileName;
    $ext = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

    if ($ext !== 'pdf') {
        $message = 'Only PDF files are allowed.';
        $messageType = 'danger';
    } else {
        // Remove previous PDF and data
        $getOld = $conn->query("SELECT file_path FROM room_timetables ORDER BY uploaded_at DESC LIMIT 1");
        if ($getOld && $getOld->num_rows > 0) {
            $old = $getOld->fetch_assoc();
            if (!empty($old['file_path']) && file_exists($old['file_path'])) {
                @unlink($old['file_path']);
            }
            $conn->query("DELETE FROM room_timetables");
            $conn->query("DELETE FROM room_schedule");
        }

        if (move_uploaded_file($_FILES['room_pdf']['tmp_name'], $targetFile)) {
            $fileSize = filesize($targetFile);
            $stmt = $conn->prepare("INSERT INTO room_timetables (file_name, file_path, uploaded_by, file_size, is_processed) VALUES (?, ?, ?, ?, FALSE)");
            $uploadedBy = $_SESSION['user_id'] ?? null;
            $stmt->bind_param('ssii', $fileName, $targetFile, $uploadedBy, $fileSize);
            if ($stmt->execute()) {
                $result = processRoomPDFToDatabase($targetFile, $conn);
                if (!empty($result['success'])) {
                    $conn->query("UPDATE room_timetables SET is_processed = TRUE WHERE file_path = '" . $conn->real_escape_string($targetFile) . "'");
                    $message = 'Room PDF uploaded and processed. Rooms: ' . ($result['rooms_found'] ?? 0) . ', Slots: ' . ($result['rooms_processed'] ?? 0) . ', Occupied: ' . ($result['occupied_slots_found'] ?? 0) . '.';
                    $messageType = 'success';
                } else {
                    $message = 'PDF uploaded but processing failed: ' . ($result['error'] ?? 'Unknown error');
                    $messageType = 'warning';
                }
            } else {
                $message = 'Database error while saving file metadata.';
                $messageType = 'danger';
            }
        } else {
            $message = 'Error uploading file.';
            $messageType = 'danger';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Upload Room Availability PDF</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/dashboard.css" rel="stylesheet">
    <link href="../css/dashboard_part2.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <span class="navbar-brand project-title"><img src="../comsats_logo.png" alt="COMSATS Logo">Comsats University Automation System</span>
    <span class="navbar-brand ms-3">Upload Room Availability PDF</span>
    <div class="d-flex">
      <button onclick="history.back()" class="btn btn-secondary me-2">Go Back</button>
      <a href="../logout.php" class="btn btn-light">Logout</a>
    </div>
  </div>
</nav>

<div class="dashboard-container py-5">
  <div class="card p-4 shadow-sm">
    <h2 class="mb-4">Upload Room Availability PDF</h2>

    <?php if (!empty($message)): ?>
      <div class="alert alert-<?= htmlspecialchars($messageType) ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="row g-3">
      <div class="col-md-8">
        <input type="file" name="room_pdf" class="form-control" accept="application/pdf" required>
      </div>
      <div class="col-md-4">
        <button type="submit" class="btn btn-success">Upload & Process</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
