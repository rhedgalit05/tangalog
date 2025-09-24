<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once 'db_connection.php';

// Simple admin check - you can enhance this with proper admin authentication
if (!isset($_SESSION['admin_logged_in'])) {
    // For demo purposes, let's create a simple admin login
    if (isset($_POST['admin_login'])) {
        $username = $_POST['username'];
        $password = $_POST['password'];
        
        // Simple hardcoded admin credentials - replace with database check
        if ($username === 'admin' && $password === 'admin123') {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username'] = $username;
        } else {
            $login_error = "Invalid credentials";
        }
    }
    
    if (!isset($_SESSION['admin_logged_in'])) {
        // Show login form
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Admin Login - Add/Drop Management</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        </head>
        <body class="bg-light">
            <div class="container mt-5">
                <div class="row justify-content-center">
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h4 class="text-center">Admin Login</h4>
                            </div>
                            <div class="card-body">
                                <?php if (isset($login_error)): ?>
                                    <div class="alert alert-danger"><?= $login_error ?></div>
                                <?php endif; ?>
                                <form method="post">
                                    <div class="mb-3">
                                        <label for="username" class="form-label">Username:</label>
                                        <input type="text" class="form-control" id="username" name="username" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="password" class="form-label">Password:</label>
                                        <input type="password" class="form-control" id="password" name="password" required>
                                    </div>
                                    <button type="submit" name="admin_login" class="btn btn-primary w-100">Login</button>
                                </form>
                                <div class="mt-3 text-center">
                                    <small class="text-muted">Demo credentials: admin / admin123</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit();
    }
}

// Handle request approvals/rejections
$message = '';
$messageType = '';

if ($_POST && isset($_POST['action'])) {
    // Debug: Show what was posted
    error_log("POST data: " . print_r($_POST, true));
    
    $adminUsername = $_SESSION['admin_username'];
    $conn->begin_transaction();
    
    try {
        if (isset($_POST['bulk_action'])) {
            // Handle bulk actions
            $action = $_POST['action']; // 'bulk_approve' or 'bulk_reject'
            $requestIds = $_POST['request_ids'] ?? [];
            $adminComments = trim($_POST['admin_comments'] ?? '');
            
            if (empty($requestIds)) {
                throw new Exception("No requests selected for bulk action.");
            }
            
            $successCount = 0;
            $errorCount = 0;
            
            foreach ($requestIds as $requestId) {
                $requestId = (int)$requestId;
                
                // Get request details
                $getRequestStmt = $conn->prepare("SELECT * FROM add_drop_requests WHERE id = ? AND status = 'pending'");
                $getRequestStmt->bind_param("i", $requestId);
                $getRequestStmt->execute();
                $request = $getRequestStmt->get_result()->fetch_assoc();
                
                if ($request) {
                    if ($action === 'bulk_approve') {
                        // Update request status
                        $updateStmt = $conn->prepare("
                            UPDATE add_drop_requests 
                            SET status = 'approved', processed_date = NOW(), processed_by = ?, admin_comments = ?
                            WHERE id = ?
                        ");
                        $updateStmt->bind_param("ssi", $adminUsername, $adminComments, $requestId);
                        $updateStmt->execute();
                        
                        // Process the actual enrollment change
                        if ($request['request_type'] === 'add') {
                            // For add requests: Insert into student_subject_enrollments (like registrar)
                            $add_sql = "INSERT INTO student_subject_enrollments 
                                       (student_id, subject_code, subject_name, section, units, enrollment_status, enrollment_date, academic_year, semester, created_at, updated_at) 
                                       VALUES (?, ?, ?, ?, ?, 'Enrolled', CURDATE(), '2024-2025', '1st', NOW(), NOW())";
                            $stmt = $conn->prepare($add_sql);
                            $section = $request['target_section'] ?? 'A';
                            $stmt->bind_param("ssssi", 
                                $request['student_id'], 
                                $request['subject_code'], 
                                $request['subject_name'],
                                $section,
                                $request['units']
                            );
                            if (!$stmt->execute()) {
                                throw new Exception("Failed to add student {$request['student_id']} to subject {$request['subject_code']}: " . $stmt->error);
                            }
                            
                        } else if ($request['request_type'] === 'drop') {
                            // For drop requests: Remove from student_subject_enrollments (like registrar)
                            $drop_sql = "DELETE FROM student_subject_enrollments 
                                        WHERE student_id = ? AND subject_code = ?";
                            $stmt = $conn->prepare($drop_sql);
                            $stmt->bind_param("ss", $request['student_id'], $request['subject_code']);
                            if (!$stmt->execute()) {
                                throw new Exception("Failed to drop student {$request['student_id']} from subject {$request['subject_code']}: " . $stmt->error);
                            }
                        }
                        
                        // Create notification for student
                        $notificationMessage = "Your {$request['request_type']} request for {$request['subject_name']} has been approved.";
                        $notificationStmt = $conn->prepare("INSERT INTO notifications (student_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())");
                        $notificationStmt->bind_param("ss", $request['student_id'], $notificationMessage);
                        if (!$notificationStmt->execute()) {
                            // Log notification error but don't fail the transaction
                            error_log("Failed to create notification: " . $notificationStmt->error);
                        }
                        
                    } else if ($action === 'bulk_reject') {
                        // Update request status
                        $updateStmt = $conn->prepare("
                            UPDATE add_drop_requests 
                            SET status = 'rejected', processed_date = NOW(), processed_by = ?, admin_comments = ?
                            WHERE id = ?
                        ");
                        $updateStmt->bind_param("ssi", $adminUsername, $adminComments, $requestId);
                        $updateStmt->execute();
                        
                        // Create notification for student
                        $notificationMessage = "Your {$request['request_type']} request for {$request['subject_name']} has been rejected. Reason: " . ($adminComments ?: 'No reason provided');
                        $notificationStmt = $conn->prepare("INSERT INTO notifications (student_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())");
                        $notificationStmt->bind_param("ss", $request['student_id'], $notificationMessage);
                        if (!$notificationStmt->execute()) {
                            // Log notification error but don't fail the transaction
                            error_log("Failed to create notification: " . $notificationStmt->error);
                        }
                    }
                    
                    $successCount++;
                } else {
                    $errorCount++;
                }
            }
            
            $actionName = $action === 'bulk_approve' ? 'approved' : 'rejected';
            $message = "Successfully {$actionName} {$successCount} request(s).";
            if ($errorCount > 0) {
                $message .= " {$errorCount} request(s) could not be processed.";
            }
            $messageType = 'success';
            
        } else {
            // Handle single actions (existing code)
            $requestId = (int)$_POST['request_id'];
            $action = $_POST['action']; // 'approve' or 'reject'
            $adminComments = trim($_POST['admin_comments'] ?? '');
            
            // Get request details
            $getRequestStmt = $conn->prepare("SELECT * FROM add_drop_requests WHERE id = ?");
            $getRequestStmt->bind_param("i", $requestId);
            $getRequestStmt->execute();
            $request = $getRequestStmt->get_result()->fetch_assoc();
            
            if ($request) {
                if ($action === 'approve') {
                    // Update request status
                    $updateStmt = $conn->prepare("
                        UPDATE add_drop_requests 
                        SET status = 'approved', processed_date = NOW(), processed_by = ?, admin_comments = ?
                        WHERE id = ?
                    ");
                    $updateStmt->bind_param("ssi", $adminUsername, $adminComments, $requestId);
                    $updateStmt->execute();
                    
                        // Process the actual enrollment change
                        if ($request['request_type'] === 'add') {
                            // For add requests: Insert into student_subject_enrollments (like registrar)
                            $add_sql = "INSERT INTO student_subject_enrollments 
                                       (student_id, subject_code, subject_name, section, units, enrollment_status, enrollment_date, academic_year, semester, created_at, updated_at) 
                                       VALUES (?, ?, ?, ?, ?, 'Enrolled', CURDATE(), '2024-2025', '1st', NOW(), NOW())";
                            $stmt = $conn->prepare($add_sql);
                            $section = $request['target_section'] ?? 'A';
                            $stmt->bind_param("ssssi", 
                                $request['student_id'], 
                                $request['subject_code'], 
                                $request['subject_name'],
                                $section,
                                $request['units']
                            );
                            if (!$stmt->execute()) {
                                throw new Exception("Failed to add student to subject: " . $stmt->error);
                            }
                            
                        } else if ($request['request_type'] === 'drop') {
                            // For drop requests: Remove from student_subject_enrollments (like registrar)
                            $drop_sql = "DELETE FROM student_subject_enrollments 
                                        WHERE student_id = ? AND subject_code = ?";
                            $stmt = $conn->prepare($drop_sql);
                            $stmt->bind_param("ss", $request['student_id'], $request['subject_code']);
                            if (!$stmt->execute()) {
                                throw new Exception("Failed to drop student from subject: " . $stmt->error);
                            }
                        }
                    
                    // Create notification for student
                    $notificationMessage = "Your {$request['request_type']} request for {$request['subject_name']} has been approved.";
                    $notificationStmt = $conn->prepare("INSERT INTO notifications (student_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())");
                    $notificationStmt->bind_param("ss", $request['student_id'], $notificationMessage);
                    if (!$notificationStmt->execute()) {
                        // Log notification error but don't fail the transaction
                        error_log("Failed to create notification: " . $notificationStmt->error);
                    }
                    
                    $message = "Request approved and processed successfully.";
                    $messageType = 'success';
                    
                } else if ($action === 'reject') {
                    // Update request status
                    $updateStmt = $conn->prepare("
                        UPDATE add_drop_requests 
                        SET status = 'rejected', processed_date = NOW(), processed_by = ?, admin_comments = ?
                        WHERE id = ?
                    ");
                    $updateStmt->bind_param("ssi", $adminUsername, $adminComments, $requestId);
                    $updateStmt->execute();
                    
                    // Create notification for student
                    $notificationMessage = "Your {$request['request_type']} request for {$request['subject_name']} has been rejected. Reason: " . ($adminComments ?: 'No reason provided');
                    $notificationStmt = $conn->prepare("INSERT INTO notifications (student_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())");
                    $notificationStmt->bind_param("ss", $request['student_id'], $notificationMessage);
                    if (!$notificationStmt->execute()) {
                        // Log notification error but don't fail the transaction
                        error_log("Failed to create notification: " . $notificationStmt->error);
                    }
                    
                    $message = "Request rejected.";
                    $messageType = 'warning';
                }
            }
        }
        
        $conn->commit();
        
    } catch (Exception $e) {
        $conn->rollback();
        $message = "Error processing request(s): " . $e->getMessage();
        $messageType = 'danger';
    }
}

// Fetch all pending requests
$pendingStmt = $conn->prepare("
    SELECT ar.*, es.first_name, es.last_name, es.course, es.year_level 
    FROM add_drop_requests ar
    JOIN students es ON ar.student_id = es.student_id
    WHERE ar.status = 'pending'
    ORDER BY ar.request_date ASC
");
$pendingStmt->execute();
$pendingRequests = $pendingStmt->get_result();

// Fetch recent processed requests
$recentStmt = $conn->prepare("
    SELECT ar.*, es.first_name, es.last_name, es.course, es.year_level 
    FROM add_drop_requests ar
    JOIN students es ON ar.student_id = es.student_id
    WHERE ar.status IN ('approved', 'rejected')
    ORDER BY ar.processed_date DESC
    LIMIT 20
");
$recentStmt->execute();
$recentRequests = $recentStmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add/Drop Management - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        
        .navbar {
            background-color: #343a40;
        }
        
        .card {
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        .badge-pending {
            background-color: #ffc107;
            color: #000;
        }
        
        .badge-approved {
            background-color: #198754;
        }
        
        .badge-rejected {
            background-color: #dc3545;
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-dark">
    <div class="container-fluid">
        <span class="navbar-brand mb-0 h1">
            <i class="fas fa-cog me-2"></i>Add/Drop Management System
        </span>
        <div class="d-flex">
            <span class="text-light me-3">Welcome, <?= htmlspecialchars($_SESSION['admin_username']) ?></span>
            <a href="?logout=1" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<?php
// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin_add_drop.php");
    exit();
}
?>

<div class="container-fluid mt-4">
    <!-- Messages -->
    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <h2 class="text-warning"><?= $pendingRequests->num_rows ?></h2>
                    <p class="card-text">Pending Requests</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <?php
                    $approvedStmt = $conn->prepare("SELECT COUNT(*) as count FROM add_drop_requests WHERE status = 'approved'");
                    $approvedStmt->execute();
                    $approvedCount = $approvedStmt->get_result()->fetch_assoc()['count'];
                    ?>
                    <h2 class="text-success"><?= $approvedCount ?></h2>
                    <p class="card-text">Total Approved</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body">
                    <?php
                    $rejectedStmt = $conn->prepare("SELECT COUNT(*) as count FROM add_drop_requests WHERE status = 'rejected'");
                    $rejectedStmt->execute();
                    $rejectedCount = $rejectedStmt->get_result()->fetch_assoc()['count'];
                    ?>
                    <h2 class="text-danger"><?= $rejectedCount ?></h2>
                    <p class="card-text">Total Rejected</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Pending Requests -->
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4><i class="fas fa-clock me-2"></i>Pending Requests</h4>
            <?php if ($pendingRequests->num_rows > 0): ?>
                <div class="btn-group">
                    <button type="button" class="btn btn-success btn-sm" onclick="showBulkModal('bulk_approve')">
                        <i class="fas fa-check-double"></i> Bulk Approve
                    </button>
                    <button type="button" class="btn btn-danger btn-sm" onclick="showBulkModal('bulk_reject')">
                        <i class="fas fa-times-circle"></i> Bulk Reject
                    </button>
                </div>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if ($pendingRequests->num_rows > 0): ?>
                <form id="bulkForm">
                    <!-- Selection Controls -->
                    <div class="mb-3 p-3 bg-light rounded">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="selectAll">
                                    <label class="form-check-label fw-bold" for="selectAll">
                                        Select All Requests
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6 text-end">
                                <span id="selectedCount" class="badge bg-primary">0 selected</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th width="50">
                                        <input type="checkbox" id="selectAllHeader" class="form-check-input">
                                    </th>
                                    <th>Student</th>
                                    <th>Course/Year</th>
                                    <th>Request Type</th>
                                    <th>Subject</th>
                                    <th>Target Section</th>
                                    <th>Reason</th>
                                    <th>Request Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $pendingRequests->data_seek(0); // Reset pointer
                                while ($request = $pendingRequests->fetch_assoc()): 
                                ?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="form-check-input request-checkbox" 
                                                   name="request_ids[]" value="<?= $request['id'] ?>">
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($request['first_name'] . ' ' . $request['last_name']) ?></strong>
                                            <br><small class="text-muted"><?= htmlspecialchars($request['student_id']) ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($request['course'] . ' - ' . $request['year_level']) ?></td>
                                        <td>
                                            <span class="badge <?= $request['request_type'] === 'add' ? 'bg-success' : 'bg-danger' ?>">
                                                <?= ucfirst($request['request_type']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($request['subject_code']) ?></strong>
                                            <br><small><?= htmlspecialchars($request['subject_name']) ?> (<?= $request['units'] ?> units)</small>
                                        </td>
                                        <td>
                                            <?php if ($request['target_section']): ?>
                                                <span class="badge bg-info"><?= htmlspecialchars($request['target_section']) ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small><?= htmlspecialchars($request['reason'] ?: 'No reason provided') ?></small>
                                        </td>
                                        <td><?= date('M j, Y g:i A', strtotime($request['request_date'])) ?></td>
                                        <td>
                                            <button type="button" class="btn btn-success btn-sm me-1" 
                                                    onclick="showApprovalModal(<?= $request['id'] ?>, 'approve')">
                                                <i class="fas fa-check"></i> Approve
                                            </button>
                                            <button type="button" class="btn btn-danger btn-sm" 
                                                    onclick="showApprovalModal(<?= $request['id'] ?>, 'reject')">
                                                <i class="fas fa-times"></i> Reject
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </form>
            <?php else: ?>
                <div class="text-center text-muted py-4">
                    <i class="fas fa-inbox fa-3x mb-3"></i>
                    <p>No pending requests</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Processed Requests -->
    <div class="card">
        <div class="card-header">
            <h4><i class="fas fa-history me-2"></i>Recent Processed Requests</h4>
        </div>
        <div class="card-body">
            <?php if ($recentRequests->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Type</th>
                                <th>Subject</th>
                                <th>Status</th>
                                <th>Processed By</th>
                                <th>Date</th>
                                <th>Comments</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($request = $recentRequests->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($request['first_name'] . ' ' . $request['last_name']) ?>
                                        <br><small class="text-muted"><?= htmlspecialchars($request['student_id']) ?></small>
                                    </td>
                                    <td>
                                        <span class="badge <?= $request['request_type'] === 'add' ? 'bg-success' : 'bg-danger' ?>">
                                            <?= ucfirst($request['request_type']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($request['subject_code']) ?></td>
                                    <td>
                                        <span class="badge badge-<?= $request['status'] ?>">
                                            <?= ucfirst($request['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($request['processed_by']) ?></td>
                                    <td><?= date('M j, g:i A', strtotime($request['processed_date'])) ?></td>
                                    <td>
                                        <small><?= htmlspecialchars($request['admin_comments'] ?: 'No comments') ?></small>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-3">
                    <p>No processed requests yet</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Approval Modal -->
<div class="modal fade" id="approvalModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" id="approvalForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Process Request</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="request_id" id="requestId">
                    <input type="hidden" name="action" id="actionType">
                    
                    <div class="mb-3">
                        <label for="adminComments" class="form-label">Admin Comments:</label>
                        <textarea class="form-control" id="adminComments" name="admin_comments" rows="3" 
                                  placeholder="Optional comments about this decision..."></textarea>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <span id="actionDescription"></span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn" id="confirmBtn">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bulk Action Modal -->
<div class="modal fade" id="bulkActionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post" id="bulkActionForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="bulkModalTitle">Bulk Action</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" id="bulkActionType">
                    <input type="hidden" name="bulk_action" value="1">
                    <div id="bulkRequestIdsContainer"></div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <span id="bulkActionDescription">This action will be applied to all selected requests.</span>
                    </div>
                    
                    <div id="bulkRequestsList" class="mb-3">
                        <!-- Selected requests will be listed here -->
                    </div>
                    
                    <div class="mb-3">
                        <label for="bulkAdminComments" class="form-label">Admin Comments (Optional):</label>
                        <textarea class="form-control" id="bulkAdminComments" name="admin_comments" rows="3" 
                                  placeholder="Add comments that will be applied to all selected requests..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn" id="bulkConfirmBtn">Process Selected Requests</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Selection management
document.addEventListener('DOMContentLoaded', function() {
    const selectAll = document.getElementById('selectAll');
    const selectAllHeader = document.getElementById('selectAllHeader');
    const checkboxes = document.querySelectorAll('.request-checkbox');
    const selectedCount = document.getElementById('selectedCount');

    function updateSelectAll() {
        const checked = document.querySelectorAll('.request-checkbox:checked').length;
        const total = checkboxes.length;
        
        selectAll.indeterminate = checked > 0 && checked < total;
        selectAll.checked = checked === total;
        selectAllHeader.indeterminate = checked > 0 && checked < total;
        selectAllHeader.checked = checked === total;
        
        selectedCount.textContent = `${checked} selected`;
    }

    function toggleAll(checked) {
        checkboxes.forEach(checkbox => {
            checkbox.checked = checked;
        });
        updateSelectAll();
    }

    selectAll.addEventListener('change', () => toggleAll(selectAll.checked));
    selectAllHeader.addEventListener('change', () => toggleAll(selectAllHeader.checked));
    
    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateSelectAll);
    });

    updateSelectAll();
});

// Individual approval modal
function showApprovalModal(requestId, action) {
    document.getElementById('requestId').value = requestId;
    document.getElementById('actionType').value = action;
    
    const modal = document.getElementById('approvalModal');
    const title = document.getElementById('modalTitle');
    const description = document.getElementById('actionDescription');
    const confirmBtn = document.getElementById('confirmBtn');
    
    if (action === 'approve') {
        title.textContent = 'Approve Request';
        description.textContent = 'This will approve the request and automatically process the enrollment change.';
        confirmBtn.className = 'btn btn-success';
        confirmBtn.innerHTML = '<i class="fas fa-check"></i> Approve Request';
    } else {
        title.textContent = 'Reject Request';
        description.textContent = 'This will reject the request. No enrollment changes will be made.';
        confirmBtn.className = 'btn btn-danger';
        confirmBtn.innerHTML = '<i class="fas fa-times"></i> Reject Request';
    }
    
    new bootstrap.Modal(modal).show();
}

// Bulk action modal
function showBulkModal(action) {
    const checkedBoxes = document.querySelectorAll('.request-checkbox:checked');
    
    if (checkedBoxes.length === 0) {
        alert('Please select at least one request to process.');
        return;
    }

    const modal = document.getElementById('bulkActionModal');
    const title = document.getElementById('bulkModalTitle');
    const description = document.getElementById('bulkActionDescription');
    const confirmBtn = document.getElementById('bulkConfirmBtn');
    const requestsList = document.getElementById('bulkRequestsList');
    
    // Set form data
    document.getElementById('bulkActionType').value = action;
    
    // Collect request IDs and create hidden inputs
    const requestIds = Array.from(checkedBoxes).map(cb => cb.value);
    const container = document.getElementById('bulkRequestIdsContainer');
    container.innerHTML = '';
    requestIds.forEach(id => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'request_ids[]';
        input.value = id;
        container.appendChild(input);
    });
    
    // Configure modal based on action
    if (action === 'bulk_approve') {
        title.textContent = `Bulk Approve ${checkedBoxes.length} Request(s)`;
        description.textContent = `This will approve ${checkedBoxes.length} selected request(s) and automatically process the enrollment changes.`;
        confirmBtn.className = 'btn btn-success';
        confirmBtn.innerHTML = '<i class="fas fa-check-double"></i> Approve All Selected';
    } else {
        title.textContent = `Bulk Reject ${checkedBoxes.length} Request(s)`;
        description.textContent = `This will reject ${checkedBoxes.length} selected request(s). No enrollment changes will be made.`;
        confirmBtn.className = 'btn btn-danger';
        confirmBtn.innerHTML = '<i class="fas fa-times-circle"></i> Reject All Selected';
    }
    
    // Build requests list
    let listHtml = '<div class="border rounded p-3 bg-light"><h6>Selected Requests:</h6><ul class="mb-0">';
    checkedBoxes.forEach(checkbox => {
        const row = checkbox.closest('tr');
        const studentName = row.querySelector('td:nth-child(2) strong').textContent;
        const requestType = row.querySelector('.badge').textContent;
        const subjectCode = row.querySelector('td:nth-child(5) strong').textContent;
        
        listHtml += `<li>${studentName} - ${requestType} ${subjectCode}</li>`;
    });
    listHtml += '</ul></div>';
    requestsList.innerHTML = listHtml;
    
    new bootstrap.Modal(modal).show();
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
