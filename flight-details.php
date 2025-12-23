<?php
require_once 'config/database.php';
requireCompany();

$conn = getDBConnection();
$companyId = $_SESSION['company_id'];
$flightId = $_GET['id'] ?? 0;

// Get flight info
$stmt = $conn->prepare("
    SELECT * FROM flights WHERE id = ? AND company_id = ?
");
$stmt->bind_param("ii", $flightId, $companyId);
$stmt->execute();
$flight = $stmt->get_result()->fetch_assoc();

if (!$flight) {
    header('Location: company-home.php');
    exit();
}

// Get flight times
$stmt = $conn->prepare("
    SELECT * FROM flight_times WHERE flight_id = ? ORDER BY start_date, start_time
");
$stmt->bind_param("i", $flightId);
$stmt->execute();
$flightTimes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get pending passengers
$stmt = $conn->prepare("
    SELECT pf.*, p.id as passenger_id, u.name, u.email, u.tel, p.photo 
    FROM passenger_flights pf
    JOIN passengers p ON pf.passenger_id = p.id
    JOIN users u ON p.user_id = u.id
    WHERE pf.flight_id = ? AND pf.status = 'pending'
");
$stmt->bind_param("i", $flightId);
$stmt->execute();
$pendingPassengers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get registered passengers
$stmt = $conn->prepare("
    SELECT pf.*, p.id as passenger_id, u.name, u.email, u.tel, p.photo 
    FROM passenger_flights pf
    JOIN passengers p ON pf.passenger_id = p.id
    JOIN users u ON p.user_id = u.id
    WHERE pf.flight_id = ? AND pf.status = 'registered'
");
$stmt->bind_param("i", $flightId);
$stmt->execute();
$registeredPassengers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Flight Details - Flight Booking</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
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
        <div class="flight-details">
            <h1>Flight Details</h1>
            
            <div class="flight-info">
                <div class="info-row">
                    <label>Flight ID:</label>
                    <span><?php echo htmlspecialchars($flight['flight_id']); ?></span>
                </div>
                <div class="info-row">
                    <label>Name:</label>
                    <span><?php echo htmlspecialchars($flight['name']); ?></span>
                </div>
                <div class="info-row">
                    <label>Itinerary:</label>
                    <span><?php echo htmlspecialchars($flight['itinerary']); ?></span>
                </div>
                <div class="info-row">
                    <label>Fees:</label>
                    <span>$<?php echo number_format($flight['fees'], 2); ?></span>
                </div>
                <div class="info-row">
                    <label>Passengers:</label>
                    <span><?php echo $flight['registered_passengers']; ?>/<?php echo $flight['max_passengers']; ?> (<?php echo $flight['pending_passengers']; ?> pending)</span>
                </div>
                <div class="info-row">
                    <label>Status:</label>
                    <span><?php echo $flight['completed'] ? 'Completed' : 'Active'; ?></span>
                </div>
            </div>
            
            <div class="flight-times">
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
            
            <div class="passengers-section">
                <div class="pending-passengers">
                    <h2>Pending Passengers (<?php echo count($pendingPassengers); ?>)</h2>
                    <?php if (count($pendingPassengers) > 0): ?>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Tel</th>
                                    <th>Payment Method</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pendingPassengers as $passenger): ?>
                                    <tr>
                                        <td>
                                            <?php if ($passenger['photo']): ?>
                                                <img src="uploads/<?php echo htmlspecialchars($passenger['photo']); ?>" alt="Photo" class="small-avatar">
                                            <?php endif; ?>
                                            <?php echo htmlspecialchars($passenger['name']); ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($passenger['email']); ?></td>
                                        <td><?php echo htmlspecialchars($passenger['tel'] ?? 'N/A'); ?></td>
                                        <td><?php echo ucfirst($passenger['payment_method']); ?></td>
                                        <td>
                                            <button onclick="approvePassenger(<?php echo $passenger['id']; ?>)" class="btn btn-sm btn-success">Approve</button>
                                            <button onclick="rejectPassenger(<?php echo $passenger['id']; ?>)" class="btn btn-sm btn-danger">Reject</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p>No pending passengers</p>
                    <?php endif; ?>
                </div>
                
                <div class="registered-passengers">
                    <h2>Registered Passengers (<?php echo count($registeredPassengers); ?>)</h2>
                    <?php if (count($registeredPassengers) > 0): ?>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Tel</th>
                                    <th>Payment Method</th>
                                    <th>Booked At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($registeredPassengers as $passenger): ?>
                                    <tr>
                                        <td>
                                            <?php if ($passenger['photo']): ?>
                                                <img src="uploads/<?php echo htmlspecialchars($passenger['photo']); ?>" alt="Photo" class="small-avatar">
                                            <?php endif; ?>
                                            <?php echo htmlspecialchars($passenger['name']); ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($passenger['email']); ?></td>
                                        <td><?php echo htmlspecialchars($passenger['tel'] ?? 'N/A'); ?></td>
                                        <td><?php echo ucfirst($passenger['payment_method']); ?></td>
                                        <td><?php echo date('M d, Y H:i', strtotime($passenger['booked_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p>No registered passengers</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (!$flight['completed']): ?>
                <div class="flight-actions">
                    <button onclick="cancelFlight(<?php echo $flight['id']; ?>)" class="btn btn-danger">Cancel Flight & Refund Passengers</button>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function approvePassenger(bookingId) {
            if (confirm('Approve this passenger?')) {
                $.ajax({
                    url: 'api/approve-passenger.php',
                    type: 'POST',
                    data: { booking_id: bookingId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            location.reload();
                        } else {
                            alert(response.message);
                        }
                    }
                });
            }
        }
        
        function rejectPassenger(bookingId) {
            if (confirm('Reject this passenger booking?')) {
                $.ajax({
                    url: 'api/reject-passenger.php',
                    type: 'POST',
                    data: { booking_id: bookingId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            location.reload();
                        } else {
                            alert(response.message);
                        }
                    }
                });
            }
        }
        
        function cancelFlight(flightId) {
            if (confirm('Cancel this flight and refund all passengers? This action cannot be undone.')) {
                $.ajax({
                    url: 'api/cancel-flight.php',
                    type: 'POST',
                    data: { flight_id: flightId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            alert(response.message);
                            window.location.href = 'company-home.php';
                        } else {
                            alert(response.message);
                        }
                    }
                });
            }
        }
    </script>
</body>
</html>

