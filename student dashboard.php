<?php
require_once 'session.php';
require_once 'db.php';
require_once 'User.php';
require_once 'Student.php';

Session::redirectIfNotLoggedIn('login.php');

$database = new Database();
$db = $database->getConnection();
$user = new User($db);
$student = new Student($db);

$user->id = $_SESSION['user_id'];
$student_profile = $user->getStudentProfile();

if(!$student_profile) {
    header("Location: complete_profile.php");
    exit();
}

$pending_fees = $student->getPendingFees($student_profile['student_id']);
$payment_history = $student->getPaymentHistory($student_profile['student_id']);
$certificates = $student->getCertificates($student_profile['student_id']);
$no_due_eligibility = $student->checkNoDueEligibility($student_profile['student_id']);

// Calculate totals
$total_pending = array_sum(array_column($pending_fees, 'pending_amount'));
$total_paid = array_sum(array_column($payment_history, 'amount'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .welcome-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .welcome-text h1 {
            color: #333;
            font-size: 28px;
            margin-bottom: 5px;
        }
        
        .welcome-text p {
            color: #666;
            font-size: 16px;
        }
        
        .student-id {
            background: #f8f9fa;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: bold;
            color: #667eea;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card.primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .stat-card.success {
            background: linear-gradient(135deg, #4CAF50 0%, #2E7D32 100%);
            color: white;
        }
        
        .stat-card.warning {
            background: linear-gradient(135deg, #FF9800 0%, #F57C00 100%);
            color: white;
        }
        
        .stat-card.info {
            background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%);
            color: white;
        }
        
        .stat-value {
            font-size: 36px;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .stat-label {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .main-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }
        
        .content-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }
        
        .section-title {
            font-size: 20px;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .fees-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .fees-table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #555;
            border-bottom: 2px solid #e0e0e0;
        }
        
        .fees-table td {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-paid { background: #d4edda; color: #155724; }
        .status-overdue { background: #f8d7da; color: #721c24; }
        
        .btn {
            padding: 8px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-success {
            background: linear-gradient(135deg, #4CAF50 0%, #2E7D32 100%);
            color: white;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #f44336 0%, #d32f2f 100%);
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .certificate-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
        }
        
        .nav-menu {
            display: flex;
            gap: 10px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        
        .nav-menu .btn {
            flex: 1;
            min-width: 150px;
        }
        
        @media (max-width: 1024px) {
            .main-content {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .welcome-section {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="header">
            <div class="welcome-section">
                <div class="welcome-text">
                    <h1>Welcome, <?php echo htmlspecialchars($student_profile['full_name']); ?>!</h1>
                    <p>Student Dashboard - Manage your fees, payments, and certificates</p>
                </div>
                <div class="student-id">
                    Enrollment: <?php echo htmlspecialchars($student_profile['enrollment_no']); ?>
                </div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card primary">
                    <div class="stat-label">Total Pending Fees</div>
                    <div class="stat-value">₹<?php echo number_format($total_pending, 2); ?></div>
                    <small><?php echo count($pending_fees); ?> pending items</small>
                </div>
                
                <div class="stat-card success">
                    <div class="stat-label">Total Paid</div>
                    <div class="stat-value">₹<?php echo number_format($total_paid, 2); ?></div>
                    <small><?php echo count($payment_history); ?> transactions</small>
                </div>
                
                <div class="stat-card warning">
                    <div class="stat-label">Current Semester</div>
                    <div class="stat-value">Sem <?php echo htmlspecialchars($student_profile['semester']); ?></div>
                    <small><?php echo htmlspecialchars($student_profile['course']); ?></small>
                </div>
                
                <div class="stat-card info">
                    <div class="stat-label">Certificates</div>
                    <div class="stat-value"><?php echo count($certificates); ?></div>
                    <small><?php echo $no_due_eligibility['pending_payments'] == 0 ? 'No Due Eligible' : 'Clear fees first'; ?></small>
                </div>
            </div>
            
            <div class="nav-menu">
                <a href="pay_fee.php" class="btn btn-primary">Pay Fees</a>
                <a href="payment_history.php" class="btn btn-primary">Payment History</a>
                <a href="apply_certificate.php" class="btn btn-success">Apply for Certificate</a>
                <a href="download_receipt.php" class="btn btn-primary">Download Receipts</a>
                <a href="profile.php" class="btn">Profile</a>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>
        </div>
        
        <div class="main-content">
            <div class="content-section">
                <h2 class="section-title">Pending Fees</h2>
                <?php if(empty($pending_fees)): ?>
                    <p style="text-align: center; color: #4CAF50; padding: 20px;">
                        <strong>No pending fees! All fees are paid.</strong>
                    </p>
                <?php else: ?>
                    <table class="fees-table">
                        <thead>
                            <tr>
                                <th>Fee Type</th>
                                <th>Amount</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($pending_fees as $fee): ?>
                            <tr>
                                <td><?php echo ucfirst($fee['fee_type']); ?> Fee</td>
                                <td><strong>₹<?php echo number_format($fee['pending_amount'], 2); ?></strong></td>
                                <td><?php echo date('d M, Y', strtotime($fee['due_date'])); ?></td>
                                <td>
                                    <span class="status-badge status-overdue">
                                        <?php echo strtotime($fee['due_date']) < time() ? 'Overdue' : 'Pending'; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="pay_fee.php?fee_id=<?php echo $fee['fee_id']; ?>" 
                                       class="btn btn-primary" style="padding: 5px 15px; font-size: 12px;">
                                        Pay Now
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
                
                <h2 class="section-title" style="margin-top: 40px;">Recent Payments</h2>
                <?php if(empty($payment_history)): ?>
                    <p style="text-align: center; color: #666; padding: 20px;">
                        No payment history available
                    </p>
                <?php else: ?>
                    <table class="fees-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Fee Type</th>
                                <th>Amount</th>
                                <th>Receipt No</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach(array_slice($payment_history, 0, 5) as $payment): ?>
                            <tr>
                                <td><?php echo date('d M, Y', strtotime($payment['payment_date'])); ?></td>
                                <td><?php echo ucfirst($payment['fee_type']); ?></td>
                                <td><strong>₹<?php echo number_format($payment['amount'], 2); ?></strong></td>
                                <td><?php echo htmlspecialchars($payment['receipt_no']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $payment['status']; ?>">
                                        <?php echo ucfirst($payment['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            
            <div class="content-section">
                <h2 class="section-title">Certificates</h2>
                <?php if($no_due_eligibility['pending_payments'] == 0): ?>
                    <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                        <strong>✓ Eligible for No Due Certificate</strong>
                        <p style="margin-top: 5px; font-size: 14px;">All fees are cleared</p>
                    </div>
                <?php else: ?>
                    <div style="background: #fff3cd; color: #856404; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                        <strong>⚠ Clear pending fees first</strong>
                        <p style="margin-top: 5px; font-size: 14px;">
                            ₹<?php echo number_format($no_due_eligibility['total_fees'] - $no_due_eligibility['paid_amount'], 2); ?> pending
                        </p>
                    </div>
                <?php endif; ?>
                
                <?php foreach($certificates as $cert): ?>
                <div class="certificate-card">
                    <strong><?php echo ucfirst(str_replace('_', ' ', $cert['certificate_type'])); ?> Certificate</strong>
                    <p style="font-size: 14px; color: #666; margin: 5px 0;">
                        Applied: <?php echo date('d M, Y', strtotime($cert['issued_date'])); ?>
                    </p>
                    <span class="status-badge status-<?php echo $cert['status']; ?>" style="margin-top: 5px;">
                        <?php echo ucfirst($cert['status']); ?>
                    </span>
                    <?php if($cert['status'] == 'approved'): ?>
                        <a href="download_certificate.php?id=<?php echo $cert['certificate_id']; ?>" 
                           class="btn btn-success" style="padding: 3px 10px; font-size: 12px; margin-top: 10px;">
                            Download
                        </a>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                
                <?php if(empty($certificates)): ?>
                    <p style="text-align: center; color: #666; padding: 20px;">
                        No certificates applied yet
                    </p>
                <?php endif; ?>
                
                <a href="apply_certificate.php" class="btn btn-success" style="width: 100%; margin-top: 20px;">
                    Apply for New Certificate
                </a>
            </div>
        </div>
    </div>
</body>
</html>