<?php
session_start();
require_once 'db_connection.php';

if (!isset($_SESSION['student_id']) && !isset($_SESSION['application_id'])) {
    header("Location: student_login.php");
    exit();
}

// Identify who is logged in
$firstName = $_SESSION['first_name'] ?? '';
$lastName = $_SESSION['last_name'] ?? '';
$enrollmentStatus = "Not Enrolled";
$notEnrolledMessage = $_SESSION['not_enrolled_message'] ?? '';
unset($_SESSION['not_enrolled_message']); // clear message
$section = 'N/A';

// Check enrollment status for both student_id and application_id
if (isset($_SESSION['student_id'])) {
    $studentId = $_SESSION['student_id'];
    
    // Check current enrollment status from students table
    $stmt = $conn->prepare("SELECT status FROM students WHERE student_id = ?");
    $stmt->bind_param("s", $studentId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $enrollmentStatus = $row['status'];
    }
    $stmt->close();
    
    // Check if enrolled in student_enrollments table
    $enrollment_query = "SELECT se.enrollment_status, se.payment_status, s.section_name 
                         FROM student_enrollments se 
                         JOIN sections s ON se.section_id = s.id 
                         WHERE se.student_id = ? AND se.academic_year = '2025-2026'
                         ORDER BY se.created_at DESC LIMIT 1";
    $enrollment_stmt = $conn->prepare($enrollment_query);
    $enrollment_stmt->bind_param("s", $studentId);
    $enrollment_stmt->execute();
    $enrollment_result = $enrollment_stmt->get_result();
    
    if ($enrollment_result->num_rows > 0) {
        $enrollment_row = $enrollment_result->fetch_assoc();
        if ($enrollment_row['enrollment_status'] == 'enrolled') {
            if ($enrollment_row['payment_status'] == 'paid') {
                $enrollmentStatus = 'fully_enrolled';
            } else {
                $enrollmentStatus = 'pre_enrolled';
            }
            $section = $enrollment_row['section_name'];
        }
    }
    $enrollment_stmt->close();
    
} else if (isset($_SESSION['application_id'])) {
    $applicationId = $_SESSION['application_id'];
    
    // For approved applicants, check if they're enrolled in student_enrollments table
    $enrollmentStatus = "admission_approved"; // Default for application_id users
    
    // Check if enrolled in student_enrollments table using application_id
    $enrollment_query = "SELECT se.enrollment_status, se.payment_status, s.section_name 
                         FROM student_enrollments se 
                         JOIN sections s ON se.section_id = s.id 
                         WHERE se.student_id = ? AND se.academic_year = '2025-2026'
                         ORDER BY se.created_at DESC LIMIT 1";
    $enrollment_stmt = $conn->prepare($enrollment_query);
    $enrollment_stmt->bind_param("s", $applicationId);
    $enrollment_stmt->execute();
    $enrollment_result = $enrollment_stmt->get_result();
    
    if ($enrollment_result->num_rows > 0) {
        $enrollment_row = $enrollment_result->fetch_assoc();
        if ($enrollment_row['enrollment_status'] == 'enrolled') {
            if ($enrollment_row['payment_status'] == 'paid') {
                $enrollmentStatus = 'fully_enrolled';
            } else {
                $enrollmentStatus = 'pre_enrolled';
            }
            $section = $enrollment_row['section_name'];
        }
    }
    $enrollment_stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Dashboard | NCST</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root {
      --primary-blue: #1a237e;
      --light-blue: #534bae;
      --dark-blue: #000051;
      --accent-yellow: #ffab00;
      --white: #ffffff;
    }
    
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f8fafc;
      color: #333;
    }
    
    .navbar {
      background-color: var(--primary-blue);
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }
    
    .navbar-brand {
      font-weight: 600;
      letter-spacing: 0.5px;
    }
    
    .nav-link {
      font-weight: 500;
    }
    
    .user-profile {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    
    .user-avatar {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      background-color: var(--accent-yellow);
      display: flex;
      align-items: center;
      justify-content: center;
      color: var(--primary-blue);
      font-weight: bold;
    }
    
    .dashboard-header {
      background: linear-gradient(135deg, var(--primary-blue) 0%, var(--light-blue) 100%);
      color: white;
      border-radius: 8px;
      padding: 1.5rem;
      margin-bottom: 2rem;
      position: relative;
      overflow: hidden;
    }
    
    .dashboard-header::before {
      content: "";
      position: absolute;
      top: -20px;
      right: -20px;
      width: 120px;
      height: 120px;
      background-color: rgba(255, 255, 255, 0.1);
      border-radius: 50%;
    }
    
    .dashboard-header h2 {
      font-weight: 600;
      margin-bottom: 0.5rem;
    }
    
    .dashboard-card {
      background-color: var(--white);
      border-radius: 8px;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
      padding: 1.5rem;
      margin-bottom: 1.5rem;
      border-top: 3px solid var(--accent-yellow);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      height: 100%;
    }
    
    .dashboard-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
    }
    
    .card-icon {
      font-size: 2rem;
      color: var(--primary-blue);
      margin-bottom: 1rem;
    }
    
    .status-badge {
      padding: 0.35rem 0.75rem;
      border-radius: 20px;
      font-weight: 500;
      font-size: 0.85rem;
    }
    
    .status-enrolled {
      background-color: #e6f7ee;
      color: #00a854;
    }
    
    .status-pending {
      background-color: #fff7e6;
      color: #fa8c16;
    }

    .status-not-enrolled {
      background-color: #fff1f0;
      color: #f5222d;
    }

    .status-preenrolled {
      background-color: #fff7e6;
      color: #fa8c16;
    }
    
    .btn-primary-custom {
      background-color: var(--primary-blue);
      border-color: var(--primary-blue);
      color: var(--white); /* Added for better contrast */
      font-weight: 500;
    }
    
    .btn-primary-custom:hover {
      background-color: var(--dark-blue);
      border-color: var(--dark-blue);
    }

    /* Styling for disabled buttons for better visibility */
    .btn-outline-secondary:disabled {
      color: #6c757d;
      background-color: #e9ecef;
      border-color: #e9ecef;
    }
    
    .alert-custom {
      border-left: 4px solid;
    }
  </style>
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
      <a class="navbar-brand" href="#">
        <img src="../IMAGES/NCST-logo.png" alt="NCST Logo" height="30" class="d-inline-block align-top me-2">
        Student Portal
      </a>
      <div class="d-flex align-items-center">
        <div class="user-profile text-white">
          <div class="user-avatar">
            <?php echo strtoupper(substr($firstName, 0, 1)); ?>
          </div>
          <span><?php echo htmlspecialchars($firstName . ' ' . $lastName); ?></span>
        </div>
        <a href="logout.php" class="btn btn-sm btn-outline-light ms-3">
          <i class="fas fa-sign-out-alt"></i> Logout
        </a>
      </div>
    </div>
  </nav>

  <div class="container py-4">
    <div class="dashboard-header">
      <h2>Student Dashboard</h2>
      <p class="mb-0">Welcome, <?php echo htmlspecialchars($firstName); ?>!</p>
    </div>

    <?php if (isset($_SESSION['enrollment_success'])): ?>
      <div class="alert alert-success alert-custom alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i> <?php echo htmlspecialchars($_SESSION['enrollment_success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
      <?php unset($_SESSION['enrollment_success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['enrollment_error'])): ?>
      <div class="alert alert-danger alert-custom alert-dismissible fade show">
        <i class="fas fa-exclamation-triangle me-2"></i> <?php echo htmlspecialchars($_SESSION['enrollment_error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
      <?php unset($_SESSION['enrollment_error']); ?>
    <?php endif; ?>

    <?php if (!empty($notEnrolledMessage)): ?>
      <div class="alert alert-warning alert-custom">
        <i class="fas fa-exclamation-circle me-2"></i> <?php echo htmlspecialchars($notEnrolledMessage); ?>
      </div>
    <?php endif; ?>

    <div class="row g-4">
      <div class="col-md-4">
        <div class="dashboard-card">
          <div class="card-icon">
            <i class="fas fa-user-graduate"></i>
          </div>
          <h5>Enrollment Status</h5>
          <?php if (strtolower($enrollmentStatus) === 'fully_enrolled'): ?>
            <div class="status-badge status-enrolled mb-3">
              <i class="fas fa-check-circle me-1"></i> You are Fully Enrolled
            </div>
            <p class="text-muted">Congratulations! You are all set for the 2025-2026 academic year.</p>
          <?php elseif (strtolower($enrollmentStatus) === 'pre_enrolled'): ?>
            <div class="status-badge status-preenrolled mb-3">
              <i class="fas fa-hourglass-half me-1"></i> You are Pre-Enrolled
            </div>
            <p class="text-muted">Please settle your payment to become fully enrolled for the 2025-2026 academic year.</p>
            <a href="payment.php" class="btn btn-warning btn-sm">
              <i class="fas fa-credit-card me-1"></i> Settle Payment
            </a>
          <?php elseif (strtolower($enrollmentStatus) === 'admission_approved'): ?>
            <div class="status-badge status-pending mb-3">
              <i class="fas fa-user-check me-1"></i> Admission Approved
            </div>
            <p class="text-muted">Your admission is approved. Please select a section to enroll.</p>
            <a href="enrollment_router.php" class="btn btn-primary-custom btn-sm">
              <i class="fas fa-search me-1"></i> View Sections
            </a>
          <?php else: ?>
            <div class="status-badge status-not-enrolled mb-3">
              <i class="fas fa-times-circle me-1"></i> Not Enrolled
            </div>
            <p class="text-muted">Complete your enrollment for the 2025-2026 academic year.</p>
            <a href="enrollment_router.php" class="btn btn-primary-custom btn-sm">
              <i class="fas fa-search me-1"></i> View Sections
            </a>
          <?php endif; ?>
        </div>
      </div>

      <div class="col-md-4">
        <div class="dashboard-card">
          <div class="card-icon">
            <i class="fas fa-book-open"></i>
          </div>
          <h5>Subject Management</h5>
          <p class="text-muted">Add or drop subjects for the current semester.</p>
          <?php if (strtolower($enrollmentStatus) === 'fully_enrolled'): ?>
            <a href="add_drop.php" class="btn btn-primary-custom btn-sm">
              <i class="fas fa-book-open me-1"></i> Manage Subjects
            </a>
            <p class="small text-muted mt-2">Add or drop subjects as needed.</p>
          <?php elseif (strtolower($enrollmentStatus) === 'pre_enrolled'): ?>
            <button class="btn btn-sm btn-outline-secondary" disabled>
              <i class="fas fa-lock me-1"></i> Fully Enroll First
            </button>
            <p class="small text-muted mt-2">Available after full enrollment</p>
          <?php else: ?>
            <button class="btn btn-sm btn-outline-secondary" disabled>
              <i class="fas fa-lock me-1"></i> Enroll First
            </button>
            <p class="small text-muted mt-2">Available after enrollment</p>
          <?php endif; ?>
        </div>
      </div>

      <div class="col-md-4">
        <div class="dashboard-card">
          <div class="card-icon">
            <i class="fas fa-file-certificate"></i>
          </div>
          <h5>Registration Documents</h5>
          <p class="text-muted">Access your official enrollment documents.</p>
          <?php if (strtolower($enrollmentStatus) === 'fully_enrolled'): ?>
            <a href="registration_form.php" class="btn btn-primary-custom btn-sm">
              <i class="fas fa-download me-1"></i> View Documents
            </a>
            <p class="small text-muted mt-2">View and download your official documents.</p>
          <?php elseif (strtolower($enrollmentStatus) === 'pre_enrolled'): ?>
            <button class="btn btn-sm btn-outline-secondary" disabled>
              <i class="fas fa-lock me-1"></i> Not Available
            </button>
            <p class="small text-muted mt-2">Complete payment to access</p>
          <?php else: ?>
            <button class="btn btn-sm btn-outline-secondary" disabled>
              <i class="fas fa-lock me-1"></i> Not Available
            </button>
            <p class="small text-muted mt-2">Complete enrollment to access</p>
          <?php endif; ?>
        </div>
      </div>

      <div class="col-md-4">
    <div class="dashboard-card">
        <div class="card-icon">
            <i class="fas fa-receipt"></i>
        </div>
        <h5>Payment History</h5>
        <p class="text-muted">View and download your official payment receipts.</p>
        <?php if (strtolower($enrollmentStatus) === 'fully_enrolled' || strtolower($enrollmentStatus) === 'pre_enrolled'): ?>
            <a href="payment_history.php" class="btn btn-primary-custom btn-sm">
                <i class="fas fa-eye me-1"></i> View Receipts
            </a>
        <?php else: ?>
            <button class="btn btn-sm btn-outline-secondary" disabled>
                <i class="fas fa-lock me-1"></i> Not Available
            </button>
            <p class="small text-muted mt-2">Available after enrollment</p>
        <?php endif; ?>
    </div>
</div>
    </div>
  </div>

<?php include 'footer.php'?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>