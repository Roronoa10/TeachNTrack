<?php
// Start session first
session_start();
// Security headers before any output
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Fri, 01 Jan 1990 00:00:00 GMT");
// Validate session
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    header("Location: ../Initial/login.php");
    exit;
}
// Regenerate session ID periodically
if (!isset($_SESSION['created'])) {
    $_SESSION['created'] = time();
} elseif (time() - $_SESSION['created'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}
// Fetch student data
include '../connection.php';
$student = [];
try {
    $stmt = $conn->prepare("SELECT * FROM students WHERE student_id = ?");
    $stmt->bind_param("s", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $student = $result->fetch_assoc();
    }
    $stmt->close();
} catch (Exception $e) {
    die("Error fetching student data: " . $e->getMessage());
}

// NEW: Get student's course statistics for the dashboard
function get_student_dashboard_stats($conn, $student_id) {
    // Get all courses enrolled by this student
    $stmt = $conn->prepare("
        SELECT DISTINCT sc.course_code, c.course_name, sc.section_name 
        FROM student_courses sc 
        JOIN courses c ON sc.course_code = c.course_code 
        WHERE sc.student_id = ?
        ORDER BY c.course_name, sc.section_name
    ");
    $stmt->bind_param('s', $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $courses = [];
    while ($row = $result->fetch_assoc()) {
        $courses[] = $row;
    }
    $stmt->close();
    $total_courses = count($courses);
    $total_attendance_percentage = 0;
    $total_marks_percentage = 0;
    $course_count = 0;
    $course_performance = [];
    $attendance_data = [];
    foreach ($courses as $course) {
        $course_code = $course['course_code'];
        $section_name = $course['section_name'];
        // Get attendance for this course section
        $stmt = $conn->prepare("
            SELECT 
                COUNT(*) as total_records,
                SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_count
            FROM attendance 
            WHERE course_code = ? AND section_name = ? AND student_id = ?
        ");
        $stmt->bind_param('sss', $course_code, $section_name, $student_id);
        $stmt->execute();
        $attendance_result = $stmt->get_result();
        $attendance_data_course = $attendance_result->fetch_assoc();
        $attendance_percentage = 0;
        if ($attendance_data_course['total_records'] > 0) {
            $attendance_percentage = round(($attendance_data_course['present_count'] / $attendance_data_course['total_records']) * 100, 1);
        }
        $total_attendance_percentage += $attendance_percentage;
        // Store attendance data for pie chart
        $attendance_data[] = [
            'course' => $course['course_name'] . ' - Sec ' . $section_name,
            'attendance' => $attendance_percentage
        ];
        $stmt->close();
        // Get average marks for this course section
        $stmt = $conn->prepare("
            SELECT AVG(grade) as avg_marks 
            FROM student_submissions ss
            JOIN assignments a ON ss.assignment_id = a.assignment_id
            WHERE a.course_code = ? AND a.section_name = ? AND ss.student_id = ? AND ss.grade IS NOT NULL
        ");
        $stmt->bind_param('sss', $course_code, $section_name, $student_id);
        $stmt->execute();
        $marks_result = $stmt->get_result();
        $marks_data = $marks_result->fetch_assoc();
        $avg_marks = $marks_data['avg_marks'] ?? 0;
        $total_marks_percentage += $avg_marks;
        $stmt->close();
        // Store course performance for chart
        $course_performance[] = [
            'course' => $course['course_name'] . ' - Sec ' . $section_name,
            'attendance' => $attendance_percentage,
            'marks' => $avg_marks
        ];
        $course_count++;
    }
    // Calculate overall attendance performance
    $overall_attendance = $course_count > 0 ? round($total_attendance_percentage / $course_count, 1) : 0;
    // Determine attendance performance level
    $attendance_performance = '';
    $attendance_color = '';
    if ($overall_attendance >= 80) {
        $attendance_performance = 'Excellent';
        $attendance_color = 'text-emerald-600';
    } elseif ($overall_attendance >= 71) {
        $attendance_performance = 'Good';
        $attendance_color = 'text-yellow-500';
    } else {
        $attendance_performance = 'Needs Improvement';
        $attendance_color = 'text-red-600';
    }
    return [
        'total_courses' => $total_courses,
        'total_sections' => $course_count,
        'avg_attendance' => $overall_attendance,
        'avg_marks' => $course_count > 0 ? round($total_marks_percentage / $course_count, 1) : 0,
        'course_performance' => $course_performance,
        'attendance_data' => $attendance_data,
        'attendance_performance' => $attendance_performance,
        'attendance_color' => $attendance_color
    ];
}

// Get dashboard statistics
$dashboard_stats = get_student_dashboard_stats($conn, $_SESSION['user_id']);

// Fetch Today’s Schedule
$today = date('l'); // e.g., "Monday"
$today_schedule = [];
$stmt_today = $conn->prepare("
    SELECT 
        c.course_code, 
        c.course_name,
        sc.section_name,
        ss.start_time,
        ss.end_time,
        t.name as teacher_name
    FROM student_courses sc
    JOIN courses c ON sc.course_code = c.course_code
    JOIN section_schedule ss ON sc.course_code = ss.course_code AND sc.section_name = ss.section_name
    LEFT JOIN teacher_courses tc ON sc.course_code = tc.course_code AND sc.section_name = tc.section_name
    LEFT JOIN teachers t ON tc.teacher_id = t.teacher_id
    WHERE sc.student_id = ? AND ss.class_day = ?
    ORDER BY ss.start_time
");
$stmt_today->bind_param("ss", $_SESSION['user_id'], $today);
$stmt_today->execute();
$result_today = $stmt_today->get_result();
while ($row = $result_today->fetch_assoc()) {
    $today_schedule[] = $row;
}
$stmt_today->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Student Wall</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Add Chart.js for the statistics -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Poppins', 'sans-serif'] },
                    colors: {
                        primary: '#10b981',
                        lightBg: '#f0fdf4',
                        softBg: '#dcfce7'
                    }
                }
            }
        }
    </script>
    <style>
        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, #10b981, #34d399);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.5s ease;
            z-index: 10;
        }
        .feature-card:hover::before {
            transform: scaleX(1);
        }
        body {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            overflow-x: hidden;
        }
        /* Smooth sidebar slide */
        .sidebar {
            transition: transform 0.35s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        .sidebar.hidden {
            transform: translateX(-100%);
        }
        .main-content {
            transition: margin-left 0.35s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        .chart-box { height: 400px; }
        .summary-box { border-radius:10px; padding:14px; box-shadow:0 4px 10px rgba(0,0,0,0.04); background:#fff; }
        .summary-number { font-size:26px; font-weight:700; }
        .section-divider {
            border-top: 2px solid #e5e7eb;
            margin: 3rem 0;
            position: relative;
        }
        .section-divider::before {
            content: 'Charts & Insights';
            position: absolute;
            top: -12px;
            left: 50%;
            transform: translateX(-50%);
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            padding: 0 1.5rem;
            color: #6b7280;
            font-weight: 600;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .attendance-pie-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 100%;
        }
        .attendance-performance {
            text-align: center;
            padding: 1rem;
        }
        .performance-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 9999px;
            font-weight: 600;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body class="font-sans text-gray-800 min-h-screen">
    <!-- Toggle Button (Always Visible) -->
    <button id="sidebarToggle" class="fixed top-6 left-6 z-50 p-2.5 rounded-lg bg-white shadow-md hover:bg-green-50 hover:text-green-600 transition-all">
        <i class="fas fa-bars text-xl"></i>
    </button>
    <!-- Sidebar (Initially Hidden) -->
    <div id="sidebar" class="sidebar hidden fixed left-0 top-0 h-screen w-64 bg-white/85 backdrop-blur-md border-r border-gray-200/60 z-40">
        <?php include '../Sidebar/student_sidebar.php'; ?>
    </div>
    <!-- Main Content -->
    <main id="mainContent" class="main-content ml-0 pt-6 px-6 transition-all duration-300">
        <!-- Welcome Banner -->
        <div class="bg-white/85 backdrop-blur-md rounded-2xl p-6 md:p-7 mb-6 shadow-lg border border-white/60">
            <div class="flex flex-col md:flex-row items-center gap-6">
                <div class="flex items-center gap-5">
                    <?php if (!empty($student['photo'])): ?>
                        <img src="<?= htmlspecialchars($student['photo']) ?>" alt="Student Photo" 
                             class="w-32 h-32 rounded-full object-cover border-4 border-green-100 shadow-md" />
                    <?php else: ?>
                        <div class="w-32 h-32 rounded-full bg-gradient-to-br from-green-500 to-emerald-600 flex items-center justify-center text-white text-3xl shadow-md">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                    <?php endif; ?>
                    <div>
                        <h1 class="text-2xl md:text-3xl font-semibold">
                            Welcome back, <span class="text-green-600"><?= htmlspecialchars($_SESSION['name']); ?></span>!
                        </h1>
                        <p class="text-gray-500 mt-1 font-medium">Student ID: <?= htmlspecialchars($_SESSION['user_id']); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Academic Analytics Section -->
        <section class="mb-8">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-gray-800">Academic Analytics</h2>
                <div class="flex gap-3">
                    <span class="bg-green-100 text-green-800 px-4 py-2 rounded-full text-sm font-semibold">
                        <i class="fas fa-book mr-1"></i>
                        <?= $dashboard_stats['total_courses'] ?> Courses
                    </span>
                    <span class="bg-emerald-100 text-emerald-800 px-4 py-2 rounded-full text-sm font-semibold">
                        <i class="fas fa-layer-group mr-1"></i>
                        <?= $dashboard_stats['total_sections'] ?> Sections
                    </span>
                </div>
            </div>

            <!-- Today’s Schedule -->
            <div class="bg-white rounded-2xl p-6 shadow-lg border border-gray-100 mb-8">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xl font-semibold text-gray-800 flex items-center gap-2">
                        <i class="fas fa-calendar-day text-green-500"></i>
                        Today’s Schedule – <?= $today ?>
                    </h3>
                </div>
                <?php if (!empty($today_schedule)): ?>
                    <div class="space-y-4">
                        <?php foreach ($today_schedule as $slot): ?>
                            <div class="flex items-center justify-between p-4 bg-green-50 rounded-xl border border-green-100">
                                <div>
                                    <h4 class="font-semibold text-green-800"><?= htmlspecialchars($slot['course_name']) ?></h4>
                                    <p class="text-sm text-gray-600"><?= htmlspecialchars($slot['course_code']) ?> • Section <?= htmlspecialchars($slot['section_name']) ?></p>
                                    <p class="text-sm text-gray-700 mt-1">
                                        <i class="far fa-clock text-green-600 mr-1"></i>
                                        <?= date('h:i A', strtotime($slot['start_time'])) ?> – <?= date('h:i A', strtotime($slot['end_time'])) ?>
                                    </p>
                                </div>
                                <?php if (!empty($slot['teacher_name'])): ?>
                                    <div class="text-right">
                                        <p class="text-sm font-medium text-gray-800"><?= htmlspecialchars($slot['teacher_name']) ?></p>
                                        <p class="text-xs text-gray-500">Instructor</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-6 text-gray-500">
                        <i class="fas fa-moon text-3xl mb-3 text-gray-400"></i>
                        <p class="text-lg font-medium">No classes scheduled for today</p>
                        <p class="mt-1">Enjoy your free time or review past lessons!</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Quick Stats Overview -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <div class="summary-box text-center">
                    <div class="w-16 h-16 rounded-full bg-green-100 flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-user-check text-green-600 text-xl"></i>
                    </div>
                    <p class="text-gray-500 text-sm mb-1">Average Attendance</p>
                    <div class="summary-number text-green-600 text-3xl"><?= $dashboard_stats['avg_attendance'] ?>%</div>
                </div>
                <div class="summary-box text-center">
                    <div class="w-16 h-16 rounded-full bg-emerald-100 flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-chart-line text-emerald-600 text-xl"></i>
                    </div>
                    <p class="text-gray-500 text-sm mb-1">Average Marks</p>
                    <div class="summary-number text-emerald-600 text-3xl"><?= $dashboard_stats['avg_marks'] ?>%</div>
                </div>
                <div class="summary-box text-center">
                    <div class="w-16 h-16 rounded-full bg-teal-100 flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-trophy text-teal-600 text-xl"></i>
                    </div>
                    <p class="text-gray-500 text-sm mb-1">Overall Performance</p>
                    <div class="summary-number text-teal-600 text-3xl">
                        <?= round(($dashboard_stats['avg_attendance'] + $dashboard_stats['avg_marks']) / 2, 1) ?>%
                    </div>
                </div>
                <div class="summary-box text-center">
                    <div class="w-16 h-16 rounded-full bg-lime-100 flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-star text-lime-600 text-xl"></i>
                    </div>
                    <p class="text-gray-500 text-sm mb-1">Engagement Score</p>
                    <div class="summary-number text-lime-600 text-3xl">
                        <?= round($dashboard_stats['avg_attendance'] * 0.6 + $dashboard_stats['avg_marks'] * 0.4, 1) ?>%
                    </div>
                </div>
            </div>
        </section>

        <!-- Section Divider -->
        <div class="section-divider"></div>

        <!-- Features Grid Section -->
        <section class="mb-12">
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-gray-800 text-center">Student Tools & Features</h2>
                <p class="text-gray-600 text-center mt-2">Access all your academic resources and management tools</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php
                $cards = [
                    ['title' => 'My Courses', 'desc' => 'Access your enrolled courses and materials', 'icon' => 'fa-book-open', 'url' => '../Course/manage_course.php', 'color' => 'from-emerald-500 to-teal-600'],
                    ['title' => 'Attendance', 'desc' => 'View your attendance records', 'icon' => 'fa-calendar-check', 'url' => '../Attendance/student_attendance.php', 'color' => 'from-green-500 to-emerald-600'],
                    ['title' => 'Attendance Request', 'desc' => 'Make an attendance request', 'icon' => 'fa-user-clock', 'url' => '../Absent/attendance_request.php', 'color' => 'from-teal-500 to-cyan-600'],
                    ['title' => 'Result', 'desc' => 'Check your academic performance', 'icon' => 'fa-chart-line', 'url' => '../Result/results_student.php', 'color' => 'from-emerald-500 to-green-600'],
                    ['title' => 'Super Calendar', 'desc' => 'See Academic Extensions', 'icon' => 'fa-calendar-days', 'url' => '../Super_Calender/super_calender_student.php?student_id=' . $_SESSION['user_id'], 'color' => 'from-cyan-500 to-blue-600'],
                    ['title' => 'Progress', 'desc' => 'See Your Progress', 'icon' => 'fa-tasks', 'url' => '../Student_Progress/student_progress.php', 'color' => 'from-green-500 to-lime-600'],
                    ['title' => 'Schedule', 'desc' => 'View your class timetable', 'icon' => 'fa-calendar-alt', 'url' => '../Student/student_schedule.php', 'color' => 'from-emerald-500 to-teal-600'],
                    ['title' => 'Resources', 'desc' => 'Access study materials', 'icon' => 'fa-file-download', 'url' => '../Resources/manage_course.php', 'color' => 'from-teal-500 to-emerald-600'],
                    ['title' => 'Messages', 'desc' => 'Communicate with teachers', 'icon' => 'fa-comments', 'url' => '../Messege/messege_courses.php', 'color' => 'from-emerald-500 to-cyan-600'],
                    ['title' => 'Course Analytics', 'desc' => 'All Course Overview', 'icon' => 'fa-chart-pie', 'url' => '../Student/course_analytics_dashboard.php', 'color' => 'from-emerald-500 to-cyan-600'],
                ];
                foreach ($cards as $card): ?>
                    <a href="<?= $card['url'] ?>" class="feature-card block bg-white rounded-xl p-6 shadow-md border border-gray-100 hover:shadow-xl transition-all duration-400 group h-full">
                        <div class="w-16 h-16 rounded-xl bg-gradient-to-br from-green-500 to-emerald-600 flex items-center justify-center mb-4">
                            <i class="fas <?= $card['icon'] ?> text-white text-2xl"></i>
                        </div>
                        <h3 class="text-lg font-semibold mb-2"><?= htmlspecialchars($card['title']) ?></h3>
                        <p class="text-gray-500 text-sm"><?= htmlspecialchars($card['desc']) ?></p>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Charts Section (Below Features) -->
        <section class="space-y-8">
            <!-- Course Performance + Attendance Pie Side-by-Side -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Course Performance Comparison -->
                <div class="bg-white rounded-2xl p-6 shadow-lg border border-gray-100">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-xl font-semibold text-gray-800 flex items-center gap-2">
                            <i class="fas fa-chart-bar text-green-500"></i>
                            Course Performance Comparison
                        </h3>
                        <span class="text-sm text-gray-500 bg-gray-100 px-3 py-1 rounded-full">
                            <?= count($dashboard_stats['course_performance']) ?> Course Sections
                        </span>
                    </div>
                    <div class="chart-box">
                        <canvas id="coursePerformanceChart"></canvas>
                    </div>
                </div>

                <!-- Attendance Performance -->
                <div class="bg-white rounded-2xl p-6 shadow-lg border border-gray-100">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-xl font-semibold text-gray-800 flex items-center gap-2">
                            <i class="fas fa-user-check text-green-500"></i>
                            Attendance Performance
                        </h3>
                        <span class="text-sm text-gray-500 bg-gray-100 px-3 py-1 rounded-full">
                            Overall: <?= $dashboard_stats['avg_attendance'] ?>%
                        </span>
                    </div>
                    <div class="attendance-pie-container">
                        <div class="chart-box" style="width: 70%;">
                            <canvas id="attendancePieChart"></canvas>
                        </div>
                        <div class="attendance-performance" style="width: 30%;">
                            <h4 class="text-lg font-semibold mb-2">Your Attendance Status</h4>
                            <div class="text-4xl font-bold mb-2 <?= $dashboard_stats['attendance_color'] ?>">
                                <?= $dashboard_stats['avg_attendance'] ?>%
                            </div>
                            <div class="performance-badge 
                                <?= $dashboard_stats['avg_attendance'] >= 80 ? 'bg-emerald-100 text-emerald-800' : 
                                   ($dashboard_stats['avg_attendance'] >= 71 ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') ?>">
                                <?= $dashboard_stats['attendance_performance'] ?>
                            </div>
                            <div class="mt-4 text-sm text-gray-600">
                                <?php if ($dashboard_stats['avg_attendance'] >= 80): ?>
                                    <p>Excellent! Your attendance is outstanding.</p>
                                <?php elseif ($dashboard_stats['avg_attendance'] >= 71): ?>
                                    <p>Good attendance, but you can improve further.</p>
                                <?php else: ?>
                                    <p>You need to attend more classes regularly.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Attendance vs Marks Correlation (Full Width) -->
            <div class="bg-white rounded-2xl p-6 shadow-lg border border-gray-100">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xl font-semibold text-gray-800 flex items-center gap-2">
                        <i class="fas fa-chart-scatter text-emerald-500"></i>
                        Attendance vs Marks Correlation
                    </h3>
                    <span class="text-sm text-gray-500 bg-gray-100 px-3 py-1 rounded-full">
                        Correlation Analysis
                    </span>
                </div>
                <div class="chart-box">
                    <canvas id="attendanceMarksChart"></canvas>
                </div>
            </div>
        </section>
    </main>

    <!-- Toggle Script -->
    <script>
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        const toggleBtn = document.getElementById('sidebarToggle');
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('hidden');
            if (sidebar.classList.contains('hidden')) {
                mainContent.classList.remove('ml-64');
            } else {
                mainContent.classList.add('ml-64');
            }
        });
        document.addEventListener('click', (e) => {
            if (window.innerWidth < 768 && 
                !sidebar.contains(e.target) && 
                !toggleBtn.contains(e.target) && 
                !sidebar.classList.contains('hidden')) {
                sidebar.classList.add('hidden');
                mainContent.classList.remove('ml-64');
            }
        });
        // Initialize Charts
        document.addEventListener('DOMContentLoaded', function() {
            const dashboardStats = <?= json_encode($dashboard_stats) ?>;

            // Course Performance Chart
            const performanceCtx = document.getElementById('coursePerformanceChart');
            if (performanceCtx && dashboardStats.course_performance) {
                const courses = dashboardStats.course_performance.map(c => c.course);
                const attendanceData = dashboardStats.course_performance.map(c => c.attendance);
                const marksData = dashboardStats.course_performance.map(c => c.marks);
                new Chart(performanceCtx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: courses,
                        datasets: [
                            {
                                label: 'Attendance Rate',
                                data: attendanceData,
                                backgroundColor: 'rgba(16, 185, 129, 0.8)',
                                borderColor: '#10b981',
                                borderWidth: 2,
                                borderRadius: 4,
                                borderSkipped: false,
                            },
                            {
                                label: 'Average Marks',
                                data: marksData,
                                backgroundColor: 'rgba(52, 211, 153, 0.8)',
                                borderColor: '#34d399',
                                borderWidth: 2,
                                borderRadius: 4,
                                borderSkipped: false,
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: {
                                ticks: {
                                    maxRotation: 45,
                                    minRotation: 45,
                                    callback: function(value) {
                                        const label = this.getLabelForValue(value);
                                        return label.length > 30 ? label.substring(0, 30) + '...' : label;
                                    }
                                },
                                grid: { display: false }
                            },
                            y: {
                                beginAtZero: true,
                                max: 100,
                                ticks: {
                                    callback: function(value) { return value + '%'; }
                                },
                                grid: { color: 'rgba(0, 0, 0, 0.1)' }
                            }
                        },
                        plugins: {
                            legend: { position: 'top', labels: { boxWidth: 12, padding: 15, usePointStyle: true } },
                            tooltip: {
                                callbacks: {
                                    label: function(context) { return `${context.dataset.label}: ${context.parsed.y}%`; }
                                }
                            }
                        },
                        interaction: { intersect: false, mode: 'index' }
                    }
                });
            }

            // Attendance Pie Chart
            const pieCtx = document.getElementById('attendancePieChart');
            if (pieCtx && dashboardStats.attendance_data) {
                const courses = dashboardStats.attendance_data.map(c => c.course);
                const attendanceData = dashboardStats.attendance_data.map(c => c.attendance);
                const backgroundColors = attendanceData.map(att => {
                    if (att >= 80) return 'rgba(16, 185, 129, 0.8)';
                    if (att >= 71) return 'rgba(245, 158, 11, 0.8)';
                    return 'rgba(239, 68, 68, 0.8)';
                });
                new Chart(pieCtx.getContext('2d'), {
                    type: 'pie',
                    data: {
                        labels: courses,
                        datasets: [{
                            data: attendanceData,
                            backgroundColor: backgroundColors,
                            borderColor: '#fff',
                            borderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'right', labels: { boxWidth: 12, padding: 15, usePointStyle: true } },
                            tooltip: {
                                callbacks: {
                                    label: function(context) { return `${context.label}: ${context.parsed}%`; }
                                }
                            }
                        }
                    }
                });
            }

            // Correlation Chart
            const correlationCtx = document.getElementById('attendanceMarksChart');
            if (correlationCtx && dashboardStats.course_performance) {
                const scatterData = dashboardStats.course_performance.map((c, index) => ({
                    x: c.attendance,
                    y: c.marks,
                    course: c.course
                }));
                new Chart(correlationCtx.getContext('2d'), {
                    type: 'scatter',
                    data: {
                        datasets: [{
                            label: 'Course Sections',
                            data: scatterData,
                            backgroundColor: 'rgba(16, 185, 129, 0.7)',
                            borderColor: '#10b981',
                            borderWidth: 2,
                            pointRadius: 8,
                            pointHoverRadius: 12
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: {
                                title: { display: true, text: 'Attendance Rate (%)', font: { size: 14, weight: 'bold' } },
                                min: 0, max: 100,
                                grid: { color: 'rgba(0, 0, 0, 0.1)' }
                            },
                            y: {
                                title: { display: true, text: 'Average Marks (%)', font: { size: 14, weight: 'bold' } },
                                min: 0, max: 100,
                                grid: { color: 'rgba(0, 0, 0, 0.1)' }
                            }
                        },
                        plugins: {
                            legend: { position: 'top', labels: { boxWidth: 12, padding: 15, usePointStyle: true } },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const point = scatterData[context.dataIndex];
                                        return [
                                            `Course: ${point.course}`,
                                            `Attendance: ${context.parsed.x}%`,
                                            `Marks: ${context.parsed.y}%`
                                        ];
                                    }
                                }
                            }
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>