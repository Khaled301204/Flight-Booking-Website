<?php
require_once 'config/database.php';
requireCompany();

$conn = getDBConnection();
$companyId = $_SESSION['company_id'];
$selectedPassengerId = $_GET['passenger_id'] ?? 0;

// Get list of passengers who have messaged or been messaged by this company
$stmt = $conn->prepare("
    SELECT DISTINCT 
        CASE 
            WHEN m.sender_type = 'passenger' THEN m.sender_id
            WHEN m.receiver_type = 'passenger' THEN m.receiver_id
            ELSE NULL
        END as passenger_id,
        (SELECT name FROM users WHERE id = (SELECT user_id FROM passengers WHERE id = 
            CASE 
                WHEN m.sender_type = 'passenger' THEN m.sender_id
                WHEN m.receiver_type = 'passenger' THEN m.receiver_id
                ELSE NULL
            END
        )) as passenger_name,
        (SELECT photo FROM passengers WHERE id = 
            CASE 
                WHEN m.sender_type = 'passenger' THEN m.sender_id
                WHEN m.receiver_type = 'passenger' THEN m.receiver_id
                ELSE NULL
            END
        ) as passenger_photo
    FROM messages m
    WHERE (m.sender_id = ? AND m.sender_type = 'company') 
       OR (m.receiver_id = ? AND m.receiver_type = 'company')
    HAVING passenger_id IS NOT NULL
");
$stmt->bind_param("ii", $companyId, $companyId);
$stmt->execute();
$tempPassengers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get unread counts for each passenger
$passengersList = [];
foreach ($tempPassengers as $passenger) {
    $stmt = $conn->prepare("
        SELECT COUNT(*) as unread_count 
        FROM messages 
        WHERE sender_id = ? AND sender_type = 'passenger' 
          AND receiver_id = ? AND receiver_type = 'company'
          AND read_status = FALSE
    ");
    $stmt->bind_param("ii", $passenger['passenger_id'], $companyId);
    $stmt->execute();
    $unreadResult = $stmt->get_result()->fetch_assoc();
    $passenger['unread_count'] = $unreadResult['unread_count'] ?? 0;
    $passengersList[] = $passenger;
}

// Get messages if a passenger is selected
$messages = [];
$selectedPassenger = null;
if (!empty($selectedPassengerId)) {
    // Get passenger info
    $stmt = $conn->prepare("SELECT p.*, u.name FROM passengers p JOIN users u ON p.user_id = u.id WHERE p.id = ?");
    $stmt->bind_param("i", $selectedPassengerId);
    $stmt->execute();
    $selectedPassenger = $stmt->get_result()->fetch_assoc();
    
    // Get messages
    $stmt = $conn->prepare("
        SELECT m.*, 
               CASE 
                   WHEN m.sender_type = 'passenger' THEN (SELECT name FROM users WHERE id = (SELECT user_id FROM passengers WHERE id = m.sender_id))
                   ELSE (SELECT name FROM users WHERE id = (SELECT user_id FROM companies WHERE id = m.sender_id))
               END as sender_name
        FROM messages m
        WHERE ((m.sender_id = ? AND m.sender_type = 'passenger' AND m.receiver_id = ? AND m.receiver_type = 'company')
            OR (m.sender_id = ? AND m.sender_type = 'company' AND m.receiver_id = ? AND m.receiver_type = 'passenger'))
        ORDER BY m.sent_at ASC
    ");
    $stmt->bind_param("iiii", $selectedPassengerId, $companyId, $companyId, $selectedPassengerId);
    $stmt->execute();
    $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Mark messages as read
    $stmt = $conn->prepare("UPDATE messages SET read_status = TRUE WHERE receiver_id = ? AND receiver_type = 'company' AND sender_id = ? AND sender_type = 'passenger'");
    $stmt->bind_param("ii", $companyId, $selectedPassengerId);
    $stmt->execute();
}

// Form processing now handled by AJAX via api/send-message.php

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Flight Booking</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <h2>Flight Booking System</h2>
            <div class="nav-links">
                <a href="company-home.php">Home</a>
                <a href="company-profile.php">Profile</a>
                <a href="api/logout.php">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="messages-container">
            <div class="messages-list">
                <h2>Conversations</h2>
                <?php if (count($passengersList) > 0): ?>
                    <?php foreach ($passengersList as $passenger): ?>
                        <div class="message-item <?php echo $selectedPassengerId == $passenger['passenger_id'] ? 'active' : ''; ?> <?php echo $passenger['unread_count'] > 0 ? 'unread' : ''; ?>" 
                             onclick="window.location.href='company-messages.php?passenger_id=<?php echo $passenger['passenger_id']; ?>'">
                            <?php if ($passenger['passenger_photo']): ?>
                                <img src="uploads/<?php echo htmlspecialchars($passenger['passenger_photo']); ?>" alt="Photo" class="small-avatar">
                            <?php endif; ?>
                            <strong><?php echo htmlspecialchars($passenger['passenger_name']); ?></strong>
                            <?php if ($passenger['unread_count'] > 0): ?>
                                <span style="float: right; background: var(--primary-color); color: white; padding: 0.25rem 0.5rem; border-radius: 12px; font-size: 0.75rem;">
                                    <?php echo $passenger['unread_count']; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No conversations yet.</p>
                <?php endif; ?>
            </div>
            
            <?php if ($selectedPassenger): ?>
            <div class="message-content">
                <div class="message-header">
                    <h1>Conversation with <?php echo htmlspecialchars($selectedPassenger['name']); ?></h1>
                    <?php if ($selectedPassenger['photo']): ?>
                        <img src="uploads/<?php echo htmlspecialchars($selectedPassenger['photo']); ?>" alt="Photo" class="small-avatar">
                    <?php endif; ?>
                </div>
                
                <div class="message-chat" id="messageChat">
                    <?php if (count($messages) > 0): ?>
                        <?php foreach ($messages as $msg): ?>
                            <div class="message-bubble <?php echo $msg['sender_type'] === 'company' ? 'sent' : 'received'; ?>">
                                <strong><?php echo htmlspecialchars($msg['sender_name']); ?></strong>
                                <p><?php echo nl2br(htmlspecialchars($msg['message'])); ?></p>
                                <small><?php echo date('M d, Y H:i', strtotime($msg['sent_at'])); ?></small>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="text-align: center; color: var(--text-secondary);">No messages yet. Start the conversation!</p>
                    <?php endif; ?>
                </div>
                
                <form id="sendMessageForm" class="message-form">
                    <input type="hidden" name="receiver_id" value="<?php echo $selectedPassengerId; ?>">
                    <input type="hidden" name="receiver_type" value="passenger">
                    <input type="text" name="message" placeholder="Type your message..." required>
                    <button type="submit" class="btn btn-primary">Send</button>
                </form>
            </div>
            <?php else: ?>
            <div class="message-content">
                <p style="text-align: center; color: var(--text-secondary); padding: 2rem;">Select a conversation to view messages</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        $(document).ready(function() {
            // Auto-scroll to bottom of chat
            const chatDiv = document.getElementById('messageChat');
            if (chatDiv) {
                chatDiv.scrollTop = chatDiv.scrollHeight;
            }
            
            // Handle message form submission via AJAX
            $('#sendMessageForm').on('submit', function(e) {
                e.preventDefault();
                const formData = $(this).serialize();
                
                $.ajax({
                    url: 'api/send-message.php',
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            location.reload();
                        } else {
                            alert(response.message);
                        }
                    },
                    error: function() {
                        alert('An error occurred. Please try again.');
                    }
                });
            });
        });
    </script>
</body>
</html>

