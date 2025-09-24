<?php
session_start();
require_once 'db_connection.php';

// Get all courses for dropdown
$courses_query = "SELECT * FROM courses WHERE status = 'active' ORDER BY course_name";
$courses_result = $conn->query($courses_query);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action']) && $_POST['action'] == 'create_subject') {
        // Validate required fields
        $required_fields = ['subject_code', 'subject_name', 'units', 'course_code', 'year_level', 'semester'];
        $missing_fields = [];
        
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                $missing_fields[] = $field;
            }
        }
        
        if (!empty($missing_fields)) {
            $error_message = "Missing required fields: " . implode(', ', $missing_fields);
        } else {
            // Check if subject code already exists
            $check_stmt = $conn->prepare("SELECT id FROM subjects WHERE subject_code = ?");
            $check_stmt->bind_param("s", $_POST['subject_code']);
            $check_stmt->execute();
            $existing = $check_stmt->get_result();
            
            if ($existing->num_rows > 0) {
                $error_message = "Subject code '{$_POST['subject_code']}' already exists.";
            } else {
                try {
                    $subject_stmt = $conn->prepare("
                        INSERT INTO subjects (subject_code, subject_name, units, prerequisite, course_code, year_level, semester, status) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'active')
                    ");
                    $subject_stmt->bind_param("ssissss", 
                        $_POST['subject_code'],
                        $_POST['subject_name'],
                        $_POST['units'],
                        $_POST['prerequisite'],
                        $_POST['course_code'],
                        $_POST['year_level'],
                        $_POST['semester']
                    );
                    $subject_stmt->execute();
                    $success_message = "Subject created successfully!";
                } catch (Exception $e) {
                    $error_message = "Error creating subject: " . $e->getMessage();
                }
            }
        }
    }
    
    // Handle subject update
    else if (isset($_POST['action']) && $_POST['action'] == 'update_subject') {
        try {
            $subject_id = (int)$_POST['subject_id'];
            $update_stmt = $conn->prepare("
                UPDATE subjects 
                SET subject_name = ?, units = ?, prerequisite = ?, course_code = ?, year_level = ?, semester = ?, status = ?
                WHERE id = ?
            ");
            $update_stmt->bind_param("sisssssi", 
                $_POST['subject_name'],
                $_POST['units'],
                $_POST['prerequisite'],
                $_POST['course_code'],
                $_POST['year_level'],
                $_POST['semester'],
                $_POST['status'],
                $subject_id
            );
            $update_stmt->execute();
            $success_message = "Subject updated successfully!";
        } catch (Exception $e) {
            $error_message = "Error updating subject: " . $e->getMessage();
        }
    }
    
    // Handle subject deletion
    else if (isset($_POST['action']) && $_POST['action'] == 'delete_subject') {
        try {
            $subject_id = (int)$_POST['subject_id'];
            
            // Check if subject is being used in any section
            $check_usage_stmt = $conn->prepare("SELECT COUNT(*) as usage_count FROM section_subjects WHERE subject_code = (SELECT subject_code FROM subjects WHERE id = ?)");
            $check_usage_stmt->bind_param("i", $subject_id);
            $check_usage_stmt->execute();
            $usage_result = $check_usage_stmt->get_result();
            $usage = $usage_result->fetch_assoc();
            
            if ($usage['usage_count'] > 0) {
                $error_message = "Cannot delete subject. It is currently being used in {$usage['usage_count']} section(s).";
            } else {
                $delete_stmt = $conn->prepare("DELETE FROM subjects WHERE id = ?");
                $delete_stmt->bind_param("i", $subject_id);
                $delete_stmt->execute();
                $success_message = "Subject deleted successfully!";
            }
        } catch (Exception $e) {
            $error_message = "Error deleting subject: " . $e->getMessage();
        }
    }
}

// Get existing subjects for display
$existing_subjects_query = "
    SELECT s.*, c.course_name,
           COUNT(ss.id) as section_count
    FROM subjects s 
    JOIN courses c ON s.course_code = c.course_code 
    LEFT JOIN section_subjects ss ON s.subject_code = ss.subject_code 
    GROUP BY s.id 
    ORDER BY s.course_code, s.year_level, s.semester, s.subject_code
";
$existing_subjects = $conn->query($existing_subjects_query);

// Get all subjects for prerequisite dropdown
$prerequisites_query = "SELECT subject_code, subject_name FROM subjects WHERE status = 'active' ORDER BY subject_code";
$prerequisites_result = $conn->query($prerequisites_query);
$prerequisites = [];
while ($prereq = $prerequisites_result->fetch_assoc()) {
    $prerequisites[] = $prereq;
}

// Reset courses result for the form
$courses_result = $conn->query($courses_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Subjects - Admin</title>
    <link rel="stylesheet" href="../CSS/admin_dashboard.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        .main-content {
            margin-left: 260px;
            padding: 30px;
        }
        .modal-lg {
            max-width: 800px;
        }
        .subject-details-table td {
            padding: 0.5rem;
            border: none;
        }
        .subject-details-table td:first-child {
            width: 30%;
            font-weight: 500;
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="dashboard-header">
        <h2><i class="bi bi-book"></i> Manage Subjects</h2>
        <p>Create and manage course subjects and their requirements.</p>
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

    <!-- Create New Subject Form -->
    <div class="card mb-4">
        <div class="card-header">
            <h4><i class="bi bi-plus-circle"></i> Create New Subject</h4>
        </div>
        <div class="card-body">
            <form method="POST" id="subjectForm">
                <input type="hidden" name="action" value="create_subject">
                
                <div class="row mb-3">
                    <div class="col-md-3">
                        <label for="subject_code" class="form-label">Subject Code</label>
                        <input type="text" class="form-control" name="subject_code" id="subject_code" required placeholder="e.g., IT101" style="text-transform: uppercase;">
                    </div>
                    <div class="col-md-6">
                        <label for="subject_name" class="form-label">Subject Name</label>
                        <input type="text" class="form-control" name="subject_name" id="subject_name" required placeholder="e.g., Introduction to Programming">
                    </div>
                    <div class="col-md-3">
                        <label for="units" class="form-label">Units</label>
                        <input type="number" class="form-control" name="units" id="units" required min="1" max="6" value="3">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label for="course_code" class="form-label">Course</label>
                        <select class="form-select" name="course_code" id="course_code" required>
                            <option value="">Select Course</option>
                            <?php while ($course = $courses_result->fetch_assoc()): ?>
                                <option value="<?php echo $course['course_code']; ?>"><?php echo $course['course_name']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="year_level" class="form-label">Year Level</label>
                        <select class="form-select" name="year_level" id="year_level" required>
                            <option value="">Select Year</option>
                            <option value="1st">1st Year</option>
                            <option value="2nd">2nd Year</option>
                            <option value="3rd">3rd Year</option>
                            <option value="4th">4th Year</option>
                            <option value="5th">5th Year</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="semester" class="form-label">Semester</label>
                        <select class="form-select" name="semester" id="semester" required>
                            <option value="">Select Semester</option>
                            <option value="1st">1st Semester</option>
                            <option value="2nd">2nd Semester</option>
                            <option value="summer">Summer</option>
                        </select>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-12">
                        <label for="prerequisite" class="form-label">Prerequisite (Optional)</label>
                        <select class="form-select" name="prerequisite" id="prerequisite">
                            <option value="">No Prerequisite</option>
                            <?php foreach ($prerequisites as $prereq): ?>
                                <option value="<?php echo $prereq['subject_code']; ?>">
                                    <?php echo $prereq['subject_code'] . ' - ' . $prereq['subject_name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="text-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Create Subject
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Existing Subjects -->
    <div class="card">
        <div class="card-header">
            <h4><i class="bi bi-list"></i> Existing Subjects</h4>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Subject Code</th>
                            <th>Subject Name</th>
                            <th>Course</th>
                            <th>Year</th>
                            <th>Semester</th>
                            <th>Units</th>
                            <th>Prerequisite</th>
                            <th>Sections</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($subject = $existing_subjects->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($subject['subject_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($subject['subject_name']); ?></td>
                                <td><?php echo htmlspecialchars($subject['course_name']); ?></td>
                                <td><?php echo htmlspecialchars($subject['year_level']); ?></td>
                                <td><?php echo htmlspecialchars($subject['semester']); ?></td>
                                <td><?php echo $subject['units']; ?></td>
                                <td>
                                    <?php if ($subject['prerequisite']): ?>
                                        <span class="badge bg-info"><?php echo $subject['prerequisite']; ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">None</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-secondary"><?php echo $subject['section_count']; ?> sections</span></td>
                                <td>
                                    <span class="badge bg-<?php echo $subject['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                        <?php echo ucfirst($subject['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary me-1" onclick="editSubject(<?php echo $subject['id']; ?>)">
                                        <i class="bi bi-pencil"></i> Edit
                                    </button>
                                    <?php if ($subject['section_count'] == 0): ?>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteSubject(<?php echo $subject['id']; ?>, '<?php echo htmlspecialchars($subject['subject_code']); ?>')">
                                            <i class="bi bi-trash"></i> Delete
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Edit Subject Modal -->
<div class="modal fade" id="editSubjectModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editSubjectModalTitle">Edit Subject</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="editSubjectModalBody">
                <!-- Edit form will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveSubject()">
                    <i class="bi bi-save"></i> Save Changes
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteSubjectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete Subject</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete subject <strong id="deleteSubjectCode"></strong>?</p>
                <p class="text-danger"><i class="bi bi-exclamation-triangle"></i> This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" id="deleteSubjectForm" style="display: inline;">
                    <input type="hidden" name="action" value="delete_subject">
                    <input type="hidden" name="subject_id" id="deleteSubjectId">
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash"></i> Delete Subject
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Auto-uppercase subject code
document.getElementById('subject_code').addEventListener('input', function() {
    this.value = this.value.toUpperCase();
});

function editSubject(subjectId) {
    // Show loading state
    const modal = new bootstrap.Modal(document.getElementById('editSubjectModal'));
    const modalBody = document.getElementById('editSubjectModalBody');
    const modalTitle = document.getElementById('editSubjectModalTitle');
    
    modalTitle.textContent = 'Loading Subject...';
    modalBody.innerHTML = '<div class="text-center"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div></div>';
    modal.show();
    
    // Fetch subject details
    fetch('get_subject_details.php?subject_id=' + subjectId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                modalTitle.textContent = `Edit Subject: ${data.subject.subject_code}`;
                modalBody.innerHTML = generateEditSubjectHTML(data.subject, data.courses, data.prerequisites);
            } else {
                modalTitle.textContent = 'Error';
                modalBody.innerHTML = '<div class="alert alert-danger">Error loading subject: ' + data.message + '</div>';
            }
        })
        .catch(error => {
            modalTitle.textContent = 'Error';
            modalBody.innerHTML = '<div class="alert alert-danger">Error loading subject: ' + error.message + '</div>';
        });
}

function generateEditSubjectHTML(subject, courses, prerequisites) {
    let html = `
        <form id="editSubjectForm">
            <input type="hidden" name="action" value="update_subject">
            <input type="hidden" name="subject_id" value="${subject.id}">
            
            <div class="row mb-3">
                <div class="col-md-4">
                    <label class="form-label">Subject Code</label>
                    <input type="text" class="form-control" value="${subject.subject_code}" readonly style="background-color: #f8f9fa;">
                    <small class="text-muted">Subject code cannot be changed</small>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Subject Name</label>
                    <input type="text" class="form-control" name="subject_name" value="${subject.subject_name}" required>
                </div>
            </div>
            
            <div class="row mb-3">
                <div class="col-md-3">
                    <label class="form-label">Units</label>
                    <input type="number" class="form-control" name="units" value="${subject.units}" required min="1" max="6">
                </div>
                <div class="col-md-9">
                    <label class="form-label">Course</label>
                    <select class="form-select" name="course_code" required>`;
    
    courses.forEach(course => {
        html += `<option value="${course.course_code}" ${course.course_code === subject.course_code ? 'selected' : ''}>${course.course_name}</option>`;
    });
    
    html += `
                    </select>
                </div>
            </div>
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Year Level</label>
                    <select class="form-select" name="year_level" required>
                        <option value="1st" ${subject.year_level === '1st' ? 'selected' : ''}>1st Year</option>
                        <option value="2nd" ${subject.year_level === '2nd' ? 'selected' : ''}>2nd Year</option>
                        <option value="3rd" ${subject.year_level === '3rd' ? 'selected' : ''}>3rd Year</option>
                        <option value="4th" ${subject.year_level === '4th' ? 'selected' : ''}>4th Year</option>
                        <option value="5th" ${subject.year_level === '5th' ? 'selected' : ''}>5th Year</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Semester</label>
                    <select class="form-select" name="semester" required>
                        <option value="1st" ${subject.semester === '1st' ? 'selected' : ''}>1st Semester</option>
                        <option value="2nd" ${subject.semester === '2nd' ? 'selected' : ''}>2nd Semester</option>
                        <option value="summer" ${subject.semester === 'summer' ? 'selected' : ''}>Summer</option>
                    </select>
                </div>
            </div>
            
            <div class="row mb-3">
                <div class="col-md-8">
                    <label class="form-label">Prerequisite</label>
                    <select class="form-select" name="prerequisite">
                        <option value="">No Prerequisite</option>`;
    
    prerequisites.forEach(prereq => {
        html += `<option value="${prereq.subject_code}" ${prereq.subject_code === subject.prerequisite ? 'selected' : ''}>${prereq.subject_code} - ${prereq.subject_name}</option>`;
    });
    
    html += `
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Status</label>
                    <select class="form-select" name="status" required>
                        <option value="active" ${subject.status === 'active' ? 'selected' : ''}>Active</option>
                        <option value="inactive" ${subject.status === 'inactive' ? 'selected' : ''}>Inactive</option>
                    </select>
                </div>
            </div>
        </form>`;
    
    return html;
}

function saveSubject() {
    const form = document.getElementById('editSubjectForm');
    const formData = new FormData(form);
    
    fetch('manage_subjects.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        // Close modal and refresh page
        const modal = bootstrap.Modal.getInstance(document.getElementById('editSubjectModal'));
        modal.hide();
        window.location.reload();
    })
    .catch(error => {
        alert('Error saving subject: ' + error.message);
    });
}

function deleteSubject(subjectId, subjectCode) {
    document.getElementById('deleteSubjectId').value = subjectId;
    document.getElementById('deleteSubjectCode').textContent = subjectCode;
    
    const modal = new bootstrap.Modal(document.getElementById('deleteSubjectModal'));
    modal.show();
}
</script>

</body>
</html>
