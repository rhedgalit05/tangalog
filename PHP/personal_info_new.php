<?php
// Retrieve selected course and campus from previous page
$selectedCourse = isset($_GET['course']) ? htmlspecialchars($_GET['course']) : 'N/A';
$selectedCampus = isset($_GET['campus']) ? htmlspecialchars($_GET['campus']) : 'N/A';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personal Information - NCST</title>
    <link rel="stylesheet" href="personal_info_new.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Personal Information</h1>
            <p class="selection-info">You have chosen <strong><?php echo $selectedCourse; ?></strong> at <strong><?php echo $selectedCampus; ?></strong>.</p>
            <p class="required-fields">* Required fields</p>
        </div>

        <form id="personalInfoForm" action="submit_application.php" method="post">
            <div class="form-group">
                <label for="admitType">Admit Type: <span class="required">*</span></label>
                <select id="admitType" name="admitType" required>
                    <option value="" disabled selected>Please select admit type</option>
                    <option value="freshman">Freshman</option>
                    <option value="transferee">Transferee</option>
                    <option value="shiftee">Shiftee</option>
                    <option value="returnee">Returnee</option>
                </select>
            </div>

            <div class="form-group">
                <label for="yearLevel">Year Level: <span class="required">*</span></label>
                <select id="yearLevel" name="yearLevel" required>
                    <option value="" disabled selected>Please select year level</option>
                    <option value="1">1st Year</option>
                    <option value="2">2nd Year</option>
                    <option value="3">3rd Year</option>
                    <option value="4">4th Year</option>
                </select>
            </div>

            <div class="form-group">
                <label for="schoolYear">School Year: <span class="required">*</span></label>
                <select id="schoolYear" name="schoolYear" required>
                    <option value="" disabled selected>Please select school year</option>
                    <option value="2024-2025">2024-2025</option>
                    <option value="2025-2026">2025-2026</option>
                    <option value="2026-2027">2026-2027</option>
                </select>
            </div>

            <div class="form-group">
                <label for="term">Term: <span class="required">*</span></label>
                <select id="term" name="term" required>
                    <option value="" disabled selected>Please select term</option>
                    <option value="1">1st Term</option>
                    <option value="2">2nd Term</option>
                    <option value="summer">Summer Term</option>
                </select>
            </div>

            <div class="form-actions">
                <button type="button" class="back-btn">Back</button>
                <button type="submit" class="next-btn">Next</button>
            </div>
        </form>
    </div>
</body>
</html>