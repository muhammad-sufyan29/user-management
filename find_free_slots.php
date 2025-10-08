<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'faculty') {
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

$days = ['Mo', 'Tu', 'We', 'Th', 'Fr'];
$dayNames = ['Mo' => 'Monday', 'Tu' => 'Tuesday', 'We' => 'Wednesday', 'Th' => 'Thursday', 'Fr' => 'Friday'];
$periods = ['1', '2', '3', '4', '5'];

$freeSlots = [];
$availableRooms = [];

if (isset($_POST['find'])) {
    $selectedClass = $_POST['class_name'];

    foreach ($days as $day) {
        foreach ($periods as $period) {
            $sql = "SELECT course FROM timetable 
                    WHERE class_name = '$selectedClass' 
                    AND day = '$day' 
                    AND time_slot = '$period'";

            $result = $conn->query($sql);

            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $course = trim($row['course']);

                if (empty($course)) {
                    $freeSlots[] = ['day' => $day, 'period' => $period];
                    
                    // Get available rooms for this slot
                    $roomSql = "SELECT room_name FROM room_schedule 
                               WHERE day_of_week = '{$dayNames[$day]}' 
                               AND slot_number = '$period' 
                               AND is_allocated = FALSE";
                    $roomResult = $conn->query($roomSql);
                    
                    $rooms = [];
                    while ($roomRow = $roomResult->fetch_assoc()) {
                        $rooms[] = $roomRow['room_name'];
                    }
                    
                    $availableRooms[$day . '_' . $period] = $rooms;
                }
            } else {
                $freeSlots[] = ['day' => $day, 'period' => $period];
                
                // Get available rooms for this slot
                $roomSql = "SELECT room_name FROM room_schedule 
                           WHERE day_of_week = '{$dayNames[$day]}' 
                           AND slot_number = '$period' 
                           AND is_allocated = FALSE";
                $roomResult = $conn->query($roomSql);
                
                $rooms = [];
                while ($roomRow = $roomResult->fetch_assoc()) {
                    $rooms[] = $roomRow['room_name'];
                }
                
                $availableRooms[$day . '_' . $period] = $rooms;
            }
        }
    }
}

// Handle room booking
if (isset($_POST['book_room'])) {
    $day = $_POST['day'];
    $period = $_POST['period'];
    $roomName = $_POST['room_name'];
    $courseName = $_POST['course_name'];
    $className = $_POST['class_name'];
    $facultyId = $_SESSION['user_id'];
    
    // Insert into class_allocations
    $stmt = $conn->prepare("INSERT INTO class_allocations (faculty_id, class_name, course_name, room_name, day_of_week, slot_number, allocation_date, status) VALUES (?, ?, ?, ?, ?, ?, CURDATE(), 'pending')");
    $stmt->bind_param("issssi", $facultyId, $className, $courseName, $roomName, $dayNames[$day], $period);
    
    if ($stmt->execute()) {
        // Update room_schedule to mark as allocated
        $updateStmt = $conn->prepare("UPDATE room_schedule SET is_allocated = TRUE, allocated_by = ?, allocated_at = NOW(), class_name = ?, subject = ?, teacher = ? WHERE room_name = ? AND day_of_week = ? AND slot_number = ?");
        $facultyName = $_SESSION['user_name'] ?? 'Faculty';
        $updateStmt->bind_param("issssssi", $facultyId, $className, $courseName, $facultyName, $roomName, $dayNames[$day], $period);
        $updateStmt->execute();
        
        // Update timetable
        $timetableStmt = $conn->prepare("UPDATE timetable SET course = ?, faculty_id = ?, room_name = ? WHERE class_name = ? AND day = ? AND time_slot = ?");
        $timetableStmt->bind_param("sissss", $courseName, $facultyId, $roomName, $className, $day, $period);
        $timetableStmt->execute();
        
        // Log the allocation for tracking
        $logStmt = $conn->prepare("INSERT INTO room_allocation_log (room_name, day_of_week, slot_number, faculty_id, class_name, course_name, action, timestamp) VALUES (?, ?, ?, ?, ?, ?, 'BOOKED', NOW())");
        $logStmt->bind_param("ssiisss", $roomName, $dayNames[$day], $period, $facultyId, $className, $courseName);
        $logStmt->execute();
        
        echo "<script>alert('Room booking request submitted successfully! The room will be marked as allocated once approved.'); window.location.href='find_free_slots.php';</script>";
    } else {
        echo "<script>alert('Error booking room. Please try again.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Find Free Slots</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/dashboard.css" rel="stylesheet">
  <link href="css/dashboard_part2.css" rel="stylesheet">
  <style>
    /* Force modal to be on top of any custom overlays */
    .modal { z-index: 99999 !important; pointer-events: auto !important; }
    .modal-backdrop { z-index: 99998 !important; }
    .modal-backdrop.show { opacity: 0.5; }
  </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <span class="navbar-brand project-title"><img src="comsats_logo.png" alt="COMSATS Logo">Comsats University Automation System</span>
    <span class="navbar-brand ms-3">Find Free Slots</span>
    <div class="d-flex">
      <button onclick="history.back()" class="btn btn-secondary me-2">Go Back</button>
      <a href="logout.php" class="btn btn-light">Logout</a>
    </div>
  </div>
</nav>

<div class="dashboard-container py-5">
  <h2 class="text-center mb-5">Find Free Slots</h2>

  <form method="post" class="card p-4 shadow-sm mb-4">
      <div class="mb-3">
          <label for="class_select" class="form-label">Class</label>
          <select name="class_name" id="class_select" class="form-select" required>
              <option value="">-- Select Class --</option>
              <?php
              $classSql = "SELECT DISTINCT class_name FROM timetable ORDER BY class_name ASC";
              $classResult = $conn->query($classSql);
              while ($row = $classResult->fetch_assoc()) {
                  echo "<option value='".htmlspecialchars($row['class_name'])."'>".htmlspecialchars($row['class_name'])."</option>";
              }
              ?>
          </select>
      </div>
      <button type="submit" name="find" class="btn btn-primary">Find Free Slots</button>
  </form>

  <?php if (!empty($freeSlots)) { ?>
      <h3 class="mt-5 mb-3">Available Free Slots for <?php echo htmlspecialchars($selectedClass); ?></h3>
      <div class="table-responsive">
          <table class="table table-bordered text-center">
              <thead class="table-dark">
                  <tr>
                      <th>Day</th>
                      <th>Period</th>
                      <th>Available Rooms</th>
                      <th>Action</th>
                  </tr>
              </thead>
              <tbody>
                  <?php foreach ($freeSlots as $slot) { 
                      $slotKey = $slot['day'] . '_' . $slot['period'];
                      $rooms = isset($availableRooms[$slotKey]) ? $availableRooms[$slotKey] : [];
                  ?>
                      <tr>
                          <td><?php echo htmlspecialchars($dayNames[$slot['day']]); ?></td>
                          <td><?php echo "Period " . htmlspecialchars($slot['period']); ?></td>
                          <td>
                              <?php if (!empty($rooms)) { ?>
                                  <select class="form-select form-select-sm" id="room_<?php echo $slotKey; ?>">
                                      <option value="">Select Room</option>
                                      <?php foreach ($rooms as $room) { ?>
                                          <option value="<?php echo htmlspecialchars($room); ?>"><?php echo htmlspecialchars($room); ?></option>
                                      <?php } ?>
                                  </select>
                              <?php } else { ?>
                                  <span class="text-muted">No rooms available</span>
                              <?php } ?>
                          </td>
                          <td>
                              <?php if (!empty($rooms)) { ?>
                                  <button class="btn btn-sm btn-primary" onclick="bookRoom('<?php echo $slot['day']; ?>', '<?php echo $slot['period']; ?>', '<?php echo $selectedClass; ?>')">
                                      Book Room
                                  </button>
                              <?php } else { ?>
                                  <span class="text-muted">-</span>
                              <?php } ?>
                          </td>
                      </tr>
                  <?php } ?>
              </tbody>
          </table>
      </div>
  <?php } ?>

  <!-- Room Booking Modal -->
  <div class="modal fade" id="bookingModal" tabindex="-1" aria-labelledby="bookingModalLabel" aria-hidden="true" role="dialog" aria-modal="true">
      <div class="modal-dialog">
          <div class="modal-content">
              <div class="modal-header">
                  <h5 class="modal-title" id="bookingModalLabel">Book Room</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <form method="post" id="bookingForm">
                  <div class="modal-body">
                      <input type="hidden" name="book_room" value="1">
                      <input type="hidden" name="day" id="modal_day">
                      <input type="hidden" name="period" id="modal_period">
                      <input type="hidden" name="class_name" id="modal_class">
                      <input type="hidden" name="room_name" id="modal_room">
                      
                      <div class="mb-3">
                          <label for="course_name" class="form-label">Course Name</label>
                          <input type="text" class="form-control" name="course_name" id="course_name" required>
                      </div>
                      
                      <div class="mb-3">
                          <label class="form-label">Booking Details</label>
                          <div class="alert alert-info">
                              <strong>Day:</strong> <span id="modal_day_display"></span><br>
                              <strong>Period:</strong> <span id="modal_period_display"></span><br>
                              <strong>Room:</strong> <span id="modal_room_display"></span><br>
                              <strong>Class:</strong> <span id="modal_class_display"></span>
                          </div>
                      </div>
                  </div>
                  <div class="modal-footer">
                      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="bookingCancelBtn" form="bookingForm">Cancel</button>
                      <button type="submit" class="btn btn-primary" id="bookingConfirmBtn" form="bookingForm">Confirm Booking</button>
                  </div>
              </form>
          </div>
      </div>
  </div>

  <div class="text-center mt-4">
  </div>
  <button class="btn btn-secondary" onclick="history.back()">Go Back</button>
</div>

<footer class="footer">
  &copy; 2024 COMSATS University. All rights reserved.
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Fallback: Ensure buttons are clickable and submit/dismiss work even if backdrop interferes
document.addEventListener('DOMContentLoaded', function() {
  var confirmBtn = document.getElementById('bookingConfirmBtn');
  var cancelBtn = document.getElementById('bookingCancelBtn');
  var form = document.getElementById('bookingForm');
  var modalEl = document.getElementById('bookingModal');
  var modal = null;
  if (modalEl) {
    modal = bootstrap.Modal.getOrCreateInstance(modalEl);
  }
  if (confirmBtn && form) {
    confirmBtn.addEventListener('click', function(e) {
      // let type=submit work, but also force submit for safety
      if (form.checkValidity()) {
        e.preventDefault();
        form.submit();
      }
    });
  }
  if (cancelBtn && modal) {
    cancelBtn.addEventListener('click', function() {
      modal.hide();
    });
  }
});
function bookRoom(day, period, className) {
    const slotKey = day + '_' + period;
    const roomSelect = document.getElementById('room_' + slotKey);
    const selectedRoom = roomSelect ? roomSelect.value : '';
    if (!selectedRoom) {
        alert('Please select a room first.');
        return;
    }

    // Collect course name via simple prompt to avoid modal overlay issues
    const courseName = prompt('Enter course name for this booking:');
    if (!courseName) {
        return; // user cancelled
    }

    // Build and submit a form POST
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '';

    const add = (name, value) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;
        form.appendChild(input);
    };

    add('book_room', '1');
    add('day', day);
    add('period', period);
    add('class_name', className);
    add('room_name', selectedRoom);
    add('course_name', courseName);

    document.body.appendChild(form);
    form.submit();
}
</script>
