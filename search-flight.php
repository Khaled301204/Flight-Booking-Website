<?php
require_once 'config/database.php';
requirePassenger();

$conn = getDBConnection();
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';

// Search flights - Show all available flights by default, filter if search criteria provided
$sql = "SELECT f.*, c.username as company_name, c.logo_img 
        FROM flights f 
        JOIN companies c ON f.company_id = c.id 
        WHERE f.completed = FALSE AND f.registered_passengers < f.max_passengers";
    
$params = [];
$types = '';

// If both from and to are provided, search for flights that contain both cities
if (!empty($from) && !empty($to)) {
    $sql .= " AND f.itinerary LIKE ? AND f.itinerary LIKE ?";
    $params[] = '%' . $from . '%';
    $params[] = '%' . $to . '%';
    $types = 'ss';
}
// If only from is provided, search for flights starting from that city
elseif (!empty($from)) {
    $sql .= " AND f.itinerary LIKE ?";
    $params[] = $from . '%';  // Starts with the city name
    $types = 's';
}
// If only to is provided, search for flights going to that city
elseif (!empty($to)) {
    $sql .= " AND f.itinerary LIKE ?";
    $params[] = '%' . $to;  // Ends with the city name
    $types = 's';
}
// If no search criteria, show all available flights

$sql .= " ORDER BY f.created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$flights = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Flight - Flight Booking</title>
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
                <a href="passenger-profile.php">Profile</a>
                <a href="api/logout.php">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="search-section">
            <h1>Search for Flights</h1>
            <form id="searchForm" method="GET" action="search-flight.php">
                <div class="form-group">
                    <label for="from">From (City):</label>
                    <input type="text" id="from" name="from" value="<?php echo htmlspecialchars($from); ?>" placeholder="Enter departure city">
                </div>
                
                <div class="form-group">
                    <label for="to">To (City):</label>
                    <input type="text" id="to" name="to" value="<?php echo htmlspecialchars($to); ?>" placeholder="Enter destination city">
                </div>
                
                <button type="submit" class="btn btn-primary">Search</button>
            </form>
        </div>
        
        <div class="flights-results">
            <h2>Available Flights</h2>
            <?php if (count($flights) > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Company</th>
                            <th>Flight ID</th>
                            <th>Name</th>
                            <th>Itinerary</th>
                            <th>Fees</th>
                            <th>Available Seats</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($flights as $flight): ?>
                            <tr>
                                <td>
                                    <?php if ($flight['logo_img']): ?>
                                        <img src="uploads/<?php echo htmlspecialchars($flight['logo_img']); ?>" alt="Logo" class="small-logo">
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars($flight['company_name']); ?>
                                </td>
                                <td><?php echo htmlspecialchars($flight['flight_id']); ?></td>
                                <td><?php echo htmlspecialchars($flight['name']); ?></td>
                                <td><?php echo htmlspecialchars($flight['itinerary']); ?></td>
                                <td>$<?php echo number_format($flight['fees'], 2); ?></td>
                                <td><?php echo ($flight['max_passengers'] - $flight['registered_passengers']); ?> seats</td>
                                <td>
                                    <a href="flight-info.php?id=<?php echo $flight['id']; ?>" class="btn btn-sm">View Details</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php elseif (!empty($from) || !empty($to)): ?>
                <div class="no-results">
                    <p><strong>No flights found matching your criteria.</strong></p>
                    <p>Try searching with different cities, or <a href="search-flight.php">view all available flights</a>.</p>
                </div>
            <?php else: ?>
                <p class="info-text">Showing all available flights. Use the search form above to filter by departure or destination city.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

