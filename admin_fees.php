<?php
require_once 'session.php';
require_once 'db.php';

// Only admins can access
Session::redirectIfNotLoggedIn('login.php');
Session::redirectIfNotAdmin('index.php');

$database = new Database();
$db = $database->getConnection();

// Handle actions
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['add_fee'])) {
        $course = $_POST['course'];
        $semester = $_POST['semester'];
        $fee_type = $_POST['fee_type'];
        $amount = $_POST['amount'];
        $due_date = $_POST['due_date'];
        $academic_year = $_POST['academic_year'];
        
        $query = "INSERT INTO fee_structure (course, semester, fee_type, amount, due_date, academic_year) 
                  VALUES (:course, :semester, :fee_type, :amount, :due_date, :academic_year)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(":course", $course);
        $stmt->bindParam(":semester", $semester);
        $stmt->bindParam(":fee_type", $fee_type);
        $stmt->bindParam(":amount", $amount);
        $stmt->bindParam(":due_date", $due_date);
        $stmt->bindParam(":academic_year", $academic_year);
        
        if($stmt->execute()) {
            $_SESSION['message'] = "Fee structure added successfully.";
        } else {
            $_SESSION['error'] = "Failed to add fee structure.";
        }
    }
    
    if(isset($_POST['edit_fee'])) {
        $fee_id = $_POST['fee_id'];
        $course = $_POST['course'];
        $semester = $_POST['semester'];
        $fee_type = $_POST['fee_type'];
        $amount = $_POST['amount'];
        $due_date = $_POST['due_date'];
        $academic_year = $_POST['academic_year'];
        
        $query = "UPDATE fee_structure SET 
                  course = :course, semester = :semester, fee_type = :fee_type, 
                  amount = :amount, due_date = :due_date, academic_year = :academic_year 
                  WHERE fee_id = :fee_id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(":fee_id", $fee_id);
        $stmt->bindParam(":course", $course);
        $stmt->bindParam(":semester", $semester);
        $stmt->bindParam(":fee_type", $fee_type);
        $stmt->bindParam(":amount", $amount);
        $stmt->bindParam(":due_date", $due_date);
        $stmt->bindParam(":academic_year", $academic_year);
        
        if($stmt->execute()) {
            $_SESSION['message'] = "Fee structure updated successfully.";
        } else {
            $_SESSION['error'] = "Failed to update fee structure.";
        }
    }
    
    if(isset($_POST['delete_fee'])) {
        $fee_id = $_POST['fee_id'];
        
        $query = "DELETE FROM fee_structure WHERE fee_id = :fee_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":fee_id", $fee_id);
        
        if($stmt->execute()) {
            $_SESSION['message'] = "Fee structure deleted successfully.";
        } else {
            $_SESSION['error'] = "Failed to delete fee structure.";
        }
    }
    
    header("Location: admin_fees.php");
    exit();
}

// Get all fee structures
$query = "SELECT * FROM fee_structure ORDER BY course, semester, fee_type";
$stmt = $db->prepare($query);
$stmt->execute();
$fees = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$totals = [];
foreach($fees as $fee) {
    $key = $fee['course'] . '_' . $fee['semester'];
    if(!isset($totals[$key])) {
        $totals[$key] = [
            'course' => $fee['course'],
            'semester' => $fee['semester'],
            'total' => 0
        ];
    }
    $totals[$key]['total'] += $fee['amount'];
}

// Get fee for editing
$edit_fee = null;
if(isset($_GET['edit'])) {
    $query = "SELECT * FROM fee_structure WHERE fee_id = :fee_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":fee_id", $_GET['edit']);
    $stmt->execute();
    $edit_fee = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Fee Structure Management</title>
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
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #555;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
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
        
        .btn-warning {
            background: #FF9800;
            color: white;
        }
        
        .btn:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }
        
        .fees-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .fees-table th {
            background: #f8f9fa;
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
            color: #555;
            border-bottom: 2px solid #e0e0e0;
        }
        
        .fees-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .fees-table tr:hover {
            background: #f9f9f9;
        }
        
        .total-row {
            background: #e8f5e9 !important;
            font-weight: bold;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        .action-btn {
            padding: 5px 10px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s;
        }
        
        .fee-type-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .fee-tuition { background: #e3f2fd; color: #1565c0; }
        .fee-hostel { background: #f3e5f5; color: #7b1fa2; }
        .fee-library { background: #e8f5e9; color: #2e7d32; }
        .fee-exam { background: #fff3e0; color: #ef6c00; }
        .fee-other { background: #f5f5f5; color: #424242; }
        
        @media (max-width: 1024px) {
            .admin-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
            }
            
            .fees-table {
                display: block;
                overflow-x: auto;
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
                <li><a href="admin_fees.php" class="active">Fee Structure</a></li>
                <li><a href="admin_certificates.php">Certificates</a></li>
                <li><a href="admin_reports.php">Reports</a></li>
                <li><a href="logout.php" style="color: #ff6b6b;">Logout</a></li>
            </ul>
        </div>
        
        <div class="main-content">
            <div class="header">
                <h1>Fee Structure Management</h1>
                <p>Manage fee structure for different courses and semesters</p>
                
                <?php if(isset($_SESSION['message'])): ?>
                    <div class="message success">
                        <?php echo $_SESSION['message']; ?>
                        <?php unset($_SESSION['message']); ?>
                    </div>
                <?php endif; ?>
                
                <?php if(isset($_SESSION['error'])): ?>
                    <div class="message error">
                        <?php echo $_SESSION['error']; ?>
                        <?php unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="content-section">
                <h2 class="section-title"><?php echo $edit_fee ? 'Edit Fee Structure' : 'Add New Fee Structure'; ?></h2>
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Course</label>
                            <select name="course" required>
                                <option value="">Select Course</option>
                                <option value="B.Tech" <?php echo ($edit_fee['course'] ?? '') == 'B.Tech' ? 'selected' : ''; ?>>B.Tech</option>
                                <option value="MBA" <?php echo ($edit_fee['course'] ?? '') == 'MBA' ? 'selected' : ''; ?>>MBA</option>
                                <option value="B.Sc" <?php echo ($edit_fee['course'] ?? '') == 'B.Sc' ? 'selected' : ''; ?>>B.Sc</option>
                                <option value="M.Sc" <?php echo ($edit_fee['course'] ?? '') == 'M.Sc' ? 'selected' : ''; ?>>M.Sc</option>
                                <option value="B.Com" <?php echo ($edit_fee['course'] ?? '') == 'B.Com' ? 'selected' : ''; ?>>B.Com</option>
                                <option value="M.Com" <?php echo ($edit_fee['course'] ?? '') == 'M.Com' ? 'selected' : ''; ?>>M.Com</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Semester</label>
                            <select name="semester" required>
                                <option value="">Select Semester</option>
                                <?php for($i = 1; $i <= 8; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo ($edit_fee['semester'] ?? '') == $i ? 'selected' : ''; ?>>
                                        Semester <?php echo $i; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Fee Type</label>
                            <select name="fee_type" required>
                                <option value="">Select Type</option>
                                <option value="tuition" <?php echo ($edit_fee['fee_type'] ?? '') == 'tuition' ? 'selected' : ''; ?>>Tuition Fee</option>
                                <option value="hostel" <?php echo ($edit_fee['fee_type'] ?? '') == 'hostel' ? 'selected' : ''; ?>>Hostel Fee</option>
                                <option value="library" <?php echo ($edit_fee['fee_type'] ?? '') == 'library' ? 'selected' : ''; ?>>Library Fee</option>
                                <option value="exam" <?php echo ($edit_fee['fee_type'] ?? '') == 'exam' ? 'selected' : ''; ?>>Exam Fee</option>
                                <option value="other" <?php echo ($edit_fee['fee_type'] ?? '') == 'other' ? 'selected' : ''; ?>>Other Fee</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Amount (₹)</label>
                            <input type="number" name="amount" step="0.01" min="0" required
                                   value="<?php echo $edit_fee['amount'] ?? ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Due Date</label>
                            <input type="date" name="due_date" required
                                   value="<?php echo $edit_fee['due_date'] ?? ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Academic Year</label>
                            <input type="text" name="academic_year" placeholder="e.g., 2023-24" required
                                   value="<?php echo $edit_fee['academic_year'] ?? ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <?php if($edit_fee): ?>
                            <input type="hidden" name="fee_id" value="<?php echo $edit_fee['fee_id']; ?>">
                            <button type="submit" name="edit_fee" class="btn btn-success">Update Fee Structure</button>
                            <a href="admin_fees.php" class="btn btn-secondary">Cancel</a>
                        <?php else: ?>
                            <button type="submit" name="add_fee" class="btn btn-primary">Add Fee Structure</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            
            <div class="content-section">
                <h2 class="section-title">Current Fee Structure</h2>
                
                <?php if(empty($fees)): ?>
                    <div style="text-align: center; padding: 30px;">
                        <h3>No Fee Structure Found</h3>
                        <p>Add fee structures using the form above.</p>
                    </div>
                <?php else: ?>
                    <?php 
                    // Group fees by course and semester
                    $grouped_fees = [];
                    foreach($fees as $fee) {
                        $key = $fee['course'] . '_' . $fee['semester'];
                        $grouped_fees[$key][] = $fee;
                    }
                    ?>
                    
                    <?php foreach($grouped_fees as $key => $course_fees): ?>
                        <h3 style="margin: 20px 0 10px; color: #333;">
                            <?php echo $course_fees[0]['course']; ?> - Semester <?php echo $course_fees[0]['semester']; ?>
                            <span style="float: right; color: #4CAF50;">
                                Total: ₹<?php 
                                $total = array_sum(array_column($course_fees, 'amount'));
                                echo number_format($total, 2); 
                                ?>
                            </span>
                        </h3>
                        
                        <table class="fees-table">
                            <thead>
                                <tr>
                                    <th>Fee Type</th>
                                    <th>Amount</th>
                                    <th>Due Date</th>
                                    <th>Academic Year</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($course_fees as $fee): ?>
                                <tr>
                                    <td>
                                        <span class="fee-type-badge fee-<?php echo $fee['fee_type']; ?>">
                                            <?php echo ucfirst($fee['fee_type']); ?>
                                        </span>
                                    </td>
                                    <td style="font-weight: bold;">₹<?php echo number_format($fee['amount'], 2); ?></td>
                                    <td><?php echo date('d M, Y', strtotime($fee['due_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($fee['academic_year']); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="admin_fees.php?edit=<?php echo $fee['fee_id']; ?>" 
                                               class="action-btn btn-warning">Edit</a>
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('Delete this fee structure?')">
                                                <input type="hidden" name="fee_id" value="<?php echo $fee['fee_id']; ?>">
                                                <button type="submit" name="delete_fee" class="action-btn btn-danger">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="content-section">
                <h2 class="section-title">Course-wise Total Fees</h2>
                <table class="fees-table">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Semester</th>
                            <th>Total Fees</th>
                            <th>Fee Components</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($totals as $total): ?>
                        <tr class="total-row">
                            <td><?php echo htmlspecialchars($total['course']); ?></td>
                            <td>Semester <?php echo $total['semester']; ?></td>
                            <td style="font-weight: bold; color: #4CAF50;">
                                ₹<?php echo number_format($total['total'], 2); ?>
                            </td>
                            <td>
                                <?php 
                                $components = [];
                                foreach($fees as $fee) {
                                    if($fee['course'] == $total['course'] && $fee['semester'] == $total['semester']) {
                                        $components[] = ucfirst($fee['fee_type']) . ' (₹' . number_format($fee['amount'], 2) . ')';
                                    }
                                }
                                echo implode(', ', $components);
                                ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>