<?php
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Enrollment Requirements</title>
    <link rel="stylesheet" href="../CSS/style.css">
    <style>
        body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background-color: #f2f2f2;
        margin: 0;
        padding: 0;
        }

        .container {
        width: 80%;
        max-width: 800px;
        margin: 50px auto;
        background-color: #fff;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .header-box {
        background-color: #d0d3d6ff; 
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        text-align: center;
        }

        .header-box h1 {
        margin: 0;
        font-size: 2em;
        color: #2c3e50;
        }

        .header-box h2 {
        margin-top: 10px;
        font-size: 1.3em;
        color: #8093a5ff;
        }

        p {
        text-align: justify;
        line-height: 1.6;
        color: #333;
        margin: 15px 0;
        }

        ul {
        list-style-type: square;
        padding-left: 30px;
        color: #444;
        }

        ul li {
        margin-bottom: 10px;
        transition: background-color 0.3s ease;
        padding: 5px;
        border-radius: 5px;
        }

        .back-btn-container {
            text-align: right;
            margin-top: 20px;
            margin-right: 280px;
            margin-bottom: 40px; /* Add space below the button */
        }

        .back-btn {
            background-color: #f9b233;
            color: white;
            border: none;
            padding: 10px 20px;
            font-weight: bold;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            display: inline-block;
            text-decoration: none; /* Remove underline */
        }

        .back-btn:hover {
            background-color: #3c5c85;
        }



    </style>
</head>
<body>
    <?php include 'navbar.php'?>


    <div class="container">

    <!-- Sub-container for headings -->
    <div class="header-box">
      <h1>Enrollment Requirements</h1>
      <h2>COLLEGE FRESHMEN</h2>
    </div>

    <p>If you are incoming freshmen, the following documents are required for admission:</p>
    <ul>
      <li>Properly accomplished admission form</li>
      <li>Four (4) 2x2 recent, identical color pictures in white background with name tag.</li>
      <li>Five (5) 1x1 recent, identical color pictures in white background with name tag.</li>
      <li>Submit original and photocopied Form 138 / Report Card</li>
      <li>Submit original Good Moral Character certificate with dry seal and Photocopied</li>
      <li>If married, two (2) photocopies of marriage certificate duly signed by a priest / minister.</li>
      <li>1 pc. Long Brown Envelope</li>
    </ul>

    <p>The NCST Admissions Office is open from Monday to Saturday 8am to 5pm.</p>
    <p>For more details regarding admissions, please call us at <strong>(046) 416-6278</strong></p>
  </div>
  
    <div class="back-btn-container">
        <a href="index.php" class="back-btn">Back to Home</a>
    </div>


</body>
</html>
