<?php
session_start();
require_once 'db_connection.php';

header('Content-Type: application/json');

if (!isset($_GET['subject_id']) || !is_numeric($_GET['subject_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid subject ID']);
    exit;
}

$subject_id = (int)$_GET['subject_id'];

try {
    // Get subject details
    $subject_stmt = $conn->prepare("
        SELECT s.*, c.course_name 
        FROM subjects s 
        JOIN courses c ON s.course_code = c.course_code 
        WHERE s.id = ?
    ");
    $subject_stmt->bind_param("i", $subject_id);
    $subject_stmt->execute();
    $subject_result = $subject_stmt->get_result();
    
    if ($subject_result->num_rows == 0) {
        echo json_encode(['success' => false, 'message' => 'Subject not found']);
        exit;
    }
    
    $subject = $subject_result->fetch_assoc();
    
    // Get all courses for dropdown
    $courses_query = "SELECT course_code, course_name FROM courses WHERE status = 'active' ORDER BY course_name";
    $courses_result = $conn->query($courses_query);
    $courses = [];
    while ($course = $courses_result->fetch_assoc()) {
        $courses[] = $course;
    }
    
    // Get all subjects for prerequisite dropdown (excluding current subject)
    $prerequisites_query = "SELECT subject_code, subject_name FROM subjects WHERE status = 'active' AND id != ? ORDER BY subject_code";
    $prerequisites_stmt = $conn->prepare($prerequisites_query);
    $prerequisites_stmt->bind_param("i", $subject_id);
    $prerequisites_stmt->execute();
    $prerequisites_result = $prerequisites_stmt->get_result();
    $prerequisites = [];
    while ($prereq = $prerequisites_result->fetch_assoc()) {
        $prerequisites[] = $prereq;
    }
    
    echo json_encode([
        'success' => true,
        'subject' => $subject,
        'courses' => $courses,
        'prerequisites' => $prerequisites
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
