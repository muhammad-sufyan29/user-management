<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

include 'db.php';

$user_id = $_SESSION['user_id'];

// Get unread message count and latest message
$query = "
    SELECT 
        COUNT(*) as unread_count,
        m.message_text as latest_message,
        u.name as sender_name,
        u.user_type as sender_type
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE m.receiver_id = ? AND m.status = 'sent'
    ORDER BY m.timestamp DESC
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

header('Content-Type: application/json');

if ($data['unread_count'] > 0) {
    echo json_encode([
        'success' => true,
        'hasNotifications' => true,
        'unreadCount' => $data['unread_count'],
        'latestMessage' => [
            'text' => $data['latest_message'],
            'sender' => $data['sender_name'],
            'senderType' => $data['sender_type']
        ]
    ]);
} else {
    echo json_encode([
        'success' => true,
        'hasNotifications' => false,
        'unreadCount' => 0
    ]);
}
?>




