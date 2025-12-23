<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

requireCompany();

$conn = getDBConnection();
$companyId = $_SESSION['company_id'];
$flightId = $_POST['flight_id'] ?? 0;

// Verify flight belongs to company
$stmt = $conn->prepare("SELECT id, fees FROM flights WHERE id = ? AND company_id = ?");
$stmt->bind_param("ii", $flightId, $companyId);
$stmt->execute();
$flight = $stmt->get_result()->fetch_assoc();

if (!$flight) {
    echo json_encode(['success' => false, 'message' => 'Flight not found']);
    exit();
}

// Get all registered passengers
$stmt = $conn->prepare("
    SELECT pf.*, p.id as passenger_id
    FROM passenger_flights pf
    JOIN passengers p ON pf.passenger_id = p.id
    WHERE pf.flight_id = ? AND pf.status = 'registered'
");
$stmt->bind_param("i", $flightId);
$stmt->execute();
$passengers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Start transaction
$conn->begin_transaction();

try {
    // Refund all registered passengers
    foreach ($passengers as $passenger) {
        if ($passenger['payment_method'] === 'account') {
            // Refund to passenger account
            $stmt = $conn->prepare("UPDATE passengers SET account_balance = account_balance + ? WHERE id = ?");
            $stmt->bind_param("di", $passenger['payment_amount'], $passenger['passenger_id']);
            $stmt->execute();
            
            // Deduct from company account
            $stmt = $conn->prepare("UPDATE companies SET account_balance = account_balance - ? WHERE id = ?");
            $stmt->bind_param("di", $passenger['payment_amount'], $companyId);
            $stmt->execute();
            
            // Record refund transaction
            $stmt = $conn->prepare("
                INSERT INTO transactions (user_id, user_type, transaction_type, amount, description, related_flight_id) 
                VALUES (?, 'passenger', 'refund', ?, 'Flight cancellation refund', ?)
            ");
            $stmt->bind_param("iid", $passenger['passenger_id'], $passenger['payment_amount'], $flightId);
            $stmt->execute();
        }
        
        // Update booking status
        $stmt = $conn->prepare("UPDATE passenger_flights SET status = 'cancelled' WHERE id = ?");
        $stmt->bind_param("i", $passenger['id']);
        $stmt->execute();
    }
    
    // Mark flight as completed (cancelled)
    $stmt = $conn->prepare("UPDATE flights SET completed = TRUE, registered_passengers = 0, pending_passengers = 0 WHERE id = ?");
    $stmt->bind_param("i", $flightId);
    $stmt->execute();
    
    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Flight cancelled and all passengers refunded']);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

$conn->close();

?>

