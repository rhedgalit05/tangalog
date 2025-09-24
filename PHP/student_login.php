<?php
session_start();
// Destroy any old session first
session_unset();
session_destroy();
session_start(); // Start a fresh session

include 'navbar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Existing Student Login - NCST</title>
    <link rel="stylesheet" href="../CSS/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .login-container {
            max-width: 500px;
            margin: 50px auto;
            padding: 30px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        .login-title {
            text-align: center;
            color: #1a237e;
            margin-bottom: 30px;
        }
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 12px;
            border: 1px solid #f5c6cb;
            border-radius: 4px;
            margin-bottom: 20px;
            text-align: center;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        .login-btn {
            width: 100%;
            padding: 12px;
            background-color: #1a237e;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        .login-btn:hover {
            background-color: #0d1440;
        }
        .login-footer {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }
    </style>
</head>
<body class="white-bg">
    <div class="login-container">
        <h2 class="login-title">Student Login</h2>
        
        <?php
        if (isset($_SESSION['login_error'])) {
            echo '<div class="error-message">' . $_SESSION['login_error'] . '</div>';
            unset($_SESSION['login_error']); // Clear the error message after displaying
        }
        ?>
        
        <form action="authenticate.php" method="post">
            <div class="form-group">
                <label for="student_id">Student ID</label>
                <input type="text" id="student_id" name="student_id" required>
            </div>
            <div class="form-group">
                <label for="surname">Surname</label>
                <input type="text" id="surname" name="surname" required>
            </div>
            <button type="submit" class="login-btn">Login</button>
        </form>
        <div class="login-footer">
            <p>Please enter your student ID and surname to continue your application</p>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer" style="background-color:#1a237e ; color: white; padding: 20px; text-align: center; margin-top: 50px;">
        <h2 style="margin: 0; padding-bottom: 10px;">NCST Education System</h2>
        <p>The National College of Science and Technology (NCST) is one of the leading educational<br>
        institutions in the vast growing locality of Dasmarinas, Cavite.</p>

        <div style="margin: 15px 0;">
            <a href="https://youtube.com/yourchannel" target="_blank">
                <img src="../IMAGES/yt-icon.png" alt="YouTube" style="width: 32px; height: 32px; filter: brightness(0) invert(1); margin: 0 10px;">
            </a>
            <a href="mailto:info@ncst.edu.ph">
                <img src="../IMAGES/email-icon.png" alt="Email" style="width: 32px; height: 32px; filter: brightness(0) invert(1); margin: 0 10px;">
            </a>
            <a href="https://facebook.com/yourpage" target="_blank">
                <img src="../IMAGES/fb-icon.jpg" alt="Facebook" style="width: 32px; height: 32px; filter: brightness(0) invert(1); margin: 0 10px;">
            </a>
        </div>
    </footer>

    <div style="background-color: #0d1440; color: white; padding: 10px; text-align: center;">
        © Copyright 2025 | Powered By CBNF IT Solution
    </div>
</body>
</html>