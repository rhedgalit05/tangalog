<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'db_connection.php';

header('Content-Type: application/json');

$response = ['success' => false, 'error' => ''];

if (!isset($_POST['student_id'])) {
    $response['error'] = 'Invalid request.';
    echo json_encode($response);
    exit();
}

$studentId = $_POST['student_id'];

// Check if a queue number already exists for this student in the payment_queue table.
$checkStmt = $conn->prepare("
    SELECT queue_number, queue_date
    FROM payment_queue
    WHERE student_id = ?
");
$checkStmt->bind_param("s", $studentId);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkRow = $checkResult->fetch_assoc()) {
    // If a queue number already exists, return the existing one.
    $response['success'] = true;
    $response['queue_number'] = $checkRow['queue_number'];
    $response['payment_date'] = date('F j, Y', strtotime($checkRow['queue_date']));
    echo json_encode($response);
    exit();
}
$checkStmt->close();

// If no queue number exists, generate a new one.
// You might want a more sophisticated queue number generation logic.
// This is a simple example: a random 5-digit number.
$queueNumber = rand(10000, 99999);

// Calculate the payment date (3 days from now)
$paymentDueDate = date('Y-m-d', strtotime('+3 days'));

// Insert the new queue number and date into the payment_queue table.
$insertStmt = $conn->prepare("
    INSERT INTO payment_queue (student_id, queue_number, queue_date)
    VALUES (?, ?, ?)
");
$insertStmt->bind_param("sis", $studentId, $queueNumber, $paymentDueDate);

if ($insertStmt->execute()) {
    $response['success'] = true;
    $response['queue_number'] = $queueNumber;
    $response['payment_date'] = date('F j, Y', strtotime($paymentDueDate));
} else {
    $response['error'] = 'Failed to insert queue number: ' . $conn->error;
}

$insertStmt->close();
$conn->close();

echo json_encode($response);
?>