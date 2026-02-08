<?php
require_once 'session.php';
require_once 'db.php';
require_once 'User.php';
require_once 'Student.php';

Session::redirectIfNotLoggedIn('login.php');

$database = new Database();
$db = $database->getConnection();
$student = new Student($db);

// Handle payment status update (for webhook/callback)
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $payment_id = $_POST['payment_id'] ?? 0;
    $status = $_POST['status'] ?? 'pending';
    $transaction_id = $_POST['transaction_id'] ?? null;
    
    if($payment_id && in_array($status, ['completed', 'failed', 'cancelled'])) {
        $result = $student->updatePaymentStatus($payment_id, $status, $transaction_id);
        
        if($result) {
            echo json_encode(['success' => true, 'message' => 'Payment status updated']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Update failed']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    }
    exit();
}

// Cancel payment
if(isset($_GET['cancel']) && isset($_GET['payment_id'])) {
    $payment_id = $_GET['payment_id'];
    $student->updatePaymentStatus($payment_id, 'cancelled');
    
    $_SESSION['payment_cancelled'] = true;
    header("Location: student_dashboard.php");
    exit();
}

// Handle payment return
if(isset($_GET['return'])) {
    $payment_id = $_GET['payment_id'] ?? 0;
    $status = $_GET['status'] ?? 'pending';
    
    if($payment_id) {
        $student->updatePaymentStatus($payment_id, $status);
        
        if($status == 'completed') {
            header("Location: payment_success.php?payment_id=" . $payment_id);
        } else {
            header("Location: payment_failed.php?payment_id=" . $payment_id);
        }
        exit();
    }
}
?>