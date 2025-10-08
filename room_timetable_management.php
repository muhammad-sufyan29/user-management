<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'head') {
    header("Location: login.php");
    exit();
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "user_management";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$message = '';
$messageType = '';

// Handle PDF upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['room_pdf'])) {
    $targetDir = "uploads/";
    $fileName = basename($_FILES["room_pdf"]["name"]);
    $targetFile = $targetDir . $fileName;
    $fileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
    
    // Check if file is a PDF
    if ($fileType != "pdf") {
        $message = "Sorry, only PDF files are allowed.";
        $messageType = "danger";
    } else {
        // Delete old PDF from folder and DB
        $getOld = $conn->query("SELECT file_name, file_path FROM room_timetables ORDER BY uploaded_at DESC LIMIT 1");
        if ($getOld && $getOld->num_rows > 0) {
            $oldFile = $getOld->fetch_assoc();
            if (file_exists($oldFile['file_path'])) {
                unlink($oldFile['file_path']);
            }
            $conn->query("DELETE FROM room_timetables");
            $conn->query("DELETE FROM room_schedule");
        }
        
        // Upload new file
        if (move_uploaded_file($_FILES["room_pdf"]["tmp_name"], $targetFile)) {
            $fileSize = filesize($targetFile);
            $stmt = $conn->prepare("INSERT INTO room_timetables (file_name, file_path, uploaded_by, file_size, is_processed) VALUES (?, ?, ?, ?, FALSE)");
            $uploadedBy = $_SESSION['user_id'];
            $stmt->bind_param("ssii", $fileName, $targetFile, $uploadedBy, $fileSize);
            
            if ($stmt->execute()) {
                // Trigger Python script to parse the PDF
                $cmd = escapeshellcmd("python room/parse_pdf.py " . $targetFile);
                $output = shell_exec($cmd);
                
                // Update processing status
                $conn->query("UPDATE room_timetables SET is_processed = TRUE WHERE file_path = '$targetFile'");
                
                $message = "Room timetable uploaded and processed successfully!";
                $messageType = "success";
            } else {
                $message = "Database error occurred.";
                $messageType = "danger";
            }
        } else {
            $message = "Sorry, there was an error uploading your file.";
            $messageType = "danger";
        }
    }
}

// Get uploaded files history
$uploadHistory = [];
$historyQuery = "SELECT rt.*, u.name as uploaded_by_name 
                 FROM room_timetables rt 
                 LEFT JOIN users u ON rt.uploaded_by = u.id 
                 ORDER BY rt.uploaded_at DESC";
$historyResult = $conn->query($historyQuery);

if ($historyResult && $historyResult->num_rows > 0) {
    while ($row = $historyResult->fetch_assoc()) {
        $uploadHistory[] = $row;
    }
}

// Get room statistics
$roomStats = [];
$statsQuery = "SELECT 
                COUNT(*) as total_rooms,
                SUM(CASE WHEN is_allocated = TRUE THEN 1 ELSE 0 END) as allocated_rooms,
                SUM(CASE WHEN is_allocated = FALSE THEN 1 ELSE 0 END) as free_rooms
               FROM room_schedule";
$statsResult = $conn->query($statsQuery);
if ($statsResult && $statsResult->num_rows > 0) {
    $roomStats = $statsResult->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Timetable Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/dashboard.css" rel="stylesheet">
    <link href="css/dashboard_part2.css" rel="stylesheet">
    <style>
        .upload-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .stats-container {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            margin: 10px 0;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .file-history {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 20px;
        }
        
        .file-item {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            background: #f8f9fa;
        }
        
        .file-name {
            font-weight: 600;
            color: #495057;
        }
        
        .file-meta {
            font-size: 0.9em;
            color: #6c757d;
            margin-top: 5px;
        }
        
        .upload-area {
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 40px;
            text-align: center;
            background: #f8f9fa;
            transition: all 0.3s ease;
        }
        
        .upload-area:hover {
            border-color: #007bff;
            background: #e3f2fd;
        }
        
        .upload-area.dragover {
            border-color: #007bff;
            background: #e3f2fd;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <span class="navbar-brand project-title">
            <img src="comsats_logo.png" alt="COMSATS Logo">Comsats University Automation System
        </span>
        <span class="navbar-brand ms-3">Room Timetable Management</span>
        <div class="d-flex">
            <button onclick="history.back()" class="btn btn-secondary me-2">Go Back</button>
            <a href="logout.php" class="btn btn-light">Logout</a>
        </div>
    </div>
</nav>

<div class="dashboard-container py-5">
    <div class="container">
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Room Statistics -->
        <?php if (!empty($roomStats)): ?>
        <div class="stats-container">
            <h3 class="mb-4"><i class="fas fa-chart-bar"></i> Room Availability Statistics</h3>
            <div class="row">
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $roomStats['total_rooms']; ?></div>
                        <div>Total Room Slots</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $roomStats['allocated_rooms']; ?></div>
                        <div>Allocated Rooms</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $roomStats['free_rooms']; ?></div>
                        <div>Available Rooms</div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Upload Section -->
        <div class="upload-container">
            <h3 class="mb-4"><i class="fas fa-upload"></i> Upload Room Timetable PDF</h3>
            
            <div class="upload-area" id="uploadArea">
                <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                <h5>Drag & Drop PDF File Here</h5>
                <p class="text-muted">or click to browse</p>
            </div>
            
            <form method="post" enctype="multipart/form-data" id="uploadForm" style="display: none;">
                <input type="file" name="room_pdf" id="fileInput" accept="application/pdf" required>
                <button type="submit" class="btn btn-primary mt-3">
                    <i class="fas fa-upload"></i> Upload Timetable
                </button>
            </form>
            
            <div class="mt-3">
                <small class="text-muted">
                    <i class="fas fa-info-circle"></i> 
                    Upload a PDF file containing room availability information. The system will automatically parse the data.
                </small>
            </div>
        </div>
        
        <!-- Upload History -->
        <?php if (!empty($uploadHistory)): ?>
        <div class="file-history">
            <h4 class="mb-4"><i class="fas fa-history"></i> Upload History</h4>
            <?php foreach ($uploadHistory as $file): ?>
                <div class="file-item">
                    <div class="file-name">
                        <i class="fas fa-file-pdf text-danger"></i>
                        <?php echo htmlspecialchars($file['file_name']); ?>
                        <?php if ($file['is_processed']): ?>
                            <span class="badge bg-success ms-2">Processed</span>
                        <?php else: ?>
                            <span class="badge bg-warning ms-2">Processing</span>
                        <?php endif; ?>
                    </div>
                    <div class="file-meta">
                        <strong>Uploaded by:</strong> <?php echo htmlspecialchars($file['uploaded_by_name'] ?? 'Unknown'); ?> | 
                        <strong>Date:</strong> <?php echo date('M d, Y H:i', strtotime($file['uploaded_at'])); ?> | 
                        <strong>Size:</strong> <?php echo number_format($file['file_size'] / 1024, 2); ?> KB
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-eye fa-2x text-primary mb-3"></i>
                        <h5>View Room Schedule</h5>
                        <p class="text-muted">Check current room allocations and availability</p>
                        <a href="room/find_free_rooms.php" class="btn btn-outline-primary">View Schedule</a>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="fas fa-users fa-2x text-success mb-3"></i>
                        <h5>Manage Allocations</h5>
                        <p class="text-muted">Approve or manage room booking requests</p>
                        <a href="manage_allocations.php" class="btn btn-outline-success">Manage</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<footer class="footer">
    &copy; 2024 COMSATS University. All rights reserved.
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const uploadArea = document.getElementById('uploadArea');
    const fileInput = document.getElementById('fileInput');
    const uploadForm = document.getElementById('uploadForm');
    
    // Click to upload
    uploadArea.addEventListener('click', function() {
        fileInput.click();
    });
    
    // File selection
    fileInput.addEventListener('change', function() {
        if (this.files.length > 0) {
            const fileName = this.files[0].name;
            uploadArea.innerHTML = `
                <i class="fas fa-file-pdf fa-3x text-danger mb-3"></i>
                <h5>Selected: ${fileName}</h5>
                <p class="text-muted">Ready to upload</p>
            `;
            uploadForm.style.display = 'block';
        }
    });
    
    // Drag and drop
    uploadArea.addEventListener('dragover', function(e) {
        e.preventDefault();
        this.classList.add('dragover');
    });
    
    uploadArea.addEventListener('dragleave', function(e) {
        e.preventDefault();
        this.classList.remove('dragover');
    });
    
    uploadArea.addEventListener('drop', function(e) {
        e.preventDefault();
        this.classList.remove('dragover');
        
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            fileInput.files = files;
            const fileName = files[0].name;
            uploadArea.innerHTML = `
                <i class="fas fa-file-pdf fa-3x text-danger mb-3"></i>
                <h5>Selected: ${fileName}</h5>
                <p class="text-muted">Ready to upload</p>
            `;
            uploadForm.style.display = 'block';
        }
    });
});
</script>

</body>
</html>


