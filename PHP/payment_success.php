<?php
session_start();
require_once 'db_connection.php';

// Retrieve values from the session
$studentId = $_SESSION['current_student_id'] ?? null;
$enrollmentId = $_SESSION['current_enrollment_id'] ?? null;
$amount = $_SESSION['payment_amount'] ?? 0;
$transactionId = "TXN_" . uniqid(); // Or retrieve from payment gateway response

if ($studentId && $enrollmentId) {
    try {
        // Start a transaction
        $conn->begin_transaction();

        // 1. Insert into the payments table
        $insertStmt = $conn->prepare("INSERT INTO payments (student_id, transaction_id, amount, payment_method) VALUES (?, ?, ?, 'online')");
        $insertStmt->bind_param("ssd", $studentId, $transactionId, $amount);
        $insertStmt->execute();
        $insertStmt->close();

        // 2. Update the student_enrollments table to 'paid'
        $updateStmt = $conn->prepare("UPDATE student_enrollments SET payment_status = 'paid' WHERE id = ? AND student_id = ?");
        $updateStmt->bind_param("is", $enrollmentId, $studentId);
        $updateStmt->execute();
        $updateStmt->close();

        // Commit the transaction if both operations succeed
        $conn->commit();
        $_SESSION['payment_success'] = "Your online payment has been successfully processed.";
        
    } catch (mysqli_sql_exception $e) {
        // Rollback on error
        $conn->rollback();
        error_log("Payment processing failed: " . $e->getMessage());
        $_SESSION['payment_error'] = "There was an issue processing your payment. Please contact the registrar.";
    }

    // Unset the session variables to prevent repeated updates
    unset($_SESSION['current_student_id']);
    unset($_SESSION['current_enrollment_id']);
    unset($_SESSION['payment_amount']);

    // Redirect to the dashboard or a confirmation page
    header("Location: student_dashboard.php");
    exit();
} else {
    // If no student ID is found, redirect with an error
    $_SESSION['payment_error'] = "Payment process failed. Student details were not provided.";
    header("Location: payment_page.php");
    exit();
}
?>