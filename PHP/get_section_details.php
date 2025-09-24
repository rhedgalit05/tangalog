<?php
header('Content-Type: application/json');
require_once 'db_connection.php';

if (!isset($_GET['section_id']) || !is_numeric($_GET['section_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid section ID']);
    exit;
}

$section_id = (int)$_GET['section_id'];

try {
    // Get section details
    $section_query = "
        SELECT s.*, c.course_name, 
               COALESCE(enrolled.student_count, 0) as current_enrollment
        FROM sections s 
        JOIN courses c ON s.course_code = c.course_code 
        LEFT JOIN (
            SELECT section_id, COUNT(DISTINCT student_id) as student_count 
            FROM student_subject_enrollments sse
            JOIN section_subjects ss ON sse.subject_code = ss.subject_code 
            WHERE sse.enrollment_status = 'Enrolled'
            GROUP BY section_id
        ) enrolled ON s.id = enrolled.section_id
        WHERE s.id = ?
    ";
    
    $section_stmt = $conn->prepare($section_query);
    $section_stmt->bind_param("i", $section_id);
    $section_stmt->execute();
    $section_result = $section_stmt->get_result();
    $section = $section_result->fetch_assoc();
    
    if (!$section) {
        echo json_encode(['success' => false, 'message' => 'Section not found']);
        exit;
    }
    
    // Get section subjects
    $subjects_query = "
        SELECT ss.*, s.subject_name as full_subject_name
        FROM section_subjects ss
        LEFT JOIN subjects s ON ss.subject_code = s.subject_code
        WHERE ss.section_id = ?
        ORDER BY ss.subject_code
    ";
    
    $subjects_stmt = $conn->prepare($subjects_query);
    $subjects_stmt->bind_param("i", $section_id);
    $subjects_stmt->execute();
    $subjects_result = $subjects_stmt->get_result();
    $subjects = [];
    while ($subject = $subjects_result->fetch_assoc()) {
        $subjects[] = $subject;
    }
    
    // Get enrolled students
    $students_query = "
        SELECT DISTINCT st.student_id, st.first_name, st.last_name, st.course, st.year_level
        FROM students st
        JOIN student_subject_enrollments sse ON st.student_id = sse.student_id
        JOIN section_subjects ss ON sse.subject_code = ss.subject_code
        WHERE ss.section_id = ? AND sse.enrollment_status = 'Enrolled'
        ORDER BY st.last_name, st.first_name
    ";
    
    $students_stmt = $conn->prepare($students_query);
    $students_stmt->bind_param("i", $section_id);
    $students_stmt->execute();
    $students_result = $students_stmt->get_result();
    $students = [];
    while ($student = $students_result->fetch_assoc()) {
        $students[] = $student;
    }
    
    // Return the data
    echo json_encode([
        'success' => true,
        'section' => $section,
        'subjects' => $subjects,
        'students' => $students
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
