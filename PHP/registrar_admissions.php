<?php
session_start();

// Check if registrar is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true || $_SESSION['admin_role'] !== 'registrar') {
    header("Location: admin_login.php");
    exit();
}

include 'db_connection.php';

// Get status filter from URL parameter, default to 'All'
$statusFilter = $_GET['status'] ?? 'All';

// Prepare and execute the SQL query based on the filter
$applications = [];
try {
    if ($statusFilter === 'All') {
        $sql = "SELECT * FROM admission_application ORDER BY submitted_at DESC";
        $stmt = $conn->prepare($sql);
    } else {
        $sql = "SELECT * FROM admission_application WHERE status = ? ORDER BY submitted_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $statusFilter);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $applications[] = $row;
    }
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    echo "Error fetching applications: " . $e->getMessage();
}
$conn->close();

function getStatusColor($status) {
    return match($status) {
        'Approved' => 'success',
        'Rejected' => 'danger',
        'Pending'  => 'warning',
        default    => 'secondary',
    };
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admission Applications | Registrar Panel</title>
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
          <a href="registrar_admissions.php" class="list-group-item list-group-item-action active">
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
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <h2>📋 Admission Applications</h2>
          <p class="text-muted">Review and process student admission applications</p>
        </div>
        <form method="GET" class="d-flex align-items-center gap-2">
          <label class="fw-semibold">Filter by Status:</label>
          <select name="status" onchange="this.form.submit()" class="form-select w-auto">
            <option value="All" <?= $statusFilter === 'All' ? 'selected' : '' ?>>All</option>
            <option value="Pending" <?= $statusFilter === 'Pending' ? 'selected' : '' ?>>Pending</option>
            <option value="Approved" <?= $statusFilter === 'Approved' ? 'selected' : '' ?>>Approved</option>
            <option value="Rejected" <?= $statusFilter === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
          </select>
        </form>
      </div>

      <!-- Applications Table -->
      <div class="card">
        <div class="card-body">
          <?php if (empty($applications)): ?>
              <div class="alert alert-info" role="alert">
                  No admission applications found.
              </div>
          <?php else: ?>
              <div class="table-responsive">
                  <table class="table table-hover">
                      <thead class="table-dark">
                          <tr>
                              <th>Application ID</th>
                              <th>Name</th>
                              <th>Email</th>
                              <th>Course</th>
                              <th>Status</th>
                              <th>Submitted At</th>
                              <th>Details</th>
                              <th>Actions</th>
                          </tr>
                      </thead>
                      <tbody>
                          <?php foreach ($applications as $app): ?>
                              <tr>
                                  <td><?= htmlspecialchars($app['application_id']) ?></td>
                                  <td><?= htmlspecialchars($app['first_name'] . ' ' . $app['last_name']) ?></td>
                                  <td><?= htmlspecialchars($app['email']) ?></td>
                                  <td><?= htmlspecialchars($app['course']) ?></td>
                                  <td><span class="badge bg-<?= getStatusColor($app['status']) ?>"><?= htmlspecialchars($app['status']) ?></span></td>
                                  <td><?= htmlspecialchars(date('M d, Y h:i A', strtotime($app['submitted_at']))) ?></td>
                                  <td>
                                      <button type="button" class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#detailsModal" onclick="showApplicationDetails('<?= htmlspecialchars($app['application_id']) ?>')">
                                          <i class="bi bi-file-text"></i> View
                                      </button>
                                  </td>
                                  <td>
                                      <?php if ($app['status'] === 'pending'): ?>
                                          <div class="btn-group" role="group">
                                              <form method="POST" action="send_status_email.php" onsubmit="return confirm('Approve this application?')" style="display: inline;">
                                                  <input type="hidden" name="application_id" value="<?= $app['application_id'] ?>">
                                                  <input type="hidden" name="status" value="Approved">
                                                  <button type="submit" class="btn btn-success btn-sm">
                                                      <i class="bi bi-check-circle"></i> Approve
                                                  </button>
                                              </form>
                                              <form method="POST" action="send_status_email.php" onsubmit="return confirm('Reject this application?')" style="display: inline;">
                                                  <input type="hidden" name="application_id" value="<?= $app['application_id'] ?>">
                                                  <input type="hidden" name="status" value="Rejected">
                                                  <button type="submit" class="btn btn-danger btn-sm ms-1">
                                                      <i class="bi bi-x-circle"></i> Reject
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

<!-- Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Application Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="modalContentContainer">
          <div class="text-center">
            <div class="spinner-border" role="status">
              <span class="visually-hidden">Loading...</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function showApplicationDetails(appId) {
    // Find the application data from the PHP array
    const applications = <?= json_encode($applications) ?>;
    const app = applications.find(a => a.application_id === appId);
    
    if (app) {
        let additionalData = {};
        try {
            if (app.additional_data) {
                additionalData = JSON.parse(app.additional_data);
            }
        } catch (e) {
            console.log('Error parsing additional data:', e);
        }
        
        document.getElementById('modalContentContainer').innerHTML = `
            <div class="row">
                <div class="col-md-6">
                    <h5>Personal Information</h5>
                    <table class="table table-sm">
                        <tr><th>Application ID:</th><td>${app.application_id}</td></tr>
                        <tr><th>Full Name:</th><td>${app.first_name} ${app.middle_name || ''} ${app.last_name}</td></tr>
                        <tr><th>Email:</th><td>${app.email}</td></tr>
                        <tr><th>Course:</th><td>${app.course}</td></tr>
                        <tr><th>Student Type:</th><td>${app.type_of_student}</td></tr>
                        <tr><th>Status:</th><td><span class="badge bg-${getStatusColorJS(app.status)}">${app.status}</span></td></tr>
                        <tr><th>Submitted:</th><td>${new Date(app.submitted_at).toLocaleString()}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <h5>Additional Information</h5>
                    <div class="additional-data">
                        ${formatAdditionalData(additionalData)}
                    </div>
                </div>
            </div>
        `;
    } else {
        document.getElementById('modalContentContainer').innerHTML = `
            <div class="alert alert-warning">
                Application details not found for ID: ${appId}
            </div>
        `;
    }
}

function getStatusColorJS(status) {
    switch(status.toLowerCase()) {
        case 'approved': return 'success';
        case 'rejected': return 'danger';
        case 'pending': return 'warning';
        default: return 'secondary';
    }
}

function formatAdditionalData(data) {
    if (!data || Object.keys(data).length === 0) {
        return '<p class="text-muted">No additional information available.</p>';
    }
    
    let html = '<table class="table table-sm">';
    for (const [key, value] of Object.entries(data)) {
        if (value && value.toString().trim() !== '') {
            const formattedKey = key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
            html += `<tr><th>${formattedKey}:</th><td>${value}</td></tr>`;
        }
    }
    html += '</table>';
    return html;
}

// Highlight specific application if coming from dashboard
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const highlightId = urlParams.get('highlight');
    if (highlightId) {
        const rows = document.querySelectorAll('tbody tr');
        rows.forEach(row => {
            const firstCell = row.querySelector('td');
            if (firstCell && firstCell.textContent.trim() === highlightId) {
                row.style.backgroundColor = '#fff3cd';
                row.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    }
});
</script>

</body>
</html>
