<?php
session_start();
include '../connection.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$error = '';
$success = '';

// Handle adding new section
if (isset($_GET['add_section'])) {
    $course_code = $_GET['add_section'];
    $search = $_GET['search'] ?? '';
    
    try {
        $conn->begin_transaction();
        
        // Get the next section number for DE sections
        $stmt = $conn->prepare("SELECT MAX(CAST(SUBSTRING(section_name, 3) AS UNSIGNED)) as max_num 
                               FROM sections 
                               WHERE course_code = ? AND section_name LIKE 'DE%'");
        $stmt->bind_param("s", $course_code);
        $stmt->execute();
        $result = $stmt->get_result();
        $max_num = $result->fetch_assoc()['max_num'] ?? 0;
        $new_section_num = $max_num + 1;
        $new_section_name = "DE" . $new_section_num;
        
        // Insert new section with default values and initialize seat counts
        $total_seats = 40;
        $total_student_assign = 0;
        $seat_left = $total_seats;
        $stmt = $conn->prepare("INSERT INTO sections 
                              (course_code, section_name, total_seats, assigned_teacher_id, total_student_assign, seat_left) 
                              VALUES (?, ?, ?, NULL, ?, ?)");
        $stmt->bind_param("ssiii", $course_code, $new_section_name, $total_seats, $total_student_assign, $seat_left);
        $stmt->execute();
        
        // Add default schedule (Sunday and Wednesday 8:00-10:00)
        $default_days = ['Sunday', 'Wednesday'];
        $start_time = '08:00:00';
        $end_time = '10:00:00';
        
        foreach ($default_days as $day) {
            $stmt = $conn->prepare("INSERT INTO section_schedule 
                                  (course_code, section_name, class_day, start_time, end_time) 
                                  VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $course_code, $new_section_name, $day, $start_time, $end_time);
            $stmt->execute();
        }
        
        $conn->commit();
        $_SESSION['success'] = "New section $new_section_name added successfully with default schedule (Sunday & Wednesday 8:00-10:00)!";
        header("Location: edit_course.php?search=" . urlencode($search));
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Error adding section: " . $e->getMessage();
        header("Location: edit_course.php?search=" . urlencode($search));
        exit();
    }
}

// Handle section deletion
if (isset($_GET['delete_section'])) {
    $section_id = $_GET['delete_section'];
    $search = $_GET['search'] ?? '';
    
    try {
        $conn->begin_transaction();
        
        // First delete from dependent tables
        $stmt = $conn->prepare("DELETE FROM teacher_courses WHERE course_code = (SELECT course_code FROM sections WHERE id = ?) AND section_name = (SELECT section_name FROM sections WHERE id = ?)");
        $stmt->bind_param("ii", $section_id, $section_id);
        $stmt->execute();
        
        $stmt = $conn->prepare("DELETE FROM student_courses WHERE course_code = (SELECT course_code FROM sections WHERE id = ?) AND section_name = (SELECT section_name FROM sections WHERE id = ?)");
        $stmt->bind_param("ii", $section_id, $section_id);
        $stmt->execute();
        
        // Then delete the section itself
        $stmt = $conn->prepare("DELETE FROM sections WHERE id = ?");
        $stmt->bind_param("i", $section_id);
        $stmt->execute();
        
        $conn->commit();
        $_SESSION['success'] = "Section deleted successfully!";
        header("Location: edit_course.php?search=" . urlencode($search));
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Error deleting section: " . $e->getMessage();
        header("Location: edit_course.php?search=" . urlencode($search));
        exit();
    }
}

// Handle course deletion
if (isset($_GET['delete_course'])) {
    $course_code = $_GET['delete_course'];
    
    try {
        $conn->begin_transaction();
        
        // Delete from all related tables (order matters due to foreign key constraints)
        $tables = [
            'teacher_courses',
            'student_courses',
            'sections',
            'courses'
        ];
        
        foreach ($tables as $table) {
            $stmt = $conn->prepare("DELETE FROM $table WHERE course_code = ?");
            $stmt->bind_param("s", $course_code);
            $stmt->execute();
        }
        
        $conn->commit();
        $_SESSION['success'] = "Course and all related data deleted successfully!";
        header("Location: edit_course.php");
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Error deleting course: " . $e->getMessage();
        header("Location: edit_course.php");
        exit();
    }
}

// Handle section editing (fetch data for modal)
$section_to_edit = null;
if (isset($_GET['edit_section'])) {
    $section_id = $_GET['edit_section'];
    $stmt = $conn->prepare("SELECT * FROM sections WHERE id = ?");
    $stmt->bind_param("i", $section_id);
    $stmt->execute();
    $section_to_edit = $stmt->get_result()->fetch_assoc();
}

// Handle section update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_section'])) {
    $section_id = $_POST['section_id'];
    $section_name = trim($_POST['section_name']);
    $total_seats = intval($_POST['total_seats']);
    $teacher_id = $_POST['teacher_id'] ?: null;
    $search = $_POST['search'] ?? '';
    
    try {
        $conn->begin_transaction();
        
        // Get course code and section name
        $stmt = $conn->prepare("SELECT course_code, section_name, assigned_teacher_id FROM sections WHERE id = ?");
        $stmt->bind_param("i", $section_id);
        $stmt->execute();
        $section_info = $stmt->get_result()->fetch_assoc();
        $course_code = $section_info['course_code'];
        $current_section_name = $section_info['section_name'];
        $current_teacher_id = $section_info['assigned_teacher_id'];

        // Get teacher name if teacher is assigned and set teacher_assigned status
        $teacher_name = null;
        $teacher_assigned = 'No';
        
        if (!empty($teacher_id)) {
            $teacher_stmt = $conn->prepare("SELECT name FROM teachers WHERE teacher_id = ?");
            $teacher_stmt->bind_param("s", $teacher_id);
            $teacher_stmt->execute();
            $teacher_result = $teacher_stmt->get_result();
            if ($teacher_result->num_rows > 0) {
                $teacher_name = $teacher_result->fetch_assoc()['name'];
                $teacher_assigned = 'Yes';
            }
        }

        // Update section with teacher info
        $stmt = $conn->prepare("UPDATE sections SET section_name = ?, total_seats = ?, assigned_teacher_id = ?, teacher_assigned = ?, assigned_teacher_name = ? WHERE id = ?");
        $stmt->bind_param("sisssi", $section_name, $total_seats, $teacher_id, $teacher_assigned, $teacher_name, $section_id);
        $stmt->execute();

        // Update teacher_courses table
        // Remove old teacher assignment if it exists
        if (!empty($current_teacher_id)) {
            $delete_stmt = $conn->prepare("DELETE FROM teacher_courses WHERE teacher_id = ? AND course_code = ? AND section_name = ?");
            $delete_stmt->bind_param("sss", $current_teacher_id, $course_code, $current_section_name);
            $delete_stmt->execute();
        }
        
        // Add new teacher assignment if teacher is selected
        if (!empty($teacher_id)) {
            // Check if this teacher is already assigned to this course-section
            $check_stmt = $conn->prepare("SELECT * FROM teacher_courses WHERE teacher_id = ? AND course_code = ? AND section_name = ?");
            $check_stmt->bind_param("sss", $teacher_id, $course_code, $section_name);
            $check_stmt->execute();
            
            if ($check_stmt->get_result()->num_rows == 0) {
                $insert_stmt = $conn->prepare("INSERT INTO teacher_courses (teacher_id, course_code, section_name) VALUES (?, ?, ?)");
                $insert_stmt->bind_param("sss", $teacher_id, $course_code, $section_name);
                $insert_stmt->execute();
            }
        }

        // Handle schedule updates
        $stmt = $conn->prepare("DELETE FROM section_schedule WHERE course_code = ? AND section_name = ?");
        $stmt->bind_param("ss", $course_code, $current_section_name);
        $stmt->execute();
        
        // Insert new schedule if days are selected
        if (isset($_POST['edit_class_days'])) {
            $class_days = $_POST['edit_class_days'];
            $start_times = $_POST['edit_class_time_start'] ?? [];
            $end_times = $_POST['edit_class_time_end'] ?? [];
            
            foreach ($class_days as $day) {
                if (!empty($start_times[$day]) && !empty($end_times[$day])) {
                    $start_time = date('H:i:s', strtotime($start_times[$day]));
                    $end_time = date('H:i:s', strtotime($end_times[$day]));
                    
                    $stmt = $conn->prepare("INSERT INTO section_schedule 
                                          (course_code, section_name, class_day, start_time, end_time) 
                                          VALUES (?, ?, ?, ?, ?)");
                    $stmt->bind_param("sssss", $course_code, $section_name, $day, $start_time, $end_time);
                    $stmt->execute();
                }
            }
        }
        
        $conn->commit();
        $_SESSION['success'] = "Section and schedule updated successfully!";
        header("Location: edit_course.php?search=" . urlencode($search));
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Error updating section: " . $e->getMessage();
        header("Location: edit_course.php?search=" . urlencode($search));
        exit();
    }
}

// Handle search
$search = $_GET['search'] ?? '';
$courses_result = null;
$search_results = [];

if ($search) {
    $search_query = $conn->prepare("SELECT c.*, COUNT(s.id) as section_count 
                                  FROM courses c 
                                  LEFT JOIN sections s ON c.course_code = s.course_code 
                                  WHERE c.course_code LIKE ? OR c.course_name LIKE ? OR c.department LIKE ?
                                  GROUP BY c.course_code");
    $search_param = "%$search%";
    $search_query->bind_param("sss", $search_param, $search_param, $search_param);
    $search_query->execute();
    $courses_result = $search_query->get_result();
    
    // Store search results
    while ($course = $courses_result->fetch_assoc()) {
        $search_results[] = $course;
    }
    $courses_result->data_seek(0);
} else {
    $courses_query = "SELECT c.*, COUNT(s.id) as section_count 
                     FROM courses c 
                     LEFT JOIN sections s ON c.course_code = s.course_code 
                     GROUP BY c.course_code";
    $courses_result = $conn->query($courses_query);
}

// Get messages from session
$error = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['error'], $_SESSION['success']);
?>

<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Edit Courses - Admin Panel</title>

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
                        fadeIn: 'fadeIn 0.3s ease-out',
                        slideDown: 'slideDown 0.3s ease-out',
                    },
                    keyframes: {
                        fadeInUp: {
                            '0%': { opacity: '0', transform: 'translateY(20px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' },
                        },
                        slideIn: {
                            '0%': { opacity: '0', transform: 'translateX(-10px)' },
                            '100%': { opacity: '1', transform: 'translateX(0)' },
                        },
                        fadeIn: {
                            '0%': { opacity: '0' },
                            '100%': { opacity: '1' },
                        },
                        slideDown: {
                            '0%': { opacity: '0', transform: 'translateY(-20px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' },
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
            max-width: 800px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            transform: scale(0.9);
            transition: transform 0.3s ease;
        }
        .modal-overlay.active .modal-content {
            transform: scale(1);
        }
        
        /* Course Table Styles */
        .course-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        .course-table th {
            background: #8B5CF6;
            color: white;
            font-weight: 600;
            padding: 1rem;
            text-align: left;
        }
        .course-table td {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }
        .course-table tr:hover {
            background: #f8fafc;
        }
        .highlight {
            background: #fff3cd !important;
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
                <h1 class="text-2xl lg:text-3xl font-bold text-slate-800">Manage Courses</h1>
                <p class="text-slate-600 mt-1">Search, edit, and manage existing courses</p>
            </div>
        </div>

        <!-- Alerts -->
        <?php if (!empty($success)): ?>
            <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-start animate-slideIn">
                <i class="fas fa-check-circle mt-0.5 mr-3 text-emerald-600"></i>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-start animate-slideIn">
                <i class="fas fa-exclamation-triangle mt-0.5 mr-3 text-rose-600"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <!-- Search Section -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8 mb-8">
            <h2 class="text-xl font-bold text-slate-800 mb-6 flex items-center gap-2">
                <i class="fas fa-search text-violet-600"></i>
                Search Courses
            </h2>
            <form method="get" action="edit_course.php">
                <div class="flex flex-col md:flex-row gap-4">
                    <div class="flex-1">
                        <input type="text" name="search" 
                               placeholder="Search courses by code, name, or department..." 
                               value="<?= htmlspecialchars($search) ?>" 
                               class="w-full px-4 py-3.5 border border-slate-300 rounded-xl focus:outline-none input-focus transition">
                    </div>
                    <div class="flex gap-3">
                        <button type="submit" 
                                class="px-6 py-3.5 bg-violet-500 hover:bg-violet-600 text-white font-semibold rounded-xl transition-all duration-300 flex items-center gap-2">
                            <i class="fas fa-search"></i>
                            <span>Search</span>
                        </button>
                        <a href="edit_course.php" 
                           class="px-6 py-3.5 bg-slate-500 hover:bg-slate-600 text-white font-semibold rounded-xl transition-all duration-300 flex items-center gap-2">
                            <i class="fas fa-times"></i>
                            <span>Clear</span>
                        </a>
                        <a href="add_course.php" 
                           class="px-6 py-3.5 bg-emerald-500 hover:bg-emerald-600 text-white font-semibold rounded-xl transition-all duration-300 flex items-center gap-2">
                            <i class="fas fa-plus"></i>
                            <span>Add Course</span>
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Courses List -->
        <?php if (!empty($search) || $courses_result->num_rows > 0): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8 mb-8">
            <h2 class="text-xl font-bold text-slate-800 mb-6 flex items-center gap-2">
                <i class="fas fa-list text-violet-600"></i>
                <?= empty($search) ? 'All Courses' : 'Search Results' ?>
            </h2>
            
            <div class="overflow-x-auto rounded-lg border border-slate-200">
                <table class="course-table">
                    <thead>
                        <tr>
                            <th>Course Code</th>
                            <th>Course Name</th>
                            <th>Department</th>
                            <th>Type</th>
                            <th>Sections</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($courses_result->num_rows > 0): ?>
                            <?php while ($course = $courses_result->fetch_assoc()): ?>
                                <tr <?= !empty($search) ? 'class="highlight animate-fadeIn"' : '' ?>>
                                    <td><?= htmlspecialchars($course['course_code']) ?></td>
                                    <td><?= htmlspecialchars($course['course_name']) ?></td>
                                    <td><?= htmlspecialchars($course['department']) ?></td>
                                    <td>
                                        <span class="px-3 py-1 rounded-full text-xs font-medium <?= $course['course_type'] == 'Theory' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800' ?>">
                                            <?= htmlspecialchars($course['course_type'] ?? 'N/A') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="px-3 py-1 bg-slate-100 text-slate-800 rounded-full text-sm font-medium">
                                            <?= $course['section_count'] ?> sections
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-8 text-slate-500">
                                    <i class="fas fa-search fa-lg mb-2"></i><br>
                                    No courses found matching your search
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- Search Results Details -->
        <?php if (!empty($search_results)): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
                <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                    <i class="fas fa-info-circle text-violet-600"></i>
                    Course Details for "<?= htmlspecialchars($search) ?>"
                </h2>
                <div class="flex gap-3">
                    <a href="edit_course.php?add_section=<?= $search_results[0]['course_code'] ?>&search=<?= urlencode($search) ?>" 
                       class="px-5 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white font-semibold rounded-xl transition-all duration-300 flex items-center gap-2"
                       onclick="return confirm('Add new section to this course?')">
                        <i class="fas fa-plus"></i>
                        <span>Add Section</span>
                    </a>
                    <button onclick="showDeleteCourseModal('<?= htmlspecialchars($search_results[0]['course_code']) ?>')" 
                            class="px-5 py-2.5 bg-rose-500 hover:bg-rose-600 text-white font-semibold rounded-xl transition-all duration-300 flex items-center gap-2">
                        <i class="fas fa-trash-alt"></i>
                        <span>Delete Course</span>
                    </button>
                </div>
            </div>
            
            <?php foreach ($search_results as $course): ?>
                <?php
                $sections_stmt = $conn->prepare("SELECT s.*, t.name as teacher_name, 
                        GROUP_CONCAT(DISTINCT ss.class_day ORDER BY FIELD(ss.class_day, 'Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday') SEPARATOR ', ') as class_days,
                        MIN(ss.start_time) as start_time,
                        MAX(ss.end_time) as end_time
                        FROM sections s 
                        LEFT JOIN teachers t ON s.assigned_teacher_id = t.teacher_id
                        LEFT JOIN section_schedule ss ON s.course_code = ss.course_code AND s.section_name = ss.section_name
                        WHERE s.course_code = ?
                        GROUP BY s.id");
                $sections_stmt->bind_param("s", $course['course_code']);
                $sections_stmt->execute();
                $sections = $sections_stmt->get_result();
                $sections_count = $sections->num_rows;
                ?>
                
                <!-- Course Info Card -->
                <div class="mb-8 bg-slate-50 rounded-xl p-6 border border-slate-200">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                        <div>
                            <p class="text-sm text-slate-600">Course Code</p>
                            <p class="font-semibold text-slate-800"><?= htmlspecialchars($course['course_code']) ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-slate-600">Course Name</p>
                            <p class="font-semibold text-slate-800"><?= htmlspecialchars($course['course_name']) ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-slate-600">Department</p>
                            <p class="font-semibold text-slate-800"><?= htmlspecialchars($course['department']) ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Sections List -->
                <?php if ($sections_count > 0): ?>
                    <div class="space-y-4">
                        <?php while ($section = $sections->fetch_assoc()): ?>
                            <div class="border border-slate-200 rounded-xl p-5 hover:border-violet-300 transition-colors">
                                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-3">
                                    <div>
                                        <h3 class="font-semibold text-slate-800 text-lg">Section <?= htmlspecialchars($section['section_name']) ?></h3>
                                        <div class="flex items-center gap-4 mt-2 text-sm">
                                            <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full">
                                                <i class="fas fa-users mr-1"></i> Seats: <?= $section['total_seats'] ?>
                                            </span>
                                            <?php if ($section['teacher_name']): ?>
                                                <span class="px-3 py-1 bg-emerald-100 text-emerald-800 rounded-full">
                                                    <i class="fas fa-chalkboard-teacher mr-1"></i> <?= htmlspecialchars($section['teacher_name']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="px-3 py-1 bg-slate-100 text-slate-800 rounded-full">
                                                    <i class="fas fa-user-times mr-1"></i> No teacher assigned
                                                </span>
                                            <?php endif; ?>
                                            <?php if (!empty($section['class_days'])): ?>
                                                <span class="px-3 py-1 bg-amber-100 text-amber-800 rounded-full">
                                                    <i class="fas fa-calendar-alt mr-1"></i> <?= $section['class_days'] ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="flex gap-2">
                                        <button onclick="showEditSectionModal(<?= $section['id'] ?>)" 
                                                class="px-4 py-2 bg-violet-500 hover:bg-violet-600 text-white font-semibold rounded-lg transition-all duration-300 flex items-center gap-2">
                                            <i class="fas fa-edit"></i>
                                            <span>Edit</span>
                                        </button>
                                        <button onclick="showDeleteSectionModal(<?= $section['id'] ?>)" 
                                                class="px-4 py-2 bg-rose-500 hover:bg-rose-600 text-white font-semibold rounded-lg transition-all duration-300 flex items-center gap-2">
                                            <i class="fas fa-trash-alt"></i>
                                            <span>Delete</span>
                                        </button>
                                    </div>
                                </div>
                                
                                <?php if (!empty($section['class_days'])): ?>
                                    <div class="mt-3 p-3 bg-slate-50 rounded-lg">
                                        <p class="text-sm text-slate-700">
                                            <i class="fas fa-clock text-violet-600 mr-2"></i>
                                            Time: <?= date('g:i A', strtotime($section['start_time'])) ?> - <?= date('g:i A', strtotime($section['end_time'])) ?>
                                        </p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8 text-slate-500 border-2 border-dashed border-slate-300 rounded-xl">
                        <i class="fas fa-layer-group fa-2x mb-3"></i><br>
                        No sections available for this course
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </main>

    <!-- Edit Section Modal -->
    <?php if ($section_to_edit): 
        // Get current schedule
        $schedule_stmt = $conn->prepare("SELECT * FROM section_schedule 
                                       WHERE course_code = ? AND section_name = ?");
        $schedule_stmt->bind_param("ss", $section_to_edit['course_code'], $section_to_edit['section_name']);
        $schedule_stmt->execute();
        $current_schedule = $schedule_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        // Create array of current days with their times
        $schedule_data = [];
        foreach ($current_schedule as $item) {
            $schedule_data[$item['class_day']] = [
                'start_time' => date('H:i', strtotime($item['start_time'])),
                'end_time' => date('H:i', strtotime($item['end_time']))
            ];
        }
    ?>
    <div id="editSectionModal" class="modal-overlay active">
        <div class="modal-content">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
                    <i class="fas fa-edit text-violet-600"></i>
                    Edit Section
                </h2>
                <button onclick="closeModal('editSectionModal')" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form method="post" action="edit_course.php">
                <input type="hidden" name="section_id" value="<?= $section_to_edit['id'] ?>">
                <input type="hidden" name="update_section" value="1">
                <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                
                <div class="space-y-6">
                    <!-- Section Name & Seats -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-slate-800 mb-2">Section Name</label>
                            <input type="text" name="section_name" value="<?= htmlspecialchars($section_to_edit['section_name']) ?>" 
                                   required class="w-full px-4 py-3 border border-slate-300 rounded-lg input-focus transition">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-800 mb-2">Total Seats</label>
                            <input type="number" name="total_seats" value="<?= $section_to_edit['total_seats'] ?>" 
                                   required min="1" class="w-full px-4 py-3 border border-slate-300 rounded-lg input-focus transition">
                        </div>
                    </div>
                    
                    <!-- Teacher Selection -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-2">Assigned Teacher</label>
                        <select name="teacher_id" class="w-full px-4 py-3 border border-slate-300 rounded-lg input-focus transition">
                            <option value="">-- Not Assigned --</option>
                            <?php
                            $teachers = $conn->query("SELECT teacher_id, name FROM teachers");
                            while ($teacher = $teachers->fetch_assoc()): ?>
                                <option value="<?= $teacher['teacher_id'] ?>" 
                                    <?= $teacher['teacher_id'] == $section_to_edit['assigned_teacher_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($teacher['name']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <!-- Class Schedule -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-3">Class Schedule</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            <?php 
                            $days = ["Saturday", "Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday"];
                            foreach ($days as $day): 
                                $has_day = isset($schedule_data[$day]);
                            ?>
                            <div class="bg-slate-50 p-4 rounded-lg">
                                <label class="flex items-center gap-2 mb-2 cursor-pointer">
                                    <input type="checkbox" name="edit_class_days[]" value="<?= $day ?>" 
                                        <?= $has_day ? 'checked' : '' ?>
                                        onchange="toggleTimeInputEdit('<?= $day ?>', this)"
                                        class="h-4 w-4 text-violet-600">
                                    <span class="font-medium text-slate-800"><?= $day ?></span>
                                </label>
                                <div id="edit_time_<?= $day ?>" style="<?= $has_day ? '' : 'display: none;' ?>">
                                    <div class="space-y-2">
                                        <div>
                                            <label class="text-sm text-slate-600">Start Time</label>
                                            <input type="time" name="edit_class_time_start[<?= $day ?>]" 
                                                value="<?= $has_day ? $schedule_data[$day]['start_time'] : '' ?>" 
                                                class="w-full px-3 py-2 border border-slate-300 rounded">
                                        </div>
                                        <div>
                                            <label class="text-sm text-slate-600">End Time</label>
                                            <input type="time" name="edit_class_time_end[<?= $day ?>]" 
                                                value="<?= $has_day ? $schedule_data[$day]['end_time'] : '' ?>" 
                                                class="w-full px-3 py-2 border border-slate-300 rounded">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="flex gap-3 pt-4">
                        <button type="button" onclick="closeModal('editSectionModal')" 
                                class="flex-1 px-6 py-3 bg-blue-500 hover:bg-slate-600 text-white font-semibold rounded-lg transition-all duration-300">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="flex-1 px-6 py-3 bg-violet-500 hover:bg-violet-600 text-white font-semibold rounded-lg transition-all duration-300">
                            Save Changes
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Delete Confirmation Modals -->
    <div id="deleteCourseModal" class="modal-overlay">
        <div class="modal-content max-w-md">
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-rose-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-exclamation-triangle text-rose-600 text-2xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-slate-800">Delete Course</h2>
                <p class="text-slate-600 mt-2">This action cannot be undone</p>
            </div>
            
            <p class="text-slate-700 mb-6 text-center">
                Are you sure you want to delete this course?<br>
                <span class="font-semibold">This will delete ALL sections and related data.</span>
            </p>
            
            <div class="flex gap-3">
                <button onclick="closeModal('deleteCourseModal')" 
                        class="flex-1 px-6 py-3 bg-slate-500 hover:bg-slate-600 text-white font-semibold rounded-lg transition-all duration-300">
                    Cancel
                </button>
                <a id="confirmDeleteCourse" 
                   class="flex-1 px-6 py-3 bg-rose-500 hover:bg-rose-600 text-white font-semibold rounded-lg transition-all duration-300 flex items-center justify-center gap-2">
                    <i class="fas fa-trash-alt"></i>
                    <span>Delete Course</span>
                </a>
            </div>
        </div>
    </div>

    <div id="deleteSectionModal" class="modal-overlay">
        <div class="modal-content max-w-md">
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-amber-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-exclamation-circle text-amber-600 text-2xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-slate-800">Delete Section</h2>
                <p class="text-slate-600 mt-2">This will remove the section permanently</p>
            </div>
            
            <p class="text-slate-700 mb-6 text-center">
                Are you sure you want to delete this section?<br>
                <span class="font-semibold">Assigned students and teachers will be removed.</span>
            </p>
            
            <div class="flex gap-3">
                <button onclick="closeModal('deleteSectionModal')" 
                        class="flex-1 px-6 py-3 bg-slate-500 hover:bg-slate-600 text-white font-semibold rounded-lg transition-all duration-300">
                    Cancel
                </button>
                <a id="confirmDeleteSection" 
                   class="flex-1 px-6 py-3 bg-amber-500 hover:bg-amber-600 text-white font-semibold rounded-lg transition-all duration-300 flex items-center justify-center gap-2">
                    <i class="fas fa-trash-alt"></i>
                    <span>Delete Section</span>
                </a>
            </div>
        </div>
    </div>

    <script>
        function toggleTimeInputEdit(day, checkbox) {
            const timeDiv = document.getElementById("edit_time_" + day);
            if (checkbox.checked) {
                timeDiv.style.display = "block";
                const startInput = timeDiv.querySelector('input[name^="edit_class_time_start"]');
                const endInput = timeDiv.querySelector('input[name^="edit_class_time_end"]');
                
                if (!startInput.value && !endInput.value) {
                    startInput.value = '08:00';
                    endInput.value = '10:00';
                }
            } else {
                timeDiv.style.display = "none";
            }
        }

        function showEditSectionModal(sectionId) {
            window.location.href = "edit_course.php?search=<?= urlencode($search) ?>&edit_section=" + sectionId;
        }
        
        function showDeleteCourseModal(courseCode) {
            const modal = document.getElementById('deleteCourseModal');
            const confirmBtn = document.getElementById('confirmDeleteCourse');
            confirmBtn.href = `edit_course.php?delete_course=${courseCode}&search=<?= urlencode($search) ?>`;
            modal.classList.add('active');
        }
        
        function showDeleteSectionModal(sectionId) {
            const modal = document.getElementById('deleteSectionModal');
            const confirmBtn = document.getElementById('confirmDeleteSection');
            confirmBtn.href = `edit_course.php?delete_section=${sectionId}&search=<?= urlencode($search) ?>`;
            modal.classList.add('active');
        }
        
        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modalId === 'editSectionModal') {
                window.location.href = "edit_course.php?search=<?= urlencode($search) ?>";
            } else {
                modal.classList.remove('active');
            }
        }
        
        // Close modal when clicking outside
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal-overlay')) {
                if (e.target.id === 'editSectionModal') {
                    closeModal('editSectionModal');
                } else {
                    e.target.classList.remove('active');
                }
            }
        });
        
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
        
        // Auto-close success/error messages after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.bg-emerald-50, .bg-rose-50');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.3s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);
    </script>
</body>
</html>