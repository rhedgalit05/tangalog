<!-- NCST Registration Page Clone -->
<?php
$selectedCourse = isset($_GET['course']) ? htmlspecialchars($_GET['course']) : '';
?>

<?php echo $selectedCourse; ?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>NCST Registration</title>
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
      overflow: hidden; /* Prevent container overflow */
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

    .form-control, .form-select {
      border-radius: 4px;
      padding: 0.5rem 0.75rem;
      border: 1px solid var(--border-color);
      font-size: 0.9rem;
      max-width: 100%; /* Prevent input overflow */
    }

    .form-control:focus, .form-select:focus {
      border-color: var(--primary-light);
      box-shadow: 0 0 0 0.2rem rgba(26, 35, 126, 0.1);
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
      overflow: hidden; /* Prevent container overflow */
    }

    .required-field::after {
      content: " *";
      color: var(--accent-color);
    }

    h3.text-center {
      color: var(--primary-color);
      font-weight: 600;
      margin-bottom: 1.25rem;
      padding-bottom: 8px;
      border-bottom: 2px solid var(--secondary-color);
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

    /* Better handling for long inputs */
    input[type="text"],
    input[type="email"],
    input[type="date"],
    select {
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
      <h3 class="text-center mb-3">NCST Registration Form</h3>

      <form class="needs-validation" method="post" action="review.php" novalidate>
        <!-- Student Type -->
        <div class="section-title">Student Type</div>
        <div class="mb-3">
          <label class="form-label required-field">Type of Student</label>
          <select class="form-select" id="studentType" name="studentType" required>
            <option value="" disabled selected>-- Select Student Type --</option>
            <option value="new">New</option>
            <option value="transferee">Transferee</option>
            <option value="returnee">Returnee</option>
          </select>
        </div>

        <!-- Transferee Fields -->
        <div id="transfereeFields" style="display: none;">
          <div class="mb-3">
            <label class="form-label required-field">Previous School</label>
            <input type="text" class="form-control" id="previousSchool" name="previousSchool" placeholder="Enter Previous School" required>
          </div>
          <div class="mb-3">
            <label class="form-label required-field">Course Taken</label>
            <input type="text" class="form-control" id="courseTaken" name="courseTaken" placeholder="Enter Course Taken" required>
          </div>
        </div>

        <!-- Returnee Fields -->
        <div id="returneeFields" style="display: none;">
          <div class="mb-3">
            <label class="form-label required-field">Last Year Attended</label>
            <input type="text" class="form-control" id="lastYearAttended" name="lastYearAttended" placeholder="e.g., 2022" required>
          </div>
          <div class="mb-3">
            <label class="form-label required-field">Reason for Return</label>
            <input type="text" class="form-control" id="reasonForReturn" name="reasonForReturn" placeholder="Explain briefly" required>
          </div>
        </div>

        <!-- Desired Course and Year/Semester -->
        <div class="section-title">Academic Information</div>
        <div class="row g-3 mb-3">
          <div class="col-md-8">
            <label class="form-label required-field">Desired Course</label>
            <select class="form-select" name="desiredCourse" required>
              <option value="">-- Select Course --</option>
              <!-- Bachelor Degrees -->
              <option value="BS in Information Technology">BS in Information Technology</option>
              <option value="BS in Computer Science">BS in Computer Science</option>
              <option value="BS in Nursing">BS in Nursing</option>
              <option value="BS in Business Administration">BS in Business Administration</option>
              <option value="BS in Elementary Education">BS in Elementary Education</option>
              <option value="BS in Secondary Education">BS in Secondary Education</option>
              <option value="BS in Architecture">BS in Architecture</option>

            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label required-field">Year Level</label>
            <select class="form-select" name="year_level" required>
              <option value="">-- Select --</option>
              <option value="1st Year">1st Year</option>
              <option value="2nd Year">2nd Year</option>
              <option value="3rd Year">3rd Year</option>
              <option value="4th Year">4th Year</option>
              <option value="5th Year">5th Year</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label required-field">Semester</label>
            <select class="form-select" name="semester" required>
              <option value="">-- Select --</option>
              <option value="1st Semester">1st Semester</option>
              <option value="2nd Semester">2nd Semester</option>
              <option value="Summer">Summer</option>
            </select>
          </div>
        </div>

        <!-- Personal Information -->
        <div class="section-title">Personal Information</div>
        <div class="row g-3 mb-3">
          <div class="col-md-3">
            <label class="form-label required-field">Last Name</label>
            <input type="text" class="form-control" name="lastName" placeholder="Last Name" required>
          </div>
          <div class="col-md-3">
            <label class="form-label required-field">First Name</label>
            <input type="text" class="form-control" name="firstName" placeholder="First Name" required>
          </div>
          <div class="col-md-3">
            <label class="form-label required-field">Middle Name</label>
            <input type="text" class="form-control" name="middleName" placeholder="Middle Name" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Suffix</label>
            <input type="text" class="form-control" name="suffix" placeholder="Suffix (e.g., Jr.)">
          </div>
        </div>

        <!-- Address Information -->
        <div class="info-section">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label required-field">Complete Address</label>
              <input type="text" class="form-control" name="completeAddress" required>
            </div>
            <div class="col-md-3">
              <label class="form-label required-field">Zip Code</label>
              <input type="text"
                    class="form-control"
                    id="zipCode"
                    name="zipCode"
                    maxlength="4"
                    pattern="^\d{4}$"
                    required
                    oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                    placeholder="e.g., 4100">
            </div>
          </div>

          <!-- Location: Region to Barangay -->
          <div class="row g-3 mt-2">
            <div class="col-md-3">
              <label class="form-label required-field">Region</label>
              <select class="form-select" id="region" name="region" required>
                <option value="" selected disabled>-- Select --</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label required-field">Province</label>
              <select class="form-select" id="province" name="province" required>
                <option value="" selected disabled>-- Select --</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label required-field">Town/Municipality/City</label>
              <select class="form-select" id="municipality" name="municipality" required>
                <option value="" selected disabled>-- Select --</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label required-field">Barangay</label>
              <select class="form-select" id="barangay" name="barangay" required>
                <option value="" selected disabled>-- Select --</option>
              </select>
            </div>
          </div>

          <!-- Contact Numbers -->
          <div class="row g-3 mt-2">
            <div class="col-md-3">
              <label class="form-label">Land Line</label>
              <input type="text" class="form-control" name="landline" placeholder="Optional">
            </div>
            <div class="col-md-3">
              <label class="form-label required-field">Mobile Number</label>
              <input type="text"
                    class="form-control"
                    id="phoneNumber"
                    name="phoneNumber"
                    maxlength="11"
                    pattern="^09\d{9}$"
                    required
                    oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                    placeholder="e.g., 09123456789">
            </div>
          </div>
        </div>

        <!-- Personal Details -->
        <div class="info-section">
          <div class="row g-3">
            <div class="col-md-2">
              <label class="form-label required-field">Gender</label>
              <select class="form-select" id="gender" name="gender" required>
                <option value="" selected disabled>-- Select --</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label required-field">Civil Status</label>
              <select class="form-select" id="civil-status" name="civilStatus" required>
                <option value="" selected disabled>-- Select --</option>
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label required-field">Nationality</label>
              <select class="form-select" id="nationality" name="nationality" required>
                <option value="" selected disabled>-- Select --</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label required-field">Date of Birth</label>
              <input type="date" class="form-control" name="dateOfBirth" required>
            </div>
            <div class="col-md-3">
              <label class="form-label required-field">Place of Birth</label>
              <input type="text" class="form-control" name="placeOfBirth" required>
            </div>
          </div>

          <div class="row g-3 mt-2">
            <div class="col-md-6">
              <label class="form-label required-field">Email Address</label>
              <input type="email" class="form-control" name="email" placeholder="Enter email" required>
            </div>
            <div class="col-md-6">
              <label class="form-label required-field">Religion</label>
              <select class="form-select" id="religion" name="religion" required>
                <option value="" selected disabled>-- Select Religion --</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Educational Information -->
        <div class="section-title">Educational Background</div>
        <div class="info-section">
          <div class="row mb-3">
            <div class="col-md-6">
              <label class="form-label required-field">Primary School</label>
              <input type="text" class="form-control" name="primarySchool" placeholder="Enter Primary School" required>
            </div>
            <div class="col-md-3">
              <label class="form-label required-field">Year Graduated</label>
              <input type="text" class="form-control" name="primaryYearGraduated" placeholder="e.g. 2016" required>
            </div>
          </div>

          <div class="row mb-3">
            <div class="col-md-6">
              <label class="form-label required-field">Secondary School</label>
              <input type="text" class="form-control" name="secondarySchool" placeholder="Enter Secondary School" required>
            </div>
            <div class="col-md-3">
              <label class="form-label required-field">Year Graduated</label>
              <input type="text" class="form-control" name="secondaryYearGraduated" placeholder="e.g. 2022" required>
            </div>
            <div class="col-md-3">
              <label class="form-label required-field">Strand Finished</label>
              <select class="form-select" name="strandFinished" required>
                <option selected disabled required>-- Select Strand --</option>
                <option value="STEM">STEM (Science, Technology, Engineering, and Mathematics)</option>
                <option value="ABM">ABM (Accountancy, Business, and Management)</option>
                <option value="HUMSS">HUMSS (Humanities and Social Sciences)</option>
                <option value="GAS">GAS (General Academic Strand)</option>
                <option value="TVL-ICT">TVL (Information and Communications Technology)</option>
                <option value="TVL-HE">TVL (Home Economics)</option>
                <option value="TVL-AgriFishery">TVL (Agri-Fishery Arts)</option>
                <option value="TVL-IA">TVL (Industrial Arts)</option>
                <option value="Sports">Sports Track</option>
                <option value="Arts">Arts and Design Track</option>
              </select>
            </div>
          </div>

          <div class="col-md-6">
            <label class="form-label required-field">Academic Achievement</label>
            <select class="form-select" name="academicAchievement" required>
              <option selected disabled>-- Select Achievement --</option>
              <option value="With Honors">With Honors</option>
              <option value="With High Honors">With High Honors</option>
              <option value="With Highest Honors">With Highest Honors</option>
              <option value="None">None</option>
            </select>
          </div>
        </div>

        <!-- Family Information -->
        <div class="section-title">Family Information</div>

        <!-- Father Info -->
        <div class="info-section">
          <h5>Father's Information</h5>
          <div class="row mb-2">
            <div class="col-md-3">
              <label class="form-label">Family Name</label>
              <input type="text" class="form-control" name="fatherFamilyName">
            </div>
            <div class="col-md-3">
              <label class="form-label">Given Name</label>
              <input type="text" class="form-control" name="fatherGivenName">
            </div>
            <div class="col-md-3">
              <label class="form-label">Middle Name</label>
              <input type="text" class="form-control" name="fatherMiddleName">
            </div>
            <div class="col-md-3 d-flex align-items-center">
              <div class="form-check mt-4">
                <input class="form-check-input" type="checkbox" id="fatherDeceased" name="fatherDeceased">
                <label class="form-check-label" for="fatherDeceased">Deceased</label>
              </div>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Complete Address</label>
            <input type="text" class="form-control" name="fatherAddress">
          </div>
          <div class="row mb-2">
            <div class="col-md-4">
              <label class="form-label">Landline</label>
              <input type="text" class="form-control" name="fatherLandline">
            </div>
            <div class="col-md-4">
              <label class="form-label">Mobile No</label>
              <input type="text" class="form-control" name="fatherMobile">
            </div>
            <div class="col-md-4">
              <label class="form-label">Occupation</label>
              <input type="text" class="form-control" name="fatherOccupation">
            </div>
          </div>
        </div>

        <!-- Mother Info -->
        <div class="info-section">
          <h5>Mother's Information</h5>
          <div class="row mb-2">
            <div class="col-md-3">
              <label class="form-label">Family Name</label>
              <input type="text" class="form-control" name="motherFamilyName">
            </div>
            <div class="col-md-3">
              <label class="form-label">Given Name</label>
              <input type="text" class="form-control" name="motherGivenName">
            </div>
            <div class="col-md-3">
              <label class="form-label">Middle Name</label>
              <input type="text" class="form-control" name="motherMiddleName">
            </div>
            <div class="col-md-3 d-flex align-items-center">
              <div class="form-check mt-4">
                <input class="form-check-input" type="checkbox" id="motherDeceased" name="motherDeceased">
                <label class="form-check-label" for="motherDeceased">Deceased</label>
              </div>
            </div>
          </div>

          <div class="row mb-2">
            <div class="col-md-4">
              <label class="form-label">Maiden Family Name</label>
              <input type="text" class="form-control" name="motherMaidenFamilyName">
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">Complete Address</label>
            <input type="text" class="form-control" name="motherAddress">
          </div>
          <div class="row mb-2">
            <div class="col-md-4">
              <label class="form-label">Landline</label>
              <input type="text" class="form-control" name="motherLandline">
            </div>
            <div class="col-md-4">
              <label class="form-label">Mobile No</label>
              <input type="text" class="form-control" name="motherMobile">
            </div>
            <div class="col-md-4">
              <label class="form-label">Occupation</label>
              <input type="text" class="form-control" name="motherOccupation">
            </div>
          </div>
        </div>

        <!-- Guardian Info -->
        <div class="info-section">
          <h5>Guardian's Information</h5>
          <div class="row mb-2">
            <div class="col-md-4">
              <label class="form-label required-field">Family Name</label>
              <input type="text" class="form-control" name="guardianFamilyName" required>
            </div>
            <div class="col-md-4">
              <label class="form-label required-field">Given Name</label>
              <input type="text" class="form-control" name="guardianGivenName" required>
            </div>
            <div class="col-md-4">
              <label class="form-label required-field">Middle Name</label>
              <input type="text" class="form-control" name="guardianMiddleName" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label required-field">Complete Address</label>
            <input type="text" class="form-control" name="guardianAddress" required>
          </div>
          <div class="row mb-2">
            <div class="col-md-3">
              <label class="form-label">Landline</label>
              <input type="text" class="form-control" name="guardianLandline">
            </div>
            <div class="col-md-3">
              <label class="form-label required-field">Mobile No</label>
              <input type="text" class="form-control" name="guardianMobile" id="guardianPhoneNumber"
              maxlength="11"
              pattern="^09\d{9}$"
              required
              oninput="this.value = this.value.replace(/[^0-9]/g, '')"
              placeholder="e.g., 09123456789">
            </div>
            <div class="col-md-3">
              <label class="form-label required-field">Occupation</label>
              <input type="text" class="form-control" name="guardianOccupation" required>
            </div>
            <div class="col-md-3">
              <label class="form-label required-field">Relationship</label>
              <input type="text" class="form-control" name="guardianRelationship" required>
            </div>
          </div>
        </div>

        <!-- Form Buttons -->
        <div class="d-flex justify-content-between mt-4">
          <a href="online_app.php?step=1" class="btn btn-secondary">Back</a>
          <button type="submit" class="btn btn-primary" formaction="online_app.php?step=3">Next</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    (() => {
      'use strict';
      const forms = document.querySelectorAll('.needs-validation');
      Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
          if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
          }
          form.classList.add('was-validated');
        }, false);
      });
    })();
    
    document.addEventListener("DOMContentLoaded", function () {
      // Student Type conditional fields
      const studentType = document.getElementById("studentType");
      const transfereeFields = document.getElementById("transfereeFields");
      const returneeFields = document.getElementById("returneeFields");

      const transfereeInputs = transfereeFields.querySelectorAll("input");
      const returneeInputs = returneeFields.querySelectorAll("input");

      studentType.addEventListener("change", function () {
        const type = this.value;

        // Reset all conditional required attributes
        transfereeInputs.forEach(input => input.required = false);
        returneeInputs.forEach(input => input.required = false);
        transfereeFields.style.display = "none";
        returneeFields.style.display = "none";

        // Show and require only the relevant fields
        if (type === "transferee") {
          transfereeFields.style.display = "block";
          transfereeInputs.forEach(input => input.required = true);
        } else if (type === "returnee") {
          returneeFields.style.display = "block";
          returneeInputs.forEach(input => input.required = true);
        }
      });

      // Load civil status options
      const civilStatusOptions = [
        "Single",
        "Married",
        "Widowed",
        "Separated",
        "Divorced"
      ];
      
      const civilStatusSelect = document.getElementById("civil-status");
      civilStatusOptions.forEach(status => {
        const option = document.createElement("option");
        option.value = status;
        option.textContent = status;
        civilStatusSelect.appendChild(option);
      });

      // Load nationality options
      const nationalityOptions = [
        "Filipino",
        "American",
        "Chinese",
        "Japanese",
        "Korean",
        "Indian",
        "British",
        "Canadian",
        "Australian",
        "Other"
      ];
      
      const nationalitySelect = document.getElementById("nationality");
      nationalityOptions.forEach(nationality => {
        const option = document.createElement("option");
        option.value = nationality;
        option.textContent = nationality;
        nationalitySelect.appendChild(option);
      });

      // Load religion options
      const religionOptions = [
        "Roman Catholic",
        "Islam",
        "Iglesia ni Cristo",
        "Evangelical",
        "Protestant",
        "Baptist",
        "Methodist",
        "Seventh-day Adventist",
        "Born Again Christian",
        "Jehovah's Witness",
        "Mormon",
        "Other Christian",
        "Buddhist",
        "Hindu",
        "Jewish",
        "None",
        "Other"
      ];
      
      const religionSelect = document.getElementById("religion");
      religionOptions.forEach(religion => {
        const option = document.createElement("option");
        option.value = religion;
        option.textContent = religion;
        religionSelect.appendChild(option);
      });

      // Load Philippine regions from API
      const regionSelect = document.getElementById("region");
      const provinceSelect = document.getElementById("province");
      const municipalitySelect = document.getElementById("municipality");
      const barangaySelect = document.getElementById("barangay");

      // Fetch regions from Philippine API
      fetch('https://psgc.gitlab.io/api/regions/')
        .then(response => response.json())
        .then(regions => {
          regions.forEach(region => {
            const option = document.createElement("option");
            option.value = region.name;
            option.textContent = region.name;
            option.dataset.code = region.code;
            regionSelect.appendChild(option);
          });
        })
        .catch(error => {
          console.error("Error fetching regions:", error);
          // Fallback data if API fails
          const fallbackRegions = [
            "National Capital Region (NCR)",
            "Region I (Ilocos Region)",
            "Region II (Cagayan Valley)",
            "Region III (Central Luzon)",
            "Region IV-A (CALABARZON)",
            "Region IV-B (MIMAROPA)",
            "Region V (Bicol Region)",
            "Region VI (Western Visayas)",
            "Region VII (Central Visayas)",
            "Region VIII (Eastern Visayas)",
            "Region IX (Zamboanga Peninsula)",
            "Region X (Northern Mindanao)",
            "Region XI (Davao Region)",
            "Region XII (SOCCSKSARGEN)",
            "Region XIII (Caraga)",
            "Cordillera Administrative Region (CAR)",
            "Bangsamoro Autonomous Region in Muslim Mindanao (BARMM)"
          ];
          
          fallbackRegions.forEach(region => {
            const option = document.createElement("option");
            option.value = region;
            option.textContent = region;
            regionSelect.appendChild(option);
          });
        });

      // Region change event
      regionSelect.addEventListener("change", function() {
        const regionName = this.value;
        const regionCode = this.options[this.selectedIndex].dataset.code;
        
        // Clear and disable dependent dropdowns
        provinceSelect.innerHTML = '<option value="" selected disabled>-- Select --</option>';
        municipalitySelect.innerHTML = '<option value="" selected disabled>-- Select --</option>';
        barangaySelect.innerHTML = '<option value="" selected disabled>-- Select --</option>';
        provinceSelect.disabled = false;
        
        if (regionName && regionCode) {
          // Fetch provinces for selected region
          fetch(`https://psgc.gitlab.io/api/regions/${regionCode}/provinces/`)
            .then(response => response.json())
            .then(provinces => {
              provinces.forEach(province => {
                const option = document.createElement("option");
                option.value = province.name;
                option.textContent = province.name;
                option.dataset.code = province.code;
                provinceSelect.appendChild(option);
              });
            })
            .catch(error => {
              console.error("Error fetching provinces:", error);
              // Fallback data if API fails
              const fallbackProvinces = ["Sample Province 1", "Sample Province 2"];
              fallbackProvinces.forEach(province => {
                const option = document.createElement("option");
                option.value = province;
                option.textContent = province;
                provinceSelect.appendChild(option);
              });
            });
        }
      });

      // Province change event
      provinceSelect.addEventListener("change", function() {
        const provinceName = this.value;
        const provinceCode = this.options[this.selectedIndex].dataset.code;
        
        // Clear and disable dependent dropdowns
        municipalitySelect.innerHTML = '<option value="" selected disabled>-- Select --</option>';
        barangaySelect.innerHTML = '<option value="" selected disabled>-- Select --</option>';
        municipalitySelect.disabled = false;
        
        if (provinceName && provinceCode) {
          // Fetch municipalities for selected province
          fetch(`https://psgc.gitlab.io/api/provinces/${provinceCode}/cities-municipalities/`)
            .then(response => response.json())
            .then(municipalities => {
              municipalities.forEach(municipality => {
                const option = document.createElement("option");
                option.value = municipality.name;
                option.textContent = municipality.name;
                option.dataset.code = municipality.code;
                municipalitySelect.appendChild(option);
              });
            })
            .catch(error => {
              console.error("Error fetching municipalities:", error);
              // Fallback data if API fails
              const fallbackMunicipalities = ["Sample Municipality 1", "Sample Municipality 2"];
              fallbackMunicipalities.forEach(municipality => {
                const option = document.createElement("option");
                option.value = municipality;
                option.textContent = municipality;
                municipalitySelect.appendChild(option);
              });
            });
        }
      });

      // Municipality change event
      municipalitySelect.addEventListener("change", function() {
        const municipalityName = this.value;
        const municipalityCode = this.options[this.selectedIndex].dataset.code;
        
        // Clear barangay dropdown
        barangaySelect.innerHTML = '<option value="" selected disabled>-- Select --</option>';
        barangaySelect.disabled = false;
        
        if (municipalityName && municipalityCode) {
          // Fetch barangays for selected municipality
          fetch(`https://psgc.gitlab.io/api/cities-municipalities/${municipalityCode}/barangays/`)
            .then(response => response.json())
            .then(barangays => {
              barangays.forEach(barangay => {
                const option = document.createElement("option");
                option.value = barangay.name;
                option.textContent = barangay.name;
                barangaySelect.appendChild(option);
              });
            })
            .catch(error => {
              console.error("Error fetching barangays:", error);
              // Fallback data if API fails
              const fallbackBarangays = ["Sample Barangay 1", "Sample Barangay 2"];
              fallbackBarangays.forEach(barangay => {
                const option = document.createElement("option");
                option.value = barangay;
                option.textContent = barangay;
                barangaySelect.appendChild(option);
              });
            });
        }
      });
    });
  </script>
  
</body>
</html>