<?php
// index.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>NCST Education System</title>
  <link rel="stylesheet" href="../CSS/style.css" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet" />
  <style>
  html,body {
  margin: 0;
  font-family: 'Roboto', sans-serif;
  background-image: url('../IMAGES/bg-ncst.webp');
  background-size: cover;
  background-repeat: no-repeat;
  background-attachment: fixed;
}



.section-box {
  max-width: 600px;
  margin: 40px auto;
  background-color: rgba(255, 255, 255, 0.9);
  padding: 40px 30px;
  border-radius: 12px;
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
  text-align: center;  /* center contents */
}

.section-box .logo {
  width: 180px; /* slightly larger */
  height: auto; /* keep aspect ratio */
  image-rendering: crisp-edges; /* try to improve sharpness */
  margin: 0 auto 20px;
  display: block;
}

.section-box h5 {
  font-weight: 700;
  margin-bottom: 8px;
  color: #1a237e;
}

.section-box .tagline {
  font-style: italic;
  color: #595a61ff;
  margin-bottom: 25px;
}

.inquire-btn {
  background-color: #0d47a1;
  color: white;
  padding: 12px 28px;
  border-radius: 50px;
  font-weight: 600;
  text-decoration: none;
  transition: all 0.3s ease;
}

.inquire-btn:hover {
  background-color: #1565c0;
}


.center-logo {
  text-align: center;
  padding: 80px 40px;
  color: black;
  animation: fadeInUp 1s ease;
   margin-top: -30px; /* Move it a bit above */
}

.content-container {
  max-width: 900px;  /* limit width */
  margin: 40px auto; /* center container with margin */
  padding: 0 20px;   /* horizontal padding */
  font-family: 'Roboto', sans-serif;
  color: #1a237e;
}

.box {
  background-color: rgba(255, 255, 255, 0.9);
  border-radius: 12px;
  padding: 20px 25px;
  margin-bottom: 25px;
  box-shadow: 0 6px 15px rgba(0,0,0,0.1);
  font-size: 16px;
  line-height: 1.6;
  text-align: left;
}

.box strong {
  display: block;
  margin-bottom: 8px;
  color: #0d153b;
  font-weight: 600;
}

.center-logo img {
  width: 200px;
  margin-bottom: 15px;
  animation: zoomIn 1s ease;
}

.center-logo h5 {
  font-size: 1.5rem;
  font-weight: bold;
  margin-bottom: 10px;
  animation: fadeInUp 1.2s ease;
}

.center-logo .tagline {
  font-size: 1.1rem;
  font-style: italic;
  margin-bottom: 25px;
  color: #595a61ff;
  animation: fadeInUp 1.4s ease;
}

.scholarship-box {
  background-color: rgba(255, 255, 255, 0.9);
  padding: 30px;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.1);
  color: #1a237e;
  font-family: 'Roboto', sans-serif;
  line-height: 1.7;
  max-width: 900px;
  margin: 40px auto;
}

.scholarship-box h2 {
  margin-bottom: 20px;
  font-size: 24px;
  color: #1a237e;
}

.scholarship-item {
  margin-top: 25px;
}

.scholarship-item strong {
  display: flex;
  align-items: center;
  font-size: 18px;
  color: #0d153b;
  margin-bottom: 6px;
}

.scholarship-item p {
  margin: 0;
  font-size: 16px;
  color: #333;
}

.icon {
  width: 20px;
  height: 20px;
  margin-right: 10px;
}


      html {
    scroll-behavior: smooth;
  }

.footer {
  position: relative;
  left: 50%;
  right: 50%;
  margin-left: -50vw;
  margin-right: -50vw;
  width: 100vw;
  background-color: #1b237e;
  color: white;
  padding: 15px 0;
  text-align: center;
  padding-top: 30px;
  padding-bottom: 50px;
  box-sizing: border-box;
  z-index: 1000;
}

.footer-top {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 20px;
}

.footer-top h2 {
  font-size: 20px;
  margin-bottom: 10px;
}

.footer-top p {
  font-size: 14px;
  line-height: 1.5;
  margin-bottom: 20px;
}

.social-icons {
  display: flex;
  justify-content: center;
  gap: 20px;
  margin-bottom: 30px;
}

.social-icons img {
  width: 30px;
  height: 30px;
  object-fit: contain;
  transition: transform 0.3s ease;
}

.social-icons img:hover {
  transform: scale(1.1);
}

.footer-bottom {
  background-color: #0f123b;
  padding: 15px 0;
  font-size: 13px;
}

  /* Animations */
@keyframes fadeInUp {
  from {
    opacity: 0;
    transform: translateY(30px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes zoomIn {
  from {
    opacity: 0;
    transform: scale(0.8);
  }
  to {
    opacity: 1;
    transform: scale(1);
  }
}
  </style>
</head>
<body>
  <div class="background">
    <?php include 'navbar.php' ?>
  </div>


<div class="section-box">
<img src="../IMAGES/NCST-logo.png" alt="NCST Logo" class="logo" />
<h5>National College of Science and Technology</h5>
<p class="tagline">Ang batang magaling, sa NCST galing</p>
<a href="programs.php" class="inquire-btn">Inquire Now</a>
</div>


<!-- About Us Section (Light Gray Full-Width Background) -->
  <div class="content-container">
    <div class="box" id="about-us">
      <h2>About Us</h2>
        <p>NCST was born in 1998. As a brainchild of a 23-year-old visionary entrepreneur in the person of Emerson B. Atanacio, 
          NCST has slowly yet steadily carved its niche in the fast-growing and very competitive educational arena not only 
          in the province but in the entire CALABARZON region.
        </p>
    </div>

    <div class="box" id="mission">
      <h2>Our Mission</h2>
      <p>To provide accessible, quality, and industry-relevant education that empowers students with knowledge, skills, 
      and values for lifelong learning and professional success.</p>

      <h2>Our Vision</h2>
      <p>To provide accessible, quality, and industry-relevant education that empowers students with knowledge, skills, 
      and values for lifelong learning and professional success.</p>
    </div>

      <div class="box" id="faq">
        <h2>Frequently Asked Questions</h2>
      <div>
        <strong>Q: How can I apply to NCST?</strong>
        <p>You can click the <a href="online_app.php" style="color: #1a237e; text-decoration: underline;" >"Inquire Now"</a> button to start your application process or visit our campus in Dasmariñas, Cavite for walk-in inquiries.</p>
      </div>

      <div style="background-color: #e8eaf6; padding: 20px 25px; border-radius: 10px;">
        <strong style="font-size: 18px;">Q: Does NCST offer scholarships?</strong>
        <p style="font-size: 17px; color: #333; margin-top: 8px;">
          Yes! NCST offers various scholarship programs including academic scholarships, government-funded programs like CHED and TES, and financial assistance for qualified students.
        </p>
      </div>

      <div style="background-color: #e8eaf6; padding: 20px 25px; border-radius: 10px;">
        <strong style="font-size: 18px;">Q: Does NCST offer scholarships?</strong>
        <p style="font-size: 17px; color: #333; margin-top: 8px;">
          Yes! NCST offers various scholarship programs including academic scholarships, government-funded programs like CHED and TES, and financial assistance for qualified students.
        </p>
      </div>

      <div style="background-color: #e8eaf6; padding: 20px 25px; border-radius: 10px;">
        <strong style="font-size: 18px;">Q: Are there evening or weekend classes available?</strong>
        <p style="font-size: 17px; color: #333; margin-top: 8px;">
          Yes, flexible class schedules are available especially for working students enrolled in certain programs.
        </p>
      </div>

      <div style="background-color: #e8eaf6; padding: 20px 25px; border-radius: 10px;">
        <strong style="font-size: 18px;">Q: What are the requirements for enrollment?</strong>
        <p style="font-size: 17px; color: #333; margin-top: 8px;">
          Basic requirements include a copy of your report card, birth certificate, 2x2 ID pictures, and a completed application form.
        </p>
      </div>
  </div>

  <div class="box scholarship-box">
  <h2>Scholarships</h2>
  <p>
    NCST is committed to supporting students by offering a variety of scholarship programs.
    These are designed to help learners from all backgrounds reach their full potential.
  </p>

  <div class="scholarship-item">
    <strong>🎓 Academic Scholarships</strong>
    <p>
      Awarded to students with exceptional academic performance. These scholarships recognize
      consistent excellence and a commitment to learning.
    </p>
  </div>

  <div class="scholarship-item">
    <strong>🏛 Government-Funded Grants (CHED, TES, etc.)</strong>
    <p>
      Provided through national educational programs. These grants assist underprivileged but
      deserving students in continuing their education.
    </p>
  </div>

  <div class="scholarship-item">
    <strong>🤝 Industry Partner Scholarships</strong>
    <p>
      Supported by NCST’s corporate partners, these scholarships often include opportunities for
      internships, training, and post-graduation employment.
    </p>
  </div>
</div>


<footer class="footer">
<div class="footer-top">
  <h2>NCST Education System</h2>
  <p>
    The National College of Science and Technology (NCST) is one of the leading educational
    institutions in the vast growing locality of Dasmariñas, Cavite.
  </p>

  <div class="social-icons">
    <a href="#"><img src="../IMAGES/yt-icon.png" alt="YouTube"></a>
    <a href="#"><img src="../IMAGES/email-icon.png" alt="Email"></a>
    <a href="#"><img src="../IMAGES/fb-icon.jpg" alt="Facebook"></a>
  </div>
</div>

<div class="footer-bottom">
  © Copyright 2025 | Powered By CBNF IT Solution
</div>
</footer>
</body>
</html>
