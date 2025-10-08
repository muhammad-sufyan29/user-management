<?php
include_once __DIR__ . '/../db.php';

// Clear allocations from room_schedule
$deleted = $conn->query("UPDATE room_schedule SET is_allocated = 0, class_name = NULL, subject = NULL, teacher = NULL, allocated_by = NULL, allocated_at = NULL");

if ($deleted) {
    echo "All room allocations have been reset.";
} else {
    echo "Error: " . $conn->error;
}
?>
