<?php
session_start();

// Check if registrar is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true || $_SESSION['admin_role'] !== 'registrar') {
    header("Location: admin_login.php");
    exit();
}

include 'db_connection.php';

// Handle section creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_section'])) {
    $section_name = trim($_POST['section_name']);
    $course_code = trim($_POST['course_code']);
    $year_level = trim($_POST['year_level']);
    $semester = trim($_POST['semester']);
    $academic_year = trim($_POST['academic_year']);
    $room = trim($_POST['room']);
    $max_capacity = (int)$_POST['max_capacity'];
    
    if (!empty($section_name) && !empty($course_code) && !empty($year_level)) {
        $insert_sql = "INSERT INTO sections (section_name, course_code, year_level, semester, academic_year, room, max_capacity) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insert_sql);
        $stmt->bind_param("ssssssi", $section_name, $course_code, $year_level, $semester, $academic_year, $room, $max_capacity);
        
        if ($stmt->execute()) {
            $message = "Section created successfully.";
            $message_type = "success";
        } else {
            $message = "Error creating section: " . $stmt->error;
            $message_type = "danger";
        }
        $stmt->close();
    } else {
        $message = "Please fill in all required fields.";
        $message_type = "warning";
    }
}

// Handle section deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_section'])) {
    $section_id = (int)$_POST['section_id'];
    
    $delete_sql = "DELETE FROM sections WHERE id = ?";
    $stmt = $conn->prepare($delete_sql);
    $stmt->bind_param("i", $section_id);
    
    if ($stmt->execute()) {
        $message = "Section deleted successfully.";
        $message_type = "success";
    } else {
        $message = "Error deleting section: " . $stmt->error;
        $message_type = "danger";
    }
    $stmt->close();
}

// Get all sections with enrollment count
$sections = [];
try {
    $sql = "SELECT s.*, COUNT(se.id) as enrolled_count 
            FROM sections s 
            LEFT JOIN student_enrollments se ON s.id = se.section_id AND se.enrollment_status = 'enrolled'
            GROUP BY s.id 
            ORDER BY s.course_code, s.section_name";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $sections[] = $row;
    }
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    echo "Error fetching sections: " . $e->getMessage();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Sections | Registrar Panel</title>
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
          <a href="registrar_sections.php" class="list-group-item list-group-item-action active">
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
          <h2>📚 Manage Sections</h2>
          <p class="text-muted">Create and manage course sections</p>
        </div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createSectionModal">
          <i class="bi bi-plus-circle"></i> Create New Section
        </button>
      </div>

      <!-- Sections Table -->
      <div class="card">
        <div class="card-body">
          <?php if (empty($sections)): ?>
              <div class="alert alert-info" role="alert">
                  No sections found. Create your first section using the button above.
              </div>
          <?php else: ?>
              <div class="table-responsive">
                  <table class="table table-hover">
                      <thead class="table-dark">
                          <tr>
                              <th>Section ID</th>
                              <th>Section Name</th>
                              <th>Course Code</th>
                              <th>Year Level</th>
                              <th>Semester</th>
                              <th>Academic Year</th>
                              <th>Room</th>
                              <th>Capacity</th>
                              <th>Enrolled</th>
                              <th>Actions</th>
                          </tr>
                      </thead>
                      <tbody>
                          <?php foreach ($sections as $section): ?>
                              <tr>
                                  <td><?= htmlspecialchars($section['id']) ?></td>
                                  <td><?= htmlspecialchars($section['section_name']) ?></td>
                                  <td><?= htmlspecialchars($section['course_code']) ?></td>
                                  <td><?= htmlspecialchars($section['year_level']) ?></td>
                                  <td><?= htmlspecialchars($section['semester'] ?? '1st') ?></td>
                                  <td><?= htmlspecialchars($section['academic_year'] ?? 'TBA') ?></td>
                                  <td><?= htmlspecialchars($section['room'] ?? 'TBA') ?></td>
                                  <td><?= htmlspecialchars($section['max_capacity'] ?? 'N/A') ?></td>
                                  <td>
                                      <span class="badge bg-info"><?= $section['enrolled_count'] ?></span>
                                  </td>
                                  <td>
                                      <form method="POST" onsubmit="return confirm('Delete this section? This action cannot be undone.')" style="display: inline;">
                                          <input type="hidden" name="section_id" value="<?= $section['id'] ?>">
                                          <input type="hidden" name="delete_section" value="1">
                                          <button type="submit" class="btn btn-danger btn-sm">
                                              <i class="bi bi-trash"></i> Delete
                                          </button>
                                      </form>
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

<!-- Create Section Modal -->
<div class="modal fade" id="createSectionModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Create New Section</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <div class="modal-body">
          <div class="mb-3">
            <label for="section_name" class="form-label">Section Name *</label>
            <input type="text" class="form-control" id="section_name" name="section_name" placeholder="e.g., A, B, C, 1A, 2B" required>
          </div>
          <div class="mb-3">
            <label for="course_code" class="form-label">Course Code *</label>
            <select class="form-control" id="course_code" name="course_code" required>
              <option value="">Select Course</option>
              <option value="BSIT">BSIT - Bachelor of Science in Information Technology</option>
              <option value="BSCS">BSCS - Bachelor of Science in Computer Science</option>
              <option value="BSN">BSN - Bachelor of Science in Nursing</option>
              <option value="BSBA">BSBA - Bachelor of Science in Business Administration</option>
              <option value="BEED">BEED - Bachelor of Elementary Education</option>
              <option value="BSED">BSED - Bachelor of Secondary Education</option>
            </select>
          </div>
          <div class="mb-3">
            <label for="year_level" class="form-label">Year Level *</label>
            <select class="form-control" id="year_level" name="year_level" required>
              <option value="">Select Year Level</option>
              <option value="1st">1st Year</option>
              <option value="2nd">2nd Year</option>
              <option value="3rd">3rd Year</option>
              <option value="4th">4th Year</option>
              <option value="5th">5th Year</option>
            </select>
          </div>
          <div class="mb-3">
            <label for="semester" class="form-label">Semester *</label>
            <select class="form-control" id="semester" name="semester" required>
              <option value="1st">1st Semester</option>
              <option value="2nd">2nd Semester</option>
              <option value="summer">Summer</option>
            </select>
          </div>
          <div class="mb-3">
            <label for="academic_year" class="form-label">Academic Year *</label>
            <input type="text" class="form-control" id="academic_year" name="academic_year" placeholder="e.g., 2024-2025" value="2024-2025" required>
          </div>
          <div class="mb-3">
            <label for="room" class="form-label">Room</label>
            <input type="text" class="form-control" id="room" name="room" placeholder="e.g., Room 101, Lab A">
          </div>
          <div class="mb-3">
            <label for="max_capacity" class="form-label">Maximum Capacity</label>
            <input type="number" class="form-control" id="max_capacity" name="max_capacity" min="1" value="50">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="create_section" class="btn btn-primary">Create Section</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
