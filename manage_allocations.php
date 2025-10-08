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

// Handle approval/rejection
if (isset($_POST['action']) && isset($_POST['allocation_id'])) {
    $allocationId = $_POST['allocation_id'];
    $action = $_POST['action'];
    $headId = $_SESSION['user_id'];
    
    if ($action === 'approve') {
        $stmt = $conn->prepare("UPDATE class_allocations SET status = 'approved', approved_by = ?, approved_at = NOW() WHERE id = ?");
        $stmt->bind_param("ii", $headId, $allocationId);
        
        if ($stmt->execute()) {
            // Get allocation details for updating room_schedule
            $detailsQuery = "SELECT * FROM class_allocations WHERE id = $allocationId";
            $detailsResult = $conn->query($detailsQuery);
            if ($detailsResult && $detailsResult->num_rows > 0) {
                $allocation = $detailsResult->fetch_assoc();
                
                // Update room_schedule to mark as allocated and remove from free list
                $updateRoom = $conn->prepare("UPDATE room_schedule SET is_allocated = TRUE, allocated_by = ?, allocated_at = NOW(), class_name = ?, subject = ?, teacher = ? WHERE room_name = ? AND day_of_week = ? AND slot_number = ?");
                $facultyName = $allocation['faculty_name'] ?? 'Faculty';
                $updateRoom->bind_param("issssssi", $allocation['faculty_id'], $allocation['class_name'], $allocation['course_name'], $facultyName, $allocation['room_name'], $allocation['day_of_week'], $allocation['slot_number']);
                $updateRoom->execute();
                
                // Update timetable
                $updateTimetable = $conn->prepare("UPDATE timetable SET course = ?, faculty_id = ?, room_name = ? WHERE class_name = ? AND day = ? AND time_slot = ?");
                $dayCode = array_search($allocation['day_of_week'], ['Monday' => 'Mo', 'Tuesday' => 'Tu', 'Wednesday' => 'We', 'Thursday' => 'Th', 'Friday' => 'Fr']);
                $updateTimetable->bind_param("sissss", $allocation['course_name'], $allocation['faculty_id'], $allocation['room_name'], $allocation['class_name'], $dayCode, $allocation['slot_number']);
                $updateTimetable->execute();
                
                // Log the approval
                $logStmt = $conn->prepare("INSERT INTO room_allocation_log (room_name, day_of_week, slot_number, faculty_id, class_name, course_name, action, timestamp) VALUES (?, ?, ?, ?, ?, ?, 'APPROVED', NOW())");
                $logStmt->bind_param("ssiisss", $allocation['room_name'], $allocation['day_of_week'], $allocation['slot_number'], $allocation['faculty_id'], $allocation['class_name'], $allocation['course_name']);
                $logStmt->execute();
            }
            
            $message = "Room allocation approved successfully! The room has been removed from the free room list.";
            $messageType = "success";
        } else {
            $message = "Error approving allocation.";
            $messageType = "danger";
        }
    } elseif ($action === 'reject') {
        $stmt = $conn->prepare("UPDATE class_allocations SET status = 'rejected', approved_by = ?, approved_at = NOW() WHERE id = ?");
        $stmt->bind_param("ii", $headId, $allocationId);
        
        if ($stmt->execute()) {
            // Get allocation details for logging
            $detailsQuery = "SELECT * FROM class_allocations WHERE id = $allocationId";
            $detailsResult = $conn->query($detailsQuery);
            if ($detailsResult && $detailsResult->num_rows > 0) {
                $allocation = $detailsResult->fetch_assoc();
                
                // Log the rejection
                $logStmt = $conn->prepare("INSERT INTO room_allocation_log (room_name, day_of_week, slot_number, faculty_id, class_name, course_name, action, timestamp) VALUES (?, ?, ?, ?, ?, ?, 'REJECTED', NOW())");
                $logStmt->bind_param("ssiisss", $allocation['room_name'], $allocation['day_of_week'], $allocation['slot_number'], $allocation['faculty_id'], $allocation['class_name'], $allocation['course_name']);
                $logStmt->execute();
            }
            
            $message = "Room allocation rejected. The room remains available for other bookings.";
            $messageType = "warning";
        } else {
            $message = "Error rejecting allocation.";
            $messageType = "danger";
        }
    }
}

// Get pending allocations
$allocations = [];
$query = "SELECT ca.*, u.name as faculty_name, u.email as faculty_email 
          FROM class_allocations ca 
          LEFT JOIN users u ON ca.faculty_id = u.id 
          WHERE ca.status = 'pending' 
          ORDER BY ca.created_at DESC";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $allocations[] = $row;
    }
}

// Get approved allocations for history
$approvedAllocations = [];
$historyQuery = "SELECT ca.*, u.name as faculty_name, approver.name as approved_by_name 
                 FROM class_allocations ca 
                 LEFT JOIN users u ON ca.faculty_id = u.id 
                 LEFT JOIN users approver ON ca.approved_by = approver.id 
                 WHERE ca.status IN ('approved', 'rejected') 
                 ORDER BY ca.approved_at DESC";
$historyResult = $conn->query($historyQuery);

if ($historyResult && $historyResult->num_rows > 0) {
    while ($row = $historyResult->fetch_assoc()) {
        $approvedAllocations[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Room Allocations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/dashboard.css" rel="stylesheet">
    <link href="css/dashboard_part2.css" rel="stylesheet">
    <style>
        .allocation-card {
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            background: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .allocation-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        
        .status-badge {
            font-size: 0.8em;
            padding: 5px 10px;
        }
        
        .action-buttons {
            margin-top: 15px;
        }
        
        .allocation-details {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin: 10px 0;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            padding: 5px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            font-weight: 600;
            color: #495057;
        }
        
        .detail-value {
            color: #6c757d;
        }
        
        .history-section {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 20px;
            margin-top: 30px;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <span class="navbar-brand project-title">
            <img src="comsats_logo.png" alt="COMSATS Logo">Comsats University Automation System
        </span>
        <span class="navbar-brand ms-3">Manage Room Allocations</span>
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
        
        <div class="row">
            <div class="col-12">
                <div class="allocation-header">
                    <h3><i class="fas fa-clipboard-check"></i> Pending Room Allocation Requests</h3>
                    <p class="mb-0">Review and approve room booking requests from faculty members</p>
                </div>
                
                <?php if (empty($allocations)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                        <h4>No Pending Requests</h4>
                        <p class="text-muted">All room allocation requests have been processed.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($allocations as $allocation): ?>
                        <div class="allocation-card">
                            <div class="row">
                                <div class="col-md-8">
                                    <h5><i class="fas fa-user"></i> <?php echo htmlspecialchars($allocation['faculty_name']); ?></h5>
                                    <p class="text-muted mb-3"><?php echo htmlspecialchars($allocation['faculty_email']); ?></p>
                                    
                                    <div class="allocation-details">
                                        <div class="detail-row">
                                            <span class="detail-label">Course:</span>
                                            <span class="detail-value"><?php echo htmlspecialchars($allocation['course_name']); ?></span>
                                        </div>
                                        <div class="detail-row">
                                            <span class="detail-label">Class:</span>
                                            <span class="detail-value"><?php echo htmlspecialchars($allocation['class_name']); ?></span>
                                        </div>
                                        <div class="detail-row">
                                            <span class="detail-label">Room:</span>
                                            <span class="detail-value"><?php echo htmlspecialchars($allocation['room_name']); ?></span>
                                        </div>
                                        <div class="detail-row">
                                            <span class="detail-label">Day:</span>
                                            <span class="detail-value"><?php echo htmlspecialchars($allocation['day_of_week']); ?></span>
                                        </div>
                                        <div class="detail-row">
                                            <span class="detail-label">Time Slot:</span>
                                            <span class="detail-value">Period <?php echo $allocation['slot_number']; ?></span>
                                        </div>
                                        <div class="detail-row">
                                            <span class="detail-label">Request Date:</span>
                                            <span class="detail-value"><?php echo date('M d, Y H:i', strtotime($allocation['created_at'])); ?></span>
                                        </div>
                                        <?php if ($allocation['notes']): ?>
                                        <div class="detail-row">
                                            <span class="detail-label">Notes:</span>
                                            <span class="detail-value"><?php echo htmlspecialchars($allocation['notes']); ?></span>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="action-buttons">
                                        <form method="post" style="display: inline;">
                                            <input type="hidden" name="allocation_id" value="<?php echo $allocation['id']; ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn btn-success btn-sm w-100 mb-2" 
                                                    onclick="return confirm('Approve this room allocation?')">
                                                <i class="fas fa-check"></i> Approve
                                            </button>
                                        </form>
                                        
                                        <form method="post" style="display: inline;">
                                            <input type="hidden" name="allocation_id" value="<?php echo $allocation['id']; ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn btn-danger btn-sm w-100" 
                                                    onclick="return confirm('Reject this room allocation?')">
                                                <i class="fas fa-times"></i> Reject
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <!-- Allocation History -->
                <?php if (!empty($approvedAllocations)): ?>
                <div class="history-section">
                    <h4><i class="fas fa-history"></i> Allocation History</h4>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Faculty</th>
                                    <th>Course</th>
                                    <th>Room</th>
                                    <th>Day & Time</th>
                                    <th>Status</th>
                                    <th>Approved By</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($approvedAllocations as $history): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($history['faculty_name']); ?></td>
                                        <td><?php echo htmlspecialchars($history['course_name']); ?></td>
                                        <td><?php echo htmlspecialchars($history['room_name']); ?></td>
                                        <td><?php echo htmlspecialchars($history['day_of_week']); ?> - Period <?php echo $history['slot_number']; ?></td>
                                        <td>
                                            <?php if ($history['status'] === 'approved'): ?>
                                                <span class="badge bg-success">Approved</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Rejected</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($history['approved_by_name'] ?? 'System'); ?></td>
                                        <td><?php echo date('M d, Y H:i', strtotime($history['approved_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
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
