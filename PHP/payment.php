<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'db_connection.php';

// ========== Fetch the same student/schedule data as regform.php ==========

$academicYear = '2025-2026';
$semester = '1st Semester';
$isStudentLogin = isset($_SESSION['student_id']);
$effectiveId = $isStudentLogin ? $_SESSION['student_id'] : $_SESSION['application_id'];
$firstName = $_SESSION['first_name'] ?? '';
$lastName = $_SESSION['last_name'] ?? '';
$enrollmentStatus = 'not_enrolled';
$section = 'N/A';
$course = null;
$yearLevel = null;
$student = null;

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
    $enrollmentStatus = 'admission_approved';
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
        $additionalData = json_decode($row['additional_data'], true);
        $student = [
            'student_id'      => $effectiveId,
            'first_name'      => $firstName,
            'last_name'       => $lastName,
            'middle_name'     => $row['middle_name'] ?? ($additionalData['middleName'] ?? ''),
            'course'          => $row['course'] ?? 'N/A',
            'year_level'      => $row['year_level'] ?? 'N/A',
            'address'         => $additionalData['completeAddress'] ?? '',
            'contact_number'  => $additionalData['phoneNumber'] ?? '',
            'gender'          => $additionalData['gender'] ?? '',
        ];
    }
    $stmt->close();
}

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

if ($enrollmentStatus !== 'enrolled') {
    $_SESSION['not_enrolled_message'] = "You must be enrolled to access your Certificate of Registration.";
    header("Location: student_dashboard.php");
    exit();
}

$studentId = $effectiveId;
$schedStmt = $conn->prepare("
    SELECT
        ss.subject_code,
        ss.subject_name,
        ss.units,
        ss.class_type,
        sse.section,
        ss.day_of_week,
        ss.start_time,
        ss.end_time,
        ss.instructor,
        ss.room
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
$laboratoryFee = 0;
$schedRows = [];
while ($row = $schedResult->fetch_assoc()) {
    $schedRows[] = $row;
    $totalUnits += (int)$row['units'];
    if (strtolower($row['class_type']) === 'laboratory') {
        $laboratoryFee += 500; // Fee per laboratory subject
    }
}

// ===== Tuition Fee Computation =====
$tuitionPerUnit = 1000; // Example: ₱1000 per unit
$miscellaneousFee = 3500; // Example fixed fee
$tuitionFee = $totalUnits * $tuitionPerUnit;
$totalPayable = $tuitionFee + $miscellaneousFee + $laboratoryFee;

// ==================================================================
// ===== VVVV NEW CODE BLOCK to pre-fetch existing queue number and calculate payment date VVVV =====
// ==================================================================
$existingQueueNumber = null;
$paymentDate = null;
$queueStmt = $conn->prepare("
    SELECT queue_number, payment_due_date
    FROM student_enrollments
    WHERE student_id = ? AND academic_year = ? AND semester = ?
");
$queueStmt->bind_param("sss", $studentId, $academicYear, $semester);
$queueStmt->execute();
$queueResult = $queueStmt->get_result();
if ($queueRow = $queueResult->fetch_assoc()) {
    // Check if a queue number was already generated
    $existingQueueNumber = $queueRow['queue_number'];
    $paymentDate = $queueRow['payment_due_date'];
}
$queueStmt->close();

// If there's no existing payment date, calculate a new one.
// The payment date should be 3 days after the current date.
if (!$paymentDate) {
    $paymentDate = date('F j, Y', strtotime('+3 days'));
}
// ==================================================================
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Payment & Certificate of Registration</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body { font-family: 'Segoe UI', sans-serif; background-color: #f0f6ff; color: #002b5c; padding: 30px; }
    .certificate { background: white; padding: 40px 50px; border-radius: 10px; border: 2px solid #cce0ff; box-shadow: 0 8px 20px rgba(0,0,0,0.08); max-width: 1150px; margin: auto; }
    .school-header { text-align: center; border-bottom: 3px solid #ffc107; padding-bottom: 10px; margin-bottom: 30px; }
    .school-header h4 { font-weight: 700; color: #00509e; }
    .certificate-title { background: #00509e; color: white; text-align: center; font-weight: bold; font-size: 1.6rem; padding: 15px; border-radius: 6px; margin-bottom: 30px; }
    .info-row { display: flex; flex-wrap: wrap; margin-bottom: 20px; }
    .info-col { flex: 0 0 33.333%; padding: 5px 10px; font-size: 0.95rem; }
    .info-label { font-weight: 600; color: #004080; }
    .table thead { background-color: #004080; color: white; }
    .table tfoot td { background-color: #fff3cd; color: #333; font-weight: bold; }
</style>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</head>
<body>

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
        <div class="info-col"><span class="info-label">Address:</span> <?= htmlspecialchars($student['address']) ?></div>
        <div class="info-col"><span class="info-label">Contact:</span> <?= htmlspecialchars($student['contact_number']) ?></div>
        <div class="info-col"><span class="info-label">Gender:</span> <?= htmlspecialchars($student['gender']) ?></div>
        <div class="info-col"><span class="info-label">Semester:</span> <?= $semester ?></div>
        <div class="info-col"><span class="info-label">S.Y.:</span> <?= $academicYear ?></div>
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
                <?php if (!empty($schedRows)): ?>
                    <?php foreach ($schedRows as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['subject_code']) ?></td>
                            <td><?= htmlspecialchars($row['subject_name']) ?></td>
                            <td><?= htmlspecialchars($row['units']) ?></td>
                            <td><?= htmlspecialchars($row['class_type']) ?></td>
                            <td><?= htmlspecialchars($row['day_of_week'] ?: 'TBA') ?></td>
                            <td><?= htmlspecialchars($row['start_time']) ?></td>
                            <td><?= htmlspecialchars($row['end_time']) ?></td>
                            <td><?= htmlspecialchars($row['section']) ?></td>
                            <td><?= htmlspecialchars($row['room']) ?></td>
                            <td><?= htmlspecialchars($row['instructor']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="10" class="text-muted">No enrolled subjects found.</td></tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3">Total Units</td>
                    <td colspan="7"><?= $totalUnits ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <div class="certificate-title">PAYMENT SUMMARY</div>
<table class="table table-bordered text-center">
    <thead>
        <tr>
            <th>Fee Description</th>
            <th>Amount (₱)</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Tuition Fee (<?= $totalUnits ?> units × ₱<?= number_format($tuitionPerUnit) ?>)</td>
            <td><?= number_format($tuitionFee, 2) ?></td>
        </tr>
        <tr>
            <td>Miscellaneous Fees</td>
            <td><?= number_format($miscellaneousFee, 2) ?></td>
        </tr>
        <tr>
            <td>Laboratory Fees</td>
            <td><?= number_format($laboratoryFee, 2) ?></td>
        </tr>
    </tbody>
    <tfoot>
        <tr>
            <th>Total Payable</th>
            <th id="totalPayableDisplay"><?= number_format($totalPayable, 2) ?></th>
        </tr>
    </tfoot>
</table>

<div class="mt-4 p-3" style="background-color:#f8f9fa; border-radius:8px; border:1px solid #cce0ff;">
    <h5 class="mb-3" style="color:#004080; font-weight:600;">Choose Payment Method:</h5>
    
    <div class="form-check mb-2">
        <input class="form-check-input" type="radio" name="payment_method" id="onsitePayment" value="onsite">
        <label class="form-check-label" for="onsitePayment">
            Onsite Payment <small class="text-muted">(Pay at the cashier's office)</small>
        </label>
    </div>

    <!-- Online -->
<div class="form-check mb-2">
    <input class="form-check-input" type="radio" name="payment_method" id="onlinePayment" value="online">
    <label class="form-check-label" for="onlinePayment">
        Online Payment <small class="text-muted">(GCash, Bank Transfer, etc.)</small>
    </label>
</div>

<!-- Sub-options for Online -->
<div id="onlineOptions" class="ms-4 mt-2" style="display:none;">
    <div class="form-check">
        <input class="form-check-input" type="radio" name="online_option" id="fullPayment" value="full">
        <label class="form-check-label" for="fullPayment">Full Payment</label>
    </div>

    <div class="form-check mt-1">
        <input class="form-check-input" type="radio" name="online_option" id="installmentPayment" value="installments">
        <label class="form-check-label" for="installmentPayment">
            Installments (₱3,000 min. downpayment + ₱1,000 installment fee)
        </label>
    </div>

    <!-- ✅ Input field tied to Installments -->
    <div id="downpaymentField" class="mt-2 ms-3" style="display:none;">
        <label for="downpaymentInput" class="form-label">Enter Downpayment Amount:</label>
        <input type="number" class="form-control" id="downpaymentInput" 
               name="downpayment_amount" min="3000" placeholder="3000" disabled>
        <small class="text-muted">Minimum ₱3,000 required.</small>
    </div>
</div>


    
   
</div>

<div class="mt-4 text-center">
    <form id="paymentForm" action="process_payment.php" method="POST">
        <input type="hidden" name="student_id" value="<?= htmlspecialchars($student['student_id']) ?>">
        <input type="hidden" name="total_amount" id="totalAmountInput" value="<?= $totalPayable ?>">
        <input type="hidden" name="payment_method_selected" id="paymentMethodSelected">
        <input type="hidden" name="online_option_selected" id="onlineOptionSelected">
        <input type="hidden" name="downpayment_amount_sent" id="downpaymentAmountInput">
        
        <button type="submit" 
                class="btn btn-warning btn-lg px-5" 
                style="font-weight:600;" 
                id="settlePaymentBtn" 
                disabled>
            💳 Settle Payment
        </button>
    </form>
</div>


<div class="modal fade" id="confirmOnsiteModal" tabindex="-1" aria-labelledby="confirmOnsiteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="confirmOnsiteModalLabel">Confirm Onsite Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <p>You have selected **Onsite Payment**.</p>
                <p>A specific payment date and a queue number will be generated for you to pay at the Treasury Office.</p>
                <p>Please make sure to **save your queue number** by taking a screenshot or writing it down.</p>
                <p class="fw-bold text-danger">Do you want to proceed?</p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="confirmProceedBtn">Proceed</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="onsitePaymentModal" tabindex="-1" aria-labelledby="onsitePaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="onsitePaymentModalLabel">Onsite Payment Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <p>Your queue number and payment date have been generated.</p>
                <div class="p-3 my-3" style="background-color: #f8f9fa; border-radius: 8px;">
                    <h3 class="mb-0" style="font-weight: 700;">Queue Number: <span id="queueNumberDisplay" class="text-danger"></span></h3>
                    <p class="mt-2 text-muted">Please present this number at the treasury office.</p>
                </div>
                <div class="p-3 my-3" style="background-color: #f8f9fa; border-radius: 8px;">
                    <h5 class="mb-0">Payment Date: <span id="paymentDateDisplay" class="text-primary"></span></h5>
                    <p class="mt-2 text-muted">You are scheduled to pay on this date.</p>
                </div>
                <p class="mt-3">
                    <strong>Please save this information by taking a screenshot or writing it down.</strong>
                    You can find this information on your Certificate of Registration.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const onsitePaymentRadio = document.getElementById('onsitePayment');
        const onlinePaymentRadio = document.getElementById('onlinePayment');
        const installmentPaymentRadio = document.getElementById('installmentPayment');
        
        const paymentForm = document.getElementById('paymentForm');
        const settlePaymentBtn = document.getElementById('settlePaymentBtn');
        const downpaymentInput = document.getElementById('downpaymentInput');
        const downpaymentAmountInput = document.getElementById('downpaymentAmountInput'); // New
        const totalAmountInput = document.getElementById('totalAmountInput');

        const confirmOnsiteModal = new bootstrap.Modal(document.getElementById('confirmOnsiteModal'));
        const onsitePaymentModal = new bootstrap.Modal(document.getElementById('onsitePaymentModal'));
        const confirmProceedBtn = document.getElementById('confirmProceedBtn');
        const studentId = "<?= $studentId ?>";
        const existingQueueNumber = <?= json_encode($existingQueueNumber) ?>;
        const paymentDate = "<?= htmlspecialchars($paymentDate) ?>";
        
        const baseTotal = <?= $totalPayable ?>;

        document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
            radio.addEventListener('change', () => {
                settlePaymentBtn.disabled = false;
                if (onlinePaymentRadio.checked) {
                    document.getElementById('onlineOptions').style.display = 'block';
                } else {
                    document.getElementById('onlineOptions').style.display = 'none';
                    document.querySelectorAll('input[name="online_option"]').forEach(opt => opt.checked = false);
                    document.getElementById('downpaymentField').style.display = 'none';
                    downpaymentInput.disabled = true;
                    document.getElementById('totalPayableDisplay').textContent = baseTotal.toLocaleString('en-US', { style: 'currency', currency: 'PHP' });
                    totalAmountInput.value = baseTotal;
                    downpaymentAmountInput.value = ''; // Reset hidden field
                }
            });
        });

        document.querySelectorAll('input[name="online_option"]').forEach(option => {
            option.addEventListener('change', () => {
                if (installmentPaymentRadio.checked) {
                    document.getElementById('downpaymentField').style.display = 'block';
                    downpaymentInput.disabled = false;
                    const installmentTotal = baseTotal + 1000;
                    document.getElementById('totalPayableDisplay').textContent = installmentTotal.toLocaleString('en-US', { style: 'currency', currency: 'PHP' });
                    totalAmountInput.value = installmentTotal;
                } else {
                    document.getElementById('downpaymentField').style.display = 'none';
                    downpaymentInput.disabled = true;
                    document.getElementById('totalPayableDisplay').textContent = baseTotal.toLocaleString('en-US', { style: 'currency', currency: 'PHP' });
                    totalAmountInput.value = baseTotal;
                    downpaymentAmountInput.value = ''; // Reset hidden field
                }
            });
        });

        // Main form submission logic
        paymentForm.addEventListener('submit', function(event) {
            event.preventDefault();

            if (onlinePaymentRadio.checked) {
                const selectedOption = document.querySelector('input[name="online_option"]:checked');
                if (!selectedOption) {
                    alert("Please select either Full Payment or Installments.");
                    return;
                }
                
                // Set hidden fields with the correct values
                document.getElementById('paymentMethodSelected').value = 'online';
                document.getElementById('onlineOptionSelected').value = selectedOption.value;

                // Client-side validation for downpayment
                if (selectedOption.value === 'installments') {
                    const downpayment = parseInt(downpaymentInput.value);
                    if (isNaN(downpayment) || downpayment < 3000) {
                        alert("Please enter a downpayment of at least ₱3,000.");
                        downpaymentInput.focus();
                        return;
                    }
                    // ✅ This is the key change: update the hidden input
                    downpaymentAmountInput.value = downpayment;
                } else {
                    downpaymentAmountInput.value = ''; // Clear downpayment for full payment
                }
                
                // Now submit the form to the backend
                paymentForm.submit();
            } else {
                if (onsitePaymentRadio.checked) {
                    if (existingQueueNumber) {
                        showOnsitePaymentModal(existingQueueNumber, paymentDate);
                    } else {
                        confirmOnsiteModal.show();
                    }
                } else {
                    alert('Please select a payment method.');
                }
            }
        });

        // Modal confirmation logic (Onsite)
        confirmProceedBtn.addEventListener('click', function() {
            confirmOnsiteModal.hide();
            
            const formData = new FormData();
            formData.append('student_id', studentId);
            
            fetch('generate_onsite_payment.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showOnsitePaymentModal(data.queue_number, data.payment_date);
                } else {
                    alert('Error: ' + (data.error || 'Something went wrong. Please try again.'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        });

        function showOnsitePaymentModal(queueNumber, paymentDate) {
            document.getElementById('queueNumberDisplay').textContent = queueNumber;
            document.getElementById('paymentDateDisplay').textContent = paymentDate;
            onsitePaymentModal.show();
        }
    });
</script>


</body>
</html>