<?php
require_once '../config/database.php';
require_once '../config/upload.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$conn = getDBConnection();

$userId = $_POST['user_id'] ?? 0;
$photo = '';
$passportImg = '';

// Handle photo upload
if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
    $uploadResult = uploadFile($_FILES['photo'], 'photos/');
    if ($uploadResult['success']) {
        $photo = $uploadResult['filename'];
    }
}

// Handle passport upload
if (isset($_FILES['passport']) && $_FILES['passport']['error'] === UPLOAD_ERR_OK) {
    $uploadResult = uploadFile($_FILES['passport'], 'passports/');
    if ($uploadResult['success']) {
        $passportImg = $uploadResult['filename'];
    }
}

// Get passenger_id from user_id
$stmt = $conn->prepare("SELECT id FROM passengers WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Passenger not found']);
    exit();
}

$passenger = $result->fetch_assoc();
$passengerId = $passenger['id'];

// Update passenger
$updateFields = [];
$params = [];
$types = '';

if (!empty($photo)) {
    $updateFields[] = "photo = ?";
    $params[] = $photo;
    $types .= 's';
}

if (!empty($passportImg)) {
    $updateFields[] = "passport_img = ?";
    $params[] = $passportImg;
    $types .= 's';
}

if (count($updateFields) > 0) {
    $params[] = $passengerId;
    $types .= 'i';
    
    $sql = "UPDATE passengers SET " . implode(', ', $updateFields) . " WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
}

// Set session
$_SESSION['user_id'] = $userId;
$_SESSION['user_type'] = 'passenger';
$_SESSION['passenger_id'] = $passengerId;

$conn->close();

echo json_encode(['success' => true, 'message' => 'Profile completed successfully']);

?>

