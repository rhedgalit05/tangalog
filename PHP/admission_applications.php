<?php
// admission_applications.php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db_connection.php'; // Include your database connection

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
  <title>Admission Applications | Admin Panel</title>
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
    .action-buttons .btn {
  min-width: 100px;
  font-weight: 600;
  font-size: 0.875rem;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 5px;
}

.action-buttons .btn i {
  font-size: 1rem;
}

.btn-view {
  border-radius: 8px;
  font-weight: 600;
}

@media (max-width: 768px) {
  .action-buttons .btn {
    width: 100%;
  }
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
    .action-buttons {
      display: flex;
      flex-wrap: wrap;
      gap: 5px;
      justify-content: center;
    }
    .action-buttons form {
      margin: 0;
    }
    .card-header h5 {
        margin-bottom: 0;
    }
    .card-body .card {
        background-color: #f1f3f5;
    }
    @media (max-width: 768px) {
      .main-content {
        margin-left: 0;
        padding: 20px 15px;
      }
      .table td, .table th {
        font-size: 0.85rem;
      }
      .action-buttons {
        flex-direction: column;
        gap: 3px;
      }
      .action-buttons .btn {
        width: 100%;
      }
    }
  </style>
</head>
<body>

  <?php include 'sidebar.php'; // Include the sidebar ?>

  <div class="main-content">
    <div class="shadow-box">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="page-title">📋 Admission Applications</h2>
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

      <?php if (empty($applications)): ?>
          <div class="alert alert-info" role="alert">
              No admission applications found.
          </div>
      <?php else: ?>
          <div class="table-responsive">
              <table class="table table-bordered table-hover">
                  <thead>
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
                                  <?php 
                                  $jsonData = '';
                                  if (!empty($app['additional_data'])) {
                                      $decoded = json_decode($app['additional_data'], true);
                                      if (json_last_error() === JSON_ERROR_NONE && $decoded !== null) {
                                          $jsonData = htmlspecialchars($app['additional_data'], ENT_QUOTES, 'UTF-8');
                                      }
                                  }
                                  ?>
                                  <button type="button" class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#detailsModal" data-json='<?= $jsonData ?>'>
                                      <i class="bi bi-file-text"></i> <span class="d-none d-md-inline">View details</span>
                                  </button>
                              </td>
                              <td>
                                  <div class="action-buttons">
                                      <?php if ($app['status'] === 'pending'): ?>
                                          <form method="POST" action="send_status_email.php" onsubmit="return confirmAction('<?= $app['first_name'] ?>', 'approve')">
                                              <input type="hidden" name="application_id" value="<?= $app['application_id'] ?>">
                                              <input type="hidden" name="status" value="Approved">
                                              <button type="submit" class="btn btn-success btn-sm">
                                                  <i class="bi bi-check-circle"></i> <span class="d-none d-md-inline">Approve</span>
                                              </button>
                                          </form>
                                          <form method="POST" action="send_status_email.php" onsubmit="return confirmAction('<?= $app['first_name'] ?>', 'reject')">
                                              <input type="hidden" name="application_id" value="<?= $app['application_id'] ?>">
                                              <input type="hidden" name="status" value="Rejected">
                                              <button type="submit" class="btn btn-danger btn-sm">
                                                  <i class="bi bi-x-circle"></i> <span class="d-none d-md-inline">Reject</span>
                                              </button>
                                          </form>
                                      <?php else: ?>
                                          <span class="text-muted">No actions</span>
                                      <?php endif; ?>
                                  </div>
                              </td>
                          </tr>
                      <?php endforeach; ?>
                  </tbody>
              </table>
          </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Details Modal -->
  <div class="modal fade" id="detailsModal" tabindex="-1" aria-labelledby="detailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="detailsModalLabel">Application Details</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div id="modalContentContainer"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    function confirmAction(name, action) {
        return confirm(`Are you sure you want to ${action} ${name}'s application?`);
    }

    function buildHtmlFromObject(data, title = null) {
        let html = '';
        if (title) {
            html += `<h5 class="mt-3 mb-2">${title}</h5>`;
        }
        html += `<div class="card mb-3"><div class="card-body">`;
        for (const key in data) {
            if (Object.prototype.hasOwnProperty.call(data, key)) {
                const value = data[key];
                const cleanKey = key.replace(/([A-Z])/g, ' $1').replace(/^./, str => str.toUpperCase());
                if (typeof value === 'object' && value !== null && !Array.isArray(value)) {
                    html += buildHtmlFromObject(value, cleanKey);
                } else if (Array.isArray(value)) {
                    html += `<div class="mb-2"><strong>${cleanKey}:</strong><ul>`;
                    value.forEach(item => {
                        html += `<li>${item}</li>`;
                    });
                    html += `</ul></div>`;
                } else {
                    html += `<div class="row mb-1">
                                <div class="col-5 col-md-4"><strong>${cleanKey}:</strong></div>
                                <div class="col-7 col-md-8">${value || 'N/A'}</div>
                            </div>`;
                }
            }
        }
        html += `</div></div>`;
        return html;
    }

    const detailsModal = document.getElementById('detailsModal');
    detailsModal.addEventListener('show.bs.modal', event => {
        const button = event.relatedTarget;
        const jsonData = button.getAttribute('data-json');
        const modalContentContainer = detailsModal.querySelector('#modalContentContainer');
        modalContentContainer.innerHTML = '';
        
        // Get the row data to show basic info even if additional_data is empty
        const row = button.closest('tr');
        const cells = row.querySelectorAll('td');
        const basicInfo = {
            applicationId: cells[0].textContent.trim(),
            name: cells[1].textContent.trim(),
            email: cells[2].textContent.trim(),
            course: cells[3].textContent.trim(),
            status: cells[4].textContent.trim(),
            submittedAt: cells[5].textContent.trim()
        };
        
        if (!jsonData || jsonData.trim() === '') {
            // Show basic information when no additional data is available
            modalContentContainer.innerHTML = `
                <div class="container-fluid">
                    <h4 class="mb-3">Application Information</h4>
                    <div class="card">
                        <div class="card-body">
                            <div class="row mb-2">
                                <div class="col-4"><strong>Application ID:</strong></div>
                                <div class="col-8">${basicInfo.applicationId}</div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-4"><strong>Full Name:</strong></div>
                                <div class="col-8">${basicInfo.name}</div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-4"><strong>Email:</strong></div>
                                <div class="col-8">${basicInfo.email}</div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-4"><strong>Course:</strong></div>
                                <div class="col-8">${basicInfo.course}</div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-4"><strong>Status:</strong></div>
                                <div class="col-8">${basicInfo.status}</div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-4"><strong>Submitted:</strong></div>
                                <div class="col-8">${basicInfo.submittedAt}</div>
                            </div>
                        </div>
                    </div>
                    <div class="alert alert-info mt-3">
                        <i class="bi bi-info-circle"></i> No additional details are available for this application.
                    </div>
                </div>
            `;
            return;
        }
        
        try {
            const data = JSON.parse(jsonData);
            if (!data || Object.keys(data).length === 0) {
                // Show basic info if parsed data is empty
                modalContentContainer.innerHTML = `
                    <div class="container-fluid">
                        <h4 class="mb-3">Application Information</h4>
                        <div class="card">
                            <div class="card-body">
                                <div class="row mb-2">
                                    <div class="col-4"><strong>Application ID:</strong></div>
                                    <div class="col-8">${basicInfo.applicationId}</div>
                                </div>
                                <div class="row mb-2">
                                    <div class="col-4"><strong>Full Name:</strong></div>
                                    <div class="col-8">${basicInfo.name}</div>
                                </div>
                                <div class="row mb-2">
                                    <div class="col-4"><strong>Email:</strong></div>
                                    <div class="col-8">${basicInfo.email}</div>
                                </div>
                                <div class="row mb-2">
                                    <div class="col-4"><strong>Course:</strong></div>
                                    <div class="col-8">${basicInfo.course}</div>
                                </div>
                                <div class="row mb-2">
                                    <div class="col-4"><strong>Status:</strong></div>
                                    <div class="col-8">${basicInfo.status}</div>
                                </div>
                                <div class="row mb-2">
                                    <div class="col-4"><strong>Submitted:</strong></div>
                                    <div class="col-8">${basicInfo.submittedAt}</div>
                                </div>
                            </div>
                        </div>
                        <div class="alert alert-info mt-3">
                            <i class="bi bi-info-circle"></i> Additional application details are not available.
                        </div>
                    </div>
                `;
                return;
            }
            
            let contentHtml = '';
            contentHtml += `<div class="container-fluid">
                <h4 class="mb-3">Personal & Contact Details</h4>
                <div class="row">
                    <div class="col-md-6">${buildHtmlFromObject({
                        suffix: data.suffix,
                        gender: data.gender,
                        civilStatus: data.civilStatus,
                        nationality: data.nationality,
                        dateOfBirth: data.dateOfBirth,
                        placeOfBirth: data.placeOfBirth,
                        religion: data.religion,
                    }, 'Personal Information')}</div>
                    <div class="col-md-6">${buildHtmlFromObject({
                        completeAddress: data.completeAddress,
                        zipCode: data.zipCode,
                        region: data.region,
                        province: data.province,
                        municipality: data.municipality,
                        barangay: data.barangay,
                        landline: data.landline,
                        phoneNumber: data.phoneNumber,
                    }, 'Contact & Address')}</div>
                </div>
                <h4 class="mb-3 mt-4">Educational Background</h4>
                ${buildHtmlFromObject({
                    primarySchool: data.primarySchool,
                    primaryYearGraduated: data.primaryYearGraduated,
                    secondarySchool: data.secondarySchool,
                    secondaryYearGraduated: data.secondaryYearGraduated,
                    strandFinished: data.strandFinished,
                    academicAchievement: data.academicAchievement,
                })}
                <h4 class="mb-3 mt-4">Family Information</h4>
                <div class="row">
                    <div class="col-md-6">
                        ${data.father ? buildHtmlFromObject(data.father, 'Father\'s Information') : ''}
                        ${data.guardian ? buildHtmlFromObject(data.guardian, 'Guardian\'s Information') : ''}
                    </div>
                    <div class="col-md-6">
                        ${data.mother ? buildHtmlFromObject(data.mother, 'Mother\'s Information') : ''}
                    </div>
                </div>
            </div>`;
            modalContentContainer.innerHTML = contentHtml;
        } catch (e) {
            modalContentContainer.innerHTML = '<div class="alert alert-danger">Error loading application details. The data may be corrupted.</div>';
            console.error("Error parsing JSON:", e);
            console.error("Data received:", jsonData);
        }
    });
  </script>
</body>
</html>