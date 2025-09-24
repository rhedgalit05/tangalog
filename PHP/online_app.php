<?php
$currentStep = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$studentType = isset($_GET['student_type']) ? $_GET['student_type'] : '';

include 'navbar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Application - NCST</title>
    <link rel="stylesheet" href="../CSS/style.css">
    <link rel="stylesheet" href="online_app.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --ncst-blue: #0056b3;
            --ncst-light-blue: #e6f0ff;
            --ncst-yellow: #ffc107;
            --ncst-white: #ffffff;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f5f5f5;
        }
        
        .step-content {
            max-width: 800px;
            margin: 30px auto;
            padding: 30px;
            background: var(--ncst-white);
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            border-top: 4px solid var(--ncst-blue);
        }
        
        h2 {
            color: var(--ncst-blue);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .student-type-box {
            margin: 20px 0;
        }
        
        .question-label {
            font-weight: 600;
            margin-bottom: 15px;
            display: block;
            color: #444;
        }
        
        .radio-box {
            display: block;
            margin: 15px 0;
            padding: 15px;
            background: var(--ncst-light-blue);
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .radio-box:hover {
            background: #d6e5ff;
        }
        
        .radio-box input[type="radio"] {
            margin-right: 10px;
        }
        
        .next-btn {
            background: var(--ncst-blue);
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: background 0.3s;
        }
        
        .next-btn:hover {
            background: #004494;
        }
        
        footer {
            background: var(--ncst-blue);
            color: white;
            padding: 30px 0;
            text-align: center;
            margin-top: 50px;
        }
        
        .footer h2 {
            color: white;
            border-bottom: none;
            margin-bottom: 15px;
        }
        
        .footer p {
            max-width: 700px;
            margin: 0 auto 20px;
        }
        
        .social-icons a {
            color: white;
            margin: 0 10px;
            font-size: 20px;
        }
        
        .copyright {
            background: #003366;
            padding: 10px;
            color: white;
            font-size: 14px;
        }
        
        /* Success step styling */
        .success-container {
            text-align: center;
            padding: 40px;
        }
        
        .success-icon {
            color: #28a745;
            font-size: 60px;
            margin-bottom: 20px;
        }
        
        .next-steps {
            background: #f8f9fa;
            border-left: 4px solid var(--ncst-yellow);
            padding: 20px;
            margin: 30px 0;
            text-align: left;
        }
        
        .btn-home {
            background: var(--ncst-blue);
            color: white;
            padding: 10px 25px;
            border-radius: 5px;
            text-decoration: none;
            display: inline-block;
            margin-top: 20px;
        }
    </style>
</head>
<body>

    <!-- Step Progress Bar -->
    <?php include 'steps.php'; ?>

    <!-- Step Content -->
    <div class="step-content">
<?php
$currentStep = isset($_GET['step']) ? (int) $_GET['step'] : 1;
$studentType = isset($_GET['student_type']) ? $_GET['student_type'] : '';
?>

<?php if ($currentStep === 1): ?>
    <!-- Step 1: Select type of student -->
    <h2>Online Application</h2>
    <form method="get" action="online_app.php" id="step1Form">
        <div class="student-type-box">
            <p class="question-label">What type of student are you?</p>
            <label class="radio-box">
                <input type="radio" name="student_type" value="new" required>
                <span>New Student</span>
            </label>
            <label class="radio-box">
                <input type="radio" name="student_type" value="existing" required>
                <span>Existing NCST Student</span>
            </label>
        </div>
        <input type="hidden" name="step" value="2">
        <div style="text-align: right; margin-top: 20px;">
            <button type="submit" class="next-btn" id="nextBtn">Next <i class="fas fa-arrow-right"></i></button>
        </div>
    </form>

<?php elseif ($currentStep === 2): ?>
    <!-- Step 2: Form or Redirect -->
    <?php if ($studentType === 'new'): ?>
        <?php include 'regform.php'; ?>
    <?php elseif ($studentType === 'existing'): ?>
        <script>window.location.href = "student_login.php";</script>
    <?php endif; ?>

<?php elseif ($currentStep === 3): ?>
    <!-- Step 3: Review -->
    <form method="post" action="submit_application.php">
        <?php include 'review.php'; ?>
    </form>

<?php elseif ($currentStep === 4): ?>
    <!-- Step 4: Success -->
    <div class="success-container">
        <div class="success-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <h2>Application Received</h2>
        <p>Thank you for your application to <strong>National College of Science and Technology</strong>. To complete your admission process, please submit the required documents at our admissions office.</p>
        
        <div class="next-steps">
            <h4>Required Documents:</h4>
            <ul>
                <li>Four (4) 2x2 recent, identical color pictures (white background, name tag)</li>
                <li>Five (5) 1x1 recent, identical color pictures (white background, name tag)</li>
                <li>Original and photocopy of Form 138 / Report Card</li>
                <li>Original Good Moral Character certificate with dry seal and one photocopy</li>
                <li>If married: two (2) photocopies of marriage certificate signed by a priest/minister</li>
                <li>One (1) long brown envelope</li>
            </ul>
        </div>
        
        <p>You will receive a confirmation email once we verify your submitted documents.</p>
        
        <a href="index.php" class="btn-home">
            <i class="fas fa-home"></i> Return to Homepage
        </a>
    </div>
<?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <h2>NCST Education System</h2>
        <p>The National College of Science and Technology (NCST) is one of the leading educational<br>
        institutions in the vast growing locality of Dasmarinas, Cavite.</p>

        <div class="social-icons">
            <a href="https://youtube.com/yourchannel" target="_blank"><i class="fab fa-youtube"></i></a>
            <a href="mailto:info@ncst.edu.ph"><i class="fas fa-envelope"></i></a>
            <a href="https://facebook.com/yourpage" target="_blank"><i class="fab fa-facebook"></i></a>
        </div>
    </footer>

    <div class="copyright">
        © Copyright 2025 | Powered By CRBNF IT Solution
    </div>

</body>
</html>