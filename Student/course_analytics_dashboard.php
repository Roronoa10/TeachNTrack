<?php
session_start();
require_once '../connection.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id'])) {
    header("Location: ../Initial/login.php");
    exit();
}

if ($_SESSION['user_type'] !== 'student') {
    header("Location: ../Initial/login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$student_name = $_SESSION['name'] ?? 'Student';

// Get all courses the student is enrolled in
$courses = [];
$sql = "SELECT c.course_code, c.course_name, sc.section_name, c.course_type 
        FROM student_courses sc
        JOIN courses c ON sc.course_code = c.course_code
        WHERE sc.student_id = ?
        ORDER BY c.course_name, sc.section_name";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $courses[] = $row;
}

// NEW: Get overall statistics for all courses
function get_all_courses_statistics_student($conn, $student_id, $courses) {
    $all_courses_stats = [];
    $total_attendance_percentage = 0;
    $total_marks_percentage = 0;
    $course_count = 0;
    $course_performance = [];
    $recent_grades = [];
    
    foreach ($courses as $course) {
        $course_code = $course['course_code'];
        $section_name = $course['section_name'];
        
        // Get student's attendance for this course
        $stmt = $conn->prepare("
            SELECT 
                COUNT(*) as total_records,
                SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_count
            FROM attendance 
            WHERE course_code = ? AND section_name = ? AND student_id = ?
        ");
        $stmt->bind_param("sss", $course_code, $section_name, $student_id);
        $stmt->execute();
        $attendance_result = $stmt->get_result();
        $attendance_data = $attendance_result->fetch_assoc();
        $attendance_percentage = 0;
        if ($attendance_data['total_records'] > 0) {
            $attendance_percentage = round(($attendance_data['present_count'] / $attendance_data['total_records']) * 100, 1);
        }
        $total_attendance_percentage += $attendance_percentage;
        $stmt->close();
        
        // Get student's course progress using the same logic as single course view
        $course_progress = calculate_course_progress($conn, $student_id, $course_code, $section_name);
        $overall_percentage = $course_progress['overall_percentage'] ?? 0;
        $total_marks_percentage += $overall_percentage;
        
        // Get recent grades for this course
        $stmt = $conn->prepare("
            SELECT a.title, ss.grade, a.max_marks, ss.graded_at
            FROM student_submissions ss
            JOIN assignments a ON ss.assignment_id = a.assignment_id
            WHERE a.course_code = ? AND a.section_name = ? AND ss.student_id = ? AND ss.grade IS NOT NULL
            ORDER BY ss.graded_at DESC
            LIMIT 2
        ");
        $stmt->bind_param("sss", $course_code, $section_name, $student_id);
        $stmt->execute();
        $grades_result = $stmt->get_result();
        while ($grade = $grades_result->fetch_assoc()) {
            $percentage = round(($grade['grade'] / $grade['max_marks']) * 100, 1);
            $recent_grades[] = [
                'course' => $course['course_name'],
                'assignment' => $grade['title'],
                'grade' => $grade['grade'],
                'max_marks' => $grade['max_marks'],
                'percentage' => $percentage,
                'graded_at' => $grade['graded_at']
            ];
        }
        $stmt->close();
        
        // Store course performance
        $course_performance[] = [
            'course' => $course['course_name'] . ' - Sec ' . $section_name,
            'course_code' => $course_code,
            'section' => $section_name,
            'attendance' => $attendance_percentage,
            'marks' => $overall_percentage,
            'course_type' => $course['course_type']
        ];
        
        $course_count++;
    }
    
    // Sort recent grades by date
    usort($recent_grades, function($a, $b) {
        return strtotime($b['graded_at'] ?? '') - strtotime($a['graded_at'] ?? '');
    });
    
    return [
        'total_courses' => count($courses),
        'avg_attendance' => $course_count > 0 ? round($total_attendance_percentage / $course_count, 1) : 0,
        'avg_marks' => $course_count > 0 ? round($total_marks_percentage / $course_count, 1) : 0,
        'course_performance' => $course_performance,
        'recent_grades' => array_slice($recent_grades, 0, 5)
    ];
}

// Function to calculate course progress (same logic as single course view)
function calculate_course_progress($conn, $student_id, $course_code, $section_name) {
    // Get semester
    $semester_id = null;
    $stmt = $conn->prepare("SELECT id FROM semesters ORDER BY start_date DESC LIMIT 1");
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $semester_id = $row['id'];
    }
    
    // Get course type
    $stmt = $conn->prepare("SELECT course_type FROM courses WHERE course_code = ?");
    $stmt->bind_param("s", $course_code);
    $stmt->execute();
    $result = $stmt->get_result();
    $course_type_row = $result->fetch_assoc();
    $course_type = $course_type_row ? strtolower($course_type_row['course_type']) : 'theory';
    $stmt->close();
    
    // Get category marks
    $category_marks = [];
    if ($semester_id) {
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
        $stmt->close();
    }
    
    // Fallback categories
    if (empty($category_marks)) {
        if ($course_type === 'lab') {
            $category_marks = ['CLP' => 15, 'LAB Report' => 10, 'Attendance' => 10, 'LAB Final' => 25];
        } else {
            $category_marks = ['Assignments' => 15, 'Quizzes' => 15, 'Exams' => 70];
        }
    }
    
    // Get assignments by category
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
        if (!isset($all_assignments[$type])) {
            $all_assignments[$type] = [];
        }
        $all_assignments[$type][$row['assignment_id']] = [
            'title' => $row['title'],
            'max_marks' => $row['max_marks']
        ];
    }
    $stmt->close();
    
    // Get submissions with assignment_id
    $submissions = [];
    $sql = "SELECT a.assignment_id, a.assignment_type, s.grade, s.submitted_at
            FROM student_submissions s
            JOIN assignments a ON s.assignment_id = a.assignment_id
            WHERE a.course_code = ? AND a.section_name = ? AND s.student_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $course_code, $section_name, $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $type = $row['assignment_type'];
        if (!isset($submissions[$type])) {
            $submissions[$type] = [];
        }
        if ($row['grade'] !== null) {
            $submissions[$type][$row['assignment_id']] = $row['grade'];
        }
    }
    $stmt->close();
    
    // Calculate category performance
    $total_obtained = 0;
    $total_possible = 0;
    $category_data = [];
    
    foreach ($all_assignments as $category => $assignments) {
        $category_max = $category_marks[$category] ?? 15;
        $category_obtained = 0;
        $marks = [];
        
        // Calculate average for this category
        foreach ($assignments as $assignment_id => $assignment_data) {
            if (isset($submissions[$category][$assignment_id])) {
                $grade = $submissions[$category][$assignment_id];
                $max_marks = $assignment_data['max_marks'];
                if ($max_marks > 0) {
                    $percentage = ($grade / $max_marks) * 100;
                    $marks[] = $percentage;
                }
            }
        }
        
        if (!empty($marks)) {
            $category_obtained = (array_sum($marks) / count($marks)) * ($category_max / 100);
        }
        
        $total_obtained += $category_obtained;
        $total_possible += $category_max;
        
        $category_percentage = $category_max > 0 ? ($category_obtained / $category_max) * 100 : 0;
        
        $category_data[$category] = [
            'obtained' => round($category_obtained, 2),
            'max' => $category_max,
            'percentage' => round($category_percentage, 2),
            'count' => count($assignments),
            'submitted_count' => count($marks)
        ];
    }
    
    // Overall percentage
    $overall_percentage = $total_possible > 0 ? ($total_obtained / $total_possible) * 100 : 0;
    
    return [
        'overall_percentage' => round($overall_percentage, 2),
        'total_obtained' => round($total_obtained, 2),
        'total_possible' => $total_possible,
        'category_data' => $category_data
    ];
}

// Get best performing course
function get_best_performing_course($conn, $student_id, $courses) {
    $best_course = null;
    $best_percentage = 0;
    
    foreach ($courses as $course) {
        $progress = calculate_course_progress($conn, $student_id, $course['course_code'], $course['section_name']);
        if ($progress['overall_percentage'] > $best_percentage) {
            $best_percentage = $progress['overall_percentage'];
            $best_course = $course;
            $best_course['percentage'] = $best_percentage;
        }
    }
    
    return $best_course;
}

// Get all courses statistics
$all_courses_stats = get_all_courses_statistics_student($conn, $student_id, $courses);
$best_course = get_best_performing_course($conn, $student_id, $courses);

// Initialize variables for single course view
$course_code = $_POST['course_code'] ?? '';
$section_name = $_POST['section_name'] ?? '';
$show_progress = false;
$course_info = null;
$category_data = [];
$overall_stats = [];
$all_assignments = [];
$performance_feedback = '';
$submission_stats = ['taken' => 0, 'submitted' => 0];

// --- Get Latest Semester (for category marks) ---
$semester_id = null;
$stmt = $conn->prepare("SELECT id FROM semesters ORDER BY start_date DESC LIMIT 1");
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $semester_id = $row['id'];
}

// If a course is selected, get progress data
if (!empty($course_code) && !empty($section_name)) {
    // Find the selected course
    foreach ($courses as $course) {
        if ($course['course_code'] == $course_code && $course['section_name'] == $section_name) {
            $course_info = $course;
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
            if ($course_type === 'lab') {
                $category_marks = ['CLP' => 15, 'LAB Report' => 10, 'Attendance' => 10, 'LAB Final' => 25];
            } else {
                $category_marks = ['Assignments' => 15, 'Quizzes' => 15, 'Exams' => 70];
            }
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
            $all_assignments[$type][$assignment_id] = [
                'title' => $title,
                'max_mark' => $max_mark
            ];
        }

        // --- Get Category Settings (Best of N) ---
        $category_settings = [
            'average_categories' => [],
            'best_of_values' => []
        ];

        $sql = "SELECT average_categories, best_of_values FROM category_settings 
                WHERE course_code = ? AND section_name = ? AND teacher_id IN (
                    SELECT teacher_id FROM teacher_courses WHERE course_code = ? AND section_name = ?
                )";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $course_code, $section_name, $course_code, $section_name);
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
            if ($row['grade'] !== null) {
                $submissions[$type][$row['assignment_id']] = $row['grade'];
            }
        }

        // --- Calculate Category Performance ---
        $total_obtained = 0;
        $total_possible = 0;

        foreach ($all_assignments as $category => $assignments) {
            $category_max = $category_marks[$category] ?? 15;
            $category_obtained = 0;
            $marks = [];
            
            // Calculate percentage for each assignment in this category
            foreach ($assignments as $assignment_id => $assignment_data) {
                if (isset($submissions[$category][$assignment_id])) {
                    $grade = $submissions[$category][$assignment_id];
                    $max_marks = $assignment_data['max_mark'];
                    if ($max_marks > 0) {
                        $percentage = ($grade / $max_marks) * 100;
                        $marks[] = $percentage;
                    }
                }
            }

            if (!empty($marks)) {
                $should_average = in_array($category, $category_settings['average_categories']);
                $best_of = $category_settings['best_of_values'][$category] ?? 3;

                if ($should_average && count($marks) > 1) {
                    rsort($marks);
                    $selected = array_slice($marks, 0, min($best_of, count($marks)));
                    $raw_avg = array_sum($selected) / count($selected);
                } else {
                    $raw_avg = array_sum($marks) / count($marks);
                }
                
                $category_obtained = $raw_avg * ($category_max / 100);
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
                'marks' => $marks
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
            $performance_feedback = "Very good result. You're doing well.";
        } elseif ($overall_percentage >= 60) {
            $performance_feedback = "Good performance, but there's room for improvement.";
        } elseif ($overall_percentage >= 50) {
            $performance_feedback = "Average performance. Need to work harder.";
        } elseif ($overall_percentage >= 40) {
            $performance_feedback = "Below average. Must focus more on studies.";
        } else {
            $performance_feedback = "Poor performance. Need significant improvement.";
        }
    }
}

// Helper Functions
function getProgressBarClass($percentage) {
    if ($percentage >= 80) return 'progress-bar-A-plus';
    if ($percentage >= 75) return 'progress-bar-A';
    if ($percentage >= 70) return 'progress-bar-A-minus';
    if ($percentage >= 65) return 'progress-bar-B-plus';
    if ($percentage >= 60) return 'progress-bar-B';
    if ($percentage >= 55) return 'progress-bar-B-minus';
    if ($percentage >= 50) return 'progress-bar-C-plus';
    if ($percentage >= 45) return 'progress-bar-C';
    if ($percentage >= 40) return 'progress-bar-D';
    return 'progress-bar-F';
}

function getPerformanceClass($percentage) {
    if ($percentage >= 80) return 'text-success';
    if ($percentage >= 70) return 'text-primary';
    if ($percentage >= 60) return 'text-info';
    if ($percentage >= 50) return 'text-warning';
    return 'text-danger';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Progress - All Courses Analytics</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            200: '#bbf7d0',
                            300: '#86efac',
                            400: '#4ade80',
                            500: '#22c55e',
                            600: '#16a34a',
                            700: '#15803d',
                            800: '#166534',
                            900: '#14532d',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        .card {
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            border: 1px solid #e5e7eb;
        }
        
        .btn-primary {
            background-color: #16a34a;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            transition: all 0.2s;
            box-shadow: 0 2px 4px rgba(22, 163, 74, 0.3);
        }
        
        .btn-primary:hover {
            background-color: #15803d;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(22, 163, 74, 0.4);
        }
        
        .btn-outline {
            background-color: transparent;
            color: #4b5563;
            border: 1px solid #d1d5db;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            transition: all 0.2s;
        }
        
        .btn-outline:hover {
            background-color: #f9fafb;
        }
        
        .student-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #16a34a;
            box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.2);
        }
        
        .search-box {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 24px;
            border: 1px solid #bbf7d0;
        }
        
        .progress-bar {
            height: 25px;
            border-radius: 12px;
            overflow: hidden;
        }
        
        .progress-bar-A-plus { background-color: #4CAF50; }
        .progress-bar-A { background-color: #8BC34A; }
        .progress-bar-A-minus { background-color: #CDDC39; }
        .progress-bar-B-plus { background-color: #FFEB3B; }
        .progress-bar-B { background-color: #FFC107; }
        .progress-bar-B-minus { background-color: #FF9800; }
        .progress-bar-C-plus { background-color: #FF5722; }
        .progress-bar-C { background-color: #795548; }
        .progress-bar-D { background-color: #9E9E9E; }
        .progress-bar-F { background-color: #F44336; }
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #6b7280;
            font-style: italic;
        }
        
        .performance-feedback {
            font-size: 1.1rem;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #16a34a;
            background-color: #f0fdf4;
        }
        
        .category-details {
            background-color: #f8fafc;
            padding: 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 3px solid #16a34a;
        }
        
        .submission-stats {
            background: linear-gradient(to right, #f8fafc 0%, #f0fdf4 100%);
            padding: 16px;
            border-radius: 10px;
            margin-bottom: 24px;
            border-left: 3px solid #16a34a;
        }
        
        .stat-card {
            border-top: 4px solid #16a34a;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(22, 163, 74, 0.15);
        }
        
        .select-custom {
            background-color: white;
            border: 2px solid #16a34a;
            border-radius: 8px;
            padding: 12px 16px;
            font-size: 1rem;
            color: #374151;
            width: 100%;
            appearance: none;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%2316a34a' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 1rem center;
            background-repeat: no-repeat;
            background-size: 1.5em 1.5em;
            padding-right: 3.5rem;
            box-shadow: 0 2px 4px rgba(22, 163, 74, 0.1);
        }
        
        .select-custom:focus {
            outline: none;
            border-color: #16a34a;
            box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.3);
        }
        
        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 20px;
        }
        
        .performance-excellent { background: linear-gradient(135deg, #10b981, #22c55e); }
        .performance-good { background: linear-gradient(135deg, #84cc16, #a3e635); }
        .performance-average { background: linear-gradient(135deg, #eab308, #facc15); }
        .performance-poor { background: linear-gradient(135deg, #ef4444, #f87171); }
    </style>
    <?php include '../nav.php'; ?>
</head>
<body class="bg-gray-50">
    
    <div class="min-h-screen">
        <div class="max-w-9xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <!-- Header -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8">
                <h2 class="text-2xl font-bold text-gray-900">My Course Analytics</h2>
                <a href="student_dashboard.php" class="btn-outline mt-4 md:mt-0">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
                </a>
            </div>

            <?php include '../Initial/student_info.php'; ?>

            <?php if (!$show_progress): ?>
                <!-- ALL COURSES OVERVIEW -->
                <div class="bg-white/85 backdrop-blur-md rounded-2xl p-6 md:p-11 mb-10 shadow-lg border border-white/60">
                    <div class="flex flex-col md:flex-row items-center justify-between gap-6">
                        <div>
                            <h1 class="text-2xl md:text-3xl font-semibold">
                                My Academic Dashboard
                            </h1>
                            <p class="text-gray-500 mt-1 font-medium">Track Your Performance Across All Courses</p>
                        </div>
                        <div class="flex gap-3">
                            <span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm font-medium">
                                <?= $all_courses_stats['total_courses'] ?> Courses
                            </span>
                            <?php if ($best_course): ?>
                            <span class="bg-emerald-100 text-emerald-800 px-3 py-1 rounded-full text-sm font-medium">
                                Best: <?= htmlspecialchars($best_course['course_name']) ?>
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Overall Stats Summary -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
                    <div class="stat-card bg-white rounded-xl shadow-sm p-6">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-lg bg-green-100 flex items-center justify-center">
                                <i class="fas fa-book text-green-600"></i>
                            </div>
                            <div>
                                <p class="text-gray-500 mb-1">Total Courses</p>
                                <div class="summary-number text-green-600"><?= $all_courses_stats['total_courses'] ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card bg-white rounded-xl shadow-sm p-6">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-lg bg-emerald-100 flex items-center justify-center">
                                <i class="fas fa-clipboard-check text-emerald-600"></i>
                            </div>
                            <div>
                                <p class="text-gray-500 mb-1">Avg Attendance</p>
                                <div class="summary-number text-emerald-600"><?= $all_courses_stats['avg_attendance'] ?>%</div>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card bg-white rounded-xl shadow-sm p-6">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-lg bg-lime-100 flex items-center justify-center">
                                <i class="fas fa-chart-line text-lime-600"></i>
                            </div>
                            <div>
                                <p class="text-gray-500 mb-1">Avg Marks</p>
                                <div class="summary-number text-lime-600"><?= $all_courses_stats['avg_marks'] ?>%</div>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card bg-white rounded-xl shadow-sm p-6">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-lg bg-teal-100 flex items-center justify-center">
                                <i class="fas fa-trophy text-teal-600"></i>
                            </div>
                            <div>
                                <p class="text-gray-500 mb-1">Performance</p>
                                <div class="summary-number text-teal-600">
                                    <?php
                                    $performance = $all_courses_stats['avg_marks'];
                                    if ($performance >= 80) echo 'Excellent';
                                    elseif ($performance >= 70) echo 'Good';
                                    elseif ($performance >= 60) echo 'Average';
                                    else echo 'Needs Improvement';
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Course Performance -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-10">
                    <!-- Course Performance Chart -->
                    <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100">
                        <h6 class="text-lg font-semibold mb-4">My Course Performance</h6>
                        <div class="chart-container">
                            <canvas id="courseComparisonChart"></canvas>
                        </div>
                    </div>

                    <!-- Recent Grades -->
                    <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100">
                        <h6 class="text-lg font-semibold mb-4">Recent Grades</h6>
                        <div class="space-y-4">
                            <?php foreach ($all_courses_stats['recent_grades'] as $grade): ?>
                                <div class="flex items-center justify-between p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                                    <div class="flex-1">
                                        <div class="font-medium text-gray-800"><?= htmlspecialchars($grade['assignment']) ?></div>
                                        <div class="text-sm text-gray-500"><?= htmlspecialchars($grade['course']) ?></div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-lg font-semibold <?= $grade['percentage'] >= 80 ? 'text-green-600' : ($grade['percentage'] >= 60 ? 'text-yellow-600' : 'text-red-600') ?>">
                                            <?= $grade['grade'] ?>/<?= $grade['max_marks'] ?>
                                        </div>
                                        <div class="text-sm text-gray-500"><?= $grade['percentage'] ?>%</div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <?php if (empty($all_courses_stats['recent_grades'])): ?>
                                <div class="text-center py-8 text-gray-500">
                                    <i class="fas fa-inbox text-3xl mb-2"></i>
                                    <p>No recent grades available</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Course List with Performance -->
                <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100 mb-10">
                    <h6 class="text-lg font-semibold mb-4">My Courses Performance</h6>
                    <div class="space-y-4 max-h-80 overflow-y-auto">
                        <?php foreach ($all_courses_stats['course_performance'] as $course): ?>
                            <?php
                            $performance_class = '';
                            if ($course['marks'] >= 80) $performance_class = 'performance-excellent text-white';
                            elseif ($course['marks'] >= 70) $performance_class = 'performance-good text-white';
                            elseif ($course['marks'] >= 60) $performance_class = 'performance-average text-gray-800';
                            else $performance_class = 'performance-poor text-white';
                            ?>
                            <div class="p-4 rounded-lg transition-all <?= $performance_class ?>">
                                <div class="font-medium"><?= htmlspecialchars($course['course']) ?></div>
                                <div class="flex justify-between items-center mt-2">
                                    <div class="text-sm opacity-90">
                                        <i class="fas fa-clipboard-check mr-1"></i>
                                        <?= $course['attendance'] ?>% attendance
                                    </div>
                                    <div class="text-lg font-semibold">
                                        <?= $course['marks'] ?>%
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        // Course Performance Comparison Chart
                        const courseCtx = document.getElementById('courseComparisonChart');
                        if (courseCtx) {
                            const courses = <?= json_encode(array_column($all_courses_stats['course_performance'], 'course')) ?>;
                            const marksData = <?= json_encode(array_column($all_courses_stats['course_performance'], 'marks')) ?>;
                            
                            new Chart(courseCtx.getContext('2d'), {
                                type: 'bar',
                                data: {
                                    labels: courses,
                                    datasets: [{
                                        label: 'My Marks %',
                                        data: marksData,
                                        backgroundColor: <?= json_encode(array_map(function($mark) {
                                            if ($mark >= 80) return 'rgba(34, 197, 94, 0.8)';
                                            if ($mark >= 70) return 'rgba(132, 204, 22, 0.8)';
                                            if ($mark >= 60) return 'rgba(234, 179, 8, 0.8)';
                                            return 'rgba(239, 68, 68, 0.8)';
                                        }, array_column($all_courses_stats['course_performance'], 'marks'))) ?>,
                                        borderColor: <?= json_encode(array_map(function($mark) {
                                            if ($mark >= 80) return '#22c55e';
                                            if ($mark >= 70) return '#84cc16';
                                            if ($mark >= 60) return '#eab308';
                                            return '#ef4444';
                                        }, array_column($all_courses_stats['course_performance'], 'marks'))) ?>,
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
                                    }
                                }
                            });
                        }
                    });
                </script>

            <?php elseif ($show_progress): ?>
                <!-- SINGLE COURSE VIEW -->
                <!-- [KEEP YOUR EXISTING SINGLE COURSE VIEW CODE HERE] -->
                <!-- This section remains exactly the same as in your original code -->

            <?php endif; ?>
        </div>
    </div>

    <script>
        document.getElementById('course_code').addEventListener('change', function() {
            const courseCode = this.value;
            const courses = <?= json_encode($courses) ?>;
            const selected = courses.find(c => c.course_code === courseCode);
            if (selected) {
                document.getElementById('section_name').value = selected.section_name;
            }
        });
    </script>
</body>
</html>