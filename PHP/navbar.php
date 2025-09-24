<?php ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="../CSS/style.css">

    <style>
        /* ✅ Fix for dropdowns */
        .dropdown {
            position: relative;
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            background: white;
            list-style: none;
            padding: 0;
            margin: 0;
            z-index: 1000; /* keep above other content */
        }

        .dropdown:hover .dropdown-menu {
            display: block;
        }

        .dropdown-menu li a {
            display: block;
            padding: 10px;
            color: black;
            text-decoration: none;
        }

        .dropdown-menu li a:hover {
            background: #eee;
        }

        /* make sure navbar is above content */
        .navbar {
            position: relative;
            z-index: 999;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-left">
            <img src="../IMAGES/NCST-logo.png" alt="NCST Logo" class="logo">
            <span class="school-name">NCST Education System</span>
        </div>
        <ul class="navbar-right">
            <li><a href="index.php">Home</a></li>
            <li class="dropdown">
                <a href="#">Admission</a>
                <ul class="dropdown-menu">
                    <li><a href="online_app.php">Online application</a></li>
                    <li><a href="admission_req.php">Admission Requirments</a></li>
                </ul>
            </li>
            <li class="dropdown">
                <a href="#">About</a>
                <ul class="dropdown-menu">
                    <li><a href="index.php#about-us">About NCST</a></li>
                    <li><a href="index.php#mission">Mission and Vision</a></li>
                    <li><a href="index.php#faq">FAQs</a></li>
                    <li><a href="index.php#scholarships">Scholarships</a></li>
                </ul>
            </li>
            <li><a href="programs.php">Programs</a></li>
        </ul>
    </div>
</body>
</html>
