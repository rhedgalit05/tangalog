<?php
session_start();
include 'db_connection.php'; // Include the database connection file

// Check if admin is logged in with admin role
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true || $_SESSION['admin_role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

// Fetch total number of applicants from 'admission_application' table
$sql_applicants = "SELECT COUNT(*) AS total_applicants FROM admission_application";
$result_applicants = mysqli_query($conn, $sql_applicants);
$total_applicants = mysqli_fetch_assoc($result_applicants)['total_applicants'];

// Fetch total number of enrolled students from 'student_enrollments' table
$sql_enrolled = "SELECT COUNT(*) AS total_enrolled FROM student_enrollments WHERE enrollment_status = 'enrolled' AND payment_status = 'paid'";
$result_enrolled = mysqli_query($conn, $sql_enrolled);
$total_enrolled = mysqli_fetch_assoc($result_enrolled)['total_enrolled'];

// Fetch total number of add/drop requests from 'add_drop_requests' table
$sql_requests = "SELECT COUNT(*) AS total_requests FROM add_drop_requests";
$result_requests = mysqli_query($conn, $sql_requests);
$total_requests = mysqli_fetch_assoc($result_requests)['total_requests'];

// Fetch recent admissions from 'admission_application' table
$sql_recent_admissions = "SELECT first_name, last_name, course, status, submitted_at FROM admission_application ORDER BY submitted_at DESC LIMIT 5";
$result_recent_admissions = mysqli_query($conn, $sql_recent_admissions);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../CSS/admin_dashboard.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content" style="margin-left: 260px; padding: 30px;">
    <div class="dashboard-header">
        <h2>Welcome, Admin</h2>
        <p>Here’s an overview of the system today.</p>
    </div>

    <div class="dashboard-cards">
        <div class="card card-blue">
            <i class="bi bi-person-check icon"></i>
            <div>
                <h4>Applicants</h4>
                <p><?php echo $total_applicants; ?></p>
            </div>
        </div>
        <div class="card card-yellow">
            <i class="bi bi-book icon"></i>
            <div>
                <h4>Enrolled</h4>
                <p><?php echo $total_enrolled; ?></p>
            </div>
        </div>
        <div class="card card-white">
            <i class="bi bi-arrow-left-right icon"></i>
            <div>
                <h4>Add/Drop Requests</h4>
                <p><?php echo $total_requests; ?></p>
            </div>
        </div>
    </div>

    <div class="recent-section">
        <h3>Recent Admissions</h3>
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Course</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if (mysqli_num_rows($result_recent_admissions) > 0) {
                    while($row = mysqli_fetch_assoc($result_recent_admissions)) {
                        echo "<tr>";
                        echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
                        echo "<td>" . $row['course'] . "</td>";
                        echo "<td>" . $row['status'] . "</td>";
                        echo "<td>" . date('Y-m-d', strtotime($row['submitted_at'])) . "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='4'>No recent admissions found.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<script src="../JS/dashboard.js"></script>
</body>
</html>