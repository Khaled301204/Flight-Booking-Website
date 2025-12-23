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
$username = trim($_POST['username'] ?? '');
$bio = trim($_POST['bio'] ?? '');
$address = trim($_POST['address'] ?? '');
$location = trim($_POST['location'] ?? '');
$logoImg = '';

// Handle logo upload
if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
    $uploadResult = uploadFile($_FILES['logo'], 'logos/');
    if ($uploadResult['success']) {
        $logoImg = $uploadResult['filename'];
    }
}

// Get company_id from user_id
$stmt = $conn->prepare("SELECT id FROM companies WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Company not found']);
    exit();
}

$company = $result->fetch_assoc();
$companyId = $company['id'];

// Check if username already exists
if (!empty($username)) {
    $stmt = $conn->prepare("SELECT id FROM companies WHERE username = ? AND id != ?");
    $stmt->bind_param("si", $username, $companyId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Username already taken']);
        exit();
    }
}

// Update company
$updateFields = [];
$params = [];
$types = '';

if (!empty($username)) {
    $updateFields[] = "username = ?";
    $params[] = $username;
    $types .= 's';
}

if (!empty($bio)) {
    $updateFields[] = "bio = ?";
    $params[] = $bio;
    $types .= 's';
}

if (!empty($address)) {
    $updateFields[] = "address = ?";
    $params[] = $address;
    $types .= 's';
}

if (!empty($location)) {
    $updateFields[] = "location = ?";
    $params[] = $location;
    $types .= 's';
}

if (!empty($logoImg)) {
    $updateFields[] = "logo_img = ?";
    $params[] = $logoImg;
    $types .= 's';
}

if (count($updateFields) > 0) {
    $params[] = $companyId;
    $types .= 'i';
    
    $sql = "UPDATE companies SET " . implode(', ', $updateFields) . " WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
}

// Set session
$_SESSION['user_id'] = $userId;
$_SESSION['user_type'] = 'company';
$_SESSION['company_id'] = $companyId;

$conn->close();

echo json_encode(['success' => true, 'message' => 'Profile completed successfully']);

?>

