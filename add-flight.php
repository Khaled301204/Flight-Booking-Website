<?php
require_once 'config/database.php';
requireCompany();

// Form processing now handled by AJAX via api/add-flight.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Flight - Flight Booking</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/ui-lightness/jquery-ui.css">
    <script src="js/add-flight.js"></script>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <h2>Flight Booking System</h2>
            <div class="nav-links">
                <a href="company-home.php">Home</a>
                <a href="company-profile.php">Profile</a>
                <a href="api/logout.php">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="form-container">
            <h1>Add New Flight</h1>
            <form id="addFlightForm">
                <div class="form-group">
                    <label for="flight_id">Flight ID:</label>
                    <input type="text" id="flight_id" name="flight_id" value="<?php echo htmlspecialchars($_POST['flight_id'] ?? ''); ?>" placeholder="e.g., AA123, BA456" required>
                    <small class="help-text">Unique identifier for this flight (e.g., airline code + number)</small>
                </div>
                
                <div class="form-group">
                    <label for="name">Flight Name:</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" placeholder="e.g., Express Route, Premium Service" required>
                    <small class="help-text">A descriptive name for this flight</small>
                </div>
                
                <div class="form-group">
                    <label for="itinerary">Itinerary Route:</label>
                    <input type="text" id="itinerary" name="itinerary" value="<?php echo htmlspecialchars($_POST['itinerary'] ?? ''); ?>" placeholder="e.g., New York, London, Paris" required>
                    <small class="help-text">List all cities in order, separated by commas. This is what passengers will see when searching.</small>
                </div>
                
                <div class="form-group">
                    <label for="fees">Ticket Price ($):</label>
                    <input type="number" id="fees" name="fees" step="0.01" min="0" value="<?php echo htmlspecialchars($_POST['fees'] ?? ''); ?>" placeholder="0.00" required>
                    <small class="help-text">Price per ticket in US dollars</small>
                </div>
                
                <div class="form-group">
                    <label for="max_passengers">Maximum Passengers:</label>
                    <input type="number" id="max_passengers" name="max_passengers" min="1" value="<?php echo htmlspecialchars($_POST['max_passengers'] ?? ''); ?>" placeholder="e.g., 50" required>
                    <small class="help-text">Total number of seats available on this flight</small>
                </div>
                
                <div class="form-group">
                    <label>Flight Schedule (Times for Each City):</label>
                    <div class="help-box">
                        <strong>Important:</strong> For each city in your itinerary, add the arrival and departure times. 
                        The cities you add here should match the cities in your itinerary above.
                    </div>
                    <div id="flightTimes">
                        <!-- Dynamic time inputs will be added here -->
                    </div>
                    <button type="button" id="addTimeBtn" class="btn btn-secondary">+ Add City Schedule</button>
                    <small class="help-text">Add one entry for each city in your itinerary. Example: If itinerary is "New York, London, Paris", add 3 city schedules.</small>
                </div>
                
                <button type="submit" class="btn btn-primary">Add Flight</button>
            </form>
            
            <div id="message" class="message"></div>
        </div>
    </div>
    
    <script>
        $(document).ready(function() {
            // Handle form submission via AJAX
            $('#addFlightForm').on('submit', function(e) {
            e.preventDefault();
            
            const formData = {
                flight_id: $('#flight_id').val(),
                name: $('#name').val(),
                itinerary: $('#itinerary').val(),
                fees: $('#fees').val(),
                max_passengers: $('#max_passengers').val(),
                cities: $('input[name="cities[]"]').map(function() { return $(this).val(); }).get(),
                start_dates: $('input[name="start_dates[]"]').map(function() { return $(this).val(); }).get(),
                start_times: $('input[name="start_times[]"]').map(function() { return $(this).val(); }).get(),
                end_dates: $('input[name="end_dates[]"]').map(function() { return $(this).val(); }).get(),
                end_times: $('input[name="end_times[]"]').map(function() { return $(this).val(); }).get()
            };
            
            $.ajax({
                url: 'api/add-flight.php',
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        $('#message').html('<div class="success">' + response.message + '</div>');
                        setTimeout(function() {
                            window.location.href = 'company-home.php';
                        }, 1500);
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

