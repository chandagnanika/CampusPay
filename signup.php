<?php
require_once 'db.php';
require_once 'User.php';
require_once 'session.php';

$user = new User($db);

$error = '';
$success = '';

if($_SERVER["REQUEST_METHOD"] == "POST") {
    $user->username = trim($_POST['username']);
    $user->email = trim($_POST['email']);
    $user->password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $user->role = 'user'; // Default role

    // Validation
    if(empty($user->username) || empty($user->email) || empty($user->password)) {
        $error = "Please fill all required fields.";
    } elseif($user->password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif(strlen($user->password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        // Attempt to create user
        if($user->signup()) {
            $success = "Registration successful! You can now login.";
            // Clear form
            $user->username = $user->email = '';
        } else {
            $error = "Username or email already exists.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; }
        .container { max-width: 400px; margin: 50px auto; padding: 20px; background: white; border-radius: 5px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #333; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; }
        input[type="text"], input[type="email"], input[type="password"] { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        button { width: 100%; padding: 10px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #0056b3; }
        .alert { padding: 10px; margin-bottom: 15px; border-radius: 4px; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        .login-link { text-align: center; margin-top: 15px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Sign Up</h2>
        
        <?php if($error): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert success"><?php echo $success; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Username *</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($user->username ?? ''); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($user->email ?? ''); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Password * (min 6 characters)</label>
                <input type="password" name="password" required>
            </div>
            
            <div class="form-group">
                <label>Confirm Password *</label>
                <input type="password" name="confirm_password" required>
            </div>
            
            <button type="submit">Sign Up</button>
        </form>
        
        <div class="login-link">
            Already have an account? <a href="login.php">Login here</a>
        </div>
    </div>
</body>
</html>