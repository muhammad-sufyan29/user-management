<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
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

// Get student's class from their profile
$studentId = $_SESSION['user_id'];
$studentQuery = "SELECT Semester FROM users WHERE id = $studentId";
$studentResult = $conn->query($studentQuery);
$studentClass = '';

if ($studentResult && $studentResult->num_rows > 0) {
    $studentData = $studentResult->fetch_assoc();
    $studentClass = $studentData['Semester'];
}

$timetable = [];
$dayNames = ['Mo' => 'Monday', 'Tu' => 'Tuesday', 'We' => 'Wednesday', 'Th' => 'Thursday', 'Fr' => 'Friday'];
$timeSlots = ['1' => '8:30 - 10:00', '2' => '10:00 - 11:30', '3' => '11:30 - 1:00', '4' => '1:30 - 3:00', '5' => '3:00 - 4:30'];

if ($studentClass) {
    $sql = "SELECT t.*, u.name as faculty_name 
            FROM timetable t 
            LEFT JOIN users u ON t.faculty_id = u.id 
            WHERE t.class_name = '$studentClass' 
            ORDER BY FIELD(t.day, 'Mo', 'Tu', 'We', 'Th', 'Fr'), t.time_slot";
    
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $timetable[$row['day']][$row['time_slot']] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Timetable</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/dashboard.css" rel="stylesheet">
    <link href="css/dashboard_part2.css" rel="stylesheet">
    <style>
        .timetable-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .timetable-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            text-align: center;
        }
        
        .timetable-table {
            margin: 0;
        }
        
        .timetable-table th {
            background-color: #f8f9fa;
            font-weight: 600;
            text-align: center;
            padding: 15px 10px;
            border: 1px solid #dee2e6;
        }
        
        .timetable-table td {
            text-align: center;
            padding: 15px 10px;
            border: 1px solid #dee2e6;
            vertical-align: middle;
        }
        
        .course-cell {
            background-color: #e3f2fd;
            border-radius: 5px;
            padding: 10px;
            margin: 2px;
        }
        
        .course-name {
            font-weight: 600;
            color: #1976d2;
            margin-bottom: 5px;
        }
        
        .course-details {
            font-size: 0.9em;
            color: #666;
        }
        
        .empty-slot {
            background-color: #f8f9fa;
            color: #6c757d;
            font-style: italic;
        }
        
        .time-slot-header {
            background-color: #e9ecef;
            font-weight: 600;
            writing-mode: vertical-rl;
            text-orientation: mixed;
            min-width: 80px;
        }
        
        .day-header {
            background-color: #495057;
            color: white;
            font-weight: 600;
        }
        
        .class-info {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <span class="navbar-brand project-title">
            <img src="comsats_logo.png" alt="COMSATS Logo">Comsats University Automation System
        </span>
        <span class="navbar-brand ms-3">My Timetable</span>
        <div class="d-flex">
            <button onclick="history.back()" class="btn btn-secondary me-2">Go Back</button>
            <a href="logout.php" class="btn btn-light">Logout</a>
        </div>
    </div>
</nav>

<div class="dashboard-container py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12">
                <div class="timetable-container">
                    <div class="timetable-header">
                        <h2><i class="fas fa-calendar-alt"></i> My Class Timetable</h2>
                        <?php if ($studentClass): ?>
                            <p class="mb-0">Class: <strong><?php echo htmlspecialchars($studentClass); ?></strong></p>
                        <?php else: ?>
                            <p class="mb-0 text-warning">Please update your semester information in your profile</p>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($studentClass && !empty($timetable)): ?>
                        <div class="table-responsive">
                            <table class="table timetable-table mb-0">
                                <thead>
                                    <tr>
                                        <th class="time-slot-header">Time Slot</th>
                                        <?php foreach ($dayNames as $dayCode => $dayName): ?>
                                            <th class="day-header"><?php echo $dayName; ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($timeSlots as $slotCode => $slotTime): ?>
                                        <tr>
                                            <td class="time-slot-header">
                                                <div><?php echo $slotTime; ?></div>
                                                <small>Period <?php echo $slotCode; ?></small>
                                            </td>
                                            <?php foreach ($dayNames as $dayCode => $dayName): ?>
                                                <td>
                                                    <?php if (isset($timetable[$dayCode][$slotCode]) && !empty($timetable[$dayCode][$slotCode]['course'])): ?>
                                                        <?php $course = $timetable[$dayCode][$slotCode]; ?>
                                                        <div class="course-cell">
                                                            <div class="course-name"><?php echo htmlspecialchars($course['course']); ?></div>
                                                            <div class="course-details">
                                                                <div><strong>Room:</strong> <?php echo htmlspecialchars($course['room_name'] ?? 'TBA'); ?></div>
                                                                <div><strong>Faculty:</strong> <?php echo htmlspecialchars($course['faculty_name'] ?? 'TBA'); ?></div>
                                                            </div>
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="empty-slot">Free</div>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php elseif ($studentClass): ?>
                        <div class="p-4 text-center">
                            <div class="alert alert-info">
                                <h4>No Timetable Found</h4>
                                <p>No timetable has been created for your class yet. Please contact your department head.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="p-4 text-center">
                            <div class="alert alert-warning">
                                <h4>Profile Information Required</h4>
                                <p>Please update your semester information in your profile to view your timetable.</p>
                                <a href="student_dashboard.php" class="btn btn-primary">Go to Dashboard</a>
                            </div>
                        </div>
                    <?php endif; ?>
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

</body>
</html>


