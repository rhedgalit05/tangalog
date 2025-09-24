<!-- NCST Registration Page Clone -->
<?php
$selectedCourse = isset($_GET['course']) ? htmlspecialchars($_GET['course']) : '';
?>

<?php echo $selectedCourse; ?>





<!--Do not touch. This was just a copy. The updated version is the regform.php-->
















<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>NCST Registration</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    body {
      margin: 0;
      font-family: Arial, sans-serif;
    }

    .sidebar {
      width: 250px;
      height: 100vh;
      background: linear-gradient(to bottom, #0a0a33, #34075f);
      color: white;
      position: fixed;
    }

    .sidebar-header {
      display: flex;
      align-items: center;
      padding: 1rem;
      border-bottom: 1px solid #444;
    }

    .sidebar-header img {
      width: 40px;
      margin-right: 10px;
    }

    .sidebar-header span {
      font-weight: bold;
    }

    .sidebar .nav-link {
      color: white;
      padding: 1rem;
      display: flex;
      align-items: center;
    }

    .sidebar .nav-link.active, .sidebar .nav-link:hover {
      background-color: #4b3b8d;
    }

    .sidebar .nav-link i {
      margin-right: 10px;
    }

    .main {
      margin-left: 250px;
      padding: 2rem;
    }

    .section-title {
      font-weight: bold;
      font-size: 1.2rem;
      background-color: #00acc1;
      color: white;
      padding: 0.25rem 0.75rem;
      border-radius: 5px;
      display: inline-block;
      margin-bottom: 1rem;
    }

    .form-control, .form-select {
      margin-bottom: 1rem;
    }
  </style>
  <script>
    
    //START OF API
    document.addEventListener("DOMContentLoaded", function () {
      const regionSelect = document.getElementById("region");
      const provinceSelect = document.getElementById("province");
      const municipalitySelect = document.getElementById("municipality");
      const barangaySelect = document.getElementById("barangay");
    
      // Load Regions
      fetch("https://psgc.gitlab.io/api/regions/")
        .then(res => res.json())
        .then(data => {
          data.forEach(region => {
            const option = document.createElement("option");
            option.value = region.code;
            option.textContent = region.name;
            regionSelect.appendChild(option);
          });
        });
    
      // When Region Changes → Load Provinces
      regionSelect.addEventListener("change", function () {
        provinceSelect.innerHTML = '<option>-- Select --</option>';
        municipalitySelect.innerHTML = '<option>-- Select --</option>';
        barangaySelect.innerHTML = '<option>-- Select --</option>';
    
        if (!this.value) return;
    
        fetch(`https://psgc.gitlab.io/api/regions/${this.value}/provinces/`)
          .then(res => res.json())
          .then(data => {
            data.forEach(province => {
              const option = document.createElement("option");
              option.value = province.code;
              option.textContent = province.name;
              provinceSelect.appendChild(option);
            });
          });
      });
    
      // When Province Changes → Load Municipalities
      provinceSelect.addEventListener("change", function () {
        municipalitySelect.innerHTML = '<option>-- Select --</option>';
        barangaySelect.innerHTML = '<option>-- Select --</option>';
    
        if (!this.value) return;
    
        fetch(`https://psgc.gitlab.io/api/provinces/${this.value}/cities-municipalities/`)
          .then(res => res.json())
          .then(data => {
            data.forEach(city => {
              const option = document.createElement("option");
              option.value = city.code;
              option.setAttribute('data-type', city.isCity ? 'city' : 'municipality');
              option.textContent = city.name;
              municipalitySelect.appendChild(option);
            });
          });
      });
    
      // When Municipality Changes → Load Barangays (Correct Endpoint)
      municipalitySelect.addEventListener("change", function () {
        barangaySelect.innerHTML = '<option>-- Select --</option>';
        const selectedOption = municipalitySelect.options[municipalitySelect.selectedIndex];
        const type = selectedOption.getAttribute("data-type");
        const code = this.value;
    
        if (!code || !type) return;
    
        const endpoint =
          type === "city"
            ? `https://psgc.gitlab.io/api/cities/${code}/barangays/`
            : `https://psgc.gitlab.io/api/municipalities/${code}/barangays/`;
    
        fetch(endpoint)
          .then(res => res.json())
          .then(data => {
            data.forEach(barangay => {
              const option = document.createElement("option");
              option.value = barangay.code;
              option.textContent = barangay.name;
              barangaySelect.appendChild(option);
            });
          });
      });
    });
   

// Call this when the page loads
window.addEventListener("load", fetchGenders);
// Simulate fetching civil status options
async function fetchCivilStatus() {
  const response = await new Promise(resolve => {
    setTimeout(() => {
      resolve({
        status: 200,
        json: () => Promise.resolve([
          "Single",
          "Married",
          "Widowed",
          "Separated",
          "Divorced"
        ])
      });
    }, 500);
  });

  if (response.status === 200) {
    const data = await response.json();
    const select = document.getElementById("civil-status");
    data.forEach(status => {
      const option = document.createElement("option");
      option.value = status;
      option.textContent = status;
      select.appendChild(option);
    });
  }
}

// Simulate fetching nationality options
async function fetchNationalities() {
  const response = await new Promise(resolve => {
    setTimeout(() => {
      resolve({
        status: 200,
        json: () => Promise.resolve([
          "Filipino",
          "American",
          "Chinese",
          "Japanese",
          "Korean",
          "Indian",
          "Others"
        ])
      });
    }, 500);
  });

  if (response.status === 200) {
    const data = await response.json();
    const select = document.getElementById("nationality");
    data.forEach(nationality => {
      const option = document.createElement("option");
      option.value = nationality;
      option.textContent = nationality;
      select.appendChild(option);
    });
  }
}
// Simulated API fetch for religions
async function fetchReligions() {
  const response = await new Promise(resolve => {
    setTimeout(() => {
      resolve({
        status: 200,
        json: () => Promise.resolve([
          "Roman Catholic",
          "Iglesia ni Cristo",
          "Born Again",
          "Muslim",
          "Buddhist",
          "Protestant",
          "Jehovah's Witness",
          "Seventh-day Adventist",
          "Atheist",
          "Others"
        ])
      });
    }, 500);
  });

  if (response.status === 200) {
    const religions = await response.json();
    const select = document.getElementById("religion");

    religions.forEach(religion => {
      const option = document.createElement("option");
      option.value = religion;
      option.textContent = religion;
      select.appendChild(option);
    });
  }
}

  // Call all fetch functions on page load
window.addEventListener("load", () => {
 
  fetchCivilStatus();
  fetchNationalities();
  fetchReligions();


});


    
</script>
    
    
</head>
<body>
  <form class="needs-validation" novalidate>
  <!--<div class="sidebar">
    <div class="sidebar-header">
      <img src="/path-to-your-logo.png" alt="NCST Logo">
      <span>NCST Registration</span>
    </div>
    <a class="nav-link" href="#"><i class="fas fa-list"></i> Requirements</a>
    <a class="nav-link" href="#"><i class="fas fa-file-alt"></i> Senior High School</a>
    <a class="nav-link active" href="#"><i class="fas fa-file-alt"></i> College</a>
  </div>-->

<form class="needs-validation" novalidate>
  <div class="main">
    <div class="container">
      <div class="section-title">Desired Course</div>
      <select class="form-select" required>
   
        <option value="" >-- Select Course --</option>

<!-- Bachelor Degrees -->
<option>BS in Architecture</option>
<option>BS in Industrial Engineering</option>
<option>BS in Electronics Engineering</option>
<option>BS in Computer Engineering</option>
<option>BS in Accountancy</option>
<option>BS in Management Accounting</option>
<option>BS in Customs Administration</option>
<option>BS in Real Estate Management</option>
<option>BS in Public Administration</option>
<option>BS in Entrepreneurship</option>
<option>BS in Business Administration – Marketing Management</option>
<option>BS in Business Administration – Operations Management</option>
<option>BS in Business Administration – Financial Management</option>
<option>BS in Hospitality Management</option>
<option>BS in Tourism Management</option>
<option>BS in Criminology</option>
<option>BS in Industrial Security Management</option>
<option>BS in Information Technology</option>
<option>BS in Computer Science</option>
<option>BS in Psychology</option>
<option>BA in Communication</option>
<option>BSEd – Major in English</option>
<option>BSEd – Major in Mathematics</option>
<option>BSEd – Major in Filipino</option>
<option>BSEd – Major in Social Studies</option>

<!-- Associate Degrees -->
<option>Associate in Computer Technology</option>
<option>Associate in Office Management</option>

      </select>

      <div class="section-title">Personal Information</div>
      <div class="row">
        <div class="col-md-3"><input type="text" class="form-control" placeholder="Last Name" required></div>
        <div class="col-md-3"><input type="text" class="form-control" placeholder="First Name"required></div>
        <div class="col-md-3"><input type="text" class="form-control" placeholder="Middle Name"required></div>
        <div class="col-md-3"><input type="text" class="form-control" placeholder="Suffix"></div>
      </div>

      <div class="row">
              <label class="form-label">Suffix</label>
              <input type="text" class="form-control">
            </div>
          </div>

          <div class="row g-2 mb-3">
            <div class="col-md-10">
              <label class="form-label">Complete Address</label>
              <input type="text" class="form-control" required>
            </div>
            <div class="col-md-2">
              <label class="form-label">Zip Code</label>
              <input type="text"
              class="form-control"
              id="zipCode"
              name="zipCode"
              maxlength="4"
              pattern="^\d{4}$"
              required
              oninput="this.value = this.value.replace(/[^0-9]/g, '')"
              placeholder="e.g., 4100"
          >
            </div>
          </div>

          <div class="row g-2 mb-3">
            <div class="col-md-3">
              <label class="form-label">Region</label>
              <select class="form-select" id="region" required>
                <option>-- Select --</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">Province</label>
              <select class="form-select" id="province" required>
                <option>-- Select --</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">Town/Municipality/City</label>
              <select class="form-select" id="municipality" required>
                <option>-- Select --</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">Barangay</label>
              <select class="form-select" id="barangay" required>
                <option>-- Select --</option>
              </select>
            </div>
          </div>
          

          <div class="row g-2 mb-3">
            <div class="col-md-3">
              <label class="form-label">Land Line</label>
              <input type="text" class="form-control">
            </div>
            <div class="col-md-3">
              <label class="form-label">Mobile No</label>
              <input type="text" class="form-control"   id="phoneNumber"
              name="phoneNumber"
              maxlength="11"
              pattern="^09\d{9}$"
              required
              oninput="this.value = this.value.replace(/[^0-9]/g, '')"
              placeholder="e.g., 09123456789">
            </div>
          </div>

        
      <div class="row g-2 mb-3">
        <div class="col-md-2">
          <label class="form-label">Gender</label>
          <select class="form-select" id="gender" required>
            <option value="" selected disabled>-- Select --</option>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Civil Status</label>
          <select class="form-select" id="civil-status" required>
            <option value="">-- Select --</option>
          </select>
        </div>
        
        <div class="col-md-2">
          <label class="form-label">Nationality</label>
          <select class="form-select" id="nationality" required>
            <option value="">-- Select --</option>
          </select>
        </div>
        
            <div class="col-md-3">
              <label class="form-label">Date Of Birth</label>
              <input type="date" class="form-control" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Place of Birth</label>
              <input type="text" class="form-control"required>
            </div>
          </div>
          <form class="p-4 border rounded bg-light">
            <!-- Email and Religion -->
            <div class="row mb-3">
              <div class="col-md-6">
                <label class="form-label">Email Address</label>
                <input type="email" class="form-control" placeholder="Enter email"required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Religion</label>
                <select class="form-select" id="religion" required>
                  <option selected disabled value="">-- Select Religion --</option>
                </select>
              </div>
        <!-- Educational Information -->
<div class="border rounded p-3 mb-3 bg-white">
  <h5 class="mb-3 text-primary">Educational Information</h5>

  <div class="row mb-3">
    <div class="col-md-6">
      <label class="form-label">Primary School</label>
      <input type="text" class="form-control" placeholder="Enter Primary School" required>
    </div>
    <div class="col-md-3">
      <label class="form-label">Year Graduated</label>
      <input type="text" class="form-control" placeholder="e.g. 2016" required>
    </div>
  </div>
  
  <div class="row mb-3">
    <div class="col-md-6">
      <label class="form-label">Secondary School</label>
      <input type="text" class="form-control" placeholder="Enter Secondary School" required>
    </div>
    <div class="col-md-3">
      <label class="form-label">Year Graduated</label>
      <input type="text" class="form-control" placeholder="e.g. 2022" required>
    </div>
    <div class="col-md-3">
      <label class="form-label">Strand Finished</label>
      <select class="form-select" required>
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
    <label class="form-label">Academic Achievement</label>
    <select class="form-select" name="academic_achievement" required>
      <option selected disabled>-- Select Achievement --</option>
      <option value="With Honors">With Honors</option>
      <option value="With High Honors">With High Honors</option>
      <option value="With Highest Honors">With Highest Honors</option>
      <option value="None">None</option>
    </select>
  </div>
  
  
          
            <!-- Father Info -->
            <div class="border rounded p-3 mb-3 bg-white">
              <h5 class="text-primary">Father's Information</h5>
              <div class="row mb-2">
                <div class="col-md-3">
                  <label class="form-label">Family Name</label>
                  <input type="text" class="form-control">
                </div>
                <div class="col-md-3">
                  <label class="form-label">Given Name</label>
                  <input type="text" class="form-control">
                </div>
                <div class="col-md-3">
                  <label class="form-label">Middle Name</label>
                  <input type="text" class="form-control">
                </div>
                <div class="col-md-3 d-flex align-items-center">
                  <div class="form-check mt-4">
                    <input class="form-check-input" type="checkbox" id="fatherDeceased">
                    <label class="form-check-label" for="fatherDeceased">Deceased</label>
                  </div>
                </div>
              </div>
              <div class="mb-3">
                <label class="form-label">Complete Address</label>
                <input type="text" class="form-control">
              </div>
              <div class="row mb-2">
                <div class="col-md-4">
                  <label class="form-label">Landline</label>
                  <input type="text" class="form-control">
                </div>
                <div class="col-md-4">
                  <label class="form-label">Mobile No</label>
                  <input type="text" class="form-control">
                </div>
                <div class="col-md-4">
                  <label class="form-label">Occupation</label>
                  <input type="text" class="form-control">
                </div>
              </div>
            </div>
          
            <!-- Mother Info -->
            <div class="border rounded p-3 mb-3 bg-white">
              <h5 class="text-primary">Mother's Information</h5>
              <div class="row mb-2">
                <div class="col-md-3">
                  <label class="form-label">Family Name</label>
                  <input type="text" class="form-control">
                </div>
                <div class="col-md-3">
                  <label class="form-label">Given Name</label>
                  <input type="text" class="form-control">
                </div>
                <div class="col-md-3">
                  <label class="form-label">Middle Name</label>
                  <input type="text" class="form-control">
                </div>
                <div class="col-md-3 d-flex align-items-center">
                  <div class="form-check mt-4">
                    <input class="form-check-input" type="checkbox" id="motherDeceased">
                    <label class="form-check-label" for="motherDeceased">Deceased</label>
                  </div>
                </div>
              </div>
          
              <div class="row mb-2">
                <div class="col-md-4">
                  <label class="form-label">Maiden Family Name</label>
                  <input type="text" class="form-control">
                </div>
                <div class="col-md-4">
                  <label class="form-label">Maiden Given Name</label>
                  <input type="text" class="form-control">
                </div>
                <div class="col-md-4">
                  <label class="form-label">Maiden Middle Name</label>
                  <input type="text" class="form-control">
                </div>
              </div>
          
              <div class="mb-3">
                <label class="form-label">Complete Address</label>
                <input type="text" class="form-control">
              </div>
              <div class="row mb-2">
                <div class="col-md-4">
                  <label class="form-label">Landline</label>
                  <input type="text" class="form-control">
                </div>
                <div class="col-md-4">
                  <label class="form-label">Mobile No</label>
                  <input type="text" class="form-control">
                </div>
                <div class="col-md-4">
                  <label class="form-label">Occupation</label>
                  <input type="text" class="form-control">
                </div>
              </div>
            </div>
          
            <!-- Guardian Info -->
            <div class="border rounded p-3 mb-4 bg-white">
              <h5 class="text-primary">Guardian's Information</h5>
              <div class="row mb-2">
                <div class="col-md-4">
                  <label class="form-label">Family Name</label>
                  <input type="text" class="form-control" required>
                </div>
                <div class="col-md-4">
                  <label class="form-label">Given Name</label>
                  <input type="text" class="form-control" required>
                </div>
                <div class="col-md-4">
                  <label class="form-label">Middle Name</label>
                  <input type="text" class="form-control" required>
                </div>
              </div>
              <div class="mb-3">
                <label class="form-label">Complete Address</label>
                <input type="text" class="form-control" required>
              </div>
              <div class="row mb-2">
                <div class="col-md-3">
                  <label class="form-label">Landline</label>
                  <input type="text" class="form-control">
                </div>
                <div class="col-md-3">
                  <label class="form-label">Mobile No</label>
                  <input type="text" class="form-control"   id="phoneNumber"
                  name="phoneNumber"
                  maxlength="11"
                  pattern="^09\d{9}$"
                  required
                  oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                  placeholder="e.g., 09123456789">>
                </div>
                <div class="col-md-3">
                  <label class="form-label">Occupation</label>
                  <input type="text" class="form-control" required>
                </div>
                <div class="col-md-3">
                  <label class="form-label">Relationship</label>
                  <input type="text" class="form-control" required>
                </div>
              </div>
            </div>
          
            <!-- Buttons -->
            <div class="text-end">
              <button type="submit" class="btn btn-success">Submit</button>
              <form class="needs-validation" novalidate>
                <button type="reset" class="btn btn-secondary">Cancel</button>
              </form>
              
            </div>
          </form>
          
        </div>

      </main>
    </div>
  </div>
</form>
  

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
  </script>
</body>
</html>