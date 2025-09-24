<?php
session_start();
$student_id = $_SESSION['student_id'];
$firstName = $_SESSION['first_name'] ?? '';
$lastName = $_SESSION['last_name'] ?? '';


include 'db_connection.php';

// Mark all as read
$markReadStmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE student_id = ?");
$markReadStmt->bind_param("s", $student_id);
$markReadStmt->execute();

// Fetch all notifications
$notifStmt = $conn->prepare("SELECT * FROM notifications WHERE student_id = ? ORDER BY created_at DESC");
$notifStmt->bind_param("s", $student_id);
$notifStmt->execute();
$result = $notifStmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notification</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        .notification-icon {
            position: relative;
        }

        .notification-icon .badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: #ffc107;
            color: #000;
        }
        .navbar {
            background-color: #003366;
        }
        
        .navbar-brand, .nav-link {
            color: #ffffff !important;
        }
    </style>
</head>
<body>
   <!-- Navbar -->
<nav class="navbar navbar-expand-lg">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="#">Enrollment System</a>



    <div class="ms-auto d-flex align-items-center gap-3">
        <!-- HOME link -->
        <a href="student_dashboard.php" class="nav-link text-white fw-semibold">Home</a>
      <!-- Notification bell -->
      <a href="notifications.php" class="notification-icon text-white position-relative">
        <i class="fas fa-bell fa-lg"></i>
        <!-- Example badge if needed -->
        <!-- <span class="badge rounded-pill">3</span> -->
      </a>

      <!-- Styled Name -->
      <span class="fw-bold text-white">
        <?php echo htmlspecialchars($firstName . ' ' . $lastName); ?>
      </span>

      <!-- Logout Button -->
      <a href="logout.php" class="btn btn-warning btn-sm">Logout</a>
    </div>
  </div>
</nav>


<div class="container mt-5">
    <h3 class="mb-4">Your Notifications</h3>
    <?php while ($row = $result->fetch_assoc()): ?>
      <div class="alert alert-info">
        <?php echo htmlspecialchars($row['message']); ?>
        <br><small class="text-muted"><?php echo $row['created_at']; ?></small>
      </div>
    <?php endwhile; ?>
  </div>

</body>
</html>



