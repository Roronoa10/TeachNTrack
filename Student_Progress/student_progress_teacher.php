<?php
session_start();

require_once '../connection.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

$teacher_id = $_SESSION['user_id'];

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

// Get all courses the teacher is assigned to
$teacher_courses = [];
$sql = "SELECT c.course_code, c.course_name, tc.section_name, c.course_type 
        FROM teacher_courses tc
        JOIN courses c ON tc.course_code = c.course_code
        WHERE tc.teacher_id = ?
        ORDER BY c.course_name, tc.section_name";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $teacher_courses[] = $row;
}

// Build list of courses (unique codes) for course selector
$courses_unique = [];
foreach ($teacher_courses as $t) {
    if (!isset($courses_unique[$t['course_code']])) {
        $courses_unique[$t['course_code']] = $t['course_name'];
    }
}

// Get selected course and section
$course_code = $_GET['course_code'] ?? '';
$section_name = $_GET['section_name'] ?? '';
$student_id = $_GET['student_id'] ?? '';

// Verify teacher is assigned to this course
$valid_course = false;
$course_info = [];
if (!empty($course_code) && !empty($section_name)) {
    foreach ($teacher_courses as $course) {
        if ($course['course_code'] == $course_code && $course['section_name'] == $section_name) {
            $valid_course = true;
            $course_info = $course;
            break;
        }
    }
}

// Get all students in this course section
$students = [];
if (!empty($course_code) && !empty($section_name) && $valid_course) {
    $sql = "SELECT s.student_id, s.name, s.email, s.department
            FROM student_courses sc
            JOIN students s ON sc.student_id = s.student_id
            WHERE sc.course_code = ? AND sc.section_name = ?
            ORDER BY s.name";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $course_code, $section_name);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
}

// Get selected student
$show_progress = false;
$category_data = [];
$overall_stats = [];
$all_assignments = [];
$performance_feedback = '';
$submission_stats = ['taken' => 0, 'submitted' => 0];
$student_info = null;

// --- Get Latest Semester (for category marks) ---
$semester_id = null;
$stmt = $conn->prepare("SELECT id FROM semesters ORDER BY start_date DESC LIMIT 1");
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $semester_id = $row['id'];
}

// If a student is selected, get progress data
if (!empty($student_id) && !empty($course_code) && !empty($section_name) && $valid_course) {
    // Find the selected student
    foreach ($students as $student) {
        if ($student['student_id'] == $student_id) {
            $student_info = $student;
            $show_progress = true;
            break;
        }
    }
    
    if ($show_progress && $semester_id) {
        $course_type = (strtolower($course_info['course_type']) === 'lab') ? 'lab' : 'theory';
        
        // --- Get Selected Category Marks for This Semester & Course Type ---
        $category_marks = [];
        $sql = "SELECT ac.category_name, ccs.assigned_mark
                FROM course_category_selection ccs
                JOIN assignment_categories ac ON ccs.category_id = ac.id
                WHERE ccs.semester_id = ? AND ac.category_type = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("is", $semester_id, $course_type);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $category_marks[$row['category_name']] = $row['assigned_mark'];
        }

        // Fallback if no categories selected
        if (empty($category_marks)) {
            $category_marks = ['Assignments' => 15, 'Quizzes' => 15, 'Exams' => 70];
        }

        // --- Count Total Assignments Taken ---
        $submission_stats['taken'] = 0;
        $sql = "SELECT COUNT(*) as total_count 
                FROM assignments 
                WHERE course_code = ? AND section_name = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $course_code, $section_name);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $submission_stats['taken'] = (int)$row['total_count'];
        }

        // --- Load Assignments by Category ---
        $all_assignments = [];
        $sql = "SELECT assignment_id, assignment_type, title, max_marks 
                FROM assignments 
                WHERE course_code = ? AND section_name = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $course_code, $section_name);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $type = $row['assignment_type'];
            $title = $row['title'];
            $max_mark = $row['max_marks'];
            $assignment_id = $row['assignment_id'];

            if (!isset($all_assignments[$type])) {
                $all_assignments[$type] = [];
            }
            $all_assignments[$type][$title] = [
                'max_mark' => $max_mark,
                'assignment_id' => $assignment_id
            ];
        }

        // --- Get Category Settings (Best of N) ---
        $category_settings = [
            'average_categories' => [],
            'best_of_values' => []
        ];

        $sql = "SELECT average_categories, best_of_values FROM category_settings 
                WHERE course_code = ? AND section_name = ? AND teacher_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $course_code, $section_name, $teacher_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            $category_settings['average_categories'] = json_decode($row['average_categories'], true) ?: [];
            $category_settings['best_of_values'] = json_decode($row['best_of_values'], true) ?: [];
        } else {
            $category_settings['best_of_values'] = array_fill_keys(array_keys($category_marks), 3);
        }

        // --- Get Student Submissions ---
        $submissions = [];
        $submission_status = []; // Track submission status separately

        $sql = "SELECT a.assignment_id, a.assignment_type, s.grade, s.submitted_at
                FROM student_submissions s
                JOIN assignments a ON s.assignment_id = a.assignment_id
                WHERE a.course_code = ? AND a.section_name = ? AND s.student_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $course_code, $section_name, $student_id);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            if ($row['submitted_at'] !== null) {
                $submission_stats['submitted']++;
            }

            $type = $row['assignment_type'];
            if (!isset($submissions[$type])) {
                $submissions[$type] = [];
            }
            if (!isset($submission_status[$type])) {
                $submission_status[$type] = [];
            }
            
            // FIX: Store grade even if it's null (to track submission)
            $submissions[$type][$row['assignment_id']] = $row['grade']; // Store null grades too
            
            // Track submission status
            $submission_status[$type][$row['assignment_id']] = ($row['submitted_at'] !== null);
        }

        // --- Calculate Category Performance ---
        $total_obtained = 0;
        $total_possible = 0;

        foreach ($all_assignments as $category => $assignments) {
            $category_max = $category_marks[$category] ?? 15;
            $category_obtained = 0;
            $marks = [];
            
            // Get all marks for this category (only graded ones)
            foreach ($assignments as $title => $assignment_data) {
                $assignment_id = $assignment_data['assignment_id'];
                if (isset($submissions[$category][$assignment_id]) && !is_null($submissions[$category][$assignment_id])) {
                    $marks[$assignment_id] = $submissions[$category][$assignment_id];
                }
            }

            if (empty($marks)) {
                $category_percentage = 0;
            } else {
                $should_average = in_array($category, $category_settings['average_categories']);
                $best_of = $category_settings['best_of_values'][$category] ?? 3;

                if ($should_average && count($marks) > 1) {
                    rsort($marks);
                    $selected = array_slice($marks, 0, min($best_of, count($marks)));
                } else {
                    $selected = $marks;
                }

                $raw_avg = array_sum($selected) / count($selected);
                $category_obtained = min($raw_avg, $category_max); // Cap at category max
            }

            $total_obtained += $category_obtained;
            $total_possible += $category_max;

            $category_percentage = $category_max > 0 ? ($category_obtained / $category_max) * 100 : 0;

            $category_data[$category] = [
                'obtained' => round($category_obtained, 2),
                'max' => $category_max,
                'percentage' => round($category_percentage, 2),
                'count' => count($assignments),
                'submitted_count' => count($marks),
                'marks' => $marks,
                'assignments' => $assignments,
                'submissions' => $submissions[$category] ?? [], // Store all submissions for this category
                'submission_status' => $submission_status[$category] ?? [] // Store submission status
            ];
        }

        // --- Overall Stats ---
        $overall_percentage = $total_possible > 0 ? ($total_obtained / $total_possible) * 100 : 0;

        $overall_stats = [
            'total' => round($total_obtained, 2),
            'possible' => $total_possible,
            'percentage' => round($overall_percentage, 2)
        ];

        // --- Performance Feedback ---
        if ($overall_percentage >= 80) {
            $performance_feedback = "Excellent performance! Keep up the good work.";
        } elseif ($overall_percentage >= 70) {
            $performance_feedback = "Very good result. Student is doing well.";
        } elseif ($overall_percentage >= 60) {
            $performance_feedback = "Good performance, but there's room for improvement.";
        } elseif ($overall_percentage >= 50) {
            $performance_feedback = "Average performance. Needs to work harder.";
        } elseif ($overall_percentage >= 40) {
            $performance_feedback = "Below average. Must focus more on studies.";
        } else {
            $performance_feedback = "Poor performance. Needs significant improvement.";
        }
    }
}

// Helper Functions
function getProgressBarClass($percentage) {
    if ($percentage >= 80) return 'bg-emerald-500';
    if ($percentage >= 70) return 'bg-green-500';
    if ($percentage >= 60) return 'bg-lime-500';
    if ($percentage >= 50) return 'bg-yellow-500';
    if ($percentage >= 40) return 'bg-orange-500';
    return 'bg-red-500';
}

function getPerformanceClass($percentage) {
    if ($percentage >= 80) return 'text-emerald-600';
    if ($percentage >= 70) return 'text-green-600';
    if ($percentage >= 60) return 'text-lime-600';
    if ($percentage >= 50) return 'text-yellow-600';
    if ($percentage >= 40) return 'text-orange-600';
    return 'text-red-600';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Progress - Teacher View</title>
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
        .chart-box { height: 300px; }
        .summary-box { border-radius:10px; padding:14px; box-shadow:0 4px 10px rgba(0,0,0,0.04); background:#fff; }
        .summary-number { font-size:26px; font-weight:700; }
        .progress-bar {
            transition: width 0.5s ease-in-out;
        }
        
        /* Selection steps styling */
        .step-indicator {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            font-weight: 600;
            font-size: 14px;
            margin-right: 8px;
        }
        .step-active {
            background-color: #3b82f6;
            color: white;
        }
        .step-completed {
            background-color: #10b981;
            color: white;
        }
        .step-inactive {
            background-color: #d1d5db;
            color: #6b7280;
        }

        /* Sidebar Styles */
        .course-sidebar {
            width: 280px;
            background: white;
            border-right: 1px solid #e5e7eb;
            height: 100vh;
            position: fixed;
            left: -280px;
            top: 0;
            z-index: 40;
            overflow-y: auto;
            transition: left 0.35s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        .course-sidebar.open {
            left: 0;
        }

        .course-group {
            position: relative;
        }

        .course-sections {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.35s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            background: #f8fafc;
            margin: 0 8px;
            border-radius: 6px;
        }

        .course-group:hover .course-sections {
            max-height: 200px;
        }

        .course-section-item {
            display: block;
            padding: 10px 16px;
            color: #4b5563;
            text-decoration: none;
            border-bottom: 1px solid #f1f5f9;
            transition: all 0.2s ease;
            font-size: 14px;
        }

        .course-section-item:last-child {
            border-bottom: none;
        }

        .course-section-item:hover {
            background: #3b82f6;
            color: white;
        }

        .course-section-item.active {
            background: #1d4ed8;
            color: white;
            font-weight: 500;
        }

        .course-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 16px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .course-header:hover {
            background: #f8fafc;
        }

        .course-main-item {
            display: flex;
            align-items: center;
            gap: 12px;
            flex: 1;
        }

        .course-icon {
            width: 20px;
            text-align: center;
            color: #6b7280;
        }

        .course-name {
            font-weight: 500;
            color: #374151;
            flex: 1;
        }

        .course-arrow {
            color: #9ca3af;
            transition: transform 0.2s ease;
        }

        .course-group:hover .course-arrow {
            transform: rotate(180deg);
            color: #3b82f6;
        }

        .sidebar-header {
            padding: 20px 16px 16px;
            border-bottom: 1px solid #e5e7eb;
            background: white;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .sidebar-title {
            font-size: 18px;
            font-weight: 600;
            color: #111827;
            margin-bottom: 4px;
        }

        .sidebar-subtitle {
            font-size: 14px;
            color: #6b7280;
        }

        .courses-list {
            padding: 16px 8px;
        }

        .back-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            margin: 16px 8px;
            background: #f8fafc;
            border-radius: 8px;
            text-decoration: none;
            color: #374151;
            transition: all 0.2s ease;
            border: 1px solid #e5e7eb;
        }

        .back-link:hover {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }

        .back-link i {
            transition: transform 0.2s ease;
        }

        .back-link:hover i {
            transform: translateX(-2px);
        }

        /* Main content transition */
        .main-content {
            transition: margin-left 0.35s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        .main-content.with-sidebar {
            margin-left: 280px;
        }

        /* Overlay for mobile */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 35;
        }

        .sidebar-overlay.open {
            display: block;
        }

        @media (max-width: 768px) {
            .main-content.with-sidebar {
                margin-left: 0;
            }
            
            .course-sidebar.open {
                left: 0;
            }
        }
    </style>
    <?php include '../nav.php'; ?>
</head>
<body class="font-sans text-gray-800 min-h-screen">
    
    <!-- Sidebar Toggle Button -->
    <button id="sidebarToggle" class="fixed top-6 left-6 z-50 p-2.5 rounded-lg bg-white shadow-md hover:bg-blue-50 hover:text-blue-600 transition-all">
        <i class="fas fa-bars text-xl"></i>
    </button>

    <!-- Sidebar Overlay (Mobile) -->
    <div id="sidebarOverlay" class="sidebar-overlay"></div>

    <!-- Course Sidebar -->
    <div id="courseSidebar" class="course-sidebar">
        <!-- Header -->
        <div class="sidebar-header">
            <div class="flex items-center justify-center gap-2.5 mb-5">
                <span class="text-lg font-bold text-gray-800">Student Progress</span>
            </div>

            <div class="flex flex-col items-center gap-3">
                <div class="relative">
                    <?php if (!empty($teacher_photo)): ?>
                        <img src="<?= htmlspecialchars($teacher_photo) ?>" 
                             alt="Teacher Photo" 
                             class="w-16 h-16 rounded-full object-cover border-2 border-white shadow-sm" />
                    <?php else: ?>
                        <div class="w-16 h-16 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center text-white text-xl">
                            <i class="fas fa-user-tie"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="text-sm font-semibold text-gray-800 max-w-[160px] truncate">
                    <?= htmlspecialchars($_SESSION['name']) ?>
                </div>
            </div>
        </div>

        <!-- Course Navigation -->
        <nav class="p-3 space-y-1.5">
            <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider px-4 py-2">
                Select Course & Section
            </div>
            
            <?php foreach ($courses_unique as $code => $name): ?>
                <div class="course-group">
                    <div class="course-header">
                        <div class="course-main-item">
                            <i class="fas fa-book course-icon"></i>
                            <span class="course-name truncate">
                                <?= htmlspecialchars($name) ?>
                            </span>
                        </div>
                        <i class="fas fa-chevron-down course-arrow text-sm"></i>
                    </div>
                    
                    <!-- Course Sections Dropdown -->
                    <div class="course-sections">
                        <?php 
                        // Get sections for this course
                        $course_sections = [];
                        foreach ($teacher_courses as $tc) {
                            if ($tc['course_code'] === $code) {
                                $course_sections[] = $tc['section_name'];
                            }
                        }
                        ?>
                        <?php foreach ($course_sections as $section): ?>
                            <a href="?course_code=<?= urlencode($code) ?>&section_name=<?= urlencode($section) ?>" 
                               class="course-section-item <?= ($course_code == $code && $section_name == $section) ? 'active' : '' ?>">
                                <i class="fas fa-users mr-2 text-xs"></i>
                                Section <?= htmlspecialchars($section) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <!-- Back to Dashboard -->
            <a href="teacher_dashboard.php" class="back-link">
                <i class="fas fa-arrow-left"></i>
                <span>Back to Dashboard</span>
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <main id="mainContent" class="main-content pt-6 px-6 transition-all duration-300">
        <!-- Header -->
        <div class="bg-white/85 backdrop-blur-md rounded-2xl p-6 md:p-7 mb-6 shadow-lg border border-white/60">
            <div class="flex flex-col md:flex-row items-center justify-between gap-6">
                <div>
                    <h1 class="text-2xl md:text-3xl font-semibold">
                        Student Progress Analytics
                    </h1>
                    <p class="text-gray-500 mt-1 font-medium">
                        <?php if (!empty($course_info)): ?>
                            <?= htmlspecialchars($course_info['course_name']) ?> - Section <?= htmlspecialchars($section_name) ?>
                        <?php else: ?>
                            Select a course to view student progress
                        <?php endif; ?>
                    </p>
                </div>
                <div class="flex gap-3">
                    <?php if (!empty($course_info)): ?>
                        <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm font-medium">
                            <?= count($students) ?> Students
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Selection Steps -->
        <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100 mb-6">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-semibold text-gray-800">Select Student Progress</h3>
                <div class="flex items-center gap-2 text-sm text-gray-500">
                    <div class="flex items-center">
                        <div class="step-indicator <?= empty($course_code) ? 'step-inactive' : ($student_id ? 'step-completed' : 'step-active') ?>">
                            1
                        </div>
                        <span class="<?= empty($course_code) ? 'text-gray-500' : 'text-blue-600 font-medium' ?>">Course</span>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400"></i>
                    <div class="flex items-center">
                        <div class="step-indicator <?= empty($section_name) ? 'step-inactive' : ($student_id ? 'step-completed' : 'step-active') ?>">
                            2
                        </div>
                        <span class="<?= empty($section_name) ? 'text-gray-500' : 'text-blue-600 font-medium' ?>">Section</span>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400"></i>
                    <div class="flex items-center">
                        <div class="step-indicator <?= empty($student_id) ? 'step-inactive' : 'step-active' ?>">
                            3
                        </div>
                        <span class="<?= empty($student_id) ? 'text-gray-500' : 'text-blue-600 font-medium' ?>">Student</span>
                    </div>
                </div>
            </div>

            <?php if (empty($course_code)): ?>
                <!-- Step 1: Select Course -->
                <div class="space-y-4">
                    <h4 class="text-md font-medium text-gray-700">Step 1: Select a Course</h4>
                    <form method="get" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Select Course</label>
                                <select name="course_code" required 
                                        class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                                    <option value="">-- Choose a course --</option>
                                    <?php foreach ($courses_unique as $code => $name): ?>
                                        <option value="<?= htmlspecialchars($code) ?>">
                                            <?= htmlspecialchars($name) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="flex items-end">
                                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-medium transition-colors flex items-center justify-center gap-2">
                                    <i class="fas fa-arrow-right"></i>
                                    Continue to Section
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            <?php elseif (empty($section_name)): ?>
                <!-- Step 2: Select Section -->
                <div class="space-y-4">
                    <h4 class="text-md font-medium text-gray-700">Step 2: Select a Section</h4>
                    <form method="get" class="space-y-4">
                        <input type="hidden" name="course_code" value="<?= htmlspecialchars($course_code) ?>">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Select Section</label>
                                <select name="section_name" required 
                                        class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                                    <option value="">-- Choose a section --</option>
                                    <?php 
                                    // Get sections for the selected course
                                    $course_sections = [];
                                    foreach ($teacher_courses as $tc) {
                                        if ($tc['course_code'] === $course_code) {
                                            $course_sections[] = $tc['section_name'];
                                        }
                                    }
                                    ?>
                                    <?php foreach ($course_sections as $section): ?>
                                        <option value="<?= htmlspecialchars($section) ?>">
                                            Section <?= htmlspecialchars($section) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="flex items-end gap-2">
                                <a href="?" class="w-1/3 bg-gray-500 hover:bg-gray-600 text-white px-4 py-3 rounded-lg font-medium transition-colors flex items-center justify-center gap-2">
                                    <i class="fas fa-arrow-left"></i>
                                    Back
                                </a>
                                <button type="submit" class="w-2/3 bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-medium transition-colors flex items-center justify-center gap-2">
                                    <i class="fas fa-arrow-right"></i>
                                    Continue to Student
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            <?php elseif ($valid_course && empty($student_id)): ?>
                <!-- Step 3: Select Student -->
                <div class="space-y-4">
                    <h4 class="text-md font-medium text-gray-700">Step 3: Select a Student</h4>
                    
                    <?php if (!empty($students)): ?>
                    <form method="get" class="space-y-4">
                        <input type="hidden" name="course_code" value="<?= htmlspecialchars($course_code) ?>">
                        <input type="hidden" name="section_name" value="<?= htmlspecialchars($section_name) ?>">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Select Student</label>
                                <select name="student_id" required 
                                        class="w-full border border-gray-300 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                                    <option value="">-- Choose a student --</option>
                                    <?php foreach ($students as $student): ?>
                                        <option value="<?= htmlspecialchars($student['student_id']) ?>">
                                            <?= htmlspecialchars($student['name']) ?> (<?= htmlspecialchars($student['student_id']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="flex items-end gap-2">
                                <a href="?course_code=<?= urlencode($course_code) ?>" class="w-1/3 bg-gray-500 hover:bg-gray-600 text-white px-4 py-3 rounded-lg font-medium transition-colors flex items-center justify-center gap-2">
                                    <i class="fas fa-arrow-left"></i>
                                    Back
                                </a>
                                <button type="submit" class="w-2/3 bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-medium transition-colors flex items-center justify-center gap-2">
                                    <i class="fas fa-user-graduate"></i>
                                    View Student Progress
                                </button>
                            </div>
                        </div>
                    </form>
                    <?php else: ?>
                        <div class="text-center py-8">
                            <i class="fas fa-users text-4xl text-gray-400 mb-4"></i>
                            <h4 class="text-lg font-semibold text-gray-700 mb-2">No Students Found</h4>
                            <p class="text-gray-500">There are no students enrolled in this course section.</p>
                            <a href="?course_code=<?= urlencode($course_code) ?>" class="mt-4 inline-block bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                                <i class="fas fa-arrow-left mr-2"></i>Back to Section Selection
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($show_progress): ?>
            <!-- Student Information -->
            <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100 mb-6">
                <div class="flex items-center gap-6">
                    <div class="flex-shrink-0">
                        <img src="../photo_fetch.php?id=<?= $student_id ?>&type=student" 
                             class="w-24 h-24 rounded-full object-cover border-4 border-blue-100 shadow-md" 
                             alt="Student Photo"
                             onerror="this.onerror=null;this.src='../assets/default_profile.png'">
                    </div>
                    <div class="flex-1 grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <p class="text-sm text-gray-500">Student ID</p>
                            <p class="font-semibold"><?= htmlspecialchars($student_info['student_id']) ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Name</p>
                            <p class="font-semibold"><?= htmlspecialchars($student_info['name']) ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Department</p>
                            <p class="font-semibold"><?= htmlspecialchars($student_info['department']) ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Email</p>
                            <p class="font-semibold"><?= htmlspecialchars($student_info['email']) ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Course</p>
                            <p class="font-semibold"><?= htmlspecialchars($course_info['course_name']) ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Section</p>
                            <p class="font-semibold"><?= htmlspecialchars($section_name) ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submission Stats -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white rounded-xl p-4 shadow-md border border-gray-100 text-center">
                    <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center mx-auto mb-2">
                        <i class="fas fa-clipboard-list text-blue-600"></i>
                    </div>
                    <p class="text-sm text-gray-500">Assignments Given</p>
                    <p class="text-xl font-bold text-blue-600"><?= $submission_stats['taken'] ?></p>
                </div>
                <div class="bg-white rounded-xl p-4 shadow-md border border-gray-100 text-center">
                    <div class="w-12 h-12 rounded-full bg-green-100 flex items-center justify-center mx-auto mb-2">
                        <i class="fas fa-check-circle text-green-600"></i>
                    </div>
                    <p class="text-sm text-gray-500">Submitted</p>
                    <p class="text-xl font-bold text-green-600"><?= $submission_stats['submitted'] ?></p>
                </div>
                <div class="bg-white rounded-xl p-4 shadow-md border border-gray-100 text-center">
                    <div class="w-12 h-12 rounded-full bg-purple-100 flex items-center justify-center mx-auto mb-2">
                        <i class="fas fa-chart-line text-purple-600"></i>
                    </div>
                    <p class="text-sm text-gray-500">Submission Rate</p>
                    <p class="text-xl font-bold text-purple-600">
                        <?= $submission_stats['taken'] > 0 ? round(($submission_stats['submitted'] / $submission_stats['taken']) * 100, 1) : 0 ?>%
                    </p>
                </div>
                <div class="bg-white rounded-xl p-4 shadow-md border border-gray-100 text-center">
                    <div class="w-12 h-12 rounded-full bg-indigo-100 flex items-center justify-center mx-auto mb-2">
                        <i class="fas fa-trophy text-indigo-600"></i>
                    </div>
                    <p class="text-sm text-gray-500">Overall Score</p>
                    <p class="text-xl font-bold text-indigo-600"><?= $overall_stats['percentage'] ?>%</p>
                </div>
            </div>

            <?php if ($submission_stats['taken'] > 0): ?>
                <!-- Performance Overview -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                    <!-- Overall Progress -->
                    <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100">
                        <h3 class="text-xl font-semibold mb-4 flex items-center gap-2">
                            <i class="fas fa-chart-pie text-blue-500"></i>
                            Overall Progress
                        </h3>
                        <div class="text-center mb-4">
                            <div class="text-5xl font-bold <?= getPerformanceClass($overall_stats['percentage']) ?> mb-2">
                                <?= $overall_stats['percentage'] ?>%
                            </div>
                            <p class="text-gray-600">Total Score: <?= $overall_stats['total'] ?> / <?= $overall_stats['possible'] ?></p>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-4">
                            <div class="<?= getProgressBarClass($overall_stats['percentage']) ?> h-4 rounded-full transition-all duration-500" 
                                 style="width: <?= $overall_stats['percentage'] ?>%"></div>
                        </div>
                        
                        <?php if (!empty($performance_feedback)): ?>
                            <div class="mt-4 p-3 bg-blue-50 rounded-lg border border-blue-200">
                                <div class="flex items-start gap-2">
                                    <i class="fas fa-comment-dots text-blue-500 mt-1"></i>
                                    <div>
                                        <p class="font-medium text-blue-800">Teacher's Feedback</p>
                                        <p class="text-blue-700"><?= $performance_feedback ?></p>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Category Performance Chart -->
                    <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100">
                        <h3 class="text-xl font-semibold mb-4 flex items-center gap-2">
                            <i class="fas fa-chart-bar text-green-500"></i>
                            Category Performance
                        </h3>
                        <div class="chart-box">
                            <canvas id="categoryChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Category Breakdown -->
                <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100 mb-6">
                    <h3 class="text-xl font-semibold mb-4 flex items-center gap-2">
                        <i class="fas fa-layer-group text-purple-500"></i>
                        Category Breakdown
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <?php foreach ($category_data as $category => $data): ?>
                            <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                                <h4 class="font-semibold text-gray-800 mb-3"><?= htmlspecialchars($category) ?></h4>
                                <div class="space-y-3">
                                    <div>
                                        <div class="flex justify-between text-sm mb-1">
                                            <span class="text-gray-600">Progress</span>
                                            <span class="font-medium <?= getPerformanceClass($data['percentage']) ?>">
                                                <?= $data['percentage'] ?>%
                                            </span>
                                        </div>
                                        <div class="w-full bg-gray-200 rounded-full h-2">
                                            <div class="<?= getProgressBarClass($data['percentage']) ?> h-2 rounded-full" 
                                                 style="width: <?= $data['percentage'] ?>%"></div>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2 text-sm">
                                        <div>
                                            <p class="text-gray-500">Score</p>
                                            <p class="font-medium"><?= $data['obtained'] ?>/<?= $data['max'] ?></p>
                                        </div>
                                        <div>
                                            <p class="text-gray-500">Submitted</p>
                                            <p class="font-medium"><?= $data['submitted_count'] ?>/<?= $data['count'] ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Assignment Details -->
                <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100">
                    <h3 class="text-xl font-semibold mb-4 flex items-center gap-2">
                        <i class="fas fa-tasks text-orange-500"></i>
                        Assignment Details
                    </h3>
                    <div class="space-y-6">
                        <?php foreach ($category_data as $category => $data): ?>
                            <div>
                                <h4 class="text-lg font-semibold text-gray-800 mb-3"><?= htmlspecialchars($category) ?></h4>
                                <div class="overflow-x-auto">
                                    <table class="w-full border-collapse">
                                        <thead>
                                            <tr class="bg-gray-50">
                                                <th class="px-4 py-3 text-left text-sm font-medium text-gray-700">Assignment</th>
                                                <th class="px-4 py-3 text-center text-sm font-medium text-gray-700">Max Marks</th>
                                                <th class="px-4 py-3 text-center text-sm font-medium text-gray-700">Obtained</th>
                                                <th class="px-4 py-3 text-center text-sm font-medium text-gray-700">Percentage</th>
                                                <th class="px-4 py-3 text-center text-sm font-medium text-gray-700">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-200">
                                            <?php foreach ($data['assignments'] as $title => $assignment_data): ?>
                                                <?php
                                                $assignment_id = $assignment_data['assignment_id'];
                                                $max_marks = $assignment_data['max_mark'];
                                                
                                                // FIX: Get the grade value (could be null if not graded)
                                                $grade_value = $data['submissions'][$assignment_id] ?? null;
                                                
                                                // Check if submitted (has an entry in submissions array)
                                                $is_submitted = isset($data['submissions'][$assignment_id]);
                                                $status = $is_submitted ? 'Submitted' : 'Not Submitted';
                                                
                                                // Calculate percentage only if graded (grade is not null)
                                                if ($is_submitted && !is_null($grade_value) && $max_marks > 0) {
                                                    $percentage = round(($grade_value / $max_marks) * 100, 2);
                                                    $obtained_display = $grade_value;
                                                    $percentage_display = $percentage . '%';
                                                    $performance_class = getPerformanceClass($percentage);
                                                } elseif ($is_submitted && is_null($grade_value)) {
                                                    // Submitted but not graded yet
                                                    $percentage = 0;
                                                    $obtained_display = 'Not Graded';
                                                    $percentage_display = '-';
                                                    $performance_class = 'text-gray-600';
                                                } else {
                                                    // Not submitted
                                                    $percentage = 0;
                                                    $obtained_display = '-';
                                                    $percentage_display = '-';
                                                    $performance_class = 'text-gray-600';
                                                }
                                                ?>
                                                <tr class="hover:bg-gray-50">
                                                    <td class="px-4 py-3 text-sm text-gray-800"><?= htmlspecialchars($title) ?></td>
                                                    <td class="px-4 py-3 text-sm text-center text-gray-600"><?= $max_marks ?></td>
                                                    <td class="px-4 py-3 text-sm text-center font-medium <?= $performance_class ?>">
                                                        <?= $obtained_display ?>
                                                    </td>
                                                    <td class="px-4 py-3 text-sm text-center <?= $performance_class ?>">
                                                        <?= $percentage_display ?>
                                                    </td>
                                                    <td class="px-4 py-3 text-center">
                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                                            <?= $status == 'Submitted' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' ?>">
                                                            <?= $status ?>
                                                            <?= ($is_submitted && is_null($grade_value)) ? ' (Ungraded)' : '' ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- JavaScript Charts -->
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        // Category Bar Chart
                        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
                        new Chart(categoryCtx, {
                            type: 'bar',
                            data: {
                                labels: <?= json_encode(array_keys($category_data)) ?>,
                                datasets: [{
                                    label: 'Performance (%)',
                                    data: <?= json_encode(array_column($category_data, 'percentage')) ?>,
                                    backgroundColor: [
                                        'rgba(59, 130, 246, 0.7)',
                                        'rgba(16, 185, 129, 0.7)',
                                        'rgba(139, 92, 246, 0.7)',
                                        'rgba(245, 158, 11, 0.7)',
                                        'rgba(239, 68, 68, 0.7)'
                                    ],
                                    borderColor: [
                                        'rgb(59, 130, 246)',
                                        'rgb(16, 185, 129)',
                                        'rgb(139, 92, 246)',
                                        'rgb(245, 158, 11)',
                                        'rgb(239, 68, 68)'
                                    ],
                                    borderWidth: 1
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        max: 100,
                                        ticks: {
                                            callback: function(value) {
                                                return value + '%';
                                            }
                                        }
                                    }
                                },
                                plugins: {
                                    legend: {
                                        display: false
                                    }
                                }
                            }
                        });
                    });
                </script>
            <?php else: ?>
                <div class="bg-white rounded-xl p-8 text-center shadow-md border border-gray-100">
                    <i class="fas fa-clipboard-list text-4xl text-gray-400 mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-700 mb-2">No Assignments Given Yet</h3>
                    <p class="text-gray-500">No assignments have been created for this course section.</p>
                </div>
            <?php endif; ?>
        <?php elseif ($valid_course && empty($student_id)): ?>
            <div class="bg-white rounded-xl p-8 text-center shadow-md border border-gray-100">
                <i class="fas fa-user-graduate text-4xl text-gray-400 mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-700 mb-2">Select a Student</h3>
                <p class="text-gray-500">Choose a student from the dropdown to view their progress.</p>
            </div>
        <?php endif; ?>
    </main>

    <script>
        const sidebar = document.getElementById('courseSidebar');
        const mainContent = document.getElementById('mainContent');
        const toggleBtn = document.getElementById('sidebarToggle');
        const overlay = document.getElementById('sidebarOverlay');

        function toggleSidebar() {
            const isOpen = sidebar.classList.toggle('open');
            overlay.classList.toggle('open');
            
            if (isOpen) {
                mainContent.classList.add('with-sidebar');
            } else {
                mainContent.classList.remove('with-sidebar');
            }
        }

        toggleBtn.addEventListener('click', toggleSidebar);
        overlay.addEventListener('click', toggleSidebar);

        // Close sidebar when clicking on a course section link (mobile)
        document.querySelectorAll('.course-section-item, .back-link').forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth < 768) {
                    toggleSidebar();
                }
            });
        });
    </script>
</body>
</html>