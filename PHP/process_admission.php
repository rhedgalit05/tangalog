<?php
// process_admission.php
include 'db_connection.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

$id = $_GET['id'] ?? null;
$action = $_GET['action'] ?? null;

if (!$id || !$action) {
    die("Missing parameters.");
}

$statusMap = [
    'approve' => 'Accepted',
    'reject' => 'Rejected'
];

if (!array_key_exists($action, $statusMap)) {
    die("Invalid action.");
}

$newStatus = $statusMap[$action];

// Fetch applicant's email and name
$sql = "SELECT email, first_name, last_name FROM admission_application WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Application not found.");
}

$applicant = $result->fetch_assoc();
$email = $applicant['email'];
$fullName = $applicant['first_name'] . ' ' . $applicant['last_name'];
$stmt->close();

// Update status
$sql = "UPDATE admission_application SET status = ? WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $newStatus, $id);
$stmt->execute();
$stmt->close();

// Send email if approved
if ($newStatus === 'Accepted') {
    $subject = "NCST Admission Result";
    $message = "
        Dear $fullName,

        Congratulations! 🎉

        Your application for admission has been accepted. We are pleased to welcome you to NCST.

        Please await further instructions via email.

        Best regards,  
        NCST Admissions Office
    ";
    $headers = "From: admissions@ncst.edu.ph"; // Replace with your real sender email

    // You can use mail() for basic email or PHPMailer for better reliability
    mail($email, $subject, $message, $headers);
}

// Redirect back to applications page
header("Location: admission_applications.php?status=Pending");
exit;
