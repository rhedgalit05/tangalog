<?php
session_start();
require_once 'db_connection.php';

// Check for either a student_id or an application_id
if (!isset($_SESSION['student_id']) && !isset($_SESSION['application_id'])) {
    header("Location: student_login.php");
    exit();
}

// Determine the user's ID
$user_id = isset($_SESSION['student_id']) ? $_SESSION['student_id'] : $_SESSION['application_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['section_id'])) {
    $section_id = $_POST['section_id'];
    $academic_year = '2025-2026';
    $semester = '1st';

    try {
        $conn->begin_transaction();

        // Check if already requested or enrolled using the user_id
        $check_stmt = $conn->prepare("SELECT * FROM student_enrollments WHERE student_id = ? AND academic_year = ? AND semester = ?");
        $check_stmt->bind_param("sss", $user_id, $academic_year, $semester);
        $check_stmt->execute();
        $existing = $check_stmt->get_result();

        if ($existing->num_rows > 0) {
            throw new Exception("You have already submitted an enrollment request for this academic year.");
        }

        // Get section and unit info
        $section_stmt = $conn->prepare("
            SELECT s.*, SUM(ss.units) as total_units 
            FROM sections s 
            JOIN section_subjects ss ON s.id = ss.section_id 
            WHERE s.id = ? 
            GROUP BY s.id
        ");
        $section_stmt->bind_param("i", $section_id);
        $section_stmt->execute();
        $section_result = $section_stmt->get_result();

        if ($section_result->num_rows == 0) {
            throw new Exception("Section not found.");
        }

        $section_data = $section_result->fetch_assoc();

        // Create the enrollment request with 'pending' status using the user_id
        $enroll_stmt = $conn->prepare("
            INSERT INTO student_enrollments (student_id, section_id, academic_year, semester, enrollment_status, enrollment_date, total_units) 
            VALUES (?, ?, ?, ?, 'pending', CURDATE(), ?)
        ");
        $enroll_stmt->bind_param("sissi", $user_id, $section_id, $academic_year, $semester, $section_data['total_units']);
        $enroll_stmt->execute();
        
        // Fetch the subjects in the section
        $subject_stmt = $conn->prepare("SELECT subject_code FROM section_subjects WHERE section_id = ?");
        $subject_stmt->bind_param("i", $section_id);
        $subject_stmt->execute();
        $subject_result = $subject_stmt->get_result();

        $insert_subject_stmt = $conn->prepare("
            INSERT INTO student_subject_enrollments (student_id, subject_code, section, enrollment_status)
            VALUES (?, ?, ?, 'Pending')
        ");

        while ($subject = $subject_result->fetch_assoc()) {
            $insert_subject_stmt->bind_param("sss", $user_id, $subject['subject_code'], $section_data['section_name']);
            $insert_subject_stmt->execute();
        }
        
        $conn->commit();

        $_SESSION['enrollment_success'] = "Enrollment request for Section " . $section_data['section_name'] . " submitted. Please wait for admin approval.";
        header("Location: student_dashboard.php");
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['enrollment_error'] = $e->getMessage();
        header("Location: enrollment_router.php");
        exit();
    }
} else {
    header("Location: enrollment_router.php");
    exit();
}
?>