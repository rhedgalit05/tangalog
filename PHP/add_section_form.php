<?php include 'sidebar.php'; ?>
<?php
require_once 'db_connection.php';

$course = $_GET['course'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sectionName = $_POST['section_name'];
    $subjectCodes = $_POST['subject_code'];
    $descriptions = $_POST['description'];
    $unitsArr = $_POST['units'];
    $startTimes = $_POST['start_time'];
    $endTimes = $_POST['end_time'];
    $types = $_POST['type'];
    $rooms = $_POST['room'];
    $instructors = $_POST['instructor'];
    $days = $_POST['day'];

    for ($i = 0; $i < count($subjectCodes); $i++) {
        $stmt = $conn->prepare("INSERT INTO section 
        (course, section_name, subject_code, description, units, start_time, end_time, type, room, instructor, created_at, day) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)");

        $stmt->bind_param("sssssssssss", 
            $course, 
            $sectionName, 
            $subjectCodes[$i], 
            $descriptions[$i], 
            $unitsArr[$i], 
            $startTimes[$i], 
            $endTimes[$i], 
            $types[$i], 
            $rooms[$i], 
            $instructors[$i], 
            $days[$i]
        );

        $stmt->execute();
    }

    echo "<script>alert('Section and subjects added successfully!'); window.location.href = 'add_section.php';</script>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Section - <?php echo htmlspecialchars($course); ?></title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background-color: #f0f4ff;
        }

        .content {
            margin-left: 250px; /* Adjust to match sidebar width */
            padding: 20px;
            background-color: white;
            min-height: 100vh;
        }

        h2 {
            color: #003366;
            margin-bottom: 20px;
        }

        label {
            font-weight: bold;
            color: #003366;
        }

        input, select {
            width: 100%;
            padding: 8px;
            margin-top: 4px;
            margin-bottom: 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }

        .subject-block {
            background-color: #f1f9ff;
            padding: 15px;
            border-left: 5px solid #ffcc00;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        button {
            background-color: #003366;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
        }

        button:hover {
            background-color: #002244;
        }

        @media (max-width: 768px) {
            .content {
                margin-left: 0;
            }
        }
    </style>
    <script>
        function addSubjectBlock() {
            const container = document.getElementById('subjects-container');
            const block = document.querySelector('.subject-block').cloneNode(true);
            block.querySelectorAll('input, select').forEach(input => input.value = '');
            container.appendChild(block);
        }
    </script>
</head>
<body>
    <div class="content">
        <h2>Add Section for Course: <?php echo htmlspecialchars($course); ?></h2>
        <form method="POST">
            <label>Section Name:</label>
            <input type="text" name="section_name" required>

            <div id="subjects-container">
                <div class="subject-block">
                    <label>Subject Code:</label>
                    <input type="text" name="subject_code[]" required>

                    <label>Description:</label>
                    <input type="text" name="description[]" required>

                    <label>Units:</label>
                    <input type="number" name="units[]" required>

                    <label>Start Time:</label>
                    <input type="time" name="start_time[]" required>

                    <label>End Time:</label>
                    <input type="time" name="end_time[]" required>

                    <label>Type:</label>
                    <select name="type[]" required>
                        <option value="">--Select Type--</option>
                        <option value="Lecture">Lecture</option>
                        <option value="Laboratory">Laboratory</option>
                    </select>

                    <label>Room:</label>
                    <input type="text" name="room[]" required>

                    <label>Instructor:</label>
                    <input type="text" name="instructor[]" required>

                    <label>Day:</label>
                    <select name="day[]" required>
                        <option value="">--Select Day--</option>
                        <option value="Monday">Monday</option>
                        <option value="Tuesday">Tuesday</option>
                        <option value="Wednesday">Wednesday</option>
                        <option value="Thursday">Thursday</option>
                        <option value="Friday">Friday</option>
                        <option value="Saturday">Saturday</option>
                    </select>
                </div>
            </div>

            <button type="button" onclick="addSubjectBlock()">+ Add Another Subject</button><br><br>
            <button type="submit">Submit Section</button>
        </form>
    </div>
</body>
</html>
