<?php
// Start session first
session_start();
include '../connection.php';

if (isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'teacher') {
    $teacher_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT photo FROM teachers WHERE teacher_id = ?");
    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $teacher = $result->fetch_assoc();
    $stmt->close();
} else {
    $teacher = null;
}

// NEW: Get teacher's course statistics for the dashboard
function get_teacher_dashboard_stats($conn, $teacher_id) {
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
        
        // Store course performance for chart
        $course_performance[] = [
            'course' => $course['course_name'] . ' - Sec ' . $section_name,
            'attendance' => $attendance_percentage,
            'marks' => $avg_marks,
            'students' => $student_count
        ];
        
        $course_count++;
    }
    
    return [
        'total_courses' => count($courses),
        'total_sections' => $course_count,
        'total_students' => $total_students,
        'avg_attendance' => $course_count > 0 ? round($total_attendance_percentage / $course_count, 1) : 0,
        'avg_marks' => $course_count > 0 ? round($total_marks_percentage / $course_count, 1) : 0,
        'course_performance' => $course_performance
    ];
}

// Get dashboard statistics
$dashboard_stats = get_teacher_dashboard_stats($conn, $teacher_id);

// Security headers
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: Fri, 01 Jan 1990 00:00:00 GMT");

if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
    header("Location: ../Initial/login.php");
    exit;
}

if (!isset($_SESSION['created'])) {
    $_SESSION['created'] = time();
} elseif (time() - $_SESSION['created'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard</title>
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
            content: 'Quick Access';
            position: absolute;
            top: -12px;
            left: 50%;
            transform: translateX(-50%);
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf9 100%);
            padding: 0 1.5rem;
            color: #6b7280;
            font-weight: 600;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
    </style>
</head>
<body class="font-sans text-gray-800 min-h-screen">
    <!-- Toggle Button (Always Visible) -->
    <button id="sidebarToggle" class="fixed top-6 left-6 z-50 p-2.5 rounded-lg bg-white shadow-md hover:bg-blue-50 hover:text-blue-600 transition-all">
        <i class="fas fa-bars text-xl"></i>
    </button>

    <!-- Sidebar (Initially Hidden) -->
    <div id="sidebar" class="sidebar hidden fixed left-0 top-0 h-screen w-64 bg-white/85 backdrop-blur-md border-r border-gray-200/60 z-40">
        <?php include '../Sidebar/teacher_sidebar.php'; ?>
    </div>

    <!-- Main Content -->
    <main id="mainContent" class="main-content ml-0 pt-6 px-6 transition-all duration-300">
        <!-- Welcome Banner -->
        <div class="bg-white/85 backdrop-blur-md rounded-2xl p-6 md:p-7 mb-6 shadow-lg border border-white/60">
            <div class="flex flex-col md:flex-row items-center gap-6">
                <div class="flex items-center gap-5">
                    <?php if (!empty($teacher['photo'])): ?>
                        <img src="<?= htmlspecialchars($teacher['photo']) ?>" alt="Teacher Photo" 
                             class="w-32 h-32 rounded-full object-cover border-4 border-blue-100 shadow-md" />
                    <?php else: ?>
                        <div class="w-32 h-32 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center text-white text-3xl shadow-md">
                            <i class="fas fa-user-tie"></i>
                        </div>
                    <?php endif; ?>
                    <div>
                        <h1 class="text-2xl md:text-3xl font-semibold">
                            Welcome back, <span class="text-blue-600"><?= htmlspecialchars($_SESSION['name']); ?></span>!
                        </h1>
                        <p class="text-gray-500 mt-1 font-medium">Teacher ID: <?= htmlspecialchars($_SESSION['user_id']); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Teaching Analytics Section -->
        <section class="mb-8">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-gray-800">Teaching Analytics</h2>
                <div class="flex gap-3">
                    <span class="bg-blue-100 text-blue-800 px-4 py-2 rounded-full text-sm font-semibold">
                        <i class="fas fa-book mr-1"></i>
                        <?= $dashboard_stats['total_courses'] ?> Courses
                    </span>
                    <span class="bg-green-100 text-green-800 px-4 py-2 rounded-full text-sm font-semibold">
                        <i class="fas fa-layer-group mr-1"></i>
                        <?= $dashboard_stats['total_sections'] ?> Sections
                    </span>
                    <span class="bg-purple-100 text-purple-800 px-4 py-2 rounded-full text-sm font-semibold">
                        <i class="fas fa-users mr-1"></i>
                        <?= $dashboard_stats['total_students'] ?> Students
                    </span>
                </div>
            </div>

            <!-- Quick Stats Overview -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <div class="summary-box text-center">
                    <div class="w-16 h-16 rounded-full bg-blue-100 flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-user-check text-blue-600 text-xl"></i>
                    </div>
                    <p class="text-gray-500 text-sm mb-1">Average Attendance</p>
                    <div class="summary-number text-blue-600 text-3xl"><?= $dashboard_stats['avg_attendance'] ?>%</div>
                </div>
                <div class="summary-box text-center">
                    <div class="w-16 h-16 rounded-full bg-green-100 flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-chart-line text-green-600 text-xl"></i>
                    </div>
                    <p class="text-gray-500 text-sm mb-1">Average Marks</p>
                    <div class="summary-number text-green-600 text-3xl"><?= $dashboard_stats['avg_marks'] ?>%</div>
                </div>
                <div class="summary-box text-center">
                    <div class="w-16 h-16 rounded-full bg-purple-100 flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-trophy text-purple-600 text-xl"></i>
                    </div>
                    <p class="text-gray-500 text-sm mb-1">Overall Performance</p>
                    <div class="summary-number text-purple-600 text-3xl">
                        <?= round(($dashboard_stats['avg_attendance'] + $dashboard_stats['avg_marks']) / 2, 1) ?>%
                    </div>
                </div>
                <div class="summary-box text-center">
                    <div class="w-16 h-16 rounded-full bg-indigo-100 flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-star text-indigo-600 text-xl"></i>
                    </div>
                    <p class="text-gray-500 text-sm mb-1">Engagement Score</p>
                    <div class="summary-number text-indigo-600 text-3xl">
                        <?= round($dashboard_stats['avg_attendance'] * 0.6 + $dashboard_stats['avg_marks'] * 0.4, 1) ?>%
                    </div>
                </div>
            </div>

            <!-- Full Width Charts - Two separate lines -->
            <div class="space-y-6">
                <!-- Course Performance Comparison Chart -->
                <div class="bg-white rounded-2xl p-6 shadow-lg border border-gray-100">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-xl font-semibold text-gray-800 flex items-center gap-2">
                            <i class="fas fa-chart-bar text-blue-500"></i>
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

                <!-- Attendance vs Marks Correlation Chart -->
                <div class="bg-white rounded-2xl p-6 shadow-lg border border-gray-100">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-xl font-semibold text-gray-800 flex items-center gap-2">
                            <i class="fas fa-chart-scatter text-green-500"></i>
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
            </div>
        </section>

        <!-- Section Divider -->
        <div class="section-divider"></div>

        <!-- Features Grid Section -->
        <section>
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-gray-800 text-center">Teaching Tools & Features</h2>
                <p class="text-gray-600 text-center mt-2">Access all your teaching resources and management tools</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php
                $cards = [
                    ['title' => 'Manage Courses', 'desc' => 'Create and manage your courses', 'icon' => 'fa-book-open', 'url' => '../Course/manage_course.php'],
                    ['title' => 'Grade Submissions', 'desc' => 'Evaluate student assignments', 'icon' => 'fa-check-circle', 'url' => '../Result/result_courses.php'],
                    ['title' => 'Attendance Management', 'desc' => 'Track and manage class attendance', 'icon' => 'fa-clipboard-list', 'url' => '../Attendance/attendence_courses.php'],
                    ['title' => 'Absent Requests', 'desc' => 'Review student absence requests', 'icon' => 'fa-user-clock', 'url' => '../Absent/requests.php'],
                    ['title' => 'Teaching Schedule', 'desc' => 'View your class timetable', 'icon' => 'fa-calendar-alt', 'url' => 'teacher_schedule.php'],
                    ['title' => 'Super Calendar', 'desc' => 'View Academic Extension Calendar', 'icon' => 'fa-calendar-days', 'url' => '../Super_Calender/super_calender.php'],
                    ['title' => 'Student Progress', 'desc' => 'Monitor student performance', 'icon' => 'fa-chart-line', 'url' => '../Student_Progress/student_progress_teacher.php'],
                    ['title' => 'Communication', 'desc' => 'Connect with students', 'icon' => 'fa-comments', 'url' => '../Messege/messege_courses.php'],
                    ['title' => 'Resources', 'desc' => 'Find All resources in one place ', 'icon' => 'fa-comments', 'url' => '../Resources/manage_course.php'],
                    ['title' => 'Course Analytics', 'desc' => 'Detailed course statistics', 'icon' => 'fa-chart-bar', 'url' => 'teacher.php'],
                ];
                foreach ($cards as $card): ?>
                    <a href="<?= $card['url'] ?>" class="feature-card block bg-white rounded-xl p-6 shadow-md border border-gray-100 hover:shadow-xl transition-all duration-400 group h-full">
                        <div class="w-16 h-16 rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center mb-4">
                            <i class="fas <?= $card['icon'] ?> text-white text-2xl"></i>
                        </div>
                        <h3 class="text-lg font-semibold mb-2"><?= htmlspecialchars($card['title']) ?></h3>
                        <p class="text-gray-500 text-sm"><?= htmlspecialchars($card['desc']) ?></p>
                    </a>
                <?php endforeach; ?>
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

        // Optional: Close sidebar when clicking outside (on mobile)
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
            
            // Course Performance Chart - Full Width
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
                                backgroundColor: 'rgba(59, 130, 246, 0.8)',
                                borderColor: '#3b82f6',
                                borderWidth: 2,
                                borderRadius: 4,
                                borderSkipped: false,
                            },
                            {
                                label: 'Average Marks',
                                data: marksData,
                                backgroundColor: 'rgba(139, 92, 246, 0.8)',
                                borderColor: '#8b5cf6',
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
                                grid: {
                                    display: false
                                }
                            },
                            y: {
                                beginAtZero: true,
                                max: 100,
                                ticks: {
                                    callback: function(value) {
                                        return value + '%';
                                    }
                                },
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.1)'
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: {
                                    boxWidth: 12,
                                    padding: 15,
                                    usePointStyle: true,
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return `${context.dataset.label}: ${context.parsed.y}%`;
                                    }
                                }
                            }
                        },
                        interaction: {
                            intersect: false,
                            mode: 'index',
                        }
                    }
                });
            }

            // Attendance vs Marks Correlation Chart - Full Width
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
                                title: {
                                    display: true,
                                    text: 'Attendance Rate (%)',
                                    font: {
                                        size: 14,
                                        weight: 'bold'
                                    }
                                },
                                min: 0,
                                max: 100,
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.1)'
                                }
                            },
                            y: {
                                title: {
                                    display: true,
                                    text: 'Average Marks (%)',
                                    font: {
                                        size: 14,
                                        weight: 'bold'
                                    }
                                },
                                min: 0,
                                max: 100,
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.1)'
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: {
                                    boxWidth: 12,
                                    padding: 15,
                                    usePointStyle: true,
                                }
                            },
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