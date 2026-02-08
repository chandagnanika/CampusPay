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

// Get current year and month
$current_year = date('Y');
$current_month = date('m');

// Get monthly payment data for current year
$monthly_query = "SELECT 
                  YEAR(payment_date) as year,
                  MONTH(payment_date) as month,
                  COUNT(*) as count,
                  SUM(amount) as total
                  FROM fee_payments 
                  WHERE status = 'completed' 
                  AND YEAR(payment_date) = :year
                  GROUP BY YEAR(payment_date), MONTH(payment_date)
                  ORDER BY month";
                  
$monthly_stmt = $db->prepare($monthly_query);
$monthly_stmt->bindParam(":year", $current_year);
$monthly_stmt->execute();
$monthly_data = $monthly_stmt->fetchAll(PDO::FETCH_ASSOC);

// Initialize monthly arrays
$monthly_totals = array_fill(1, 12, 0);
$monthly_counts = array_fill(1, 12, 0);

foreach($monthly_data as $data) {
    $monthly_totals[$data['month']] = $data['total'];
    $monthly_counts[$data['month']] = $data['count'];
}

// Get payment methods distribution
$methods_query = "SELECT payment_method, COUNT(*) as count, SUM(amount) as total
                  FROM fee_payments 
                  WHERE status = 'completed'
                  GROUP BY payment_method";
$methods_stmt = $db->prepare($methods_query);
$methods_stmt->execute();
$methods_data = $methods_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get course-wise collection
$course_query = "SELECT s.course, COUNT(*) as count, SUM(fp.amount) as total
                 FROM fee_payments fp
                 JOIN students s ON fp.student_id = s.student_id
                 WHERE fp.status = 'completed'
                 GROUP BY s.course
                 ORDER BY total DESC";
$course_stmt = $db->prepare($course_query);
$course_stmt->execute();
$course_data = $course_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get status distribution
$status_query = "SELECT status, COUNT(*) as count, SUM(amount) as total
                 FROM fee_payments
                 GROUP BY status";
$status_stmt = $db->prepare($status_query);
$status_stmt->execute();
$status_data = $status_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get top paying students
$top_students_query = "SELECT s.full_name, s.enrollment_no, s.course, 
                       SUM(fp.amount) as total_paid,
                       COUNT(*) as payment_count
                       FROM fee_payments fp
                       JOIN students s ON fp.student_id = s.student_id
                       WHERE fp.status = 'completed'
                       GROUP BY fp.student_id
                       ORDER BY total_paid DESC
                       LIMIT 10";
$top_students_stmt = $db->prepare($top_students_query);
$top_students_stmt->execute();
$top_students = $top_students_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get pending vs collected
$pending_query = "SELECT 
                  (SELECT SUM(amount) FROM fee_payments WHERE status = 'completed') as collected,
                  (SELECT SUM(fs.amount) FROM fee_structure fs 
                   JOIN students s ON fs.course = s.course AND fs.semester = s.semester
                   WHERE fs.semester <= s.semester) as total_expected";
$pending_stmt = $db->prepare($pending_query);
$pending_stmt->execute();
$pending_data = $pending_stmt->fetch(PDO::FETCH_ASSOC);

$collected = $pending_data['collected'] ?? 0;
$total_expected = $pending_data['total_expected'] ?? 0;
$pending_amount = max(0, $total_expected - $collected);
$collection_rate = $total_expected > 0 ? ($collected / $total_expected) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Payment Analytics</title>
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .stat-card.large {
            grid-column: span 2;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .stat-label {
            font-size: 14px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .progress-bar {
            height: 10px;
            background: #e0e0e0;
            border-radius: 5px;
            margin-top: 15px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #4CAF50 0%, #2E7D32 100%);
            border-radius: 5px;
        }
        
        .chart-container {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .chart-title {
            font-size: 18px;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .chart-placeholder {
            height: 300px;
            background: #f8f9fa;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #666;
            font-weight: 500;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .data-table th {
            background: #f8f9fa;
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
            color: #555;
            border-bottom: 2px solid #e0e0e0;
        }
        
        .data-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .data-table tr:hover {
            background: #f9f9f9;
        }
        
        .monthly-chart {
            display: flex;
            height: 200px;
            align-items: flex-end;
            gap: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .month-bar {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .bar {
            width: 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 4px 4px 0 0;
            transition: height 0.3s;
        }
        
        .bar:hover {
            opacity: 0.8;
        }
        
        .month-label {
            margin-top: 10px;
            font-size: 12px;
            color: #666;
        }
        
        .bar-value {
            margin-bottom: 5px;
            font-size: 12px;
            font-weight: bold;
            color: #333;
        }
        
        .method-item {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .method-color {
            width: 15px;
            height: 15px;
            border-radius: 3px;
            margin-right: 10px;
        }
        
        .method-name {
            flex: 1;
        }
        
        .method-amount {
            font-weight: bold;
        }
        
        .collection-rate {
            font-size: 36px;
            font-weight: bold;
            color: #4CAF50;
            text-align: center;
            margin: 20px 0;
        }
        
        @media (max-width: 1024px) {
            .admin-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
            }
            
            .stat-card.large {
                grid-column: span 1;
            }
            
            .monthly-chart {
                flex-wrap: wrap;
                height: auto;
            }
            
            .month-bar {
                width: calc(25% - 20px);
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
                <li><a href="send_reminders.php">Send Reminders</a></li>
                <li><a href="analytics.php" class="active">Analytics</a></li>
                <li><a href="admin_reports.php">Reports</a></li>
                <li><a href="logout.php" style="color: #ff6b6b;">Logout</a></li>
            </ul>
        </div>
        
        <div class="main-content">
            <div class="header">
                <h1>Payment Analytics</h1>
                <p>Comprehensive analysis of fee collection and payment patterns</p>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Total Collected (<?php echo $current_year; ?>)</div>
                    <div class="stat-value">₹<?php echo number_format(array_sum($monthly_totals), 2); ?></div>
                    <div class="stat-label">from <?php echo array_sum($monthly_counts); ?> payments</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-label">Pending Collection</div>
                    <div class="stat-value" style="color: #f44336;">₹<?php echo number_format($pending_amount, 2); ?></div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo min(100, $collection_rate); ?>%;"></div>
                    </div>
                    <div class="stat-label">Collection Rate: <?php echo number_format($collection_rate, 1); ?>%</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-label">Average Payment</div>
                    <div class="stat-value">₹<?php 
                        $total_payments = array_sum($monthly_counts);
                        $total_amount = array_sum($monthly_totals);
                        echo $total_payments > 0 ? number_format($total_amount / $total_payments, 2) : '0.00';
                    ?></div>
                    <div class="stat-label">per transaction</div>
                </div>
                
                <div class="stat-card large">
                    <div class="chart-title">Monthly Collection (<?php echo $current_year; ?>)</div>
                    <div class="monthly-chart">
                        <?php 
                        $month_names = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 
                                       'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                        $max_amount = max($monthly_totals) ?: 1;
                        
                        for($i = 1; $i <= 12; $i++):
                            $height = ($monthly_totals[$i] / $max_amount) * 150;
                        ?>
                        <div class="month-bar">
                            <div class="bar-value">₹<?php echo number_format($monthly_totals[$i] / 1000, 1); ?>K</div>
                            <div class="bar" style="height: <?php echo $height; ?>px;" 
                                 title="₹<?php echo number_format($monthly_totals[$i], 2); ?>">
                            </div>
                            <div class="month-label"><?php echo $month_names[$i-1]; ?></div>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>
            
            <div class="chart-container">
                <div class="chart-title">Payment Methods Distribution</div>
                <div style="display: flex; gap: 30px; flex-wrap: wrap;">
                    <div style="flex: 1; min-width: 300px;">
                        <?php 
                        $method_colors = ['online' => '#667eea', 'card' => '#4CAF50', 'cash' => '#FF9800', 'cheque' => '#9c27b0'];
                        foreach($methods_data as $method):
                        ?>
                        <div class="method-item">
                            <div class="method-color" style="background: <?php echo $method_colors[$method['payment_method']] ?? '#666'; ?>;"></div>
                            <div class="method-name"><?php echo ucfirst($method['payment_method']); ?></div>
                            <div class="method-amount">₹<?php echo number_format($method['total'], 2); ?></div>
                            <div style="margin-left: 10px; color: #666;">(<?php echo $method['count']; ?>)</div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="chart-placeholder" style="flex: 1; min-width: 300px;">
                        Pie Chart: Payment Methods
                    </div>
                </div>
            </div>
            
            <div class="chart-container">
                <div class="chart-title">Course-wise Collection</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Total Collected</th>
                            <th>Number of Payments</th>
                            <th>Average Payment</th>
                            <th>Percentage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $course_total = array_sum(array_column($course_data, 'total'));
                        foreach($course_data as $course):
                            $percentage = $course_total > 0 ? ($course['total'] / $course_total) * 100 : 0;
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($course['course']); ?></strong></td>
                            <td style="font-weight: bold;">₹<?php echo number_format($course['total'], 2); ?></td>
                            <td><?php echo $course['count']; ?></td>
                            <td>₹<?php echo number_format($course['total'] / $course['count'], 2); ?></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div style="width: 100px; height: 8px; background: #e0e0e0; border-radius: 4px;">
                                        <div style="width: <?php echo $percentage; ?>%; height: 100%; 
                                             background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                                             border-radius: 4px;"></div>
                                    </div>
                                    <span><?php echo number_format($percentage, 1); ?>%</span>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px;">
                <div class="chart-container">
                    <div class="chart-title">Payment Status Distribution</div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Count</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($status_data as $status): ?>
                            <tr>
                                <td>
                                    <span style="padding: 4px 8px; border-radius: 12px; font-size: 12px; font-weight: bold;
                                          <?php 
                                          switch($status['status']) {
                                              case 'completed': echo 'background: #d4edda; color: #155724;'; break;
                                              case 'pending': echo 'background: #fff3cd; color: #856404;'; break;
                                              case 'failed': echo 'background: #f8d7da; color: #721c24;'; break;
                                              case 'cancelled': echo 'background: #e2e3e5; color: #383d41;'; break;
                                          }
                                          ?>">
                                        <?php echo ucfirst($status['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo $status['count']; ?></td>
                                <td>₹<?php echo number_format($status['total'], 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="chart-container">
                    <div class="chart-title">Top Paying Students</div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Course</th>
                                <th>Total Paid</th>
                                <th>Payments</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($top_students as $student): ?>
                            <tr>
                                <td>
                                    <div style="font-weight: 500;"><?php echo htmlspecialchars($student['full_name']); ?></div>
                                    <div style="font-size: 12px; color: #666;"><?php echo htmlspecialchars($student['enrollment_no']); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($student['course']); ?></td>
                                <td style="font-weight: bold; color: #4CAF50;">
                                    ₹<?php echo number_format($student['total_paid'], 2); ?>
                                </td>
                                <td><?php echo $student['payment_count']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="chart-container">
                <div class="chart-title">Quick Insights</div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                    <div style="background: #e3f2fd; padding: 20px; border-radius: 8px;">
                        <h4 style="margin-bottom: 10px; color: #1565c0;">Best Month</h4>
                        <?php 
                        $best_month = array_keys($monthly_totals, max($monthly_totals))[0] ?? 0;
                        $month_names = ['January', 'February', 'March', 'April', 'May', 'June', 
                                       'July', 'August', 'September', 'October', 'November', 'December'];
                        ?>
                        <div style="font-size: 24px; font-weight: bold; color: #1565c0;">
                            <?php echo $month_names[$best_month-1] ?? 'N/A'; ?>
                        </div>
                        <div style="color: #666;">
                            ₹<?php echo number_format(max($monthly_totals), 2); ?>
                        </div>
                    </div>
                    
                    <div style="background: #f3e5f5; padding: 20px; border-radius: 8px;">
                        <h4 style="margin-bottom: 10px; color: #7b1fa2;">Popular Method</h4>
                        <?php 
                        $popular_method = null;
                        $max_count = 0;
                        foreach($methods_data as $method) {
                            if($method['count'] > $max_count) {
                                $max_count = $method['count'];
                                $popular_method = $method['payment_method'];
                            }
                        }
                        ?>
                        <div style="font-size: 24px; font-weight: bold; color: #7b1fa2;">
                            <?php echo ucfirst($popular_method ?? 'N/A'); ?>
                        </div>
                        <div style="color: #666;">
                            <?php echo $max_count; ?> transactions
                        </div>
                    </div>
                    
                    <div style="background: #e8f5e9; padding: 20px; border-radius: 8px;">
                        <h4 style="margin-bottom: 10px; color: #2e7d32;">Top Course</h4>
                        <?php 
                        $top_course = $course_data[0] ?? null;
                        ?>
                        <div style="font-size: 24px; font-weight: bold; color: #2e7d32;">
                            <?php echo htmlspecialchars($top_course['course'] ?? 'N/A'); ?>
                        </div>
                        <div style="color: #666;">
                            ₹<?php echo number_format($top_course['total'] ?? 0, 2); ?>
                        </div>
                    </div>
                    
                    <div style="background: #fff3e0; padding: 20px; border-radius: 8px;">
                        <h4 style="margin-bottom: 10px; color: #ef6c00;">Collection Target</h4>
                        <div class="collection-rate"><?php echo number_format($collection_rate, 1); ?>%</div>
                        <div style="color: #666; text-align: center;">
                            of ₹<?php echo number_format($total_expected, 2); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>