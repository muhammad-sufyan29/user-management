<?php
// Use central DB connection
include_once __DIR__ . '/../db.php';

// Initialize
$free_rooms = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $day = $_POST['day'];
    $slot = (int) $_POST['slot'];

    // Get all room names
    $all_rooms_result = $conn->query("SELECT DISTINCT room_name FROM room_schedule");
    $all_rooms = [];
    while ($row = $all_rooms_result->fetch_assoc()) {
        $all_rooms[] = $row['room_name'];
    }

    // Get busy rooms (allocated rooms)
    $busy_rooms_result = $conn->query("SELECT DISTINCT room_name FROM room_schedule WHERE day_of_week = '$day' AND slot_number = $slot AND is_allocated = 1");
    $busy_rooms = [];
    while ($row = $busy_rooms_result->fetch_assoc()) {
        $busy_rooms[] = $row['room_name'];
    }

    // Calculate free rooms
    $free_rooms = array_diff($all_rooms, $busy_rooms);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Find Free Rooms</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/dashboard.css" rel="stylesheet">
    <link href="../css/dashboard_part2.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <span class="navbar-brand project-title"><img src="../comsats_logo.png" alt="COMSATS Logo">Comsats University Automation System</span>
    <span class="navbar-brand ms-3">Find Free Rooms</span>
    <div class="d-flex">
      <button onclick="history.back()" class="btn btn-secondary me-2">Go Back</button>
      <a href="../logout.php" class="btn btn-light">Logout</a>
    </div>
  </div>
 </nav>

 <div class="dashboard-container py-5">
  <div class="card p-4 shadow-sm">
    <h2 class="mb-4">Free Room Finder</h2>
    <form method="POST" class="row g-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label">Day</label>
            <select name="day" class="form-select" required>
                <option>Monday</option>
                <option>Tuesday</option>
                <option>Wednesday</option>
                <option>Thursday</option>
                <option>Friday</option>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Slot</label>
            <select name="slot" class="form-select" required>
                <option value="1">8:30 - 10:00</option>
                <option value="2">10:00 - 11:30</option>
                <option value="3">11:30 - 1:00</option>
                <option value="4">1:30 - 3:00</option>
                <option value="5">3:00 - 4:30</option>
            </select>
        </div>
        <div class="col-md-4">
            <button type="submit" class="btn btn-primary">Check Free Rooms</button>
        </div>
    </form>

        <?php if (!empty($free_rooms)): ?>
    <div class="row mt-4">
      <div class="col-md-6">
        <h3>✅ Available Rooms</h3>
        <?php foreach ($free_rooms as $room): ?>
          <div class="alert alert-success d-flex justify-content-between align-items-center">
            <span><?php echo $room; ?></span>
            <form method="POST" action="accolate_rooms.php" class="m-0">
              <input type="hidden" name="room_name" value="<?php echo htmlspecialchars($room); ?>">
              <input type="hidden" name="day" value="<?php echo htmlspecialchars($_POST['day'] ?? ''); ?>">
              <input type="hidden" name="slot" value="<?php echo htmlspecialchars($_POST['slot'] ?? ''); ?>">
              <button type="submit" class="btn btn-sm btn-success">Allocate</button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $alloc_sql = "SELECT * FROM room_schedule WHERE day_of_week = '$day' AND slot_number = $slot AND is_allocated = 1";
        $alloc_result = $conn->query($alloc_sql);
    ?>
      <div class="col-md-6">
        <h3>📌 Allocated Rooms</h3>
        <?php while ($row = $alloc_result->fetch_assoc()): ?>
          <div class="alert alert-danger d-flex justify-content-between align-items-center" onclick="showDetails('<?php echo $row['room_name']; ?>','<?php echo $row['class_name']; ?>','<?php echo $row['teacher']; ?>')">
            <span><?php echo $row['room_name']; ?></span>
            <span class="badge bg-danger">Allocated</span>
          </div>
        <?php endwhile; ?>
      </div>
    </div>
    <?php } ?>


    <script>
        function selectRoom(room) {
            const confirmBooking = confirm("Do you want to allocate " + room + " for this slot?");
            if (confirmBooking) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'accolate_rooms.php';

                const roomInput = document.createElement('input');
                roomInput.name = 'room_name';
                roomInput.value = room;
                form.appendChild(roomInput);

                const dayInput = document.createElement('input');
                dayInput.name = 'day';
                dayInput.value = "<?php echo $_POST['day']; ?>";
                form.appendChild(dayInput);

                const slotInput = document.createElement('input');
                slotInput.name = 'slot';
                slotInput.value = "<?php echo $_POST['slot']; ?>";
                form.appendChild(slotInput);

                document.body.appendChild(form);
                form.submit();
            }
        }
        function showDetails(room, className, faculty) {
    alert("Room: " + room + "\nClass: " + className + "\nFaculty: " + faculty);
}

    </script>

</body>
</html>
