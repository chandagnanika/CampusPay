<?php
require_once 'session.php';
require_once 'db.php';
require_once 'User.php';
require_once 'Student.php';

// Only admins can access
Session::redirectIfNotLoggedIn('login.php');
Session::redirectIfNotAdmin('index.php');

$database = new Database();
$db = $database->getConnection();
$student = new Student($db);

// Get students with pending fees
$query = "SELECT s.*, u.email,
          (SELECT SUM(fs.amount) FROM fee_structure fs 
           WHERE fs.course = s.course AND fs.semester = s.semester) as total_fees,
          (SELECT SUM(fp.amount) FROM fee_payments fp 
           WHERE fp.student_id = s.student_id AND fp.status = 'completed') as paid_amount
          FROM students s
          JOIN users u ON s.user_id = u.id
          HAVING total_fees > paid_amount OR paid_amount IS NULL";
          
$stmt = $db->prepare($query);
$stmt->execute();
$students_with_pending = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate pending amounts
foreach($students_with_pending as &$student_data) {
    $student_data['pending_amount'] = $student_data['total_fees'] - ($student_data['paid_amount'] ?? 0);
    $student_data['pending_amount'] = max(0, $student_data['pending_amount']);
}

$message = '';
$error = '';

// Handle sending reminders
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_reminders'])) {
    $selected_students = $_POST['students'] ?? [];
    $reminder_type = $_POST['reminder_type'];
    $custom_message = $_POST['custom_message'];
    
    if(empty($selected_students)) {
        $error = "Please select at least one student.";
    } else {
        $sent_count = 0;
        
        foreach($selected_students as $student_id) {
            // Find student data
            $student_data = null;
            foreach($students_with_pending as $s) {
                if($s['student_id'] == $student_id) {
                    $student_data = $s;
                    break;
                }
            }
            
            if($student_data) {
                // Send email (simulated - in real application, use PHPMailer or similar)
                $to = $student_data['email'];
                $subject = "Fee Payment Reminder - " . date('d M, Y');
                
                $message_body = "Dear " . $student_data['full_name'] . ",\n\n";
                
                if($reminder_type == 'gentle') {
                    $message_body .= "This is a gentle reminder that you have pending fees for the current semester.\n";
                } elseif($reminder_type == 'warning') {
                    $message_body .= "URGENT: Your fee payment is overdue. Please clear your pending fees immediately.\n";
                } elseif($reminder_type == 'final') {
                    $message_body .= "FINAL NOTICE: Your fee payment is severely overdue. Failure to pay may result in disciplinary action.\n";
                }
                
                $message_body .= "\nPending Amount: ₹" . number_format($student_data['pending_amount'], 2) . "\n";
                $message_body .= "Enrollment No: " . $student_data['enrollment_no'] . "\n";
                $message_body .= "Course: " . $student_data['course'] . " - Semester " . $student_data['semester'] . "\n\n";
                
                if(!empty($custom_message)) {
                    $message_body .= "Additional Message: " . $custom_message . "\n\n";
                }
                
                $message_body .= "Please login to your student portal to make the payment: http://localhost/student-portal\n\n";
                $message_body .= "Best regards,\nCollege Administration";
                
                // In real application, uncomment this:
                // mail($to, $subject, $message_body);
                
                // Log the reminder
                $log_query = "INSERT INTO reminder_logs (student_id, reminder_type, sent_date, status) 
                              VALUES (:student_id, :reminder_type, NOW(), 'sent')";
                $log_stmt = $db->prepare($log_query);
                $log_stmt->bindParam(":student_id", $student_id);
                $log_stmt->bindParam(":reminder_type", $reminder_type);
                $log_stmt->execute();
                
                $sent_count++;
            }
        }
        
        $message = "Reminders sent to " . $sent_count . " student(s) successfully.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Send Payment Reminders</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            color: #333;
        }
        
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 250px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 0;
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }
        
        .sidebar-header h2 {
            font-size: 20px;
            margin-bottom: 5px;
        }
        
        .sidebar-header p {
            font-size: 12px;
            opacity: 0.8;
        }
        
        .nav-menu {
            list-style: none;
        }
        
        .nav-menu li {
            margin-bottom: 5px;
        }
        
        .nav-menu a {
            display: block;
            padding: 12px 20px;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .nav-menu a:hover {
            background: rgba(255,255,255,0.1);
            padding-left: 25px;
        }
        
        .nav-menu a.active {
            background: rgba(255,255,255,0.2);
            border-left: 4px solid white;
        }
        
        .main-content {
            flex: 1;
            padding: 20px;
            overflow-x: auto;
        }
        
        .header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header h1 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .content-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .section-title {
            font-size: 18px;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #555;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .reminder-types {
            display: flex;
            gap: 15px;
            margin-top: 10px;
        }
        
        .reminder-type {
            flex: 1;
            padding: 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .reminder-type:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }
        
        .reminder-type.selected {
            border-color: #667eea;
            background: #f8f9ff;
        }
        
        .reminder-type.gentle {
            border-left: 4px solid #4CAF50;
        }
        
        .reminder-type.warning {
            border-left: 4px solid #FF9800;
        }
        
        .reminder-type.final {
            border-left: 4px solid #f44336;
        }
        
        .reminder-type h4 {
            margin-bottom: 5px;
            color: #333;
        }
        
        .reminder-type p {
            font-size: 13px;
            color: #666;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-success {
            background: #4CAF50;
            color: white;
        }
        
        .btn-danger {
            background: #f44336;
            color: white;
        }
        
        .btn:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }
        
        .students-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .students-table th {
            background: #f8f9fa;
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
            color: #555;
            border-bottom: 2px solid #e0e0e0;
        }
        
        .students-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .students-table tr:hover {
            background: #f9f9f9;
        }
        
        .check-all {
            margin-bottom: 15px;
        }
        
        .pending-badge {
            padding: 4px 8px;
            background: #fff3cd;
            color: #856404;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .urgent {
            color: #f44336;
            font-weight: bold;
        }
        
        @media (max-width: 1024px) {
            .admin-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
            }
            
            .students-table {
                display: block;
                overflow-x: auto;
            }
            
            .reminder-types {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Admin Panel</h2>
                <p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></p>
            </div>
            <ul class="nav-menu">
                <li><a href="admin.php">Dashboard</a></li>
                <li><a href="admin_payments.php">Payment Management</a></li>
                <li><a href="admin_students.php">Student Management</a></li>
                <li><a href="admin_fees.php">Fee Structure</a></li>
                <li><a href="send_reminders.php" class="active">Send Reminders</a></li>
                <li><a href="admin_certificates.php">Certificates</a></li>
                <li><a href="admin_reports.php">Reports</a></li>
                <li><a href="logout.php" style="color: #ff6b6b;">Logout</a></li>
            </ul>
        </div>
        
        <div class="main-content">
            <div class="header">
                <h1>Send Payment Reminders</h1>
                <p>Send reminders to students with pending fees</p>
                
                <?php if($message): ?>
                    <div class="message success">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                
                <?php if($error): ?>
                    <div class="message error">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="content-section">
                <h2 class="section-title">Reminder Configuration</h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Reminder Type</label>
                        <div class="reminder-types" id="reminderTypes">
                            <div class="reminder-type gentle" data-value="gentle">
                                <h4>Gentle Reminder</h4>
                                <p>Friendly reminder about pending fees</p>
                            </div>
                            <div class="reminder-type warning" data-value="warning">
                                <h4>Warning Notice</h4>
                                <p>Urgent notice for overdue payments</p>
                            </div>
                            <div class="reminder-type final" data-value="final">
                                <h4>Final Notice</h4>
                                <p>Severe overdue with potential consequences</p>
                            </div>
                        </div>
                        <select name="reminder_type" id="reminderTypeSelect" required style="display: none;">
                            <option value="gentle">Gentle Reminder</option>
                            <option value="warning">Warning Notice</option>
                            <option value="final">Final Notice</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Custom Message (Optional)</label>
                        <textarea name="custom_message" placeholder="Add any additional message for the students..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <div class="check-all">
                            <input type="checkbox" id="selectAll" onclick="toggleSelectAll(this)">
                            <label for="selectAll" style="display: inline; font-weight: bold;">
                                Select/Deselect All Students
                            </label>
                        </div>
                    </div>
                    
                    <div class="content-section" style="margin: 0; padding: 0; box-shadow: none;">
                        <h2 class="section-title">Students with Pending Fees (<?php echo count($students_with_pending); ?>)</h2>
                        
                        <?php if(empty($students_with_pending)): ?>
                            <div style="text-align: center; padding: 30px;">
                                <h3>No Pending Fees Found</h3>
                                <p>All students have cleared their fees.</p>
                            </div>
                        <?php else: ?>
                            <table class="students-table">
                                <thead>
                                    <tr>
                                        <th width="50">Select</th>
                                        <th>Student Name</th>
                                        <th>Enrollment No</th>
                                        <th>Course</th>
                                        <th>Email</th>
                                        <th>Pending Amount</th>
                                        <th>Last Payment</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($students_with_pending as $student): ?>
                                    <tr class="<?php echo $student['pending_amount'] > 50000 ? 'urgent' : ''; ?>">
                                        <td>
                                            <input type="checkbox" name="students[]" value="<?php echo $student['student_id']; ?>" 
                                                   class="student-checkbox">
                                        </td>
                                        <td>
                                            <div style="font-weight: 500;"><?php echo htmlspecialchars($student['full_name']); ?></div>
                                        </td>
                                        <td><?php echo htmlspecialchars($student['enrollment_no']); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($student['course']); ?>
                                            <div style="font-size: 12px; color: #666;">Sem <?php echo $student['semester']; ?></div>
                                        </td>
                                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                                        <td>
                                            <span class="pending-badge">
                                                ₹<?php echo number_format($student['pending_amount'], 2); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php 
                                            // Get last payment date
                                            $last_payment_query = "SELECT MAX(payment_date) as last_payment 
                                                                   FROM fee_payments 
                                                                   WHERE student_id = :student_id AND status = 'completed'";
                                            $last_stmt = $db->prepare($last_payment_query);
                                            $last_stmt->bindParam(":student_id", $student['student_id']);
                                            $last_stmt->execute();
                                            $last_payment = $last_stmt->fetch(PDO::FETCH_ASSOC);
                                            
                                            if($last_payment['last_payment']) {
                                                echo date('d M, Y', strtotime($last_payment['last_payment']));
                                            } else {
                                                echo '<span style="color: #f44336;">No payments yet</span>';
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                    
                    <?php if(!empty($students_with_pending)): ?>
                        <div class="form-group" style="margin-top: 20px;">
                            <button type="submit" name="send_reminders" class="btn btn-success">
                                Send Reminders to Selected Students
                            </button>
                            <button type="button" class="btn btn-primary" onclick="selectAllPending()">
                                Select All with High Pending (> ₹50,000)
                            </button>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
            
            <div class="content-section">
                <h2 class="section-title">Reminder History</h2>
                <?php
                // Get recent reminder logs
                $log_query = "SELECT rl.*, s.full_name, s.enrollment_no
                              FROM reminder_logs rl
                              JOIN students s ON rl.student_id = s.student_id
                              ORDER BY rl.sent_date DESC
                              LIMIT 10";
                $log_stmt = $db->prepare($log_query);
                $log_stmt->execute();
                $recent_logs = $log_stmt->fetchAll(PDO::FETCH_ASSOC);
                ?>
                
                <?php if(empty($recent_logs)): ?>
                    <p style="text-align: center; color: #666; padding: 20px;">
                        No reminders sent yet.
                    </p>
                <?php else: ?>
                    <table class="students-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Student</th>
                                <th>Type</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recent_logs as $log): ?>
                            <tr>
                                <td><?php echo date('d M Y H:i', strtotime($log['sent_date'])); ?></td>
                                <td>
                                    <div><?php echo htmlspecialchars($log['full_name']); ?></div>
                                    <div style="font-size: 12px; color: #666;"><?php echo htmlspecialchars($log['enrollment_no']); ?></div>
                                </td>
                                <td>
                                    <?php 
                                    $type_labels = [
                                        'gentle' => 'Gentle',
                                        'warning' => 'Warning',
                                        'final' => 'Final'
                                    ];
                                    echo $type_labels[$log['reminder_type']] ?? ucfirst($log['reminder_type']);
                                    ?>
                                </td>
                                <td>
                                    <span class="pending-badge" style="background: #d4edda; color: #155724;">
                                        <?php echo ucfirst($log['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div style="text-align: center; margin-top: 15px;">
                        <a href="reminder_logs.php" class="btn btn-primary">View All History</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Select reminder type
        const reminderTypes = document.querySelectorAll('.reminder-type');
        const reminderSelect = document.getElementById('reminderTypeSelect');
        
        reminderTypes.forEach(type => {
            type.addEventListener('click', function() {
                reminderTypes.forEach(t => t.classList.remove('selected'));
                this.classList.add('selected');
                reminderSelect.value = this.getAttribute('data-value');
            });
        });
        
        // Set default selection
        if(reminderTypes.length > 0) {
            reminderTypes[0].click();
        }
        
        // Toggle select all
        function toggleSelectAll(source) {
            const checkboxes = document.querySelectorAll('.student-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = source.checked;
            });
        }
        
        // Select all with high pending
        function selectAllPending() {
            const rows = document.querySelectorAll('tr.urgent');
            rows.forEach(row => {
                const checkbox = row.querySelector('.student-checkbox');
                if(checkbox) {
                    checkbox.checked = true;
                }
            });
        }
        
        // Update select all checkbox
        document.querySelectorAll('.student-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const allCheckboxes = document.querySelectorAll('.student-checkbox');
                const allChecked = Array.from(allCheckboxes).every(cb => cb.checked);
                document.getElementById('selectAll').checked = allChecked;
            });
        });
    </script>
</body>
</html>