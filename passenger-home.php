<?php
require_once 'config/database.php';
requirePassenger();

$conn = getDBConnection();
$passengerId = $_SESSION['passenger_id'];

// Get passenger info
$stmt = $conn->prepare("
    SELECT p.*, u.name, u.email, u.tel 
    FROM passengers p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.id = ?
");
$stmt->bind_param("i", $passengerId);
$stmt->execute();
$passenger = $stmt->get_result()->fetch_assoc();

// Get completed flights
$stmt = $conn->prepare("
    SELECT f.*, pf.status, pf.booked_at, c.username as company_name
    FROM passenger_flights pf
    JOIN flights f ON pf.flight_id = f.id
    JOIN companies c ON f.company_id = c.id
    WHERE pf.passenger_id = ? AND pf.status = 'completed'
    ORDER BY pf.booked_at DESC
");
$stmt->bind_param("i", $passengerId);
$stmt->execute();
$completedFlights = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get current flights (pending and registered)
$stmt = $conn->prepare("
    SELECT f.*, pf.status, pf.booked_at, c.username as company_name
    FROM passenger_flights pf
    JOIN flights f ON pf.flight_id = f.id
    JOIN companies c ON f.company_id = c.id
    WHERE pf.passenger_id = ? AND pf.status IN ('pending', 'registered')
    ORDER BY pf.booked_at DESC
");
$stmt->bind_param("i", $passengerId);
$stmt->execute();
$currentFlights = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Passenger Home - Flight Booking</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <h2>Flight Booking System</h2>
            <div class="nav-links">
                <a href="passenger-profile.php">Profile</a>
                <a href="search-flight.php">Search Flight</a>
                <a href="api/logout.php">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="passenger-header">
            <?php if ($passenger['photo']): ?>
                <img src="uploads/<?php echo htmlspecialchars($passenger['photo']); ?>" alt="Photo" class="passenger-photo">
            <?php endif; ?>
            <div>
                <h1><?php echo htmlspecialchars($passenger['name']); ?></h1>
                <p><?php echo htmlspecialchars($passenger['email']); ?></p>
                <p>Tel: <?php echo htmlspecialchars($passenger['tel'] ?? 'N/A'); ?></p>
                <p><strong>Account Balance: $<?php echo number_format($passenger['account_balance'], 2); ?></strong></p>
            </div>
        </div>
        
        <div class="dashboard-section">
            <h2>Current Flights</h2>
            <?php if (count($currentFlights) > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Flight ID</th>
                            <th>Name</th>
                            <th>Company</th>
                            <th>Itinerary</th>
                            <th>Status</th>
                            <th>Booked At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($currentFlights as $flight): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($flight['flight_id']); ?></td>
                                <td><?php echo htmlspecialchars($flight['name']); ?></td>
                                <td><?php echo htmlspecialchars($flight['company_name']); ?></td>
                                <td><?php echo htmlspecialchars($flight['itinerary']); ?></td>
                                <td><?php echo ucfirst($flight['status']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($flight['booked_at'])); ?></td>
                                <td>
                                    <a href="flight-info.php?id=<?php echo $flight['id']; ?>" class="btn btn-sm">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No current flights. <a href="search-flight.php">Search for flights</a></p>
            <?php endif; ?>
        </div>
        
        <div class="dashboard-section">
            <h2>Completed Flights</h2>
            <?php if (count($completedFlights) > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Flight ID</th>
                            <th>Name</th>
                            <th>Company</th>
                            <th>Itinerary</th>
                            <th>Completed At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($completedFlights as $flight): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($flight['flight_id']); ?></td>
                                <td><?php echo htmlspecialchars($flight['name']); ?></td>
                                <td><?php echo htmlspecialchars($flight['company_name']); ?></td>
                                <td><?php echo htmlspecialchars($flight['itinerary']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($flight['booked_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No completed flights yet.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

