<?php
require_once '../config/database.php';
require_once '../config/upload.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

requirePassenger();

$conn = getDBConnection();
$passengerId = $_SESSION['passenger_id'];
$userId = $_SESSION['user_id'];

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$tel = trim($_POST['tel'] ?? '');

// Check if email already exists (excluding current user)
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
$stmt->bind_param("si", $email, $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Email already registered']);
    exit();
}

// Handle photo upload
$photo = null;
if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
    $uploadResult = uploadFile($_FILES['photo'], 'photos/');
    if ($uploadResult['success']) {
        $photo = $uploadResult['filename'];
    }
}

// Handle passport upload
$passportImg = null;
if (isset($_FILES['passport']) && $_FILES['passport']['error'] === UPLOAD_ERR_OK) {
    $uploadResult = uploadFile($_FILES['passport'], 'passports/');
    if ($uploadResult['success']) {
        $passportImg = $uploadResult['filename'];
    }
}

// Update user
$stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, tel = ? WHERE id = ?");
$stmt->bind_param("sssi", $name, $email, $tel, $userId);
$stmt->execute();

// Update passenger
$updateFields = [];
$params = [];
$types = '';

if ($photo) {
    $updateFields[] = "photo = ?";
    $params[] = $photo;
    $types .= 's';
}

if ($passportImg) {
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

$conn->close();

echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);

?>

