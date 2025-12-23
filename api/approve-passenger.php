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
    SELECT pf.*, f.fees, f.id as flight_id, f.registered_passengers, f.max_passengers, p.id as passenger_id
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

// Check if flight is full
if ($booking['registered_passengers'] >= $booking['max_passengers']) {
    echo json_encode(['success' => false, 'message' => 'Flight is full']);
    exit();
}

// Start transaction
$conn->begin_transaction();

try {
    // Note: Payment is already processed in book-flight.php when booking with account payment
    // For cash payments, no transfer is needed - company handles it directly
    
    // Update booking status
    $stmt = $conn->prepare("UPDATE passenger_flights SET status = 'registered' WHERE id = ?");
    $stmt->bind_param("i", $bookingId);
    $stmt->execute();
    
    // Update flight passenger counts
    $stmt = $conn->prepare("
        UPDATE flights 
        SET registered_passengers = registered_passengers + 1, 
            pending_passengers = pending_passengers - 1 
        WHERE id = ?
    ");
    $stmt->bind_param("i", $booking['flight_id']);
    $stmt->execute();
    
    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Passenger approved successfully']);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

$conn->close();

?>

