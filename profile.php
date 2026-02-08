<?php
require_once 'session.php';
require_once 'db.php';
require_once 'User.php';

Session::redirectIfNotLoggedIn('login.php');

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Get user data
$query = "SELECT username, email, role, created_at FROM users WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(":id", $user_id);
$stmt->execute();
$user_data = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f4f4f4; }
        .container { max-width: 600px; margin: 0 auto; }
        .profile-card { background: white; padding: 30px; border-radius: 5px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        .info-group { margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid #eee; }
        .label { font-weight: bold; color: #555; }
        .value { margin-top: 5px; color: #333; }
        .role-badge { display: inline-block; padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .user { background: #28a745; color: white; }
        .admin { background: #dc3545; color: white; }
        .nav { margin-bottom: 20px; }
        .nav a { text-decoration: none; color: #007bff; }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="index.php">← Back to Dashboard</a>
        </div>
        
        <div class="profile-card">
            <h1>Profile Information</h1>
            
            <div class="info-group">
                <div class="label">Username</div>
                <div class="value"><?php echo htmlspecialchars($user_data['username']); ?></div>
            </div>
            
            <div class="info-group">
                <div class="label">Email</div>
                <div class="value"><?php echo htmlspecialchars($user_data['email']); ?></div>
            </div>
            
            <div class="info-group">
                <div class="label">Role</div>
                <div class="value">
                    <span class="role-badge <?php echo $user_data['role']; ?>">
                        <?php echo ucfirst($user_data['role']); ?>
                    </span>
                </div>
            </div>
            
            <div class="info-group">
                <div class="label">Member Since</div>
                <div class="value"><?php echo date('F d, Y', strtotime($user_data['created_at'])); ?></div>
            </div>
        </div>
    </div>
</body>
</html>