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
$flightId = intval($_POST['flight_id'] ?? 0);
$paymentMethod = $_POST['payment_method'] ?? '';

if (empty($flightId) || empty($paymentMethod)) {
    echo json_encode(['success' => false, 'message' => 'Flight ID and payment method are required']);
    exit();
}

if (!in_array($paymentMethod, ['account', 'cash'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid payment method']);
    exit();
}

// Get flight info
$stmt = $conn->prepare("SELECT * FROM flights WHERE id = ? AND completed = FALSE");
$stmt->bind_param("i", $flightId);
$stmt->execute();
$flight = $stmt->get_result()->fetch_assoc();

if (!$flight) {
    echo json_encode(['success' => false, 'message' => 'Flight not found or completed']);
    exit();
}

// Check if flight is full
if ($flight['registered_passengers'] >= $flight['max_passengers']) {
    echo json_encode(['success' => false, 'message' => 'Flight is full']);
    exit();
}

// Check if passenger already booked this flight
$stmt = $conn->prepare("SELECT id FROM passenger_flights WHERE passenger_id = ? AND flight_id = ? AND status IN ('pending', 'registered')");
$stmt->bind_param("ii", $passengerId, $flightId);
$stmt->execute();
$existingBooking = $stmt->get_result()->fetch_assoc();

if ($existingBooking) {
    echo json_encode(['success' => false, 'message' => 'You have already booked this flight']);
    exit();
}

// Get passenger balance
$stmt = $conn->prepare("SELECT account_balance FROM passengers WHERE id = ?");
$stmt->bind_param("i", $passengerId);
$stmt->execute();
$passenger = $stmt->get_result()->fetch_assoc();

if ($paymentMethod === 'account') {
    // Check if passenger has sufficient balance
    if ($passenger['account_balance'] < $flight['fees']) {
        echo json_encode(['success' => false, 'message' => 'Insufficient account balance']);
        exit();
    }
    
    // Deduct from passenger account
    $newBalance = $passenger['account_balance'] - $flight['fees'];
    $stmt = $conn->prepare("UPDATE passengers SET account_balance = ? WHERE id = ?");
    $stmt->bind_param("di", $newBalance, $passengerId);
    $stmt->execute();
    
    // Record transaction
    $stmt = $conn->prepare("INSERT INTO transactions (user_id, user_type, transaction_type, amount, description, related_flight_id) VALUES (?, 'passenger', 'payment', ?, ?, ?)");
    $description = "Flight booking payment for Flight ID: " . $flight['flight_id'];
    $stmt->bind_param("idsi", $passengerId, $flight['fees'], $description, $flightId);
    $stmt->execute();
    
    // Add to company account
    $stmt = $conn->prepare("UPDATE companies SET account_balance = account_balance + ? WHERE id = ?");
    $stmt->bind_param("di", $flight['fees'], $flight['company_id']);
    $stmt->execute();
    
    // Record company transaction
    $stmt = $conn->prepare("INSERT INTO transactions (user_id, user_type, transaction_type, amount, description, related_flight_id) VALUES (?, 'company', 'deposit', ?, ?, ?)");
    $description = "Payment received for Flight ID: " . $flight['flight_id'];
    $stmt->bind_param("idsi", $flight['company_id'], $flight['fees'], $description, $flightId);
    $stmt->execute();
}

// Create booking (pending status for company approval)
$status = ($paymentMethod === 'cash') ? 'pending' : 'pending'; // Both start as pending for company approval
$stmt = $conn->prepare("INSERT INTO passenger_flights (passenger_id, flight_id, status, payment_method, payment_amount) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("iissd", $passengerId, $flightId, $status, $paymentMethod, $flight['fees']);
$stmt->execute();

// Update flight pending count
$stmt = $conn->prepare("UPDATE flights SET pending_passengers = pending_passengers + 1 WHERE id = ?");
$stmt->bind_param("i", $flightId);
$stmt->execute();

$conn->close();

echo json_encode([
    'success' => true,
    'message' => 'Flight booked successfully. Waiting for company approval.'
]);

?>

