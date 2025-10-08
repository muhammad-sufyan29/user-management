<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'head') {
    header("Location: index.php");
    exit();
}

include 'db.php';

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'Head';

// Get all conversations for monitoring
$conversations_query = "
    SELECT DISTINCT
        c.id as conversation_id,
        CASE 
            WHEN c.user1_id = ? THEN c.user2_id 
            ELSE c.user1_id 
        END as other_user_id,
        u1.name as user1_name,
        u1.email as user1_email,
        u1.user_type as user1_type,
        u2.name as user2_name,
        u2.email as user2_email,
        u2.user_type as user2_type,
        c.last_message_time,
        m.message_text as last_message,
        (SELECT COUNT(*) FROM messages WHERE (sender_id = c.user1_id AND receiver_id = c.user2_id) OR (sender_id = c.user2_id AND receiver_id = c.user1_id)) as total_messages
    FROM conversations c
    JOIN users u1 ON c.user1_id = u1.id
    JOIN users u2 ON c.user2_id = u2.id
    LEFT JOIN messages m ON c.last_message_id = m.id
    ORDER BY c.last_message_time DESC
";

$stmt = mysqli_prepare($conn, $conversations_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$conversations_result = mysqli_stmt_get_result($stmt);
$conversations = mysqli_fetch_all($conversations_result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Get statistics
$stats_query = "
    SELECT 
        COUNT(DISTINCT c.id) as total_conversations,
        COUNT(m.id) as total_messages,
        COUNT(DISTINCT CASE WHEN m.timestamp >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN m.id END) as messages_today,
        COUNT(DISTINCT CASE WHEN u.user_type = 'student' THEN u.id END) as student_users,
        COUNT(DISTINCT CASE WHEN u.user_type = 'faculty' THEN u.id END) as faculty_users
    FROM conversations c
    LEFT JOIN messages m ON (m.sender_id = c.user1_id AND m.receiver_id = c.user2_id) OR (m.sender_id = c.user2_id AND m.receiver_id = c.user1_id)
    LEFT JOIN users u ON u.id IN (c.user1_id, c.user2_id)
";

$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat Monitor - COMSATS University</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/dashboard.css" rel="stylesheet">
    <link href="css/dashboard_part2.css" rel="stylesheet">
    <style>
        .monitor-container {
            background: rgba(40, 42, 48, 0.95);
            backdrop-filter: blur(12px);
            border-radius: 16px;
            box-shadow: 0 16px 48px rgba(0,0,0,0.6);
            max-width: 1400px;
            margin: 2rem auto;
            padding: 2rem;
            color: #c0c0c0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: #2c2f36;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 8px 24px rgba(0,0,0,0.7);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #007bff;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .conversations-table {
            background: #2c2f36;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(0,0,0,0.7);
        }

        .table {
            margin: 0;
            color: #c0c0c0;
        }

        .table thead th {
            background: #3a3f4b;
            border: none;
            color: #c0c0c0;
            font-weight: 600;
            padding: 1rem;
        }

        .table tbody td {
            border: none;
            padding: 1rem;
            vertical-align: middle;
        }

        .table tbody tr {
            border-bottom: 1px solid #3a3f4b;
        }

        .table tbody tr:hover {
            background: #3a3f4b;
        }

        .user-badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 500;
            margin: 0.1rem;
        }

        .badge-student {
            background: #007bff;
            color: white;
        }

        .badge-faculty {
            background: #28a745;
            color: white;
        }

        .badge-head {
            background: #dc3545;
            color: white;
        }

        .view-messages-btn {
            background: #007bff;
            border: none;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            transition: all 0.2s;
        }

        .view-messages-btn:hover {
            background: #0056b3;
            transform: scale(1.05);
        }

        .search-box {
            background: #2c2f36;
            border: 1px solid #3a3f4b;
            border-radius: 25px;
            padding: 0.75rem 1rem 0.75rem 2.5rem;
            color: #c0c0c0;
            width: 100%;
            max-width: 400px;
        }

        .search-box:focus {
            background: #2c2f36;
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

        .message-preview {
            max-width: 200px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            color: #6c757d;
        }

        .no-conversations {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }

        .no-conversations i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.3;
        }
    </style>
</head>
<body>
    <button class="back-to-dashboard" onclick="goBack()" title="Back to Dashboard">
        <i class="fas fa-arrow-left"></i>
    </button>

    <div class="monitor-container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="fas fa-eye"></i> Chat Monitoring Dashboard</h2>
                <p class="text-muted mb-0"><i class="fas fa-shield-alt text-warning"></i> Head Access Only - Monitor all university conversations</p>
            </div>
            <div class="position-relative">
                <i class="fas fa-search search-icon"></i>
                <input type="text" class="search-box" id="searchInput" placeholder="Search conversations...">
            </div>
        </div>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_conversations']; ?></div>
                <div class="stat-label">Total Conversations</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_messages']; ?></div>
                <div class="stat-label">Total Messages</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['messages_today']; ?></div>
                <div class="stat-label">Messages Today</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['student_users']; ?></div>
                <div class="stat-label">Student Users</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['faculty_users']; ?></div>
                <div class="stat-label">Faculty Users</div>
            </div>
        </div>

        <!-- Conversations Table -->
        <div class="conversations-table">
            <?php if (empty($conversations)): ?>
                <div class="no-conversations">
                    <i class="fas fa-comments"></i>
                    <h4>No Conversations Found</h4>
                    <p>There are no chat conversations to monitor yet.</p>
                </div>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Participants</th>
                            <th>Last Message</th>
                            <th>Total Messages</th>
                            <th>Last Activity</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="conversationsTableBody">
                        <?php foreach ($conversations as $conv): ?>
                            <tr class="conversation-row" data-conversation-id="<?php echo $conv['conversation_id']; ?>">
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        <div>
                                            <span class="user-badge badge-<?php echo $conv['user1_type']; ?>">
                                                <?php echo htmlspecialchars($conv['user1_name']); ?> (<?php echo ucfirst($conv['user1_type']); ?>)
                                            </span>
                                        </div>
                                        <div>
                                            <span class="user-badge badge-<?php echo $conv['user2_type']; ?>">
                                                <?php echo htmlspecialchars($conv['user2_name']); ?> (<?php echo ucfirst($conv['user2_type']); ?>)
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="message-preview">
                                        <?php echo htmlspecialchars($conv['last_message'] ?? 'No messages yet'); ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo $conv['total_messages']; ?></span>
                                </td>
                                <td>
                                    <?php 
                                    if ($conv['last_message_time']) {
                                        $time = new DateTime($conv['last_message_time']);
                                        echo $time->format('M j, Y H:i');
                                    } else {
                                        echo 'Never';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <button class="view-messages-btn" onclick="viewMessages(<?php echo $conv['conversation_id']; ?>, '<?php echo htmlspecialchars($conv['user1_name']); ?>', '<?php echo htmlspecialchars($conv['user2_name']); ?>')">
                                        <i class="fas fa-eye"></i> View Messages
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Messages Modal -->
    <div class="modal fade" id="messagesModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" style="background: #2c2f36; color: #c0c0c0;">
                <div class="modal-header" style="border-bottom: 1px solid #3a3f4b;">
                    <h5 class="modal-title" id="messagesModalTitle">Conversation Messages</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" style="filter: invert(1);"></button>
                </div>
                <div class="modal-body" style="max-height: 500px; overflow-y: auto;">
                    <div id="messagesContent">
                        <div class="text-center">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="border-top: 1px solid #3a3f4b;">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function goBack() {
            window.location.href = 'head_dashboard.php';
        }

        function viewMessages(conversationId, user1Name, user2Name) {
            const modal = new bootstrap.Modal(document.getElementById('messagesModal'));
            document.getElementById('messagesModalTitle').textContent = `Messages: ${user1Name} ↔ ${user2Name}`;
            modal.show();

            // Load messages
            fetch('chat_monitor_ajax.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_conversation_messages&conversation_id=' + conversationId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayMessages(data.messages);
                } else {
                    document.getElementById('messagesContent').innerHTML = `
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i> Error loading messages: ${data.message}
                        </div>
                    `;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('messagesContent').innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> Error loading messages
                    </div>
                `;
            });
        }

        function displayMessages(messages) {
            const container = document.getElementById('messagesContent');
            
            if (messages.length === 0) {
                container.innerHTML = `
                    <div class="text-center text-muted">
                        <i class="fas fa-comments" style="font-size: 3rem; opacity: 0.3;"></i>
                        <p>No messages in this conversation</p>
                    </div>
                `;
                return;
            }

            let html = '';
            messages.forEach(message => {
                const time = new Date(message.timestamp);
                const timeStr = time.toLocaleString();
                
                html += `
                    <div class="card mb-2" style="background: #3a3f4b; border: 1px solid #4a4f5b;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <strong>${message.sender_name}</strong>
                                    <span class="badge badge-${message.sender_type} ms-2">${message.sender_type}</span>
                                </div>
                                <small class="text-muted">${timeStr}</small>
                            </div>
                            <p class="mb-0">${message.message_text}</p>
                        </div>
                    </div>
                `;
            });
            
            container.innerHTML = html;
        }

        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('.conversation-row');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>
