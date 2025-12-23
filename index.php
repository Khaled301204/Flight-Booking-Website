<?php
require_once 'config/database.php';

// Redirect based on user type if logged in
if (isLoggedIn()) {
    if (isCompany()) {
        header('Location: company-home.php');
    } else {
        header('Location: passenger-home.php');
    }
    exit();
} else {
    header('Location: login.php');
    exit();
}

?>

