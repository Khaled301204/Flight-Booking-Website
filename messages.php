<?php
require_once 'config/database.php';
requirePassenger();

$conn = getDBConnection();
$passengerId = $_SESSION['passenger_id'];
$companyId = $_GET['company_id'] ?? 0;

if (empty($companyId)) {
    header('Location: passenger-home.php');
    exit();
}

// Get company info
$stmt = $conn->prepare("SELECT c.*, u.name FROM companies c JOIN users u ON c.user_id = u.id WHERE c.id = ?");
$stmt->bind_param("i", $companyId);
$stmt->execute();
$company = $stmt->get_result()->fetch_assoc();

if (!$company) {
    header('Location: passenger-home.php');
    exit();
}

// Get messages between passenger and company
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
$stmt->bind_param("iiii", $passengerId, $companyId, $companyId, $passengerId);
$stmt->execute();
$messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Mark messages as read
$stmt = $conn->prepare("UPDATE messages SET read_status = TRUE WHERE receiver_id = ? AND receiver_type = 'passenger' AND sender_id = ? AND sender_type = 'company'");
$stmt->bind_param("ii", $passengerId, $companyId);
$stmt->execute();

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
                <a href="passenger-home.php">Home</a>
                <a href="search-flight.php">Search Flight</a>
                <a href="api/logout.php">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="messages-container">
            <div class="message-content">
                <div class="message-header">
                    <h1>Conversation with <?php echo htmlspecialchars($company['name']); ?></h1>
                    <?php if ($company['logo_img']): ?>
                        <img src="uploads/<?php echo htmlspecialchars($company['logo_img']); ?>" alt="Logo" class="small-logo">
                    <?php endif; ?>
                </div>
                
                <div class="message-chat" id="messageChat">
                    <?php if (count($messages) > 0): ?>
                        <?php foreach ($messages as $msg): ?>
                            <div class="message-bubble <?php echo $msg['sender_type'] === 'passenger' ? 'sent' : 'received'; ?>">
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
                    <input type="hidden" name="receiver_id" value="<?php echo $companyId; ?>">
                    <input type="hidden" name="receiver_type" value="company">
                    <input type="text" name="message" placeholder="Type your message..." required>
                    <button type="submit" class="btn btn-primary">Send</button>
                </form>
            </div>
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

