<?php
require_once 'session.php';

// Redirect to login if not logged in
if(!Session::isLoggedIn()) {
    header("Location: login.php");
    exit();
}

session_start();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
</head>
<body>
    <h1>Welcome, <?php echo $_SESSION['username']; ?>!</h1>
    <p>This is your dashboard.</p>
    <a href="logout.php">Logout</a>
</body>
</html>
