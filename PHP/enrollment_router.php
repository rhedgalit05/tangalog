<?php
session_start();
require_once 'db_connection.php';

if (!isset($_SESSION['student_id']) && !isset($_SESSION['application_id'])) {
    header("Location: student_login.php");
    exit();
}

$course = "";
$yearLevel = "";

// Determine whether logged in as student or applicant
if (isset($_SESSION['student_id'])) {
    $studentId = $_SESSION['student_id'];
    $stmt = $conn->prepare("SELECT course, year_level FROM students WHERE student_id = ?");
    $stmt->bind_param("s", $studentId);
} else {
    $applicationId = $_SESSION['application_id'];
    $stmt = $conn->prepare("SELECT course, year_level FROM admission_application WHERE application_id = ?");
    $stmt->bind_param("s", $applicationId);
}

$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $course = $row['course'];
    $yearLevel = $row['year_level'];
} else {
    die("Course information not found.");
}

// Fetch sections and subjects including capacity and current enrollment
$sectionsStmt = $conn->prepare("
    SELECT DISTINCT 
        s.id AS section_id, 
        s.section_name, 
        s.course_code, 
        s.year_level,
        s.max_capacity,
        s.current_enrollment,
        ss.subject_code, 
        ss.subject_name, 
        ss.day_of_week, 
        ss.start_time, 
        ss.end_time, 
        ss.room, 
        ss.instructor, 
        ss.units
    FROM sections s
    JOIN section_subjects ss ON s.id = ss.section_id
    WHERE s.course_code = ? AND s.year_level = ? AND s.status = 'active'
    ORDER BY s.section_name, ss.day_of_week, ss.start_time
");
$sectionsStmt->bind_param("ss", $course, $yearLevel);
$sectionsStmt->execute();
$sectionsResult = $sectionsStmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Available Sections</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-5">
    <h2 class="mb-4">Available Sections for <?php echo htmlspecialchars($course . " - Year " . $yearLevel); ?></h2>

    <?php if ($sectionsResult->num_rows > 0): ?>
        <?php
        // Group data by section name
        $groupedSections = [];
        while ($row = $sectionsResult->fetch_assoc()) {
            $groupedSections[$row['section_name']][] = $row;
        }
        ?>

        <?php foreach ($groupedSections as $sectionName => $subjects): ?>
            <?php 
                $capacity = $subjects[0]['max_capacity'];
                $enrolled = $subjects[0]['current_enrollment'];
                $isFull = $enrolled >= $capacity;
            ?>
            <div class="card mb-4">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><?php echo htmlspecialchars($sectionName); ?></h5>
                    <span class="badge bg-light text-dark">
                        Capacity: <?php echo $enrolled . ' / ' . $capacity; ?>
                    </span>
                </div>
                <div class="card-body p-0">
                    <table class="table table-bordered mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Subject Code</th>
                                <th>Subject Name</th>
                                <th>Units</th>
                                <th>Day</th>
                                <th>Time</th>
                                <th>Room</th>
                                <th>Instructor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subjects as $subject): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($subject['subject_code']); ?></td>
                                    <td><?php echo htmlspecialchars($subject['subject_name']); ?></td>
                                    <td><?php echo htmlspecialchars($subject['units']); ?></td>
                                    <td><?php echo htmlspecialchars(ucfirst($subject['day_of_week'])); ?></td>
                                    <td><?php echo htmlspecialchars($subject['start_time'] . " - " . $subject['end_time']); ?></td>
                                    <td><?php echo htmlspecialchars($subject['room']); ?></td>
                                    <td><?php echo htmlspecialchars($subject['instructor']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer text-end">
                    <form method="POST" action="enroll_in_section.php" onsubmit="return confirmEnroll('<?php echo htmlspecialchars($sectionName); ?>')">
                        <input type="hidden" name="section_id" value="<?php echo $subjects[0]['section_id']; ?>">
                        <button type="submit" class="btn btn-success" <?php echo $isFull ? 'disabled' : ''; ?>>
                            <?php echo $isFull ? 'Section Full' : 'Enroll in ' . htmlspecialchars($sectionName); ?>
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>

    <?php else: ?>
        <div class="alert alert-warning">No sections available for your course and year level.</div>
    <?php endif; ?>

    <div class="text-center mt-4">
        <a href="student_dashboard.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>
</div>

<?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-info alert-dismissible fade show">
        <?= $_SESSION['message']; unset($_SESSION['message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<script>
function confirmEnroll(sectionName) {
    return confirm('Are you sure you want to enroll in ' + sectionName + '? This action cannot be easily undone.');
}
</script>
</body>
</html>
