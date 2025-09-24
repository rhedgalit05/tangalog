<?php
session_start();
// Destroy any old session first
session_unset();
session_destroy();
session_start(); // Start a fresh session

require_once 'db_connection.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $applicationId = trim($_POST['application_id']);
    $lastName = trim($_POST['last_name']);

    // Check if application is approved
    $stmt = $conn->prepare("SELECT * FROM admission_application WHERE application_id = ? AND last_name = ? AND status = 'Approved'");
    $stmt->bind_param("ss", $applicationId, $lastName);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();

        // Set session for approved applicant (no student_id yet!)
        $_SESSION['application_id'] = $row['application_id'];
        $_SESSION['first_name'] = $row['first_name'];
        $_SESSION['last_name'] = $row['last_name'];

        header("Location: student_dashboard.php");
        exit();
    } else {
        $error = "Invalid credentials or your application is not yet approved.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approved Applicant Login | NCST</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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
            background-color: #f5f7fa;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        
        .login-container {
            background-color: var(--white);
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            padding: 2.5rem;
            width: 100%;
            max-width: 450px;
            border-top: 4px solid var(--accent-yellow);
        }
        
        .login-header {
            color: var(--primary-blue);
            text-align: center;
            margin-bottom: 1.5rem;
            font-weight: 600;
            position: relative;
            padding-bottom: 10px;
        }
        
        .login-header::after {
            content: "";
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background-color: var(--accent-yellow);
        }
        
        .form-label {
            font-weight: 500;
            color: var(--dark-blue);
            margin-bottom: 0.5rem;
        }
        
        .form-control {
            border-radius: 4px;
            padding: 0.6rem 0.9rem;
            border: 1px solid #e0e0e0;
            margin-bottom: 1rem;
        }
        
        .form-control:focus {
            border-color: var(--light-blue);
            box-shadow: 0 0 0 0.2rem rgba(26, 35, 126, 0.1);
        }
        
        .btn-login {
            background-color: var(--primary-blue);
            border: none;
            color: white;
            padding: 0.6rem 1.5rem;
            font-weight: 500;
            width: 100%;
            margin-top: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .btn-login:hover {
            background-color: var(--dark-blue);
            transform: translateY(-2px);
        }
        
        .error-message {
            color: #d32f2f;
            background-color: #fde8e8;
            padding: 0.75rem;
            border-radius: 4px;
            margin-bottom: 1.5rem;
            border-left: 4px solid #d32f2f;
            font-size: 0.9rem;
        }
        
        .ncst-logo {
            text-align: center;
            margin-bottom: 1.5rem;
        }
        
        .ncst-logo img {
            height: 60px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="ncst-logo">
            <img src="../Images/NCST-logo.png" alt="NCST Logo">
        </div>
        
        <h3 class="login-header">Approved Applicant Login</h3>
        
        <?php if (isset($error)): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="mb-3">
                <label for="application_id" class="form-label">Application ID</label>
                <input type="text" class="form-control" id="application_id" name="application_id" required>
            </div>
            
            <div class="mb-3">
                <label for="last_name" class="form-label">Last Name</label>
                <input type="text" class="form-control" id="last_name" name="last_name" required>
            </div>
            
            <button type="submit" class="btn btn-login">Login</button>
        </form>
    </div>

    <!-- Font Awesome for icons -->
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>