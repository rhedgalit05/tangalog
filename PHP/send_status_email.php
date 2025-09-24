<?php
require __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
include 'db_connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $applicationId = $_POST['application_id'] ?? '';
    $newStatus = $_POST['status'] ?? '';

    if (!$applicationId || !in_array($newStatus, ['Approved', 'Rejected'])) {
        header("Location: admission_applications.php?error=invalid_input");
        exit;
    }

    $stmt = $conn->prepare("SELECT email, first_name FROM admission_application WHERE application_id = ?");
    $stmt->bind_param("s", $applicationId);
    $stmt->execute();
    $result = $stmt->get_result();
    $applicant = $result->fetch_assoc();
    $stmt->close();

    if (!$applicant) {
        header("Location: admission_applications.php?error=not_found");
        exit;
    }

    // Update application status
    $stmt = $conn->prepare("UPDATE admission_application SET status = ? WHERE application_id = ?");
    $stmt->bind_param("ss", $newStatus, $applicationId);
    $stmt->execute();
    $stmt->close();

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'rhedmarcus2@gmail.com';
        $mail->Password = 'jelj dmnm vljg ztvi';
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('yourgmail@gmail.com', 'Admission Office');
        $mail->addAddress($applicant['email'], $applicant['first_name']);

        if ($newStatus === 'Approved') {
            $mail->Subject = 'Congratulations! You have been accepted!';
            $mail->Body = "Dear {$applicant['first_name']},\n\n" .
                "We’re pleased to inform you that your application has been accepted.\n\n" .
                "📌 Application ID: {$applicationId}\n" .
                "🔑 Please use your Application ID to log in to the enrollment system.\n\n" .
                "🔗 Log in here: http://localhost/ENROLLMENTSYSTEM/PHP/application_login_form.php\n\n" .
                "If you encounter any issues, feel free to contact us.\n\n" .
                "Best regards,\nAdmissions Office";
        }else {
            $mail->Subject = 'Application Status: Rejected';
            $mail->Body = "Dear {$applicant['first_name']},\n\nThank you for your application. We regret to inform you that you were not accepted at this time.\n\nBest wishes,\nAdmissions Office";
        }

        $mail->send();
        header("Location: admission_applications.php?success=email_sent");
        exit;

    } catch (Exception $e) {
        header("Location: admission_applications.php?error=email_failed");
        exit;
    }

    $conn->close();
}
?>
