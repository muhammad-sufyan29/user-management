<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'head') {
    header("Location: index.php");
    exit();
}

require 'vendor/autoload.php'; // PhpSpreadsheet
use PhpOffice\PhpSpreadsheet\IOFactory;

//// DB ////
$host = "localhost";
$user = "root";
$pass = "";
$db   = "user_management";
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) { die("DB connect error: " . $conn->connect_error); }

$message = "";
if (!empty($_FILES['excel_file']['tmp_name'])) {
    $tmp = $_FILES['excel_file']['tmp_name'];
    $spreadsheet = IOFactory::load($tmp);
    $sheet = $spreadsheet->getActiveSheet();
    $rows = $sheet->toArray(null, true, true, true); // preserve empties

    // Clear old schedule
    $conn->query("DELETE FROM exam_schedule");

    // Column mapping from your file
    $NAME_COL = 1;          // index 1 (B)
    $DESIG_COL = 2;         // index 2 (C)
    $SLOT_MAP = [
        1 => ['date'=>3,  'room'=>4],
        2 => ['date'=>5,  'room'=>6],
        3 => ['date'=>7,  'room'=>8],
        4 => ['date'=>9,  'room'=>10],
        5 => ['date'=>11, 'room'=>12],
        6 => ['date'=>13, 'room'=>14],
        7 => ['date'=>15, 'room'=>16],
        8 => ['date'=>17, 'room'=>18],
        9 => ['date'=>19, 'room'=>20],
    ];

    // Data starts at row index 4 (0-based). Using PhpSpreadsheet's array which is 0-based:
    // We'll loop with numeric index.
    for ($i = 4; $i < count($rows); $i++) {
        $row = array_values($rows[$i]); // convert to 0-based numeric keys
        if (!$row) continue;

        $teacher = trim($row[$NAME_COL] ?? '');
        $desig   = trim($row[$DESIG_COL] ?? '');

        if ($teacher === '') continue; // skip empty

        foreach ($SLOT_MAP as $slotNum => $cols) {
            $dateRaw = $row[$cols['date']] ?? null;
            $roomRaw = $row[$cols['room']] ?? null;

            $date = excelToMysqlDate($dateRaw);
            $room = trim((string)$roomRaw);

            if ($date) {
                $stmt = $conn->prepare("INSERT INTO exam_schedule (teacher_name, designation, slot_number, exam_date, room) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("ssiss", $teacher, $desig, $slotNum, $date, $room);
                $stmt->execute();
            }
        }
    }

    $message = "✅ Upload complete. Old schedule deleted, new schedule saved.";
}

function excelToMysqlDate($val) {
    // Accept Excel serial date or string date
    if (is_numeric($val)) {
        $ts = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToTimestamp($val);
        return date('Y-m-d', $ts);
    }
    $t = strtotime($val);
    return $t ? date('Y-m-d', $t) : null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Upload Excel</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/dashboard.css" rel="stylesheet">
  <link href="css/dashboard_part2.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <span class="navbar-brand project-title"><img src="comsats_logo.png" alt="COMSATS Logo">Comsats University Automation System</span>
    <span class="navbar-brand ms-3">Upload Excel</span>
    <div class="d-flex">
        <a href="head_dashboard.php" class="btn btn-light me-2">Back to Dashboard</a>
      <a href="logout.php" class="btn btn-light">Logout</a>
  </div>
</div>
</nav>

<div class="dashboard-container">
  <h2 class="mb-4">Upload Exam Schedule Excel</h2>

  <?php if ($message): ?>
    <div class="alert alert-success"><?php echo $message; ?></div>
  <?php endif; ?>

  <div class="row justify-content-center">
    <div class="col-md-8">
      <div class="card">
        <div class="card-header bg-info text-white">Upload Excel File</div>
        <div class="card-body">
          <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
              <label for="excel_file" class="form-label">Select Excel File (.xls or .xlsx):</label>
              <input type="file" name="excel_file" id="excel_file" class="form-control" accept=".xls,.xlsx" required>
            </div>
            <button type="submit" class="btn btn-primary">Upload & Save</button>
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
