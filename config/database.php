<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'flight_booking');

// Create connection
function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    return $conn;
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_type']);
}

// Check if user is company
function isCompany() {
    return isLoggedIn() && $_SESSION['user_type'] === 'company';
}

// Check if user is passenger
function isPassenger() {
    return isLoggedIn() && $_SESSION['user_type'] === 'passenger';
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        // Determine correct path based on current directory
        $currentDir = dirname($_SERVER['PHP_SELF']);
        if (strpos($currentDir, '/api') !== false || strpos($currentDir, '\\api') !== false) {
            header('Location: ../login.php');
        } else {
            header('Location: login.php');
        }
        exit();
    }
}

// Redirect if not company
function requireCompany() {
    requireLogin();
    if (!isCompany()) {
        $currentDir = dirname($_SERVER['PHP_SELF']);
        if (strpos($currentDir, '/api') !== false || strpos($currentDir, '\\api') !== false) {
            header('Location: ../index.php');
        } else {
            header('Location: index.php');
        }
        exit();
    }
}

// Redirect if not passenger
function requirePassenger() {
    requireLogin();
    if (!isPassenger()) {
        $currentDir = dirname($_SERVER['PHP_SELF']);
        if (strpos($currentDir, '/api') !== false || strpos($currentDir, '\\api') !== false) {
            header('Location: ../index.php');
        } else {
            header('Location: index.php');
        }
        exit();
    }
}

// Session message helpers (for traditional PHP form submissions)
function setMessage($message, $type = 'success') {
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $type;
}

function getMessage() {
    if (isset($_SESSION['message'])) {
        $message = $_SESSION['message'];
        $type = $_SESSION['message_type'] ?? 'success';
        unset($_SESSION['message']);
        unset($_SESSION['message_type']);
        return ['message' => $message, 'type' => $type];
    }
    return null;
}

function displayMessage() {
    $msg = getMessage();
    if ($msg) {
        $class = $msg['type'] === 'error' ? 'error' : ($msg['type'] === 'warning' ? 'warning' : 'success');
        echo '<div class="message"><div class="' . $class . '">' . htmlspecialchars($msg['message']) . '</div></div>';
    }
}

?>

