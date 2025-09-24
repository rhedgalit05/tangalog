<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'db_connection.php';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'search_queue') {
        $queueNumber = $_POST['queue_number'];
        
        // Search for the queue number and get student info
        $stmt = $conn->prepare("
            SELECT pq.id, pq.student_id, pq.queue_number, pq.queue_date, 
                   se.payment_status, se.id as enrollment_id
            FROM payment_queue pq
            LEFT JOIN student_enrollments se ON pq.student_id = se.student_id
            WHERE pq.queue_number = ?
        ");
        $stmt->bind_param("i", $queueNumber);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            echo json_encode([
                'success' => true,
                'data' => $row
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'Queue number not found'
            ]);
        }
        $stmt->close();
        exit();
    }
    
    if ($_POST['action'] === 'update_payment') {
        $queueNumber = $_POST['queue_number'];
        $studentId = $_POST['student_id'];
        
        // Update payment status to 'paid'
        $stmt = $conn->prepare("
            UPDATE student_enrollments 
            SET payment_status = 'paid' 
            WHERE student_id = ?
        ");
        $stmt->bind_param("s", $studentId);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Payment status updated successfully'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'Failed to update payment status: ' . $conn->error
            ]);
        }
        $stmt->close();
        exit();
    }
    
    if ($_POST['action'] === 'get_all_queues') {
        // Get all pending queues
        $stmt = $conn->prepare("
            SELECT pq.id, pq.student_id, pq.queue_number, pq.queue_date, 
                   se.payment_status, pq.created_at
            FROM payment_queue pq
            LEFT JOIN student_enrollments se ON pq.student_id = se.student_id
            ORDER BY pq.created_at DESC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $queues = [];
        while ($row = $result->fetch_assoc()) {
            $queues[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'data' => $queues
        ]);
        $stmt->close();
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Queue Management - Admin Panel</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            color: #333;
            overflow-x: hidden;
        }
        
        .main-content {
            margin-left: 270px;
            padding: 0;
            min-height: 100vh;
        }
        
        .page-header {
            background: white;
            padding: 20px 30px;
            border-bottom: 1px solid #e9ecef;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        
        .page-title {
            display: flex;
            align-items: center;
            margin: 0;
        }
        
        .page-title .icon {
            width: 28px;
            height: 28px;
            background: #17a2b8;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
            margin-right: 12px;
        }
        
        .page-title h1 {
            color: #495057;
            font-size: 24px;
            font-weight: 600;
        }
        
        .content-wrapper {
            padding: 30px;
        }
        
        .card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border: 1px solid #e9ecef;
            margin-bottom: 25px;
        }
        
        .card-header {
            padding: 20px 25px;
            border-bottom: 1px solid #e9ecef;
            background: #f8f9fa;
            border-radius: 8px 8px 0 0;
        }
        
        .card-title {
            color: #495057;
            font-size: 18px;
            font-weight: 600;
            margin: 0;
        }
        
        .card-body {
            padding: 25px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #495057;
            font-size: 14px;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #ced4da;
            border-radius: 6px;
            font-size: 14px;
            background: white;
            transition: border-color 0.3s, box-shadow 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #17a2b8;
            box-shadow: 0 0 0 3px rgba(23, 162, 184, 0.1);
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: #17a2b8;
            color: white;
        }
        
        .btn-primary:hover {
            background: #138496;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background: #218838;
        }
        
        .btn-info {
            background: #17a2b8;
            color: white;
        }
        
        .btn-info:hover {
            background: #138496;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 13px;
        }
        
        .student-info {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 6px;
            padding: 20px;
            margin-top: 20px;
        }
        
        .student-info h4 {
            color: #495057;
            margin-bottom: 15px;
            font-size: 16px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #dee2e6;
        }
        
        .info-label {
            font-weight: 500;
            color: #6c757d;
        }
        
        .info-value {
            color: #495057;
            font-weight: 500;
        }
        
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .badge-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .badge-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }
        
        .table th {
            background: #f8f9fa;
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
            color: #495057;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #dee2e6;
        }
        
        .table td {
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
            color: #495057;
            font-size: 14px;
        }
        
        .table tbody tr:hover {
            background: #f8f9fa;
        }
        
        .alert {
            padding: 15px 20px;
            margin-bottom: 20px;
            border-radius: 6px;
            font-weight: 500;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        .hidden {
            display: none;
        }
        
        .loading {
            text-align: center;
            padding: 40px;
            color: #6c757d;
            font-style: italic;
        }
        
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #6c757d;
        }
        
        .queue-number-highlight {
            font-weight: 700;
            color: #17a2b8;
            font-size: 16px;
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
            
            .content-wrapper {
                padding: 15px;
            }
            
            .page-header {
                padding: 15px 20px;
            }
            
            .card-body {
                padding: 20px;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <div class="page-title">
               
                <h1>Treasury</h1>
            </div>
        </div>
        
        <div class="content-wrapper">
            <!-- Search Section -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Search by Queue Number</h2>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label for="queueNumber" class="form-label">Queue Number</label>
                        <input type="number" id="queueNumber" class="form-control" placeholder="Enter 5-digit queue number">
                    </div>
                    <button class="btn btn-primary" onclick="searchQueue()">
                         Search Queue
                    </button>
                    
                    <div id="searchResult" class="hidden"></div>
                </div>
            </div>
            
            <!-- All Queues Section -->
            <div class="card">
                <div class="card-header">
                    <div class="toolbar">
                        <h2 class="card-title">All Payment Queues</h2>
                        <button class="btn btn-info" onclick="loadAllQueues()">
                            🔄 Refresh List
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div id="allQueuesTable">
                        <div class="loading">Click "Refresh List" to load all payment queues</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function searchQueue() {
            const queueNumber = document.getElementById('queueNumber').value;
            const resultDiv = document.getElementById('searchResult');
            
            if (!queueNumber) {
                showAlert('Please enter a queue number', 'danger');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'search_queue');
            formData.append('queue_number', queueNumber);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayStudentInfo(data.data);
                } else {
                    showAlert(data.error, 'danger');
                    resultDiv.innerHTML = '';
                    resultDiv.classList.add('hidden');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred while searching', 'danger');
            });
        }
        
        function displayStudentInfo(data) {
            const resultDiv = document.getElementById('searchResult');
            const paymentDate = new Date(data.queue_date).toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
            
            const statusBadge = data.payment_status === 'paid' 
                ? `<span class="badge badge-success">Paid</span>`
                : `<span class="badge badge-warning">Pending</span>`;
            
            const updateButton = data.payment_status !== 'paid'
                ? `<button class="btn btn-success" onclick="updatePaymentStatus('${data.queue_number}', '${data.student_id}')">✓ Mark as Paid</button>`
                : `<div class="alert alert-success">✅ Payment already completed</div>`;
            
            resultDiv.innerHTML = `
                <div class="student-info">
                    <h4>Student Information Found</h4>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Student ID:</span>
                            <span class="info-value">${data.student_id}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Queue Number:</span>
                            <span class="info-value queue-number-highlight">${data.queue_number}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Payment Due Date:</span>
                            <span class="info-value">${paymentDate}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Payment Status:</span>
                            <span class="info-value">${statusBadge}</span>
                        </div>
                    </div>
                    <div style="margin-top: 20px;">
                        ${updateButton}
                    </div>
                </div>
            `;
            resultDiv.classList.remove('hidden');
        }
        
        function updatePaymentStatus(queueNumber, studentId) {
            if (!confirm('Are you sure you want to mark this payment as paid?')) {
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'update_payment');
            formData.append('queue_number', queueNumber);
            formData.append('student_id', studentId);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message, 'success');
                    // Refresh the search result
                    searchQueue();
                    // Refresh the all queues table if it's loaded
                    if (!document.getElementById('allQueuesTable').innerHTML.includes('Click "Refresh List"')) {
                        loadAllQueues();
                    }
                } else {
                    showAlert(data.error, 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred while updating payment status', 'danger');
            });
        }
        
        function loadAllQueues() {
            const tableDiv = document.getElementById('allQueuesTable');
            tableDiv.innerHTML = '<div class="loading">Loading payment queues...</div>';
            
            const formData = new FormData();
            formData.append('action', 'get_all_queues');
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayAllQueues(data.data);
                } else {
                    tableDiv.innerHTML = '<div class="alert alert-danger">Failed to load payment queues</div>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                tableDiv.innerHTML = '<div class="alert alert-danger">An error occurred while loading payment queues</div>';
            });
        }
        
        function displayAllQueues(queues) {
            const tableDiv = document.getElementById('allQueuesTable');
            
            if (queues.length === 0) {
                tableDiv.innerHTML = '<div class="no-data">📋 No payment queues found</div>';
                return;
            }
            
            let tableHTML = `
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Queue Number</th>
                                <th>Student ID</th>
                                <th>Due Date</th>
                                <th>Payment Status</th>
                                <th>Created At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
            `;
            
            queues.forEach(queue => {
                const dueDate = new Date(queue.queue_date).toLocaleDateString();
                const createdAt = new Date(queue.created_at).toLocaleDateString();
                const statusBadge = queue.payment_status === 'paid' 
                    ? `<span class="badge badge-success">Paid</span>`
                    : `<span class="badge badge-warning">Pending</span>`;
                
                const actionButton = queue.payment_status !== 'paid'
                    ? `<button class="btn btn-success btn-sm" onclick="updatePaymentStatus('${queue.queue_number}', '${queue.student_id}')">✓ Mark Paid</button>`
                    : `<span style="color: #28a745; font-weight: 600;">✅ Completed</span>`;
                
                tableHTML += `
                    <tr>
                        <td><span class="queue-number-highlight">${queue.queue_number}</span></td>
                        <td>${queue.student_id}</td>
                        <td>${dueDate}</td>
                        <td>${statusBadge}</td>
                        <td>${createdAt}</td>
                        <td>${actionButton}</td>
                    </tr>
                `;
            });
            
            tableHTML += `
                        </tbody>
                    </table>
                </div>
            `;
            
            tableDiv.innerHTML = tableHTML;
        }
        
        function showAlert(message, type) {
            // Remove existing alerts
            const existingAlerts = document.querySelectorAll('.alert');
            existingAlerts.forEach(alert => alert.remove());
            
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type}`;
            alertDiv.textContent = message;
            
            // Insert at the top of content wrapper
            const contentWrapper = document.querySelector('.content-wrapper');
            contentWrapper.insertBefore(alertDiv, contentWrapper.firstChild);
            
            // Auto-remove after 5 seconds
            setTimeout(() => {
                alertDiv.remove();
            }, 5000);
        }
        
        // Allow Enter key to search
        document.getElementById('queueNumber').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchQueue();
            }
        });
    </script>
</body>
</html>