<?php
require_once 'config/database.php';

// If already logged in, redirect
if (isLoggedIn()) {
    if (isCompany()) {
        header('Location: company-home.php');
    } else {
        header('Location: passenger-home.php');
    }
    exit();
}

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getDBConnection();
    
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        setMessage('Email and password are required', 'error');
    } else {
        // Get user
        $stmt = $conn->prepare("SELECT id, email, password, type FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            setMessage('Invalid email or password', 'error');
        } else {
            $user = $result->fetch_assoc();
            
            if (!password_verify($password, $user['password'])) {
                setMessage('Invalid email or password', 'error');
            } else {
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
                    $conn->close();
                    header('Location: company-home.php');
                    exit();
                } else {
                    $stmt = $conn->prepare("SELECT id FROM passengers WHERE user_id = ?");
                    $stmt->bind_param("i", $user['id']);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $passenger = $result->fetch_assoc();
                    $_SESSION['passenger_id'] = $passenger['id'];
                    $conn->close();
                    header('Location: passenger-home.php');
                    exit();
                }
            }
        }
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Flight Booking</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="auth-box">
            <h1>Login</h1>
            <form method="POST" action="login.php">
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="btn btn-primary">Login</button>
            </form>
            
            <p class="login-link">Don't have an account? <a href="register.php">Register here</a></p>
            
            <?php displayMessage(); ?>
        </div>
    </div>
</body>
</html>

