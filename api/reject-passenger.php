<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

requireCompany();

$conn = getDBConnection();
$bookingId = $_POST['booking_id'] ?? 0;

// Get booking info
$stmt = $conn->prepare("
    SELECT pf.*, f.id as flight_id, p.id as passenger_id
    FROM passenger_flights pf
    JOIN flights f ON pf.flight_id = f.id
    JOIN passengers p ON pf.passenger_id = p.id
    WHERE pf.id = ? AND pf.status = 'pending'
");
$stmt->bind_param("i", $bookingId);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if (!$booking) {
    echo json_encode(['success' => false, 'message' => 'Booking not found']);
    exit();
}

// Start transaction
$conn->begin_transaction();

try {
    // If payment was from account, refund to passenger (money was already transferred to company in book-flight.php)
    if ($booking['payment_method'] === 'account') {
        // Get company_id from flight
        $stmt = $conn->prepare("SELECT company_id FROM flights WHERE id = ?");
        $stmt->bind_param("i", $booking['flight_id']);
        $stmt->execute();
        $flight = $stmt->get_result()->fetch_assoc();
        $companyId = $flight['company_id'];
        
        // Refund to passenger account
        $stmt = $conn->prepare("UPDATE passengers SET account_balance = account_balance + ? WHERE id = ?");
        $stmt->bind_param("di", $booking['payment_amount'], $booking['passenger_id']);
        $stmt->execute();
        
        // Deduct from company account
        $stmt = $conn->prepare("UPDATE companies SET account_balance = account_balance - ? WHERE id = ?");
        $stmt->bind_param("di", $booking['payment_amount'], $companyId);
        $stmt->execute();
        
        // Record refund transaction
        $stmt = $conn->prepare("
            INSERT INTO transactions (user_id, user_type, transaction_type, amount, description, related_flight_id) 
            VALUES (?, 'passenger', 'refund', ?, 'Booking rejection refund', ?)
        ");
        $stmt->bind_param("iid", $booking['passenger_id'], $booking['payment_amount'], $booking['flight_id']);
        $stmt->execute();
        
        // Record company transaction
        $stmt = $conn->prepare("
            INSERT INTO transactions (user_id, user_type, transaction_type, amount, description, related_flight_id) 
            VALUES (?, 'company', 'withdrawal', ?, 'Booking rejection refund to passenger', ?)
        ");
        $stmt->bind_param("iid", $companyId, $booking['payment_amount'], $booking['flight_id']);
        $stmt->execute();
    }
    
    // Update booking status
    $stmt = $conn->prepare("UPDATE passenger_flights SET status = 'cancelled' WHERE id = ?");
    $stmt->bind_param("i", $bookingId);
    $stmt->execute();
    
    // Update flight pending count
    $stmt = $conn->prepare("UPDATE flights SET pending_passengers = pending_passengers - 1 WHERE id = ?");
    $stmt->bind_param("i", $booking['flight_id']);
    $stmt->execute();
    
    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Passenger booking rejected']);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

$conn->close();

?>

