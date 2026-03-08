<?php
require_once '../connection.php';
require_once '../auth.php';

// Set timezone to match your location (e.g., Asia/Dhaka for UTC+6)
date_default_timezone_set('Asia/Dhaka');

// Verify teacher login
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'teacher') {
    header("Location: /login.php?error=access_denied");
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Get teacher's assigned courses
$teacher_courses_query = $conn->prepare("
    SELECT DISTINCT tc.course_code, c.course_name 
    FROM teacher_courses tc
    JOIN courses c ON tc.course_code = c.course_code
    WHERE tc.teacher_id = ?
    ORDER BY c.course_name
");
$teacher_courses_query->bind_param("s", $teacher_id);
$teacher_courses_query->execute();
$teacher_courses = $teacher_courses_query->get_result()->fetch_all(MYSQLI_ASSOC);

// Get course and section from URL parameters
$course_code = $_GET['course_code'] ?? '';
$section_name = $_GET['section_name'] ?? '';
$action = $_GET['action'] ?? '';

// If course is selected, get its sections
$course_sections = [];
$selected_course_name = '';
if ($course_code && !empty($course_code)) {
    // Get course name
    $course_name_stmt = $conn->prepare("SELECT course_name FROM courses WHERE course_code = ?");
    $course_name_stmt->bind_param("s", $course_code);
    $course_name_stmt->execute();
    $course_name_result = $course_name_stmt->get_result();
    if ($course_name_row = $course_name_result->fetch_assoc()) {
        $selected_course_name = $course_name_row['course_name'];
    }
    
    // Verify the teacher teaches this course and get sections
    $valid_course = $conn->prepare("
        SELECT DISTINCT tc.section_name 
        FROM teacher_courses tc
        WHERE tc.teacher_id = ? AND tc.course_code = ?
        ORDER BY tc.section_name
    ");
    $valid_course->bind_param("ss", $teacher_id, $course_code);
    $valid_course->execute();
    $course_sections_result = $valid_course->get_result();
    while ($section = $course_sections_result->fetch_assoc()) {
        $course_sections[] = $section['section_name'];
    }
}

// Only load student data and extensions if both course and section are selected and action is view
$students = [];
$student_extensions = [];
$extensions_by_date = [];
$dates_with_extensions = [];
$course_name = '';
$teacher_name = '';

// Get teacher info for header
$teacher_stmt = $conn->prepare("SELECT name FROM teachers WHERE teacher_id = ?");
$teacher_stmt->bind_param("s", $teacher_id);
$teacher_stmt->execute();
$teacher_result = $teacher_stmt->get_result();
$teacher = $teacher_result->fetch_assoc();
$teacher_name = $teacher['name'] ?? 'Teacher';

// If both course and section are selected and action is view, load the data
if ($course_code && $section_name && $action === 'view' && !empty($course_code) && !empty($section_name)) {
    // Verify the teacher teaches this course-section
    $valid_course = $conn->prepare("
        SELECT 1 FROM teacher_courses 
        WHERE teacher_id = ? AND course_code = ? AND section_name = ?
    ");
    $valid_course->bind_param("sss", $teacher_id, $course_code, $section_name);
    $valid_course->execute();
    if (!$valid_course->get_result()->fetch_assoc()) {
        die("You don't have access to this course section");
    }

    // Get course details
    $course_stmt = $conn->prepare("SELECT course_name FROM courses WHERE course_code = ?");
    $course_stmt->bind_param("s", $course_code);
    $course_stmt->execute();
    $course_result = $course_stmt->get_result();
    $course = $course_result->fetch_assoc();
    $course_name = $course['course_name'] ?? $course_code;

    // Get students enrolled in this specific course-section
    $students_query = $conn->prepare("
        SELECT s.student_id, s.name as student_name, s.email, s.phone, s.department
        FROM student_courses sc
        JOIN students s ON sc.student_id = s.student_id
        WHERE sc.course_code = ? AND sc.section_name = ?
        ORDER BY s.name
    ");
    $students_query->bind_param("ss", $course_code, $section_name);
    $students_query->execute();
    $students = $students_query->get_result()->fetch_all(MYSQLI_ASSOC);

    // Get all extensions for these students (from any course/section) - ONLY FUTURE DATES
    $today = date('Y-m-d');
    if (!empty($students)) {
        $student_ids = array_column($students, 'student_id');
        $student_ids_str = implode("','", $student_ids);
        
        $extensions_query = $conn->prepare("
            SELECT ae.*, et.extra_type, t.name as teacher_name, 
                   c.course_name, c.course_code as extension_course,
                   s.name as student_name, s.student_id, s.email as student_email, s.phone as student_phone,
                   sc.section_name as extension_section,
                   DATE(ae.extension_date) as extension_date_local,
                   ae.start_time, ae.end_time
            FROM academic_extensions ae
            JOIN extra_types et ON ae.extra_type_id = et.extra_id
            JOIN teachers t ON ae.created_by = t.teacher_id
            JOIN courses c ON ae.course_code = c.course_code
            JOIN student_courses sc ON ae.course_code = sc.course_code 
                                   AND ae.section_name = sc.section_name
            JOIN students s ON sc.student_id = s.student_id
            WHERE sc.student_id IN ('".$student_ids_str."')
            AND DATE(ae.extension_date) >= ?
            ORDER BY ae.extension_date, ae.start_time
        ");
        $extensions_query->bind_param("s", $today);
        $extensions_query->execute();
        $student_extensions = $extensions_query->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Group extensions by date for the modal (using local date)
    $extensions_by_date = [];
    foreach ($student_extensions as $ext) {
        $date = $ext['extension_date_local'];
        if (!isset($extensions_by_date[$date])) {
            $extensions_by_date[$date] = [];
        }
        $extensions_by_date[$date][] = $ext;
    }

    // Get all dates with extensions for calendar highlighting
    $dates_with_extensions = array_keys($extensions_by_date);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Calendar - <?= htmlspecialchars($course_name ?: 'Select Course') ?></title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- FullCalendar CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* Teacher Color Scheme - Blue Theme */
        :root {
            --primary-blue: #3B82F6;
            --primary-light: #60A5FA;
            --primary-dark: #1D4ED8;
            --accent-amber: #F59E0B;
            --accent-green: #10B981;
            --danger-red: #EF4444;
            --light-bg: #F8FAFC;
            --card-bg: #FFFFFF;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, var(--light-bg) 0%, #EFF6FF 100%);
            min-height: 100vh;
        }
        
        .fc-daygrid-day-highlight {
            background-color: var(--danger-red) !important;
            color: white !important;
            border-radius: 4px;
        }
        
        .fc-button-primary {
            background-color: var(--primary-blue) !important;
            border-color: var(--primary-blue) !important;
        }
        
        .fc-button-primary:hover {
            background-color: var(--primary-dark) !important;
            border-color: var(--primary-dark) !important;
        }
        
        .fc-day-today {
            background-color: rgba(59, 130, 246, 0.1) !important;
        }
        
        .fc-past {
            opacity: 0.5;
            pointer-events: none !important;
        }
        
        .fc-day-disabled {
            background-color: #f9fafb !important;
            color: #9ca3af !important;
            cursor: not-allowed !important;
        }
        
        .modal-content {
            background: var(--card-bg);
            border-radius: 12px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        
        .extension-table tr:hover {
            background-color: rgba(59, 130, 246, 0.05);
        }
        
        .time-range {
            background: var(--primary-light);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: 600;
            display: inline-block;
        }
        
        .extension-course {
            color: var(--primary-dark);
            font-weight: 600;
        }
        
        .student-card {
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary-blue);
        }
        
        .student-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }
        
        /* Custom Scrollbar */
        .modal-content::-webkit-scrollbar {
            width: 8px;
        }
        
        .modal-content::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }
        
        .modal-content::-webkit-scrollbar-thumb {
            background: var(--primary-light);
            border-radius: 4px;
        }
        
        .modal-content::-webkit-scrollbar-thumb:hover {
            background: var(--primary-blue);
        }
        
        /* Free time slots styling */
        .free-time-slots {
            background: linear-gradient(135deg, #D1FAE5, #A7F3D0);
            border-left: 4px solid var(--accent-green);
        }
        
        /* Animation for modal */
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .modal-content {
            animation: slideIn 0.3s ease-out;
        }
        
        /* Course selection styling */
        .selection-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
            border: 1px solid #E5E7EB;
            transition: all 0.3s ease;
        }
        
        .selection-card:hover {
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }
        
        .select-dropdown {
            width: 100%;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            border: 2px solid #E5E7EB;
            background: white;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .select-dropdown:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-blue), var(--primary-dark));
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(59, 130, 246, 0.4);
        }
        
        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #6B7280;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: #D1D5DB;
        }
        
        /* Course selector in white card */
        .course-selector-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
            border: 1px solid #E5E7EB;
        }
        
        .course-selector-form {
            display: flex;
            align-items: flex-end;
            gap: 1.5rem;
            flex-wrap: wrap;
        }
        
        .form-group {
            flex: 1;
            min-width: 250px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #374151;
            font-size: 0.95rem;
        }
        
        .selector-dropdown {
            width: 100%;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            border: 2px solid #E5E7EB;
            background: white;
            font-size: 1rem;
            transition: all 0.3s ease;
            color: #374151;
        }
        
        .selector-dropdown:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .selector-btn {
            background: linear-gradient(135deg, var(--primary-blue), var(--primary-dark));
            color: white;
            border: none;
            padding: 0.75rem 1.75rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            height: fit-content;
            min-height: 3rem;
        }
        
        .selector-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(59, 130, 246, 0.4);
        }
        
        .selector-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }
        
        .selector-btn i {
            font-size: 1rem;
        }
        
        .step-indicator {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
        }
        
        .step {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #9CA3AF;
            font-weight: 500;
        }
        
        .step.active {
            color: var(--primary-blue);
        }
        
        .step-number {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #E5E7EB;
            color: #6B7280;
            font-weight: 600;
            font-size: 0.875rem;
        }
        
        .step.active .step-number {
            background: var(--primary-blue);
            color: white;
        }
        
        .step-separator {
            width: 40px;
            height: 2px;
            background: #E5E7EB;
        }
        
        @media (max-width: 768px) {
            .course-selector-form {
                flex-direction: column;
                align-items: stretch;
            }
            
            .form-group {
                min-width: unset;
                width: 100%;
            }
            
            .selector-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
    <?php include '../nav.php'; ?>
</head>
<body class="min-h-screen">
    <!-- Navigation Header -->
    <div class="mt-6 bg-gradient-to-r from-blue-600 to-blue-700 text-white shadow-lg margin-heder-20">

        <div class="container mx-auto px-6 py-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-center space-x-4">
                    <div>
                        <h1 class="text-2xl font-bold">Super Calendar</h1>
                        <p class="text-blue-100 text-sm mt-1">
                            <i class="fas fa-user-tie mr-1"></i> <?= htmlspecialchars($teacher_name) ?> 
                            <?php if($course_name): ?>
                                <span class="mx-2">•</span>
                                <i class="fas fa-book mr-1"></i> <?= htmlspecialchars($course_name) ?>
                                <span class="mx-2">•</span>
                                <i class="fas fa-users mr-1"></i> Section: <?= htmlspecialchars($section_name) ?>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                
                <?php if($course_name): ?>
                <div class="flex items-center space-x-4">
                    <div class="bg-blue-500/30 backdrop-blur-sm px-4 py-2 rounded-lg">
                        <span class="text-sm font-medium"><?= count($students) ?> Students</span>
                    </div>
                    <div class="bg-red-500/30 backdrop-blur-sm px-4 py-2 rounded-lg">
                        <span class="text-sm font-medium"><?= count($dates_with_extensions) ?> Busy Dates</span>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-8">
        <!-- Course Selector Card (White Card) -->
        <?php if(!$course_name || $action !== 'view'): ?>
        <div class="course-selector-card">
            <!-- Step Indicator -->
            <div class="step-indicator">
                <div class="step <?= empty($course_code) ? 'active' : '' ?>">
                    <div class="step-number">1</div>
                    <span>Select Course</span>
                </div>
                <div class="step-separator"></div>
                <div class="step <?= !empty($course_code) && empty($section_name) ? 'active' : '' ?>">
                    <div class="step-number">2</div>
                    <span>Select Section</span>
                </div>
                <div class="step-separator"></div>
                <div class="step <?= !empty($course_code) && !empty($section_name) ? 'active' : '' ?>">
                    <div class="step-number">3</div>
                    <span>View Calendar</span>
                </div>
            </div>
            
            <form method="GET" action="" class="course-selector-form" id="courseForm">
                <!-- Course Selection -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-book mr-2"></i> Select Course
                    </label>
                    <select name="course_code" id="courseSelect" class="selector-dropdown" required>
                        <option value="">-- Choose a Course --</option>
                        <?php foreach($teacher_courses as $course): ?>
                            <option value="<?= htmlspecialchars($course['course_code']) ?>" 
                                <?= $course_code == $course['course_code'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($course['course_name']) ?> (<?= htmlspecialchars($course['course_code']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Section Selection (only shown if course is selected) -->
                <?php if($course_code && !empty($course_sections)): ?>
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-users mr-2"></i> Select Section
                    </label>
                    <select name="section_name" id="sectionSelect" class="selector-dropdown" required>
                        <option value="">-- Choose a Section --</option>
                        <?php foreach($course_sections as $section): ?>
                            <option value="<?= htmlspecialchars($section) ?>" 
                                <?= $section_name == $section ? 'selected' : '' ?>>
                                Section <?= htmlspecialchars($section) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- View Calendar Button -->
                <div>
                    <button type="submit" name="action" value="view" class="selector-btn">
                        <i class="fas fa-calendar-check"></i>
                        View Calendar
                    </button>
                </div>
                <?php endif; ?>
            </form>
            
            <?php if($course_code && empty($course_sections)): ?>
            <div class="mt-4 p-4 bg-red-50 border border-red-200 rounded-lg">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-triangle text-red-500 mr-3"></i>
                    <div>
                        <h3 class="font-semibold text-red-800">No Sections Available</h3>
                        <p class="text-red-600 text-sm mt-1">You are not assigned to any sections for this course.</p>
                        <a href="?" class="inline-block mt-2 text-sm text-red-700 font-medium hover:text-red-800">
                            <i class="fas fa-arrow-left mr-1"></i> Back to course selection
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if(!$course_code): ?>
            <div class="mt-6 text-sm text-gray-600">
                <p><i class="fas fa-info-circle text-blue-500 mr-2"></i> Select a course to see available sections</p>
            </div>
            <?php endif; ?>
            
            <!-- Change Course Link (shown when section is selected but calendar not viewed) -->
            <?php if($course_code && $section_name && $action !== 'view'): ?>
            <div class="mt-6 pt-6 border-t border-gray-200">
                <a href="?" class="inline-flex items-center text-blue-600 hover:text-blue-800 font-medium">
                    <i class="fas fa-sync-alt mr-2"></i>
                    Change Course/Section
                </a>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Show empty state if course selected but section not selected -->
        <?php if($course_code && empty($section_name) && $action !== 'view'): ?>
        <div class="selection-card text-center">
            <div class="empty-state">
                <i class="fas fa-users text-blue-300"></i>
                <h2 class="text-2xl font-bold text-gray-800 mb-2">Select a Section</h2>
                <p class="text-gray-600 mb-6">You have selected <span class="font-semibold text-blue-600"><?= htmlspecialchars($selected_course_name) ?></span>. Please choose a section above to continue.</p>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Display calendar and student list only if both course and section are selected and action is view -->
        <?php if($course_name && $action === 'view'): ?>
        <!-- Change Course Button -->
        <div class="mb-6">
            <a href="?" class="inline-flex items-center px-4 py-2 bg-white text-gray-700 rounded-lg border border-gray-300 hover:bg-gray-50 transition-colors shadow-sm">
                <i class="fas fa-exchange-alt mr-2"></i>
                Change Course/Section
            </a>
        </div>
        
        <!-- Students Overview Section -->
        <div class="mb-8 bg-white rounded-xl shadow-lg p-6 border border-blue-100">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-user-graduate text-blue-600"></i>
                    Students in This Section
                </h2>
                <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm font-medium">
                    <?= count($students) ?> Total
                </span>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach ($students as $student): ?>
                    <?php 
                    // Count extensions for this student
                    $student_ext_count = array_reduce($student_extensions, function($count, $ext) use ($student) {
                        return $count + ($ext['student_id'] == $student['student_id'] ? 1 : 0);
                    }, 0);
                    ?>
                    <div class="student-card bg-white p-4 rounded-lg shadow border border-gray-200">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <h3 class="font-bold text-gray-800"><?= htmlspecialchars($student['student_name']) ?></h3>
                                <div class="space-y-1 mt-2">
                                    <p class="text-sm text-gray-600 flex items-center gap-2">
                                        <i class="fas fa-id-card text-blue-500"></i>
                                        <span>ID: <?= htmlspecialchars($student['student_id']) ?></span>
                                    </p>
                                    <p class="text-sm text-gray-600 flex items-center gap-2">
                                        <i class="fas fa-graduation-cap text-blue-500"></i>
                                        <span><?= htmlspecialchars($student['department']) ?></span>
                                    </p>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium 
                                    <?= $student_ext_count > 0 ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' ?>">
                                    <i class="fas <?= $student_ext_count > 0 ? 'fa-calendar-times' : 'fa-calendar-check' ?> mr-1"></i>
                                    <?= $student_ext_count ?> extension<?= $student_ext_count != 1 ? 's' : '' ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Calendar Section -->
        <div class="bg-white rounded-xl shadow-lg p-6 border border-blue-100">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-calendar-alt text-blue-600"></i>
                    Academic Extensions Calendar
                </h2>
                <div class="flex items-center gap-4">
                    <div class="flex items-center gap-2">
                        <div class="w-4 h-4 bg-red-500 rounded"></div>
                        <span class="text-sm text-gray-600">Busy Day</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="w-4 h-4 bg-blue-100 rounded border border-blue-300"></div>
                        <span class="text-sm text-gray-600">Today</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="w-4 h-4 bg-gray-200 rounded"></div>
                        <span class="text-sm text-gray-600">Past (Disabled)</span>
                    </div>
                </div>
            </div>
            
            <div class="calendar-container">
                <div id="calendar"></div>
            </div>
            
            <div class="mt-6 text-sm text-gray-600 flex items-center gap-2">
                <i class="fas fa-info-circle text-blue-500"></i>
                <span>Click on any future date to view detailed extension information (past dates are disabled)</span>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Show empty state if no course selected at all -->
        <?php if(!$course_code && !$course_name): ?>
        <div class="max-w-4xl mx-auto">
            <div class="selection-card">
                <div class="empty-state">
                    <i class="fas fa-calendar-alt text-blue-300"></i>
                    <h2 class="text-2xl font-bold text-gray-800 mb-2">Welcome to Super Calendar</h2>
                    <p class="text-gray-600 mb-6">Select a course and section above to view the academic calendar</p>
                    <div class="flex items-center justify-center gap-4 text-sm text-gray-500">
                        <div class="flex items-center gap-2">
                            <div class="w-4 h-4 bg-red-500 rounded"></div>
                            <span>Busy Day</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="w-4 h-4 bg-blue-100 rounded border border-blue-300"></div>
                            <span>Today</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="w-4 h-4 bg-gray-200 rounded"></div>
                            <span>Past Dates (Disabled)</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Modal for displaying extensions by date -->
    <?php if($course_name && $action === 'view'): ?>
    <div id="dateModal" class="modal fixed inset-0 z-50 overflow-y-auto" style="display: none;">
        <div class="modal-overlay fixed inset-0 bg-black bg-opacity-50"></div>
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="modal-content relative w-full max-w-6xl max-h-[85vh] overflow-hidden">
                <!-- Modal Header -->
                <div class="bg-gradient-to-r from-blue-600 to-blue-700 text-white p-6 rounded-t-xl">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-2xl font-bold" id="modalDateTitle">
                                <i class="fas fa-calendar-day mr-2"></i>
                                Extensions for <span id="selectedDate"></span>
                            </h2>
                            <p class="text-blue-100 mt-1" id="modalCourseInfo">
                                <?= htmlspecialchars($course_name) ?> - Section <?= htmlspecialchars($section_name) ?>
                            </p>
                        </div>
                        <button onclick="closeModal()" class="text-white hover:text-blue-200 text-2xl">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Free Time Slots -->
                <div id="freeTimeMessage" class="free-time-slots p-4 mx-6 mt-6 rounded-lg">
                    <div class="flex items-center gap-3">
                        <i class="fas fa-clock text-green-600 text-xl"></i>
                        <div>
                            <h3 class="font-bold text-gray-800">Available Free Time Slots</h3>
                            <p class="text-gray-700" id="freeTimeText">Calculating...</p>
                        </div>
                    </div>
                </div>
                
                <!-- Extensions Table -->
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                            <i class="fas fa-list-check text-blue-600"></i>
                            Scheduled Extensions
                        </h3>
                        <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm font-medium" 
                              id="extensionCount">0 extensions</span>
                    </div>
                    
                    <div class="overflow-x-auto rounded-lg border border-gray-200">
                        <table class="extension-table min-w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">
                                        <i class="fas fa-user mr-1"></i> Student
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">
                                        <i class="fas fa-id-card mr-1"></i> ID
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">
                                        <i class="fas fa-book mr-1"></i> Course
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">
                                        <i class="fas fa-users mr-1"></i> Section
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray_700 uppercase tracking-wider">
                                        <i class="fas fa-clock mr-1"></i> Time Range
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">
                                        <i class="fas fa-tag mr-1"></i> Type
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">
                                        <i class="fas fa-chalkboard-teacher mr-1"></i> Instructor
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">
                                        <i class="fas fa-file-alt mr-1"></i> Instructions
                                    </th>
                                </tr>
                            </thead>
                            <tbody id="modalExtensionsBody" class="bg-white divide-y divide-gray-200">
                                <!-- Table content will be inserted here by JavaScript -->
                            </tbody>
                        </table>
                        
                        <div id="noExtensionsMessage" class="hidden p-8 text-center text-gray-500">
                            <i class="fas fa-calendar-check text-4xl mb-4 text-gray-300"></i>
                            <p class="text-lg font-medium">No academic extensions found for this date</p>
                            <p class="text-sm mt-2">The entire day is available for scheduling</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- FullCalendar JS -->
    <?php if($course_name && $action === 'view'): ?>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
    <script>
        // Store extensions data from PHP
        const extensionsByDate = <?= json_encode($extensions_by_date) ?>;
        const datesWithExtensions = <?= json_encode($dates_with_extensions) ?>;
        const studentsData = <?= json_encode($students) ?>;
        
        // Create a map for quick student lookup
        const studentsMap = {};
        studentsData.forEach(student => {
            studentsMap[student.student_id] = student;
        });

        // Function to convert time string to minutes since midnight
        function timeToMinutes(timeStr) {
            if (!timeStr) return 0;
            const [hours, minutes] = timeStr.split(':').map(Number);
            return hours * 60 + minutes;
        }

        // Function to convert minutes to time string
        function minutesToTime(minutes) {
            const hrs = Math.floor(minutes / 60);
            const mins = minutes % 60;
            return `${String(hrs).padStart(2, '0')}:${String(mins).padStart(2, '0')}`;
        }

        // Function to calculate free time slots
        function calculateFreeTime(extensions) {
            const timeBlocks = [];
            extensions.forEach(ext => {
                const start = timeToMinutes(ext.start_time) - 10;
                const end = timeToMinutes(ext.end_time) + 10;
                timeBlocks.push({ start, end });
            });

            timeBlocks.sort((a, b) => a.start - b.start);
            const freeSlots = [];
            let lastEnd = 0;

            if (timeBlocks.length > 0 && timeBlocks[0].start > lastEnd) {
                freeSlots.push({ start: lastEnd, end: timeBlocks[0].start });
                lastEnd = timeBlocks[0].end;
            }

            for (let i = 1; i < timeBlocks.length; i++) {
                if (timeBlocks[i].start > lastEnd) {
                    freeSlots.push({ start: lastEnd, end: timeBlocks[i].start });
                }
                lastEnd = Math.max(lastEnd, timeBlocks[i].end);
            }

            if (lastEnd < 1439) {
                freeSlots.push({ start: lastEnd, end: 1439 });
            }

            return freeSlots.filter(slot => slot.start < slot.end);
        }

        // Function to format free time slots for display
        function formatFreeTimeSlots(freeSlots) {
            if (freeSlots.length === 0) return "No free time available";
            return freeSlots.map(slot => `${minutesToTime(slot.start)} - ${minutesToTime(slot.end)}`).join(' and ');
        }

        // Function to escape HTML
        function escapeHtml(unsafe) {
            if (!unsafe) return '';
            return unsafe.toString()
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        // Function to format time
        function formatTime(timeString) {
            if (!timeString) return '';
            return timeString.substring(0, 5);
        }

        // Function to close modal
        function closeModal() {
            document.getElementById('dateModal').style.display = 'none';
        }

        // Function to check if a date is in the past
        function isPastDate(dateStr) {
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            const checkDate = new Date(dateStr);
            checkDate.setHours(0, 0, 0, 0);
            return checkDate < today;
        }

        document.addEventListener('DOMContentLoaded', function() {
            const calendarEl = document.getElementById('calendar');
            const modal = document.getElementById('dateModal');
            const modalDateTitle = document.getElementById('selectedDate');
            const freeTimeText = document.getElementById('freeTimeText');
            const extensionCount = document.getElementById('extensionCount');
            const modalExtensionsBody = document.getElementById('modalExtensionsBody');
            const noExtensionsMessage = document.getElementById('noExtensionsMessage');
            
            // Initialize calendar with month view only
            const calendar = new FullCalendar.Calendar(calendarEl, {
                timeZone: 'Asia/Dhaka',
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth'
                },
                validRange: {
                    start: new Date() // Only show from today onward
                },
                dayCellClassNames: function(arg) {
                    const dateStr = arg.date.toISOString().split('T')[0];
                    const localDateStr = formatLocalDate(arg.date);
                    
                    // Add classes for past dates
                    const classes = [];
                    if (isPastDate(dateStr)) {
                        classes.push('fc-past', 'fc-day-disabled');
                    }
                    
                    // Add class for dates with extensions
                    if (datesWithExtensions.includes(dateStr) || 
                        datesWithExtensions.includes(localDateStr)) {
                        classes.push('fc-daygrid-day-highlight');
                    }
                    
                    return classes;
                },
                dateClick: function(info) {
                    const dateStr = info.dateStr;
                    
                    // Don't open modal for past dates
                    if (isPastDate(dateStr)) {
                        return;
                    }
                    
                    const dateObj = new Date(dateStr + 'T00:00:00');
                    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
                    modalDateTitle.textContent = dateObj.toLocaleDateString(undefined, options);
                    
                    modalExtensionsBody.innerHTML = '';
                    freeTimeText.innerHTML = '';
                    
                    if (extensionsByDate[dateStr] && extensionsByDate[dateStr].length > 0) {
                        const extensions = extensionsByDate[dateStr];
                        const freeSlots = calculateFreeTime(extensions);
                        
                        // Update extension count
                        extensionCount.textContent = `${extensions.length} extension${extensions.length !== 1 ? 's' : ''}`;
                        
                        // Show free time
                        freeTimeText.textContent = formatFreeTimeSlots(freeSlots);
                        
                        // Show table, hide no extensions message
                        modalExtensionsBody.parentElement.parentElement.style.display = 'block';
                        noExtensionsMessage.style.display = 'none';
                        
                        // Populate table
                        extensions.forEach(ext => {
                            const studentInfo = studentsMap[ext.student_id] || {};
                            const row = document.createElement('tr');
                            row.className = 'hover:bg-blue-50 transition-colors';
                            row.innerHTML = `
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0 h-10 w-10 bg-blue-100 rounded-full flex items-center justify-center">
                                            <i class="fas fa-user text-blue-600"></i>
                                        </div>
                                        <div class="ml-4">
                                            <div class="text-sm font-medium text-gray-900">${escapeHtml(ext.student_name)}</div>
                                            <div class="text-sm text-gray-500">${escapeHtml(studentInfo.email || '')}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    ${escapeHtml(ext.student_id)}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="extension-course text-sm font-medium">${escapeHtml(ext.course_name)}</div>
                                    <div class="text-xs text-gray-500">${escapeHtml(ext.extension_course)}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    ${escapeHtml(ext.extension_section)}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="time-range text-sm font-medium">
                                        ${formatTime(ext.start_time)} - ${formatTime(ext.end_time)}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        ${ext.extra_type === 'Extra Class' ? 'bg-amber-100 text-amber-800' : 
                                          ext.extra_type === 'Makeup Class' ? 'bg-purple-100 text-purple-800' :
                                          'bg-blue-100 text-blue-800'}">
                                        ${escapeHtml(ext.extra_type)}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <div class="flex items-center">
                                        <i class="fas fa-chalkboard-teacher text-blue-500 mr-2"></i>
                                        ${escapeHtml(ext.teacher_name)}
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900 max-w-xs">
                                    ${escapeHtml(ext.instruction || 'No specific instructions')}
                                </td>
                            `;
                            modalExtensionsBody.appendChild(row);
                        });
                    } else {
                        // No extensions for this date
                        extensionCount.textContent = "0 extensions";
                        freeTimeText.textContent = "00:00 - 23:59 (entire day available)";
                        
                        // Hide table, show no extensions message
                        modalExtensionsBody.parentElement.parentElement.style.display = 'none';
                        noExtensionsMessage.style.display = 'block';
                    }
                    
                    modal.style.display = 'block';
                },
                dayCellDidMount: function(info) {
                    const dateStr = info.date.toISOString().split('T')[0];
                    
                    // Add tooltip for past dates
                    if (isPastDate(dateStr)) {
                        info.el.title = "Past dates are not available for scheduling";
                    }
                    
                    // Add click handler to prevent past date clicks
                    if (isPastDate(dateStr)) {
                        info.el.style.cursor = 'not-allowed';
                        info.el.addEventListener('click', function(e) {
                            e.preventDefault();
                            e.stopPropagation();
                        });
                    }
                }
            });
            
            calendar.render();
            
            function formatLocalDate(date) {
                return date.getFullYear() + '-' + 
                       String(date.getMonth() + 1).padStart(2, '0') + '-' + 
                       String(date.getDate()).padStart(2, '0');
            }
            
            // Close modal when clicking outside
            window.onclick = function(event) {
                if (event.target.classList.contains('modal-overlay')) {
                    closeModal();
                }
            }
            
            // Close modal with Escape key
            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    closeModal();
                }
            });
        });
        
        // Auto-submit form when course is selected (for section loading)
        document.addEventListener('DOMContentLoaded', function() {
            const courseSelect = document.getElementById('courseSelect');
            if (courseSelect) {
                courseSelect.addEventListener('change', function() {
                    if (this.value) {
                        // Submit the form to load sections
                        this.form.submit();
                    }
                });
            }
        });
    </script>
    <?php endif; ?>
    
    <!-- JavaScript for auto-submitting course selection -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const courseSelect = document.getElementById('courseSelect');
            if (courseSelect) {
                courseSelect.addEventListener('change', function() {
                    if (this.value) {
                        // Submit the form to load sections
                        document.getElementById('courseForm').submit();
                    }
                });
            }
        });
    </script>
</body>
</html>