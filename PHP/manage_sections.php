<?php
session_start();
require_once 'db_connection.php';

// Get all courses for dropdown
$courses_query = "SELECT * FROM courses WHERE status = 'active' ORDER BY course_name";
$courses_result = $conn->query($courses_query);

// Get all subjects for the selected course
$subjects_by_course = [];
$subjects_query = "SELECT * FROM subjects WHERE status = 'active' ORDER BY course_code, year_level, semester";
$subjects_result = $conn->query($subjects_query);
while ($subject = $subjects_result->fetch_assoc()) {
    $subjects_by_course[$subject['course_code']][$subject['year_level']][$subject['semester']][] = $subject;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action']) && $_POST['action'] == 'create_section') {
        // Validate required fields
        $required_fields = ['section_name', 'course_code', 'year_level', 'semester', 'academic_year', 'max_capacity'];
        $missing_fields = [];
        
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                $missing_fields[] = $field;
            }
        }
        
        if (!empty($missing_fields)) {
            $error_message = "Missing required fields: " . implode(', ', $missing_fields);
        } else {
            // Check if section already exists
            $check_stmt = $conn->prepare("
                SELECT id FROM sections 
                WHERE section_name = ? AND course_code = ? AND year_level = ? AND academic_year = ? AND semester = ?
            ");
            $check_stmt->bind_param("sssss", $_POST['section_name'], $_POST['course_code'], $_POST['year_level'], $_POST['academic_year'], $_POST['semester']);
            $check_stmt->execute();
            $existing = $check_stmt->get_result();
            
            if ($existing->num_rows > 0) {
                $error_message = "Section '{$_POST['section_name']}' for {$_POST['course_code']} {$_POST['year_level']} year {$_POST['semester']} semester {$_POST['academic_year']} already exists.";
            } else {
                try {
                    $conn->begin_transaction();
                    
                    $section_name = $_POST['section_name'];
                    $course_code = $_POST['course_code'];
                    $year_level = $_POST['year_level'];
                    $semester = $_POST['semester'];
                    $academic_year = $_POST['academic_year'];
                    $max_capacity = (int)$_POST['max_capacity'];
                
                // Insert section
                $section_stmt = $conn->prepare("
                    INSERT INTO sections (section_name, course_code, year_level, semester, academic_year, max_capacity, status) 
                    VALUES (?, ?, ?, ?, ?, ?, 'active')
                ");
                $section_stmt->bind_param("sssssi", $section_name, $course_code, $year_level, $semester, $academic_year, $max_capacity);
                $section_stmt->execute();
                $section_id = $conn->insert_id;
            
            // Insert section subjects with schedule
            $subjects = $_POST['subjects'] ?? [];
            if (is_array($subjects) && !empty($subjects)) {
                foreach ($subjects as $subject_data) {
                    if (!empty($subject_data['subject_code'])) {
                        $subject_stmt = $conn->prepare("
                            INSERT INTO section_subjects (section_id, section, subject_code, subject_name, units, day_of_week, start_time, end_time, room, instructor, instructor_email, class_type, max_capacity) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ");
                        $subject_stmt->bind_param("issssissssssi", 
                            $section_id,
                            $section_name,
                            $subject_data['subject_code'],
                            $subject_data['subject_name'],
                            $subject_data['units'],
                            $subject_data['day_of_week'],
                            $subject_data['start_time'],
                            $subject_data['end_time'],
                            $subject_data['room'],
                            $subject_data['instructor'],
                            $subject_data['instructor_email'],
                            $subject_data['class_type'],
                            $max_capacity
                        );
                        $subject_stmt->execute();
                    }
                }
            }
            
            $conn->commit();
            $success_message = "Section created successfully!";
            
                } catch (Exception $e) {
                    $conn->rollback();
                    $error_message = "Error creating section: " . $e->getMessage();
                }
            }
        }
    }
    
    // Handle section update
    else if (isset($_POST['action']) && $_POST['action'] == 'update_section') {
        try {
            $conn->begin_transaction();
            
            $section_id = (int)$_POST['section_id'];
            $section_name = $_POST['section_name'];
            $academic_year = $_POST['academic_year'];
            $max_capacity = (int)$_POST['max_capacity'];
            $status = $_POST['status'];
            
            // Update section details
            $update_section_stmt = $conn->prepare("
                UPDATE sections 
                SET section_name = ?, academic_year = ?, max_capacity = ?, status = ?
                WHERE id = ?
            ");
            $update_section_stmt->bind_param("ssisi", $section_name, $academic_year, $max_capacity, $status, $section_id);
            $update_section_stmt->execute();
            
            // Update section subjects
            $subjects = $_POST['subjects'] ?? [];
            if (is_array($subjects) && !empty($subjects)) {
                foreach ($subjects as $subject_data) {
                    if (!empty($subject_data['subject_code'])) {
                        if (!empty($subject_data['id'])) {
                            // Update existing subject
                            $update_subject_stmt = $conn->prepare("
                                UPDATE section_subjects 
                                SET day_of_week = ?, start_time = ?, end_time = ?, room = ?, 
                                    instructor = ?, instructor_email = ?, class_type = ?
                                WHERE id = ?
                            ");
                            $update_subject_stmt->bind_param("sssssssi", 
                                $subject_data['day_of_week'],
                                $subject_data['start_time'],
                                $subject_data['end_time'],
                                $subject_data['room'],
                                $subject_data['instructor'],
                                $subject_data['instructor_email'],
                                $subject_data['class_type'],
                                $subject_data['id']
                            );
                            $update_subject_stmt->execute();
                        } else {
                            // Insert new subject
                            $insert_subject_stmt = $conn->prepare("
                                INSERT INTO section_subjects (section_id, section, subject_code, subject_name, units, day_of_week, start_time, end_time, room, instructor, instructor_email, class_type, max_capacity) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                            ");
                            $insert_subject_stmt->bind_param("issssissssssi", 
                                $section_id,
                                $section_name,
                                $subject_data['subject_code'],
                                $subject_data['subject_name'],
                                $subject_data['units'],
                                $subject_data['day_of_week'],
                                $subject_data['start_time'],
                                $subject_data['end_time'],
                                $subject_data['room'],
                                $subject_data['instructor'],
                                $subject_data['instructor_email'],
                                $subject_data['class_type'],
                                $max_capacity
                            );
                            $insert_subject_stmt->execute();
                        }
                    }
                }
            }
            
            $conn->commit();
            $success_message = "Section updated successfully!";
            
        } catch (Exception $e) {
            $conn->rollback();
            $error_message = "Error updating section: " . $e->getMessage();
        }
    }
}

// Get existing sections for display
$existing_sections_query = "
    SELECT s.*, c.course_name, COUNT(ss.id) as subject_count,
           COALESCE(enrolled.student_count, 0) as current_enrollment
    FROM sections s 
    JOIN courses c ON s.course_code = c.course_code 
    LEFT JOIN section_subjects ss ON s.id = ss.section_id 
    LEFT JOIN (
        SELECT ss.section_id, COUNT(DISTINCT sse.student_id) as student_count 
        FROM section_subjects ss
        JOIN student_subject_enrollments sse ON ss.subject_code = sse.subject_code 
        WHERE sse.enrollment_status = 'Enrolled'
        GROUP BY ss.section_id
    ) enrolled ON s.id = enrolled.section_id
    GROUP BY s.id 
    ORDER BY s.academic_year DESC, s.course_code, s.year_level, s.section_name
";
$existing_sections = $conn->query($existing_sections_query);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Sections - Admin</title>
    <link rel="stylesheet" href="../CSS/admin_dashboard.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        .main-content {
            margin-left: 260px;
            padding: 30px;
        }
        .subject-row {
            border: 1px solid #ddd;
            margin-bottom: 10px;
            padding: 15px;
            border-radius: 5px;
            background: #f9f9f9;
        }
        .time-input {
            width: 120px;
        }
        .modal-xl {
            max-width: 95%;
        }
        .section-details-table td {
            padding: 0.5rem;
            border: none;
        }
        .section-details-table td:first-child {
            width: 40%;
            font-weight: 500;
        }
        .subject-edit-row {
            background-color: #f8f9fa;
        }
        .subject-edit-row:hover {
            background-color: #e9ecef;
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="dashboard-header">
        <h2><i class="bi bi-grid-3x3-gap"></i> Manage Sections</h2>
        <p>Create and manage course sections with complete schedules.</p>
    </div>

    <?php if (isset($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?php echo $success_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?php echo $error_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Create New Section Form -->
    <div class="card mb-4">
        <div class="card-header">
            <h4><i class="bi bi-plus-circle"></i> Create New Section</h4>
        </div>
        <div class="card-body">
            <form method="POST" id="sectionForm">
                <input type="hidden" name="action" value="create_section">
                
                <div class="row mb-3">
                    <div class="col-md-3">
                        <label for="course_code" class="form-label">Course</label>
                        <select class="form-select" name="course_code" id="course_code" required onchange="loadSubjects()">
                            <option value="">Select Course</option>
                            <?php while ($course = $courses_result->fetch_assoc()): ?>
                                <option value="<?php echo $course['course_code']; ?>"><?php echo $course['course_name']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="year_level" class="form-label">Year Level</label>
                        <select class="form-select" name="year_level" id="year_level" required onchange="loadSubjects()">
                            <option value="">Select Year</option>
                            <option value="1st">1st Year</option>
                            <option value="2nd">2nd Year</option>
                            <option value="3rd">3rd Year</option>
                            <option value="4th">4th Year</option>
                            <option value="5th">5th Year</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="semester" class="form-label">Semester</label>
                        <select class="form-select" name="semester" id="semester" required onchange="loadSubjects()">
                            <option value="">Select Semester</option>
                            <option value="1st">1st Semester</option>
                            <option value="2nd">2nd Semester</option>
                            <option value="summer">Summer</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="section_name" class="form-label">Section Name</label>
                        <input type="text" class="form-control" name="section_name" id="section_name" required placeholder="e.g., A, B, C">
                    </div>
                    <div class="col-md-3">
                        <label for="academic_year" class="form-label">Academic Year</label>
                        <input type="text" class="form-control" name="academic_year" id="academic_year" value="2025-2026" required>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-3">
                        <label for="max_capacity" class="form-label">Max Capacity</label>
                        <input type="number" class="form-control" name="max_capacity" id="max_capacity" value="50" required>
                    </div>
                </div>

                <hr>
                <h5>Subject Schedules</h5>
                <div id="subjectsContainer">
                    <!-- Subjects will be loaded here dynamically -->
                </div>

                <div class="text-end mt-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Create Section
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Existing Sections -->
    <div class="card">
        <div class="card-header">
            <h4><i class="bi bi-list"></i> Existing Sections</h4>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Section</th>
                            <th>Course</th>
                            <th>Year</th>
                            <th>Semester</th>
                            <th>Academic Year</th>
                            <th>Subjects</th>
                            <th>Capacity</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($section = $existing_sections->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($section['section_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($section['course_name']); ?></td>
                                <td><?php echo htmlspecialchars($section['year_level']); ?></td>
                                <td><?php echo htmlspecialchars($section['semester']); ?></td>
                                <td><?php echo htmlspecialchars($section['academic_year']); ?></td>
                                <td><span class="badge bg-info"><?php echo $section['subject_count']; ?> subjects</span></td>
                                <td><?php echo $section['current_enrollment'] . '/' . $section['max_capacity']; ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $section['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                        <?php echo ucfirst($section['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" onclick="viewSection(<?php echo $section['id']; ?>)">
                                        <i class="bi bi-eye"></i> View
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- View Section Modal -->
<div class="modal fade" id="viewSectionModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="sectionModalTitle">Section Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="sectionModalBody">
                <!-- Section details will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="editSection()">
                    <i class="bi bi-pencil"></i> Edit Section
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Section Modal -->
<div class="modal fade" id="editSectionModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editSectionModalTitle">Edit Section</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="editSectionModalBody">
                <!-- Edit form will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveSectionBtn" onclick="saveSection()">
                    <i class="bi bi-save"></i> Save Changes
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const subjectsByCourseMData = <?php echo json_encode($subjects_by_course); ?>;

function loadSubjects() {
    const courseCode = document.getElementById('course_code').value;
    const yearLevel = document.getElementById('year_level').value;
    const semester = document.getElementById('semester').value;
    const container = document.getElementById('subjectsContainer');
    
    if (!courseCode || !yearLevel || !semester) {
        container.innerHTML = '<p class="text-muted">Please select course, year level, and semester first.</p>';
        return;
    }
    
    const subjects = subjectsByCourseMData[courseCode]?.[yearLevel]?.[semester] || [];
    
    if (subjects.length === 0) {
        container.innerHTML = '<p class="text-warning">No subjects found for the selected criteria.</p>';
        return;
    }
    
    let html = '';
    subjects.forEach((subject, index) => {
        html += `
            <div class="subject-row">
                <div class="row">
                    <div class="col-md-3">
                        <label class="form-label">Subject</label>
                        <input type="hidden" name="subjects[${index}][subject_code]" value="${subject.subject_code}">
                        <input type="hidden" name="subjects[${index}][subject_name]" value="${subject.subject_name}">
                        <input type="hidden" name="subjects[${index}][units]" value="${subject.units}">
                        <input type="text" class="form-control" value="${subject.subject_code} - ${subject.subject_name}" readonly>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Day</label>
                        <select class="form-select" name="subjects[${index}][day_of_week]" required>
                            <option value="">Select Day</option>
                            <option value="monday">Monday</option>
                            <option value="tuesday">Tuesday</option>
                            <option value="wednesday">Wednesday</option>
                            <option value="thursday">Thursday</option>
                            <option value="friday">Friday</option>
                            <option value="saturday">Saturday</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Start Time</label>
                        <input type="time" class="form-control time-input" name="subjects[${index}][start_time]" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">End Time</label>
                        <input type="time" class="form-control time-input" name="subjects[${index}][end_time]" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Room</label>
                        <input type="text" class="form-control" name="subjects[${index}][room]" required placeholder="e.g., Room 101">
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-md-4">
                        <label class="form-label">Instructor</label>
                        <input type="text" class="form-control" name="subjects[${index}][instructor]" required placeholder="Prof. Name">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Instructor Email</label>
                        <input type="email" class="form-control" name="subjects[${index}][instructor_email]" placeholder="instructor@ncst.edu.ph">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Class Type</label>
                        <select class="form-select" name="subjects[${index}][class_type]" required>
                            <option value="lecture">Lecture</option>
                            <option value="laboratory">Laboratory</option>
                            <option value="both">Both</option>
                        </select>
                    </div>
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
}

function viewSection(sectionId) {
    // Store the section ID for potential editing
    window.currentSectionId = sectionId;
    
    // Show loading state
    const modal = new bootstrap.Modal(document.getElementById('viewSectionModal'));
    const modalBody = document.getElementById('sectionModalBody');
    const modalTitle = document.getElementById('sectionModalTitle');
    
    modalTitle.textContent = 'Loading Section Details...';
    modalBody.innerHTML = '<div class="text-center"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div></div>';
    modal.show();
    
    // Fetch section details via AJAX
    fetch('get_section_details.php?section_id=' + sectionId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                modalTitle.textContent = `Section ${data.section.section_name} - ${data.section.course_name}`;
                modalBody.innerHTML = generateSectionDetailsHTML(data);
            } else {
                modalTitle.textContent = 'Error';
                modalBody.innerHTML = '<div class="alert alert-danger">Error loading section details: ' + data.message + '</div>';
            }
        })
        .catch(error => {
            modalTitle.textContent = 'Error';
            modalBody.innerHTML = '<div class="alert alert-danger">Error loading section details: ' + error.message + '</div>';
        });
}

function generateSectionDetailsHTML(data) {
    const section = data.section;
    const subjects = data.subjects;
    const students = data.students;
    
    let html = `
        <div class="row mb-4">
            <div class="col-md-6">
                <h6>Section Information</h6>
                <table class="table section-details-table">
                    <tr><td>Section Name:</td><td><strong>${section.section_name}</strong></td></tr>
                    <tr><td>Course:</td><td>${section.course_name}</td></tr>
                    <tr><td>Year Level:</td><td>${section.year_level}</td></tr>
                    <tr><td>Semester:</td><td>${section.semester}</td></tr>
                    <tr><td>Academic Year:</td><td>${section.academic_year}</td></tr>
                    <tr><td>Capacity:</td><td>${section.current_enrollment}/${section.max_capacity}</td></tr>
                    <tr><td>Status:</td><td><span class="badge bg-${section.status === 'active' ? 'success' : 'secondary'}">${section.status}</span></td></tr>
                </table>
            </div>
            <div class="col-md-6">
                <h6>Quick Stats</h6>
                <div class="row g-2">
                    <div class="col-6">
                        <div class="card text-center bg-light">
                            <div class="card-body py-3">
                                <h4 class="text-primary mb-1">${subjects.length}</h4>
                                <small class="text-muted">Total Subjects</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="card text-center bg-light">
                            <div class="card-body py-3">
                                <h4 class="text-info mb-1">${students.length}</h4>
                                <small class="text-muted">Enrolled Students</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-8">
                <h6>Subject Schedule</h6>
                <div class="table-responsive">
                    <table class="table table-striped table-sm">
                        <thead>
                            <tr>
                                <th>Subject Code</th>
                                <th>Subject Name</th>
                                <th>Units</th>
                                <th>Day</th>
                                <th>Time</th>
                                <th>Room</th>
                                <th>Instructor</th>
                                <th>Type</th>
                            </tr>
                        </thead>
                        <tbody>`;
    
    subjects.forEach(subject => {
        html += `
            <tr>
                <td><strong>${subject.subject_code}</strong></td>
                <td>${subject.subject_name}</td>
                <td>${subject.units}</td>
                <td>${subject.day_of_week ? subject.day_of_week.charAt(0).toUpperCase() + subject.day_of_week.slice(1) : 'TBA'}</td>
                <td>${subject.start_time && subject.end_time ? subject.start_time + ' - ' + subject.end_time : 'TBA'}</td>
                <td>${subject.room || 'TBA'}</td>
                <td>${subject.instructor || 'TBA'}</td>
                <td><span class="badge bg-secondary">${subject.class_type || 'Lecture'}</span></td>
            </tr>`;
    });
    
    html += `
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-md-4">
                <h6>Enrolled Students</h6>
                <div class="card" style="max-height: 350px; overflow-y: auto;">
                    <div class="card-body p-2">`;
    
    if (students.length > 0) {
        students.forEach((student, index) => {
            html += `
                <div class="d-flex justify-content-between align-items-center p-2 mb-1 bg-light rounded">
                    <div>
                        <div class="fw-bold">${student.first_name} ${student.last_name}</div>
                        <small class="text-muted">${student.student_id} • ${student.course} ${student.year_level}</small>
                    </div>
                    <span class="badge bg-success">Enrolled</span>
                </div>`;
        });
    } else {
        html += '<div class="text-center text-muted py-4"><i class="bi bi-people"></i><br>No students enrolled yet.</div>';
    }
    
    html += `
                    </div>
                </div>
            </div>
        </div>`;
    
    return html;
}

function editSection() {
    // Get the current section ID from the modal
    const modalTitle = document.getElementById('sectionModalTitle').textContent;
    const sectionMatch = modalTitle.match(/Section (\w+)/);
    
    if (!sectionMatch) {
        alert('Unable to determine section to edit');
        return;
    }
    
    // Close the view modal and open edit modal
    const viewModal = bootstrap.Modal.getInstance(document.getElementById('viewSectionModal'));
    viewModal.hide();
    
    // Get section ID from the current data
    const currentSectionId = window.currentSectionId; // We'll set this when viewing
    
    if (currentSectionId) {
        showEditSectionModal(currentSectionId);
    } else {
        alert('Section ID not found');
    }
}

function showEditSectionModal(sectionId) {
    // Store the section ID for editing
    window.editingSectionId = sectionId;
    
    // Show loading state
    const modal = new bootstrap.Modal(document.getElementById('editSectionModal'));
    const modalBody = document.getElementById('editSectionModalBody');
    const modalTitle = document.getElementById('editSectionModalTitle');
    
    modalTitle.textContent = 'Loading Section for Editing...';
    modalBody.innerHTML = '<div class="text-center"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div></div>';
    modal.show();
    
    // Fetch section details for editing
    fetch('get_section_details.php?section_id=' + sectionId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                modalTitle.textContent = `Edit Section ${data.section.section_name} - ${data.section.course_name}`;
                modalBody.innerHTML = generateEditSectionHTML(data);
                initializeEditForm();
            } else {
                modalTitle.textContent = 'Error';
                modalBody.innerHTML = '<div class="alert alert-danger">Error loading section: ' + data.message + '</div>';
            }
        })
        .catch(error => {
            modalTitle.textContent = 'Error';
            modalBody.innerHTML = '<div class="alert alert-danger">Error loading section: ' + error.message + '</div>';
        });
}

function generateEditSectionHTML(data) {
    const section = data.section;
    const subjects = data.subjects;
    
    let html = `
        <form id="editSectionForm">
            <input type="hidden" name="action" value="update_section">
            <input type="hidden" name="section_id" value="${section.id}">
            
            <div class="row mb-3">
                <div class="col-md-3">
                    <label class="form-label">Section Name</label>
                    <input type="text" class="form-control" name="section_name" value="${section.section_name}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Academic Year</label>
                    <input type="text" class="form-control" name="academic_year" value="${section.academic_year}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Max Capacity</label>
                    <input type="number" class="form-control" name="max_capacity" value="${section.max_capacity}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select class="form-select" name="status" required>
                        <option value="active" ${section.status === 'active' ? 'selected' : ''}>Active</option>
                        <option value="inactive" ${section.status === 'inactive' ? 'selected' : ''}>Inactive</option>
                    </select>
                </div>
            </div>
            
            <hr>
            <h6>Subject Schedules</h6>
            <div id="editSubjectsContainer">`;
    
    subjects.forEach((subject, index) => {
        html += `
            <div class="subject-edit-row border rounded p-3 mb-3">
                <input type="hidden" name="subjects[${index}][id]" value="${subject.id || ''}">
                <input type="hidden" name="subjects[${index}][subject_code]" value="${subject.subject_code}">
                
                <div class="row">
                    <div class="col-md-3">
                        <label class="form-label">Subject</label>
                        <input type="text" class="form-control" value="${subject.subject_code} - ${subject.subject_name}" readonly>
                        <input type="hidden" name="subjects[${index}][subject_name]" value="${subject.subject_name}">
                        <input type="hidden" name="subjects[${index}][units]" value="${subject.units}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Day</label>
                        <select class="form-select" name="subjects[${index}][day_of_week]" required>
                            <option value="">Select Day</option>
                            <option value="monday" ${subject.day_of_week === 'monday' ? 'selected' : ''}>Monday</option>
                            <option value="tuesday" ${subject.day_of_week === 'tuesday' ? 'selected' : ''}>Tuesday</option>
                            <option value="wednesday" ${subject.day_of_week === 'wednesday' ? 'selected' : ''}>Wednesday</option>
                            <option value="thursday" ${subject.day_of_week === 'thursday' ? 'selected' : ''}>Thursday</option>
                            <option value="friday" ${subject.day_of_week === 'friday' ? 'selected' : ''}>Friday</option>
                            <option value="saturday" ${subject.day_of_week === 'saturday' ? 'selected' : ''}>Saturday</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Start Time</label>
                        <input type="time" class="form-control" name="subjects[${index}][start_time]" value="${subject.start_time || ''}" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">End Time</label>
                        <input type="time" class="form-control" name="subjects[${index}][end_time]" value="${subject.end_time || ''}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Room</label>
                        <input type="text" class="form-control" name="subjects[${index}][room]" value="${subject.room || ''}" required>
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-md-4">
                        <label class="form-label">Instructor</label>
                        <input type="text" class="form-control" name="subjects[${index}][instructor]" value="${subject.instructor || ''}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Instructor Email</label>
                        <input type="email" class="form-control" name="subjects[${index}][instructor_email]" value="${subject.instructor_email || ''}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Class Type</label>
                        <select class="form-select" name="subjects[${index}][class_type]" required>
                            <option value="lecture" ${subject.class_type === 'lecture' ? 'selected' : ''}>Lecture</option>
                            <option value="laboratory" ${subject.class_type === 'laboratory' ? 'selected' : ''}>Laboratory</option>
                            <option value="both" ${subject.class_type === 'both' ? 'selected' : ''}>Both</option>
                        </select>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label">&nbsp;</label>
                        <button type="button" class="btn btn-danger btn-sm d-block" onclick="removeSubject(this)">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            </div>`;
    });
    
    html += `
            </div>
            
            <div class="text-end">
                <button type="button" class="btn btn-secondary me-2" onclick="addNewSubject()">
                    <i class="bi bi-plus"></i> Add Subject
                </button>
            </div>
        </form>`;
    
    return html;
}

function initializeEditForm() {
    // Add form submission handler
    document.getElementById('editSectionForm').addEventListener('submit', function(e) {
        e.preventDefault();
        saveSection();
    });
}

function saveSection() {
    const form = document.getElementById('editSectionForm');
    const formData = new FormData(form);
    
    // Show loading state
    const saveBtn = document.getElementById('saveSectionBtn');
    const originalText = saveBtn.innerHTML;
    saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving...';
    saveBtn.disabled = true;
    
    fetch('manage_sections.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        // Close modal and refresh page to show changes
        const modal = bootstrap.Modal.getInstance(document.getElementById('editSectionModal'));
        modal.hide();
        
        // Show success message and reload
        alert('Section updated successfully!');
        window.location.reload();
    })
    .catch(error => {
        alert('Error saving section: ' + error.message);
        saveBtn.innerHTML = originalText;
        saveBtn.disabled = false;
    });
}

function removeSubject(button) {
    if (confirm('Are you sure you want to remove this subject from the section?')) {
        button.closest('.subject-edit-row').remove();
    }
}

function addNewSubject() {
    // Get current section course information from the form
    const editForm = document.getElementById('editSectionForm');
    const sectionId = editForm.querySelector('input[name="section_id"]').value;
    
    if (!sectionId) {
        alert('Section ID not found');
        return;
    }
    
    // Show inline subject selection form
    showInlineSubjectForm();
}

function showInlineSubjectForm() {
    // Check if form is already visible
    if (document.getElementById('inlineAddSubjectForm')) {
        alert('Subject addition form is already open');
        return;
    }
    
    // Create inline form HTML
    const formHTML = `
        <div id="inlineAddSubjectForm" class="border rounded p-3 mb-3" style="border-color: #007bff !important; background-color: #f8f9ff;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0"><i class="bi bi-plus-circle text-primary"></i> Add New Subject</h6>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="cancelAddSubject()">
                    <i class="bi bi-x"></i> Cancel
                </button>
            </div>
            
            <div class="row mb-3">
                <div class="col-md-4">
                    <label class="form-label">Subject Code</label>
                    <input type="text" class="form-control" id="newSubjectCode" placeholder="e.g., CS101" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Subject Name</label>
                    <input type="text" class="form-control" id="newSubjectName" placeholder="e.g., Introduction to Computer Science" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Units</label>
                    <input type="number" class="form-control" id="newSubjectUnits" placeholder="3" min="1" max="6" required>
                </div>
            </div>
            
            <div class="row mb-3">
                <div class="col-md-2">
                    <label class="form-label">Day</label>
                    <select class="form-select" id="newSubjectDay" required>
                        <option value="">Select Day</option>
                        <option value="monday">Monday</option>
                        <option value="tuesday">Tuesday</option>
                        <option value="wednesday">Wednesday</option>
                        <option value="thursday">Thursday</option>
                        <option value="friday">Friday</option>
                        <option value="saturday">Saturday</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Start Time</label>
                    <input type="time" class="form-control" id="newSubjectStartTime" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">End Time</label>
                    <input type="time" class="form-control" id="newSubjectEndTime" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Room</label>
                    <input type="text" class="form-control" id="newSubjectRoom" placeholder="Room 101" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Class Type</label>
                    <select class="form-select" id="newSubjectType" required>
                        <option value="lecture">Lecture</option>
                        <option value="laboratory">Laboratory</option>
                        <option value="both">Both</option>
                    </select>
                </div>
            </div>
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Instructor</label>
                    <input type="text" class="form-control" id="newSubjectInstructor" placeholder="Prof. Name" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Instructor Email</label>
                    <input type="email" class="form-control" id="newSubjectEmail" placeholder="instructor@ncst.edu.ph">
                </div>
            </div>
            
            <div class="text-end">
                <button type="button" class="btn btn-success" onclick="confirmAddSubject()">
                    <i class="bi bi-plus"></i> Add Subject to Section
                </button>
            </div>
        </div>`;
    
    // Add to the subjects container
    document.getElementById('editSubjectsContainer').insertAdjacentHTML('beforeend', formHTML);
    
    // Focus on the first input
    document.getElementById('newSubjectCode').focus();
}

function cancelAddSubject() {
    const form = document.getElementById('inlineAddSubjectForm');
    if (form) {
        form.remove();
    }
}

function confirmAddSubject() {
    // Get values
    const subjectCode = document.getElementById('newSubjectCode').value.trim();
    const subjectName = document.getElementById('newSubjectName').value.trim();
    const units = document.getElementById('newSubjectUnits').value;
    const day = document.getElementById('newSubjectDay').value;
    const startTime = document.getElementById('newSubjectStartTime').value;
    const endTime = document.getElementById('newSubjectEndTime').value;
    const room = document.getElementById('newSubjectRoom').value.trim();
    const classType = document.getElementById('newSubjectType').value;
    const instructor = document.getElementById('newSubjectInstructor').value.trim();
    const email = document.getElementById('newSubjectEmail').value.trim();
    
    // Validate required fields
    if (!subjectCode || !subjectName || !units || !day || !startTime || !endTime || !room || !classType || !instructor) {
        alert('Please fill in all required fields');
        return;
    }
    
    // Validate time
    if (startTime >= endTime) {
        alert('End time must be after start time');
        return;
    }
    
    // Check for duplicate subject code in current section
    const currentSubjects = getCurrentSectionSubjects();
    if (currentSubjects.includes(subjectCode.toUpperCase())) {
        alert('This subject code is already assigned to this section');
        return;
    }
    
    // Get current subject count for indexing
    const subjectRows = document.querySelectorAll('#editSubjectsContainer .subject-edit-row');
    const newIndex = subjectRows.length;
    
    // Create new subject row HTML
    const newSubjectHTML = `
        <div class="subject-edit-row border rounded p-3 mb-3" style="border-color: #28a745 !important; background-color: #f8fff9;">
            <input type="hidden" name="subjects[${newIndex}][subject_code]" value="${subjectCode.toUpperCase()}">
            <input type="hidden" name="subjects[${newIndex}][subject_name]" value="${subjectName}">
            <input type="hidden" name="subjects[${newIndex}][units]" value="${units}">
            
            <div class="row">
                <div class="col-md-3">
                    <label class="form-label">Subject</label>
                    <input type="text" class="form-control" value="${subjectCode.toUpperCase()} - ${subjectName}" readonly>
                    <small class="text-success"><i class="bi bi-plus-circle"></i> New Subject (${units} units)</small>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Day</label>
                    <select class="form-select" name="subjects[${newIndex}][day_of_week]" required>
                        <option value="monday" ${day === 'monday' ? 'selected' : ''}>Monday</option>
                        <option value="tuesday" ${day === 'tuesday' ? 'selected' : ''}>Tuesday</option>
                        <option value="wednesday" ${day === 'wednesday' ? 'selected' : ''}>Wednesday</option>
                        <option value="thursday" ${day === 'thursday' ? 'selected' : ''}>Thursday</option>
                        <option value="friday" ${day === 'friday' ? 'selected' : ''}>Friday</option>
                        <option value="saturday" ${day === 'saturday' ? 'selected' : ''}>Saturday</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Start Time</label>
                    <input type="time" class="form-control" name="subjects[${newIndex}][start_time]" value="${startTime}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">End Time</label>
                    <input type="time" class="form-control" name="subjects[${newIndex}][end_time]" value="${endTime}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Room</label>
                    <input type="text" class="form-control" name="subjects[${newIndex}][room]" value="${room}" required>
                </div>
            </div>
            <div class="row mt-2">
                <div class="col-md-4">
                    <label class="form-label">Instructor</label>
                    <input type="text" class="form-control" name="subjects[${newIndex}][instructor]" value="${instructor}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Instructor Email</label>
                    <input type="email" class="form-control" name="subjects[${newIndex}][instructor_email]" value="${email}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Class Type</label>
                    <select class="form-select" name="subjects[${newIndex}][class_type]" required>
                        <option value="lecture" ${classType === 'lecture' ? 'selected' : ''}>Lecture</option>
                        <option value="laboratory" ${classType === 'laboratory' ? 'selected' : ''}>Laboratory</option>
                        <option value="both" ${classType === 'both' ? 'selected' : ''}>Both</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <label class="form-label">&nbsp;</label>
                    <button type="button" class="btn btn-danger btn-sm d-block" onclick="removeSubject(this)">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
        </div>`;
    
    // Remove the add form
    document.getElementById('inlineAddSubjectForm').remove();
    
    // Add the new subject row
    document.getElementById('editSubjectsContainer').insertAdjacentHTML('beforeend', newSubjectHTML);
    
    // Show success message
    const successAlert = document.createElement('div');
    successAlert.className = 'alert alert-success alert-dismissible fade show';
    successAlert.innerHTML = `
        <i class="bi bi-check-circle"></i> Subject "${subjectCode.toUpperCase()} - ${subjectName}" added successfully! Remember to save the section to apply changes.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.getElementById('editSectionModalBody').insertBefore(successAlert, document.getElementById('editSectionModalBody').firstChild);
    
    // Auto-dismiss alert after 5 seconds
    setTimeout(() => {
        if (successAlert.parentNode) {
            successAlert.remove();
        }
    }, 5000);
}

function getCurrentSectionSubjects() {
    const currentSubjects = [];
    const subjectRows = document.querySelectorAll('#editSubjectsContainer .subject-edit-row');
    
    subjectRows.forEach(row => {
        const subjectCodeInput = row.querySelector('input[name*="[subject_code]"]');
        if (subjectCodeInput && subjectCodeInput.value) {
            currentSubjects.push(subjectCodeInput.value.toUpperCase());
        }
    });
    
    return currentSubjects;
}
</script>

</body>
</html>
