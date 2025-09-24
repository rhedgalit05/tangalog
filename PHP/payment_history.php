<?php
session_start();
require_once 'db_connection.php';

// Check if a student or applicant is logged in
$loggedInId = null;

if (isset($_SESSION['student_id'])) {
    $loggedInId = $_SESSION['student_id'];
    $firstName = $_SESSION['first_name'] ?? '';
    $lastName = $_SESSION['last_name'] ?? '';
} elseif (isset($_SESSION['application_id'])) {
    $loggedInId = $_SESSION['application_id'];
    $firstName = $_SESSION['first_name'] ?? '';
    $lastName = $_SESSION['last_name'] ?? '';
}

// If neither ID is set, redirect to the login page
if (!$loggedInId) {
    header("Location: student_login.php");
    exit();
}

$payments = [];

try {
    // Prepare a query to select all payments for the logged-in ID
    $stmt = $conn->prepare("SELECT transaction_id, amount, payment_date, payment_method, status FROM payments WHERE student_id = ? ORDER BY payment_date DESC");
    if (!$stmt) {
        throw new Exception("Statement preparation failed: " . $conn->error);
    }
    
    $stmt->bind_param("s", $loggedInId);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $payments[] = $row;
    }
    $stmt->close();

} catch (Exception $e) {
    error_log("Error fetching payment history: " . $e->getMessage());
    $_SESSION['payment_history_error'] = "Could not retrieve payment history. Please try again later.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment History | NCST</title>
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
            height: 100%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        th {
            background-color: var(--primary-blue);
            color: white;
            text-transform: uppercase;
        }
        tr:nth-child(even) {
            background-color: #f2f2f2;
        }
        .no-records {
            text-align: center;
            color: #555;
            font-size: 1.1em;
            margin-top: 20px;
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: var(--primary-blue);
            text-decoration: none;
            font-weight: bold;
        }
        .alert-custom {
            border-left: 4px solid;
        }
        .btn-primary-custom {
            background-color: var(--primary-blue);
            border-color: var(--primary-blue);
        }
        .btn-primary-custom:hover {
            background-color: var(--dark-blue);
            border-color: var(--dark-blue);
        }
        
        /* New style for the print button for better readability */
        .btn-print {
            color: var(--white);
            background-color: var(--primary-blue);
            border-color: var(--primary-blue);
            font-size: 0.9rem;
            padding: 0.5rem 1rem;
            text-decoration: none;
            border-radius: 0.25rem;
            transition: background-color 0.3s ease;
        }
        
        .btn-print:hover {
            background-color: var(--dark-blue);
            border-color: var(--dark-blue);
            color: var(--white);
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
            <h2>Payment History</h2>
            <p class="mb-0">All your financial transactions in one place.</p>
        </div>

        <?php if (isset($_SESSION['payment_history_error'])): ?>
            <div class="alert alert-danger alert-custom alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle me-2"></i> <?php echo htmlspecialchars($_SESSION['payment_history_error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['payment_history_error']); ?>
        <?php endif; ?>

        <div class="dashboard-card">
            <?php if (empty($payments)): ?>
                <p class="no-records">You have no payment history.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Transaction ID</th>
                                <th>Amount</th>
                                <th>Date</th>
                                <th>Payment Method</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td><?= htmlspecialchars($payment['transaction_id']) ?></td>
                                    <td>₱<?= number_format($payment['amount'], 2) ?></td>
                                    <td><?= date("M d, Y h:i A", strtotime($payment['payment_date'])) ?></td>
                                    <td><?= htmlspecialchars(ucfirst($payment['payment_method'])) ?></td>
                                    <td><?= htmlspecialchars(ucfirst($payment['status'])) ?></td>
                                    <td>
                                        <a href="print_receipt.php?transaction_id=<?= htmlspecialchars($payment['transaction_id']) ?>" class="btn btn-print" target="_blank">
                                            <i class="fas fa-print me-1"></i> Print
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <a href="student_dashboard.php" class="back-link">
            <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>