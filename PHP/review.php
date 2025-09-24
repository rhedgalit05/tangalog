<?php
$formData = $_POST;
$applicationId = 'APP-' . date('Y') . '-' . rand(10000, 99999);

function displayField($label, $name, $formData, $colSize = 'col-md-3') {
  $value = isset($formData[$name]) ? htmlspecialchars($formData[$name]) : '';
  echo '
    <div class="' . $colSize . ' mb-3">
      <label class="form-label">' . $label . '</label>
      <input type="text" class="form-control" value="' . $value . '" disabled>
      <input type="hidden" name="' . $name . '" value="' . $value . '">
    </div>
  ';
}

function getLocationName($psgcCode) {
  $url = "https://psgc.gitlab.io/api/$psgcCode/";
  $response = @file_get_contents($url);
  if ($response) {
    $data = json_decode($response, true);
    return $data['name'] ?? $psgcCode;
  }
  return $psgcCode; // fallback if fetch fails
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Review Application | NCST</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --primary-color: #1a237e;
      --primary-light: #534bae;
      --primary-dark: #000051;
      --secondary-color: #ffab00;
      --accent-color: #ff5252;
      --light-bg: #f8f9fa;
      --border-color: #e0e0e0;
      --text-color: #333;
      --text-light: #757575;
    }

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f5f7fa;
      color: var(--text-color);
      line-height: 1.6;
    }

    .form-container {
      background-color: white;
      border-radius: 8px;
      box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
      padding: 2rem;
      margin-bottom: 2rem;
      border-top: 4px solid var(--primary-color);
      overflow: hidden;
    }

    .section-title {
      color: var(--primary-color);
      font-weight: 600;
      font-size: 1.1rem;
      padding-bottom: 6px;
      margin: 1.5rem 0 1rem;
      border-bottom: 1px solid #e0e0e0;
    }

    .form-label {
      font-weight: 500;
      color: var(--primary-dark);
      margin-bottom: 0.4rem;
      font-size: 0.9rem;
    }

    .form-control {
      border-radius: 4px;
      padding: 0.5rem 0.75rem;
      border: 1px solid var(--border-color);
      font-size: 0.9rem;
      background-color: #f8f9fa;
      max-width: 100%;
    }

    .btn-primary {
      background-color: var(--primary-color);
      border-color: var(--primary-color);
      padding: 0.5rem 1.5rem;
      font-weight: 500;
      font-size: 0.9rem;
    }

    .btn-secondary {
      padding: 0.5rem 1.5rem;
      font-weight: 500;
      font-size: 0.9rem;
    }

    .info-section {
      background-color: #f8f9ff;
      border-radius: 6px;
      padding: 1.25rem;
      margin-bottom: 1.25rem;
      border-left: 3px solid var(--primary-light);
      overflow: hidden;
    }

    h3.text-center {
      color: var(--primary-color);
      font-weight: 600;
      margin-bottom: 1.25rem;
      padding-bottom: 8px;
      border-bottom: 2px solid var(--secondary-color);
    }

    .info-section h5 {
      color: var(--primary-color);
      font-weight: 600;
      font-size: 1rem;
      margin-bottom: 1rem;
    }

    /* Improved input container handling */
    .row {
      margin-right: -5px;
      margin-left: -5px;
    }
    
    .row > [class^="col-"] {
      padding-right: 5px;
      padding-left: 5px;
    }

    /* Better handling for form controls */
    .form-control {
      width: 100%;
      box-sizing: border-box;
    }

    @media (max-width: 768px) {
      .form-container {
        padding: 1.25rem;
      }
      
      /* Stack columns on mobile */
      .row > [class^="col-"] {
        margin-bottom: 0.5rem;
      }
    }
  </style>
</head>
<body>
  <div class="container py-4">
    <div class="form-container">
      <h3 class="text-center mb-3">Review Your Application</h3>

      <form method="post" action="submit_application.php">
        <!-- Student Type -->
        <div class="section-title">Student Type</div>
        <div class="row g-3 mb-3">
          <?php 
          displayField("Type of Student", "studentType", $formData, 'col-md-4');
          displayField("Desired Course", "desiredCourse", $formData, 'col-md-5');
          displayField("Year Level", "year_level", $formData, 'col-md-3');
          ?>
        </div>

        <!-- Personal Information -->
        <div class="section-title">Personal Information</div>
        <div class="row g-3 mb-3">
          <?php
          displayField("Last Name", "lastName", $formData, 'col-md-3');
          displayField("First Name", "firstName", $formData, 'col-md-3');
          displayField("Middle Name", "middleName", $formData, 'col-md-3');
          displayField("Suffix", "suffix", $formData, 'col-md-3');
          ?>
        </div>

        <!-- Address Information -->
        <div class="info-section">
          <div class="row g-3">
            <?php
            displayField("Complete Address", "completeAddress", $formData, 'col-md-6');
            displayField("Zip Code", "zipCode", $formData, 'col-md-3');
            ?>
          </div>

          <!-- Location: Region to Barangay -->
          <div class="row g-3 mt-2">
            <?php
            displayField("Region", "region", $formData, 'col-md-3');
            displayField("Province", "province", $formData, 'col-md-3');
            displayField("Municipality", "municipality", $formData, 'col-md-3');
            displayField("Barangay", "barangay", $formData, 'col-md-3');
            ?>
          </div>

          <!-- Contact Numbers -->
          <div class="row g-3 mt-2">
            <?php
            displayField("Landline", "landline", $formData, 'col-md-3');
            displayField("Mobile Number", "phoneNumber", $formData, 'col-md-3');
            ?>
          </div>
        </div>

        <!-- Personal Details -->
        <div class="info-section">
          <div class="row g-3">
            <?php
            displayField("Gender", "gender", $formData, 'col-md-2');
            displayField("Civil Status", "civilStatus", $formData, 'col-md-2');
            displayField("Nationality", "nationality", $formData, 'col-md-2');
            displayField("Date of Birth", "dateOfBirth", $formData, 'col-md-3');
            displayField("Place of Birth", "placeOfBirth", $formData, 'col-md-3');
            ?>
          </div>

          <div class="row g-3 mt-2">
            <?php
            displayField("Email Address", "email", $formData, 'col-md-6');
            displayField("Religion", "religion", $formData, 'col-md-6');
            ?>
          </div>
        </div>

        <!-- Educational Information -->
        <div class="section-title">Educational Background</div>
        <div class="info-section">
          <div class="row g-3 mb-3">
            <?php
            displayField("Primary School", "primarySchool", $formData, 'col-md-6');
            displayField("Year Graduated", "primaryYearGraduated", $formData, 'col-md-3');
            ?>
          </div>

          <div class="row g-3 mb-3">
            <?php
            displayField("Secondary School", "secondarySchool", $formData, 'col-md-6');
            displayField("Year Graduated", "secondaryYearGraduated", $formData, 'col-md-3');
            displayField("Strand Finished", "strandFinished", $formData, 'col-md-3');
            ?>
          </div>

          <div class="row g-3">
            <?php
            displayField("Academic Achievement", "academicAchievement", $formData, 'col-md-6');
            ?>
          </div>
        </div>

        <!-- Family Information -->
        <div class="section-title">Family Information</div>

        <!-- Father's Info -->
        <div class="info-section">
          <h5>Father's Information</h5>
          <div class="row g-3 mb-2">
            <?php
            displayField("Family Name", "fatherFamilyName", $formData, 'col-md-3');
            displayField("Given Name", "fatherGivenName", $formData, 'col-md-3');
            displayField("Middle Name", "fatherMiddleName", $formData, 'col-md-3');
            ?>
            <div class="col-md-3 mb-3">
              <label class="form-label">Deceased</label>
              <input type="text" class="form-control" value="<?php echo isset($formData['fatherDeceased']) ? 'Yes' : 'No'; ?>" disabled>
              <input type="hidden" name="fatherDeceased" value="<?php echo isset($formData['fatherDeceased']) ? 'on' : ''; ?>">
            </div>
          </div>
          <div class="mb-3">
            <?php displayField("Complete Address", "fatherAddress", $formData, 'col-12'); ?>
          </div>
          <div class="row g-3 mb-2">
            <?php
            displayField("Landline", "fatherLandline", $formData, 'col-md-4');
            displayField("Mobile No", "fatherMobile", $formData, 'col-md-4');
            displayField("Occupation", "fatherOccupation", $formData, 'col-md-4');
            ?>
          </div>
        </div>

        <!-- Mother's Info -->
        <div class="info-section">
          <h5>Mother's Information</h5>
          <div class="row g-3 mb-2">
            <?php
            displayField("Family Name", "motherFamilyName", $formData, 'col-md-3');
            displayField("Given Name", "motherGivenName", $formData, 'col-md-3');
            displayField("Middle Name", "motherMiddleName", $formData, 'col-md-3');
            ?>
            <div class="col-md-3 mb-3">
              <label class="form-label">Deceased</label>
              <input type="text" class="form-control" value="<?php echo isset($formData['motherDeceased']) ? 'Yes' : 'No'; ?>" disabled>
              <input type="hidden" name="motherDeceased" value="<?php echo isset($formData['motherDeceased']) ? 'on' : ''; ?>">
            </div>
          </div>

          <div class="row g-3 mb-2">
            <?php
            displayField("Maiden Family Name", "motherMaidenFamilyName", $formData, 'col-md-4');
           
            ?>
          </div>

          <div class="mb-3">
            <?php displayField("Complete Address", "motherAddress", $formData, 'col-12'); ?>
          </div>
          <div class="row g-3 mb-2">
            <?php
            displayField("Landline", "motherLandline", $formData, 'col-md-4');
            displayField("Mobile No", "motherMobile", $formData, 'col-md-4');
            displayField("Occupation", "motherOccupation", $formData, 'col-md-4');
            ?>
          </div>
        </div>

        <!-- Guardian Info -->
        <div class="info-section">
          <h5>Guardian's Information</h5>
          <div class="row g-3 mb-2">
            <?php
            displayField("Family Name", "guardianFamilyName", $formData, 'col-md-4');
            displayField("Given Name", "guardianGivenName", $formData, 'col-md-4');
            displayField("Middle Name", "guardianMiddleName", $formData, 'col-md-4');
            ?>
          </div>
          <div class="mb-3">
            <?php displayField("Complete Address", "guardianAddress", $formData, 'col-12'); ?>
          </div>
          <div class="row g-3 mb-2">
            <?php
            displayField("Landline", "guardianLandline", $formData, 'col-md-3');
            displayField("Mobile No", "guardianMobile", $formData, 'col-md-3');
            displayField("Occupation", "guardianOccupation", $formData, 'col-md-3');
            displayField("Relationship", "guardianRelationship", $formData, 'col-md-3');
            ?>
          </div>
        </div>

        <input type="hidden" name="applicationId" value="<?= $applicationId ?>">

        <!-- Form Buttons -->
        <div class="d-flex justify-content-between mt-4">
          <button type="button" class="btn btn-secondary" onclick="history.back();">Back</button>
          <button type="submit" class="btn btn-primary">Submit Application</button>
        </div>
      </form>
    </div>
  </div>
</body>

</html>