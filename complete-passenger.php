<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Passenger Profile - Flight Booking</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
</head>
<body>
    <div class="container">
        <div class="auth-box">
            <h1>Complete Passenger Profile</h1>
            <form id="completeForm" action="api/complete-passenger.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" id="user_id" name="user_id">
                
                <div class="form-group">
                    <label for="photo">Photo:</label>
                    <input type="file" id="photo" name="photo" accept="image/*">
                </div>
                
                <div class="form-group">
                    <label for="passport">Passport Image:</label>
                    <input type="file" id="passport" name="passport" accept="image/*">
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
                url: 'api/complete-passenger.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        window.location.href = 'passenger-home.php';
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

