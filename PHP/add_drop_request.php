<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db_connection.php';

$statusFilter = $_GET['status'] ?? 'All';

if ($statusFilter === 'All') {
  $sql = "SELECT * FROM add_drop_requests ORDER BY request_date DESC";
  $result = $conn->query($sql);
} else {
  $sql = "SELECT * FROM add_drop_requests WHERE status = ? ORDER BY request_date DESC";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("s", $statusFilter);
  $stmt->execute();
  $result = $stmt->get_result();
}

function getStatusColor($status) {
  return match(strtolower($status)) {
    'approved' => 'success',
    'rejected' => 'danger',
    'pending'  => 'warning',
    default    => 'secondary',
  };
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add/Drop Requests</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      margin: 0;
      background-color: #f8f9fa;
    }
    .main-content {
      margin-left: 260px;
      padding: 40px 30px;
    }
    .page-title {
      font-size: 24px;
      font-weight: bold;
      color: #1a237e;
      margin-bottom: 25px;
    }
    .table thead {
      background-color: #1a237e;
      color: white;
    }
    .table td, .table th {
      vertical-align: middle;
      text-align: center;
    }
    .badge {
      font-size: 0.9rem;
    }
    .btn {
      padding: 4px 10px;
    }
    .shadow-box {
      background: white;
      padding: 25px;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }
    .action-buttons form {
      display: inline-block;
      margin: 2px;
    }
  </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
  <?php if (isset($_GET['msg']) && $_GET['msg'] === 'processed'): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <i class="bi bi-check-circle"></i> Add/Drop request processed successfully!
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
  
  <?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <i class="bi bi-exclamation-triangle"></i> Error: <?= htmlspecialchars($_GET['error']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
  
  <div class="shadow-box">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2 class="page-title">📋 Add/Drop Requests</h2>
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

    <div class="table-responsive">
      <table class="table table-bordered table-hover">
        <thead>
          <tr>
            <th>Student ID</th>
            <th>Type</th>
            <th>Subject Code</th>
            <th>Subject Name</th>
            <th>Units</th>
            <th>Reason</th>
            <th>Target Section</th>
            <th>Status</th>
            <th>Request Date</th>
            <th>Action</th>
          </tr>
        </thead>

        <tbody>
          <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
              <tr>
                <td><?= htmlspecialchars($row['student_id'] ?? '') ?></td>
                <td><?= ucfirst($row['request_type'] ?? '') ?></td>
                <td><?= htmlspecialchars($row['subject_code'] ?? '') ?></td>
                <td><?= htmlspecialchars($row['subject_name'] ?? '') ?></td>
                <td><?= htmlspecialchars($row['units'] ?? '') ?></td>
                <td><?= htmlspecialchars($row['reason'] ?? '') ?></td>
                <td><?= htmlspecialchars($row['target_section'] ?? '') ?></td>
                <td>
                  <span class="badge bg-<?= getStatusColor($row['status'] ?? '') ?>">
                    <?= htmlspecialchars($row['status'] ?? '') ?>
                  </span>
                </td>
                <td><?= htmlspecialchars($row['request_date'] ?? '') ?></td>
                <td class="action-buttons">
                  <?php if (strtolower($row['status'] ?? '') === 'pending'): ?>
                    <form method="POST" action="process_add_drop.php" style="display:inline-block;">
                      <input type="hidden" name="request_id" value="<?= $row['id'] ?? '' ?>">
                      <input type="hidden" name="action" value="approved">
                      <input type="hidden" name="admin_name" value="Admin Name">
                      <input type="hidden" name="admin_comments" value="Approved by admin">
                      <button type="submit" class="btn btn-success btn-sm">Accept</button>
                    </form>
                    <form method="POST" action="process_add_drop.php" style="display:inline-block;">
                      <input type="hidden" name="request_id" value="<?= $row['id'] ?? '' ?>">
                      <input type="hidden" name="action" value="rejected">
                      <input type="hidden" name="admin_name" value="Admin Name">
                      <input type="hidden" name="admin_comments" value="Rejected by admin">
                      <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                    </form>
                  <?php else: ?>
                    <span class="text-muted">
                      <?= htmlspecialchars($row['status'] ?? '') ?> by <?= htmlspecialchars($row['processed_by'] ?? '') ?><br>
                      <small><?= isset($row['processed_date']) ? date('M d, Y h:i A', strtotime($row['processed_date'])) : '' ?></small>
                    </span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="10" class="text-center text-muted">No requests found.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
