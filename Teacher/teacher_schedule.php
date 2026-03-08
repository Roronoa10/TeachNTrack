<?php
session_start();
include '../connection.php';

// Check if teacher is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'teacher') {
    header("Location: ../Initial/login.php");
    exit;
}

$teacher_id = $_SESSION['user_id'];

// Get complete schedule for the teacher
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
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>My Teaching Schedule</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
    <?php include '../nav.php'; ?>
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-indigo-50 flex flex-col">

<!-- Main Content -->
<div class="flex-1 flex flex-col md:flex-row p-6">
    <!-- Left Sidebar -->
    <div class="w-full md:w-1/4 mb-8 md:mb-0 md:mr-8">
        <div class="bg-white rounded-2xl shadow-2xl p-6">
            <h2 class="text-2xl font-bold text-center text-blue-600 mb-6">Schedule Info</h2>
            <div class="bg-blue-50 rounded-xl p-4 mb-6 border border-blue-100">
                <h3 class="font-semibold text-gray-800 mb-2">Your Role</h3>
                <p class="text-gray-700 font-medium capitalize"><?= htmlspecialchars($_SESSION['user_type']) ?></p>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="mt-6 bg-white rounded-2xl shadow-2xl p-6">
            <h3 class="text-lg font-bold text-gray-800 mb-4">Quick Actions</h3>
            <a href="teacher_schedule_pdf.php" target="_blank"
               class="block w-full py-3 rounded-xl font-medium bg-blue-100 hover:bg-blue-200 text-blue-800 shadow-md transition text-center">
                <i class="fas fa-file-pdf mr-2"></i> View & Print PDF
            </a>
        </div>
    </div>

    <!-- Main Content (Your original design) -->
    <div class="w-full md:w-3/4">
        <div class="bg-white rounded-2xl shadow-2xl p-8">
            <div class="flex justify-between items-center mb-8">
                <h1 class="text-3xl font-bold text-blue-600">My Teaching Schedule</h1>
            </div>

            <?php if (empty($schedule)): ?>
                <div class="text-center py-12 bg-gray-50 rounded-xl">
                    <i class="fas fa-calendar-times text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-600 text-lg">No teaching schedule found.</p>
                </div>
            <?php else: ?>
                <div class="space-y-6">
                    <?php
                    $grouped = [];
                    foreach ($schedule as $row) {
                        $key = $row['course_code'] . '|' . $row['section_name'];
                        if (!isset($grouped[$key])) {
                            $grouped[$key] = [
                                'course_code' => $row['course_code'],
                                'course_name' => $row['course_name'],
                                'section_name' => $row['section_name'],
                                'total_students' => $row['total_students'],
                                'department' => $row['department'],
                                'slots' => []
                            ];
                        }
                        $grouped[$key]['slots'][] = $row;
                    }

                    foreach ($grouped as $group):
                    ?>
                        <div class="bg-white rounded-2xl shadow-lg overflow-hidden transition-transform hover:shadow-xl hover:-translate-y-1">
                            <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-5 text-white">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                    <div>
                                        <h2 class="text-xl font-bold"><?= htmlspecialchars($group['course_name']) ?></h2>
                                        <p class="text-blue-100 text-sm">
                                            <?= htmlspecialchars($group['course_code']) ?> • Section <?= htmlspecialchars($group['section_name']) ?>
                                        </p>
                                    </div>
                                    <div class="flex items-center space-x-2 bg-blue-800/30 px-3 py-1 rounded-full">
                                        <i class="fas fa-users text-blue-200"></i>
                                        <span><?= htmlspecialchars($group['total_students']) ?> students</span>
                                    </div>
                                </div>
                            </div>
                            <div class="divide-y divide-gray-100">
                                <?php foreach ($group['slots'] as $slot): ?>
                                    <div class="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                        <div class="flex items-center space-x-3">
                                            <div class="bg-blue-100 w-10 h-10 rounded-full flex items-center justify-center">
                                                <i class="fas fa-clock text-blue-600"></i>
                                            </div>
                                            <div>
                                                <p class="font-medium text-gray-800"><?= htmlspecialchars($slot['class_day']) ?></p>
                                                <p class="text-sm text-gray-500"><?= htmlspecialchars($slot['start_time']) ?> – <?= htmlspecialchars($slot['end_time']) ?></p>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                <?= htmlspecialchars($group['department']) ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>



</body>
</html>

<?php
$conn->close();
?>