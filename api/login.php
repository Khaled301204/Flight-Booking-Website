<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$conn = getDBConnection();

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Email and password are required']);
    exit();
}

// Get user
$stmt = $conn->prepare("SELECT id, email, password, type FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
    exit();
}

$user = $result->fetch_assoc();

if (!password_verify($password, $user['password'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
    exit();
}

// Set session
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_type'] = $user['type'];

// Get company_id or passenger_id
if ($user['type'] === 'company') {
    $stmt = $conn->prepare("SELECT id FROM companies WHERE user_id = ?");
    $stmt->bind_param("i", $user['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $company = $result->fetch_assoc();
    $_SESSION['company_id'] = $company['id'];
    $redirect = 'company-home.php';
} else {
    $stmt = $conn->prepare("SELECT id FROM passengers WHERE user_id = ?");
    $stmt->bind_param("i", $user['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $passenger = $result->fetch_assoc();
    $_SESSION['passenger_id'] = $passenger['id'];
    $redirect = 'passenger-home.php';
}

$conn->close();

echo json_encode([
    'success' => true,
    'message' => 'Login successful',
    'redirect' => $redirect
]);

?>

