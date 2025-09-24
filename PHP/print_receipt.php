<?php
session_start();
require_once 'db_connection.php';

// Check if a student or applicant is logged in
$loggedInId = null;
if (isset($_SESSION['student_id'])) {
    $loggedInId = $_SESSION['student_id'];
} elseif (isset($_SESSION['application_id'])) {
    $loggedInId = $_SESSION['application_id'];
}

if (!$loggedInId) {
    header("Location: student_login.php");
    exit();
}

$transactionId = $_GET['transaction_id'] ?? null;
if (!$transactionId) {
    $_SESSION['payment_history_error'] = "Transaction ID not provided.";
    header("Location: payment_history.php");
    exit();
}

// Fetch transaction details from your database to verify ownership
$stmt = $conn->prepare("SELECT * FROM payments WHERE transaction_id = ? AND student_id = ?");
$stmt->bind_param("ss", $transactionId, $loggedInId);
$stmt->execute();
$result = $stmt->get_result();
$payment = $result->fetch_assoc();
$stmt->close();

if (!$payment) {
    $_SESSION['payment_history_error'] = "Transaction not found or you don't have access to it.";
    header("Location: payment_history.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 40px 20px;
            background-color: #f0f2f5;
            display: flex;
            justify-content: center;
        }
        .receipt-container {
            width: 100%;
            max-width: 650px;
            background: #ffffff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border-top: 5px solid #2c3e50; /* A nice, deep blue-grey color */
        }
        .receipt-header {
            text-align: center;
            padding-bottom: 25px;
            border-bottom: 2px solid #e0e0e0;
            margin-bottom: 25px;
        }
        .receipt-header h1 {
            margin: 0;
            font-size: 2.2em;
            color: #2c3e50;
            font-weight: 700;
        }
        .receipt-header p {
            margin: 5px 0 0;
            color: #7f8c8d;
            font-size: 1em;
        }
        .receipt-details {
            font-size: 1.1em;
            color: #333;
        }
        .receipt-details .item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .receipt-details .item span:first-child {
            font-weight: 500;
            color: #555;
        }
        .receipt-details .total {
            font-size: 1.3em;
            font-weight: 700;
            color: #2c3e50;
            border-top: 2px solid #bdc3c7;
            padding-top: 20px;
            margin-top: 20px;
            display: flex;
            justify-content: space-between;
        }
        .receipt-details .total .amount {
            color: #27ae60; /* A fresh green for the amount */
        }
        .footer-message {
            text-align: center;
            margin-top: 30px;
            color: #7f8c8d;
            font-style: italic;
        }
        .button-group {
            text-align: center;
            margin-top: 30px;
        }
        .print-button, .back-link {
            display: inline-block;
            padding: 12px 25px;
            margin: 5px;
            text-align: center;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 700;
            transition: background-color 0.3s, transform 0.3s;
        }
        .print-button {
            background-color: #3498db; /* A friendly blue */
            color: white;
            border: none;
            cursor: pointer;
        }
        .print-button:hover {
            background-color: #2980b9;
            transform: translateY(-2px);
        }
        .back-link {
            color: #7f8c8d;
            border: 2px solid #bdc3c7;
        }
        .back-link:hover {
            background-color: #ecf0f1;
        }
        @media print {
            body {
                background: none;
                padding: 0;
            }
            .receipt-container {
                box-shadow: none;
                border: none;
            }
            .button-group, .back-link {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <div class="receipt-header">
            <h1>Official Receipt</h1>
            <p>NCST Online Payment</p>
        </div>
        
        <div class="receipt-details">
            <div class="item">
                <span>Transaction ID:</span>
                <span><?= htmlspecialchars($payment['transaction_id']) ?></span>
            </div>
            <div class="item">
                <span>Date:</span>
                <span><?= date("F d, Y h:i A", strtotime($payment['payment_date'])) ?></span>
            </div>
            <div class="item">
                <span>Payment Method:</span>
                <span><?= htmlspecialchars(ucfirst($payment['payment_method'])) ?></span>
            </div>
            <div class="item">
                <span>Payment Status:</span>
                <span><?= htmlspecialchars(ucfirst($payment['status'])) ?></span>
            </div>
            <div class="item">
                <span>Student ID:</span>
                <span><?= htmlspecialchars($payment['student_id']) ?></span>
            </div>
            <div class="total">
                <span>Amount Paid:</span>
                <span class="amount">₱<?= number_format($payment['amount'], 2) ?></span>
            </div>
        </div>

        <p class="footer-message">Thank you for your payment!</p>
        
        <div class="button-group">
            <button class="print-button" onclick="window.print()">Print Receipt</button>
            <a href="payment_history.php" class="back-link">Go Back</a>
        </div>
    </div>
</body>
</html>