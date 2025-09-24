<?php
require_once 'db_connection.php';

if (isset($_GET['id'])) {
    $enrollment_id = intval($_GET['id']);

    // Get enrollment details
    $stmt = $conn->prepare("
        SELECT se.id, se.student_id, a.first_name, a.last_name, a.course, a.year_level
        FROM student_enrollments se
        JOIN admission_application a 
            ON se.student_id = a.application_id
        WHERE se.id = ?
    ");
    $stmt->bind_param("i", $enrollment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $applicant = $result->fetch_assoc();

    if ($applicant) {
        // 1. Insert into students table
        $stmt_insert = $conn->prepare("
            INSERT INTO students (first_name, last_name, course, year_level)
            VALUES (?, ?, ?, ?)
        ");
        $stmt_insert->bind_param(
            "ssss", 
            $applicant['first_name'], 
            $applicant['last_name'], 
            $applicant['course'], 
            $applicant['year_level']
        );
        $stmt_insert->execute();

        $new_student_id = $conn->insert_id;

        // 2. Update student_enrollments with new student_id
        $stmt_update = $conn->prepare("
            UPDATE student_enrollments
            SET student_id = ?, enrollment_status = 'Enrolled'
            WHERE id = ?
        ");
        $stmt_update->bind_param("ii", $new_student_id, $enrollment_id);
        $stmt_update->execute();

        // Optional: delete from admission_application
        // $stmt_delete = $conn->prepare("DELETE FROM admission_application WHERE application_id = ?");
        // $stmt_delete->bind_param("s", $applicant['student_id']);
        // $stmt_delete->execute();
    }

    header("Location: admin_enrollments.php?status=approved");
    exit();
}
?>
