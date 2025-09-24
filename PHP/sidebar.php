<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

<style>
  .sidebar {
    width: 260px;
    height: 100vh;
    background: linear-gradient(to bottom, #1a237e, #3949ab);
    color: white;
    position: fixed;
    top: 0;
    left: 0;
    z-index: 1000;
    box-shadow: 2px 0 10px rgba(0,0,0,0.1);
  }

  .sidebar-header {
    padding: 30px 20px;
    border-bottom: 1px solid rgba(255,255,255,0.2);
    text-align: center;
  }

  .sidebar-header h5 {
    font-size: 18px;
    font-weight: bold;
    margin-top: 10px;
  }

  .nav-link {
    color: #ffffffcc;
    font-size: 15px;
    padding: 12px 20px;
    border-radius: 8px;
    transition: all 0.2s ease;
  }

  .nav-link:hover, .nav-link.active {
    background-color: rgba(255,255,255,0.2);
    color: #fff;
  }

  .nav-link i {
    margin-right: 10px;
    font-size: 18px;
  }
</style>

<div class="sidebar d-flex flex-column">
  <div class="sidebar-header">
    <img src="../IMAGES/NCST-logo.png" alt="NCST Logo" width="80">
    <h5 class="text-white">Admin Panel</h5>
  </div>
  <div class="flex-grow-1 p-3">
    <ul class="nav flex-column">
      <li class="nav-item">
        <a class="nav-link" href="admin_dashboard.php">
          <i class="bi bi-person-lines-fill"></i> Dashboard
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="enrollment_request.php">
          <i class="bi bi-journal-text"></i> Enrollment
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="add_drop_request.php">
          <i class="bi bi-pencil-square"></i> Add/Drop
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="admission_applications.php">
          <i class="bi bi-person-lines-fill"></i> Admission
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="manage_subjects.php">
          <i class="bi bi-book"></i> Manage Subjects
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="manage_sections.php">
          <i class="bi bi-grid-3x3-gap"></i> Manage Sections
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="treasury.php">
          <i class="bi bi-cash-stack"></i> Treasury
        </a>
      </li>
    </ul>
  </div>
  
  <div class="p-3" style="margin-top: auto;">
    <a href="logout.php" class="nav-link text-center" onclick="return confirm('Are you sure you want to logout?')" style="background-color: rgba(220,53,69,0.1); border: 1px solid rgba(220,53,69,0.3); border-radius: 8px; color: #ff6b6b;">
      <i class="bi bi-box-arrow-right"></i> Logout
    </a>
  </div>
</div>