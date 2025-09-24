<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db_connection.php';

if (!isset($_SESSION['student_id']) && !isset($_SESSION['application_id'])) {
    header("Location: student_login.php");
    exit();
}

$firstName = $_SESSION['first_name'] ?? '';
$lastName  = $_SESSION['last_name'] ?? '';

$academicYear = '2025-2026';
$semester = '1st Semester';

$isStudentLogin = isset($_SESSION['student_id']);
$effectiveId    = $isStudentLogin ? $_SESSION['student_id'] : $_SESSION['application_id'];

// Defaults
$enrollmentStatus = 'not_enrolled';
$section = 'N/A';
$course = null;
$yearLevel = null;
$student = null;

// Pull full profile if real student
if ($isStudentLogin) {
    $stmt = $conn->prepare("
        SELECT student_id, first_name, last_name, middle_name, status, course, year_level, address, contact_number, gender
        FROM students
        WHERE student_id = ?
    ");
    $stmt->bind_param("s", $effectiveId);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows) {
        $student = $res->fetch_assoc();
        $course = $student['course'] ?? null;
        $yearLevel = $student['year_level'] ?? null;
        $enrollmentStatus = strtolower($student['status'] ?? 'not_enrolled');
    }
    $stmt->close();
} else {
    // Applicant login defaults
    $enrollmentStatus = 'admission_approved';

    // Fetch data for applicant from admission_application
    $stmt = $conn->prepare("
        SELECT middle_name, course, year_level, additional_data
        FROM admission_application
        WHERE application_id = ?
        LIMIT 1
    ");
    $stmt->bind_param("s", $effectiveId);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows) {
        $row = $res->fetch_assoc();

        // Decode additional_data JSON
        $additionalData = json_decode($row['additional_data'], true);

        $student = [
            'student_id'     => $effectiveId,
            'first_name'     => $firstName,
            'last_name'      => $lastName,
            'middle_name'    => $row['middle_name'] ?? ($additionalData['middleName'] ?? ''),
            'course'         => $row['course'] ?? 'N/A',
            'year_level'     => $row['year_level'] ?? 'N/A',
            'address'        => $additionalData['completeAddress'] ?? '',
            'contact_number' => $additionalData['phoneNumber'] ?? '',
            'gender'         => $additionalData['gender'] ?? '',
        ];
    } else {
        // Fallback if nothing found
        $student = [
            'student_id'     => $effectiveId,
            'first_name'     => $firstName,
            'last_name'      => $lastName,
            'middle_name'    => '',
            'course'         => 'N/A',
            'year_level'     => 'N/A',
            'address'        => '',
            'contact_number' => '',
            'gender'         => ''
        ];
    }
    $stmt->close();
}


// Authoritative enrollment check via student_enrollments (current AY)
$enStmt = $conn->prepare("
    SELECT se.enrollment_status, s.section_name, s.course_code
    FROM student_enrollments se
    JOIN sections s ON se.section_id = s.id
    WHERE se.student_id = ? AND se.academic_year = ?
    ORDER BY se.created_at DESC
    LIMIT 1
");
$enStmt->bind_param("ss", $effectiveId, $academicYear);
$enStmt->execute();
$enRes = $enStmt->get_result();

if ($enRes->num_rows) {
    $enRow = $enRes->fetch_assoc();
    if (strtolower($enRow['enrollment_status']) === 'enrolled') {
        $enrollmentStatus = 'enrolled';
        $section = $enRow['section_name'] ?? 'N/A';
        if (empty($course)) {
            $course = $enRow['course_code'] ?? $course;
        }
    }
}
$enStmt->close();

// Gate: must be enrolled to view CoR
if ($enrollmentStatus !== 'enrolled') {
    $_SESSION['not_enrolled_message'] = "You must be enrolled to access your Certificate of Registration.";
    header("Location: student_dashboard.php");
    exit();
}

// Ensure $student array for template (handles applicant login without data)
if (!$student) {
    $student = [
        'student_id'     => $effectiveId,
        'first_name'     => $firstName,
        'last_name'      => $lastName,
        'middle_name'    => '',
        'course'         => $course ?? 'N/A',
        'year_level'     => $yearLevel ?? 'N/A',
        'address'        => '',
        'contact_number' => '',
        'gender'         => ''
    ];
}

// Use effective id downstream
$studentId = $effectiveId;

// Fetch student's enrolled subjects (schedule)
$schedStmt = $conn->prepare("
    SELECT 
        ss.subject_code,
        ss.subject_name,
        ss.units,
        sse.section,
        ss.day_of_week,
        ss.start_time,
        ss.end_time,
        ss.instructor,
        ss.room,
        sse.enrollment_status
    FROM student_subject_enrollments sse
    JOIN section_subjects ss 
        ON sse.section = ss.section AND sse.subject_code = ss.subject_code
    WHERE sse.student_id = ? AND sse.enrollment_status = 'Enrolled'
    ORDER BY ss.subject_code
");
$schedStmt->bind_param("s", $studentId);
$schedStmt->execute();
$schedResult = $schedStmt->get_result();

$totalUnits = 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Certificate of Registration</title>

  <!-- Styles -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

  <style>
    body {
      font-family: 'Segoe UI', sans-serif;
      background-color: #f0f6ff;
      color: #002b5c;
      padding: 30px;
    }

    .certificate {
      background: white;
      padding: 40px 50px;
      border-radius: 10px;
      border: 2px solid #cce0ff;
      box-shadow: 0 8px 20px rgba(0,0,0,0.08);
      max-width: 1150px;
      margin: auto;
    }

    .school-header {
      text-align: center;
      border-bottom: 3px solid #ffc107;
      padding-bottom: 10px;
      margin-bottom: 30px;
    }

    .school-header h4 {
      font-weight: 700;
      color: #00509e;
    }

    .school-header p {
      font-size: 0.95rem;
      color: #555;
    }

    .certificate-title {
      background: #00509e;
      color: white;
      text-align: center;
      font-weight: bold;
      font-size: 1.6rem;
      padding: 15px;
      border-radius: 6px;
      margin-bottom: 30px;
    }

    .info-row {
      display: flex;
      flex-wrap: wrap;
      margin-bottom: 20px;
    }

    .info-col {
      flex: 0 0 33.333%;
      padding: 5px 10px;
      font-size: 0.95rem;
    }

    .info-label {
      font-weight: 600;
      color: #004080;
    }

    .table thead {
      background-color: #004080;
      color: white;
    }

    .table tfoot td {
      background-color: #fff3cd;
      color: #333;
      font-weight: bold;
    }

    .actions {
      max-width: 1150px;
      margin: 30px auto 0;
    }

    .btn {
      font-size: 0.95rem;
      font-weight: 500;
    }
  </style>
</head>
<body>

<!-- PDF export target -->
<div id="content-to-download">
  <div class="certificate">
    <div class="school-header">
      <h4>National College of Science and Technology</h4>
      <p>123 Education Street, Dasmariñas, Cavite</p>
      <p>Contact: (046) 123-4567 | info@ncst.edu.ph</p>
    </div>

    <div class="certificate-title">CERTIFICATE OF REGISTRATION</div>

    <div class="info-row">
      <div class="info-col"><span class="info-label">Student No:</span> <?= htmlspecialchars($student['student_id']) ?></div>
      <div class="info-col"><span class="info-label">Last Name:</span> <?= htmlspecialchars($student['last_name']) ?></div>
      <div class="info-col"><span class="info-label">First Name:</span> <?= htmlspecialchars($student['first_name']) ?></div>
      <div class="info-col"><span class="info-label">Middle Name:</span> <?= htmlspecialchars($student['middle_name']) ?></div>
      <div class="info-col"><span class="info-label">Course:</span> <?= htmlspecialchars($student['course']) ?></div>
      <div class="info-col"><span class="info-label">Year Level:</span> <?= htmlspecialchars($student['year_level']) ?></div>
      <div class="info-col"><span class="info-label">Address:</span> <?= htmlspecialchars($student['address'] ?? '') ?></div>
      <div class="info-col"><span class="info-label">Contact:</span> <?= htmlspecialchars($student['contact_number'] ?? '') ?></div>
      <div class="info-col"><span class="info-label">Gender:</span> <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $student['gender'] ?? 'Not specified'))) ?></div>
      <div class="info-col"><span class="info-label">Semester:</span> 1st Semester</div>
      <div class="info-col"><span class="info-label">S.Y.:</span> 2025-2026</div>
    </div>

    <div class="table-responsive mt-4">
      <table class="table table-bordered text-center align-middle">
        <thead>
          <tr>
            <th>Code</th>
            <th>Description</th>
            <th>Units</th>
            <th>Type</th>
            <th>Days</th>
            <th>Start</th>
            <th>End</th>
            <th>Section</th>
            <th>Room</th>
            <th>Instructor</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($schedResult->num_rows > 0): ?>
            <?php while ($row = $schedResult->fetch_assoc()): ?>
              <tr>
                <td><?= htmlspecialchars($row['subject_code']) ?></td>
                <td><?= htmlspecialchars($row['subject_name']) ?></td>
                <td><?= htmlspecialchars($row['units']) ?></td>
                <td>Lecture</td>
                <td><?= htmlspecialchars($row['day_of_week'] ?: 'TBA') ?></td>

                <td><?= htmlspecialchars($row['start_time']) ?></td>
                <td><?= htmlspecialchars($row['end_time']) ?></td>
                <td><?= htmlspecialchars($row['section']) ?></td>
                <td><?= htmlspecialchars($row['room']) ?></td>
                <td><?= htmlspecialchars($row['instructor']) ?></td>
              </tr>
              <?php $totalUnits += (int)$row['units']; ?>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="10" class="text-muted">No enrolled subjects found.</td></tr>
          <?php endif; ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="2">Total Units</td>
            <td colspan="8"><?= $totalUnits ?></td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>

<!-- Action buttons -->
<div class="actions d-flex justify-content-between flex-wrap gap-3">
  <a href="student_dashboard.php" class="btn btn-outline-secondary">← Back</a>
  <button class="btn btn-outline-primary" onclick="window.print()">🖨️ Print</button>
  <button class="btn btn-outline-success" onclick="downloadPDF()">💾 Save as PDF</button>
</div>

<script>
function downloadPDF() {
    const element = document.getElementById('content-to-download');
    const opt = {
        margin: 0.5,
        filename: 'certificate_of_registration.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2 },
        jsPDF: { unit: 'in', format: 'letter', orientation: 'portrait' }
    };
    html2pdf().set(opt).from(element).save();
}
</script>

</body>
</html>
