<?php
// Student.php
class Student {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Get pending fees
    public function getPendingFees($student_id) {
        $query = "SELECT fs.*, 
                  (fs.amount - IFNULL(SUM(fp.amount), 0)) as pending_amount
                  FROM fee_structure fs
                  LEFT JOIN fee_payments fp ON fs.fee_id = fp.fee_id 
                  AND fp.student_id = :student_id AND fp.status = 'completed'
                  WHERE fs.course = (SELECT course FROM students WHERE student_id = :student_id2)
                  AND fs.semester = (SELECT semester FROM students WHERE student_id = :student_id3)
                  GROUP BY fs.fee_id
                  HAVING pending_amount > 0";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":student_id", $student_id);
        $stmt->bindParam(":student_id2", $student_id);
        $stmt->bindParam(":student_id3", $student_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get payment history
    public function getPaymentHistory($student_id) {
        $query = "SELECT fp.*, fs.fee_type, fs.course, fs.semester
                  FROM fee_payments fp
                  JOIN fee_structure fs ON fp.fee_id = fs.fee_id
                  WHERE fp.student_id = :student_id
                  ORDER BY fp.payment_date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":student_id", $student_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Initiate payment
    public function initiatePayment($data) {
        $query = "INSERT INTO fee_payments 
                  (student_id, fee_id, amount, payment_method, transaction_id, status, receipt_no)
                  VALUES (:student_id, :fee_id, :amount, :payment_method, :transaction_id, 'pending', :receipt_no)";
        
        $stmt = $this->conn->prepare($query);
        $receipt_no = 'RCPT' . date('YmdHis') . rand(100, 999);
        
        $stmt->bindParam(":student_id", $data['student_id']);
        $stmt->bindParam(":fee_id", $data['fee_id']);
        $stmt->bindParam(":amount", $data['amount']);
        $stmt->bindParam(":payment_method", $data['payment_method']);
        $stmt->bindParam(":transaction_id", $data['transaction_id']);
        $stmt->bindParam(":receipt_no", $receipt_no);
        
        if($stmt->execute()) {
            return ['success' => true, 'payment_id' => $this->conn->lastInsertId(), 'receipt_no' => $receipt_no];
        }
        return ['success' => false];
    }
    
    // Update payment status
    public function updatePaymentStatus($payment_id, $status, $transaction_id = null) {
        $query = "UPDATE fee_payments SET status = :status";
        
        if($transaction_id) {
            $query .= ", transaction_id = :transaction_id";
        }
        
        $query .= " WHERE payment_id = :payment_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":status", $status);
        $stmt->bindParam(":payment_id", $payment_id);
        
        if($transaction_id) {
            $stmt->bindParam(":transaction_id", $transaction_id);
        }
        
        return $stmt->execute();
    }
    
    // Get payment details
    public function getPaymentDetails($payment_id) {
        $query = "SELECT fp.*, s.full_name, s.enrollment_no, s.course, s.semester,
                  fs.fee_type, fs.amount as total_amount
                  FROM fee_payments fp
                  JOIN students s ON fp.student_id = s.student_id
                  JOIN fee_structure fs ON fp.fee_id = fs.fee_id
                  WHERE fp.payment_id = :payment_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":payment_id", $payment_id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Check for no due certificate eligibility
    public function checkNoDueEligibility($student_id) {
        $query = "SELECT 
                  (SELECT COUNT(*) FROM fee_payments 
                   WHERE student_id = :student_id AND status = 'completed') as total_payments,
                  (SELECT COUNT(*) FROM fee_payments 
                   WHERE student_id = :student_id2 AND status = 'pending') as pending_payments,
                  (SELECT SUM(amount) FROM fee_structure fs
                   WHERE fs.course = (SELECT course FROM students WHERE student_id = :student_id3)
                   AND fs.semester <= (SELECT semester FROM students WHERE student_id = :student_id4)) as total_fees,
                  (SELECT SUM(amount) FROM fee_payments 
                   WHERE student_id = :student_id5 AND status = 'completed') as paid_amount";
        
        $stmt = $this->conn->prepare($query);
        for($i = 1; $i <= 5; $i++) {
            $stmt->bindParam(":student_id$i", $student_id);
        }
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Apply for certificate
    public function applyForCertificate($student_id, $certificate_type) {
        $query = "INSERT INTO certificates (student_id, certificate_type, issued_date, status)
                  VALUES (:student_id, :certificate_type, CURDATE(), 'pending')";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":student_id", $student_id);
        $stmt->bindParam(":certificate_type", $certificate_type);
        
        return $stmt->execute();
    }
    
    // Get student certificates
    public function getCertificates($student_id) {
        $query = "SELECT * FROM certificates 
                  WHERE student_id = :student_id 
                  ORDER BY issued_date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":student_id", $student_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>