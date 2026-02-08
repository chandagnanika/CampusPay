<?php
// register.php - Student Registration Page
require_once 'session.php';

require_once 'db.php';

$error = '';
$success = '';

// If user is already logged in, redirect to appropriate dashboard
if(isset($_SESSION['user_id'])) {
    if($_SESSION['role'] == 'admin') {
        header("Location: admin.php");
    } else {
        header("Location: student_dashboard.php");
    }
    exit();
}

if($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $full_name = trim($_POST['full_name']);
    $enrollment_no = trim($_POST['enrollment_no']);
    $course = $_POST['course'] ?? '';
    $semester = $_POST['semester'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    
    // Validate inputs
    $errors = [];
    
    // Username validation
    if(empty($username)) {
        $errors[] = "Username is required.";
    } elseif(strlen($username) < 3) {
        $errors[] = "Username must be at least 3 characters.";
    } elseif(!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = "Username can only contain letters, numbers, and underscores.";
    }
    
    // Email validation
    if(empty($email)) {
        $errors[] = "Email is required.";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    
    // Password validation
    if(empty($password)) {
        $errors[] = "Password is required.";
    } elseif(strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    } elseif($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }
    
    // Student details validation
    if(empty($full_name)) {
        $errors[] = "Full name is required.";
    }
    
    if(empty($enrollment_no)) {
        $errors[] = "Enrollment number is required.";
    }
    
    if(empty($course)) {
        $errors[] = "Please select a course.";
    }
    
    if(empty($semester)) {
        $errors[] = "Please select semester.";
    }
    
    // Phone validation
    if(!empty($phone) && !preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = "Please enter a valid 10-digit phone number.";
    }
    
    // Check if username already exists
    if(empty($errors)) {
        try {
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if($stmt->rowCount() > 0) {
                $errors[] = "Username or email already exists.";
            }
        } catch(PDOException $e) {
            $errors[] = "Database error. Please try again.";
        }
    }
    
    // Check if enrollment number already exists
    if(empty($errors)) {
        try {
            $stmt = $conn->prepare("SELECT student_id FROM students WHERE enrollment_no = ?");
            $stmt->execute([$enrollment_no]);
            if($stmt->rowCount() > 0) {
                $errors[] = "Enrollment number already registered.";
            }
        } catch(PDOException $e) {
            $errors[] = "Database error. Please try again.";
        }
    }
    
    // If no errors, register user
    if(empty($errors)) {
        try {
            // Start transaction
            $conn->beginTransaction();
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert into users table
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'user')");
            $stmt->execute([$username, $email, $hashed_password]);
            $user_id = $conn->lastInsertId();
            
            // Insert into students table
            $stmt = $conn->prepare("INSERT INTO students (user_id, full_name, enrollment_no, course, semester, phone, address) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $full_name, $enrollment_no, $course, $semester, $phone, $address]);
            
            // Commit transaction
            $conn->commit();
            
            $success = "Registration successful! You can now login.";
            
            // Clear form
            $username = $email = $full_name = $enrollment_no = $phone = $address = '';
            $course = $semester = '';
            
        } catch(PDOException $e) {
            $conn->rollBack();
            $error = "Registration failed. Please try again. Error: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - CampusPay</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #858796;
            --success-color: #1cc88a;
            --danger-color: #e74a3b;
            --warning-color: #f6c23e;
            --info-color: #36b9cc;
        }
        
        body {
            background: linear-gradient(135deg, var(--primary-color) 0%, #224abe 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .register-container {
            max-width: 1000px;
            width: 100%;
        }
        
        .register-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
        }
        
        .register-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, #224abe 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .register-header h1 {
            font-size: 2.5rem;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .register-header p {
            opacity: 0.9;
            margin-bottom: 0;
        }
        
        .register-body {
            padding: 40px;
        }
        
        .form-section {
            margin-bottom: 30px;
            padding-bottom: 25px;
            border-bottom: 1px solid #eee;
        }
        
        .section-title {
            color: var(--primary-color);
            font-size: 1.3rem;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .section-title i {
            font-size: 1.2rem;
        }
        
        .form-label {
            font-weight: 500;
            color: #555;
            margin-bottom: 8px;
        }
        
        .required {
            color: var(--danger-color);
        }
        
        .form-control, .form-select {
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(78, 115, 223, 0.25);
        }
        
        .input-group-text {
            background: #f8f9fa;
            border: 2px solid #e0e0e0;
            border-right: none;
        }
        
        .input-group .form-control {
            border-left: none;
        }
        
        .password-strength {
            height: 5px;
            background: #e0e0e0;
            border-radius: 3px;
            margin-top: 8px;
            overflow: hidden;
        }
        
        .strength-bar {
            height: 100%;
            width: 0%;
            border-radius: 3px;
            transition: width 0.3s;
        }
        
        .strength-weak {
            background: var(--danger-color);
        }
        
        .strength-medium {
            background: var(--warning-color);
        }
        
        .strength-strong {
            background: var(--success-color);
        }
        
        .strength-text {
            font-size: 12px;
            margin-top: 5px;
            text-align: right;
        }
        
        .alert {
            border-radius: 8px;
            border: none;
            padding: 15px;
        }
        
        .btn-register {
            background: linear-gradient(135deg, var(--primary-color) 0%, #224abe 100%);
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(78, 115, 223, 0.3);
        }
        
        .login-link {
            text-align: center;
            margin-top: 25px;
            color: #666;
        }
        
        .login-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
        }
        
        .login-link a:hover {
            text-decoration: underline;
        }
        
        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            position: relative;
        }
        
        .step-indicator::before {
            content: '';
            position: absolute;
            top: 15px;
            left: 0;
            right: 0;
            height: 2px;
            background: #e0e0e0;
            z-index: 1;
        }
        
        .step {
            position: relative;
            z-index: 2;
            text-align: center;
            flex: 1;
        }
        
        .step-circle {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: white;
            border: 2px solid #e0e0e0;
            color: #999;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-weight: 600;
        }
        
        .step.active .step-circle {
            background: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }
        
        .step-label {
            font-size: 12px;
            color: #999;
        }
        
        .step.active .step-label {
            color: var(--primary-color);
            font-weight: 500;
        }
        
        .form-tabs {
            display: none;
        }
        
        .form-tabs.active {
            display: block;
        }
        
        .btn-navigation {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
        }
        
        .btn-prev, .btn-next {
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        @media (max-width: 768px) {
            .register-body {
                padding: 25px;
            }
            
            .register-header {
                padding: 20px;
            }
            
            .register-header h1 {
                font-size: 2rem;
            }
            
            .section-title {
                font-size: 1.1rem;
            }
        }
        
        /* Course cards */
        .course-options {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 10px;
        }
        
        .course-option {
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .course-option:hover {
            border-color: var(--primary-color);
            background: #f8f9ff;
        }
        
        .course-option.selected {
            border-color: var(--primary-color);
            background: #f0f4ff;
        }
        
        .course-icon {
            font-size: 24px;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .course-name {
            font-weight: 500;
            color: #333;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <h1><i class="fas fa-university me-2"></i>CampusPay</h1>
                <p>Student Registration Portal</p>
            </div>
            
            <div class="register-body">
                <!-- Step Indicator -->
                <div class="step-indicator">
                    <div class="step active" data-step="1">
                        <div class="step-circle">1</div>
                        <div class="step-label">Account</div>
                    </div>
                    <div class="step" data-step="2">
                        <div class="step-circle">2</div>
                        <div class="step-label">Student Info</div>
                    </div>
                    <div class="step" data-step="3">
                        <div class="step-circle">3</div>
                        <div class="step-label">Contact</div>
                    </div>
                </div>
                
                <?php if($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <div class="mt-2">
                            <a href="login.php" class="btn btn-sm btn-success">Go to Login</a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <form id="registerForm" method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                    
                    <!-- Step 1: Account Information -->
                    <div class="form-tabs active" id="step1">
                        <div class="form-section">
                            <h3 class="section-title"><i class="fas fa-user-circle"></i> Account Information</h3>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Username <span class="required">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                                        <input type="text" class="form-control" name="username" 
                                               value="<?php echo htmlspecialchars($username ?? ''); ?>" 
                                               required
                                               placeholder="Choose a username">
                                    </div>
                                    <small class="text-muted">3-20 characters, letters, numbers and underscores only</small>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Email Address <span class="required">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                        <input type="email" class="form-control" name="email" 
                                               value="<?php echo htmlspecialchars($email ?? ''); ?>" 
                                               required
                                               placeholder="Enter your email">
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Password <span class="required">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" name="password" 
                                               id="password" required
                                               placeholder="Create a password">
                                        <button type="button" class="btn btn-outline-secondary toggle-password" 
                                                data-target="password">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="password-strength">
                                        <div class="strength-bar" id="passwordStrength"></div>
                                    </div>
                                    <div class="strength-text" id="passwordStrengthText"></div>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Confirm Password <span class="required">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" name="confirm_password" 
                                               id="confirm_password" required
                                               placeholder="Confirm your password">
                                        <button type="button" class="btn btn-outline-secondary toggle-password" 
                                                data-target="confirm_password">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div id="passwordMatch" class="mt-2"></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="btn-navigation">
                            <div></div> <!-- Empty div for spacing -->
                            <button type="button" class="btn btn-primary btn-next" data-next="2">
                                Next <i class="fas fa-arrow-right ms-1"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Step 2: Student Information -->
                    <div class="form-tabs" id="step2">
                        <div class="form-section">
                            <h3 class="section-title"><i class="fas fa-user-graduate"></i> Student Information</h3>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Full Name <span class="required">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                                        <input type="text" class="form-control" name="full_name" 
                                               value="<?php echo htmlspecialchars($full_name ?? ''); ?>" 
                                               required
                                               placeholder="Enter your full name">
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Enrollment Number <span class="required">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                                        <input type="text" class="form-control" name="enrollment_no" 
                                               value="<?php echo htmlspecialchars($enrollment_no ?? ''); ?>" 
                                               required
                                               placeholder="e.g., EN12345678">
                                    </div>
                                </div>
                                
                                <div class="col-md-12">
                                    <label class="form-label">Course <span class="required">*</span></label>
                                    <div class="course-options">
                                        <div class="course-option" data-value="B.Tech">
                                            <div class="course-icon"><i class="fas fa-laptop-code"></i></div>
                                            <div class="course-name">B.Tech</div>
                                        </div>
                                        <div class="course-option" data-value="MBA">
                                            <div class="course-icon"><i class="fas fa-chart-line"></i></div>
                                            <div class="course-name">MBA</div>
                                        </div>
                                        <div class="course-option" data-value="B.Sc">
                                            <div class="course-icon"><i class="fas fa-flask"></i></div>
                                            <div class="course-name">B.Sc</div>
                                        </div>
                                        <div class="course-option" data-value="M.Sc">
                                            <div class="course-icon"><i class="fas fa-microscope"></i></div>
                                            <div class="course-name">M.Sc</div>
                                        </div>
                                        <div class="course-option" data-value="B.Com">
                                            <div class="course-icon"><i class="fas fa-calculator"></i></div>
                                            <div class="course-name">B.Com</div>
                                        </div>
                                        <div class="course-option" data-value="M.Com">
                                            <div class="course-icon"><i class="fas fa-file-invoice-dollar"></i></div>
                                            <div class="course-name">M.Com</div>
                                        </div>
                                    </div>
                                    <input type="hidden" name="course" id="selectedCourse" value="<?php echo htmlspecialchars($course ?? ''); ?>">
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Semester <span class="required">*</span></label>
                                    <select class="form-select" name="semester" required>
                                        <option value="">Select Semester</option>
                                        <?php for($i = 1; $i <= 8; $i++): ?>
                                            <option value="<?php echo $i; ?>" <?php echo ($semester ?? '') == $i ? 'selected' : ''; ?>>
                                                Semester <?php echo $i; ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="btn-navigation">
                            <button type="button" class="btn btn-outline-secondary btn-prev" data-prev="1">
                                <i class="fas fa-arrow-left me-1"></i> Previous
                            </button>
                            <button type="button" class="btn btn-primary btn-next" data-next="3">
                                Next <i class="fas fa-arrow-right ms-1"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Step 3: Contact Information -->
                    <div class="form-tabs" id="step3">
                        <div class="form-section">
                            <h3 class="section-title"><i class="fas fa-address-book"></i> Contact Information</h3>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Phone Number</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                        <input type="tel" class="form-control" name="phone" 
                                               value="<?php echo htmlspecialchars($phone ?? ''); ?>"
                                               placeholder="10-digit mobile number">
                                    </div>
                                    <small class="text-muted">Optional - for important notifications</small>
                                </div>
                                
                                <div class="col-md-12">
                                    <label class="form-label">Address</label>
                                    <textarea class="form-control" name="address" rows="3" 
                                              placeholder="Enter your address"><?php echo htmlspecialchars($address ?? ''); ?></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3 class="section-title"><i class="fas fa-shield-alt"></i> Terms & Conditions</h3>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="terms" required>
                                <label class="form-check-label" for="terms">
                                    I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">Terms and Conditions</a> 
                                    and <a href="#" data-bs-toggle="modal" data-bs-target="#privacyModal">Privacy Policy</a>
                                </label>
                            </div>
                        </div>
                        
                        <div class="btn-navigation">
                            <button type="button" class="btn btn-outline-secondary btn-prev" data-prev="2">
                                <i class="fas fa-arrow-left me-1"></i> Previous
                            </button>
                            <button type="submit" class="btn-register">
                                <i class="fas fa-user-plus me-2"></i> Create Account
                            </button>
                        </div>
                    </div>
                </form>
                
                <div class="login-link">
                    Already have an account? <a href="login.php">Login here</a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Terms Modal -->
    <div class="modal fade" id="termsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Terms and Conditions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h6>1. Account Registration</h6>
                    <p>You must provide accurate and complete information during registration.</p>
                    
                    <h6>2. Fee Payment</h6>
                    <p>All fee payments are final and non-refundable unless specified by college policy.</p>
                    
                    <h6>3. Security</h6>
                    <p>You are responsible for maintaining the confidentiality of your account credentials.</p>
                    
                    <h6>4. Data Privacy</h6>
                    <p>Your personal information will be handled in accordance with our privacy policy.</p>
                    
                    <h6>5. College Rules</h6>
                    <p>You must abide by all college rules and regulations while using this system.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Privacy Modal -->
    <div class="modal fade" id="privacyModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Privacy Policy</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h6>1. Information Collection</h6>
                    <p>We collect information you provide during registration and payment processes.</p>
                    
                    <h6>2. Data Usage</h6>
                    <p>Your data is used for fee management, certificate processing, and college administration.</p>
                    
                    <h6>3. Data Protection</h6>
                    <p>We implement security measures to protect your personal information.</p>
                    
                    <h6>4. Third-Party Disclosure</h6>
                    <p>We do not sell or share your personal information with third parties.</p>
                    
                    <h6>5. Your Rights</h6>
                    <p>You have the right to access, correct, or delete your personal information.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Step navigation
            const steps = document.querySelectorAll('.step');
            const formTabs = document.querySelectorAll('.form-tabs');
            const nextButtons = document.querySelectorAll('.btn-next');
            const prevButtons = document.querySelectorAll('.btn-prev');
            
            let currentStep = 1;
            
            // Initialize course selection
            initCourseSelection();
            
            // Show step
            function showStep(stepNumber) {
                // Update step indicator
                steps.forEach(step => {
                    const stepNum = parseInt(step.dataset.step);
                    if(stepNum === stepNumber) {
                        step.classList.add('active');
                    } else {
                        step.classList.remove('active');
                    }
                });
                
                // Show corresponding form tab
                formTabs.forEach(tab => {
                    if(tab.id === `step${stepNumber}`) {
                        tab.classList.add('active');
                    } else {
                        tab.classList.remove('active');
                    }
                });
                
                currentStep = stepNumber;
            }
            
            // Next button click
            nextButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const nextStep = parseInt(this.dataset.next);
                    if(validateStep(currentStep)) {
                        showStep(nextStep);
                    }
                });
            });
            
            // Previous button click
            prevButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const prevStep = parseInt(this.dataset.prev);
                    showStep(prevStep);
                });
            });
            
            // Validate current step
            function validateStep(step) {
                let isValid = true;
                
                if(step === 1) {
                    const username = document.querySelector('input[name="username"]');
                    const email = document.querySelector('input[name="email"]');
                    const password = document.querySelector('input[name="password"]');
                    const confirmPassword = document.querySelector('input[name="confirm_password"]');
                    
                    // Basic validation
                    if(!username.value.trim()) {
                        showError(username, 'Username is required');
                        isValid = false;
                    }
                    
                    if(!email.value.trim() || !validateEmail(email.value)) {
                        showError(email, 'Valid email is required');
                        isValid = false;
                    }
                    
                    if(!password.value.trim() || password.value.length < 6) {
                        showError(password, 'Password must be at least 6 characters');
                        isValid = false;
                    }
                    
                    if(password.value !== confirmPassword.value) {
                        showError(confirmPassword, 'Passwords do not match');
                        isValid = false;
                    }
                }
                
                if(step === 2) {
                    const fullName = document.querySelector('input[name="full_name"]');
                    const enrollmentNo = document.querySelector('input[name="enrollment_no"]');
                    const course = document.querySelector('input[name="course"]');
                    const semester = document.querySelector('select[name="semester"]');
                    
                    if(!fullName.value.trim()) {
                        showError(fullName, 'Full name is required');
                        isValid = false;
                    }
                    
                    if(!enrollmentNo.value.trim()) {
                        showError(enrollmentNo, 'Enrollment number is required');
                        isValid = false;
                    }
                    
                    if(!course.value.trim()) {
                        alert('Please select a course');
                        isValid = false;
                    }
                    
                    if(!semester.value) {
                        showError(semester, 'Please select semester');
                        isValid = false;
                    }
                }
                
                return isValid;
            }
            
            // Show error on input
            function showError(input, message) {
                const formGroup = input.closest('.col-md-6') || input.closest('.col-md-12');
                let errorDiv = formGroup.querySelector('.error-message');
                
                if(!errorDiv) {
                    errorDiv = document.createElement('div');
                    errorDiv.className = 'error-message text-danger mt-1 small';
                    formGroup.appendChild(errorDiv);
                }
                
                errorDiv.textContent = message;
                input.classList.add('is-invalid');
                
                // Remove error on input
                input.addEventListener('input', function() {
                    errorDiv.textContent = '';
                    this.classList.remove('is-invalid');
                }, { once: true });
            }
            
            // Email validation
            function validateEmail(email) {
                const re = /^(([^<>()\[\]\\.,;:\s@"]+(\.[^<>()\[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
                return re.test(String(email).toLowerCase());
            }
            
            // Password strength checker
            const passwordInput = document.getElementById('password');
            const strengthBar = document.getElementById('passwordStrength');
            const strengthText = document.getElementById('passwordStrengthText');
            
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;
                
                // Length check
                if(password.length >= 6) strength++;
                if(password.length >= 8) strength++;
                
                // Character type checks
                if(/[a-z]/.test(password)) strength++;
                if(/[A-Z]/.test(password)) strength++;
                if(/[0-9]/.test(password)) strength++;
                if(/[^a-zA-Z0-9]/.test(password)) strength++;
                
                // Update strength bar
                let width = 0;
                let color = '';
                let text = '';
                
                if(strength <= 2) {
                    width = 33;
                    color = 'strength-weak';
                    text = 'Weak';
                } else if(strength <= 4) {
                    width = 66;
                    color = 'strength-medium';
                    text = 'Medium';
                } else {
                    width = 100;
                    color = 'strength-strong';
                    text = 'Strong';
                }
                
                strengthBar.style.width = width + '%';
                strengthBar.className = 'strength-bar ' + color;
                strengthText.textContent = text;
                strengthText.className = 'strength-text ' + color.replace('strength-', 'text-');
                
                // Check password match
                checkPasswordMatch();
            });
            
            // Password match checker
            const confirmPasswordInput = document.getElementById('confirm_password');
            
            confirmPasswordInput.addEventListener('input', checkPasswordMatch);
            
            function checkPasswordMatch() {
                const password = passwordInput.value;
                const confirm = confirmPasswordInput.value;
                const matchDiv = document.getElementById('passwordMatch');
                
                if(!confirm) {
                    matchDiv.textContent = '';
                    return;
                }
                
                if(password === confirm) {
                    matchDiv.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> Passwords match</span>';
                } else {
                    matchDiv.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle"></i> Passwords do not match</span>';
                }
            }
            
            // Toggle password visibility
            document.querySelectorAll('.toggle-password').forEach(button => {
                button.addEventListener('click', function() {
                    const targetId = this.dataset.target;
                    const input = document.getElementById(targetId);
                    const icon = this.querySelector('i');
                    
                    if(input.type === 'password') {
                        input.type = 'text';
                        icon.className = 'fas fa-eye-slash';
                    } else {
                        input.type = 'password';
                        icon.className = 'fas fa-eye';
                    }
                });
            });
            
            // Course selection
            function initCourseSelection() {
                const courseOptions = document.querySelectorAll('.course-option');
                const courseInput = document.getElementById('selectedCourse');
                
                courseOptions.forEach(option => {
                    option.addEventListener('click', function() {
                        // Remove selected class from all options
                        courseOptions.forEach(opt => opt.classList.remove('selected'));
                        
                        // Add selected class to clicked option
                        this.classList.add('selected');
                        
                        // Update hidden input value
                        const selectedCourse = this.dataset.value;
                        courseInput.value = selectedCourse;
                    });
                });
                
                // Preselect if already has value
                if(courseInput.value) {
                    courseOptions.forEach(option => {
                        if(option.dataset.value === courseInput.value) {
                            option.classList.add('selected');
                        }
                    });
                }
            }
            
            // Form submission validation
            const form = document.getElementById('registerForm');
            form.addEventListener('submit', function(e) {
                if(!document.getElementById('terms').checked) {
                    e.preventDefault();
                    alert('Please agree to the Terms and Conditions');
                    return false;
                }
                
                // Final validation
                if(!validateStep(1) || !validateStep(2) || !validateStep(3)) {
                    e.preventDefault();
                    alert('Please fix all errors before submitting');
                    return false;
                }
                
                // Show loading state
                const submitBtn = form.querySelector('button[type="submit"]');
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Creating Account...';
                submitBtn.disabled = true;
            });
        });
    </script>
</body>
</html>