<?php
require_once 'session.php';
require_once 'db.php';
require_once 'User.php';
require_once 'Student.php';

Session::redirectIfNotLoggedIn('login.php');

$database = new Database();
$db = $database->getConnection();
$student = new Student($db);

$payment_data = $_SESSION['payment_success'] ?? null;

if(!$payment_data && isset($_GET['payment_id'])) {
    $payment_details = $student->getPaymentDetails($_GET['payment_id']);
    $payment_data = [
        'receipt_no' => $payment_details['receipt_no'],
        'amount' => $payment_details['amount'],
        'payment_id' => $_GET['payment_id']
    ];
}

if(!$payment_data) {
    header("Location: student_dashboard.php");
    exit();
}

// Clear session data
unset($_SESSION['payment_success']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #4CAF50 0%, #2E7D32 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .success-container {
            background: white;
            border-radius: 20px;
            padding: 50px;
            width: 100%;
            max-width: 500px;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        
        .success-icon {
            font-size: 80px;
            color: #4CAF50;
            margin-bottom: 20px;
        }
        
        h1 {
            color: #4CAF50;
            margin-bottom: 10px;
        }
        
        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 18px;
        }
        
        .receipt-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 30px;
            margin: 30px 0;
            text-align: left;
        }
        
        .receipt-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .receipt-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .receipt-label {
            color: #666;
        }
        
        .receipt-value {
            font-weight: 600;
            color: #333;
        }
        
        .amount {
            font-size: 24px;
            color: #4CAF50;
            font-weight: bold;
        }
        
        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .btn {
            flex: 1;
            padding: 15px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            text-align: center;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-success {
            background: #4CAF50;
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .print-btn {
            background: #2196F3;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            margin-top: 20px;
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-icon">✅</div>
        <h1>Payment Successful!</h1>
        <p class="subtitle">Your payment has been processed successfully</p>
        
        <div class="receipt-box">
            <div class="receipt-item">
                <span class="receipt-label">Transaction ID:</span>
                <span class="receipt-value">TXN<?php echo date('YmdHis') . rand(1000, 9999); ?></span>
            </div>
            <div class="receipt-item">
                <span class="receipt-label">Receipt Number:</span>
                <span class="receipt-value"><?php echo htmlspecialchars($payment_data['receipt_no']); ?></span>
            </div>
            <div class="receipt-item">
                <span class="receipt-label">Payment ID:</span>
                <span class="receipt-value">#<?php echo htmlspecialchars($payment_data['payment_id']); ?></span>
            </div>
            <div class="receipt-item">
                <span class="receipt-label">Date & Time:</span>
                <span class="receipt-value"><?php echo date('d M, Y h:i A'); ?></span>
            </div>
            <div class="receipt-item">
                <span class="receipt-label">Amount Paid:</span>
                <span class="amount">₹<?php echo number_format($payment_data['amount'], 2); ?></span>
            </div>
            <div class="receipt-item">
                <span class="receipt-label">Status:</span>
                <span class="receipt-value" style="color: #4CAF50; font-weight: bold;">COMPLETED</span>
            </div>
        </div>
        
        <button onclick="window.print()" class="print-btn">Print Receipt</button>
        
        <div class="btn-group">
            <a href="download_receipt.php?payment_id=<?php echo $payment_data['payment_id']; ?>" class="btn btn-primary">
                Download Receipt
            </a>
            <a href="student_dashboard.php" class="btn btn-success">
                Go to Dashboard
            </a>
        </div>
        
        <p style="margin-top: 20px; color: #666; font-size: 14px;">
            A confirmation email has been sent to your registered email address.
        </p>
    </div>
    
    <script>
        // Auto print option (commented out by default)
        // window.onload = function() {
        //     setTimeout(function() {
        //         window.print();
        //     }, 1000);
        // };
    </script>
</body>
</html>