<?php
require_once 'session.php';
require_once 'db.php';
require_once 'User.php';

Session::redirectIfNotLoggedIn('login.php');

$database = new Database();
$db = $database->getConnection();
$user = new User($db);

$user->id = $_SESSION['user_id'];
$error = '';
$success = '';

// Check if already has student profile
if($user->isStudent()) {
    header("Location: student_dashboard.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $enrollment_no = trim($_POST['enrollment_no']);
    $course = trim($_POST['course']);
    $semester = trim($_POST['semester']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    // Validate
    if(empty($full_name) || empty($enrollment_no) || empty($course) || empty($semester)) {
        $error = "Please fill all required fields";
    } else {
        // Check if enrollment number already exists
        $query = "SELECT student_id FROM students WHERE enrollment_no = :enrollment_no";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":enrollment_no", $enrollment_no);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            $error = "Enrollment number already exists";
        } else {
            // Insert student profile
            $query = "INSERT INTO students (user_id, full_name, enrollment_no, course, semester, phone, address) 
                      VALUES (:user_id, :full_name, :enrollment_no, :course, :semester, :phone, :address)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(":user_id", $user->id);
            $stmt->bindParam(":full_name", $full_name);
            $stmt->bindParam(":enrollment_no", $enrollment_no);
            $stmt->bindParam(":course", $course);
            $stmt->bindParam(":semester", $semester);
            $stmt->bindParam(":phone", $phone);
            $stmt->bindParam(":address", $address);
            
            if($stmt->execute()) {
                $success = "Profile completed successfully! Redirecting to dashboard...";
                echo "<script>setTimeout(function() { window.location.href = 'student_dashboard.php'; }, 2000);</script>";
            } else {
                $error = "Failed to save profile. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Profile</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .profile-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        
        h2 {
            color: #333;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }
        
        label span {
            color: #f44336;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        textarea {
            min-height: 80px;
            resize: vertical;
        }
        
        .btn-submit {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #4CAF50 0%, #2E7D32 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(76, 175, 80, 0.2);
        }
    </style>
</head>
<body>
    <div class="profile-container">
        <h2>Complete Your Profile</h2>
        
        <?php if($success): ?>
            <div class="alert alert-success">
                <?php echo $success; ?>
            </div>
        <?php else: ?>
            <?php if($error): ?>
                <div class="alert alert-danger">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Full Name <span>*</span></label>
                    <input type="text" name="full_name" required 
                           value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label>Enrollment Number <span>*</span></label>
                    <input type="text" name="enrollment_no" required 
                           value="<?php echo htmlspecialchars($_POST['enrollment_no'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label>Course <span>*</span></label>
                    <select name="course" required>
                        <option value="">Select Course</option>
                        <option value="B.Tech" <?php echo ($_POST['course'] ?? '') == 'B.Tech' ? 'selected' : ''; ?>>B.Tech</option>
                        <option value="MBA" <?php echo ($_POST['course'] ?? '') == 'MBA' ? 'selected' : ''; ?>>MBA</option>
                        <option value="B.Sc" <?php echo ($_POST['course'] ?? '') == 'B.Sc' ? 'selected' : ''; ?>>B.Sc</option>
                        <option value="M.Sc" <?php echo ($_POST['course'] ?? '') == 'M.Sc' ? 'selected' : ''; ?>>M.Sc</option>
                        <option value="B.Com" <?php echo ($_POST['course'] ?? '') == 'B.Com' ? 'selected' : ''; ?>>B.Com</option>
                        <option value="M.Com" <?php echo ($_POST['course'] ?? '') == 'M.Com' ? 'selected' : ''; ?>>M.Com</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Semester <span>*</span></label>
                    <select name="semester" required>
                        <option value="">Select Semester</option>
                        <?php for($i = 1; $i <= 8; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo ($_POST['semester'] ?? '') == $i ? 'selected' : ''; ?>>
                                Semester <?php echo $i; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="phone" 
                           value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                </div>
                
                <button type="submit" class="btn-submit">
                    Complete Profile & Continue
                </button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>