<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_type = $_SESSION['user_type'];
$user_name = $_SESSION['user_name'] ?? 'User';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat Privacy - COMSATS University</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
            padding: 2rem;
        }
        .privacy-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .privacy-header {
            background: linear-gradient(135deg, #007bff, #28a745);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        .privacy-content {
            padding: 2rem;
        }
        .privacy-section {
            margin-bottom: 2rem;
            padding: 1.5rem;
            border: 1px solid #e9ecef;
            border-radius: 10px;
            background: #f8f9fa;
        }
        .privacy-icon {
            font-size: 2rem;
            margin-bottom: 1rem;
        }
        .user-type-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            margin: 0.5rem;
        }
        .badge-student { background: #007bff; color: white; }
        .badge-faculty { background: #28a745; color: white; }
        .badge-head { background: #dc3545; color: white; }
    </style>
</head>
<body>
    <div class="privacy-container">
        <div class="privacy-header">
            <h1><i class="fas fa-shield-alt"></i> Chat Privacy & Security</h1>
            <p class="mb-0">Your conversations are protected and private</p>
        </div>
        
        <div class="privacy-content">
            <div class="privacy-section">
                <div class="text-center">
                    <i class="fas fa-user-shield privacy-icon text-primary"></i>
                    <h3>Who Can See Your Conversations?</h3>
                </div>
                
                <div class="row text-center">
                    <div class="col-md-4">
                        <div class="user-type-badge badge-student">STUDENT</div>
                        <p><strong>Can only see:</strong><br>Conversations they participate in</p>
                    </div>
                    <div class="col-md-4">
                        <div class="user-type-badge badge-faculty">FACULTY</div>
                        <p><strong>Can only see:</strong><br>Conversations they participate in</p>
                    </div>
                    <div class="col-md-4">
                        <div class="user-type-badge badge-head">HEAD</div>
                        <p><strong>Can monitor:</strong><br>All university conversations</p>
                    </div>
                </div>
            </div>

            <div class="privacy-section">
                <i class="fas fa-lock privacy-icon text-success"></i>
                <h4>Privacy Features</h4>
                <ul>
                    <li><strong>Private Conversations:</strong> Only you and the person you're chatting with can see your messages</li>
                    <li><strong>Secure Database:</strong> All messages are stored securely with proper encryption</li>
                    <li><strong>Session Protection:</strong> Your chat sessions are protected by secure authentication</li>
                    <li><strong>No Message Forwarding:</strong> Messages cannot be forwarded to unauthorized users</li>
                </ul>
            </div>

            <div class="privacy-section">
                <i class="fas fa-eye privacy-icon text-warning"></i>
                <h4>Head Monitoring (Department Heads Only)</h4>
                <p>Department heads have special monitoring privileges to:</p>
                <ul>
                    <li>View all conversations across the university</li>
                    <li>Monitor communication patterns</li>
                    <li>Ensure appropriate use of the chat system</li>
                    <li>Maintain academic and professional standards</li>
                </ul>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Note:</strong> Head monitoring is for administrative purposes only and follows university privacy policies.
                </div>
            </div>

            <div class="privacy-section">
                <i class="fas fa-check-circle privacy-icon text-info"></i>
                <h4>How It Works</h4>
                <div class="row">
                    <div class="col-md-6">
                        <h5>For Students & Faculty:</h5>
                        <ol>
                            <li>Start a chat with someone</li>
                            <li>Only you and that person can see the conversation</li>
                            <li>No other students or faculty can access your chat</li>
                            <li>Your messages are private and secure</li>
                        </ol>
                    </div>
                    <div class="col-md-6">
                        <h5>For Department Heads:</h5>
                        <ol>
                            <li>Access the "Monitor Chats" feature</li>
                            <li>View all conversations across the university</li>
                            <li>See conversation statistics and patterns</li>
                            <li>Ensure proper use of the chat system</li>
                        </ol>
                    </div>
                </div>
            </div>

            <div class="text-center">
                <a href="chat.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-comments"></i> Start Chatting
                </a>
                <?php if ($user_type === 'head'): ?>
                <a href="chat_monitor.php" class="btn btn-warning btn-lg ms-2">
                    <i class="fas fa-eye"></i> Monitor Chats
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>




