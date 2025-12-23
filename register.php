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

// Form processing now handled by AJAX via api/register.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Flight Booking</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <div class="container">
        <div class="auth-box">
            <h1>Register</h1>
            <form id="registerForm">
                <div class="form-group">
                    <label for="name">Full Name:</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <div class="form-group">
                    <label for="tel">Telephone:</label>
                    <input type="tel" id="tel" name="tel" value="<?php echo htmlspecialchars($_POST['tel'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="type">Account Type:</label>
                    <select id="type" name="type" required>
                        <option value="">Select Type</option>
                        <option value="company" <?php echo (isset($_POST['type']) && $_POST['type'] === 'company') ? 'selected' : ''; ?>>Company</option>
                        <option value="passenger" <?php echo (isset($_POST['type']) && $_POST['type'] === 'passenger') ? 'selected' : ''; ?>>Passenger</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">Register</button>
            </form>
            
            <p class="login-link">Already have an account? <a href="login.php">Login here</a></p>
            
            <div id="message" class="message"></div>
        </div>
    </div>
    
    <script>
        $(document).ready(function() {
            $('#registerForm').on('submit', function(e) {
            e.preventDefault();
            const formData = $(this).serialize();
            
            $.ajax({
                url: 'api/register.php',
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        // Redirect to complete profile page
                        const completePage = response.type === 'company' 
                            ? 'complete-company.php?user_id=' + response.user_id
                            : 'complete-passenger.php?user_id=' + response.user_id;
                        window.location.href = completePage;
                    } else {
                        $('#message').html('<div class="error">' + response.message + '</div>');
                    }
                },
                error: function() {
                    $('#message').html('<div class="error">An error occurred. Please try again.</div>');
                }
            });
        });
        });
    </script>
</body>
</html>

