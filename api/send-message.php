<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$conn = getDBConnection();

$receiverId = intval($_POST['receiver_id'] ?? 0);
$receiverType = $_POST['receiver_type'] ?? '';
$message = trim($_POST['message'] ?? '');

if (empty($receiverId) || empty($receiverType) || empty($message)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

if (!in_array($receiverType, ['company', 'passenger'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid receiver type']);
    exit();
}

$senderType = $_SESSION['user_type'];

if ($senderType === $receiverType) {
    echo json_encode(['success' => false, 'message' => 'Cannot send message to same type']);
    exit();
}

// Get sender ID based on sender type
$senderId = $_SESSION[$senderType === 'company' ? 'company_id' : 'passenger_id'];

if (empty($senderId)) {
    echo json_encode(['success' => false, 'message' => 'Invalid session']);
    exit();
}

// Insert message
$stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, sender_type, receiver_type, message) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("iisss", $senderId, $receiverId, $senderType, $receiverType, $message);
$stmt->execute();

$conn->close();

echo json_encode(['success' => true, 'message' => 'Message sent successfully']);

?>

