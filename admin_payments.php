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

// Handle filters
$filter_status = $_GET['status'] ?? 'all';
$filter_date_from = $_GET['date_from'] ?? '';
$filter_date_to = $_GET['date_to'] ?? '';
$filter_search = $_GET['search'] ?? '';

// Build query
$query = "SELECT fp.*, s.full_name, s.enrollment_no, s.course, s.semester,
          fs.fee_type, u.email
          FROM fee_payments fp
          JOIN students s ON fp.student_id = s.student_id
          JOIN fee_structure fs ON fp.fee_id = fs.fee_id
          JOIN users u ON s.user_id = u.id
          WHERE 1=1";

$params = [];

if($filter_status != 'all') {
    $query .= " AND fp.status = :status";
    $params[':status'] = $filter_status;
}

if(!empty($filter_date_from)) {
    $query .= " AND DATE(fp.payment_date) >= :date_from";
    $params[':date_from'] = $filter_date_from;
}

if(!empty($filter_date_to)) {
    $query .= " AND DATE(fp.payment_date) <= :date_to";
    $params[':date_to'] = $filter_date_to;
}

if(!empty($filter_search)) {
    $query .= " AND (s.full_name LIKE :search OR s.enrollment_no LIKE :search 
               OR fp.receipt_no LIKE :search OR fp.transaction_id LIKE :search)";
    $params[':search'] = "%$filter_search%";
}

$query .= " ORDER BY fp.payment_date DESC";

$stmt = $db->prepare($query);
foreach($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$all_payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$stats = [
    'total' => 0,
    'completed' => 0,
    'pending' => 0,
    'failed' => 0,
    'cancelled' => 0
];

foreach($all_payments as $payment) {
    $stats['total'] += $payment['amount'];
    $stats[$payment['status']] += $payment['amount'];
}

// Handle actions
if(isset($_POST['action'])) {
    $payment_id = $_POST['payment_id'];
    $action = $_POST['action'];
    
    switch($action) {
        case 'approve':
            $student->updatePaymentStatus($payment_id, 'completed');
            $_SESSION['message'] = "Payment approved successfully.";
            break;
            
        case 'reject':
            $student->updatePaymentStatus($payment_id, 'failed');
            $_SESSION['message'] = "Payment rejected.";
            break;
            
        case 'cancel':
            $student->updatePaymentStatus($payment_id, 'cancelled');
            $_SESSION['message'] = "Payment cancelled.";
            break;
            
        case 'delete':
            $query = "DELETE FROM fee_payments WHERE payment_id = :payment_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":payment_id", $payment_id);
            $stmt->execute();
            $_SESSION['message'] = "Payment record deleted.";
            break;
    }
    
    header("Location: admin_payments.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Payment Management</title>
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-card .value {
            font-size: 24px;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .stat-card.completed .value { color: #4CAF50; }
        .stat-card.pending .value { color: #FF9800; }
        .stat-card.failed .value { color: #f44336; }
        .stat-card.cancelled .value { color: #9e9e9e; }
        .stat-card.total .value { color: #2196F3; }
        
        .filters {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .filter-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #555;
        }
        
        .filter-group input,
        .filter-group select {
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
        
        .btn-secondary {
            background: #9e9e9e;
            color: white;
        }
        
        .btn:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }
        
        .payments-table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #555;
            border-bottom: 2px solid #e0e0e0;
        }
        
        td {
            padding: 12px 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        tr:hover {
            background: #f9f9f9;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .status-completed { background: #d4edda; color: #155724; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-failed { background: #f8d7da; color: #721c24; }
        .status-cancelled { background: #e2e3e5; color: #383d41; }
        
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
        
        .export-buttons {
            margin-top: 20px;
            display: flex;
            gap: 10px;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 20px;
            gap: 5px;
        }
        
        .page-link {
            padding: 8px 12px;
            background: white;
            border: 1px solid #ddd;
            text-decoration: none;
            color: #333;
            border-radius: 3px;
        }
        
        .page-link.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        @media (max-width: 1024px) {
            .admin-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
            }
            
            table {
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
                <li><a href="admin_payments.php" class="active">Payment Management</a></li>
                <li><a href="admin_students.php">Student Management</a></li>
                <li><a href="admin_fees.php">Fee Structure</a></li>
                <li><a href="admin_certificates.php">Certificates</a></li>
                <li><a href="admin_reports.php">Reports</a></li>
                <li><a href="logout.php" style="color: #ff6b6b;">Logout</a></li>
            </ul>
        </div>
        
        <div class="main-content">
            <div class="header">
                <h1>Payment Management</h1>
                <p>Manage all student payments and transactions</p>
                
                <?php if(isset($_SESSION['message'])): ?>
                    <div class="message success">
                        <?php echo $_SESSION['message']; ?>
                        <?php unset($_SESSION['message']); ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card total">
                    <div class="label">Total Payments</div>
                    <div class="value">₹<?php echo number_format($stats['total'], 2); ?></div>
                    <div class="count"><?php echo count($all_payments); ?> transactions</div>
                </div>
                <div class="stat-card completed">
                    <div class="label">Completed</div>
                    <div class="value">₹<?php echo number_format($stats['completed'], 2); ?></div>
                </div>
                <div class="stat-card pending">
                    <div class="label">Pending</div>
                    <div class="value">₹<?php echo number_format($stats['pending'], 2); ?></div>
                </div>
                <div class="stat-card failed">
                    <div class="label">Failed</div>
                    <div class="value">₹<?php echo number_format($stats['failed'], 2); ?></div>
                </div>
            </div>
            
            <div class="filters">
                <form method="GET" action="">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label>Status</label>
                            <select name="status">
                                <option value="all" <?php echo $filter_status == 'all' ? 'selected' : ''; ?>>All Status</option>
                                <option value="completed" <?php echo $filter_status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="pending" <?php echo $filter_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="failed" <?php echo $filter_status == 'failed' ? 'selected' : ''; ?>>Failed</option>
                                <option value="cancelled" <?php echo $filter_status == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label>From Date</label>
                            <input type="date" name="date_from" value="<?php echo htmlspecialchars($filter_date_from); ?>">
                        </div>
                        
                        <div class="filter-group">
                            <label>To Date</label>
                            <input type="date" name="date_to" value="<?php echo htmlspecialchars($filter_date_to); ?>">
                        </div>
                        
                        <div class="filter-group">
                            <label>Search</label>
                            <input type="text" name="search" value="<?php echo htmlspecialchars($filter_search); ?>" 
                                   placeholder="Name, Enrollment, Receipt No...">
                        </div>
                    </div>
                    
                    <div class="filter-row">
                        <button type="submit" class="btn btn-primary">Apply Filters</button>
                        <a href="admin_payments.php" class="btn btn-secondary">Clear Filters</a>
                    </div>
                </form>
            </div>
            
            <div class="payments-table">
                <?php if(empty($all_payments)): ?>
                    <div style="text-align: center; padding: 50px;">
                        <h3>No Payments Found</h3>
                        <p>No payment records match your criteria.</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Student</th>
                                <th>Enrollment</th>
                                <th>Fee Type</th>
                                <th>Amount</th>
                                <th>Receipt No</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($all_payments as $payment): ?>
                            <tr>
                                <td><?php echo date('d M Y', strtotime($payment['payment_date'])); ?></td>
                                <td>
                                    <div style="font-weight: 500;"><?php echo htmlspecialchars($payment['full_name']); ?></div>
                                    <div style="font-size: 12px; color: #666;"><?php echo htmlspecialchars($payment['email']); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($payment['enrollment_no']); ?></td>
                                <td><?php echo ucfirst($payment['fee_type']); ?></td>
                                <td style="font-weight: bold;">₹<?php echo number_format($payment['amount'], 2); ?></td>
                                <td><code><?php echo htmlspecialchars($payment['receipt_no']); ?></code></td>
                                <td><?php echo ucfirst($payment['payment_method']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $payment['status']; ?>">
                                        <?php echo ucfirst($payment['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if($payment['status'] == 'pending'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="payment_id" value="<?php echo $payment['payment_id']; ?>">
                                                <button type="submit" name="action" value="approve" class="action-btn btn-success">Approve</button>
                                            </form>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="payment_id" value="<?php echo $payment['payment_id']; ?>">
                                                <button type="submit" name="action" value="reject" class="action-btn btn-danger">Reject</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if($payment['status'] != 'completed'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="payment_id" value="<?php echo $payment['payment_id']; ?>">
                                                <button type="submit" name="action" value="delete" class="action-btn btn-secondary" 
                                                        onclick="return confirm('Delete this payment record?')">Delete</button>
                                            </form>
                                        <?php endif; ?>
                                        <a href="view_payment.php?id=<?php echo $payment['payment_id']; ?>" 
                                           class="action-btn btn-primary">View</a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div class="export-buttons">
                        <a href="export_payments.php?<?php echo http_build_query($_GET); ?>&format=csv" 
                           class="btn btn-success">Export to CSV</a>
                        <a href="export_payments.php?<?php echo http_build_query($_GET); ?>&format=excel" 
                           class="btn btn-success">Export to Excel</a>
                        <a href="export_payments.php?<?php echo http_build_query($_GET); ?>&format=pdf" 
                           class="btn btn-danger">Export to PDF</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>