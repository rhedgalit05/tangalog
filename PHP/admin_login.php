<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Login - NCST</title>
  <link rel="stylesheet" href="../CSS/style.css"> <!-- Optional: Your existing styles -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <style>
    body {
      background: linear-gradient(135deg, #e3f2fd, #fff9c4);
      font-family: 'Segoe UI', sans-serif;
    }
    .login-container {
      max-width: 500px;
      margin: 60px auto;
      padding: 30px;
      background: white;
      border-radius: 10px;
      box-shadow: 0 0 15px rgba(0,0,0,0.1);
      text-align: center;
    }
    .login-logo {
      width: 80px;
      margin-bottom: 15px;
    }
    .login-title {
      color: #0d47a1;
      font-weight: bold;
      margin-bottom: 30px;
    }
    .form-group {
      margin-bottom: 20px;
      text-align: left;
    }
    .form-group label {
      display: block;
      margin-bottom: 8px;
      font-weight: 500;
      color: #0d47a1;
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
      background-color: #fdd835;
      color: #0d47a1;
      border: none;
      border-radius: 4px;
      font-size: 16px;
      font-weight: bold;
      cursor: pointer;
      transition: background-color 0.3s;
    }
    .login-btn:hover {
      background-color: #fbc02d;
    }
    .error-message {
      background-color: #f8d7da;
      color: #721c24;
      padding: 12px;
      border: 1px solid #f5c6cb;
      border-radius: 4px;
      margin-bottom: 20px;
    }
    .login-footer {
      margin-top: 20px;
      font-size: 14px;
      color: #666;
    }
  </style>
</head>
<body>

  <div class="login-container">
    <!-- NCST Logo -->
    <img src="../IMAGES/NCST-logo.png" alt="NCST Logo" class="login-logo">

    <!-- Title -->
    <h2 class="login-title">Admin Login</h2>

    <!-- Error Message -->
    <?php
    if (isset($_SESSION['login_error'])) {
      echo '<div class="error-message">' . $_SESSION['login_error'] . '</div>';
      unset($_SESSION['login_error']);
    }
    ?>

    <!-- Login Form -->
    <form action="admin_login_process.php" method="POST">
      <div class="form-group">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" required>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>
      </div>

      <button type="submit" class="login-btn">Login</button>
    </form>

    <div class="login-footer">
      <p>Only authorized administrators may access this panel.</p>
    </div>
  </div>

</body>
</html>
