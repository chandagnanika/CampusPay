<?php
require_once 'session.php';
require_once 'db.php';

// Only admins can access
Session::redirectIfNotLoggedIn('login.php');
Session::redirectIfNotAdmin('index.php');

$database = new Database();
$db = $database->getConnection();

// Get filter parameters
$filter_status = $_GET['status'] ?? 'all';
$filter_date_from = $_GET['date_from'] ?? '';
$filter_date_to = $_GET['date_to'] ?? '';
$filter_search = $_GET['search'] ?? '';
$format = $_GET['format'] ?? 'csv';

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
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$total_amount = 0;
foreach($payments as $payment) {
    $total_amount += $payment['amount'];
}

if($format == 'csv') {
    // Export as CSV
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=payments_' . date('Ymd_His') . '.csv');
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8
    fputs($output, $bom = (chr(0xEF) . chr(0xBB) . chr(0xBF)));
    
    // Headers
    $headers = ['Payment ID', 'Date', 'Student Name', 'Enrollment No', 'Email', 
                'Course', 'Semester', 'Fee Type', 'Amount', 'Payment Method', 
                'Receipt No', 'Transaction ID', 'Status', 'Payment Date'];
    fputcsv($output, $headers);
    
    // Data
    foreach($payments as $payment) {
        $row = [
            $payment['payment_id'],
            date('d-m-Y', strtotime($payment['payment_date'])),
            $payment['full_name'],
            $payment['enrollment_no'],
            $payment['email'],
            $payment['course'],
            $payment['semester'],
            ucfirst($payment['fee_type']),
            number_format($payment['amount'], 2),
            ucfirst($payment['payment_method']),
            $payment['receipt_no'],
            $payment['transaction_id'] ?? 'N/A',
            ucfirst($payment['status']),
            $payment['payment_date']
        ];
        fputcsv($output, $row);
    }
    
    // Add totals row
    fputcsv($output, []);
    fputcsv($output, ['', '', '', '', '', '', '', 'TOTAL:', '₹' . number_format($total_amount, 2), '', '', '', '']);
    
    fclose($output);
    
} elseif($format == 'excel') {
    // Export as Excel
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename=payments_' . date('Ymd_His') . '.xls');
    
    echo '<html><body><table border="1">';
    echo '<tr><th colspan="14" style="background:#4CAF50;color:white;padding:10px;">PAYMENTS REPORT</th></tr>';
    echo '<tr><th colspan="14">Generated: ' . date('d-m-Y H:i:s') . '</th></tr>';
    echo '<tr><th colspan="14"></th></tr>';
    
    // Headers
    echo '<tr style="background:#f2f2f2;font-weight:bold;">';
    echo '<th>Payment ID</th>';
    echo '<th>Date</th>';
    echo '<th>Student Name</th>';
    echo '<th>Enrollment No</th>';
    echo '<th>Email</th>';
    echo '<th>Course</th>';
    echo '<th>Semester</th>';
    echo '<th>Fee Type</th>';
    echo '<th>Amount</th>';
    echo '<th>Payment Method</th>';
    echo '<th>Receipt No</th>';
    echo '<th>Transaction ID</th>';
    echo '<th>Status</th>';
    echo '<th>Payment Date</th>';
    echo '</tr>';
    
    // Data
    foreach($payments as $payment) {
        echo '<tr>';
        echo '<td>' . $payment['payment_id'] . '</td>';
        echo '<td>' . date('d-m-Y', strtotime($payment['payment_date'])) . '</td>';
        echo '<td>' . htmlspecialchars($payment['full_name']) . '</td>';
        echo '<td>' . htmlspecialchars($payment['enrollment_no']) . '</td>';
        echo '<td>' . htmlspecialchars($payment['email']) . '</td>';
        echo '<td>' . htmlspecialchars($payment['course']) . '</td>';
        echo '<td>' . $payment['semester'] . '</td>';
        echo '<td>' . ucfirst($payment['fee_type']) . '</td>';
        echo '<td style="font-weight:bold;">₹' . number_format($payment['amount'], 2) . '</td>';
        echo '<td>' . ucfirst($payment['payment_method']) . '</td>';
        echo '<td>' . htmlspecialchars($payment['receipt_no']) . '</td>';
        echo '<td>' . ($payment['transaction_id'] ?? 'N/A') . '</td>';
        echo '<td>' . ucfirst($payment['status']) . '</td>';
        echo '<td>' . $payment['payment_date'] . '</td>';
        echo '</tr>';
    }
    
    // Totals
    echo '<tr style="background:#e8f5e9;font-weight:bold;">';
    echo '<td colspan="8" align="right">TOTAL:</td>';
    echo '<td>₹' . number_format($total_amount, 2) . '</td>';
    echo '<td colspan="5"></td>';
    echo '</tr>';
    
    // Summary
    echo '<tr><td colspan="14"></td></tr>';
    echo '<tr><td colspan="14" style="font-size:12px;">';
    echo 'Total Records: ' . count($payments) . ' | ';
    echo 'Total Amount: ₹' . number_format($total_amount, 2) . ' | ';
    echo 'Generated By: ' . htmlspecialchars($_SESSION['username']);
    echo '</td></tr>';
    
    echo '</table></body></html>';
    
} elseif($format == 'pdf') {
    // Export as PDF (requires TCPDF)
    require_once('tcpdf/tcpdf.php');
    
    class PaymentsPDF extends TCPDF {
        // Page header
        public function Header() {
            $this->SetFont('helvetica', 'B', 16);
            $this->Cell(0, 15, 'PAYMENTS REPORT', 0, false, 'C', 0, '', 0, false, 'M', 'M');
            $this->Ln(10);
            $this->SetFont('helvetica', '', 10);
            $this->Cell(0, 10, 'Generated: ' . date('d-m-Y H:i:s'), 0, false, 'C', 0, '', 0, false, 'M', 'M');
            $this->Ln(10);
        }
        
        // Page footer
        public function Footer() {
            $this->SetY(-15);
            $this->SetFont('helvetica', 'I', 8);
            $this->Cell(0, 10, 'Page ' . $this->getAliasNumPage() . '/' . $this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
        }
    }
    
    // Create PDF
    $pdf = new PaymentsPDF('L', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->SetCreator('College Management System');
    $pdf->SetAuthor('Admin');
    $pdf->SetTitle('Payments Report');
    $pdf->AddPage();
    
    // Add filter info
    $pdf->SetFont('helvetica', '', 10);
    $filter_info = "Filters: ";
    if($filter_status != 'all') $filter_info .= "Status: " . ucfirst($filter_status) . " | ";
    if($filter_date_from) $filter_info .= "From: " . $filter_date_from . " | ";
    if($filter_date_to) $filter_info .= "To: " . $filter_date_to . " | ";
    if($filter_search) $filter_info .= "Search: " . $filter_search . " | ";
    $pdf->Cell(0, 10, $filter_info, 0, 1);
    $pdf->Ln(5);
    
    // Create table header
    $header = ['ID', 'Date', 'Student', 'Enrollment', 'Course', 'Sem', 'Fee Type', 'Amount', 'Method', 'Receipt No', 'Status'];
    
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->SetFillColor(240, 240, 240);
    
    // Column widths
    $w = array(10, 20, 40, 25, 25, 10, 25, 20, 20, 30, 20);
    
    // Header
    for($i = 0; $i < count($header); $i++) {
        $pdf->Cell($w[$i], 7, $header[$i], 1, 0, 'C', 1);
    }
    $pdf->Ln();
    
    // Data
    $pdf->SetFont('helvetica', '', 8);
    $pdf->SetFillColor(255, 255, 255);
    $fill = false;
    
    foreach($payments as $payment) {
        $pdf->Cell($w[0], 6, $payment['payment_id'], 'LR', 0, 'C', $fill);
        $pdf->Cell($w[1], 6, date('d-m-Y', strtotime($payment['payment_date'])), 'LR', 0, 'C', $fill);
        $pdf->Cell($w[2], 6, substr($payment['full_name'], 0, 20), 'LR', 0, 'L', $fill);
        $pdf->Cell($w[3], 6, $payment['enrollment_no'], 'LR', 0, 'C', $fill);
        $pdf->Cell($w[4], 6, $payment['course'], 'LR', 0, 'C', $fill);
        $pdf->Cell($w[5], 6, $payment['semester'], 'LR', 0, 'C', $fill);
        $pdf->Cell($w[6], 6, ucfirst($payment['fee_type']), 'LR', 0, 'C', $fill);
        $pdf->Cell($w[7], 6, '₹' . number_format($payment['amount'], 2), 'LR', 0, 'R', $fill);
        $pdf->Cell($w[8], 6, ucfirst($payment['payment_method']), 'LR', 0, 'C', $fill);
        $pdf->Cell($w[9], 6, $payment['receipt_no'], 'LR', 0, 'C', $fill);
        $pdf->Cell($w[10], 6, ucfirst($payment['status']), 'LR', 0, 'C', $fill);
        $pdf->Ln();
        $fill = !$fill;
    }
    
    // Closing line
    $pdf->Cell(array_sum($w), 0, '', 'T');
    $pdf->Ln(10);
    
    // Summary
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(0, 10, 'Summary: Total Records: ' . count($payments) . ' | Total Amount: ₹' . number_format($total_amount, 2), 0, 1);
    
    // Output PDF
    $pdf->Output('payments_report_' . date('Ymd_His') . '.pdf', 'D');
}
exit();