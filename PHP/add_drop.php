<?php
session_start();
require_once 'db_connection.php';

if (!isset($_SESSION['student_id']) && !isset($_SESSION['application_id'])) {
    header("Location: student_login.php");
    exit();
}

$firstName = $_SESSION['first_name'] ?? '';
$lastName  = $_SESSION['last_name'] ?? '';

$academicYear = '2025-2026';

// Determine which identifier to use (mirrors your dashboard logic)
$isStudentLogin = isset($_SESSION['student_id']);
$effectiveId    = $isStudentLogin ? $_SESSION['student_id'] : $_SESSION['application_id'];

// Defaults
$enrollmentStatus = 'not_enrolled';
$section = 'N/A';
$course = null;
$yearLevel = null;
$student = null;

// If a real student login, pull info from students table
if ($isStudentLogin) {
    $stmt = $conn->prepare("SELECT student_id, status, course, year_level FROM students WHERE student_id = ?");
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
    // Applicant login defaults to admission_approved on dashboard
    $enrollmentStatus = 'admission_approved';
}

// Authoritative check via student_enrollments for the current AY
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
        $section = $enRow['section_name'];
        if (empty($course)) {
            $course = $enRow['course_code']; // fallback to section's course
        }
    }
}
$enStmt->close();

// Gate: must be enrolled to access Add/Drop
if ($enrollmentStatus !== 'enrolled') {
    $_SESSION['not_enrolled_message'] = "You must be enrolled to access Add/Drop functionality.";
    header("Location: student_dashboard.php");
    exit();
}

// Ensure template variables exist even for application_id login
if (!$student) {
    $student = [
        'student_id' => $effectiveId,
        'course' => $course ?? 'N/A',
        'year_level' => $yearLevel ?? 'N/A'
    ];
}

// Use this ID for all downstream queries
$studentId = $effectiveId;

// Get student's section name is already set in $section above
// $course is also set (either from students table or sections.course_code)

// Fetch current enrolled subjects for this student
$currentSubjectsStmt = $conn->prepare("
    SELECT 
        ss.subject_code, 
        ss.subject_name, 
        ss.units, 
        sse.section, 
        CONCAT(ss.day_of_week, ' ', ss.start_time, '-', ss.end_time) as day_time,
        ss.room, 
        ss.instructor
    FROM student_subject_enrollments sse
    JOIN section_subjects ss ON sse.subject_code = ss.subject_code AND sse.section = ss.section
    WHERE sse.student_id = ? AND sse.enrollment_status = 'Enrolled'
    ORDER BY ss.subject_code
");
$currentSubjectsStmt->bind_param("s", $studentId);
$currentSubjectsStmt->execute();
$currentSubjects = $currentSubjectsStmt->get_result();

// Fetch available alternative sections for the same subjects (by course)
$availableSubjectsStmt = $conn->prepare("
    SELECT 
        ss.subject_code, 
        ss.subject_name, 
        ss.units, 
        ss.section, 
        CONCAT(ss.day_of_week, ' ', ss.start_time, '-', ss.end_time) as day_time,
        ss.room, 
        ss.instructor,
        ss.max_capacity,
        ss.current_enrollment,
        (ss.max_capacity - ss.current_enrollment) as available_slots
    FROM section_subjects ss
    WHERE ss.subject_code IN (
        SELECT s.subject_code FROM subjects s WHERE s.course_code = ?
    )
    AND ss.subject_code NOT IN (
        SELECT sse.subject_code 
        FROM student_subject_enrollments sse 
        WHERE sse.student_id = ? AND sse.enrollment_status = 'Enrolled'
    )
    ORDER BY ss.subject_code, ss.section_id
");
$availableSubjectsStmt->bind_param("ss", $course, $studentId);
$availableSubjectsStmt->execute();
$availableSubjects = $availableSubjectsStmt->get_result();

// Get available sections for this course with subject counts
$sectionsStmt = $conn->prepare("
    SELECT 
        s.section_name as section,
        COUNT(*) as subject_count,
        COUNT(CASE WHEN (ss.max_capacity - ss.current_enrollment) > 0 THEN 1 END) as available_count
    FROM section_subjects ss
    JOIN sections s ON ss.section_id = s.id
    WHERE s.course_code = ?
    AND ss.subject_code NOT IN (
        SELECT sse.subject_code 
        FROM student_subject_enrollments sse 
        WHERE sse.student_id = ? AND sse.enrollment_status = 'Enrolled'
    )
    GROUP BY s.section_name
    HAVING available_count > 0
    ORDER BY s.section_name
");
$sectionsStmt->bind_param("ss", $course, $studentId);
$sectionsStmt->execute();
$availableSections = $sectionsStmt->get_result();

// Handle form submissions (keep your existing code here unchanged)

// Fetch pending requests for this student
$pendingRequestsStmt = $conn->prepare("SELECT * FROM add_drop_requests WHERE student_id = ? AND status = 'pending' ORDER BY request_date DESC");
$pendingRequestsStmt->bind_param("s", $studentId);
$pendingRequestsStmt->execute();
$pendingRequests = $pendingRequestsStmt->get_result();

// Notifications count (fixed variable name)
$notif_sql = "SELECT COUNT(*) as unread_count FROM notifications WHERE student_id = ? AND is_read = 0";
$notifStmt = $conn->prepare($notif_sql);
$notifStmt->bind_param("s", $studentId);
$notifStmt->execute();
$notifRes = $notifStmt->get_result();
$notifRow = $notifRes->fetch_assoc();
$notif_count = $notifRow['unread_count'] ?? 0;
$message = '';
$messageType = '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add/Drop Subjects - NCST</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body {
            background-color: #f4f9ff;
            font-family: 'Segoe UI', sans-serif;
        }
        
        .navbar {
            background-color: #003366;
        }
        
        .navbar-brand, .nav-link {
            color: #ffffff !important;
        }
        
        .page-header {
            background-color: #00509e;
            color: white;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            text-align: center;
        }
        
        .section-card {
            background-color: white;
            border: 1px solid #d6e0f0;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 0 10px rgba(0,0,0,0.03);
        }
        
        .btn-add {
            background-color: #28a745;
            border-color: #28a745;
        }
        
        .btn-drop {
            background-color: #dc3545;
            border-color: #dc3545;
        }
        
        .table thead {
            background-color: #003366;
            color: white;
        }
        
        .confirmation-area {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
        }
        
        .selected-item {
            background-color: #e8f5e8;
            border: 1px solid #28a745;
            border-radius: 6px;
            padding: 10px;
            margin: 5px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .selected-item.drop {
            background-color: #f8d7da;
            border-color: #dc3545;
        }
        
        .remove-btn {
            background: none;
            border: none;
            color: #dc3545;
            font-size: 1.2rem;
            cursor: pointer;
        }
        
        .selector-section {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .student-info {
            background-color: #e8f4fd;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .notification-icon {
        position: relative;
        }

        .notification-icon .badge {
        position: absolute;
        top: -5px;
        right: -5px;
        background-color: #ffc107;
        color: #000;
        }
    </style>
</head>
<body>



<div class="container mt-4">
    <div class="page-header">
        <h2><i class="fas fa-exchange-alt me-2"></i>Add/Drop Subjects</h2>
        <p class="mb-0">Manage your subject enrollment for this semester</p>
    </div>

    <!-- Student Info -->
    <div class="student-info">
        <div class="row">
            <div class="col-md-3"><strong>Student ID:</strong> <?= htmlspecialchars($student['student_id']) ?></div>
            <div class="col-md-3"><strong>Course:</strong> <?= htmlspecialchars($student['course']) ?></div>
            <div class="col-md-3"><strong>Year Level:</strong> <?= htmlspecialchars($student['year_level']) ?></div>
            <div class="col-md-3"><strong>Section:</strong> <?= htmlspecialchars($section ?? 'Not assigned') ?></div>
        </div>
    </div>

    <!-- Messages -->
    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType ?> alert-dismissible fade show" role="alert">
            <?= $message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Subject Selection Area -->
        <div class="col-lg-6">
            <!-- Drop Subjects Section -->
            <div class="section-card">
                <h4 class="text-danger mb-3">
                    <i class="fas fa-minus-circle me-2"></i>Drop Subjects
                </h4>
                
                <!-- Quick Actions -->
                <div class="selector-section mb-3">
                    <h6 class="text-muted mb-2">Quick Actions:</h6>
                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="addAllCurrentSubjects()">
                        <i class="fas fa-list"></i> Add All Current Subjects
                    </button>
                </div>
                
                <div class="selector-section">
                    <label for="dropSelect" class="form-label">Select individual subjects to drop:</label>
                    <select id="dropSelect" class="form-select">
                        <option value="">Choose a subject to drop...</option>
                        <?php 
                        $currentSubjects->data_seek(0); // Reset pointer
                        while ($subject = $currentSubjects->fetch_assoc()): 
                        ?>
                            <option value="<?= htmlspecialchars($subject['subject_code']) ?>|<?= htmlspecialchars($subject['subject_name']) ?>|<?= htmlspecialchars($subject['units']) ?>|<?= htmlspecialchars($subject['section']) ?>">
                                <?= htmlspecialchars($subject['subject_code']) ?> - <?= htmlspecialchars($subject['subject_name']) ?> 
                                (<?= htmlspecialchars($subject['units']) ?> units, Section <?= htmlspecialchars($subject['section']) ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <button type="button" class="btn btn-danger btn-sm mt-2" onclick="addToDropList()">
                        <i class="fas fa-plus"></i> Add to Drop List
                    </button>
                </div>
            </div>

            <!-- Add Subjects Section -->
            <div class="section-card">
                <h4 class="text-success mb-3">
                    <i class="fas fa-plus-circle me-2"></i>Add Subjects
                </h4>
                
                <!-- Section-based Selection -->
                <div class="selector-section mb-3">
                    <h6 class="text-muted mb-2">Quick Actions - Add Entire Section:</h6>
                    <div class="row">
                        <div class="col-md-8">
                            <select id="sectionSelect" class="form-select">
                                <option value="">Choose a section to add all subjects...</option>
                                <?php while ($sectionRow = $availableSections->fetch_assoc()): ?>
                                    <option value="<?= htmlspecialchars($sectionRow['section']) ?>">
                                        Section <?= htmlspecialchars($sectionRow['section']) ?> 
                                        (<?= $sectionRow['available_count'] ?> of <?= $sectionRow['subject_count'] ?> subjects available)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <button type="button" class="btn btn-outline-success btn-sm w-100" onclick="addEntireSection()">
                                <i class="fas fa-layer-group"></i> Add Entire Section
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="selector-section">
                    <label for="addSelect" class="form-label">Select individual subjects to add:</label>
                    <select id="addSelect" class="form-select">
                        <option value="">Choose a subject to add...</option>
                        <?php 
                        $availableSubjects->data_seek(0); // Reset pointer
                        while ($subject = $availableSubjects->fetch_assoc()): 
                            $available_slots = $subject['available_slots'] ?? 0;
                            $is_full = $available_slots <= 0;
                        ?>
                            <option value="<?= htmlspecialchars($subject['subject_code']) ?>|<?= htmlspecialchars($subject['subject_name']) ?>|<?= htmlspecialchars($subject['units']) ?>|<?= htmlspecialchars($subject['section']) ?>" 
                                    <?= $is_full ? 'disabled' : '' ?>>
                                <?= htmlspecialchars($subject['subject_code']) ?> - <?= htmlspecialchars($subject['subject_name']) ?> 
                                (<?= htmlspecialchars($subject['units']) ?> units, Section <?= htmlspecialchars($subject['section']) ?>)
                                <?= $is_full ? ' - FULL' : " - {$available_slots} slots" ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <button type="button" class="btn btn-success btn-sm mt-2" onclick="addToAddList()">
                        <i class="fas fa-plus"></i> Add to Add List
                    </button>
                </div>
            </div>
        </div>

        <!-- Current Schedule Overview -->
        <div class="col-lg-6">
            <div class="section-card">
                <h4 class="text-primary mb-3">
                    <i class="fas fa-calendar-alt me-2"></i>Current Schedule
                </h4>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Subject</th>
                                <th>Units</th>
                                <th>Schedule</th>
                                <th>Section</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $currentSubjects->data_seek(0); // Reset pointer
                            $totalUnits = 0;
                            while ($subject = $currentSubjects->fetch_assoc()): 
                                $totalUnits += $subject['units'];
                            ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($subject['subject_code']) ?></strong></td>
                                    <td><?= htmlspecialchars($subject['subject_name']) ?></td>
                                    <td><?= htmlspecialchars($subject['units']) ?></td>
                                    <td><small><?= htmlspecialchars($subject['day_time']) ?></small></td>
                                    <td><span class="badge bg-info"><?= htmlspecialchars($subject['section']) ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                            <tr class="table-secondary">
                                <td colspan="2"><strong>Total Units</strong></td>
                                <td><strong><?= $totalUnits ?></strong></td>
                                <td colspan="2"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Confirmation Area -->
    <div class="section-card">
        <div class="confirmation-area" id="confirmationArea" style="display: none;">
            <h4 class="text-warning mb-3">
                <i class="fas fa-check-circle me-2"></i>Review Your Changes
            </h4>
            
            <form method="post" id="bulkForm">
                <input type="hidden" name="bulk_action" value="1">
                
                <div class="row">
                    <!-- Subjects to Drop -->
                    <div class="col-md-6">
                        <h6 class="text-danger">Subjects to Drop:</h6>
                        <div id="dropList" class="mb-3"></div>
                        <div class="mb-3" id="dropReasonDiv" style="display: none;">
                            <label for="dropReason" class="form-label">Reason for dropping:</label>
                            <textarea class="form-control" id="dropReason" name="drop_reason" rows="3" 
                                      placeholder="Please explain why you want to drop these subjects..."></textarea>
                        </div>
                    </div>
                    
                    <!-- Subjects to Add -->
                    <div class="col-md-6">
                        <h6 class="text-success">Subjects to Add:</h6>
                        <div id="addList" class="mb-3"></div>
                        <div class="mb-3" id="addReasonDiv" style="display: none;">
                            <label for="addReason" class="form-label">Reason for adding:</label>
                            <textarea class="form-control" id="addReason" name="add_reason" rows="3" 
                                      placeholder="Please explain why you want to add these subjects..."></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="text-center mt-3">
                    <button type="button" class="btn btn-secondary me-2" onclick="clearAll()">
                        <i class="fas fa-times"></i> Clear All
                    </button>
                    <button type="submit" class="btn btn-primary" id="submitBtn" disabled>
                        <i class="fas fa-paper-plane"></i> Submit All Requests
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Pending Requests -->
    <div class="section-card">
        <h4 class="text-warning mb-3">
            <i class="fas fa-clock me-2"></i>Pending Requests
        </h4>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Request Type</th>
                        <th>Subject Code</th>
                        <th>Subject Name</th>
                        <th>Units</th>
                        <th>Reason</th>
                        <th>Request Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($pendingRequests->num_rows > 0): ?>
                        <?php while ($request = $pendingRequests->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <span class="badge <?= $request['request_type'] === 'add' ? 'bg-success' : 'bg-danger' ?>">
                                        <?= ucfirst($request['request_type']) ?>
                                    </span>
                                </td>
                                <td><strong><?= htmlspecialchars($request['subject_code']) ?></strong></td>
                                <td><?= htmlspecialchars($request['subject_name']) ?></td>
                                <td class="text-center"><?= htmlspecialchars($request['units']) ?></td>
                                <td><?= htmlspecialchars($request['reason'] ?: 'No reason provided') ?></td>
                                <td><?= date('M j, Y g:i A', strtotime($request['request_date'])) ?></td>
                                <td>
                                    <span class="badge bg-warning text-dark">
                                        <i class="fas fa-clock"></i> Pending
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">No pending requests</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Instructions -->
    <div class="section-card">
        <h5 class="text-info mb-3"><i class="fas fa-info-circle me-2"></i>Instructions</h5>
        <div class="row">
            <div class="col-md-6">
                <h6>Add/Drop Request Process:</h6>
                <ul>
                    <li>Submit your add/drop requests during the designated period</li>
                    <li>Provide a valid reason for your request</li>
                    <li>Wait for administrative approval</li>
                    <li>Check back regularly for updates on your requests</li>
                </ul>
            </div>
            <div class="col-md-6">
                <h6>Important Notes:</h6>
                <ul>
                    <li>All requests require approval from the Registrar's Office</li>
                    <li>Requests may be rejected due to conflicts or prerequisites</li>
                    <li>Consult your academic advisor before submitting requests</li>
                    <li>Some subjects may have limited slots available</li>
                </ul>
            </div>
        </div>
    </div>
</div>




<script>
let subjectsToAdd = [];
let subjectsToDrop = [];

// Store available subjects data for bulk operations
let allAvailableSubjects = [];
let allCurrentSubjects = [];

// Populate subject data on page load
document.addEventListener('DOMContentLoaded', function() {
    // Store current subjects
    const dropSelect = document.getElementById('dropSelect');
    for (let option of dropSelect.options) {
        if (option.value) {
            allCurrentSubjects.push(option.value);
        }
    }
    
    // Store available subjects
    const addSelect = document.getElementById('addSelect');
    for (let option of addSelect.options) {
        if (option.value && !option.disabled) {
            allAvailableSubjects.push(option.value);
        }
    }
});

function addAllCurrentSubjects() {
    allCurrentSubjects.forEach(subject => {
        if (!subjectsToDrop.includes(subject)) {
            subjectsToDrop.push(subject);
        }
    });
    updateDropList();
    updateConfirmationArea();
}

function addEntireSection() {
    const sectionSelect = document.getElementById('sectionSelect');
    const selectedSection = sectionSelect.value;
    
    if (selectedSection) {
        // Find all subjects in the selected section
        const sectionSubjects = allAvailableSubjects.filter(subject => {
            const parts = subject.split('|');
            return parts[3] === selectedSection; // Section is the 4th part
        });
        
        // Add them to the add list if not already present
        sectionSubjects.forEach(subject => {
            if (!subjectsToAdd.includes(subject)) {
                subjectsToAdd.push(subject);
            }
        });
        
        updateAddList();
        updateConfirmationArea();
        sectionSelect.value = ''; // Reset selection
        
        if (sectionSubjects.length > 0) {
            // Show a brief feedback
            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check"></i> Added ' + sectionSubjects.length + ' subjects!';
            btn.disabled = true;
            setTimeout(() => {
                btn.innerHTML = originalText;
                btn.disabled = false;
            }, 2000);
        }
    }
}

function addToDropList() {
    const select = document.getElementById('dropSelect');
    const selectedValue = select.value;
    
    if (selectedValue && !subjectsToDrop.includes(selectedValue)) {
        subjectsToDrop.push(selectedValue);
        updateDropList();
        updateConfirmationArea();
        select.value = ''; // Reset selection
    }
}

function addToAddList() {
    const select = document.getElementById('addSelect');
    const selectedValue = select.value;
    
    if (selectedValue && !subjectsToAdd.includes(selectedValue)) {
        subjectsToAdd.push(selectedValue);
        updateAddList();
        updateConfirmationArea();
        select.value = ''; // Reset selection
    }
}

function removeFromDropList(index) {
    subjectsToDrop.splice(index, 1);
    updateDropList();
    updateConfirmationArea();
}

function removeFromAddList(index) {
    subjectsToAdd.splice(index, 1);
    updateAddList();
    updateConfirmationArea();
}

function updateDropList() {
    const dropList = document.getElementById('dropList');
    dropList.innerHTML = '';
    
    if (subjectsToDrop.length === 0) {
        document.getElementById('dropReasonDiv').style.display = 'none';
        return;
    }
    
    // Group subjects by section
    const sections = getSectionsInList('drop');
    
    Object.keys(sections).forEach(sectionName => {
        const sectionDiv = document.createElement('div');
        sectionDiv.className = 'mb-3';
        
        // Section header with clear button
        const sectionHeader = document.createElement('div');
        sectionHeader.className = 'd-flex justify-content-between align-items-center mb-2';
        sectionHeader.innerHTML = `
            <h6 class="mb-0 text-muted">Section ${sectionName} (${sections[sectionName].length} subjects)</h6>
            <button type="button" class="btn btn-outline-danger btn-sm" onclick="clearSection('${sectionName}', 'drop')">
                <i class="fas fa-times"></i> Clear Section
            </button>
        `;
        sectionDiv.appendChild(sectionHeader);
        
        // Individual subjects
        sections[sectionName].forEach((subject, index) => {
            const parts = subject.split('|');
            const globalIndex = subjectsToDrop.indexOf(subject);
            const div = document.createElement('div');
            div.className = 'selected-item drop ms-3';
            div.innerHTML = `
                <div>
                    <strong>${parts[0]}</strong> - ${parts[1]} (${parts[2]} units)
                    <input type="hidden" name="subjects_to_drop[]" value="${subject}">
                </div>
                <button type="button" class="remove-btn" onclick="removeFromDropList(${globalIndex})">
                    <i class="fas fa-times"></i>
                </button>
            `;
            sectionDiv.appendChild(div);
        });
        
        dropList.appendChild(sectionDiv);
    });
    
    document.getElementById('dropReasonDiv').style.display = 'block';
}

function updateAddList() {
    const addList = document.getElementById('addList');
    addList.innerHTML = '';
    
    if (subjectsToAdd.length === 0) {
        document.getElementById('addReasonDiv').style.display = 'none';
        return;
    }
    
    // Group subjects by section
    const sections = getSectionsInList('add');
    
    Object.keys(sections).forEach(sectionName => {
        const sectionDiv = document.createElement('div');
        sectionDiv.className = 'mb-3';
        
        // Section header with clear button
        const sectionHeader = document.createElement('div');
        sectionHeader.className = 'd-flex justify-content-between align-items-center mb-2';
        sectionHeader.innerHTML = `
            <h6 class="mb-0 text-muted">Section ${sectionName} (${sections[sectionName].length} subjects)</h6>
            <button type="button" class="btn btn-outline-success btn-sm" onclick="clearSection('${sectionName}', 'add')">
                <i class="fas fa-times"></i> Clear Section
            </button>
        `;
        sectionDiv.appendChild(sectionHeader);
        
        // Individual subjects
        sections[sectionName].forEach((subject, index) => {
            const parts = subject.split('|');
            const globalIndex = subjectsToAdd.indexOf(subject);
            const div = document.createElement('div');
            div.className = 'selected-item ms-3';
            div.innerHTML = `
                <div>
                    <strong>${parts[0]}</strong> - ${parts[1]} (${parts[2]} units)
                    <input type="hidden" name="subjects_to_add[]" value="${subject}">
                </div>
                <button type="button" class="remove-btn" onclick="removeFromAddList(${globalIndex})">
                    <i class="fas fa-times"></i>
                </button>
            `;
            sectionDiv.appendChild(div);
        });
        
        addList.appendChild(sectionDiv);
    });
    
    document.getElementById('addReasonDiv').style.display = 'block';
}

function updateConfirmationArea() {
    const confirmationArea = document.getElementById('confirmationArea');
    const submitBtn = document.getElementById('submitBtn');
    
    const hasChanges = subjectsToAdd.length > 0 || subjectsToDrop.length > 0;
    
    confirmationArea.style.display = hasChanges ? 'block' : 'none';
    submitBtn.disabled = !hasChanges;
}

function clearAll() {
    subjectsToAdd = [];
    subjectsToDrop = [];
    updateAddList();
    updateDropList();
    updateConfirmationArea();
    
    // Clear textareas
    document.getElementById('addReason').value = '';
    document.getElementById('dropReason').value = '';
}

function clearSection(sectionName, listType) {
    if (listType === 'add') {
        subjectsToAdd = subjectsToAdd.filter(subject => {
            const parts = subject.split('|');
            return parts[3] !== sectionName; // Keep subjects not in this section
        });
        updateAddList();
    } else if (listType === 'drop') {
        subjectsToDrop = subjectsToDrop.filter(subject => {
            const parts = subject.split('|');
            return parts[3] !== sectionName; // Keep subjects not in this section
        });
        updateDropList();
    }
    updateConfirmationArea();
}

function getSectionsInList(listType) {
    const subjects = listType === 'add' ? subjectsToAdd : subjectsToDrop;
    const sections = {};
    
    subjects.forEach(subject => {
        const parts = subject.split('|');
        const section = parts[3];
        if (!sections[section]) {
            sections[section] = [];
        }
        sections[section].push(subject);
    });
    
    return sections;
}

// Form validation
document.getElementById('bulkForm').addEventListener('submit', function(e) {
    const hasDrops = subjectsToDrop.length > 0;
    const hasAdds = subjectsToAdd.length > 0;
    const dropReason = document.getElementById('dropReason').value.trim();
    const addReason = document.getElementById('addReason').value.trim();
    
    if (hasDrops && !dropReason) {
        e.preventDefault();
        alert('Please provide a reason for dropping subjects.');
        document.getElementById('dropReason').focus();
        return false;
    }
    
    if (hasAdds && !addReason) {
        e.preventDefault();
        alert('Please provide a reason for adding subjects.');
        document.getElementById('addReason').focus();
        return false;
    }
    
    return true;
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
