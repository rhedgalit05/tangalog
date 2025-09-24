<?php
session_start();

// Database connection
$db = new mysqli('localhost', 'root', '', 'enrollment');

if ($db->connect_error) {
    die("Connection failed: " . $db->connect_error);
}

// Sanitize input
$student_id = filter_input(INPUT_POST, 'student_id', FILTER_SANITIZE_STRING);
$surname = filter_input(INPUT_POST, 'surname', FILTER_SANITIZE_STRING);

// Prepare and execute the query - Updated to use students table
$query = "SELECT * FROM students WHERE student_id = ? AND last_name = ?";
$stmt = $db->prepare($query);

if ($stmt) {
    $stmt->bind_param("ss", $student_id, $surname);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();

        // Set session data
        $_SESSION['student_id'] = $row['student_id'];
        $_SESSION['first_name'] = htmlspecialchars($row['first_name'], ENT_QUOTES, 'UTF-8');
        $_SESSION['last_name'] = htmlspecialchars($row['last_name'], ENT_QUOTES, 'UTF-8');
        $_SESSION['course'] = $row['course'];
        $_SESSION['year_level'] = $row['year_level'];
        $_SESSION['status'] = $row['status']; // enrollment status
        
        // Check if student is enrolled in current year
        if ($row['status'] == 'enrolled') {
            // Get current section from student_enrollments
            $section_query = "SELECT s.section_name FROM student_enrollments se 
                            JOIN sections s ON se.section_id = s.id 
                            WHERE se.student_id = ? AND se.enrollment_status = 'enrolled' 
                            AND se.academic_year = '2025-2026'";
            $section_stmt = $db->prepare($section_query);
            $section_stmt->bind_param("s", $student_id);
            $section_stmt->execute();
            $section_result = $section_stmt->get_result();
            
            if ($section_result->num_rows > 0) {
                $section_row = $section_result->fetch_assoc();
                $_SESSION['section'] = $section_row['section_name'];
            } else {
                $_SESSION['section'] = 'N/A';
            }
            $section_stmt->close();
        } else {
            $_SESSION['section'] = 'N/A';
        }

        header("Location: student_dashboard.php");
        exit();
    }else {
        // Login failed - redirect back to login page with error message
        $_SESSION['login_error'] = "Invalid Student ID or Surname. Please try again.";
        header("Location: student_login.php");
        exit();
    }

    $stmt->close();
} else {
    die("Query preparation failed.");
}

$db->close();
?>



