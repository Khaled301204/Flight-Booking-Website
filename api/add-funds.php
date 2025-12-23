<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

requirePassenger();

$conn = getDBConnection();
$passengerId = $_SESSION['passenger_id'];
$userId = $_SESSION['user_id'];
$amount = floatval($_POST['amount'] ?? 0);

if ($amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid amount']);
    exit();
}

// Update passenger balance
$stmt = $conn->prepare("UPDATE passengers SET account_balance = account_balance + ? WHERE id = ?");
$stmt->bind_param("di", $amount, $passengerId);
$stmt->execute();

// Record transaction
$stmt = $conn->prepare("
    INSERT INTO transactions (user_id, user_type, transaction_type, amount, description) 
    VALUES (?, 'passenger', 'deposit', ?, 'Account deposit')
");
$stmt->bind_param("id", $passengerId, $amount);
$stmt->execute();

$conn->close();

echo json_encode(['success' => true, 'message' => 'Funds added successfully']);

?>

