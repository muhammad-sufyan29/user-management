<?php
include_once __DIR__ . '/../db.php';

$room = $_POST['room_name'];
$day = $_POST['day'];
$slot = (int) $_POST['slot'];
// Derive from session or fallback
session_start();
$class = $_SESSION['class_name'] ?? 'Unknown Class';
$faculty = $_SESSION['user_name'] ?? 'Faculty';

// Check if already allocated in room_schedule
$check = $conn->query("SELECT id FROM room_schedule WHERE room_name='" . $conn->real_escape_string($room) . "' AND day_of_week='" . $conn->real_escape_string($day) . "' AND slot_number=$slot AND is_allocated = 1");
if ($check->num_rows > 0) {
    echo "<script>alert('This slot is already allocated!'); window.location.href='find_free_rooms.php';</script>";
    exit;
}

// Mark allocation in room_schedule; if record exists update, else insert
$exists = $conn->query("SELECT id FROM room_schedule WHERE room_name='" . $conn->real_escape_string($room) . "' AND day_of_week='" . $conn->real_escape_string($day) . "' AND slot_number=$slot");
if ($exists && $exists->num_rows > 0) {
    $stmt = $conn->prepare("UPDATE room_schedule SET is_allocated = 1, class_name = ?, teacher = ? WHERE room_name = ? AND day_of_week = ? AND slot_number = ?");
    $stmt->bind_param("ssssi", $class, $faculty, $room, $day, $slot);
    $stmt->execute();
} else {
    $stmt = $conn->prepare("INSERT INTO room_schedule (room_name, day_of_week, slot_number, class_name, teacher, is_allocated) VALUES (?, ?, ?, ?, ?, 1)");
    $stmt->bind_param("ssiss", $room, $day, $slot, $class, $faculty);
    $stmt->execute();
}

echo "<script>alert('Room allocated successfully!'); window.location.href='find_free_rooms.php';</script>";
?>
