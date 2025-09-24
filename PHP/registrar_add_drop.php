<?php
session_start();

// Check if registrar is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true || $_SESSION['admin_role'] !== 'registrar') {
    header("Location: admin_login.php");
    exit();
}

include 'db_connection.php';

// Handle approval/denial actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $request_id = $_POST['request_id'];
    $action = $_POST['action'];
    
    if ($action === 'approve') {
        $new_status = 'approved';
        
        // Get the request details first
        $get_request_sql = "SELECT * FROM add_drop_requests WHERE id = ?";
        $stmt = $conn->prepare($get_request_sql);
        $stmt->bind_param("i", $request_id);
        $stmt->execute();
        $request_result = $stmt->get_result();
        $request = $request_result->fetch_assoc();
        $stmt->close();
        
        if ($request) {
            // Start transaction for data consistency
            $conn->begin_transaction();
            
            try {
                // Update the request status
                $update_sql = "UPDATE add_drop_requests SET status = ?, processed_date = NOW(), processed_by = ? WHERE id = ?";
                $stmt = $conn->prepare($update_sql);
                $processed_by = $_SESSION['admin_fullname'] ?? 'Registrar';
                $stmt->bind_param("ssi", $new_status, $processed_by, $request_id);
                $stmt->execute();
                $stmt->close();
                
                // Process the actual enrollment change
                if ($request['request_type'] === 'drop') {
                    // For drop requests: Remove from student_subject_enrollments (like process_add_drop.php)
                    $drop_sql = "DELETE FROM student_subject_enrollments 
                                WHERE student_id = ? AND subject_code = ?";
                    $stmt = $conn->prepare($drop_sql);
                    $stmt->bind_param("ss", $request['student_id'], $request['subject_code']);
                    $stmt->execute();
                    $affected_rows = $stmt->affected_rows;
                    $stmt->close();
                    
                    if ($affected_rows > 0) {
                        $message = "Drop request approved successfully. Student has been dropped from " . $request['subject_code'] . ".";
                        $message_type = "success";
                    } else {
                        // If no rows affected, student might not be enrolled in this subject
                        $message = "Drop request approved, but student was not currently enrolled in " . $request['subject_code'] . ".";
                        $message_type = "warning";
                    }
                    
                } elseif ($request['request_type'] === 'add') {
                    // For add requests: Create new enrollment record (like process_add_drop.php)
                    $add_sql = "INSERT INTO student_subject_enrollments 
                               (student_id, subject_code, subject_name, section, units, enrollment_status, enrollment_date, academic_year, semester, created_at, updated_at) 
                               VALUES (?, ?, ?, ?, ?, 'Enrolled', CURDATE(), '2024-2025', '1st', NOW(), NOW())";
                    $stmt = $conn->prepare($add_sql);
                    $section = $request['target_section'] ?? 'A'; // Default section if not specified
                    $stmt->bind_param("ssssi", 
                        $request['student_id'], 
                        $request['subject_code'], 
                        $request['subject_name'],
                        $section,
                        $request['units']
                    );
                    
                    if ($stmt->execute()) {
                        $message = "Add request approved successfully. Student has been enrolled in " . $request['subject_code'] . ".";
                        $message_type = "success";
                    } else {
                        $message = "Error enrolling student in subject: " . $stmt->error;
                        $message_type = "danger";
                    }
                    $stmt->close();
                }
                
                // Commit the transaction
                $conn->commit();
                
            } catch (Exception $e) {
                // Rollback on error
                $conn->rollback();
                $message = "Error processing request: " . $e->getMessage();
                $message_type = "danger";
            }
        } else {
            $message = "Request not found.";
            $message_type = "danger";
        }
        
    } elseif ($action === 'deny') {
        $new_status = 'rejected';
        
        // Just update the status for denial
        $update_sql = "UPDATE add_drop_requests SET status = ?, processed_date = NOW(), processed_by = ? WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $processed_by = $_SESSION['admin_fullname'] ?? 'Registrar';
        $stmt->bind_param("ssi", $new_status, $processed_by, $request_id);
        
        if ($stmt->execute()) {
            $message = "Add/Drop request denied successfully.";
            $message_type = "success";
        } else {
            $message = "Error updating request status.";
            $message_type = "danger";
        }
        $stmt->close();
    }
}

// Get status filter from URL parameter
$statusFilter = $_GET['status'] ?? 'All';

// Prepare and execute the SQL query based on the filter
$requests = [];
try {
    if ($statusFilter === 'All') {
        $sql = "SELECT adr.*, s.first_name, s.last_name, s.email
                FROM add_drop_requests adr
                JOIN students s ON adr.student_id = s.student_id
                ORDER BY adr.request_date DESC";
        $stmt = $conn->prepare($sql);
    } else {
        $sql = "SELECT adr.*, s.first_name, s.last_name, s.email
                FROM add_drop_requests adr
                JOIN students s ON adr.student_id = s.student_id
                WHERE adr.status = ?
                ORDER BY adr.request_date DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $statusFilter);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $requests[] = $row;
    }
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    echo "Error fetching add/drop requests: " . $e->getMessage();
}

function getStatusColor($status) {
    return match($status) {
        'approved' => 'success',
        'rejected' => 'danger',
        'pending' => 'warning',
        default => 'secondary',
    };
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Add/Drop Requests | Registrar Panel</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body { background-color: #f8f9fa; }
    .navbar { box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    .sidebar-card { position: sticky; top: 20px; }
  </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #003366;">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="registrar_dashboard.php">NCST Registrar Portal</a>
    <div class="ms-auto d-flex align-items-center gap-3">
      <span class="text-white">Welcome, <?= htmlspecialchars($_SESSION['admin_fullname'] ?? 'Registrar') ?></span>
      <a href="logout.php" class="btn btn-warning btn-sm">Logout</a>
    </div>
  </div>
</nav>

<div class="container-fluid mt-4">
  <div class="row">
    
    <!-- Sidebar -->
    <div class="col-md-3">
      <div class="card sidebar-card">
        <div class="card-header bg-primary text-white">
          <h5><i class="bi bi-person-badge"></i> Registrar Menu</h5>
        </div>
        <div class="list-group list-group-flush">
          <a href="registrar_dashboard.php" class="list-group-item list-group-item-action">
            <i class="bi bi-house"></i> Dashboard
          </a>
          <a href="registrar_admissions.php" class="list-group-item list-group-item-action">
            <i class="bi bi-person-plus"></i> Admission Applications
          </a>
          <a href="registrar_enrollments.php" class="list-group-item list-group-item-action">
            <i class="bi bi-clipboard-check"></i> Enrollment Requests
          </a>
          <a href="registrar_sections.php" class="list-group-item list-group-item-action">
            <i class="bi bi-collection"></i> Manage Sections
          </a>
          <a href="registrar_add_drop.php" class="list-group-item list-group-item-action active">
            <i class="bi bi-arrow-left-right"></i> Add/Drop Requests
          </a>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="col-md-9">
      <?php if (isset($message)): ?>
        <div class="alert alert-<?= $message_type ?> alert-dismissible fade show" role="alert">
          <?= htmlspecialchars($message) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h2>🔄 Add/Drop Requests</h2>
          <p class="text-muted">Review and process student add/drop requests</p>
        </div>
        <form method="GET" class="d-flex align-items-center gap-2">
          <label class="fw-semibold">Filter by Status:</label>
          <select name="status" onchange="this.form.submit()" class="form-select w-auto">
            <option value="All" <?= $statusFilter === 'All' ? 'selected' : '' ?>>All</option>
            <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
            <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>Approved</option>
            <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
          </select>
        </form>
      </div>

      <!-- Add/Drop Requests Table -->
      <div class="card">
        <div class="card-body">
          <?php if (empty($requests)): ?>
              <div class="alert alert-info" role="alert">
                  No add/drop requests found.
              </div>
          <?php else: ?>
              <div class="table-responsive">
                  <table class="table table-hover">
                      <thead class="table-dark">
                          <tr>
                              <th>Request ID</th>
                              <th>Student Name</th>
                              <th>Email</th>
                              <th>Request Type</th>
                              <th>Subject Code</th>
                              <th>Subject Name</th>
                              <th>Target Section</th>
                              <th>Units</th>
                              <th>Status</th>
                              <th>Request Date</th>
                              <th>Actions</th>
                          </tr>
                      </thead>
                      <tbody>
                          <?php foreach ($requests as $request): ?>
                              <tr>
                                  <td><?= htmlspecialchars($request['id']) ?></td>
                                  <td><?= htmlspecialchars($request['first_name'] . ' ' . $request['last_name']) ?></td>
                                  <td><?= htmlspecialchars($request['email']) ?></td>
                                  <td>
                                      <?php if ($request['request_type'] === 'add'): ?>
                                          <span class="badge bg-success">Add</span>
                                      <?php elseif ($request['request_type'] === 'drop'): ?>
                                          <span class="badge bg-danger">Drop</span>
                                      <?php endif; ?>
                                  </td>
                                  <td><?= htmlspecialchars($request['subject_code']) ?></td>
                                  <td><?= htmlspecialchars($request['subject_name']) ?></td>
                                  <td><?= htmlspecialchars($request['target_section'] ?? 'N/A') ?></td>
                                  <td><?= htmlspecialchars($request['units']) ?></td>
                                  <td><span class="badge bg-<?= getStatusColor($request['status']) ?>"><?= ucfirst(htmlspecialchars($request['status'])) ?></span></td>
                                  <td><?= htmlspecialchars(date('M d, Y h:i A', strtotime($request['request_date']))) ?></td>
                                  <td>
                                      <?php if ($request['status'] === 'pending'): ?>
                                          <div class="btn-group" role="group">
                                              <form method="POST" onsubmit="return confirm('Approve this add/drop request?')" style="display: inline;">
                                                  <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                                                  <input type="hidden" name="action" value="approve">
                                                  <button type="submit" class="btn btn-success btn-sm">
                                                      <i class="bi bi-check-circle"></i> Approve
                                                  </button>
                                              </form>
                                              <form method="POST" onsubmit="return confirm('Deny this add/drop request?')" style="display: inline;">
                                                  <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                                                  <input type="hidden" name="action" value="deny">
                                                  <button type="submit" class="btn btn-danger btn-sm ms-1">
                                                      <i class="bi bi-x-circle"></i> Deny
                                                  </button>
                                              </form>
                                          </div>
                                      <?php else: ?>
                                          <span class="text-muted">No actions</span>
                                      <?php endif; ?>
                                  </td>
                              </tr>
                          <?php endforeach; ?>
                      </tbody>
                  </table>
              </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
