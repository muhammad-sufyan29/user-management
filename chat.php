<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

include 'db.php';

// Get current user info - simplified approach
$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];
$user_name = $_SESSION['user_name'] ?? 'User';

// Only verify if session data is missing, don't override existing session
if (empty($_SESSION['user_name']) || empty($_SESSION['user_email'])) {
    $verify_query = "SELECT name, email FROM users WHERE id = ?";
    $verify_stmt = mysqli_prepare($conn, $verify_query);
    mysqli_stmt_bind_param($verify_stmt, "i", $user_id);
    mysqli_stmt_execute($verify_stmt);
    $verify_result = mysqli_stmt_get_result($verify_stmt);
    
    if ($verify_result && mysqli_num_rows($verify_result) > 0) {
        $user_data = mysqli_fetch_assoc($verify_result);
        $_SESSION['user_name'] = $user_data['name'];
        $_SESSION['user_email'] = $user_data['email'];
        $user_name = $_SESSION['user_name'];
    }
    
    if (isset($verify_stmt)) {
        mysqli_stmt_close($verify_stmt);
    }
}

// Get all conversations for this user (PRIVATE - only shows conversations where current user is a participant)
$conversations_query = "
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
    WHERE (c.user1_id = ? OR c.user2_id = ?)
    ORDER BY c.last_message_time DESC, u.name ASC
";

$stmt = mysqli_prepare($conn, $conversations_query);
mysqli_stmt_bind_param($stmt, "iiiiii", $user_id, $user_id, $user_id, $user_id, $user_id, $user_id);
mysqli_stmt_execute($stmt);
$conversations_result = mysqli_stmt_get_result($stmt);
$conversations = mysqli_fetch_all($conversations_result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Update user online status
$update_status_query = "INSERT INTO user_online_status (user_id, is_online, last_seen) VALUES (?, 1, NOW()) ON DUPLICATE KEY UPDATE is_online = 1, last_seen = NOW()";
$stmt = mysqli_prepare($conn, $update_status_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat - COMSATS University</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/dashboard.css" rel="stylesheet">
    <link href="css/dashboard_part2.css" rel="stylesheet">
    <style>
        .chat-container {
            background: rgba(40, 42, 48, 0.95);
            backdrop-filter: blur(12px);
            border-radius: 16px;
            box-shadow: 0 16px 48px rgba(0,0,0,0.6);
            max-width: 1200px;
            margin: 2rem auto;
            height: 80vh;
            display: flex;
            overflow: hidden;
        }

        .chat-sidebar {
            width: 350px;
            background: #2c2f36;
            border-right: 1px solid #3a3f4b;
            display: flex;
            flex-direction: column;
        }

        .chat-header {
            background: #3a3f4b;
            padding: 1rem;
            border-bottom: 1px solid #4a4f5b;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .chat-header h5 {
            color: #c0c0c0;
            margin: 0;
            font-weight: 600;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(45deg, #007bff, #28a745);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 16px;
        }

        .search-box {
            padding: 1rem;
            border-bottom: 1px solid #3a3f4b;
        }

        .search-input {
            background: #3a3f4b;
            border: 1px solid #4a4f5b;
            color: #c0c0c0;
            border-radius: 25px;
            padding: 0.5rem 1rem 0.5rem 2.5rem;
        }

        .search-input:focus {
            background: #3a3f4b;
            border-color: #007bff;
            color: #c0c0c0;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }

        .conversations-list {
            flex: 1;
            overflow-y: auto;
            padding: 0;
        }

        .conversation-item {
            padding: 1rem;
            border-bottom: 1px solid #3a3f4b;
            cursor: pointer;
            transition: background-color 0.2s;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .conversation-item:hover {
            background: #3a3f4b;
        }

        .conversation-item.active {
            background: #007bff;
        }

        .conversation-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(45deg, #28a745, #20c997);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 18px;
            position: relative;
        }

        .online-indicator {
            position: absolute;
            bottom: 2px;
            right: 2px;
            width: 12px;
            height: 12px;
            background: #28a745;
            border: 2px solid #2c2f36;
            border-radius: 50%;
        }

        .conversation-info {
            flex: 1;
            min-width: 0;
        }

        .conversation-name {
            color: #c0c0c0;
            font-weight: 600;
            margin: 0 0 4px 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .conversation-last-message {
            color: #6c757d;
            font-size: 0.9rem;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .conversation-meta {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 4px;
        }

        .conversation-time {
            color: #6c757d;
            font-size: 0.8rem;
        }

        .unread-badge {
            background: #dc3545;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: bold;
        }

        .chat-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: #2c2f36;
        }

        .chat-main-header {
            background: #3a3f4b;
            padding: 1rem;
            border-bottom: 1px solid #4a4f5b;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .chat-main-header h5 {
            color: #c0c0c0;
            margin: 0;
            font-weight: 600;
        }

        .chat-messages {
            flex: 1;
            padding: 1rem;
            overflow-y: auto;
            background: linear-gradient(135deg, #2c2f36 0%, #3a3f4b 100%);
        }

        .message {
            margin-bottom: 1rem;
            display: flex;
            align-items: flex-end;
            gap: 8px;
        }

        .message.sent {
            flex-direction: row-reverse;
        }

        .message-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(45deg, #007bff, #28a745);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 12px;
        }

        .message-content {
            max-width: 70%;
            padding: 0.75rem 1rem;
            border-radius: 18px;
            position: relative;
        }

        .message.received .message-content {
            background: #3a3f4b;
            color: #c0c0c0;
        }

        .message.sent .message-content {
            background: #007bff;
            color: white;
        }

        .message-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 4px;
            gap: 5px;
        }

        .message-time {
            font-size: 0.7rem;
            color: #6c757d;
        }

        .message.received .message-meta {
            justify-content: flex-start;
        }

        .message.sent .message-meta {
            justify-content: flex-end;
        }

        .message-text {
            word-wrap: break-word;
            line-height: 1.4;
        }

        .message-sender-info {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 4px;
            font-size: 0.8rem;
        }

        .sender-name {
            font-weight: 600;
            color: #007bff;
        }

        .message.received .sender-name {
            color: #28a745;
        }

        .sender-type-badge {
            font-size: 0.6rem;
            padding: 2px 6px;
            border-radius: 8px;
            font-weight: 500;
            text-transform: uppercase;
        }

        .sender-type-student {
            background: #007bff;
            color: white;
        }

        .sender-type-faculty {
            background: #28a745;
            color: white;
        }

        .sender-type-head {
            background: #dc3545;
            color: white;
        }

        .message.sent .message-sender-info {
            display: flex; /* Show sender info for own messages with "You" badge */
        }

        .badge.bg-primary {
            background: #007bff !important;
            color: white;
            font-size: 0.6rem;
            padding: 2px 6px;
        }

        .typing-indicator {
            animation: fadeIn 0.3s ease;
        }

        .typing-dots {
            display: flex;
            align-items: center;
            gap: 4px;
            padding: 8px 12px;
        }

        .typing-dots span {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #6c757d;
            animation: typing 1.4s infinite ease-in-out;
        }

        .typing-dots span:nth-child(1) {
            animation-delay: -0.32s;
        }

        .typing-dots span:nth-child(2) {
            animation-delay: -0.16s;
        }

        @keyframes typing {
            0%, 80%, 100% {
                transform: scale(0.8);
                opacity: 0.5;
            }
            40% {
                transform: scale(1);
                opacity: 1;
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .message-sent-animation {
            animation: messageSlideIn 0.3s ease;
        }

        @keyframes messageSlideIn {
            from { 
                opacity: 0; 
                transform: translateX(20px); 
            }
            to { 
                opacity: 1; 
                transform: translateX(0); 
            }
        }

        .chat-input-area {
            padding: 1rem;
            background: #3a3f4b;
            border-top: 1px solid #4a4f5b;
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .message-input {
            flex: 1;
            background: #2c2f36;
            border: 1px solid #4a4f5b;
            color: #c0c0c0;
            border-radius: 25px;
            padding: 0.75rem 1rem;
            resize: none;
        }

        .message-input:focus {
            background: #2c2f36;
            border-color: #007bff;
            color: #c0c0c0;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }

        .send-btn {
            background: #007bff;
            border: none;
            color: white;
            border-radius: 50%;
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }

        .send-btn:hover {
            background: #0056b3;
            transform: scale(1.05);
        }

        .send-btn:disabled {
            background: #6c757d;
            cursor: not-allowed;
            transform: none;
        }

        .new-chat-btn {
            background: #28a745;
            border: none;
            color: white;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            transition: all 0.2s;
            z-index: 1000;
        }

        .new-chat-btn:hover {
            background: #218838;
            transform: scale(1.1);
        }

        .no-conversations {
            text-align: center;
            color: #6c757d;
            padding: 2rem;
        }

        .no-conversations i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .user-type-badge {
            font-size: 0.7rem;
            padding: 2px 6px;
            border-radius: 10px;
            font-weight: 500;
        }

        .user-type-student {
            background: #007bff;
            color: white;
        }

        .user-type-faculty {
            background: #28a745;
            color: white;
        }

        .user-type-head {
            background: #dc3545;
            color: white;
        }

        .notification-popup {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #28a745;
            color: white;
            padding: 1rem;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            z-index: 2000;
            display: none;
            max-width: 300px;
        }

        .notification-popup.show {
            display: block;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .back-to-dashboard {
            position: absolute;
            top: 1rem;
            left: 1rem;
            background: rgba(0,0,0,0.5);
            color: white;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }

        .back-to-dashboard:hover {
            background: rgba(0,0,0,0.7);
            transform: scale(1.1);
        }
    </style>
</head>
<body>
    <button class="back-to-dashboard" onclick="goBack()" title="Back to Dashboard">
        <i class="fas fa-arrow-left"></i>
    </button>

    <div class="chat-container">
        <!-- Sidebar -->
        <div class="chat-sidebar">
            <div class="chat-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5><i class="fas fa-comments"></i> Messages</h5>
                    <a href="chat_privacy_info.php" class="btn btn-sm btn-outline-light" title="Privacy Information">
                        <i class="fas fa-shield-alt"></i>
                    </a>
                </div>
                <div class="user-info">
                    <div class="user-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
                    <div>
                        <div style="color: #c0c0c0; font-size: 0.9rem; font-weight: 600;"><?php echo htmlspecialchars($user_name); ?></div>
                        <div style="color: #6c757d; font-size: 0.8rem;"><?php echo ucfirst($user_type); ?></div>
                    </div>
                </div>
            </div>
            
            <!-- Privacy Notice -->
            <div class="privacy-notice" style="background: #1a1d23; padding: 0.5rem 1rem; border-bottom: 1px solid #3a3f4b; font-size: 0.8rem; color: #6c757d;">
                <i class="fas fa-shield-alt" style="color: #28a745;"></i>
                <span>Your conversations are private and secure</span>
            </div>

            <div class="search-box">
                <div class="position-relative">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" class="form-control search-input" id="searchInput" placeholder="Search conversations...">
                </div>
            </div>

            <div class="conversations-list" id="conversationsList">
                <?php if (empty($conversations)): ?>
                    <div class="no-conversations">
                        <i class="fas fa-comments"></i>
                        <p>No conversations yet</p>
                        <p style="font-size: 0.9rem;">Start a new chat to begin messaging</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($conversations as $conv): ?>
                        <div class="conversation-item" data-user-id="<?php echo $conv['other_user_id']; ?>" data-user-name="<?php echo htmlspecialchars($conv['other_user_name']); ?>" data-user-email="<?php echo htmlspecialchars($conv['other_user_email']); ?>">
                            <div class="conversation-avatar">
                                <?php echo strtoupper(substr($conv['other_user_name'], 0, 1)); ?>
                                <div class="online-indicator" id="online-<?php echo $conv['other_user_id']; ?>"></div>
                            </div>
                            <div class="conversation-info">
                                <div class="conversation-name">
                                    <?php echo htmlspecialchars($conv['other_user_name']); ?>
                                    <span class="user-type-badge user-type-<?php echo $conv['other_user_type']; ?>">
                                        <?php echo ucfirst($conv['other_user_type']); ?>
                                    </span>
                                </div>
                                <div class="conversation-last-message">
                                    <?php echo htmlspecialchars($conv['last_message'] ?? 'No messages yet'); ?>
                                </div>
                            </div>
                            <div class="conversation-meta">
                                <div class="conversation-time">
                                    <?php 
                                    if ($conv['last_message_time']) {
                                        $time = new DateTime($conv['last_message_time']);
                                        echo $time->format('H:i');
                                    }
                                    ?>
                                </div>
                                <?php if ($conv['unread_count'] > 0): ?>
                                    <div class="unread-badge"><?php echo $conv['unread_count']; ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Main Chat Area -->
        <div class="chat-main">
            <div class="chat-main-header" id="chatHeader">
                <h5>Select a conversation to start chatting</h5>
            </div>
            <div class="chat-messages" id="chatMessages">
                <div class="text-center" style="color: #6c757d; margin-top: 2rem;">
                    <i class="fas fa-comments" style="font-size: 3rem; opacity: 0.3;"></i>
                    <h4>Welcome to COMSATS Chat!</h4>
                    <p>Select a conversation from the left sidebar to start messaging</p>
                    
                    <!-- Privacy Notice -->
                    <div class="alert alert-info" style="max-width: 500px; margin: 1rem auto; background: #1a1d23; border: 1px solid #3a3f4b; color: #c0c0c0;">
                        <i class="fas fa-shield-alt text-success"></i>
                        <strong>Private & Secure:</strong> Your conversations are only visible to you and the person you're chatting with.
                        <?php if ($user_type !== 'head'): ?>
                        <br><small>Department heads can monitor all chats for administrative purposes.</small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="chat-instructions" style="margin-top: 2rem; text-align: left; max-width: 400px; margin-left: auto; margin-right: auto;">
                        <h6 style="color: #007bff;">How to use:</h6>
                        <ul style="font-size: 0.9rem; color: #6c757d;">
                            <li><strong>Start New Chat:</strong> Click the <i class="fas fa-plus"></i> button</li>
                            <li><strong>Enter Email:</strong> Type the person's university email</li>
                            <li><strong>Send Messages:</strong> Type and press Enter</li>
                            <li><strong>Message Status:</strong> 
                                <i class="fas fa-check" style="color: #6c757d;"></i> Sent
                                <i class="fas fa-check-double" style="color: #6c757d;"></i> Delivered
                                <i class="fas fa-check-double" style="color: #007bff;"></i> Read
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="chat-input-area" id="chatInputArea" style="display: none;">
                <textarea class="form-control message-input" id="messageInput" placeholder="Type a message..." rows="1"></textarea>
                <button class="send-btn" id="sendBtn" onclick="sendMessage()">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- New Chat Button -->
    <button class="new-chat-btn" onclick="showNewChatModal()" title="Start New Chat">
        <i class="fas fa-plus"></i>
    </button>

    <!-- New Chat Modal -->
    <div class="modal fade" id="newChatModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content" style="background: #2c2f36; color: #c0c0c0;">
                <div class="modal-header" style="border-bottom: 1px solid #3a3f4b;">
                    <h5 class="modal-title">Start New Chat</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" style="filter: invert(1);"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="newChatEmail" class="form-label">Enter Email Address</label>
                        <input type="email" class="form-control" id="newChatEmail" placeholder="user@cuiatk.edu.pk" style="background: #3a3f4b; border: 1px solid #4a4f5b; color: #c0c0c0;">
                        <div class="form-text" style="color: #6c757d;">Enter the email address of the person you want to chat with</div>
                    </div>
                    <div id="userSearchResult"></div>
                </div>
                <div class="modal-footer" style="border-top: 1px solid #3a3f4b;">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="startChatBtn" onclick="startNewChat()" disabled>Start Chat</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Notification Popup -->
    <div class="notification-popup" id="notificationPopup">
        <div class="d-flex align-items-center gap-2">
            <i class="fas fa-bell"></i>
            <div>
                <div style="font-weight: 600;">New Message</div>
                <div id="notificationMessage" style="font-size: 0.9rem; opacity: 0.9;"></div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentChatUserId = null;
        let currentChatUserName = null;
        let messageCheckInterval = null;
        let onlineStatusInterval = null;

        // Initialize chat
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-resize textarea
            const messageInput = document.getElementById('messageInput');
            messageInput.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = this.scrollHeight + 'px';
            });

            // Search functionality
            document.getElementById('searchInput').addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                const conversations = document.querySelectorAll('.conversation-item');
                
                conversations.forEach(conv => {
                    const name = conv.querySelector('.conversation-name').textContent.toLowerCase();
                    if (name.includes(searchTerm)) {
                        conv.style.display = 'flex';
                    } else {
                        conv.style.display = 'none';
                    }
                });
            });

            // Email validation for new chat
            document.getElementById('newChatEmail').addEventListener('input', function() {
                const email = this.value.trim();
                if (email) {
                    validateEmail(email);
                } else {
                    document.getElementById('userSearchResult').innerHTML = '';
                    document.getElementById('startChatBtn').disabled = true;
                }
            });

            // Start checking for new messages
            startMessageChecking();
            startOnlineStatusChecking();
        });

        function goBack() {
            const userType = '<?php echo $user_type; ?>';
            if (userType === 'student') {
                window.location.href = 'student_dashboard.php';
            } else if (userType === 'faculty') {
                window.location.href = 'faculty_dashboard.php';
            } else if (userType === 'head') {
                window.location.href = 'head_dashboard.php';
            }
        }

        function showNewChatModal() {
            const modal = new bootstrap.Modal(document.getElementById('newChatModal'));
            modal.show();
        }

        function validateEmail(email) {
            fetch('chat_ajax.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=validate_email&email=' + encodeURIComponent(email)
            })
            .then(response => response.json())
            .then(data => {
                const resultDiv = document.getElementById('userSearchResult');
                const startBtn = document.getElementById('startChatBtn');
                
                if (data.success) {
                    resultDiv.innerHTML = `
                        <div class="alert alert-success" style="background: #28a745; border: none; color: white;">
                            <i class="fas fa-check-circle"></i> User found: ${data.user.name} (${data.user.user_type})
                        </div>
                    `;
                    startBtn.disabled = false;
                    startBtn.setAttribute('data-user-id', data.user.id);
                    startBtn.setAttribute('data-user-name', data.user.name);
                } else {
                    resultDiv.innerHTML = `
                        <div class="alert alert-danger" style="background: #dc3545; border: none; color: white;">
                            <i class="fas fa-exclamation-circle"></i> ${data.message}
                        </div>
                    `;
                    startBtn.disabled = true;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('userSearchResult').innerHTML = `
                    <div class="alert alert-danger" style="background: #dc3545; border: none; color: white;">
                        <i class="fas fa-exclamation-circle"></i> Error validating email
                    </div>
                `;
                document.getElementById('startChatBtn').disabled = true;
            });
        }

        function startNewChat() {
            const email = document.getElementById('newChatEmail').value.trim();
            const userId = document.getElementById('startChatBtn').getAttribute('data-user-id');
            const userName = document.getElementById('startChatBtn').getAttribute('data-user-name');
            
            if (!userId) return;

            fetch('chat_ajax.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=start_chat&user_id=' + userId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Close modal
                    const modal = bootstrap.Modal.getInstance(document.getElementById('newChatModal'));
                    modal.hide();
                    
                    // Clear form
                    document.getElementById('newChatEmail').value = '';
                    document.getElementById('userSearchResult').innerHTML = '';
                    document.getElementById('startChatBtn').disabled = true;
                    
                    // Refresh conversations list
                    location.reload();
                } else {
                    alert('Error starting chat: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error starting chat');
            });
        }

        function selectConversation(userId, userName, userEmail) {
            currentChatUserId = userId;
            currentChatUserName = userName;
            
            // Update active conversation
            document.querySelectorAll('.conversation-item').forEach(item => {
                item.classList.remove('active');
            });
            event.currentTarget.classList.add('active');
            
            // Update chat header
            document.getElementById('chatHeader').innerHTML = `
                <h5><i class="fas fa-user"></i> ${userName}</h5>
                <div style="color: #6c757d; font-size: 0.9rem;">${userEmail}</div>
            `;
            
            // Show input area
            document.getElementById('chatInputArea').style.display = 'flex';
            
            // Load messages
            loadMessages(userId);
        }

        function loadMessages(userId) {
            fetch('chat_ajax.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_messages&user_id=' + userId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayMessages(data.messages);
                    markMessagesAsRead(userId);
                }
            })
            .catch(error => {
                console.error('Error loading messages:', error);
            });
        }

        function displayMessages(messages) {
            const messagesContainer = document.getElementById('chatMessages');
            messagesContainer.innerHTML = '';
            
            if (messages.length === 0) {
                messagesContainer.innerHTML = `
                    <div class="text-center" style="color: #6c757d; margin-top: 2rem;">
                        <i class="fas fa-comments" style="font-size: 3rem; opacity: 0.3;"></i>
                        <p>No messages yet. Start the conversation!</p>
                    </div>
                `;
                return;
            }
            
            messages.forEach(message => {
                const messageDiv = document.createElement('div');
                const isCurrentUser = message.sender_id == <?php echo $user_id; ?>;
                messageDiv.className = 'message ' + (isCurrentUser ? 'sent' : 'received');
                
                // Message processing
                
                const time = new Date(message.timestamp);
                const timeStr = time.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
                
                // Get status icon
                let statusIcon = '';
                if (isCurrentUser) {
                    switch(message.status) {
                        case 'sent':
                            statusIcon = '<i class="fas fa-check" style="color: #6c757d; font-size: 0.7rem;"></i>';
                            break;
                        case 'delivered':
                            statusIcon = '<i class="fas fa-check-double" style="color: #6c757d; font-size: 0.7rem;"></i>';
                            break;
                        case 'read':
                            statusIcon = '<i class="fas fa-check-double" style="color: #007bff; font-size: 0.7rem;"></i>';
                            break;
                        default:
                            statusIcon = '<i class="fas fa-clock" style="color: #6c757d; font-size: 0.7rem;"></i>';
                    }
                }
                
                messageDiv.innerHTML = `
                    <div class="message-avatar">${message.sender_name.charAt(0).toUpperCase()}</div>
                    <div class="message-content">
                        <div class="message-sender-info">
                            <span class="sender-name">${message.sender_name}</span>
                            <span class="sender-type-badge sender-type-${message.sender_type}">${message.sender_type}</span>
                            ${isCurrentUser ? '<span class="badge bg-primary ms-1">You</span>' : ''}
                        </div>
                        <div class="message-text">${message.message_text}</div>
                        <div class="message-meta">
                            <span class="message-time">${timeStr}</span>
                            ${statusIcon}
                        </div>
                    </div>
                `;
                
                // Add animation for new messages
                messageDiv.classList.add('message-sent-animation');
                messagesContainer.appendChild(messageDiv);
                
                // Remove animation class after animation completes
                setTimeout(() => {
                    messageDiv.classList.remove('message-sent-animation');
                }, 300);
            });
            
            // Scroll to bottom
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }

        function sendMessage() {
            const messageInput = document.getElementById('messageInput');
            const message = messageInput.value.trim();
            
            if (!message || !currentChatUserId) return;
            
            const sendBtn = document.getElementById('sendBtn');
            sendBtn.disabled = true;
            sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            // Show typing indicator
            showTypingIndicator('You are typing...');
            
            fetch('chat_ajax.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=send_message&receiver_id=' + currentChatUserId + '&message=' + encodeURIComponent(message)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    messageInput.value = '';
                    messageInput.style.height = 'auto';
                    hideTypingIndicator();
                    loadMessages(currentChatUserId);
                } else {
                    alert('Error sending message: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error sending message');
            })
            .finally(() => {
                sendBtn.disabled = false;
                sendBtn.innerHTML = '<i class="fas fa-paper-plane"></i>';
            });
        }

        function showTypingIndicator(text) {
            const messagesContainer = document.getElementById('chatMessages');
            let typingDiv = document.getElementById('typingIndicator');
            
            if (!typingDiv) {
                typingDiv = document.createElement('div');
                typingDiv.id = 'typingIndicator';
                typingDiv.className = 'typing-indicator';
                typingDiv.innerHTML = `
                    <div class="message received">
                        <div class="message-avatar">T</div>
                        <div class="message-content">
                            <div class="typing-dots">
                                <span></span>
                                <span></span>
                                <span></span>
                            </div>
                        </div>
                    </div>
                `;
                messagesContainer.appendChild(typingDiv);
            }
            
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }

        function hideTypingIndicator() {
            const typingDiv = document.getElementById('typingIndicator');
            if (typingDiv) {
                typingDiv.remove();
            }
        }

        function markMessagesAsRead(userId) {
            fetch('chat_ajax.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=mark_read&user_id=' + userId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update unread count in sidebar
                    const conversationItem = document.querySelector(`[data-user-id="${userId}"]`);
                    if (conversationItem) {
                        const unreadBadge = conversationItem.querySelector('.unread-badge');
                        if (unreadBadge) {
                            unreadBadge.remove();
                        }
                    }
                }
            });
        }

        function startMessageChecking() {
            messageCheckInterval = setInterval(() => {
                if (currentChatUserId) {
                    checkForNewMessages();
                }
                // Also check for new conversations
                checkForNewConversations();
            }, 1000); // Check every 1 second for real-time experience
        }

        function checkForNewMessages() {
            fetch('chat_ajax.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=check_new_messages&user_id=' + currentChatUserId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.hasNewMessages) {
                    // Play notification sound
                    playNotificationSound();
                    loadMessages(currentChatUserId);
                }
            })
            .catch(error => {
                console.error('Error checking messages:', error);
            });
        }

        function playNotificationSound() {
            // Create a simple notification sound
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.frequency.setValueAtTime(800, audioContext.currentTime);
            oscillator.frequency.setValueAtTime(600, audioContext.currentTime + 0.1);
            
            gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.2);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.2);
        }

        function checkForNewConversations() {
            fetch('chat_ajax.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_conversations'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateConversationsList(data.conversations);
                }
            })
            .catch(error => {
                console.error('Error checking conversations:', error);
            });
        }

        function updateConversationsList(conversations) {
            const conversationsList = document.getElementById('conversationsList');
            
            if (conversations.length === 0) {
                conversationsList.innerHTML = `
                    <div class="no-conversations">
                        <i class="fas fa-comments"></i>
                        <p>No conversations yet</p>
                        <p style="font-size: 0.9rem;">Start a new chat to begin messaging</p>
                    </div>
                `;
                return;
            }

            let html = '';
            conversations.forEach(conv => {
                const isActive = currentChatUserId == conv.other_user_id;
                html += `
                    <div class="conversation-item ${isActive ? 'active' : ''}" data-user-id="${conv.other_user_id}" data-user-name="${conv.other_user_name}" data-user-email="${conv.other_user_email}">
                        <div class="conversation-avatar">
                            ${conv.other_user_name.charAt(0).toUpperCase()}
                            <div class="online-indicator" id="online-${conv.other_user_id}"></div>
                        </div>
                        <div class="conversation-info">
                            <div class="conversation-name">
                                ${conv.other_user_name}
                                <span class="user-type-badge user-type-${conv.other_user_type}">
                                    ${conv.other_user_type.charAt(0).toUpperCase() + conv.other_user_type.slice(1)}
                                </span>
                            </div>
                            <div class="conversation-last-message">
                                ${conv.last_message || 'No messages yet'}
                            </div>
                        </div>
                        <div class="conversation-meta">
                            <div class="conversation-time">
                                ${conv.last_message_time ? new Date(conv.last_message_time).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }) : ''}
                            </div>
                            ${conv.unread_count > 0 ? `<div class="unread-badge">${conv.unread_count}</div>` : ''}
                        </div>
                    </div>
                `;
            });
            
            conversationsList.innerHTML = html;
            
            // Re-attach click handlers
            document.querySelectorAll('.conversation-item').forEach(item => {
                item.addEventListener('click', function() {
                    const userId = this.getAttribute('data-user-id');
                    const userName = this.getAttribute('data-user-name');
                    const userEmail = this.getAttribute('data-user-email');
                    selectConversation(userId, userName, userEmail);
                });
            });
        }

        function startOnlineStatusChecking() {
            onlineStatusInterval = setInterval(() => {
                checkOnlineStatus();
            }, 5000);
        }

        function checkOnlineStatus() {
            fetch('chat_ajax.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_online_status'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update online indicators
                    Object.keys(data.onlineUsers).forEach(userId => {
                        const indicator = document.getElementById('online-' + userId);
                        if (indicator) {
                            indicator.style.display = data.onlineUsers[userId] ? 'block' : 'none';
                        }
                    });
                }
            })
            .catch(error => {
                console.error('Error checking online status:', error);
            });
        }

        // Handle Enter key in message input
        document.getElementById('messageInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });

        // Add click handlers to conversation items
        document.querySelectorAll('.conversation-item').forEach(item => {
            item.addEventListener('click', function() {
                const userId = this.getAttribute('data-user-id');
                const userName = this.getAttribute('data-user-name');
                const userEmail = this.getAttribute('data-user-email');
                selectConversation(userId, userName, userEmail);
            });
        });

        // Update online status when page is about to unload
        window.addEventListener('beforeunload', function() {
            fetch('chat_ajax.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=set_offline'
            });
        });

        // Clean up intervals when page unloads
        window.addEventListener('unload', function() {
            if (messageCheckInterval) clearInterval(messageCheckInterval);
            if (onlineStatusInterval) clearInterval(onlineStatusInterval);
        });
    </script>
</body>
</html>
