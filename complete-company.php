<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Company Profile - Flight Booking</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
</head>
<body>
    <div class="container">
        <div class="auth-box">
            <h1>Complete Company Profile</h1>
            <form id="completeForm" action="api/complete-company.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" id="user_id" name="user_id">
                
                <div class="form-group">
                    <label for="username">Username:</label>
                    <input type="text" id="username" name="username" required>
                </div>
                
                <div class="form-group">
                    <label for="bio">Bio:</label>
                    <textarea id="bio" name="bio" rows="4"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="address">Address:</label>
                    <textarea id="address" name="address" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="location">Location (optional):</label>
                    <input type="text" id="location" name="location">
                </div>
                
                <div class="form-group">
                    <label for="logo">Logo Image:</label>
                    <input type="file" id="logo" name="logo" accept="image/*">
                </div>
                
                <button type="submit" class="btn btn-primary">Complete Registration</button>
            </form>
            
            <div id="message" class="message"></div>
        </div>
    </div>
    
    <script>
        // Get user_id from URL parameter
        const urlParams = new URLSearchParams(window.location.search);
        const userId = urlParams.get('user_id');
        if (userId) {
            document.getElementById('user_id').value = userId;
        }
        
        $('#completeForm').on('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            $.ajax({
                url: 'api/complete-company.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        window.location.href = 'company-home.php';
                    } else {
                        $('#message').html('<div class="error">' + response.message + '</div>');
                    }
                },
                error: function() {
                    $('#message').html('<div class="error">An error occurred. Please try again.</div>');
                }
            });
        });
    </script>
</body>
</html>

