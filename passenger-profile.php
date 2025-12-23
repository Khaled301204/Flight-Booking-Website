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

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Passenger Profile - Flight Booking</title>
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
        <div class="profile-section">
            <div class="profile-header">
                <?php if ($passenger['photo']): ?>
                    <img src="uploads/<?php echo htmlspecialchars($passenger['photo']); ?>" alt="Photo" class="profile-photo">
                <?php endif; ?>
                <h1><?php echo htmlspecialchars($passenger['name']); ?></h1>
                <button id="editBtn" class="btn btn-secondary">Edit Profile</button>
            </div>
            
            <div id="viewMode" class="profile-content">
                <div class="profile-info">
                    <div class="info-row">
                        <label>Name:</label>
                        <span><?php echo htmlspecialchars($passenger['name']); ?></span>
                    </div>
                    <div class="info-row">
                        <label>Email:</label>
                        <span><?php echo htmlspecialchars($passenger['email']); ?></span>
                    </div>
                    <div class="info-row">
                        <label>Telephone:</label>
                        <span><?php echo htmlspecialchars($passenger['tel'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-row">
                        <label>Account Balance:</label>
                        <span>$<?php echo number_format($passenger['account_balance'], 2); ?></span>
                    </div>
                    <div class="info-row">
                        <label>Photo:</label>
                        <?php if ($passenger['photo']): ?>
                            <img src="uploads/<?php echo htmlspecialchars($passenger['photo']); ?>" alt="Photo" style="max-width:200px;">
                        <?php else: ?>
                            <span>No photo</span>
                        <?php endif; ?>
                    </div>
                    <div class="info-row">
                        <label>Passport Image:</label>
                        <?php if ($passenger['passport_img']): ?>
                            <img src="uploads/<?php echo htmlspecialchars($passenger['passport_img']); ?>" alt="Passport" style="max-width:200px;">
                        <?php else: ?>
                            <span>No passport image</span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="account-section">
                    <h3>Add Funds to Account</h3>
                    <form id="addFundsForm">
                        <div class="form-group">
                            <label for="amount">Amount ($):</label>
                            <input type="number" id="amount" name="amount" step="0.01" min="0.01" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Add Funds</button>
                    </form>
                    <div id="fundsMessage" class="message"></div>
                </div>
            </div>
            
            <div id="editMode" class="profile-content" style="display:none;">
                <form id="editForm" action="api/update-passenger-profile.php" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="name">Name:</label>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($passenger['name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($passenger['email']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="tel">Telephone:</label>
                        <input type="tel" id="tel" name="tel" value="<?php echo htmlspecialchars($passenger['tel'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="photo">Photo:</label>
                        <input type="file" id="photo" name="photo" accept="image/*">
                        <?php if ($passenger['photo']): ?>
                            <p>Current photo: <img src="uploads/<?php echo htmlspecialchars($passenger['photo']); ?>" alt="Photo" style="max-width:100px;"></p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="passport">Passport Image:</label>
                        <input type="file" id="passport" name="passport" accept="image/*">
                        <?php if ($passenger['passport_img']): ?>
                            <p>Current passport: <img src="uploads/<?php echo htmlspecialchars($passenger['passport_img']); ?>" alt="Passport" style="max-width:100px;"></p>
                        <?php endif; ?>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <button type="button" id="cancelEdit" class="btn btn-secondary">Cancel</button>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        $('#editBtn').on('click', function() {
            $('#viewMode').hide();
            $('#editMode').show();
        });
        
        $('#cancelEdit').on('click', function() {
            $('#viewMode').show();
            $('#editMode').hide();
            location.reload();
        });
        
        $('#editForm').on('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            $.ajax({
                url: 'api/update-passenger-profile.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert(response.message);
                    }
                },
                error: function() {
                    alert('An error occurred. Please try again.');
                }
            });
        });
        
        $('#addFundsForm').on('submit', function(e) {
            e.preventDefault();
            const amount = $('#amount').val();
            
            $.ajax({
                url: 'api/add-funds.php',
                type: 'POST',
                data: { amount: amount },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        $('#fundsMessage').html('<div class="success">' + response.message + '</div>');
                        $('#amount').val('');
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        $('#fundsMessage').html('<div class="error">' + response.message + '</div>');
                    }
                },
                error: function() {
                    $('#fundsMessage').html('<div class="error">An error occurred. Please try again.</div>');
                }
            });
        });
    </script>
</body>
</html>

