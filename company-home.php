<?php
require_once 'config/database.php';
requireCompany();

$conn = getDBConnection();
$companyId = $_SESSION['company_id'];

// Get company info
$stmt = $conn->prepare("
    SELECT c.*, u.name, u.email, u.tel 
    FROM companies c 
    JOIN users u ON c.user_id = u.id 
    WHERE c.id = ?
");
$stmt->bind_param("i", $companyId);
$stmt->execute();
$company = $stmt->get_result()->fetch_assoc();

// Get flights
$stmt = $conn->prepare("
    SELECT id, flight_id, name, itinerary, fees, max_passengers, 
           registered_passengers, pending_passengers, completed 
    FROM flights 
    WHERE company_id = ? 
    ORDER BY created_at DESC
");
$stmt->bind_param("i", $companyId);
$stmt->execute();
$flights = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Home - Flight Booking</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <h2>Flight Booking System</h2>
            <div class="nav-links">
                <a href="company-profile.php">Profile</a>
                <a href="company-messages.php">Messages</a>
                <a href="api/logout.php">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="company-header">
            <?php if ($company['logo_img']): ?>
                <img src="uploads/<?php echo htmlspecialchars($company['logo_img']); ?>" alt="Logo" class="company-logo">
            <?php endif; ?>
            <h1><?php echo htmlspecialchars($company['name']); ?></h1>
        </div>
        
        <div class="dashboard-section">
            <div class="section-header">
                <h2>My Flights</h2>
                <a href="add-flight.php" class="btn btn-primary">Add Flight</a>
            </div>
            
            <div class="flights-list">
                <?php if (count($flights) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Flight ID</th>
                                <th>Name</th>
                                <th>Itinerary</th>
                                <th>Registered</th>
                                <th>Pending</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($flights as $flight): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($flight['flight_id']); ?></td>
                                    <td><?php echo htmlspecialchars($flight['name']); ?></td>
                                    <td><?php echo htmlspecialchars($flight['itinerary']); ?></td>
                                    <td><?php echo $flight['registered_passengers']; ?>/<?php echo $flight['max_passengers']; ?></td>
                                    <td><?php echo $flight['pending_passengers']; ?></td>
                                    <td><?php echo $flight['completed'] ? 'Completed' : 'Active'; ?></td>
                                    <td>
                                        <a href="flight-details.php?id=<?php echo $flight['id']; ?>" class="btn btn-sm">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No flights yet. <a href="add-flight.php">Add your first flight</a></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>

