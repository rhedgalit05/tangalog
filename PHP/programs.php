<?php include 'navbar.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Academic Programs</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="../CSS/programs.css">
</head>
<body>

  <div class="container py-5">
    <h1 class="text-center mb-5 text-primary fw-bold">Academic Programs</h1>

    <?php
    $programs = [
      "College of Business and Accountancy" => [
        "Bachelor of Science in Accountancy",
        "Bachelor of Science in Management Accounting",
        "Bachelor of Science in Business Administration - Operations Management",
        "Bachelor of Science in Business Administration Major in Financial Management",
        "Bachelor of Science in Business Administration Major in Marketing Management",
        "Bachelor of Science in Entrepreneurship",
        "Bachelor of Science in Hospitality Management",
        "Bachelor of Science in Public Administration",
        "Bachelor of Science in Real Estate Management",
      ],
      "College of Engineering and Technology" => [
        "Bachelor of Science in Architecture",
        "Bachelor of Science in Electronics Engineering",
        "Bachelor of Science in Industrial Engineering",
        "Bachelor of Science in Industrial Security Management",
        "Associate in Computer Technology",
        "Bachelor of Science in Information Technology",
      ],
      "College of Criminal Justice" => [
        "Bachelor of Science in Criminology",
        "Bachelor of Science in Customs Administration",
      ],
      "College of Education and Liberal Arts" => [
        "Bachelor of Arts in Communication",
        "Bachelor of Science in Psychology",
        "Bachelor of Secondary Education Major in English",
        "Bachelor of Secondary Education Major in Filipino",
        "Bachelor of Secondary Education Major in Mathematics",
        "Bachelor of Secondary Education Major in Social Studies",
        "Professional Educational Units",
        "Teacher Certificate Program",
      ],
      "College of Tourism and Office Administration" => [
        "Associate in Office Management",
        "Bachelor of Science in Office Administration",
        "Bachelor of Science in Tourism Management",
      ]
    ];
    ?>

    <?php foreach ($programs as $college => $courses): ?>
      <div class="card mb-4">
        <div class="card-header">
          <?= $college ?>
        </div>
        <ul class="list-group list-group-flush">
          <?php foreach ($courses as $course): ?>
            <li class="list-group-item"><?= $course ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endforeach; ?>
  </div>

</body>
</html>
