<?php
session_start();
include '../connection.php';

// Check if teacher is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'teacher') {
    die("Access denied");
}

$teacher_id = $_SESSION['user_id'];

// Get schedule ordered by day (Saturday first, then Sunday, etc.)
$sql = "SELECT 
            c.department,
            tc.course_code, 
            c.course_name,
            tc.section_name,
            ss.class_day,
            TIME_FORMAT(ss.start_time, '%h:%i %p') as start_time,
            TIME_FORMAT(ss.end_time, '%h:%i %p') as end_time,
            s.total_student_assign as total_students
        FROM teacher_courses tc
        JOIN courses c ON tc.course_code = c.course_code
        JOIN section_schedule ss ON tc.course_code = ss.course_code AND tc.section_name = ss.section_name
        JOIN sections s ON tc.course_code = s.course_code AND tc.section_name = s.section_name
        WHERE tc.teacher_id = ?
        ORDER BY 
            FIELD(ss.class_day, 'Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'),
            ss.start_time";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();
$schedule = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Teaching Schedule - Printable</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background: #fff;
            color: #333;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid #1e40af;
        }
        .header h1 {
            color: #1e40af;
            font-size: 28px;
            margin: 0;
        }
        .teacher-info {
            background: #f0f9ff;
            padding: 12px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            border-left: 4px solid #3b82f6;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.05);
        }
        th {
            background-color: #dbeafe;
            color: #1e40af;
            font-weight: 600;
            padding: 12px 15px;
            text-align: left;
            border: 1px solid #bfdbfe;
        }
        td {
            padding: 12px 15px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
        }
        tr:nth-child(even) {
            background-color: #f8fafc;
        }
        tr:hover {
            background-color: #eff6ff;
        }
        .day-section {
            margin-top: 30px;
        }
        .day-header {
            background: #3b82f6;
            color: white;
            padding: 10px 15px;
            font-size: 18px;
            font-weight: 600;
            border-radius: 6px;
            margin-bottom: 12px;
        }
        .no-schedule {
            text-align: center;
            padding: 40px;
            color: #64748b;
            font-size: 18px;
        }
        @media print {
            body { padding: 10px; }
            .container { max-width: none; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Teaching Schedule</h1>
        </div>

        <!-- Include teacher info -->
        <?php include 'teacher_info.php'; ?>

        <?php if (empty($schedule)): ?>
            <div class="no-schedule">
                <p>No teaching schedule available.</p>
            </div>
        <?php else: ?>
            <?php
            // Group by day
            $days = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
            $byDay = [];
            foreach ($schedule as $row) {
                $byDay[$row['class_day']][] = $row;
            }

            foreach ($days as $day):
                if (empty($byDay[$day])) continue;
            ?>
                <div class="day-section">
                    <div class="day-header"><?= htmlspecialchars($day) ?></div>
                    <table>
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Course Code</th>
                                <th>Course Name</th>
                                <th>Section</th>
                                <th>Students</th>
                                <th>Department</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($byDay[$day] as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['start_time']) ?> – <?= htmlspecialchars($row['end_time']) ?></td>
                                    <td><?= htmlspecialchars($row['course_code']) ?></td>
                                    <td><?= htmlspecialchars($row['course_name']) ?></td>
                                    <td><?= htmlspecialchars($row['section_name']) ?></td>
                                    <td><?= htmlspecialchars($row['total_students']) ?></td>
                                    <td><?= htmlspecialchars($row['department']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script>
        // Auto-print friendly (optional)
        window.print();
    </script>
</body>
</html>