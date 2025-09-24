<?php
session_start();
include 'db_connection.php'; // adjust this to your actual DB connection file

$login_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $app_id = trim($_POST['application_id']);
    $surname = trim($_POST['surname']);

    $stmt = $conn->prepare("SELECT * FROM admission_application WHERE application_id = ? AND last_name = ? AND status = 'approved'");
    $stmt->bind_param("ss", $app_id, $surname);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        // Valid login
        $_SESSION['app_id'] = $app_id;
        $_SESSION['surname'] = $surname;
        header("Location: student_dashboard.php");
        exit();
    } else {
        $login_error = "Invalid credentials or not yet approved.";
    }
}
?>
