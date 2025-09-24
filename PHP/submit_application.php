<?php
// submit_application.php

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    require 'db_connection.php';

    // --- Core fields ---
    $application_id  = trim($_POST['applicationId'] ?? '');
    $first_name      = trim($_POST['firstName'] ?? '');
    $last_name       = trim($_POST['lastName'] ?? '');
    $middle_name     = trim($_POST['middleName'] ?? '');
    $email           = trim($_POST['email'] ?? '');
    $rawCourse       = trim($_POST['desiredCourse'] ?? '');
    $rawYearLevel    = trim($_POST['year_level'] ?? '');
    $type_of_student = trim($_POST['studentType'] ?? '');
    $status          = 'pending';
    $submitted_at    = date('Y-m-d H:i:s');

    // --- Map full course names to short codes ---
    $courseMap = [
        'BS in Information Technology'         => 'BSIT',
        'BS in Computer Science'                => 'BSCS',
        'BS in Nursing'                          => 'BSN',
        'BS in Business Administration'         => 'BSBA',
        'BS in Elementary Education'            => 'BEED',
        'BS in Secondary Education'             => 'BSED',
        'BS in Architecture'                     => 'BSA'
    ];
    $course = $courseMap[$rawCourse] ?? $rawCourse; // fallback if not found

    // --- Normalize year level ---
    $yearLevelMap = [
        '1st Year' => '1st',
        '2nd Year' => '2nd',
        '3rd Year' => '3rd',
        '4th Year' => '4th',
        '5th Year' => '5th'

    ];
    $year_level = $yearLevelMap[$rawYearLevel] ?? $rawYearLevel;

    // --- Additional fields (JSON) ---
    $additionalData = [
        'suffix'            => trim($_POST['suffix'] ?? ''),
        'completeAddress'   => trim($_POST['completeAddress'] ?? ''),
        'zipCode'           => trim($_POST['zipCode'] ?? ''),
        'region'            => trim($_POST['region'] ?? ''),
        'province'          => trim($_POST['province'] ?? ''),
        'municipality'      => trim($_POST['municipality'] ?? ''),
        'barangay'          => trim($_POST['barangay'] ?? ''),
        'landline'          => trim($_POST['landline'] ?? ''),
        'phoneNumber'       => trim($_POST['phoneNumber'] ?? ''),
        'gender'            => trim($_POST['gender'] ?? ''),
        'civilStatus'       => trim($_POST['civilStatus'] ?? ''),
        'nationality'       => trim($_POST['nationality'] ?? ''),
        'dateOfBirth'       => trim($_POST['dateOfBirth'] ?? ''),
        'placeOfBirth'      => trim($_POST['placeOfBirth'] ?? ''),
        'religion'          => trim($_POST['religion'] ?? ''),
        'primarySchool'     => trim($_POST['primarySchool'] ?? ''),
        'primaryYearGraduated' => trim($_POST['primaryYearGraduated'] ?? ''),
        'secondarySchool'   => trim($_POST['secondarySchool'] ?? ''),
        'secondaryYearGraduated' => trim($_POST['secondaryYearGraduated'] ?? ''),
        'strandFinished'    => trim($_POST['strandFinished'] ?? ''),
        'academicAchievement' => trim($_POST['academicAchievement'] ?? ''),
        'father' => [
            'familyName' => trim($_POST['fatherFamilyName'] ?? ''),
            'givenName'  => trim($_POST['fatherGivenName'] ?? ''),
            'middleName' => trim($_POST['fatherMiddleName'] ?? ''),
            'deceased'   => (isset($_POST['fatherDeceased']) && $_POST['fatherDeceased'] === 'on') ? 'Yes' : 'No',
            'address'    => trim($_POST['fatherAddress'] ?? ''),
            'landline'   => trim($_POST['fatherLandline'] ?? ''),
            'mobile'     => trim($_POST['fatherMobile'] ?? ''),
            'occupation' => trim($_POST['fatherOccupation'] ?? ''),
        ],
        'mother' => [
            'familyName'       => trim($_POST['motherFamilyName'] ?? ''),
            'givenName'        => trim($_POST['motherGivenName'] ?? ''),
            'middleName'       => trim($_POST['motherMiddleName'] ?? ''),
            'deceased'         => (isset($_POST['motherDeceased']) && $_POST['motherDeceased'] === 'on') ? 'Yes' : 'No',
            'maidenFamilyName' => trim($_POST['motherMaidenFamilyName'] ?? ''),
            'maidenGivenName'  => trim($_POST['motherMaidenGivenName'] ?? ''),
            'maidenMiddleName' => trim($_POST['motherMaidenMiddleName'] ?? ''),
            'address'          => trim($_POST['motherAddress'] ?? ''),
            'landline'         => trim($_POST['motherLandline'] ?? ''),
            'mobile'           => trim($_POST['motherMobile'] ?? ''),
            'occupation'       => trim($_POST['motherOccupation'] ?? ''),
        ],
        'guardian' => [
            'familyName'   => trim($_POST['guardianFamilyName'] ?? ''),
            'givenName'    => trim($_POST['guardianGivenName'] ?? ''),
            'middleName'   => trim($_POST['guardianMiddleName'] ?? ''),
            'address'      => trim($_POST['guardianAddress'] ?? ''),
            'mobile'       => trim($_POST['guardianMobile'] ?? ''),
            'occupation'   => trim($_POST['guardianOccupation'] ?? ''),
            'relationship' => trim($_POST['guardianRelationship'] ?? ''),
        ]
    ];

    $json_additional_data = json_encode($additionalData);
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("JSON encoding error: " . json_last_error_msg());
        die("Error encoding application data.");
    }

    // --- Insert into DB ---
    $stmt = $conn->prepare("INSERT INTO admission_application (
        application_id, first_name, last_name, middle_name, email,
        course, year_level, type_of_student, status, submitted_at, additional_data
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt->bind_param("sssssssssss",
        $application_id,
        $first_name,
        $last_name,
        $middle_name,
        $email,
        $course,       // short course code
        $year_level,   // short year
        $type_of_student,
        $status,
        $submitted_at,
        $json_additional_data
    );

    if ($stmt->execute()) {
        header("Location: online_app.php?step=4&success=1");
        exit;
    } else {
        echo "❌ Error saving application: " . $stmt->error;
        error_log("MySQL Error: " . $stmt->error);
    }

    $stmt->close();
    $conn->close();
} else {
    echo "❌ Invalid request.";
}
?>
