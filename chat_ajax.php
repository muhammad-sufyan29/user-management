<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

include 'db.php';

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

// Simple session validation - don't modify session data
if (empty($user_id) || empty($_SESSION['user_type'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Session expired']);
    exit();
}

header('Content-Type: application/json');

switch ($action) {
    case 'validate_email':
        validateEmail();
        break;
    case 'start_chat':
        startChat();
        break;
    case 'send_message':
        sendMessage();
        break;
    case 'get_messages':
        getMessages();
        break;
    case 'mark_read':
        markMessagesAsRead();
        break;
    case 'check_new_messages':
        checkNewMessages();
        break;
    case 'get_online_status':
        getOnlineStatus();
        break;
    case 'set_offline':
        setOffline();
        break;
    case 'get_conversations':
        getConversations();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function validateEmail() {
    global $conn, $user_id;
    
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        echo json_encode(['success' => false, 'message' => 'Email is required']);
        return;
    }
    
    // Check if email exists in database
    $query = "SELECT id, name, email, user_type FROM users WHERE email = ? AND id != ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "si", $email, $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($user = mysqli_fetch_assoc($result)) {
        echo json_encode([
            'success' => true,
            'user' => $user
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'User not found with this email address'
        ]);
    }
    
    mysqli_stmt_close($stmt);
}

function startChat() {
    global $conn, $user_id;
    
    $other_user_id = intval($_POST['user_id'] ?? 0);
    
    if (!$other_user_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        return;
    }
    
    // Check if conversation already exists
    $query = "SELECT id FROM conversations WHERE (user1_id = ? AND user2_id = ?) OR (user1_id = ? AND user2_id = ?)";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "iiii", $user_id, $other_user_id, $other_user_id, $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) > 0) {
        echo json_encode(['success' => false, 'message' => 'Conversation already exists']);
        mysqli_stmt_close($stmt);
        return;
    }
    
    // Create new conversation
    $query = "INSERT INTO conversations (user1_id, user2_id) VALUES (?, ?)";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $other_user_id);
    
    if (mysqli_stmt_execute($stmt)) {
        echo json_encode(['success' => true, 'message' => 'Chat started successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to start chat']);
    }
    
    mysqli_stmt_close($stmt);
}

function sendMessage() {
    global $conn, $user_id;
    
    $receiver_id = intval($_POST['receiver_id'] ?? 0);
    $message_text = trim($_POST['message'] ?? '');
    
    if (!$receiver_id || empty($message_text)) {
        echo json_encode(['success' => false, 'message' => 'Invalid message data']);
        return;
    }
    
    // Insert message
    $query = "INSERT INTO messages (sender_id, receiver_id, message_text, status) VALUES (?, ?, ?, 'sent')";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "iis", $user_id, $receiver_id, $message_text);
    
    if (mysqli_stmt_execute($stmt)) {
        $message_id = mysqli_insert_id($conn);
        
        // Update conversation
        updateConversation($user_id, $receiver_id, $message_id);
        
        // Check if receiver is online and mark as delivered
        $online_query = "SELECT is_online FROM user_online_status WHERE user_id = ? AND is_online = 1";
        $online_stmt = mysqli_prepare($conn, $online_query);
        mysqli_stmt_bind_param($online_stmt, "i", $receiver_id);
        mysqli_stmt_execute($online_stmt);
        $online_result = mysqli_stmt_get_result($online_stmt);
        
        if (mysqli_num_rows($online_result) > 0) {
            // Receiver is online, mark as delivered
            $update_query = "UPDATE messages SET status = 'delivered' WHERE id = ?";
            $update_stmt = mysqli_prepare($conn, $update_query);
            mysqli_stmt_bind_param($update_stmt, "i", $message_id);
            mysqli_stmt_execute($update_stmt);
            mysqli_stmt_close($update_stmt);
        }
        
        mysqli_stmt_close($online_stmt);
        
        echo json_encode(['success' => true, 'message_id' => $message_id]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to send message']);
    }
    
    mysqli_stmt_close($stmt);
}

function getMessages() {
    global $conn, $user_id;
    
    $other_user_id = intval($_POST['user_id'] ?? 0);
    
    if (!$other_user_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        return;
    }
    
    // Get messages between users
    $query = "
        SELECT m.*, u.name as sender_name, u.user_type as sender_type
        FROM messages m 
        JOIN users u ON m.sender_id = u.id 
        WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.timestamp ASC
    ";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "iiii", $user_id, $other_user_id, $other_user_id, $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $messages = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $messages[] = $row;
    }
    
    echo json_encode(['success' => true, 'messages' => $messages]);
    mysqli_stmt_close($stmt);
}

function markMessagesAsRead() {
    global $conn, $user_id;
    
    $sender_id = intval($_POST['user_id'] ?? 0);
    
    if (!$sender_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        return;
    }
    
    // Mark messages as read
    $query = "UPDATE messages SET status = 'read' WHERE sender_id = ? AND receiver_id = ? AND status IN ('sent', 'delivered')";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $sender_id, $user_id);
    
    if (mysqli_stmt_execute($stmt)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to mark messages as read']);
    }
    
    mysqli_stmt_close($stmt);
}

function checkNewMessages() {
    global $conn, $user_id;
    
    $other_user_id = intval($_POST['user_id'] ?? 0);
    
    if (!$other_user_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        return;
    }
    
    // Check for new messages
    $query = "SELECT COUNT(*) as count FROM messages WHERE sender_id = ? AND receiver_id = ? AND status = 'sent'";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $other_user_id, $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    
    echo json_encode([
        'success' => true,
        'hasNewMessages' => $row['count'] > 0
    ]);
    
    mysqli_stmt_close($stmt);
}

function getOnlineStatus() {
    global $conn, $user_id;
    
    // Get online status of all users in conversations
    $query = "
        SELECT DISTINCT
            CASE 
                WHEN c.user1_id = ? THEN c.user2_id 
                ELSE c.user1_id 
            END as other_user_id,
            COALESCE(s.is_online, 0) as is_online
        FROM conversations c
        LEFT JOIN user_online_status s ON (CASE WHEN c.user1_id = ? THEN c.user2_id ELSE c.user1_id END) = s.user_id
        WHERE c.user1_id = ? OR c.user2_id = ?
    ";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "iiii", $user_id, $user_id, $user_id, $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $onlineUsers = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $onlineUsers[$row['other_user_id']] = (bool)$row['is_online'];
    }
    
    echo json_encode(['success' => true, 'onlineUsers' => $onlineUsers]);
    mysqli_stmt_close($stmt);
}

function setOffline() {
    global $conn, $user_id;
    
    // Set user as offline
    $query = "INSERT INTO user_online_status (user_id, is_online, last_seen) VALUES (?, 0, NOW()) ON DUPLICATE KEY UPDATE is_online = 0, last_seen = NOW()";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    echo json_encode(['success' => true]);
}

function getConversations() {
    global $conn, $user_id;
    
    $query = "
        SELECT DISTINCT
            CASE 
                WHEN c.user1_id = ? THEN c.user2_id 
                ELSE c.user1_id 
            END as other_user_id,
            u.name as other_user_name,
            u.email as other_user_email,
            u.user_type as other_user_type,
            c.last_message_time,
            m.message_text as last_message,
            m.status as last_message_status,
            (SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND sender_id = CASE WHEN c.user1_id = ? THEN c.user2_id ELSE c.user1_id END AND status = 'sent') as unread_count
        FROM conversations c
        JOIN users u ON (CASE WHEN c.user1_id = ? THEN c.user2_id ELSE c.user1_id END) = u.id
        LEFT JOIN messages m ON c.last_message_id = m.id
        WHERE c.user1_id = ? OR c.user2_id = ?
        ORDER BY c.last_message_time DESC, u.name ASC
    ";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "iiiiii", $user_id, $user_id, $user_id, $user_id, $user_id, $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $conversations = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $conversations[] = $row;
    }
    
    echo json_encode(['success' => true, 'conversations' => $conversations]);
    mysqli_stmt_close($stmt);
}

function updateConversation($user1_id, $user2_id, $message_id) {
    global $conn;
    
    // Update or create conversation
    $query = "
        INSERT INTO conversations (user1_id, user2_id, last_message_id, last_message_time) 
        VALUES (?, ?, ?, NOW()) 
        ON DUPLICATE KEY UPDATE 
        last_message_id = VALUES(last_message_id), 
        last_message_time = VALUES(last_message_time)
    ";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "iii", $user1_id, $user2_id, $message_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}
?>
