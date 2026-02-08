<?php
require_once 'db.php';
require_once 'User.php';
require_once 'session.php';

// Redirect if already logged in
if(Session::isLoggedIn()) {
    header("Location: dashboard.php");
    exit();
}

$user = new User($db);
$error = '';

if($_SERVER["REQUEST_METHOD"] == "POST") {
    $user->username = trim($_POST['username']); // can be username or email
    $user->password = trim($_POST['password']);

    if(empty($user->username) || empty($user->password)) {
        $error = "Please enter username/email and password.";
    } else {
        if($user->login()) {
    Session::startUserSession($user);

    // Role-based redirect
    if($user->role === 'admin') {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
    exit();
}
 else {
            $error = "Invalid username/email or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
</head>
<body>
    <h2>Login</h2>
    <?php if($error) echo "<p style='color:red;'>$error</p>"; ?>
    <form method="POST" action="">
        Username or Email: <input type="text" name="username" required><br>
        Password: <input type="password" name="password" required><br>
        <button type="submit">Login</button>
    </form>
    <p>Don't have an account? <a href="signup.php">Sign up here</a></p>
</body>
</html>
