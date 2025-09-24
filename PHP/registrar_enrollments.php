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
    $enrollment_id = $_POST['enrollment_id'];
    $action = $_POST['action'];
    
    if ($action === 'approve') {
        $new_status = 'enrolled';
    } elseif ($action === 'deny') {
        $new_status = 'dropped';
    }
    
    if (isset($new_status)) {
        $update_sql = "UPDATE student_enrollments SET enrollment_status = ? WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("si", $new_status, $enrollment_id);
        
        if ($stmt->execute()) {
            $message = "Enrollment request " . ($action === 'approve' ? 'approved' : 'denied') . " successfully.";
            $message_type = "success";
        } else {
            $message = "Error updating enrollment status.";
            $message_type = "danger";
        }
        $stmt->close();
    }
}

// Get status filter from URL parameter
$statusFilter = $_GET['status'] ?? 'All';

// Prepare and execute the SQL query based on the filter
$enrollments = [];
try {
    if ($statusFilter === 'All') {
        $sql = "SELECT se.*, s.first_name, s.last_name, s.email, sec.section_name, sec.course_code, sec.year_level
                FROM student_enrollments se
                JOIN students s ON se.student_id = s.student_id
                JOIN sections sec ON se.section_id = sec.id
                ORDER BY se.enrollment_date DESC";
        $stmt = $conn->prepare($sql);
    } else {
        $sql = "SELECT se.*, s.first_name, s.last_name, s.email, sec.section_name, sec.course_code, sec.year_level
                FROM student_enrollments se
                JOIN students s ON se.student_id = s.student_id
                JOIN sections sec ON se.section_id = sec.id
                WHERE se.enrollment_status = ?
                ORDER BY se.enrollment_date DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $statusFilter);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $enrollments[] = $row;
    }
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    echo "Error fetching enrollments: " . $e->getMessage();
}

function getStatusColor($status) {
    return match($status) {
        'enrolled' => 'success',
        'dropped' => 'danger',
        'pending' => 'warning',
        'completed' => 'info',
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
  <title>Enrollment Requests | Registrar Panel</title>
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
          <a href="registrar_enrollments.php" class="list-group-item list-group-item-action active">
            <i class="bi bi-clipboard-check"></i> Enrollment Requests
          </a>
          <a href="registrar_sections.php" class="list-group-item list-group-item-action">
            <i class="bi bi-collection"></i> Manage Sections
          </a>
          <a href="registrar_add_drop.php" class="list-group-item list-group-item-action">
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
          <h2>📋 Enrollment Requests</h2>
          <p class="text-muted">Review and process student enrollment requests</p>
        </div>
        <form method="GET" class="d-flex align-items-center gap-2">
          <label class="fw-semibold">Filter by Status:</label>
          <select name="status" onchange="this.form.submit()" class="form-select w-auto">
            <option value="All" <?= $statusFilter === 'All' ? 'selected' : '' ?>>All</option>
            <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
            <option value="enrolled" <?= $statusFilter === 'enrolled' ? 'selected' : '' ?>>Enrolled</option>
            <option value="dropped" <?= $statusFilter === 'dropped' ? 'selected' : '' ?>>Dropped</option>
            <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Completed</option>
          </select>
        </form>
      </div>

      <!-- Enrollments Table -->
      <div class="card">
        <div class="card-body">
          <?php if (empty($enrollments)): ?>
              <div class="alert alert-info" role="alert">
                  No enrollment requests found.
              </div>
          <?php else: ?>
              <div class="table-responsive">
                  <table class="table table-hover">
                      <thead class="table-dark">
                          <tr>
                              <th>Enrollment ID</th>
                              <th>Student Name</th>
                              <th>Email</th>
                              <th>Course Code</th>
                              <th>Section</th>
                              <th>Year Level</th>
                              <th>Status</th>
                              <th>Enrollment Date</th>
                              <th>Actions</th>
                          </tr>
                      </thead>
                      <tbody>
                          <?php foreach ($enrollments as $enrollment): ?>
                              <tr>
                                  <td><?= htmlspecialchars($enrollment['id']) ?></td>
                                  <td><?= htmlspecialchars($enrollment['first_name'] . ' ' . $enrollment['last_name']) ?></td>
                                  <td><?= htmlspecialchars($enrollment['email']) ?></td>
                                  <td><?= htmlspecialchars($enrollment['course_code']) ?></td>
                                  <td><?= htmlspecialchars($enrollment['section_name']) ?></td>
                                  <td><?= htmlspecialchars($enrollment['year_level']) ?></td>
                                  <td><span class="badge bg-<?= getStatusColor($enrollment['enrollment_status']) ?>"><?= ucfirst(htmlspecialchars($enrollment['enrollment_status'])) ?></span></td>
                                  <td><?= htmlspecialchars(date('M d, Y h:i A', strtotime($enrollment['enrollment_date']))) ?></td>
                                  <td>
                                      <?php if ($enrollment['enrollment_status'] === 'pending'): ?>
                                          <div class="btn-group" role="group">
                                              <form method="POST" onsubmit="return confirm('Approve this enrollment request?')" style="display: inline;">
                                                  <input type="hidden" name="enrollment_id" value="<?= $enrollment['id'] ?>">
                                                  <input type="hidden" name="action" value="approve">
                                                  <button type="submit" class="btn btn-success btn-sm">
                                                      <i class="bi bi-check-circle"></i> Approve
                                                  </button>
                                              </form>
                                              <form method="POST" onsubmit="return confirm('Deny this enrollment request?')" style="display: inline;">
                                                  <input type="hidden" name="enrollment_id" value="<?= $enrollment['id'] ?>">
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
