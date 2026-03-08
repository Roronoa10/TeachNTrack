<?php
session_start();
include '../connection.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit;
}

// Store current query string for redirects
$current_query_string = $_SERVER['QUERY_STRING'];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Store current search parameters for redirect
    $redirect_params = [];
    if (isset($_GET['department'])) $redirect_params['department'] = $_GET['department'];
    if (isset($_GET['course_code'])) $redirect_params['course_code'] = $_GET['course_code'];
    if (isset($_GET['section_name'])) $redirect_params['section_name'] = $_GET['section_name'];
    
    // Remove student from section
    if (isset($_POST['remove_student'])) {
        $student_id = $_POST['student_id'];
        $course_code = $_POST['course_code'];
        $section_name = $_POST['section_name'];
        
        try {
            $conn->begin_transaction();
            
            // Remove student from section
            $stmt = $conn->prepare("DELETE FROM student_courses WHERE student_id = ? AND course_code = ? AND section_name = ?");
            $stmt->bind_param("sss", $student_id, $course_code, $section_name);
            $stmt->execute();
            
            // Update section seat count
            $update = $conn->prepare("UPDATE sections SET 
                                    total_student_assign = total_student_assign - 1,
                                    seat_left = seat_left + 1
                                    WHERE course_code = ? AND section_name = ?");
            $update->bind_param("ss", $course_code, $section_name);
            $update->execute();
            
            $conn->commit();
            $_SESSION['success'] = "Student removed from section successfully!";
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['error'] = "Error removing student: " . $e->getMessage();
        }
        
        // Redirect with preserved parameters
        $redirect_url = "edit_sections.php";
        if (!empty($redirect_params)) {
            $redirect_url .= "?" . http_build_query($redirect_params);
        }
        header("Location: " . $redirect_url);
        exit;
    }
    
    // Remove teacher from section
    if (isset($_POST['remove_teacher'])) {
        $teacher_id = $_POST['teacher_id'];
        $course_code = $_POST['course_code'];
        $section_name = $_POST['section_name'];
        
        try {
            $conn->begin_transaction();
            
            // Remove teacher from section
            $stmt = $conn->prepare("DELETE FROM teacher_courses WHERE teacher_id = ? AND course_code = ? AND section_name = ?");
            $stmt->bind_param("sss", $teacher_id, $course_code, $section_name);
            $stmt->execute();
            
            // Update section teacher info
            $update = $conn->prepare("UPDATE sections SET 
                                    teacher_assigned = 'No',
                                    assigned_teacher_id = NULL,
                                    assigned_teacher_name = NULL
                                    WHERE course_code = ? AND section_name = ?");
            $update->bind_param("ss", $course_code, $section_name);
            $update->execute();
            
            $conn->commit();
            $_SESSION['success'] = "Teacher removed from section successfully!";
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['error'] = "Error removing teacher: " . $e->getMessage();
        }
        
        // Redirect with preserved parameters
        $redirect_url = "edit_sections.php";
        if (!empty($redirect_params)) {
            $redirect_url .= "?" . http_build_query($redirect_params);
        }
        header("Location: " . $redirect_url);
        exit;
    }
    
    // Update section seats
    if (isset($_POST['update_seats'])) {
        $section_id = $_POST['section_id'];
        $new_total_seats = intval($_POST['total_seats']);
        
        try {
            $conn->begin_transaction();
            
            // Get current section info
            $stmt = $conn->prepare("SELECT course_code, section_name, total_seats, total_student_assign FROM sections WHERE id = ?");
            $stmt->bind_param("i", $section_id);
            $stmt->execute();
            $section_info = $stmt->get_result()->fetch_assoc();
            
            $course_code = $section_info['course_code'];
            $section_name = $section_info['section_name'];
            $current_total_seats = $section_info['total_seats'];
            $current_students = $section_info['total_student_assign'];
            
            // Validate new seat count
            if ($new_total_seats < $current_students) {
                throw new Exception("New seat count cannot be less than current students assigned ($current_students)");
            }
            
            // Calculate new seat left
            $new_seat_left = $new_total_seats - $current_students;
            
            // Update section seats
            $update = $conn->prepare("UPDATE sections SET 
                                    total_seats = ?,
                                    seat_left = ?
                                    WHERE id = ?");
            $update->bind_param("iii", $new_total_seats, $new_seat_left, $section_id);
            $update->execute();
            
            $conn->commit();
            $_SESSION['success'] = "Section seats updated successfully!";
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['error'] = "Error updating seats: " . $e->getMessage();
        }
        
        // Redirect with preserved parameters
        $redirect_url = "edit_sections.php";
        if (!empty($redirect_params)) {
            $redirect_url .= "?" . http_build_query($redirect_params);
        }
        header("Location: " . $redirect_url);
        exit;
    }
}

// Get messages from session
$error = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['error'], $_SESSION['success']);

// Fetch ALL departments from courses table
$departments_result = $conn->query("SELECT DISTINCT department FROM courses WHERE department IS NOT NULL AND department != '' ORDER BY department");
$departments = [];
while ($dept = $departments_result->fetch_assoc()) {
    $departments[] = $dept['department'];
}

// Handle search parameters
$selected_department = $_GET['department'] ?? '';
$selected_course = $_GET['course_code'] ?? '';
$selected_section = $_GET['section_name'] ?? '';

$courses = [];
$sections = [];
$section_info = null;
$students = [];
$teacher = null;

// Fetch courses based on selected department
if ($selected_department) {
    $stmt = $conn->prepare("SELECT course_code, course_name FROM courses WHERE department = ? ORDER BY course_name");
    $stmt->bind_param("s", $selected_department);
    $stmt->execute();
    $courses_result = $stmt->get_result();
    while ($course = $courses_result->fetch_assoc()) {
        $courses[] = $course;
    }
}

// Fetch sections based on selected course
if ($selected_course) {
    $stmt = $conn->prepare("SELECT s.*, t.name as teacher_name 
                           FROM sections s 
                           LEFT JOIN teachers t ON s.assigned_teacher_id = t.teacher_id 
                           WHERE s.course_code = ? 
                           ORDER BY s.section_name");
    $stmt->bind_param("s", $selected_course);
    $stmt->execute();
    $sections_result = $stmt->get_result();
    while ($section = $sections_result->fetch_assoc()) {
        $sections[] = $section;
    }
}

// Fetch section details, students, and teacher when section is selected
if ($selected_section && $selected_course) {
    // Get section info with stats
    $stmt = $conn->prepare("SELECT s.*, t.name as teacher_name, t.teacher_id, c.course_name, c.department
                           FROM sections s 
                           JOIN courses c ON s.course_code = c.course_code
                           LEFT JOIN teachers t ON s.assigned_teacher_id = t.teacher_id
                           WHERE s.course_code = ? AND s.section_name = ?");
    $stmt->bind_param("ss", $selected_course, $selected_section);
    $stmt->execute();
    $section_info = $stmt->get_result()->fetch_assoc();
    
    // Get students in this section with their photos and contact info
    if ($section_info) {
        $stmt = $conn->prepare("SELECT sc.*, s.name, s.student_id, s.department, s.email, s.phone 
                               FROM student_courses sc 
                               JOIN students s ON sc.student_id = s.student_id
                               WHERE sc.course_code = ? AND sc.section_name = ?
                               ORDER BY s.name");
        $stmt->bind_param("ss", $selected_course, $selected_section);
        $stmt->execute();
        $students_result = $stmt->get_result();
        while ($student = $students_result->fetch_assoc()) {
            $students[] = $student;
        }
        
        // Get teacher if assigned with full details
        if ($section_info['assigned_teacher_id']) {
            $stmt = $conn->prepare("SELECT t.* FROM teachers t WHERE t.teacher_id = ?");
            $stmt->bind_param("s", $section_info['assigned_teacher_id']);
            $stmt->execute();
            $teacher = $stmt->get_result()->fetch_assoc();
        }
    }
}

// Fetch all sections for management table
$all_sections_query = "SELECT s.*, c.course_name, c.department, t.name as teacher_name
                      FROM sections s 
                      JOIN courses c ON s.course_code = c.course_code
                      LEFT JOIN teachers t ON s.assigned_teacher_id = t.teacher_id
                      ORDER BY c.department, c.course_name, s.section_name";
$all_sections_result = $conn->query($all_sections_query);
$all_sections = [];
while ($section = $all_sections_result->fetch_assoc()) {
    $all_sections[] = $section;
}
?>

<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Section Management - Admin Panel</title>

    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font: Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>

    <style>
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        .input-focus:focus {
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.3);
            border-color: #8B5CF6;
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
            max-width: 500px;
            width: 90%;
            transform: scale(0.9);
            transition: transform 0.3s ease;
            max-height: 90vh;
            overflow-y: auto;
        }
        .modal-overlay.active .modal-content {
            transform: scale(1);
        }
        
        /* Table Styles */
        .data-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        .data-table th {
            background: #8B5CF6;
            color: white;
            font-weight: 600;
            padding: 1rem;
            text-align: left;
        }
        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }
        .data-table tr:hover {
            background: #f8fafc;
        }
        
        .avatar-img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #e2e8f0;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            border: none;
            font-size: 0.875rem;
        }
        
        .btn-primary {
            background: #8B5CF6;
            color: white;
        }
        
        .btn-primary:hover {
            background: #7C3AED;
        }
        
        .btn-danger {
            background: #F43F5E;
            color: white;
        }
        
        .btn-danger:hover {
            background: #E11D48;
        }
        
        .btn-success {
            background: #10B981;
            color: white;
        }
        
        .btn-success:hover {
            background: #059669;
        }
        
        /* Animation */
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .animate-slideIn {
            animation: slideIn 0.3s ease-out;
        }
        
        /* FIXED: Sidebar and Main Content Styles */
        body {
            overflow-x: hidden;
        }
        
        /* Target the sidebar container from admin_sidebar.php */
        #sidebar {
            position: fixed;
            left: -16rem;
            top: 0;
            height: 100vh;
            width: 16rem;
            transition: left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 50;
            background: white;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
        }
        
        #sidebar.open {
            left: 0;
        }
        
        .main-content {
            min-height: 100vh;
            transition: margin-left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            margin-left: 0;
        }
        
        .main-content.sidebar-open {
            margin-left: 16rem;
        }
        
        /* Mobile overlay */
        .sidebar-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 40;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        .sidebar-overlay.open {
            opacity: 1;
            visibility: visible;
        }
        
        /* Desktop styles - IMPORTANT: match the admin dashboard behavior */
        @media (min-width: 1024px) {
            #sidebar {
                left: 0;
                transform: translateX(-100%) !important;
            }
            
            #sidebar.open {
                transform: translateX(0) !important;
            }
            
            .main-content {
                margin-left: 0;
                transition: margin-left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            }
            
            .main-content.sidebar-open {
                margin-left: 16rem;
            }
            
            #sidebarToggle {
                display: block !important;
            }
            
            .sidebar-overlay {
                display: none !important;
            }
        }
        
        @media (max-width: 1023px) {
            #sidebar {
                left: -16rem;
                transform: translateX(-100%);
            }
            
            #sidebar.open {
                left: 0;
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0 !important;
            }
            
            .main-content.sidebar-open {
                margin-left: 0 !important;
            }
            
            #sidebarToggle {
                display: block !important;
            }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-slate-50 to-slate-100 min-h-screen">

    <!-- Mobile Overlay -->
    <div id="sidebarOverlay" class="sidebar-overlay lg:hidden"></div>

    <!-- Sidebar - DIRECTLY include it without wrapper -->
    <?php include '../Sidebar/admin_sidebar.php'; ?>
    
    <!-- Main Content Area -->
    <div id="mainContent" class="main-content min-h-screen p-6">
        <!-- Page Header -->
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl lg:text-3xl font-bold text-slate-800">Section Management</h1>
                <p class="text-slate-600 mt-1">Manage section users and seat allocations</p>
            </div>
            <button id="sidebarToggle" class="lg:hidden p-2 rounded-lg bg-slate-800 text-white">
                <i class="fas fa-bars"></i>
            </button>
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
                Search Section
            </h2>
            <form method="get" action="edit_sections.php" id="searchForm">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Department Selection -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-2">Department</label>
                        <select name="department" id="departmentSelect" 
                                class="w-full px-4 py-3 border border-slate-300 rounded-xl focus:outline-none input-focus transition"
                                onchange="loadCourses(this.value)">
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?= htmlspecialchars($dept) ?>" 
                                        <?= $selected_department == $dept ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($dept) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Course Selection -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-2">Course</label>
                        <select name="course_code" id="courseSelect" 
                                class="w-full px-4 py-3 border border-slate-300 rounded-xl focus:outline-none input-focus transition"
                                onchange="loadSections(this.value)"
                                <?= empty($courses) ? 'disabled' : '' ?>>
                            <option value="">Select Course</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?= htmlspecialchars($course['course_code']) ?>" 
                                        <?= $selected_course == $course['course_code'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Section Selection -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-2">Section</label>
                        <select name="section_name" id="sectionSelect" 
                                class="w-full px-4 py-3 border border-slate-300 rounded-xl focus:outline-none input-focus transition"
                                <?= empty($sections) ? 'disabled' : '' ?>>
                            <option value="">Select Section</option>
                            <?php foreach ($sections as $section): ?>
                                <option value="<?= htmlspecialchars($section['section_name']) ?>" 
                                        <?= $selected_section == $section['section_name'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($section['section_name']) ?> 
                                    (<?= htmlspecialchars($section['teacher_name'] ?? 'No Teacher') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mt-6">
                    <button type="submit" 
                            class="px-6 py-3 bg-violet-600 hover:bg-violet-700 text-white font-semibold rounded-xl transition-all duration-300 flex items-center gap-2">
                        <i class="fas fa-search"></i>
                        <span>Search Section</span>
                    </button><br><br>
                    <?php if ($selected_department || $selected_course || $selected_section): ?>
                    <a href="edit_sections.php" 
                       class="px-6 py-3 bg-slate-600 hover:bg-slate-700 text-white font-semibold rounded-xl transition-all duration-300 flex items-center gap-2 ">
                        <i class="fas fa-times"></i>
                        <span>Clear Search</span>
                    </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Section Details (Edit Section View) -->
        <?php if ($selected_section && $selected_course && $section_info): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8 mb-8">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h2 class="text-2xl font-bold text-slate-800 mb-2">
                        <i class="fas fa-edit text-violet-600 mr-2"></i>
                        Edit Section: <?= htmlspecialchars($section_info['course_name']) ?> - <?= htmlspecialchars($selected_section) ?>
                    </h2>
                    <p class="text-slate-600">Department: <?= htmlspecialchars($section_info['department']) ?></p>
                </div>
                <button onclick="showEditSeatsModal(<?= $section_info['id'] ?>, <?= $section_info['total_seats'] ?>)"
                        class="btn btn-primary">
                    <i class="fas fa-edit"></i>
                    Edit Seats
                </button>
            </div>
            
            <!-- Section Stats -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-slate-50 rounded-xl p-6 border border-slate-200">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-violet-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-users text-violet-600"></i>
                        </div>
                        <div>
                            <p class="text-sm text-slate-600">Total Seats</p>
                            <p class="text-2xl font-bold text-slate-800"><?= $section_info['total_seats'] ?></p>
                        </div>
                    </div>
                </div>
                <div class="bg-slate-50 rounded-xl p-6 border border-slate-200">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-emerald-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-user-graduate text-emerald-600"></i>
                        </div>
                        <div>
                            <p class="text-sm text-slate-600">Students Assigned</p>
                            <p class="text-2xl font-bold text-slate-800"><?= $section_info['total_student_assign'] ?></p>
                        </div>
                    </div>
                </div>
                <div class="bg-slate-50 rounded-xl p-6 border border-slate-200">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-user-clock text-blue-600"></i>
                        </div>
                        <div>
                            <p class="text-sm text-slate-600">Seats Left</p>
                            <p class="text-2xl font-bold text-slate-800"><?= $section_info['seat_left'] ?></p>
                        </div>
                    </div>
                </div>
                <div class="bg-slate-50 rounded-xl p-6 border border-slate-200">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-amber-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-chalkboard-teacher text-amber-600"></i>
                        </div>
                        <div>
                            <p class="text-sm text-slate-600">Teacher</p>
                            <p class="text-lg font-semibold text-slate-800"><?= $section_info['teacher_name'] ?? 'Not Assigned' ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Students List -->
            <div class="mb-8">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-slate-800 flex items-center gap-2">
                        <i class="fas fa-user-graduate text-emerald-600"></i>
                        Students in Section (<?= count($students) ?>)
                    </h3>
                </div>
                
                <?php if (!empty($students)): ?>
                    <div class="overflow-x-auto rounded-lg border border-slate-200">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Photo</th>
                                    <th>Student ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Department</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $student): ?>
                                <tr>
                                    <td>
                                        <img src="../photo_fetch.php?id=<?= urlencode($student['student_id']) ?>&type=student&t=<?= time() ?>" 
                                             alt="<?= htmlspecialchars($student['name']) ?>"
                                             class="avatar-img"
                                    </td>
                                    <td class="font-medium"><?= htmlspecialchars($student['student_id']) ?></td>
                                    <td><?= htmlspecialchars($student['name']) ?></td>
                                    <td><?= htmlspecialchars($student['email']) ?></td>
                                    <td><?= htmlspecialchars($student['phone']) ?></td>
                                    <td><?= htmlspecialchars($student['department']) ?></td>
                                    <td>
                                        <button onclick="showRemoveStudentModal('<?= htmlspecialchars($student['student_id']) ?>', '<?= htmlspecialchars($student['name']) ?>')"
                                                class="btn btn-danger">
                                            <i class="fas fa-trash-alt text-xs"></i>
                                            Remove
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8 text-slate-500 border-2 border-dashed border-slate-300 rounded-xl">
                        <i class="fas fa-user-graduate fa-2x mb-3"></i><br>
                        No students assigned to this section
                    </div>
                <?php endif; ?>
            </div>

            <!-- Teacher Info -->
            <div>
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-slate-800 flex items-center gap-2">
                        <i class="fas fa-chalkboard-teacher text-amber-600"></i>
                        Assigned Teacher
                    </h3>
                    <?php if ($teacher): ?>
                    <button onclick="showRemoveTeacherModal('<?= htmlspecialchars($teacher['teacher_id']) ?>', '<?= htmlspecialchars($teacher['name']) ?>')"
                            class="btn btn-danger">
                        <i class="fas fa-trash-alt"></i>
                        Remove Teacher
                    </button>
                    <?php endif; ?>
                </div>
                
                <?php if ($teacher): ?>
                <div class="bg-slate-50 rounded-xl p-6 border border-slate-200">
                    <div class="flex items-center gap-4">
                        <div class="w-16 h-16 rounded-full overflow-hidden bg-slate-200">
                            <img src="../photo_fetch.php?id=<?= urlencode($teacher['teacher_id']) ?>&type=teacher&t=<?= time() ?>" 
                                 alt="<?= htmlspecialchars($teacher['name']) ?>"
                                 class="w-full h-full object-cover"
                                >
                        </div>
                        <div class="flex-1">
                            <h4 class="font-bold text-slate-800 text-lg"><?= htmlspecialchars($teacher['name']) ?></h4>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-2">
                                <div>
                                    <p class="text-sm text-slate-600">Teacher ID:</p>
                                    <p class="font-medium"><?= htmlspecialchars($teacher['teacher_id']) ?></p>
                                </div>
                                <div>
                                    <p class="text-sm text-slate-600">Department:</p>
                                    <p class="font-medium"><?= htmlspecialchars($teacher['department']) ?></p>
                                </div>
                                <div>
                                    <p class="text-sm text-slate-600">Email:</p>
                                    <p class="font-medium"><?= htmlspecialchars($teacher['email']) ?></p>
                                </div>
                                <div>
                                    <p class="text-sm text-slate-600">Phone:</p>
                                    <p class="font-medium"><?= htmlspecialchars($teacher['phone']) ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="text-center py-8 text-slate-500 border-2 border-dashed border-slate-300 rounded-xl">
                    <i class="fas fa-chalkboard-teacher fa-2x mb-3"></i><br>
                    No teacher assigned to this section
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- All Sections Management Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8">
            <h2 class="text-xl font-bold text-slate-800 mb-6 flex items-center gap-2">
                <i class="fas fa-list text-violet-600"></i>
                All Sections
            </h2>
            
            <?php if (!empty($all_sections)): ?>
                <div class="overflow-x-auto rounded-lg border border-slate-200">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Section</th>
                                <th>Department</th>
                                <th>Teacher</th>
                                <th>Total Seats</th>
                                <th>Assigned</th>
                                <th>Available</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($all_sections as $section): ?>
                            <tr>
                                <td>
                                    <div>
                                        <p class="font-medium text-slate-800"><?= htmlspecialchars($section['course_code']) ?></p>
                                        <p class="text-sm text-slate-600"><?= htmlspecialchars($section['course_name']) ?></p>
                                    </div>
                                </td>
                                <td class="font-medium"><?= htmlspecialchars($section['section_name']) ?></td>
                                <td><?= htmlspecialchars($section['department']) ?></td>
                                <td>
                                    <?php if ($section['teacher_name']): ?>
                                        <div class="flex items-center gap-2">
                                            <div class="w-8 h-8 rounded-full overflow-hidden bg-slate-200">
                                                <img src="../photo_fetch.php?id=<?= urlencode($section['assigned_teacher_id']) ?>&type=teacher&t=<?= time() ?>" 
                                                     alt="<?= htmlspecialchars($section['teacher_name']) ?>"
                                                     class="w-full h-full object-cover"
                                                     >
                                            </div>
                                            <span class="font-medium"><?= htmlspecialchars($section['teacher_name']) ?></span>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-slate-500">No Teacher</span>
                                    <?php endif; ?>
                                </td>
                                <td class="font-semibold"><?= $section['total_seats'] ?></td>
                                <td>
                                    <span class="px-2 py-1 <?= $section['total_student_assign'] > 0 ? 'bg-blue-100 text-blue-800' : 'bg-slate-100 text-slate-800' ?> text-xs rounded-full">
                                        <?= $section['total_student_assign'] ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="px-2 py-1 <?= $section['seat_left'] > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' ?> text-xs rounded-full">
                                        <?= $section['seat_left'] ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="flex gap-2">
                                        <a href="edit_sections.php?department=<?= urlencode($section['department']) ?>&course_code=<?= urlencode($section['course_code']) ?>&section_name=<?= urlencode($section['section_name']) ?>"
                                           class="btn btn-success">
                                            <i class="fas fa-edit"></i>
                                            Edit Section
                                        </a>
                                        <button onclick="showEditSeatsModal(<?= $section['id'] ?>, <?= $section['total_seats'] ?>)"
                                                class="btn btn-primary">
                                            <i class="fas fa-chair"></i>
                                            Edit Seats
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-8 text-slate-500 border-2 border-dashed border-slate-300 rounded-xl">
                    <i class="fas fa-layer-group fa-2x mb-3"></i><br>
                    No sections available
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Remove Student Modal -->
    <div id="removeStudentModal" class="modal-overlay">
        <div class="modal-content">
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-rose-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-user-times text-rose-600 text-2xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-slate-800">Remove Student</h2>
                <p class="text-slate-600 mt-2" id="studentNameText"></p>
            </div>
            
            <p class="text-slate-700 mb-6 text-center">
                Are you sure you want to remove this student from the section?
            </p>
            
            <form method="post" action="edit_sections.php" id="removeStudentForm">
                <input type="hidden" name="student_id" id="studentId">
                <input type="hidden" name="course_code" value="<?= htmlspecialchars($selected_course) ?>">
                <input type="hidden" name="section_name" value="<?= htmlspecialchars($selected_section) ?>">
                <?php if ($selected_department): ?>
                <input type="hidden" name="department" value="<?= htmlspecialchars($selected_department) ?>">
                <?php endif; ?>
                
                <div class="flex gap-3">
                    <button type="button" onclick="closeModal('removeStudentModal')" 
                            class="flex-1 px-6 py-3 bg-slate-500 hover:bg-slate-600 text-white font-semibold rounded-lg transition-all duration-300">
                        Cancel
                    </button>
                    <button type="submit" name="remove_student"
                            class="flex-1 px-6 py-3 bg-rose-500 hover:bg-rose-600 text-white font-semibold rounded-lg transition-all duration-300 flex items-center justify-center gap-2">
                        <i class="fas fa-trash-alt"></i>
                        <span>Remove Student</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Remove Teacher Modal -->
    <div id="removeTeacherModal" class="modal-overlay">
        <div class="modal-content">
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-amber-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-chalkboard-teacher text-amber-600 text-2xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-slate-800">Remove Teacher</h2>
                <p class="text-slate-600 mt-2" id="teacherNameText"></p>
            </div>
            
            <p class="text-slate-700 mb-6 text-center">
                Are you sure you want to remove this teacher from the section?
            </p>
            
            <form method="post" action="edit_sections.php" id="removeTeacherForm">
                <input type="hidden" name="teacher_id" id="teacherId">
                <input type="hidden" name="course_code" value="<?= htmlspecialchars($selected_course) ?>">
                <input type="hidden" name="section_name" value="<?= htmlspecialchars($selected_section) ?>">
                <?php if ($selected_department): ?>
                <input type="hidden" name="department" value="<?= htmlspecialchars($selected_department) ?>">
                <?php endif; ?>
                
                <div class="flex gap-3">
                    <button type="button" onclick="closeModal('removeTeacherModal')" 
                            class="flex-1 px-6 py-3 bg-slate-500 hover:bg-slate-600 text-white font-semibold rounded-lg transition-all duration-300">
                        Cancel
                    </button>
                    <button type="submit" name="remove_teacher"
                            class="flex-1 px-6 py-3 bg-amber-500 hover:bg-amber-600 text-white font-semibold rounded-lg transition-all duration-300 flex items-center justify-center gap-2">
                        <i class="fas fa-trash-alt"></i>
                        <span>Remove Teacher</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Seats Modal -->
    <div id="editSeatsModal" class="modal-overlay">
        <div class="modal-content">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
                    <i class="fas fa-chair text-violet-600"></i>
                    Update Section Seats
                </h2>
                <button onclick="closeModal('editSeatsModal')" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form method="post" action="edit_sections.php" id="editSeatsForm">
                <input type="hidden" name="section_id" id="sectionId">
                <?php if ($selected_department): ?>
                <input type="hidden" name="department" value="<?= htmlspecialchars($selected_department) ?>">
                <?php endif; ?>
                <?php if ($selected_course): ?>
                <input type="hidden" name="course_code" value="<?= htmlspecialchars($selected_course) ?>">
                <?php endif; ?>
                <?php if ($selected_section): ?>
                <input type="hidden" name="section_name" value="<?= htmlspecialchars($selected_section) ?>">
                <?php endif; ?>
                
                <div class="mb-6">
                    <label class="block text-sm font-semibold text-slate-800 mb-2">Total Seats</label>
                    <input type="number" name="total_seats" id="totalSeats" 
                           required min="1" 
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg input-focus transition">
                    <p class="text-sm text-slate-600 mt-2">Current assigned students: <span id="currentStudents" class="font-semibold"></span></p>
                    <p class="text-xs text-slate-500 mt-1">Note: Seats cannot be less than currently assigned students.</p>
                </div>
                
                <div class="flex gap-3">
                    <button type="button" onclick="closeModal('editSeatsModal')" 
                            class="flex-1 px-6 py-3 bg-slate-500 hover:bg-slate-600 text-white font-semibold rounded-lg transition-all duration-300">
                        Cancel
                    </button>
                    <button type="submit" name="update_seats"
                            class="flex-1 px-6 py-3 bg-violet-500 hover:bg-violet-600 text-white font-semibold rounded-lg transition-all duration-300">
                        Update Seats
                    </button>
                </div>
            </form>
        </div>

    </div>

    <script>
    // Sidebar toggle functionality - MATCHING ADMIN DASHBOARD
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    function toggleSidebar() {
        const isOpen = sidebar.classList.contains('open');
        
        if (isOpen) {
            // Close sidebar
            sidebar.classList.remove('open');
            mainContent.classList.remove('sidebar-open');
            if (sidebarOverlay) sidebarOverlay.classList.remove('open');
        } else {
            // Open sidebar
            sidebar.classList.add('open');
            mainContent.classList.add('sidebar-open');
            if (sidebarOverlay) sidebarOverlay.classList.add('open');
        }
    }

    // Toggle sidebar with button
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            toggleSidebar();
        });
    }

    // Close sidebar when clicking on overlay
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', function() {
            toggleSidebar();
        });
    }

    // Close sidebar when clicking on a link (mobile)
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

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(e) {
        if (window.innerWidth < 1024 && 
            sidebar && 
            sidebar.classList.contains('open') &&
            !sidebar.contains(e.target) && 
            e.target !== sidebarToggle &&
            !sidebarToggle.contains(e.target)) {
            toggleSidebar();
        }
    });

    // Handle window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth >= 1024) {
            // On desktop (lg and above), remove overlay
            if (sidebarOverlay) sidebarOverlay.classList.remove('open');
        } else {
            // On mobile, ensure overlay matches sidebar state
            if (sidebar && sidebar.classList.contains('open')) {
                if (sidebarOverlay) sidebarOverlay.classList.add('open');
            }
        }
    });

    // Initialize sidebar state based on screen size
    document.addEventListener('DOMContentLoaded', function() {
        // Start with sidebar closed on all screens (matching admin dashboard)
        if (sidebar) sidebar.classList.remove('open');
        if (mainContent) mainContent.classList.remove('sidebar-open');
        if (sidebarOverlay) sidebarOverlay.classList.remove('open');
    });

    // REST OF YOUR EXISTING JAVASCRIPT CODE (keep all your modal functions)
    // Show remove student modal
    function showRemoveStudentModal(studentId, studentName) {
        const modal = document.getElementById('removeStudentModal');
        document.getElementById('studentId').value = studentId;
        document.getElementById('studentNameText').textContent = `Remove ${studentName} from section?`;
        modal.classList.add('active');
    }
    
    // Show remove teacher modal
    function showRemoveTeacherModal(teacherId, teacherName) {
        const modal = document.getElementById('removeTeacherModal');
        document.getElementById('teacherId').value = teacherId;
        document.getElementById('teacherNameText').textContent = `Remove ${teacherName} from section?`;
        modal.classList.add('active');
    }
    
    // Show edit seats modal
    function showEditSeatsModal(sectionId, currentSeats) {
        const modal = document.getElementById('editSeatsModal');
        document.getElementById('sectionId').value = sectionId;
        document.getElementById('totalSeats').value = currentSeats;
        
        // Find the row with this section ID
        const row = Array.from(document.querySelectorAll('tr')).find(tr => {
            const editBtn = tr.querySelector(`button[onclick*="showEditSeatsModal(${sectionId}"]`);
            return editBtn !== null;
        });
        
        if (row) {
            // Get the assigned students count (6th column)
            const assignedCell = row.cells[5]; // 6th column (0-based index)
            if (assignedCell) {
                const span = assignedCell.querySelector('span');
                if (span) {
                    const assignedStudents = parseInt(span.textContent) || 0;
                    document.getElementById('currentStudents').textContent = assignedStudents;
                    document.getElementById('totalSeats').min = assignedStudents;
                }
            }
        }
        
        modal.classList.add('active');
    }
    
    // Close modal
    function closeModal(modalId) {
        const modal = document.getElementById(modalId);
        modal.classList.remove('active');
    }
    
    // Close modal when clicking outside
    document.addEventListener('click', (e) => {
        if (e.target.classList.contains('modal-overlay')) {
            e.target.classList.remove('active');
        }
    });
    
    // Form validation for seats
    document.getElementById('editSeatsForm')?.addEventListener('submit', function(e) {
        const totalSeats = parseInt(document.getElementById('totalSeats').value);
        const currentStudents = parseInt(document.getElementById('currentStudents').textContent);
        
        if (totalSeats < currentStudents) {
            e.preventDefault();
            alert(`Error: Total seats (${totalSeats}) cannot be less than currently assigned students (${currentStudents})`);
        }
    });
    
    // Auto-hide alerts after 5 seconds
    setTimeout(() => {
        const alerts = document.querySelectorAll('.bg-emerald-50, .bg-rose-50');
        alerts.forEach(alert => {
            alert.style.transition = 'opacity 0.3s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        });
    }, 5000);
    
    // AJAX functions for loading courses and sections
    function loadCourses(department) {
        const courseSelect = document.getElementById('courseSelect');
        const sectionSelect = document.getElementById('sectionSelect');
        
        // Reset dependent selects
        courseSelect.innerHTML = '<option value="">Select Course</option>';
        courseSelect.disabled = true;
        sectionSelect.innerHTML = '<option value="">Select Section</option>';
        sectionSelect.disabled = true;
        
        if (!department) {
            // Submit form to clear results
            document.getElementById('searchForm').submit();
            return;
        }
        
        // Show loading
        courseSelect.innerHTML = '<option value="">Loading courses...</option>';
        
        // Submit the form to load courses
        document.getElementById('searchForm').submit();
    }
    
    function loadSections(courseCode) {
        const sectionSelect = document.getElementById('sectionSelect');
        
        // Reset section select
        sectionSelect.innerHTML = '<option value="">Select Section</option>';
        sectionSelect.disabled = true;
        
        if (!courseCode) {
            // Submit form to clear results
            document.getElementById('searchForm').submit();
            return;
        }
        
        // Show loading
        sectionSelect.innerHTML = '<option value="">Loading sections...</option>';
        
        // Submit the form to load sections
        document.getElementById('searchForm').submit();
    }
    
    // Initialize form with current selections
    document.addEventListener('DOMContentLoaded', function() {
        // If department is selected, ensure course select is enabled
        const deptSelect = document.getElementById('departmentSelect');
        const courseSelect = document.getElementById('courseSelect');
        const sectionSelect = document.getElementById('sectionSelect');
        
        if (deptSelect.value && courseSelect.options.length > 1) {
            courseSelect.disabled = false;
        }
        
        if (courseSelect.value && sectionSelect.options.length > 1) {
            sectionSelect.disabled = false;
        }
    });
</script>
</body>
</html>