<?php
session_start();
include '../connection.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit;
}

// --------- Handle fetch user info via GET (student/teacher) --------------
$user_info = null;
$user_error = null;
$assign_type = $_GET['assign_type'] ?? '';
$search_id = trim($_GET['search_id'] ?? '');

if ($assign_type && $search_id) {
    if ($assign_type === 'student') {
        $stmt = $conn->prepare("SELECT student_id AS id, name, department FROM students WHERE student_id = ?");
    } elseif ($assign_type === 'teacher') {
        $stmt = $conn->prepare("SELECT teacher_id AS id, name, department FROM teachers WHERE teacher_id = ?");
    }

    if ($stmt) {
        $stmt->bind_param("s", $search_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows) {
            $user_info = $result->fetch_assoc();
        } else {
            $user_error = ucfirst($assign_type) . " with ID '{$search_id}' not found.";
        }
    }
}
// ---------------- END FETCH USER INFO -----------------------

// --------- Handle form submission to assign course ---------------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['assign_student'])) {
        $student_id = $_POST['student_id'];
        $course_code = $_POST['course_code'];
        $section_name = $_POST['section_name'];

        // Get the new course's schedule
        $new_schedule_stmt = $conn->prepare("
            SELECT class_day, start_time, end_time 
            FROM section_schedule 
            WHERE course_code = ? AND section_name = ?
        ");
        $new_schedule_stmt->bind_param("ss", $course_code, $section_name);
        $new_schedule_stmt->execute();
        $new_schedule = $new_schedule_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // Get student's current schedule
        $current_schedule_stmt = $conn->prepare("
            SELECT ss.class_day, ss.start_time, ss.end_time, c.course_code, c.course_name
            FROM student_courses sc
            JOIN section_schedule ss ON sc.course_code = ss.course_code AND sc.section_name = ss.section_name
            JOIN courses c ON sc.course_code = c.course_code
            WHERE sc.student_id = ?
        ");
        $current_schedule_stmt->bind_param("s", $student_id);
        $current_schedule_stmt->execute();
        $current_schedule = $current_schedule_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // Check for time conflicts
        $conflicts = [];
        foreach ($new_schedule as $new_class) {
            foreach ($current_schedule as $existing_class) {
                if ($new_class['class_day'] == $existing_class['class_day']) {
                    $new_start = strtotime($new_class['start_time']);
                    $new_end = strtotime($new_class['end_time']);
                    $existing_start = strtotime($existing_class['start_time']);
                    $existing_end = strtotime($existing_class['end_time']);

                    if (($new_start >= $existing_start && $new_start < $existing_end) ||
                        ($new_end > $existing_start && $new_end <= $existing_end) ||
                        ($new_start <= $existing_start && $new_end >= $existing_end)) {
                        $conflicts[] = [
                            'day' => $new_class['class_day'],
                            'new_time' => date("g:i A", $new_start) . " - " . date("g:i A", $new_end),
                            'existing_course' => $existing_class['course_code'] . " (" . $existing_class['course_name'] . ")",
                            'existing_time' => date("g:i A", $existing_start) . " - " . date("g:i A", $existing_end)
                        ];
                    }
                }
            }
        }

        if (!empty($conflicts)) {
            $_SESSION['conflicts'] = $conflicts;
            $_SESSION['pending_assignment'] = [
                'student_id' => $student_id,
                'course_code' => $course_code,
                'section_name' => $section_name
            ];
            header("Location: " . $_SERVER['PHP_SELF'] . "?assign_type=student&search_id=" . urlencode($student_id));
            exit();
        }

        // No conflicts - proceed with assignment
        $check = $conn->prepare("SELECT * FROM student_courses WHERE student_id = ? AND course_code = ? AND section_name = ?");
        $check->bind_param("sss", $student_id, $course_code, $section_name);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows == 0) {
            // Start transaction
            $conn->begin_transaction();
            
            try {
                // Assign student to course
                $stmt = $conn->prepare("INSERT INTO student_courses (student_id, course_code, section_name) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $student_id, $course_code, $section_name);
                $stmt->execute();
                
                // Update section counts
                $update = $conn->prepare("UPDATE sections SET 
                                        total_student_assign = total_student_assign + 1,
                                        seat_left = seat_left - 1
                                        WHERE course_code = ? AND section_name = ?");
                $update->bind_param("ss", $course_code, $section_name);
                $update->execute();
                
                // Commit transaction
                $conn->commit();
                $_SESSION['message'] = "Course assigned to student successfully!";
            } catch (Exception $e) {
                // Rollback on error
                $conn->rollback();
                $_SESSION['error'] = "Error assigning course to student: " . $e->getMessage();
            }
        } else {
            $_SESSION['error'] = "This student is already assigned to this course section!";
        }
    }

    if (isset($_POST['assign_teacher'])) {
        $teacher_id = $_POST['teacher_id'];
        $course_code = $_POST['course_code'];
        $section_name = $_POST['section_name'];

        // Get the new course's schedule
        $new_schedule_stmt = $conn->prepare("
            SELECT class_day, start_time, end_time 
            FROM section_schedule 
            WHERE course_code = ? AND section_name = ?
        ");
        $new_schedule_stmt->bind_param("ss", $course_code, $section_name);
        $new_schedule_stmt->execute();
        $new_schedule = $new_schedule_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // Get teacher's current schedule
        $current_schedule_stmt = $conn->prepare("
            SELECT ss.class_day, ss.start_time, ss.end_time, c.course_code, c.course_name
            FROM teacher_courses tc
            JOIN section_schedule ss ON tc.course_code = ss.course_code AND tc.section_name = ss.section_name
            JOIN courses c ON tc.course_code = c.course_code
            WHERE tc.teacher_id = ?
        ");
        $current_schedule_stmt->bind_param("s", $teacher_id);
        $current_schedule_stmt->execute();
        $current_schedule = $current_schedule_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // Check for time conflicts
        $conflicts = [];
        foreach ($new_schedule as $new_class) {
            foreach ($current_schedule as $existing_class) {
                if ($new_class['class_day'] == $existing_class['class_day']) {
                    $new_start = strtotime($new_class['start_time']);
                    $new_end = strtotime($new_class['end_time']);
                    $existing_start = strtotime($existing_class['start_time']);
                    $existing_end = strtotime($existing_class['end_time']);

                    if (($new_start >= $existing_start && $new_start < $existing_end) ||
                        ($new_end > $existing_start && $new_end <= $existing_end) ||
                        ($new_start <= $existing_start && $new_end >= $existing_end)) {
                        $conflicts[] = [
                            'day' => $new_class['class_day'],
                            'new_time' => date("g:i A", $new_start) . " - " . date("g:i A", $new_end),
                            'existing_course' => $existing_class['course_code'] . " (" . $existing_class['course_name'] . ")",
                            'existing_time' => date("g:i A", $existing_start) . " - " . date("g:i A", $existing_end)
                        ];
                    }
                }
            }
        }

        if (!empty($conflicts)) {
            $_SESSION['teacher_conflicts'] = $conflicts;
            $_SESSION['pending_teacher_assignment'] = [
                'teacher_id' => $teacher_id,
                'course_code' => $course_code,
                'section_name' => $section_name
            ];
            header("Location: " . $_SERVER['PHP_SELF'] . "?assign_type=teacher&search_id=" . urlencode($teacher_id));
            exit();
        }

        // Check if this particular section already has a teacher assigned
        $check_existing = $conn->prepare("SELECT * FROM teacher_courses WHERE course_code = ? AND section_name = ?");
        $check_existing->bind_param("ss", $course_code, $section_name);
        $check_existing->execute();
        $result = $check_existing->get_result();

        if ($result->num_rows > 0) {
            $_SESSION['error'] = "A teacher is already assigned to this section.";
        } else {
            // Start transaction
            $conn->begin_transaction();
            
            try {
                // Insert teacher assignment to this section
                $insert = $conn->prepare("INSERT INTO teacher_courses (teacher_id, course_code, section_name) VALUES (?, ?, ?)");
                $insert->bind_param("sss", $teacher_id, $course_code, $section_name);

                // Get teacher name for updating sections table
                $teacher_name_stmt = $conn->prepare("SELECT name FROM teachers WHERE teacher_id = ?");
                $teacher_name_stmt->bind_param("s", $teacher_id);
                $teacher_name_stmt->execute();
                $teacher_result = $teacher_name_stmt->get_result();
                $teacher_row = $teacher_result->fetch_assoc();
                $teacher_name = $teacher_row['name'] ?? '';

                // Update section with teacher info
                $update_section = $conn->prepare("UPDATE sections SET teacher_assigned = 'Yes', assigned_teacher_id = ?, assigned_teacher_name = ? WHERE course_code = ? AND section_name = ?");
                $update_section->bind_param("ssss", $teacher_id, $teacher_name, $course_code, $section_name);

                if ($insert->execute() && $update_section->execute()) {
                    $conn->commit();
                    $_SESSION['message'] = "Teacher assigned to section '$section_name'.";
                } else {
                    $conn->rollback();
                    $_SESSION['error'] = "Failed to assign teacher.";
                }
            } catch (Exception $e) {
                $conn->rollback();
                $_SESSION['error'] = "Error assigning teacher: " . $e->getMessage();
            }
        }
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Handle confirmation of conflicting assignment (student)
if (isset($_POST['confirm_assign_with_conflicts'])) {
    $student_id = $_POST['student_id'];
    $course_code = $_POST['course_code'];
    $section_name = $_POST['section_name'];

    // Start transaction
    $conn->begin_transaction();
    
    try {
        $stmt = $conn->prepare("INSERT INTO student_courses (student_id, course_code, section_name) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $student_id, $course_code, $section_name);
        $stmt->execute();
        
        // Update section counts
        $update = $conn->prepare("UPDATE sections SET 
                                total_student_assign = total_student_assign + 1,
                                seat_left = seat_left - 1
                                WHERE course_code = ? AND section_name = ?");
        $update->bind_param("ss", $course_code, $section_name);
        $update->execute();
        
        // Commit transaction
        $conn->commit();
        $_SESSION['message'] = "Course assigned to student despite time conflicts!";
    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        $_SESSION['error'] = "Error assigning course to student: " . $e->getMessage();
    }
    
    unset($_SESSION['conflicts'], $_SESSION['pending_assignment']);
    header("Location: " . $_SERVER['PHP_SELF'] . "?assign_type=student&search_id=" . urlencode($student_id));
    exit();
}

// Handle confirmation of conflicting assignment (teacher)
if (isset($_POST['confirm_teacher_assign_with_conflicts'])) {
    $teacher_id = $_POST['teacher_id'];
    $course_code = $_POST['course_code'];
    $section_name = $_POST['section_name'];

    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Insert teacher assignment to this section
        $insert = $conn->prepare("INSERT INTO teacher_courses (teacher_id, course_code, section_name) VALUES (?, ?, ?)");
        $insert->bind_param("sss", $teacher_id, $course_code, $section_name);

        // Get teacher name for updating sections table
        $teacher_name_stmt = $conn->prepare("SELECT name FROM teachers WHERE teacher_id = ?");
        $teacher_name_stmt->bind_param("s", $teacher_id);
        $teacher_name_stmt->execute();
        $teacher_result = $teacher_name_stmt->get_result();
        $teacher_row = $teacher_result->fetch_assoc();
        $teacher_name = $teacher_row['name'] ?? '';

        // Update section with teacher info
        $update_section = $conn->prepare("UPDATE sections SET teacher_assigned = 'Yes', assigned_teacher_id = ?, assigned_teacher_name = ? WHERE course_code = ? AND section_name = ?");
        $update_section->bind_param("ssss", $teacher_id, $teacher_name, $course_code, $section_name);

        if ($insert->execute() && $update_section->execute()) {
            $conn->commit();
            $_SESSION['message'] = "Teacher assigned to section '$section_name' despite time conflicts!";
        } else {
            $conn->rollback();
            $_SESSION['error'] = "Failed to assign teacher.";
        }
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Error assigning teacher: " . $e->getMessage();
    }
    
    unset($_SESSION['teacher_conflicts'], $_SESSION['pending_teacher_assignment']);
    header("Location: " . $_SERVER['PHP_SELF'] . "?assign_type=teacher&search_id=" . urlencode($teacher_id));
    exit();
}

// ---------------- END form handling ----------------

// Fetch courses and sections for display and dropdowns
$all_sections = $conn->query("
    SELECT s.course_code, s.section_name, s.total_seats, s.total_student_assign, s.seat_left,
           s.assigned_teacher_id
    FROM sections s
");
$sections_by_course = [];
while ($section = $all_sections->fetch_assoc()) {
    $sections_by_course[$section['course_code']][] = [
        'name' => $section['section_name'],
        'seats' => $section['total_seats'],
        'used' => $section['total_student_assign'],
        'left' => $section['seat_left'],
        'teacher_assigned' => !empty($section['assigned_teacher_id'])
    ];
}

$message = $_SESSION['message'] ?? '';
$error = $_SESSION['error'] ?? '';
$conflicts = $_SESSION['conflicts'] ?? [];
$teacher_conflicts = $_SESSION['teacher_conflicts'] ?? [];
$pending_assignment = $_SESSION['pending_assignment'] ?? null;
$pending_teacher_assignment = $_SESSION['pending_teacher_assignment'] ?? null;
unset($_SESSION['message'], $_SESSION['error'], $_SESSION['conflicts'], $_SESSION['teacher_conflicts'], $_SESSION['pending_assignment'], $_SESSION['pending_teacher_assignment']);
?>

<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Course Assignment - Admin Panel</title>

    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font: Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>

    <!-- Tailwind Config -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Poppins', 'sans-serif'],
                    },
                    colors: {
                        primary: '#8B5CF6',
                        primaryLight: '#EDE9FE',
                        primaryDark: '#7C3AED',
                        amber: '#F59E0B',
                        amberLight: '#FEF3C7',
                        emerald: '#10B981',
                        emeraldLight: '#D1FAE5',
                        rose: '#F43F5E',
                        roseLight: '#FFE4E6',
                        slate: '#475569',
                        slateLight: '#F8FAFC'
                    },
                    animation: {
                        fadeInUp: 'fadeInUp .6s ease-out',
                        slideIn: 'slideIn 0.3s ease-out',
                    },
                    keyframes: {
                        fadeInUp: {
                            '0%': { opacity: '0', transform: 'translateY(20px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' },
                        },
                        slideIn: {
                            '0%': { opacity: '0', transform: 'translateX(-10px)' },
                            '100%': { opacity: '1', transform: 'translateX(0)' },
                        }
                    }
                }
            }
        }
    </script>
    <style>
        .input-focus:focus {
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.3);
            border-color: #8B5CF6;
        }
        
        /* Sidebar Animation */
        .sidebar {
            transform: translateX(-100%);
            transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 50;
        }
        .sidebar.open {
            transform: translateX(0);
        }
        
        /* Main Content Animation */
        .main-content {
            transition: margin-left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            margin-left: 0;
        }
        .main-content.sidebar-open {
            margin-left: 16rem;
        }
        
        /* Overlay for mobile */
        .sidebar-overlay {
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            z-index: 40;
        }
        .sidebar-overlay.open {
            opacity: 1;
            visibility: visible;
        }
        
        /* Desktop: Sidebar always hidden by default */
        @media (min-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .main-content {
                margin-left: 0;
            }
            .sidebar.open {
                transform: translateX(0);
            }
            .main-content.sidebar-open {
                margin-left: 16rem;
            }
        }

        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }
        .modal-content {
            background: white;
            border-radius: 1rem;
            padding: 2rem;
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            transform: scale(0.9);
            transition: transform 0.3s ease;
        }
        .modal-overlay.active .modal-content {
            transform: scale(1);
        }
    </style>
</head>
<body class="bg-gradient-to-br from-slate-50 to-slate-100 min-h-screen font-sans">

    <!-- Mobile Overlay -->
    <div id="sidebarOverlay" class="sidebar-overlay fixed inset-0 bg-black bg-opacity-50 lg:hidden"></div>

    <!-- Sidebar -->
    <?php include '../Sidebar/admin_sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content min-h-screen p-6">
        <!-- Header -->
        <div class="flex items-center gap-4 mb-6">
            <button id="sidebarToggle" class="p-3 rounded-lg bg-white shadow-md hover:bg-slate-100 transition-all">
                <i class="fas fa-bars text-slate-700 text-lg"></i>
            </button>
            <div>
                <h1 class="text-2xl lg:text-3xl font-bold text-slate-800">Course Assignment</h1>
                <p class="text-slate-600 mt-1">Assign courses to students and teachers efficiently</p>
            </div>
        </div>

        <!-- Alerts -->
        <?php if (!empty($message)): ?>
            <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-start animate-slideIn">
                <i class="fas fa-check-circle mt-0.5 mr-3 text-emerald-600"></i>
                <span><?= htmlspecialchars($message) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-start animate-slideIn">
                <i class="fas fa-exclamation-triangle mt-0.5 mr-3 text-rose-600"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <!-- Assignment Type Selection -->
        <div class="max-w-4xl mx-auto mb-8">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8 text-center">
                <h2 class="text-xl font-bold text-slate-800 mb-6">Choose Assignment Type</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <button onclick="showAssignForm('student')" 
                            class="p-6 bg-gradient-to-r from-green-400 to-green-600 text-black rounded-xl shadow-md hover:shadow-lg transform hover:-translate-y-1 transition-all duration-300 flex flex-col items-center gap-3">
                        <i class="fas fa-user-graduate text-2xl"></i>
                        <span class="font-semibold text-lg">Assign to Student</span>
                        <p class="text-emerald-100 text-sm">Assign courses to individual students</p>
                    </button>
                    <button onclick="showAssignForm('teacher')" 
                            class="p-6 bg-gradient-to-r from-blue-400 to-blue-600 text-black rounded-xl shadow-md hover:shadow-lg transform hover:-translate-y-1 transition-all duration-300 flex flex-col items-center gap-3">
                        <i class="fas fa-chalkboard-teacher text-2xl"></i>
                        <span class="font-semibold text-lg">Assign to Teacher</span>
                        <p class="text-black-100 text-sm">Assign course sections to teachers</p>
                    </button>
                </div>
            </div>
        </div>

        <?php if ($assign_type): ?>
        <!-- Assignment Form -->
        <div class="max-w-2xl mx-auto">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8">
                <h2 class="text-xl font-bold text-slate-800 mb-6 flex items-center gap-3">
                    <i class="fas <?= $assign_type === 'student' ? 'fa-user-graduate' : 'fa-chalkboard-teacher' ?> text-violet-600"></i>
                    Assign Course to <?= ucfirst($assign_type) ?>
                </h2>

                <!-- Search Form -->
                <form method="get" action="" class="mb-6">
                    <input type="hidden" name="assign_type" value="<?= htmlspecialchars($assign_type) ?>">
                    <div class="flex gap-3">
                        <input type="text" name="search_id" 
                               placeholder="Enter <?= ucfirst($assign_type) ?> ID" 
                               value="<?= htmlspecialchars($search_id) ?>" 
                               required
                               class="flex-1 px-4 py-3 border border-slate-300 rounded-xl focus:outline-none input-focus transition">
                        <button type="submit" 
                                class="px-6 py-3 bg-violet-500 hover:bg-violet-600 text-white font-semibold rounded-xl transition-all duration-300 flex items-center gap-2">
                            <i class="fas fa-search"></i>
                            <span>Search</span>
                        </button>
                    </div>
                </form>

                <?php if ($user_info): ?>
                    <!-- User Info Card -->
                    <div class="bg-slate-50 rounded-xl p-6 border border-slate-200 mb-6">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-violet-100 rounded-full flex items-center justify-center overflow-hidden">
    <img 
        src="../photo_fetch.php?id=<?= urlencode($user_info['id']) ?>&type=<?= $assign_type ?>&t=<?= time() ?>" 
        alt="<?= htmlspecialchars($user_info['name']) ?>" 
        class="w-full h-full object-cover"
        onerror="this.onerror=null; this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDgiIGhlaWdodD0iNDgiIHZpZXdCb3g9IjAgMCA0OCA0OCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3Qgd2lkdGg9IjQ4IiBoZWlnaHQ9IjQ4IiByeD0iMjQiIGZpbGw9IiNFRDlFRkYiLz4KPHBhdGggZD0iTTI0IDI2QzI3LjMxMzcgMjYgMzAgMjMuMzEzNyAzMCAyMEMzMCAxNi42ODYzIDI3LjMxMzcgMTQgMjQgMTRDMTYuNjg2MyAxNCAxNCAxNi42ODYzIDE0IDIwQzE0IDIzLjMxMzcgMTYuNjg2MyAyNiAyMCAyNkMyMy4zMTM3IDI2IDI2IDIzLjMxMzcgMjYgMjBDMjYgMTYuNjg2MyAyMy4zMTM3IDE0IDIwIDE0QzE2LjY4NjMgMTQgMTQgMTYuNjg2MyAxNCAyMEMxNCAyMy4zMTM3IDE2LjY4NjMgMjYgMjAgMjZDMjMuMzEzNyAyNiAyNiAyMy4zMTM3IDI2IDIwQzI2IDE2LjY4NjMgMjMuMzEzNyAxNCAyMCAxNCIgZmlsbD0iIzhCNUM2RiIvPgo8L3N2Zz4K'"
    >
</div>
                            <div>
                                <h3 class="font-semibold text-slate-800"><?= htmlspecialchars($user_info['name']) ?></h3>
                                <p class="text-slate-600 text-sm">ID: <?= htmlspecialchars($user_info['id']) ?></p>
                                <p class="text-slate-600 text-sm">Department: <?= htmlspecialchars($user_info['department']) ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Assignment Form -->
                    <form method="post" onsubmit="return validateForm()">
                        <input type="hidden" name="<?= $assign_type === 'student' ? 'student_id' : 'teacher_id' ?>" 
                               value="<?= htmlspecialchars($user_info['id']) ?>">

                        <div class="grid grid-cols-1 gap-6">
                            <!-- Course Selection -->
                            <div>
                                <label class="block text-sm font-semibold text-slate-800 mb-3 flex items-center gap-2">
                                    <i class="fas fa-book text-violet-600"></i>
                                    Select Course
                                </label>
                                <select name="course_code" id="course_code" onchange="loadSections()" required
                                        class="w-full px-4 py-3.5 border border-slate-300 rounded-xl focus:outline-none input-focus transition">
                                    <option value="">Select Course</option>
                                    <?php
                                    $courses = $conn->query("SELECT course_code, course_name FROM courses ORDER BY course_name");
                                    while ($course = $courses->fetch_assoc()) {
                                        $text = htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']);
                                        echo '<option value="' . htmlspecialchars($course['course_code']) . '">' . $text . '</option>';
                                    }
                                    ?>
                                </select>
                            </div>

                            <!-- Section Selection -->
                            <div>
                                <label class="block text-sm font-semibold text-slate-800 mb-3 flex items-center gap-2">
                                    <i class="fas fa-layer-group text-violet-600"></i>
                                    Select Section
                                </label>
                                <select name="section_name" id="section_name" required
                                        class="w-full px-4 py-3.5 border border-slate-300 rounded-xl focus:outline-none input-focus transition">
                                    <option value="">Select Section</option>
                                </select>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="mt-8 text-center">
                            <button type="submit" 
                                    name="<?= $assign_type === 'student' ? 'assign_student' : 'assign_teacher' ?>"
                                    class="px-10 py-4 bg-violet-500 hover:bg-violet-600 text-white font-semibold rounded-xl shadow-md hover:shadow-lg transform hover:-translate-y-0.5 transition-all duration-300 flex items-center gap-3 mx-auto">
                                <i class="fas fa-check-circle"></i> 
                                <span>Assign to <?= ucfirst($assign_type) ?></span>
                            </button>
                        </div>
                    </form>
                <?php elseif ($user_error): ?>
                    <!-- Error Message -->
                    <div class="bg-rose-50 border border-rose-200 rounded-xl p-4 text-rose-800 text-center">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <?= htmlspecialchars($user_error) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </main>

    <!-- Conflict Modals -->
    <?php if (!empty($conflicts) && $pending_assignment): ?>
    <div id="conflictModal" class="modal-overlay active">
        <div class="modal-content">
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-rose-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-exclamation-triangle text-rose-600 text-2xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-slate-800">Time Conflict Warning!</h2>
                <p class="text-slate-600 mt-2">The course you're trying to assign has schedule conflicts</p>
            </div>

            <div class="space-y-4 mb-6">
                <?php foreach ($conflicts as $conflict): ?>
                <div class="bg-rose-50 border border-rose-200 rounded-lg p-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div>
                            <p class="font-semibold text-rose-800">Day:</p>
                            <p class="text-slate-700"><?= htmlspecialchars($conflict['day']) ?></p>
                        </div>
                        <div>
                            <p class="font-semibold text-rose-800">New Course:</p>
                            <p class="text-slate-700"><?= htmlspecialchars($conflict['new_time']) ?></p>
                        </div>
                        <div>
                            <p class="font-semibold text-rose-800">Conflicts With:</p>
                            <p class="text-slate-700"><?= htmlspecialchars($conflict['existing_course']) ?></p>
                        </div>
                        <div>
                            <p class="font-semibold text-rose-800">Existing Time:</p>
                            <p class="text-slate-700"><?= htmlspecialchars($conflict['existing_time']) ?></p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <form method="post" class="flex gap-3">
                <input type="hidden" name="student_id" value="<?= htmlspecialchars($pending_assignment['student_id']) ?>">
                <input type="hidden" name="course_code" value="<?= htmlspecialchars($pending_assignment['course_code']) ?>">
                <input type="hidden" name="section_name" value="<?= htmlspecialchars($pending_assignment['section_name']) ?>">
                
                <button type="submit" name="confirm_assign_with_conflicts" 
                        class="flex-1 px-6 py-3 bg-purple-500 hover:bg-purple-600 text-white font-semibold rounded-xl transition-all duration-300 flex items-center justify-center gap-2">
                    <i class="fas fa-check"></i>
                    <span>Assign Anyway</span>
                </button>
                <button type="button" onclick="closeModal('conflictModal')" 
                        class="flex-1 px-6 py-3 bg-red-500 hover:bg-red-600 text-white font-semibold rounded-xl transition-all duration-300 flex items-center justify-center gap-2">
                    <i class="fas fa-times"></i>
                    <span>Cancel</span>
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($teacher_conflicts) && $pending_teacher_assignment): ?>
    <div id="teacherConflictModal" class="modal-overlay active">
        <div class="modal-content">
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-amber-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-exclamation-triangle text-amber-600 text-2xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-slate-800">Teacher Schedule Conflict!</h2>
                <p class="text-slate-600 mt-2">The course conflicts with teacher's existing schedule</p>
            </div>

            <div class="space-y-4 mb-6">
                <?php foreach ($teacher_conflicts as $conflict): ?>
                <div class="bg-amber-50 border border-amber-200 rounded-lg p-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div>
                            <p class="font-semibold text-amber-800">Day:</p>
                            <p class="text-slate-700"><?= htmlspecialchars($conflict['day']) ?></p>
                        </div>
                        <div>
                            <p class="font-semibold text-amber-800">New Course:</p>
                            <p class="text-slate-700"><?= htmlspecialchars($conflict['new_time']) ?></p>
                        </div>
                        <div>
                            <p class="font-semibold text-amber-800">Conflicts With:</p>
                            <p class="text-slate-700"><?= htmlspecialchars($conflict['existing_course']) ?></p>
                        </div>
                        <div>
                            <p class="font-semibold text-amber-800">Existing Time:</p>
                            <p class="text-slate-700"><?= htmlspecialchars($conflict['existing_time']) ?></p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <form method="post" class="flex gap-3">
                <input type="hidden" name="teacher_id" value="<?= htmlspecialchars($pending_teacher_assignment['teacher_id']) ?>">
                <input type="hidden" name="course_code" value="<?= htmlspecialchars($pending_teacher_assignment['course_code']) ?>">
                <input type="hidden" name="section_name" value="<?= htmlspecialchars($pending_teacher_assignment['section_name']) ?>">
                
                <button type="submit" name="confirm_teacher_assign_with_conflicts" 
                        class="flex-1 px-6 py-3 bg-amber-500 hover:bg-amber-600 text-white font-semibold rounded-xl transition-all duration-300 flex items-center justify-center gap-2">
                    <i class="fas fa-check"></i>
                    <span>Assign Anyway</span>
                </button>
                <button type="button" onclick="closeModal('teacherConflictModal')" 
                        class="flex-1 px-6 py-3 bg-slate-500 hover:bg-slate-600 text-white font-semibold rounded-xl transition-all duration-300 flex items-center justify-center gap-2">
                    <i class="fas fa-times"></i>
                    <span>Cancel</span>
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script>
        var sectionsByCourse = <?php echo json_encode($sections_by_course); ?>;

        function showAssignForm(type) {
            const baseUrl = "<?php echo $_SERVER['PHP_SELF']; ?>";
            const url = new URL(baseUrl, window.location.origin);
            url.searchParams.set('assign_type', type);
            window.location.href = url;
        }

        function loadSections() {
            const courseCode = document.getElementById('course_code').value;
            const sectionSelect = document.getElementById('section_name');
            sectionSelect.innerHTML = '<option value="">Select Section</option>';

            if (courseCode && sectionsByCourse[courseCode]) {
                const assignType = "<?php echo $assign_type; ?>";

                sectionsByCourse[courseCode].forEach(function(section) {
                    const option = document.createElement('option');
                    option.value = section.name;

                    if (assignType === 'teacher') {
                        option.textContent = section.name + ' - ' + (section.teacher_assigned ? '❌ Teacher Assigned' : '✅ Available');
                        if (section.teacher_assigned) {
                            option.disabled = true;
                        }
                    } else {
                        const status = section.left > 0 ? `✅ ${section.left}/${section.seats} seats` : '❌ Full';
                        option.textContent = `${section.name} - ${status}`;
                        if (section.left <= 0) {
                            option.disabled = true;
                        }
                    }

                    option.dataset.used = section.used;
                    option.dataset.total = section.seats;
                    option.dataset.left = section.left;
                    option.dataset.teacherAssigned = section.teacher_assigned ? "1" : "0";
                    sectionSelect.appendChild(option);
                });
            }
        }

        function validateForm() {
            const courseSelect = document.getElementById('course_code');
            const sectionSelect = document.getElementById('section_name');

            if (!courseSelect.value || !sectionSelect.value) {
                showAlert('Please select both Course and Section.', 'error');
                return false;
            }

            const selectedOption = sectionSelect.options[sectionSelect.selectedIndex];
            const seatsLeft = parseInt(selectedOption.dataset.left);
            const isTeacherAssigned = selectedOption.dataset.teacherAssigned === "1";

            const assignType = "<?php echo $assign_type; ?>";

            if (assignType === "student") {
                if (seatsLeft <= 0) {
                    showAlert("This section is full. Cannot assign student.", 'error');
                    return false;
                }
            }

            if (assignType === "teacher") {
                if (isTeacherAssigned) {
                    showAlert("A teacher is already assigned to this section.", 'error');
                    return false;
                }
            }

            return true;
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        function showAlert(message, type) {
            // Remove existing alerts
            const existingAlerts = document.querySelectorAll('.custom-alert');
            existingAlerts.forEach(alert => alert.remove());

            const alertDiv = document.createElement('div');
            alertDiv.className = `custom-alert fixed top-4 right-4 p-4 rounded-xl shadow-lg z-50 animate-slideIn ${
                type === 'error' ? 'bg-rose-50 border border-rose-200 text-rose-800' : 'bg-emerald-50 border border-emerald-200 text-emerald-800'
            }`;
            alertDiv.innerHTML = `
                <div class="flex items-center gap-3">
                    <i class="fas ${type === 'error' ? 'fa-exclamation-triangle' : 'fa-check-circle'}"></i>
                    <span>${message}</span>
                </div>
            `;

            document.body.appendChild(alertDiv);

            setTimeout(() => {
                alertDiv.remove();
            }, 5000);
        }

        // Sidebar toggle functionality
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        function toggleSidebar() {
            const isOpen = sidebar.classList.contains('open');
            
            if (isOpen) {
                sidebar.classList.remove('open');
                mainContent.classList.remove('sidebar-open');
                sidebarOverlay.classList.remove('open');
            } else {
                sidebar.classList.add('open');
                mainContent.classList.add('sidebar-open');
                sidebarOverlay.classList.add('open');
            }
        }

        sidebarToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            toggleSidebar();
        });

        sidebarOverlay.addEventListener('click', function() {
            toggleSidebar();
        });

        document.addEventListener('DOMContentLoaded', function() {
            const sidebarLinks = document.querySelectorAll('#sidebar a');
            sidebarLinks.forEach(link => {
                link.addEventListener('click', function() {
                    if (window.innerWidth < 1024) {
                        toggleSidebar();
                    }
                });
            });
        });

        document.addEventListener('click', function(e) {
            if (window.innerWidth < 1024 && 
                sidebar.classList.contains('open') &&
                !sidebar.contains(e.target) && 
                e.target !== sidebarToggle &&
                !sidebarToggle.contains(e.target)) {
                toggleSidebar();
            }
        });

        window.addEventListener('resize', function() {
            if (window.innerWidth >= 1024) {
                sidebarOverlay.classList.remove('open');
            } else {
                if (sidebar.classList.contains('open')) {
                    sidebarOverlay.classList.add('open');
                }
            }
        });
    </script>
</body>
</html>