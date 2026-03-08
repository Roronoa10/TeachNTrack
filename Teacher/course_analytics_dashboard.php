<?php
session_start();
require_once '../connection.php';

// Helper: verify teacher access
function verify_teacher_course_access_local($conn, $teacher_id, $course_code, $section_name) {
    $sql = "SELECT 1 FROM teacher_courses WHERE teacher_id = ? AND course_code = ? AND section_name = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('sss', $teacher_id, $course_code, $section_name);
    $stmt->execute();
    $res = $stmt->get_result();
    $exists = (bool)$res->fetch_assoc();
    $stmt->close();
    return $exists;
}

// NEW FUNCTION: Get overall statistics for all teacher's courses
function get_all_courses_statistics($conn, $teacher_id) {
    $all_courses_stats = [];
    
    // Get all courses assigned to this teacher
    $stmt = $conn->prepare("
        SELECT DISTINCT tc.course_code, c.course_name, tc.section_name 
        FROM teacher_courses tc 
        JOIN courses c ON tc.course_code = c.course_code 
        WHERE tc.teacher_id = ?
        ORDER BY c.course_name, tc.section_name
    ");
    $stmt->bind_param('s', $teacher_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $courses = [];
    while ($row = $result->fetch_assoc()) {
        $courses[] = $row;
    }
    $stmt->close();
    
    $total_students = 0;
    $total_attendance_percentage = 0;
    $total_marks_percentage = 0;
    $course_count = 0;
    $attendance_data = [];
    $marks_distribution = ['0-49' => 0, '50-59' => 0, '60-69' => 0, '70-79' => 0, '80-100' => 0];
    $top_performers = [];
    $course_performance = [];
    
    foreach ($courses as $course) {
        $course_code = $course['course_code'];
        $section_name = $course['section_name'];
        
        // Get students count for this course section
        $stmt = $conn->prepare("
            SELECT COUNT(*) as student_count 
            FROM student_courses 
            WHERE course_code = ? AND section_name = ?
        ");
        $stmt->bind_param('ss', $course_code, $section_name);
        $stmt->execute();
        $student_result = $stmt->get_result();
        $student_count = $student_result->fetch_assoc()['student_count'] ?? 0;
        $total_students += $student_count;
        $stmt->close();
        
        // Get average attendance for this course section
        $stmt = $conn->prepare("
            SELECT 
                COUNT(*) as total_records,
                SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_count
            FROM attendance 
            WHERE course_code = ? AND section_name = ?
        ");
        $stmt->bind_param('ss', $course_code, $section_name);
        $stmt->execute();
        $attendance_result = $stmt->get_result();
        $attendance_data = $attendance_result->fetch_assoc();
        $attendance_percentage = 0;
        if ($attendance_data['total_records'] > 0) {
            $attendance_percentage = round(($attendance_data['present_count'] / $attendance_data['total_records']) * 100, 1);
        }
        $total_attendance_percentage += $attendance_percentage;
        $stmt->close();
        
        // Get average marks for this course section
        $stmt = $conn->prepare("
            SELECT AVG(grade) as avg_marks 
            FROM student_submissions ss
            JOIN assignments a ON ss.assignment_id = a.assignment_id
            WHERE a.course_code = ? AND a.section_name = ? AND ss.grade IS NOT NULL
        ");
        $stmt->bind_param('ss', $course_code, $section_name);
        $stmt->execute();
        $marks_result = $stmt->get_result();
        $marks_data = $marks_result->fetch_assoc();
        $avg_marks = $marks_data['avg_marks'] ?? 0;
        $total_marks_percentage += $avg_marks;
        $stmt->close();
        
        // Get top 3 performers for this course
        $stmt = $conn->prepare("
            SELECT s.student_id, s.name, AVG(ss.grade) as avg_grade
            FROM student_submissions ss
            JOIN assignments a ON ss.assignment_id = a.assignment_id
            JOIN students s ON ss.student_id = s.student_id
            WHERE a.course_code = ? AND a.section_name = ? AND ss.grade IS NOT NULL
            GROUP BY s.student_id, s.name
            ORDER BY avg_grade DESC
            LIMIT 3
        ");
        $stmt->bind_param('ss', $course_code, $section_name);
        $stmt->execute();
        $top_result = $stmt->get_result();
        while ($top_student = $top_result->fetch_assoc()) {
            $top_performers[] = [
                'name' => $top_student['name'],
                'course' => $course['course_name'],
                'section' => $section_name,
                'grade' => round($top_student['avg_grade'], 1)
            ];
        }
        $stmt->close();
        
        // Store course performance for chart
        $course_performance[] = [
            'course' => $course['course_name'] . ' - Sec ' . $section_name,
            'attendance' => $attendance_percentage,
            'marks' => $avg_marks,
            'students' => $student_count
        ];
        
        $course_count++;
    }
    
    // Sort top performers by grade
    usort($top_performers, function($a, $b) {
        return $b['grade'] - $a['grade'];
    });
    
    // Take only top 5 overall performers
    $top_performers = array_slice($top_performers, 0, 5);
    
    return [
        'total_courses' => count($courses),
        'total_sections' => $course_count,
        'total_students' => $total_students,
        'avg_attendance' => $course_count > 0 ? round($total_attendance_percentage / $course_count, 1) : 0,
        'avg_marks' => $course_count > 0 ? round($total_marks_percentage / $course_count, 1) : 0,
        'top_performers' => $top_performers,
        'course_performance' => $course_performance,
        'attendance_distribution' => $attendance_data,
        'marks_distribution' => $marks_distribution
    ];
}

$teacher_id = $_SESSION['user_id'];

// Fetch teacher courses (unique list of courses)
$teacher_courses = [];
$stmt = $conn->prepare("SELECT DISTINCT tc.course_code, c.course_name, tc.section_name, c.course_type, c.semester_id
                       FROM teacher_courses tc
                       JOIN courses c ON tc.course_code = c.course_code
                       WHERE tc.teacher_id = ?
                       ORDER BY c.course_name, tc.section_name");
$stmt->bind_param('s', $teacher_id);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) $teacher_courses[] = $r;
$stmt->close();

// Build list of courses (unique codes) for course selector
$courses_unique = [];
foreach ($teacher_courses as $t) {
    if (!isset($courses_unique[$t['course_code']])) {
        $courses_unique[$t['course_code']] = $t['course_name'];
    }
}

$course_code = $_GET['course_code'] ?? '';
$section_name = $_GET['section_name'] ?? '';

$errors = [];
$stats = [
    'total_students' => 0,
    'avg_attendance' => 0,
    'class_sessions' => 0,
    'avg_marks_percentage' => 0
];
$attendance_dates = [];
$students = []; // id => name
$attendance_matrix = []; // student_id => [date => 'P'|'A'|'']
$student_att_stats = []; // student_id => ['present'=>x,'absent'=>y,'percentage'=>z]

$assignments = []; // assignment_id => [title, max_marks, type]
$category_marks = []; // category_name => assigned_mark
$category_settings = ['average_categories'=>[], 'best_of_values'=>[]];
$student_marks = []; // student_id => [category => obtained_points]
$student_total_percentage = []; // student_id => percentage
$distribution = ['0-49'=>0,'50-59'=>0,'60-69'=>0,'70-79'=>0,'80-100'=>0];
$top5 = [];
$bottom5 = [];
$chart_data = [];

// NEW: Get overall statistics for all courses (shown when no specific course is selected)
$all_courses_stats = get_all_courses_statistics($conn, $teacher_id);

// If course selected, prepare section list for the selected course
$available_sections = [];
if (!empty($course_code)) {
    $st = $conn->prepare("SELECT DISTINCT section_name FROM teacher_courses WHERE teacher_id = ? AND course_code = ? ORDER BY section_name");
    $st->bind_param('ss', $teacher_id, $course_code);
    $st->execute();
    $sr = $st->get_result();
    while ($s = $sr->fetch_assoc()) $available_sections[] = $s['section_name'];
    $st->close();
}

$load_stats = (!empty($course_code) && !empty($section_name));

if ($load_stats) {
    // [KEEP ALL THE EXISTING SINGLE COURSE STATISTICS CODE HERE - IT'S TOO LONG TO REPEAT]
    // This section should remain exactly as in your original code
    // It handles loading statistics for a specific course section
}
// [END OF SINGLE COURSE STATISTICS CODE]

// Get teacher photo for sidebar
$teacher_photo = null;
if (isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'teacher') {
    $stmt = $conn->prepare("SELECT photo FROM teachers WHERE teacher_id = ?");
    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $teacher = $result->fetch_assoc();
    $teacher_photo = $teacher['photo'] ?? null;
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Statistics - Teacher View</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Poppins', 'sans-serif'] },
                    colors: {
                        primary: '#3b82f6',
                        lightBg: '#f5f7fa',
                        softBg: '#e4edf9'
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
            background: linear-gradient(90deg, #3b82f6, #8b5cf6);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.5s ease;
            z-index: 10;
        }
        .feature-card:hover::before {
            transform: scaleX(1);
        }
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf9 100%);
            overflow-x: hidden;
        }
        
        .main-content {
            transition: margin-left 0.35s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        .chart-box { height:300px; }
        .summary-box { border-radius:10px; padding:14px; box-shadow:0 4px 10px rgba(0,0,0,0.04); background:#fff; }
        .summary-number { font-size:26px; font-weight:700; }
        .course-item:hover {
            background-color: #eff6ff;
        }
        .course-item.active {
            background-color: #dbeafe;
            border-left: 4px solid #3b82f6;
        }
    </style>
    <?php include '../nav.php'; ?>
</head>
<body class="font-sans text-gray-800 min-h-screen">
    <!-- Toggle Button (Always Visible) -->
   


        

    <!-- Main Content -->
    <main id="mainContent" class="main-content ml-0 pt-6 px-6 transition-all duration-300">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?php echo implode('<br>', $errors); ?>
            </div>
        <?php endif; ?>

        <?php if ($load_stats && empty($errors)): ?>
            <!-- SINGLE COURSE VIEW - Keep all your existing single course analytics code here -->
            <!-- This section shows when a specific course section is selected -->
            
        <?php else: ?>
            <!-- ALL COURSES OVERVIEW - New section that shows when no specific course is selected -->
            
            <!-- Header -->
            <div class="bg-white/85 backdrop-blur-md rounded-2xl p-6 md:p-11 mb-10 shadow-lg border border-white/60">
                <div class="flex flex-col md:flex-row items-center justify-between gap-6">
                    <div>
                        <h1 class="text-2xl md:text-3xl font-semibold">
                            Teaching Analytics Overview
                        </h1>
                        <p class="text-gray-500 mt-1 font-medium">Academic Performance Summary for All Your Courses</p>
                    </div>
                    <div class="flex gap-3">
                        <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm font-medium">
                            <?= $all_courses_stats['total_courses'] ?> Courses
                        </span>
                        <span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm font-medium">
                            <?= $all_courses_stats['total_sections'] ?> Sections
                        </span>
                    </div>
                </div>
            </div>

            <!-- Overall Stats Summary -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
                <div class="summary-box">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-lg bg-blue-100 flex items-center justify-center">
                            <i class="fas fa-book text-blue-600"></i>
                        </div>
                        <div>
                            <p class="text-gray-500 mb-1">Total Courses</p>
                            <div class="summary-number text-blue-600"><?= $all_courses_stats['total_courses'] ?></div>
                        </div>
                    </div>
                </div>
                <div class="summary-box">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-lg bg-green-100 flex items-center justify-center">
                            <i class="fas fa-users text-green-600"></i>
                        </div>
                        <div>
                            <p class="text-gray-500 mb-1">Total Students</p>
                            <div class="summary-number text-green-600"><?= $all_courses_stats['total_students'] ?></div>
                        </div>
                    </div>
                </div>
                <div class="summary-box">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-lg bg-purple-100 flex items-center justify-center">
                            <i class="fas fa-clipboard-check text-purple-600"></i>
                        </div>
                        <div>
                            <p class="text-gray-500 mb-1">Avg Attendance</p>
                            <div class="summary-number text-purple-600"><?= $all_courses_stats['avg_attendance'] ?>%</div>
                        </div>
                    </div>
                </div>
                <div class="summary-box">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-lg bg-indigo-100 flex items-center justify-center">
                            <i class="fas fa-chart-line text-indigo-600"></i>
                        </div>
                        <div>
                            <p class="text-gray-500 mb-1">Avg Marks</p>
                            <div class="summary-number text-indigo-600"><?= $all_courses_stats['avg_marks'] ?>%</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts and Performance Data -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-10">
                <!-- Course Performance Comparison -->
                <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100">
                    <h6 class="text-lg font-semibold mb-4">Course Performance Comparison</h6>
                    <div class="chart-box">
                        <canvas id="courseComparisonChart"></canvas>
                    </div>
                </div>

                <!-- Attendance vs Marks Correlation -->
                <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100">
                    <h6 class="text-lg font-semibold mb-4">Attendance vs Marks Correlation</h6>
                    <div class="chart-box">
                        <canvas id="attendanceMarksChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Top Performers and Course List -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-10">
                <!-- Top Performers Across All Courses -->
                <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100">
                    <h6 class="text-lg font-semibold mb-4">Top Performers Across All Courses</h6>
                    <div class="space-y-4">
                        <?php foreach ($all_courses_stats['top_performers'] as $index => $performer): ?>
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-semibold">
                                        <?= $index + 1 ?>
                                    </div>
                                    <div>
                                        <div class="font-medium text-gray-800"><?= htmlspecialchars($performer['name']) ?></div>
                                        <div class="text-sm text-gray-500"><?= htmlspecialchars($performer['course']) ?> - Sec <?= htmlspecialchars($performer['section']) ?></div>
                                    </div>
                                </div>
                                <div class="text-lg font-semibold text-green-600"><?= $performer['grade'] ?>%</div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Course List with Quick Stats -->
                <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100">
                    <h6 class="text-lg font-semibold mb-4">Your Courses at a Glance</h6>
                    <div class="space-y-4 max-h-80 overflow-y-auto">
                        <?php foreach ($all_courses_stats['course_performance'] as $course): ?>
                            <div class="flex items-center justify-between p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                                <div class="flex-1">
                                    <div class="font-medium text-gray-800 truncate"><?= htmlspecialchars($course['course']) ?></div>
                                    <div class="text-sm text-gray-500 mt-1"><?= $course['students'] ?> students</div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm font-medium text-gray-700"><?= $course['attendance'] ?>% attendance</div>
                                    <div class="text-sm font-medium text-gray-700"><?= $course['marks'] ?>% avg marks</div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100 mb-10">
                <h6 class="text-lg font-semibold mb-4">Quick Actions</h6>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <a href="../Attendance/attendence_courses.php" class="flex items-center gap-3 p-4 border border-gray-200 rounded-lg hover:bg-blue-50 transition-colors">
                        <div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center">
                            <i class="fas fa-clipboard-list text-blue-600"></i>
                        </div>
                        <div>
                            <div class="font-medium text-gray-800">Manage Attendance</div>
                            <div class="text-sm text-gray-500">Update class attendance</div>
                        </div>
                    </a>
                    <a href="../Result/result_courses.php" class="flex items-center gap-3 p-4 border border-gray-200 rounded-lg hover:bg-green-50 transition-colors">
                        <div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center">
                            <i class="fas fa-check-circle text-green-600"></i>
                        </div>
                        <div>
                            <div class="font-medium text-gray-800">Grade Submissions</div>
                            <div class="text-sm text-gray-500">Evaluate assignments</div>
                        </div>
                    </a>
                    <a href="../Course/manage_course.php" class="flex items-center gap-3 p-4 border border-gray-200 rounded-lg hover:bg-purple-50 transition-colors">
                        <div class="w-10 h-10 rounded-lg bg-purple-100 flex items-center justify-center">
                            <i class="fas fa-cog text-purple-600"></i>
                        </div>
                        <div>
                            <div class="font-medium text-gray-800">Course Settings</div>
                            <div class="text-sm text-gray-500">Manage course details</div>
                        </div>
                    </a>
                </div>
            </div>

        <?php endif; ?>
    </main>

    <script>
        const chartData = <?= json_encode($chart_data ?? []) ?>;
        const stats = <?= json_encode($stats) ?>;
        const allCoursesStats = <?= json_encode($all_courses_stats) ?>;


        // Course group toggle
        document.querySelectorAll('.course-group').forEach(group => {
            const toggle = group.querySelector('.flex.items-center.justify-between');
            const submenu = group.querySelector('.submenu-container');
            
            toggle.addEventListener('click', () => {
                submenu.classList.toggle('open');
                const icon = toggle.querySelector('.fa-chevron-down');
                icon.classList.toggle('rotate-180');
            });
        });

        // Charts for All Courses Overview
        document.addEventListener('DOMContentLoaded', function() {
            <?php if (!$load_stats): ?>
            // Course Performance Comparison Chart
            const courseCtx = document.getElementById('courseComparisonChart');
            if (courseCtx && allCoursesStats.course_performance) {
                const courses = allCoursesStats.course_performance.map(c => c.course);
                const attendanceData = allCoursesStats.course_performance.map(c => c.attendance);
                const marksData = allCoursesStats.course_performance.map(c => c.marks);
                
                new Chart(courseCtx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: courses,
                        datasets: [
                            {
                                label: 'Attendance %',
                                data: attendanceData,
                                backgroundColor: 'rgba(59, 130, 246, 0.7)',
                                borderColor: '#3b82f6',
                                borderWidth: 1
                            },
                            {
                                label: 'Marks %',
                                data: marksData,
                                backgroundColor: 'rgba(139, 92, 246, 0.7)',
                                borderColor: '#8b5cf6',
                                borderWidth: 1
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 100
                            }
                        }
                    }
                });
            }

            // Attendance vs Marks Correlation Chart
            const correlationCtx = document.getElementById('attendanceMarksChart');
            if (correlationCtx && allCoursesStats.course_performance) {
                const scatterData = allCoursesStats.course_performance.map(c => ({
                    x: c.attendance,
                    y: c.marks
                }));
                
                new Chart(correlationCtx.getContext('2d'), {
                    type: 'scatter',
                    data: {
                        datasets: [{
                            label: 'Courses',
                            data: scatterData,
                            backgroundColor: 'rgba(59, 130, 246, 0.7)',
                            borderColor: '#3b82f6',
                            borderWidth: 1,
                            pointRadius: 8
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: {
                                title: {
                                    display: true,
                                    text: 'Attendance Rate (%)'
                                },
                                min: 0,
                                max: 100
                            },
                            y: {
                                title: {
                                    display: true,
                                    text: 'Average Marks (%)'
                                },
                                min: 0,
                                max: 100
                            }
                        },
                        plugins: {
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const course = allCoursesStats.course_performance[context.dataIndex];
                                        return `${course.course}: ${context.parsed.x}% attendance, ${context.parsed.y}% marks`;
                                    }
                                }
                            }
                        }
                    }
                });
            }
            <?php endif; ?>

            // Single Course Charts (your existing chart code)
            <?php if ($load_stats): ?>
            // [KEEP ALL YOUR EXISTING SINGLE COURSE CHART CODE HERE]
            <?php endif; ?>
        });

        // Export CSV button (for single course view)
        document.getElementById('exportCsv')?.addEventListener('click', function(){
            // [KEEP YOUR EXISTING EXPORT CSV CODE HERE]
        });
    </script>
</body>
</html>