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

$fee_id = $_GET['fee_id'] ?? 0;
$pending_fees = $student->getPendingFees($student_profile['student_id']);

// Filter specific fee if fee_id provided
if($fee_id) {
    $pending_fees = array_filter($pending_fees, function($fee) use ($fee_id) {
        return $fee['fee_id'] == $fee_id;
    });
}

$selected_fee = $pending_fees[array_key_first($pending_fees)] ?? null;

// Handle payment initiation
if($_SERVER['REQUEST_METHOD'] == 'POST' && $selected_fee) {
    $data = [
        'student_id' => $student_profile['student_id'],
        'fee_id' => $_POST['fee_id'],
        'amount' => $_POST['amount'],
        'payment_method' => $_POST['payment_method'],
        'transaction_id' => 'TXN' . date('YmdHis') . rand(1000, 9999)
    ];
    
    $result = $student->initiatePayment($data);
    
    if($result['success']) {
        // For demo - simulate payment processing
        $student->updatePaymentStatus($result['payment_id'], 'completed', $data['transaction_id']);
        
        $_SESSION['payment_success'] = [
            'receipt_no' => $result['receipt_no'],
            'amount' => $data['amount'],
            'payment_id' => $result['payment_id']
        ];
        
        header("Location: payment_success.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pay Fees</title>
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
        
        .payment-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
        
        h2 {
            color: #333;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .fee-details {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .fee-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .fee-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .fee-label {
            color: #666;
        }
        
        .fee-value {
            font-weight: 600;
            color: #333;
        }
        
        .fee-amount {
            font-size: 24px;
            color: #4CAF50;
            font-weight: bold;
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
        
        select, input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        select:focus, input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-top: 10px;
        }
        
        .payment-method {
            text-align: center;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .payment-method:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }
        
        .payment-method.selected {
            border-color: #667eea;
            background: #f8f9ff;
        }
        
        .payment-method i {
            font-size: 24px;
            margin-bottom: 5px;
            color: #667eea;
        }
        
        .btn-pay {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #4CAF50 0%, #2E7D32 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s, box-shadow 0.3s;
            margin-top: 20px;
        }
        
        .btn-pay:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(76, 175, 80, 0.2);
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-info {
            background: #e3f2fd;
            color: #1565c0;
            border-left: 4px solid #2196F3;
        }
        
        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border-left: 4px solid #FF9800;
        }
    </style>
</head>
<body>
    <div class="payment-container">
        <a href="student_dashboard.php" class="back-link">← Back to Dashboard</a>
        
        <h2>Pay Fees</h2>
        
        <?php if(empty($pending_fees)): ?>
            <div class="alert alert-info">
                <strong>No pending fees!</strong> All your fees are paid.
            </div>
            <a href="student_dashboard.php" class="btn-pay" style="background: #667eea; text-decoration: none; text-align: center;">
                Go to Dashboard
            </a>
        <?php else: ?>
            <div class="fee-details">
                <div class="fee-item">
                    <span class="fee-label">Student Name:</span>
                    <span class="fee-value"><?php echo htmlspecialchars($student_profile['full_name']); ?></span>
                </div>
                <div class="fee-item">
                    <span class="fee-label">Enrollment No:</span>
                    <span class="fee-value"><?php echo htmlspecialchars($student_profile['enrollment_no']); ?></span>
                </div>
                <div class="fee-item">
                    <span class="fee-label">Course:</span>
                    <span class="fee-value"><?php echo htmlspecialchars($student_profile['course']); ?> - Sem <?php echo htmlspecialchars($student_profile['semester']); ?></span>
                </div>
                <div class="fee-item">
                    <span class="fee-label">Fee Type:</span>
                    <span class="fee-value"><?php echo ucfirst($selected_fee['fee_type'] ?? 'Not Selected'); ?> Fee</span>
                </div>
                <div class="fee-item">
                    <span class="fee-label">Due Date:</span>
                    <span class="fee-value" style="color: <?php echo strtotime($selected_fee['due_date'] ?? '') < time() ? '#f44336' : '#666'; ?>">
                        <?php echo date('d M, Y', strtotime($selected_fee['due_date'] ?? '')); ?>
                        <?php if(strtotime($selected_fee['due_date'] ?? '') < time()): ?>
                            (Overdue)
                        <?php endif; ?>
                    </span>
                </div>
                <div class="fee-item">
                    <span class="fee-label">Amount to Pay:</span>
                    <span class="fee-amount">₹<?php echo number_format($selected_fee['pending_amount'] ?? 0, 2); ?></span>
                </div>
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="fee_id" value="<?php echo $selected_fee['fee_id'] ?? ''; ?>">
                <input type="hidden" name="amount" value="<?php echo $selected_fee['pending_amount'] ?? ''; ?>">
                
                <div class="form-group">
                    <label>Select Payment Method</label>
                    <div class="payment-methods" id="paymentMethods">
                        <div class="payment-method" data-value="online">
                            <div>💳</div>
                            <span>Online</span>
                        </div>
                        <div class="payment-method" data-value="card">
                            <div>💳</div>
                            <span>Card</span>
                        </div>
                        <div class="payment-method" data-value="cash">
                            <div>💰</div>
                            <span>Cash</span>
                        </div>
                    </div>
                    <select name="payment_method" id="paymentMethodSelect" required style="display: none;">
                        <option value="">Select Method</option>
                        <option value="online">Online Payment</option>
                        <option value="card">Credit/Debit Card</option>
                        <option value="cash">Cash</option>
                        <option value="cheque">Cheque</option>
                    </select>
                </div>
                
                <?php if($selected_fee && $selected_fee['pending_amount'] > 0): ?>
                    <button type="submit" class="btn-pay">
                        Pay ₹<?php echo number_format($selected_fee['pending_amount'], 2); ?>
                    </button>
                <?php endif; ?>
            </form>
            
            <?php if(count($pending_fees) > 1): ?>
                <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e0e0e0;">
                    <h3 style="margin-bottom: 15px; color: #666;">Other Pending Fees</h3>
                    <?php foreach($pending_fees as $fee): ?>
                        <?php if($fee['fee_id'] != ($selected_fee['fee_id'] ?? 0)): ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; 
                                       padding: 10px; background: #f8f9fa; border-radius: 5px; margin-bottom: 10px;">
                                <div>
                                    <strong><?php echo ucfirst($fee['fee_type']); ?> Fee</strong>
                                    <div style="font-size: 14px; color: #666;">
                                        Due: <?php echo date('d M, Y', strtotime($fee['due_date'])); ?>
                                    </div>
                                </div>
                                <div>
                                    <span style="font-weight: bold; color: #f44336;">
                                        ₹<?php echo number_format($fee['pending_amount'], 2); ?>
                                    </span>
                                    <a href="pay_fee.php?fee_id=<?php echo $fee['fee_id']; ?>" 
                                       style="margin-left: 10px; padding: 5px 15px; background: #667eea; 
                                              color: white; border-radius: 5px; text-decoration: none;">
                                        Pay
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const paymentMethods = document.querySelectorAll('.payment-method');
            const paymentSelect = document.getElementById('paymentMethodSelect');
            
            paymentMethods.forEach(method => {
                method.addEventListener('click', function() {
                    // Remove selected class from all
                    paymentMethods.forEach(m => m.classList.remove('selected'));
                    // Add selected class to clicked
                    this.classList.add('selected');
                    // Update select value
                    paymentSelect.value = this.getAttribute('data-value');
                });
            });
            
            // Set default selection
            if(paymentMethods.length > 0) {
                paymentMethods[0].click();
            }
        });
    </script>
</body>
</html>