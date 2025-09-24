<?php
// enrollment_request.php
include 'db_connection.php'; // adjust path if needed

// Handle approval/denial actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $enrollment_id = $_POST['enrollment_id'];
    $action = $_POST['action'];
    
    if ($action === 'approve') {
        // Step 1: Update enrollment_status to 'enrolled'
        $update_sql = "UPDATE student_enrollments SET enrollment_status = 'enrolled' WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("i", $enrollment_id);
        
        if ($stmt->execute()) {
            // Step 2: Get the student_id and section_name linked to this enrollment
            $student_stmt = $conn->prepare("SELECT student_id, section_id FROM student_enrollments WHERE id = ?");
            $student_stmt->bind_param("i", $enrollment_id);
            $student_stmt->execute();
            $student_result = $student_stmt->get_result();
            
            if ($student_row = $student_result->fetch_assoc()) {
                $student_id = $student_row['student_id'];
                $section_id = $student_row['section_id'];

                // Step 3: Try to update in students table (if exists)
                $update_student = $conn->prepare("UPDATE students SET status = 'enrolled' WHERE student_id = ?");
                $update_student->bind_param("s", $student_id);
                $update_student->execute();

                // Step 4: Get section_name
                $section_stmt = $conn->prepare("SELECT section_name FROM sections WHERE id = ?");
                $section_stmt->bind_param("i", $section_id);
                $section_stmt->execute();
                $section_result = $section_stmt->get_result();
                $section_name = ($section_result && $section_result->num_rows > 0) ? $section_result->fetch_assoc()['section_name'] : '';

                // Step 5: Update subject enrollments
                $update_subjects = $conn->prepare("UPDATE student_subject_enrollments SET enrollment_status = 'Enrolled' WHERE student_id = ? AND section = ?");
                $update_subjects->bind_param("ss", $student_id, $section_name);
                $update_subjects->execute();
            }

            $success_message = "Enrollment request approved successfully!";
        } else {
            $error_message = "Error approving enrollment request.";
        }
    } elseif ($action === 'deny') {
        $update_sql = "UPDATE student_enrollments SET enrollment_status = 'dropped' WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("i", $enrollment_id);
        if ($stmt->execute()) {
            $success_message = "Enrollment request denied.";
        } else {
            $error_message = "Error denying enrollment request.";
        }
    }
}

// Fetch both students and applicants
$sql = "
    SELECT 
        se.*, 
        s.first_name, 
        s.last_name, 
        s.course, 
        s.year_level, 
        sec.section_name,
        'Student' AS type
    FROM student_enrollments se
    JOIN students s ON se.student_id = s.student_id
    JOIN sections sec ON se.section_id = sec.id

    UNION ALL

    SELECT 
        se.*, 
        a.first_name, 
        a.last_name, 
        a.course, 
        a.year_level, 
        sec.section_name,
        'Applicant' AS type
    FROM student_enrollments se
    JOIN admission_application a ON se.student_id = a.application_id
    JOIN sections sec ON se.section_id = sec.id

    ORDER BY enrollment_date DESC
";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Enrollment Requests</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body { margin: 0; background-color: #f4f6f9; font-family: Arial, sans-serif; }
    .main-content { margin-left: 260px; padding: 40px 30px; min-height: 100vh; }
    .page-title { font-size: 24px; font-weight: bold; color: #1a237e; margin-bottom: 25px; }
    .table thead { background-color: #3949ab; color: white; }
    .table td, .table th { vertical-align: middle; }
    .shadow-box { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
    .applicant-row { background-color: #fff8e1 !important; } /* yellow highlight for applicants */
  </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
  <div class="shadow-box">
    <h2 class="page-title">Enrollment Requests</h2>

    <?php if (isset($success_message)): ?>
      <div class="alert alert-success alert-dismissible fade show">
        <?= $success_message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <?php if (isset($error_message)): ?>
      <div class="alert alert-danger alert-dismissible fade show">
        <?= $error_message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <?php if ($result && $result->num_rows > 0): ?>
      <div class="table-responsive">
        <table class="table table-bordered table-hover">
          <thead>
            <tr>
              <th>#</th>
              <th>Full Name</th>
              <th>Student ID</th>
              <th>Type</th>
              <th>Course</th>
              <th>Section</th>
              <th>Year Level</th>
              <th>Enrollment Date</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php $i = 1; while ($row = $result->fetch_assoc()): ?>
              <tr class="<?= $row['type'] === 'Applicant' ? 'applicant-row' : '' ?>">
                <td><?= $i++ ?></td>
                <td><?= htmlspecialchars($row['last_name'] . ', ' . $row['first_name']) ?></td>
                <td><?= htmlspecialchars($row['student_id']) ?></td>
                <td><?= htmlspecialchars($row['type']) ?></td>
                <td><?= htmlspecialchars($row['course']) ?></td>
                <td><?= htmlspecialchars($row['section_name']) ?></td>
                <td><?= htmlspecialchars($row['year_level']) ?></td>
                <td><?= htmlspecialchars($row['enrollment_date']) ?></td>
                <td>
                  <?php 
                  $status = $row['enrollment_status'] ?? 'pending';
                  $badge_class = match($status) {
                      'enrolled' => 'bg-success',
                      'dropped' => 'bg-danger', 
                      'pending' => 'bg-warning',
                      'completed' => 'bg-info',
                      default => 'bg-secondary'
                  };
                  ?>
                  <span class="badge <?= $badge_class ?>"><?= ucfirst($status) ?></span>
                </td>
                <td>
                  <?php if (($row['enrollment_status'] ?? 'pending') === 'pending'): ?>
                    <div class="btn-group" role="group">
                      <form method="POST" style="display: inline;" onsubmit="return confirm('Approve this enrollment request?')">
                        <input type="hidden" name="enrollment_id" value="<?= $row['id'] ?>">
                        <input type="hidden" name="action" value="approve">
                        <button type="submit" class="btn btn-success btn-sm">
                          <i class="bi bi-check-circle"></i> Approve
                        </button>
                      </form>
                      <form method="POST" style="display: inline;" onsubmit="return confirm('Deny this enrollment request?')">
                        <input type="hidden" name="enrollment_id" value="<?= $row['id'] ?>">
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
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="alert alert-info">No enrollment requests found.</div>
    <?php endif; ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
