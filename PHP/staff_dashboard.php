<?php
session_start();

// Check if staff is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true || $_SESSION['admin_role'] !== 'staff') {
    header("Location: admin_login.php");
    exit();
}

$staffName = $_SESSION['admin_fullname'] ?? 'Staff';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Staff Dashboard - NCST</title>
  <link rel="stylesheet" href="../CSS/admin_dashboard.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #003366;">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="#">NCST Staff Portal</a>
    <div class="ms-auto d-flex align-items-center gap-3">
      <span class="text-white">Welcome, <?= htmlspecialchars($staffName) ?></span>
      <a href="logout.php" class="btn btn-warning btn-sm">Logout</a>
    </div>
  </div>
</nav>

<div class="container-fluid mt-4">
  <div class="row">
    
    <!-- Sidebar -->
    <div class="col-md-3">
      <div class="card">
        <div class="card-header bg-success text-white">
          <h5>Staff Menu</h5>
        </div>
        <div class="list-group list-group-flush">
          <a href="staff_dashboard.php" class="list-group-item list-group-item-action active">
            <i class="bi bi-house"></i> Dashboard
          </a>
          <a href="student_dashboard.php" class="list-group-item list-group-item-action">
            <i class="bi bi-people"></i> View Students
          </a>
          <a href="notifications.php" class="list-group-item list-group-item-action">
            <i class="bi bi-bell"></i> Notifications
          </a>
          <a href="programs.php" class="list-group-item list-group-item-action">
            <i class="bi bi-book"></i> Programs
          </a>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="col-md-9">
      <div class="dashboard-header mb-4">
        <h2>Staff Dashboard</h2>
        <p>Access student information and basic system functions.</p>
      </div>

      <!-- Dashboard Cards -->
      <div class="row mb-4">
        <div class="col-md-6">
          <div class="card text-white bg-secondary">
            <div class="card-body">
              <div class="d-flex justify-content-between">
                <div>
                  <h5>Total Students</h5>
                  <h3>1,234</h3>
                </div>
                <i class="bi bi-people fs-1"></i>
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="card text-white bg-info">
            <div class="card-body">
              <div class="d-flex justify-content-between">
                <div>
                  <h5>Active Programs</h5>
                  <h3>8</h3>
                </div>
                <i class="bi bi-mortarboard fs-1"></i>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Quick Actions -->
      <div class="card">
        <div class="card-header">
          <h5>Quick Actions</h5>
        </div>
        <div class="card-body">
          <div class="row">
            <div class="col-md-4 mb-3">
              <div class="card border-primary">
                <div class="card-body text-center">
                  <i class="bi bi-search fs-1 text-primary"></i>
                  <h6 class="mt-2">Search Students</h6>
                  <a href="student_dashboard.php" class="btn btn-primary btn-sm">Go</a>
                </div>
              </div>
            </div>
            <div class="col-md-4 mb-3">
              <div class="card border-success">
                <div class="card-body text-center">
                  <i class="bi bi-list-ul fs-1 text-success"></i>
                  <h6 class="mt-2">View Programs</h6>
                  <a href="programs.php" class="btn btn-success btn-sm">Go</a>
                </div>
              </div>
            </div>
            <div class="col-md-4 mb-3">
              <div class="card border-warning">
                <div class="card-body text-center">
                  <i class="bi bi-bell fs-1 text-warning"></i>
                  <h6 class="mt-2">Notifications</h6>
                  <a href="notifications.php" class="btn btn-warning btn-sm">Go</a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Notice -->
      <div class="alert alert-info mt-4">
        <i class="bi bi-info-circle"></i>
        <strong>Staff Access:</strong> You have read-only access to student information and basic system functions. For administrative actions, please contact the registrar or administrator.
      </div>
    </div>
  </div>
</div>

</body>
</html>
