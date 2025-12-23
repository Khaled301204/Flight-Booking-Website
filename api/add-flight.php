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

$flightId = trim($_POST['flight_id'] ?? '');
$name = trim($_POST['name'] ?? '');
$itinerary = trim($_POST['itinerary'] ?? '');
$fees = floatval($_POST['fees'] ?? 0);
$maxPassengers = intval($_POST['max_passengers'] ?? 0);

// Validation
if (empty($flightId) || empty($name) || empty($itinerary) || $fees <= 0 || $maxPassengers <= 0) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

// Check if flight_id already exists
$stmt = $conn->prepare("SELECT id FROM flights WHERE flight_id = ?");
$stmt->bind_param("s", $flightId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Flight ID already exists']);
    exit();
}

// Insert flight
$stmt = $conn->prepare("
    INSERT INTO flights (company_id, flight_id, name, itinerary, fees, max_passengers, registered_passengers, pending_passengers, completed) 
    VALUES (?, ?, ?, ?, ?, ?, 0, 0, FALSE)
");
$stmt->bind_param("isssdi", $companyId, $flightId, $name, $itinerary, $fees, $maxPassengers);
$stmt->execute();
$flightDbId = $conn->insert_id;

// Insert flight times
if (isset($_POST['cities']) && is_array($_POST['cities'])) {
    $cities = $_POST['cities'];
    $startDates = $_POST['start_dates'];
    $startTimes = $_POST['start_times'];
    $endDates = $_POST['end_dates'];
    $endTimes = $_POST['end_times'];
    
    $stmt = $conn->prepare("
        INSERT INTO flight_times (flight_id, city, start_date, start_time, end_date, end_time) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    for ($i = 0; $i < count($cities); $i++) {
        if (!empty($cities[$i]) && !empty($startDates[$i]) && !empty($endDates[$i])) {
            $stmt->bind_param("isssss", $flightDbId, $cities[$i], $startDates[$i], $startTimes[$i], $endDates[$i], $endTimes[$i]);
            $stmt->execute();
        }
    }
}

$conn->close();

echo json_encode(['success' => true, 'message' => 'Flight added successfully']);

?>

