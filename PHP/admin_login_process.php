<?php
session_start();
require 'db_connection.php'; // your mysqli connection

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    // Fetch the user with matching username (allow all admin roles)
    $stmt = $conn->prepare("SELECT * FROM admin_users WHERE username = ? AND role IN ('admin', 'registrar', 'staff') LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        // Check if the password matches (handle both hashed and plain text passwords)
        $passwordMatches = false;
        
        // First try password_verify for hashed passwords
        if (password_verify($password, $user['password'])) {
            $passwordMatches = true;
        }
        // If that fails, try direct comparison for plain text passwords
        elseif ($password === $user['password']) {
            $passwordMatches = true;
        }
        
        if ($passwordMatches) {
            // Check if account is active
            if (strtolower($user['status']) !== 'active') {
                $_SESSION['login_error'] = "Account is not active.";
                header("Location: admin_login.php");
                exit();
            }

            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_fullname'] = $user['full_name'];
            $_SESSION['admin_role'] = $user['role'];
            $_SESSION['admin_status'] = $user['status'];

            // Update last login
            $updateStmt = $conn->prepare("UPDATE admin_users SET last_login = NOW() WHERE username = ?");
            $updateStmt->bind_param("s", $username);
            $updateStmt->execute();

            // Redirect based on role
            switch ($user['role']) {
                case 'admin':
                    header("Location: admin_dashboard.php");
                    break;
                case 'registrar':
                    header("Location: registrar_dashboard.php");
                    break;
                case 'staff':
                    header("Location: staff_dashboard.php");
                    break;
                default:
                    $_SESSION['login_error'] = "Unknown user role.";
                    header("Location: admin_login.php");
                    exit();
            }
            exit();

        } else {
            $_SESSION['login_error'] = "Incorrect password.";
            header("Location: admin_login.php");
            exit();
        }
    } else {
        $_SESSION['login_error'] = "No admin account found with that username.";
        header("Location: admin_login.php");
        exit();
    }

    $stmt->close();
    $conn->close();
}
?>
