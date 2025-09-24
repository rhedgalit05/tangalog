<?php include 'sidebar.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Section</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background-color: #f0f4ff;
        }

        /* Assumed sidebar width, adjust if yours is different */
        .content {
            margin-left: 250px; /* Leave space for sidebar */
            padding: 20px;
            background-color: white;
            min-height: 100vh;
        }

        h2 {
            color: #003366;
            margin-bottom: 20px;
        }

        ul {
            list-style-type: none;
            padding: 0;
        }

        li {
            margin: 10px 0;
        }

        a {
            text-decoration: none;
            color: #003366;
            background-color: #f1f9ff;
            padding: 10px 20px;
            display: inline-block;
            border-left: 5px solid #ffcc00;
            border-radius: 4px;
            transition: background-color 0.2s;
        }

        a:hover {
            background-color: #e0efff;
        }

        @media (max-width: 768px) {
            .content {
                margin-left: 0; /* Sidebar stacks on top, so content goes full width */
            }
        }
    </style>
</head>
<body>
    <div class="content">
        <h2>Select a Course to Add Section</h2>
        <ul>
            <?php
            require_once 'db_connection.php';
            $query = "SELECT course_name FROM courses1";
            $result = $conn->query($query);

            if ($result->num_rows > 0):
                while ($row = $result->fetch_assoc()):
            ?>
                <li>
                    <a href="add_section_form.php?course=<?php echo urlencode($row['course_name']); ?>">
                        <?php echo htmlspecialchars($row['course_name']); ?>
                    </a>
                </li>
            <?php
                endwhile;
            else:
            ?>
                <li>No courses found.</li>
            <?php endif; ?>
        </ul>
    </div>
</body>
</html>
