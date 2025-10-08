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

// Get room status data
$roomStatus = [];
$statusQuery = "SELECT 
                rs.room_name,
                rs.day_of_week,
                rs.slot_number,
                rs.is_allocated,
                rs.class_name,
                rs.subject,
                rs.teacher,
                rs.allocated_at,
                u.name as faculty_name
                FROM room_schedule rs
                LEFT JOIN users u ON rs.allocated_by = u.id
                ORDER BY rs.room_name, FIELD(rs.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'), rs.slot_number";

$statusResult = $conn->query($statusQuery);
if ($statusResult && $statusResult->num_rows > 0) {
    while ($row = $statusResult->fetch_assoc()) {
        $roomStatus[$row['room_name']][$row['day_of_week']][$row['slot_number']] = $row;
    }
}

// Get recent allocation logs
$recentLogs = [];
$logQuery = "SELECT 
             ral.*, 
             u.name as faculty_name
             FROM room_allocation_log ral
             LEFT JOIN users u ON ral.faculty_id = u.id
             ORDER BY ral.timestamp DESC
             LIMIT 20";
$logResult = $conn->query($logQuery);
if ($logResult && $logResult->num_rows > 0) {
    while ($row = $logResult->fetch_assoc()) {
        $recentLogs[] = $row;
    }
}

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
$timeSlots = [
    1 => '8:30 - 10:00',
    2 => '10:00 - 11:30', 
    3 => '11:30 - 1:00',
    4 => '1:30 - 3:00',
    5 => '3:00 - 4:30'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Real-Time Room Status</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/dashboard.css" rel="stylesheet">
    <link href="css/dashboard_part2.css" rel="stylesheet">
    <style>
        .room-status-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .room-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .status-table {
            font-size: 0.9em;
        }
        
        .status-table th {
            background-color: #f8f9fa;
            font-weight: 600;
            text-align: center;
            padding: 10px 5px;
            border: 1px solid #dee2e6;
        }
        
        .status-table td {
            text-align: center;
            padding: 8px 5px;
            border: 1px solid #dee2e6;
            vertical-align: middle;
        }
        
        .allocated {
            background-color: #ffe4e1;
            color: #721c24;
            font-weight: 600;
        }
        
        .free {
            background-color: #d4edda;
            color: #155724;
        }
        
        .room-name {
            font-weight: 600;
            background-color: #e9ecef;
        }
        
        .time-slot-header {
            background-color: #495057;
            color: white;
            font-weight: 600;
            writing-mode: vertical-rl;
            text-orientation: mixed;
            min-width: 60px;
        }
        
        .log-item {
            border-left: 4px solid #007bff;
            padding: 10px;
            margin-bottom: 10px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        
        .log-item.approved {
            border-left-color: #28a745;
        }
        
        .log-item.rejected {
            border-left-color: #dc3545;
        }
        
        .log-item.booked {
            border-left-color: #ffc107;
        }
        
        .auto-refresh {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <span class="navbar-brand project-title">
            <img src="comsats_logo.png" alt="COMSATS Logo">Comsats University Automation System
        </span>
        <span class="navbar-brand ms-3">Real-Time Room Status</span>
        <div class="d-flex">
            <button onclick="history.back()" class="btn btn-secondary me-2">Go Back</button>
            <a href="logout.php" class="btn btn-light">Logout</a>
        </div>
    </div>
</nav>

<div class="dashboard-container py-5">
    <div class="container">
        <!-- Auto-refresh indicator -->
        <div class="auto-refresh">
            <div class="alert alert-info alert-sm">
                <i class="fas fa-sync-alt"></i> Auto-refresh: <span id="refreshTimer">30</span>s
            </div>
        </div>
        
        <div class="room-header">
            <h3><i class="fas fa-chart-line"></i> Real-Time Room Allocation Status</h3>
            <p class="mb-0">Live view of room availability and allocation status</p>
        </div>
        
        <!-- Room Status Tables -->
        <?php if (!empty($roomStatus)): ?>
            <?php foreach ($roomStatus as $roomName => $roomData): ?>
                <div class="room-status-container">
                    <h5><i class="fas fa-door-open"></i> <?php echo htmlspecialchars($roomName); ?></h5>
                    <div class="table-responsive">
                        <table class="table table-bordered status-table">
                            <thead>
                                <tr>
                                    <th class="time-slot-header">Time Slot</th>
                                    <?php foreach ($days as $day): ?>
                                        <th><?php echo $day; ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($timeSlots as $slotNum => $slotTime): ?>
                                    <tr>
                                        <td class="time-slot-header">
                                            <div><?php echo $slotTime; ?></div>
                                            <small>Period <?php echo $slotNum; ?></small>
                                        </td>
                                        <?php foreach ($days as $day): ?>
                                            <td class="<?php echo isset($roomData[$day][$slotNum]) && $roomData[$day][$slotNum]['is_allocated'] ? 'allocated' : 'free'; ?>">
                                                <?php if (isset($roomData[$day][$slotNum]) && $roomData[$day][$slotNum]['is_allocated']): ?>
                                                    <?php $slot = $roomData[$day][$slotNum]; ?>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($slot['class_name'] ?? 'Booked'); ?></strong><br>
                                                        <small><?php echo htmlspecialchars($slot['subject'] ?? ''); ?></small><br>
                                                        <small><i class="fas fa-user"></i> <?php echo htmlspecialchars($slot['faculty_name'] ?? $slot['teacher'] ?? 'Unknown'); ?></small>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="text-success">
                                                        <i class="fas fa-check-circle"></i><br>
                                                        <small>Available</small>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="alert alert-warning">
                <h4>No Room Data Available</h4>
                <p>Please upload a room timetable PDF to see room status information.</p>
                <a href="head_dashboard.php" class="btn btn-primary">Upload PDF</a>
            </div>
        <?php endif; ?>
        
        <!-- Recent Activity Log -->
        <?php if (!empty($recentLogs)): ?>
        <div class="room-status-container">
            <h5><i class="fas fa-history"></i> Recent Room Allocation Activity</h5>
            <?php foreach ($recentLogs as $log): ?>
                <div class="log-item <?php echo strtolower($log['action']); ?>">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <strong><?php echo htmlspecialchars($log['room_name']); ?></strong> - 
                            <?php echo htmlspecialchars($log['day_of_week']); ?> Period <?php echo $log['slot_number']; ?>
                            <br>
                            <small>
                                <?php if ($log['action'] === 'BOOKED'): ?>
                                    <i class="fas fa-clock text-warning"></i> Booking requested by <?php echo htmlspecialchars($log['faculty_name'] ?? 'Unknown'); ?>
                                <?php elseif ($log['action'] === 'APPROVED'): ?>
                                    <i class="fas fa-check text-success"></i> Approved for <?php echo htmlspecialchars($log['class_name'] ?? ''); ?>
                                <?php elseif ($log['action'] === 'REJECTED'): ?>
                                    <i class="fas fa-times text-danger"></i> Rejected
                                <?php endif; ?>
                            </small>
                        </div>
                        <small class="text-muted">
                            <?php echo date('M d, H:i', strtotime($log['timestamp'])); ?>
                        </small>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<footer class="footer">
    &copy; 2024 COMSATS University. All rights reserved.
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>

<script>
// Auto-refresh functionality
let refreshTimer = 30;
const refreshInterval = setInterval(() => {
    refreshTimer--;
    document.getElementById('refreshTimer').textContent = refreshTimer;
    
    if (refreshTimer <= 0) {
        window.location.reload();
    }
}, 1000);

// Manual refresh button
function manualRefresh() {
    window.location.reload();
}

// Add manual refresh button
document.addEventListener('DOMContentLoaded', function() {
    const refreshDiv = document.querySelector('.auto-refresh .alert');
    refreshDiv.style.cursor = 'pointer';
    refreshDiv.onclick = manualRefresh;
    refreshDiv.title = 'Click to refresh now';
});
</script>

</body>
</html>


