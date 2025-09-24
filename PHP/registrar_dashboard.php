<?php
session_start();

// Check if registrar is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true || $_SESSION['admin_role'] !== 'registrar') {
    header("Location: admin_login.php");
    exit();
}

include 'db_connection.php';

$registrarName = $_SESSION['admin_fullname'] ?? 'Registrar';

// Get recent applications
$recentApplications = [];
try {
    $sql = "SELECT * FROM admission_application ORDER BY submitted_at DESC LIMIT 5";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $recentApplications[] = $row;
    }
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    echo "Error fetching recent applications: " . $e->getMessage();
}

// Get dashboard statistics
$stats = [
    'pending_applications' => 0,
    'enrolled_students' => 0,
    'active_sections' => 0
];

try {
    // Count pending applications
    $sql = "SELECT COUNT(*) as count FROM admission_application WHERE status = 'pending'";
    $result = $conn->query($sql);
    $stats['pending_applications'] = $result->fetch_assoc()['count'];

    // Count enrolled students
    $sql = "SELECT COUNT(*) as count FROM student_enrollments WHERE enrollment_status = 'enrolled'";
    $result = $conn->query($sql);
    $stats['enrolled_students'] = $result->fetch_assoc()['count'];

    // Count active sections
    $sql = "SELECT COUNT(*) as count FROM sections WHERE status = 'active'";
    $result = $conn->query($sql);
    $stats['active_sections'] = $result->fetch_assoc()['count'];
} catch (mysqli_sql_exception $e) {
    echo "Error fetching statistics: " . $e->getMessage();
}

$conn->close();

function getStatusColor($status) {
    return match($status) {
        'Approved' => 'success',
        'Rejected' => 'danger',
        'pending'  => 'warning',
        default    => 'secondary',
    };
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Registrar Dashboard - NCST</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background-color: #f8f9fa; }
    .navbar { box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    .sidebar-card { position: sticky; top: 20px; }
    .dashboard-card { transition: transform 0.2s; }
    .dashboard-card:hover { transform: translateY(-2px); }
  </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #003366;">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="#">NCST Registrar Portal</a>
    <div class="ms-auto d-flex align-items-center gap-3">
      <span class="text-white">Welcome, <?= htmlspecialchars($registrarName) ?></span>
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
          <a href="registrar_dashboard.php" class="list-group-item list-group-item-action active">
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
          <a href="registrar_add_drop.php" class="list-group-item list-group-item-action">
            <i class="bi bi-arrow-left-right"></i> Add/Drop Requests
          </a>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="col-md-9">
      <div class="dashboard-header mb-4">
        <h2>Registrar Dashboard</h2>
        <p>Manage student admissions, enrollments, and academic records.</p>
      </div>

      <!-- Dashboard Cards -->
      <div class="row mb-4">
        <div class="col-md-4">
          <div class="card text-white bg-info dashboard-card">
            <div class="card-body">
              <div class="d-flex justify-content-between">
                <div>
                  <h5>Pending Applications</h5>
                  <h3><?= $stats['pending_applications'] ?></h3>
                  <small>Awaiting review</small>
                </div>
                <i class="bi bi-person-check fs-1 opacity-75"></i>
              </div>
            </div>
            <div class="card-footer bg-transparent">
              <a href="registrar_admissions.php?status=Pending" class="text-white text-decoration-none">
                <small>View Details <i class="bi bi-arrow-right"></i></small>
              </a>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card text-white bg-success dashboard-card">
            <div class="card-body">
              <div class="d-flex justify-content-between">
                <div>
                  <h5>Enrolled Students</h5>
                  <h3><?= $stats['enrolled_students'] ?></h3>
                  <small>This semester</small>
                </div>
                <i class="bi bi-book fs-1 opacity-75"></i>
              </div>
            </div>
            <div class="card-footer bg-transparent">
              <a href="registrar_enrollments.php" class="text-white text-decoration-none">
                <small>View Details <i class="bi bi-arrow-right"></i></small>
              </a>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card text-white bg-warning dashboard-card">
            <div class="card-body">
              <div class="d-flex justify-content-between">
                <div>
                  <h5>Active Sections</h5>
                  <h3><?= $stats['active_sections'] ?></h3>
                  <small>Available for enrollment</small>
                </div>
                <i class="bi bi-collection fs-1 opacity-75"></i>
              </div>
            </div>
            <div class="card-footer bg-transparent">
              <a href="registrar_sections.php" class="text-white text-decoration-none">
                <small>View Details <i class="bi bi-arrow-right"></i></small>
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- Recent Activity -->
      <div class="card">
        <div class="card-header">
          <h5>Recent Applications</h5>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped">
              <thead>
                <tr>
                  <th>Application ID</th>
                  <th>Student Name</th>
                  <th>Course</th>
                  <th>Date Applied</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($recentApplications)): ?>
                  <tr>
                    <td colspan="6" class="text-center text-muted">No recent applications found.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($recentApplications as $app): ?>
                    <tr>
                      <td><?= htmlspecialchars($app['application_id']) ?></td>
                      <td><?= htmlspecialchars($app['first_name'] . ' ' . $app['last_name']) ?></td>
                      <td><?= htmlspecialchars($app['course']) ?></td>
                      <td><?= htmlspecialchars(date('M d, Y', strtotime($app['submitted_at']))) ?></td>
                      <td><span class="badge bg-<?= getStatusColor($app['status']) ?>"><?= ucfirst(htmlspecialchars($app['status'])) ?></span></td>
                      <td>
                        <?php if ($app['status'] === 'pending'): ?>
                          <a href="registrar_admissions.php?status=pending&highlight=<?= urlencode($app['application_id']) ?>" class="btn btn-sm btn-primary">Review</a>
                        <?php else: ?>
                          <a href="registrar_admissions.php?status=All&highlight=<?= urlencode($app['application_id']) ?>" class="btn btn-sm btn-info">View</a>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

</body>
</html>
