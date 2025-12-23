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

// Get flights count
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM flights WHERE company_id = ?");
$stmt->bind_param("i", $companyId);
$stmt->execute();
$flightsCount = $stmt->get_result()->fetch_assoc()['count'];

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Profile - Flight Booking</title>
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
                <a href="company-messages.php">Messages</a>
                <a href="api/logout.php">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="profile-section">
            <div class="profile-header">
                <?php if ($company['logo_img']): ?>
                    <img src="uploads/<?php echo htmlspecialchars($company['logo_img']); ?>" alt="Logo" class="profile-logo">
                <?php endif; ?>
                <h1><?php echo htmlspecialchars($company['name']); ?></h1>
                <button id="editBtn" class="btn btn-secondary">Edit Profile</button>
            </div>
            
            <div id="viewMode" class="profile-content">
                <div class="profile-info">
                    <div class="info-row">
                        <label>Username:</label>
                        <span><?php echo htmlspecialchars($company['username'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-row">
                        <label>Email:</label>
                        <span><?php echo htmlspecialchars($company['email']); ?></span>
                    </div>
                    <div class="info-row">
                        <label>Telephone:</label>
                        <span><?php echo htmlspecialchars($company['tel'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-row">
                        <label>Bio:</label>
                        <span><?php echo htmlspecialchars($company['bio'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-row">
                        <label>Address:</label>
                        <span><?php echo htmlspecialchars($company['address'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-row">
                        <label>Location:</label>
                        <span><?php echo htmlspecialchars($company['location'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-row">
                        <label>Account Balance:</label>
                        <span>$<?php echo number_format($company['account_balance'], 2); ?></span>
                    </div>
                    <div class="info-row">
                        <label>Total Flights:</label>
                        <span><?php echo $flightsCount; ?></span>
                    </div>
                </div>
            </div>
            
            <div id="editMode" class="profile-content" style="display:none;">
                <form id="editForm" action="api/update-company-profile.php" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="name">Name:</label>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($company['name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="username">Username:</label>
                        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($company['username'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($company['email']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="tel">Telephone:</label>
                        <input type="tel" id="tel" name="tel" value="<?php echo htmlspecialchars($company['tel'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="bio">Bio:</label>
                        <textarea id="bio" name="bio" rows="4"><?php echo htmlspecialchars($company['bio'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Address:</label>
                        <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($company['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="location">Location:</label>
                        <input type="text" id="location" name="location" value="<?php echo htmlspecialchars($company['location'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="logo">Logo Image:</label>
                        <input type="file" id="logo" name="logo" accept="image/*">
                        <?php if ($company['logo_img']): ?>
                            <p>Current logo: <img src="uploads/<?php echo htmlspecialchars($company['logo_img']); ?>" alt="Logo" style="max-width:100px;"></p>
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
                url: 'api/update-company-profile.php',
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
    </script>
</body>
</html>

