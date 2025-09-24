<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db_connection.php';

$requestId = $_POST['request_id'];
$status = $_POST['action'];
$adminName = $_POST['admin_name'];
$adminComments = $_POST['admin_comments'];

// Start transaction for data consistency
$conn->begin_transaction();

try {
    // Fetch the request details
    $stmt = $conn->prepare("SELECT * FROM add_drop_requests WHERE id = ?");
    $stmt->bind_param("i", $requestId);
    $stmt->execute();
    $requestResult = $stmt->get_result();
    $request = $requestResult->fetch_assoc();

    if (!$request) {
        throw new Exception("Request not found");
    }

    $studentId = $request['student_id'];
    $subjectCode = $request['subject_code'];
    $subjectName = $request['subject_name'];
    $units = $request['units'];
    $targetSection = $request['target_section'] ?? 'A'; // Default to 'A' if null
    $requestType = strtolower($request['request_type']); // Convert to lowercase

    // ✅ If approved, update student_subject_enrollments
    if ($status === 'approved') {
        if ($requestType === 'add') {
            // Insert subject into enrollments table with all required fields
            $stmt = $conn->prepare("INSERT INTO student_subject_enrollments (student_id, subject_code, subject_name, section, units, enrollment_status, enrollment_date, academic_year, semester, created_at, updated_at) VALUES (?, ?, ?, ?, ?, 'Enrolled', NOW(), '2024-2025', '1st', NOW(), NOW())");
            $stmt->bind_param("ssssi", $studentId, $subjectCode, $subjectName, $targetSection, $units);
            if (!$stmt->execute()) {
                throw new Exception("Failed to add subject: " . $stmt->error);
            }

        } elseif ($requestType === 'drop') {
            // Remove the subject from enrollments table
            $stmt = $conn->prepare("DELETE FROM student_subject_enrollments WHERE student_id = ? AND subject_code = ?");
            $stmt->bind_param("ss", $studentId, $subjectCode);
            if (!$stmt->execute()) {
                throw new Exception("Failed to drop subject: " . $stmt->error);
            }
        }
    }

    // ✅ Update request status
    $stmt = $conn->prepare("UPDATE add_drop_requests SET status = ?, processed_date = NOW(), processed_by = ?, admin_comments = ? WHERE id = ?");
    $stmt->bind_param("sssi", $status, $adminName, $adminComments, $requestId);
    if (!$stmt->execute()) {
        throw new Exception("Failed to update request status: " . $stmt->error);
    }

    // Commit the transaction
    $conn->commit();
    
    echo "Request processed successfully.";
    header("Location: add_drop_request.php?msg=processed");
    exit();

} catch (Exception $e) {
    // Rollback on error
    $conn->rollback();
    echo "Error processing request: " . $e->getMessage();
    error_log("Add/Drop processing error: " . $e->getMessage());
    header("Location: add_drop_request.php?error=" . urlencode($e->getMessage()));
    exit();
}

?>
