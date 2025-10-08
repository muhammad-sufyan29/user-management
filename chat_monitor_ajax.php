<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'head') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

include 'db.php';

$action = $_POST['action'] ?? '';

header('Content-Type: application/json');

switch ($action) {
    case 'get_conversation_messages':
        getConversationMessages();
        break;
    case 'get_chat_statistics':
        getChatStatistics();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function getConversationMessages() {
    global $conn;
    
    $conversation_id = intval($_POST['conversation_id'] ?? 0);
    
    if (!$conversation_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid conversation ID']);
        return;
    }
    
    // Get all messages in the conversation
    $query = "
        SELECT 
            m.*,
            u.name as sender_name,
            u.user_type as sender_type
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.id IN (
            SELECT DISTINCT m2.id 
            FROM messages m2
            JOIN conversations c ON (
                (m2.sender_id = c.user1_id AND m2.receiver_id = c.user2_id) OR
                (m2.sender_id = c.user2_id AND m2.receiver_id = c.user1_id)
            )
            WHERE c.id = ?
        )
        ORDER BY m.timestamp ASC
    ";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $conversation_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $messages = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $messages[] = $row;
    }
    
    echo json_encode(['success' => true, 'messages' => $messages]);
    mysqli_stmt_close($stmt);
}

function getChatStatistics() {
    global $conn;
    
    // Get comprehensive chat statistics
    $stats = [];
    
    // Total conversations
    $query = "SELECT COUNT(*) as count FROM conversations";
    $result = mysqli_query($conn, $query);
    $stats['total_conversations'] = mysqli_fetch_assoc($result)['count'];
    
    // Total messages
    $query = "SELECT COUNT(*) as count FROM messages";
    $result = mysqli_query($conn, $query);
    $stats['total_messages'] = mysqli_fetch_assoc($result)['count'];
    
    // Messages today
    $query = "SELECT COUNT(*) as count FROM messages WHERE DATE(timestamp) = CURDATE()";
    $result = mysqli_query($conn, $query);
    $stats['messages_today'] = mysqli_fetch_assoc($result)['count'];
    
    // Messages this week
    $query = "SELECT COUNT(*) as count FROM messages WHERE timestamp >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    $result = mysqli_query($conn, $query);
    $stats['messages_week'] = mysqli_fetch_assoc($result)['count'];
    
    // Active users (users who have sent messages)
    $query = "SELECT COUNT(DISTINCT sender_id) as count FROM messages";
    $result = mysqli_query($conn, $query);
    $stats['active_users'] = mysqli_fetch_assoc($result)['count'];
    
    // Most active conversations
    $query = "
        SELECT 
            c.id,
            u1.name as user1_name,
            u2.name as user2_name,
            COUNT(m.id) as message_count
        FROM conversations c
        JOIN users u1 ON c.user1_id = u1.id
        JOIN users u2 ON c.user2_id = u2.id
        LEFT JOIN messages m ON (
            (m.sender_id = c.user1_id AND m.receiver_id = c.user2_id) OR
            (m.sender_id = c.user2_id AND m.receiver_id = c.user1_id)
        )
        GROUP BY c.id
        ORDER BY message_count DESC
        LIMIT 5
    ";
    $result = mysqli_query($conn, $query);
    $stats['top_conversations'] = mysqli_fetch_all($result, MYSQLI_ASSOC);
    
    echo json_encode(['success' => true, 'statistics' => $stats]);
}
?>




