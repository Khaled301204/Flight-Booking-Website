<?php
require_once '../config/database.php';
require_once '../config/upload.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$conn = getDBConnection();

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$tel = trim($_POST['tel'] ?? '');
$type = $_POST['type'] ?? '';

// Validation
if (empty($name) || empty($email) || empty($password) || empty($tel) || empty($type)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

if (!in_array($type, ['company', 'passenger'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid account type']);
    exit();
}

// Check if email already exists
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Email already registered']);
    exit();
}

// Hash password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Insert user
$stmt = $conn->prepare("INSERT INTO users (name, email, password, tel, type) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $name, $email, $hashedPassword, $tel, $type);
$stmt->execute();
$userId = $conn->insert_id;

if ($type === 'company') {
    // Generate username from email
    $username = explode('@', $email)[0] . '_' . $userId;
    
    // Insert company
    $stmt = $conn->prepare("INSERT INTO companies (user_id, username, account_balance) VALUES (?, ?, 0.00)");
    $stmt->bind_param("is", $userId, $username);
    $stmt->execute();
} else {
    // Insert passenger
    $stmt = $conn->prepare("INSERT INTO passengers (user_id, account_balance) VALUES (?, 0.00)");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
}

$conn->close();

echo json_encode([
    'success' => true, 
    'message' => 'Registration successful',
    'user_id' => $userId,
    'type' => $type,
    'redirect' => $type === 'company' ? 'complete-company.php' : 'complete-passenger.php'
]);

?>

