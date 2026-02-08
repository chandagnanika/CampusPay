<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'db.php';
require_once 'Student.php';

$database = new Database();
$db = $database->getConnection();

$student = new Student($db);

// TEST with an existing student_id from your DB
$student_id = 1;

echo "<pre>";

// Test pending fees
print_r($student->getPendingFees($student_id));

// Test payment history
print_r($student->getPaymentHistory($student_id));

echo "</pre>";
