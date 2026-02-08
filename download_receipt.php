<?php
require_once 'session.php';
require_once 'db.php';
require_once 'User.php';
require_once 'Student.php';

Session::redirectIfNotLoggedIn('login.php');

$database = new Database();
$db = $database->getConnection();
$student = new Student($db);

$payment_id = $_GET['payment_id'] ?? 0;
$payment_details = $student->getPaymentDetails($payment_id);

// Verify student owns this payment
if(!$payment_details || $payment_details['student_id'] != $_SESSION['user_id']) {
    header("Location: student_dashboard.php");
    exit();
}

// Generate PDF receipt
require_once('tcpdf/tcpdf.php'); // You'll need to install TCPDF

class ReceiptPDF extends TCPDF {
    // Page header
    public function Header() {
        // Logo
        $this->Image('logo.png', 10, 10, 30);
        // Set font
        $this->SetFont('helvetica', 'B', 20);
        // Title
        $this->Cell(0, 15, 'FEE PAYMENT RECEIPT', 0, false, 'C', 0, '', 0, false, 'M', 'M');
        $this->Ln(20);
    }

    // Page footer
    public function Footer() {
        // Position at 15 mm from bottom
        $this->SetY(-15);
        // Set font
        $this->SetFont('helvetica', 'I', 8);
        // Page number
        $this->Cell(0, 10, 'Page '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
    }
}

// Create new PDF document
$pdf = new ReceiptPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Set document information
$pdf->SetCreator('College Fee System');
$pdf->SetAuthor('College Administration');
$pdf->SetTitle('Fee Receipt - ' . $payment_details['receipt_no']);
$pdf->SetSubject('Fee Payment Receipt');

// Add a page
$pdf->AddPage();

// Content
$html = '
<style>
    .header { text-align: center; margin-bottom: 30px; }
    .university { font-size: 24px; font-weight: bold; color: #2c3e50; }
    .address { font-size: 12px; color: #7f8c8d; margin-bottom: 20px; }
    .title { font-size: 18px; font-weight: bold; color: #3498db; margin: 20px 0; }
    .details-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
    .details-table td { padding: 8px; border: 1px solid #ddd; }
    .details-table .label { font-weight: bold; background-color: #f8f9fa; width: 40%; }
    .total { font-size: 18px; font-weight: bold; color: #27ae60; text-align: right; margin-top: 20px; }
    .footer { margin-top: 40px; font-size: 10px; color: #95a5a6; text-align: center; }
    .signature { margin-top: 50px; border-top: 1px solid #000; width: 200px; text-align: center; padding-top: 10px; }
</style>

<div class="header">
    <div class="university">ABC UNIVERSITY</div>
    <div class="address">123 College Road, City - 560001, State, Country</div>
    <div class="title">OFFICIAL FEE PAYMENT RECEIPT</div>
</div>

<table class="details-table">
    <tr>
        <td class="label">Receipt Number:</td>
        <td>' . $payment_details['receipt_no'] . '</td>
    </tr>
    <tr>
        <td class="label">Transaction ID:</td>
        <td>' . ($payment_details['transaction_id'] ?? 'N/A') . '</td>
    </tr>
    <tr>
        <td class="label">Payment Date:</td>
        <td>' . date('d-m-Y H:i:s', strtotime($payment_details['payment_date'])) . '</td>
    </tr>
    <tr>
        <td class="label">Student Name:</td>
        <td>' . htmlspecialchars($payment_details['full_name']) . '</td>
    </tr>
    <tr>
        <td class="label">Enrollment No:</td>
        <td>' . htmlspecialchars($payment_details['enrollment_no']) . '</td>
    </tr>
    <tr>
        <td class="label">Course:</td>
        <td>' . htmlspecialchars($payment_details['course']) . ' - Semester ' . $payment_details['semester'] . '</td>
    </tr>
    <tr>
        <td class="label">Fee Type:</td>
        <td>' . ucfirst($payment_details['fee_type']) . ' Fee</td>
    </tr>
    <tr>
        <td class="label">Payment Method:</td>
        <td>' . ucfirst($payment_details['payment_method']) . '</td>
    </tr>
    <tr>
        <td class="label">Payment Status:</td>
        <td><strong>' . strtoupper($payment_details['status']) . '</strong></td>
    </tr>
</table>

<div class="total">
    Total Amount Paid: ₹' . number_format($payment_details['amount'], 2) . '/-
</div>

<div style="margin-top: 40px;">
    <table style="width: 100%;">
        <tr>
            <td style="width: 50%;">
                <div class="signature">
                    Student Signature
                </div>
            </td>
            <td style="width: 50%; text-align: right;">
                <div class="signature">
                    Authorized Signatory<br>
                    ABC UNIVERSITY
                </div>
            </td>
        </tr>
    </table>
</div>

<div class="footer">
    <p>This is a computer generated receipt. No signature required.</p>
    <p>For any queries, contact: accounts@abcuniversity.edu | Phone: +91-80-12345678</p>
</div>';

$pdf->writeHTML($html, true, false, true, false, '');

// Output PDF
$pdf->Output('receipt_' . $payment_details['receipt_no'] . '.pdf', 'D');
exit();