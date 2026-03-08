<?php
// Start session and include auth
require_once '../auth.php';
require_teacher_auth(); // Ensures only teachers can access

// Database connection
require_once '../connection.php';

$course_code = '';
$section_name = '';
$stats = [];
$daily_attendance = [];
$dates = [];

// Fetch courses assigned to teacher
$courses_query = "
    SELECT tc.course_code, c.course_name, tc.section_name
    FROM teacher_courses tc
    JOIN courses c ON tc.course_code = c.course_code
    WHERE tc.teacher_id = ?
    ORDER BY c.course_name, tc.section_name
";
$stmt = $conn->prepare($courses_query);
$stmt->bind_param("s", $_SESSION['user_id']);
$stmt->execute();
$courses_result = $stmt->get_result();
$teacher_courses = [];
while ($row = $courses_result->fetch_assoc()) {
    $teacher_courses[] = $row;
}
$stmt->close();

// Get selected course and section from GET
$course_code = $_GET['course_code'] ?? '';
$section_name = $_GET['section_name'] ?? '';

// Load data if course and section are selected
if ($course_code && $section_name && verify_teacher_course_access($conn, $course_code, $section_name)) {
    // Get course's semester_id
    $stmt = $conn->prepare("SELECT semester_id FROM courses WHERE course_code = ?");
    $stmt->bind_param("s", $course_code);
    $stmt->execute();
    $course_result = $stmt->get_result();
    $course = $course_result->fetch_assoc();
    $stmt->close();

    if (!$course || !$course['semester_id']) {
        die("Error: This course is not assigned to a semester.");
    }

    $semester_id = $course['semester_id'];

    // Get semester dates
    $stmt = $conn->prepare("SELECT start_date, end_date FROM semesters WHERE id = ?");
    $stmt->bind_param("i", $semester_id);
    $stmt->execute();
    $semester_result = $stmt->get_result();
    $semester = $semester_result->fetch_assoc();
    $stmt->close();

    if (!$semester) {
        die("Error: Semester not found.");
    }

    $start_date = new DateTime($semester['start_date']);
    $end_date = new DateTime($semester['end_date']);
    $end_date->setTime(23, 59, 59);

    // Get class days for this section
    $stmt = $conn->prepare("SELECT class_day FROM section_schedule WHERE course_code = ? AND section_name = ?");
    $stmt->bind_param("ss", $course_code, $section_name);
    $stmt->execute();
    $days_result = $stmt->get_result();
    $class_days = [];
    while ($day = $days_result->fetch_assoc()) {
        $class_days[] = $day['class_day'];
    }
    $stmt->close();

    // Get restricted dates for this semester
    $restricted_dates = [];
    $stmt = $conn->prepare("SELECT restricted_date FROM restricted_dates WHERE semester_id = ?");
    $stmt->bind_param("i", $semester_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $restricted_dates[] = $row['restricted_date'];
    }
    $stmt->close();

    // Generate all valid class dates
    $current = clone $start_date;
    $dates = [];
    while ($current <= $end_date) {
        $day_name = $current->format('l');
        $date_str = $current->format('Y-m-d');

        if (in_array($day_name, $class_days) && !in_array($date_str, $restricted_dates)) {
            $dates[] = $date_str;
        }
        $current->modify('+1 day');
    }

    // Get all students in this course
    $student_sql = "SELECT sc.student_id, s.name FROM student_courses sc JOIN students s ON sc.student_id = s.student_id WHERE sc.course_code = ? AND sc.section_name = ?";
    $stmt = $conn->prepare($student_sql);
    $stmt->bind_param("ss", $course_code, $section_name);
    $stmt->execute();
    $student_result = $stmt->get_result();
    $students = [];
    while ($row = $student_result->fetch_assoc()) {
        $students[$row['student_id']] = $row['name'];
    }
    $stmt->close();

    // Initialize all attendance as empty (not even 'A')
    foreach ($students as $id => $name) {
        foreach ($dates as $date) {
            $daily_attendance[$id][$date] = ''; // Empty by default
        }
    }

    // Now fetch actual attendance and set 'P' or 'A'
    if (!empty($dates)) {
        $placeholders = implode(',', array_fill(0, count($dates), '?'));
        $types = 'ss' . str_repeat('s', count($dates)); // course_code, section_name + one per date

        $att_sql = "SELECT student_id, attendance_date, status 
                    FROM attendance 
                    WHERE course_code = ? AND section_name = ? AND attendance_date IN ($placeholders)";
        $stmt = $conn->prepare($att_sql);

        // Build full parameter list
        $bind_params = array_merge([$course_code, $section_name], $dates);

        // Create references for bind_param
        $refs = [];
        foreach ($bind_params as $key => $value) {
            $refs[$key] = &$bind_params[$key];
        }

        call_user_func_array([$stmt, 'bind_param'], array_merge([$types], $refs));
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $status = $row['status'] === 'Present' ? 'P' : 'A';
            $daily_attendance[$row['student_id']][$row['attendance_date']] = $status;
        }
        $stmt->close();
    }

    // Calculate stats (only count dates where attendance was taken)
    foreach ($students as $id => $name) {
        $present = 0;
        $absent = 0;
        $counted_dates = 0;

        foreach ($dates as $date) {
            $status = $daily_attendance[$id][$date];
            if ($status === 'P') {
                $present++;
                $counted_dates++;
            } elseif ($status === 'A') {
                $absent++;
                $counted_dates++;
            }
            // If empty, ignore in totals
        }

        $total_counted = $present + $absent;
        $percentage = $total_counted ? round(($present / $total_counted) * 100, 1) : 0;

        $stats[$id] = [
            'name' => $name,
            'present' => $present,
            'absent' => $absent,
            'percentage' => $percentage
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Summary</title>

    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- Google Fonts: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Custom Styles -->
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }

        .gradient-bg {
            background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 50%, #f0f9ff 100%);
        }

        .card-hover {
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.04);
        }

        .card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.08);
        }

        .nav-tab {
            transition: all 0.2s ease;
            border-bottom: 3px solid transparent;
        }

        .nav-tab:hover {
            border-bottom-color: #10b981;
            color: #10b981;
        }

        .nav-tab.active {
            border-bottom-color: #10b981;
            color: #10b981;
            font-weight: 600;
        }

        .attendance-present {
            background-color: #dcfce7;
            color: #16a34a;
        }

        .attendance-absent {
            background-color: #fee2e2;
            color: #dc2626;
        }

        .attendance-empty {
            background-color: #f3f4f6;
            color: #9ca3af;
        }

        .progress-bar {
            height: 8px;
            border-radius: 4px;
            background-color: #e5e7eb;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            border-radius: 4px;
            background: linear-gradient(90deg, #10b981, #34d399);
            transition: width 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .animate-fadeIn {
            animation: fadeIn 0.5s ease-out forwards;
        }

        .sticky-header {
            position: sticky;
            top: 0;
            background-color: white;
            z-index: 10;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }
    </style>
      <?php include '../nav.php'; ?>
</head>
<body class="gradient-bg min-h-screen flex flex-col">

    <!-- Navbar Only in Body -->
  

    <!-- Main Content -->
    <div class="flex-1 container mx-auto px-4 py-8 max-w-7xl">

        <!-- Header -->
        <div class="mb-8 animate-fadeIn">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Attendance Summary</h1>
                    <p class="text-gray-600 mt-1">Track and analyze student attendance patterns</p>
                </div>
                
                <!-- Navigation Tabs -->
                <div class="flex space-x-6">
                    <a href="take.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>" 
                       class="nav-tab py-2 text-gray-600 hover:text-gray-900">
                        <i class="fas fa-calendar-check mr-2"></i>Take Attendance
                    </a>
                    <a href="update.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>" 
                       class="nav-tab py-2 text-gray-600 hover:text-gray-900">
                        <i class="fas fa-sync-alt mr-2"></i>Update
                    </a>
                    <a href="view_attendance.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>" 
                       class="nav-tab py-2 text-green-600 active">
                        <i class="fas fa-chart-bar mr-2"></i>Summary
                    </a>
                </div>
            </div>
        </div>

        <?php if ($course_code && $section_name): ?>
            <div class="animate-fadeIn" style="animation-delay: 0.1s;">
                <!-- Course Info Card -->
                <div class="bg-white rounded-xl p-6 mb-6 card-hover border border-gray-100">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div>
                            <h2 class="text-xl font-semibold text-gray-900 flex items-center">
                                <i class="fas fa-book-open text-green-600 mr-3"></i>
                                <?= htmlspecialchars($course_code) ?> - Section <?= htmlspecialchars($section_name) ?>
                            </h2>
                            <p class="text-gray-600 mt-1">
                                <?= count($dates) ?> scheduled class days, <?= count($stats) ?> students
                            </p>
                        </div>
                        
                        <div class="flex items-center space-x-3">
                            <a href="take.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>"
                               class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-medium transition-colors">
                                <i class="fas fa-edit mr-1"></i> Take Attendance
                            </a>
                        </div>
                    </div>
                </div>

                <?php if (empty($dates)): ?>
                    <!-- No Dates Found -->
                    <div class="bg-yellow-50 border border-yellow-200 p-6 rounded-xl text-center">
                        <i class="fas fa-calendar-times text-yellow-500 text-3xl mb-3"></i>
                        <p class="text-lg text-yellow-700 font-medium">No class dates found for this course</p>
                        <p class="text-yellow-600 mt-1">Check the semester schedule and class days configuration</p>
                    </div>
                <?php else: ?>
                    <!-- Summary Stats Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
                        <?php
                        $total_present = array_sum(array_column($stats, 'present'));
                        $total_absent = array_sum(array_column($stats, 'absent'));
                        $total_sessions = $total_present + $total_absent;
                        $avg_attendance = $total_sessions ? round(($total_present / $total_sessions) * 100, 1) : 0;
                        ?>
                        
                        <div class="bg-white p-5 rounded-xl card-hover border border-gray-100">
                            <div class="flex items-center">
                                <div class="p-3 rounded-lg bg-blue-50 text-blue-600 mr-4">
                                    <i class="fas fa-user-graduate text-lg"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-600">Total Students</p>
                                    <p class="text-2xl font-bold text-gray-900"><?= count($stats) ?></p>
                                </div>
                            </div>
                        </div>

                        <div class="bg-white p-5 rounded-xl card-hover border border-gray-100">
                            <div class="flex items-center">
                                <div class="p-3 rounded-lg bg-green-50 text-green-600 mr-4">
                                    <i class="fas fa-check-circle text-lg"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-600">Avg. Attendance</p>
                                    <p class="text-2xl font-bold text-gray-900"><?= $avg_attendance ?>%</p>
                                </div>
                            </div>
                            <div class="progress-bar mt-3">
                                <div class="progress-fill" style="width: <?= $avg_attendance ?>%"></div>
                            </div>
                        </div>

                        <div class="bg-white p-5 rounded-xl card-hover border border-gray-100">
                            <div class="flex items-center">
                                <div class="p-3 rounded-lg bg-purple-50 text-purple-600 mr-4">
                                    <i class="fas fa-calendar-week text-lg"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-600">Class Sessions</p>
                                    <p class="text-2xl font-bold text-gray-900"><?= count($dates) ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Get Student Photos -->
                    <?php
                    // Fetch student photos
                    $photo_sql = "SELECT student_id, photo FROM students WHERE student_id IN ('" . implode("','", array_keys($students)) . "')";
                    $photo_result = $conn->query($photo_sql);
                    $student_photos = [];
                    while ($row = $photo_result->fetch_assoc()) {
                        $student_photos[$row['student_id']] = $row['photo'];
                    }
                    ?>

                    <!-- Attendance Table -->
                    <div class="bg-white rounded-xl overflow-hidden border border-gray-200 card-hover">
                        <div class="overflow-x-auto">
                            <table class="min-w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="py-4 px-6 text-left text-xs font-medium text-gray-600 uppercase tracking-wider rounded-tl-lg">Student</th>
                                        <!-- Daily Attendance Headers -->
                                        <?php foreach ($dates as $date): ?>
                                            <th class="py-3 px-2 text-center text-xs font-medium text-gray-600 uppercase tracking-wider"
                                                title="<?= date('l', strtotime($date)) ?>">
                                                <?= (new DateTime($date))->format('M j') ?>
                                            </th>
                                        <?php endforeach; ?>
                                        <!-- Summary Headers -->
                                        <th class="py-4 px-4 text-center text-xs font-medium text-green-700 uppercase tracking-wider bg-green-50">Present</th>
                                        <th class="py-4 px-4 text-center text-xs font-medium text-red-700 uppercase tracking-wider bg-red-50">Absent</th>
                                        <th class="py-4 px-4 text-center text-xs font-medium text-blue-700 uppercase tracking-wider bg-blue-50 rounded-tr-lg">Rate</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach ($stats as $id => $data): ?>
                                        <tr class="hover:bg-gray-50 transition-colors">
                                            <!-- Student Info with Photo -->
                                            <td class="py-4 px-6">
                                                <div class="flex items-center">
                                                    <!-- Student Photo -->
                                                    <?php 
                                                    $photo_path = $student_photos[$id] ?? '';
                                                    if (!empty($photo_path) && file_exists($photo_path)): ?>
                                                        <img src="<?= htmlspecialchars($photo_path) ?>"
                                                             alt="Photo of <?= htmlspecialchars($data['name']) ?>"
                                                             class="w-10 h-10 rounded-full object-cover border border-gray-200">
                                                    <?php else: ?>
                                                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-green-100 to-blue-100 text-green-800 flex items-center justify-center border border-gray-200">
                                                            <i class="fas fa-user text-sm"></i>
                                                        </div>
                                                    <?php endif; ?>

                                                    <!-- Student Name & ID -->
                                                    <div class="ml-4">
                                                        <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($data['name']) ?></div>
                                                        <div class="text-xs text-gray-500"><?= htmlspecialchars($id) ?></div>
                                                    </div>
                                                </div>
                                            </td>

                                            <!-- Daily Attendance Cells -->
                                            <?php foreach ($dates as $date): ?>
                                                <td class="py-3 px-2 text-center">
                                                    <?php if ($daily_attendance[$id][$date] === 'P'): ?>
                                                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-full attendance-present text-xs font-medium">P</span>
                                                    <?php elseif ($daily_attendance[$id][$date] === 'A'): ?>
                                                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-full attendance-absent text-xs font-medium">A</span>
                                                    <?php else: ?>
                                                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-full attendance-empty text-xs font-medium">-</span>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endforeach; ?>

                                            <!-- Summary Columns -->
                                            <td class="py-4 px-4 text-center text-sm font-semibold text-green-700 bg-green-50"><?= $data['present'] ?></td>
                                            <td class="py-4 px-4 text-center text-sm font-semibold text-red-700 bg-red-50"><?= $data['absent'] ?></td>
                                            <td class="py-4 px-4 text-center text-sm font-semibold text-blue-700 bg-blue-50">
                                                <div class="flex flex-col items-center">
                                                    <span><?= $data['percentage'] ?>%</span>
                                                    <div class="progress-bar w-full mt-1">
                                                        <div class="progress-fill" style="width: <?= $data['percentage'] ?>%"></div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Legend -->
                    <div class="mt-6 flex justify-center items-center space-x-6 text-sm">
                        <div class="flex items-center">
                            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full attendance-present mr-2"></span>
                            <span class="text-gray-700">Present</span>
                        </div>
                        <div class="flex items-center">
                            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full attendance-absent mr-2"></span>
                            <span class="text-gray-700">Absent</span>
                        </div>
                        <div class="flex items-center">
                            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full attendance-empty mr-2"></span>
                            <span class="text-gray-700">Not Recorded</span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <!-- No Course Selected -->
            <div class="bg-white rounded-xl p-8 max-w-md mx-auto text-center card-hover">
                <div class="p-3 rounded-full bg-yellow-100 text-yellow-600 inline-flex items-center justify-center mb-4">
                    <i class="fas fa-exclamation-circle text-xl"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No Course Selected</h3>
                <p class="text-gray-600">Please select a course and section to view attendance data.</p>
                <a href="../Teacher/teacher_dashboard.php" class="mt-4 inline-block text-green-600 hover:text-green-700 font-medium">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="bg-white border-t border-gray-200 py-6 mt-12">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p class="text-gray-500 text-sm">
                © <?= date('Y') ?> Student Attendance System
            </p>
        </div>
    </footer>

</body>
</html>