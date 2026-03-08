<?php
session_start();
include '../connection.php';

// Check if student is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    header("Location: ../Initial/login.php");
    exit;
}

$student_id = $_SESSION['user_id'];

// Fetch schedule with teacher info
$sql = "SELECT 
            c.department,
            sc.course_code, 
            c.course_name,
            sc.section_name,
            ss.class_day,
            ss.start_time,
            ss.end_time,
            t.name as teacher_name,
            t.email as teacher_email,
            t.phone as teacher_phone
        FROM student_courses sc
        JOIN courses c ON sc.course_code = c.course_code
        JOIN section_schedule ss ON sc.course_code = ss.course_code AND sc.section_name = ss.section_name
        LEFT JOIN teacher_courses tc ON sc.course_code = tc.course_code AND sc.section_name = tc.section_name
        LEFT JOIN teachers t ON tc.teacher_id = t.teacher_id
        WHERE sc.student_id = ?
        ORDER BY 
            sc.course_code,
            sc.section_name,
            FIELD(ss.class_day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'),
            ss.start_time";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$schedule = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Group by course + section
$grouped = [];
foreach ($schedule as $row) {
    $key = $row['course_code'] . '|' . $row['section_name'];
    if (!isset($grouped[$key])) {
        $grouped[$key] = [
            'course_code' => $row['course_code'],
            'course_name' => $row['course_name'],
            'section_name' => $row['section_name'],
            'department' => $row['department'],
            'teacher_name' => $row['teacher_name'] ?? '—',
            'teacher_email' => $row['teacher_email'] ?? '—',
            'teacher_phone' => $row['teacher_phone'] ?? '—',
            'sessions' => []
        ];
    }
    $grouped[$key]['sessions'][] = [
        'day' => $row['class_day'],
        'start' => date('h:i A', strtotime($row['start_time'])),
        'end' => date('h:i A', strtotime($row['end_time']))
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>My Class Schedule - Student Wall</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <?php include '../nav.php'; ?>
    <style>
        .table-container {
            border: 2px solid #d1fae5;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        .table-header {
            background: linear-gradient(to right, #059669, #047857);
            color: white;
        }
        .table-row {
            border-bottom: 1px solid #dbeafe; /* light blue-gray for subtle separation */
        }
        .table-row:last-child {
            border-bottom: none;
        }
        .table-cell {
            padding: 1rem;
            text-align: center;
            vertical-align: middle;
            border-right: 1px solid #dbeafe; /* vertical column dividers */
        }
        .table-cell:last-child {
            border-right: none; /* no divider after last column */
        }
        .section-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 600;
            border-radius: 9999px;
            background-color: #d1fae5;
            color: #065f46;
        }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-green-50 via-white to-emerald-50 flex flex-col">

    <div class="flex-1 p-4 md:p-8">
        <div class="max-w-7xl mx-auto w-full">
            <div class="mb-8 text-center">
                <h1 class="text-3xl md:text-4xl font-bold text-green-700">My Class Schedule</h1>
                <p class="text-gray-600 mt-2">Weekly timetable with instructor contact details</p>
            </div>

            <?php if (empty($grouped)): ?>
                <div class="text-center py-16 bg-white rounded-2xl shadow-lg border border-gray-100">
                    <i class="fas fa-calendar-times text-7xl text-gray-300 mb-6"></i>
                    <h2 class="text-xl font-semibold text-gray-700 mb-2">No Classes Scheduled</h2>
                    <p class="text-gray-500 max-w-md mx-auto">
                        You haven't been assigned any class times yet.
                    </p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table class="min-w-full bg-white">
                        <thead class="table-header">
                            <tr>
                                <th class="table-cell">Course Code</th>
                                <th class="table-cell">Course Name</th>
                                <th class="table-cell">Section</th>
                                <th class="table-cell">Day</th>
                                <th class="table-cell">Time</th>
                                <th class="table-cell">Instructor</th>
                                <th class="table-cell">Email</th>
                                <th class="table-cell">Phone</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($grouped as $course): ?>
                                <?php $rowCount = count($course['sessions']); ?>
                                <?php $first = true; ?>
                                <?php foreach ($course['sessions'] as $index => $session): ?>
                                    <tr class="table-row hover:bg-green-50 transition-colors">
                                        <?php if ($first): ?>
                                            <td class="table-cell font-bold text-green-800" rowspan="<?= $rowCount ?>"><?= htmlspecialchars($course['course_code']) ?></td>
                                            <td class="table-cell" rowspan="<?= $rowCount ?>"><?= htmlspecialchars($course['course_name']) ?></td>
                                            <td class="table-cell" rowspan="<?= $rowCount ?>">
                                                <span class="section-badge"><?= htmlspecialchars($course['section_name']) ?></span>
                                            </td>
                                        <?php endif; ?>

                                        <td class="table-cell font-medium"><?= htmlspecialchars($session['day']) ?></td>
                                        <td class="table-cell text-gray-700"><?= htmlspecialchars($session['start']) ?> – <?= htmlspecialchars($session['end']) ?></td>

                                        <?php if ($first): ?>
                                            <td class="table-cell" rowspan="<?= $rowCount ?>"><?= htmlspecialchars($course['teacher_name']) ?></td>
                                            <td class="table-cell" rowspan="<?= $rowCount ?>"><?= htmlspecialchars($course['teacher_email']) ?></td>
                                            <td class="table-cell" rowspan="<?= $rowCount ?>"><?= htmlspecialchars($course['teacher_phone']) ?></td>
                                        <?php endif; ?>
                                    </tr>
                                    <?php $first = false; ?>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-6 text-sm text-gray-600 text-center">
                    <i class="fas fa-info-circle mr-1 text-green-600"></i>
                    Contact your instructor for class changes or clarifications.
                </div>
            <?php endif; ?>
        </div>
    </div>



    <script src="../theme-toggle.js"></script>
</body>
</html>