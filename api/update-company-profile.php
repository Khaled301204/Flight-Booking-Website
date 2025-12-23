<?php
require_once '../config/database.php';
require_once '../config/upload.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

requireCompany();

$conn = getDBConnection();
$companyId = $_SESSION['company_id'];
$userId = $_SESSION['user_id'];

$name = trim($_POST['name'] ?? '');
$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$tel = trim($_POST['tel'] ?? '');
$bio = trim($_POST['bio'] ?? '');
$address = trim($_POST['address'] ?? '');
$location = trim($_POST['location'] ?? '');

// Check if username already exists (excluding current company)
$stmt = $conn->prepare("SELECT id FROM companies WHERE username = ? AND id != ?");
$stmt->bind_param("si", $username, $companyId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Username already taken']);
    exit();
}

// Check if email already exists (excluding current user)
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
$stmt->bind_param("si", $email, $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Email already registered']);
    exit();
}

// Handle logo upload
$logoImg = null;
if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
    $uploadResult = uploadFile($_FILES['logo'], 'logos/');
    if ($uploadResult['success']) {
        $logoImg = $uploadResult['filename'];
    }
}

// Update user
$stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, tel = ? WHERE id = ?");
$stmt->bind_param("sssi", $name, $email, $tel, $userId);
$stmt->execute();

// Update company
if ($logoImg) {
    $stmt = $conn->prepare("UPDATE companies SET username = ?, bio = ?, address = ?, location = ?, logo_img = ? WHERE id = ?");
    $stmt->bind_param("sssssi", $username, $bio, $address, $location, $logoImg, $companyId);
} else {
    $stmt = $conn->prepare("UPDATE companies SET username = ?, bio = ?, address = ?, location = ? WHERE id = ?");
    $stmt->bind_param("ssssi", $username, $bio, $address, $location, $companyId);
}
$stmt->execute();

$conn->close();

echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);

?>

