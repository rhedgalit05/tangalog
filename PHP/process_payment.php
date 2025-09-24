<?php
session_start();
require_once 'db_connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentId = $_POST['student_id'] ?? null;
    $method = $_POST['payment_method_selected'] ?? '';
    $onlineOption = $_POST['online_option_selected'] ?? '';

    // Check if a student ID is provided
    if (!$studentId) {
        $_SESSION['error_message'] = "Student ID not provided.";
        header("Location: payment.php");
        exit();
    }

    if ($method === 'online') {
        // --- Online Payment Logic ---

        // Query the database to get the unique ID for the student's current enrollment
        // This must be inside the online payment block
        $stmt = $conn->prepare("SELECT id FROM student_enrollments WHERE student_id = ? AND payment_status = 'unpaid' ORDER BY created_at DESC LIMIT 1");
        $stmt->bind_param("s", $studentId);
        $stmt->execute();
        $result = $stmt->get_result();
        $enrollmentRow = $result->fetch_assoc();
        $stmt->close();

        if (!$enrollmentRow) {
            $_SESSION['error_message'] = "Enrollment record not found or already paid.";
            header("Location: payment.php");
            exit();
        }

        $enrollmentId = $enrollmentRow['id'];
        
        $amountToCharge = 0;
        $description = "";
        $name = "";

        if ($onlineOption === 'installments') {
            $downpaymentAmount = intval($_POST['downpayment_amount_sent'] ?? 0);
            if ($downpaymentAmount < 3000) {
                $_SESSION['error_message'] = "Downpayment amount cannot be less than ₱3,000.";
                header("Location: payment.php");
                exit();
            }
            $amountToCharge = $downpaymentAmount + 1000;
            $description = "Installment Plan - Downpayment & Fees";
            $name = "Downpayment & Installment Fee";
        } elseif ($onlineOption === 'full') {
            $amountToCharge = intval($_POST['total_amount']);
            $description = "NCST Tuition - Full Payment";
            $name = "Full Tuition & Fees";
        }

        if ($amountToCharge > 0) {
            // Save the necessary data to the session before redirecting
            $_SESSION['current_student_id'] = $studentId;
            $_SESSION['current_enrollment_id'] = $enrollmentId;
            $_SESSION['payment_amount'] = $amountToCharge; 

            // --- PayMongo API Integration ---
            $apiKey = "sk_test_MDZTjahcpZuovUr3C6tJeZtb";
            $lineItems = [
                [
                    "currency" => "PHP",
                    "amount" => $amountToCharge * 100,
                    "description" => $description,
                    "name" => $name,
                    "quantity" => 1
                ]
            ];

            $data = [
                "data" => [
                    "attributes" => [
                        "line_items" => $lineItems,
                        "payment_method_types" => ["gcash", "paymaya", "card"],
                        "success_url" => "http://localhost/ENROLLMENTSYSTEM/PHP/payment_success.php",
                        "cancel_url" => "http://localhost/ENROLLMENTSYSTEM/PHP/payment_failed.php"
                    ]
                ]
            ];

            $ch = curl_init("https://api.paymongo.com/v1/checkout_sessions");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "Content-Type: application/json",
                "Authorization: Basic " . base64_encode($apiKey . ":")
            ]);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            $response = curl_exec($ch);
            curl_close($ch);
            $respData = json_decode($response, true);

            if (isset($respData['data']['attributes']['checkout_url'])) {
                $checkoutUrl = $respData['data']['attributes']['checkout_url'];
                header("Location: $checkoutUrl");
                exit();
            } else {
                error_log("PayMongo API Error: " . json_encode($respData));
                $_SESSION['error_message'] = "Payment gateway error. Please try again or contact support.";
                header("Location: payment.php");
                exit();
            }
        }
    }
}

// Fallback for non-POST requests or invalid payment methods
header("Location: payment.php");
exit();
?>