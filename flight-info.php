<?php
require_once 'config/database.php';
requirePassenger();

$conn = getDBConnection();
$passengerId = $_SESSION['passenger_id'];
$flightId = $_GET['id'] ?? 0;

// Form processing now handled by AJAX via api/book-flight.php

// Get flight info
$stmt = $conn->prepare("
    SELECT f.*, c.username as company_name, c.id as company_id, c.logo_img, c.bio, c.address
    FROM flights f 
    JOIN companies c ON f.company_id = c.id 
    WHERE f.id = ? AND f.completed = FALSE
");
$stmt->bind_param("i", $flightId);
$stmt->execute();
$flight = $stmt->get_result()->fetch_assoc();

if (!$flight) {
    header('Location: search-flight.php');
    exit();
}

// Get flight times
$stmt = $conn->prepare("
    SELECT * FROM flight_times WHERE flight_id = ? ORDER BY start_date, start_time
");
$stmt->bind_param("i", $flightId);
$stmt->execute();
$flightTimes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Check if passenger already booked this flight
$stmt = $conn->prepare("
    SELECT id, status FROM passenger_flights 
    WHERE passenger_id = ? AND flight_id = ? AND status IN ('pending', 'registered')
");
$stmt->bind_param("ii", $passengerId, $flightId);
$stmt->execute();
$existingBooking = $stmt->get_result()->fetch_assoc();

// Get passenger balance
$stmt = $conn->prepare("SELECT account_balance FROM passengers WHERE id = ?");
$stmt->bind_param("i", $passengerId);
$stmt->execute();
$passengerBalance = $stmt->get_result()->fetch_assoc()['account_balance'];

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Flight Info - Flight Booking</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <h2>Flight Booking System</h2>
            <div class="nav-links">
                <a href="passenger-home.php">Home</a>
                <a href="search-flight.php">Search Flight</a>
                <a href="api/logout.php">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="flight-info-page">
            <div class="company-info">
                <?php if ($flight['logo_img']): ?>
                    <img src="uploads/<?php echo htmlspecialchars($flight['logo_img']); ?>" alt="Logo" class="company-logo">
                <?php endif; ?>
                <h2><?php echo htmlspecialchars($flight['company_name']); ?></h2>
                <?php if ($flight['bio']): ?>
                    <p><?php echo htmlspecialchars($flight['bio']); ?></p>
                <?php endif; ?>
            </div>
            
            <div class="flight-details-info">
                <h1><?php echo htmlspecialchars($flight['name']); ?></h1>
                
                <div class="info-row">
                    <label>Flight ID:</label>
                    <span><?php echo htmlspecialchars($flight['flight_id']); ?></span>
                </div>
                
                <div class="info-row">
                    <label>Itinerary:</label>
                    <span><?php echo htmlspecialchars($flight['itinerary']); ?></span>
                </div>
                
                <div class="info-row">
                    <label>Fees:</label>
                    <span class="price">$<?php echo number_format($flight['fees'], 2); ?></span>
                </div>
                
                <div class="info-row">
                    <label>Available Seats:</label>
                    <span><?php echo ($flight['max_passengers'] - $flight['registered_passengers']); ?>/<?php echo $flight['max_passengers']; ?></span>
                </div>
            </div>
            
            <div class="flight-times-section">
                <h2>Flight Schedule</h2>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>City</th>
                            <th>Start Date & Time</th>
                            <th>End Date & Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($flightTimes as $time): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($time['city']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($time['start_date'])); ?> <?php echo date('H:i', strtotime($time['start_time'])); ?></td>
                                <td><?php echo date('M d, Y', strtotime($time['end_date'])); ?> <?php echo date('H:i', strtotime($time['end_time'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($existingBooking): ?>
                <div class="booking-status">
                    <h3>Your Booking Status: <?php echo ucfirst($existingBooking['status']); ?></h3>
                    <p>You have already booked this flight.</p>
                </div>
            <?php else: ?>
                <?php if (($flight['max_passengers'] - $flight['registered_passengers']) > 0): ?>
                    <div class="booking-section">
                        <h2>Book This Flight</h2>
                        <p>Your Account Balance: $<?php echo number_format($passengerBalance, 2); ?></p>
                        
                        <form id="bookFlightForm">
                            <input type="hidden" name="flight_id" id="flight_id" value="<?php echo $flight['id']; ?>">
                            
                            <div class="form-group">
                                <label>Payment Method:</label>
                                <select id="payment_method" name="payment_method" required>
                                    <option value="">Select Payment Method</option>
                                    <option value="account" <?php echo $passengerBalance >= $flight['fees'] ? '' : 'disabled'; ?>>From Account ($<?php echo number_format($passengerBalance, 2); ?>)</option>
                                    <option value="cash">Cash (Pay directly to company)</option>
                                </select>
                                <?php if ($passengerBalance < $flight['fees']): ?>
                                    <p class="warning">Insufficient balance. Please add funds or choose cash payment.</p>
                                <?php endif; ?>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">Book Flight</button>
                        </form>
                        
                        <div id="message" class="message"></div>
                    </div>
                <?php else: ?>
                    <div class="booking-status">
                        <h3>Flight Full</h3>
                        <p>This flight is fully booked.</p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            
            <div class="message-company-section">
                <h2>Message Company</h2>
                <a href="messages.php?company_id=<?php echo $flight['company_id']; ?>" class="btn btn-secondary">Send Message</a>
            </div>
        </div>
    </div>
    
    <script>
        $(document).ready(function() {
            $('#bookFlightForm').on('submit', function(e) {
                e.preventDefault();
                const formData = $(this).serialize();
                
                $.ajax({
                    url: 'api/book-flight.php',
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            $('#message').html('<div class="success">' + response.message + '</div>');
                            setTimeout(function() {
                                window.location.href = 'passenger-home.php';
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

