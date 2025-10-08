<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $feedback_id = $_POST['feedback_id'];

    // Use a hardcoded Head ID for simplicity, or pass through URL or form
    $head_id = 1; // Example, replace with actual ID from the system

    // Update the feedback status and who viewed it
    $query = "UPDATE feedback SET status = 'Viewed', viewed_by = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $head_id, $feedback_id);
    
    if ($stmt->execute()) {
        echo "Feedback updated successfully.";
    } else {
        echo "Error updating feedback: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
}
?>
