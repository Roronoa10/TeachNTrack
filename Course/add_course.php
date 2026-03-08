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
$section_names = [];

// Fetch all semesters for dropdown
$semesters = [];
try {
    $stmt = $conn->prepare("SELECT id, term, start_date, end_date FROM semesters ORDER BY start_date DESC");
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $semesters[] = $row;
    }
} catch (Exception $e) {
    $error = "Error loading semesters: " . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $course_code = trim($_POST['course_code']);
    $course_name = trim($_POST['course_name']);
    $department = trim($_POST['department']);
    $course_type = trim($_POST['course_type']);
    $section_count = intval($_POST['section_count']);
    $total_seats = intval($_POST['total_seats']);
    $semester_id = isset($_POST['semester_id']) ? (int)$_POST['semester_id'] : null;

    if (empty($course_code) || empty($course_name) || empty($department) || empty($course_type) || $section_count < 1 || $total_seats < 1) {
        $error = "Please fill all fields correctly!";
    } else {
        try {
            $conn->begin_transaction();

            // Insert course
            $stmt = $conn->prepare("INSERT INTO courses (course_code, course_name, department, course_type, semester_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssi", $course_code, $course_name, $department, $course_type, $semester_id);
            $stmt->execute();

            $section_names = [];

            for ($i = 1; $i <= $section_count; $i++) {
                $section_name = "D" . $i;
                $section_names[] = $section_name;

                // Insert section with proper initialization
                $assigned_teacher_id = null;
                $total_student_assign = 0;
                $seat_left = $total_seats;
                $stmt = $conn->prepare("INSERT INTO sections (course_code, section_name, total_seats, assigned_teacher_id, total_student_assign, seat_left) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssiiii", $course_code, $section_name, $total_seats, $assigned_teacher_id, $total_student_assign, $seat_left);
                $stmt->execute();
            }

            // Insert class schedules for each selected day and section
            if (!empty($_POST['class_days']) && isset($_POST['class_time_start']) && isset($_POST['class_time_end'])) {
                $class_days = $_POST['class_days'];
                $start_times = $_POST['class_time_start'];
                $end_times = $_POST['class_time_end'];

                foreach ($class_days as $day) {
                    $start_time = $start_times[$day] ?? null;
                    $end_time = $end_times[$day] ?? null;

                    if ($start_time && $end_time) {
                        foreach ($section_names as $section_name) {
                            $stmt = $conn->prepare("INSERT INTO section_schedule (course_code, section_name, class_day, start_time, end_time) VALUES (?, ?, ?, ?, ?)");
                            $stmt->bind_param("sssss", $course_code, $section_name, $day, $start_time, $end_time);
                            $stmt->execute();
                        }
                    }
                }
            }

            $conn->commit();
            $success = "Course and $section_count sections created successfully!";
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            $error = "Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Add New Course - Admin Panel</title>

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
                <h1 class="text-2xl lg:text-3xl font-bold text-slate-800">Add New Course</h1>
                <p class="text-slate-600 mt-1">Create a course with full control in one powerful form</p>
            </div>
        </div>

        <!-- Alerts -->
        <?php if (!empty($error)): ?>
            <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-start animate-slideIn">
                <i class="fas fa-exclamation-triangle mt-0.5 mr-3 text-rose-600"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-start animate-slideIn">
                <i class="fas fa-check-circle mt-0.5 mr-3 text-emerald-600"></i>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>

        <!-- Form -->
        <div class="max-w-4xl mx-auto">
            <form id="courseForm" method="post" class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8 transition-all duration-300 hover:shadow-md">
                <div class="space-y-8">
                    <!-- Semester -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-3 flex items-center gap-2">
                            <i class="fas fa-calendar text-violet-600"></i>
                            Semester *
                        </label>
                        <select name="semester_id" required 
                            class="w-full px-4 py-3.5 border border-slate-300 rounded-xl focus:outline-none input-focus transition">
                            <option value="">Select Semester</option>
                            <?php foreach ($semesters as $sem): ?>
                                <option value="<?= $sem['id'] ?>">
                                    <?= htmlspecialchars($sem['term']) ?> 
                                    (<?= date('M d', strtotime($sem['start_date'])) ?> 
                                    to <?= date('M d, Y', strtotime($sem['end_date'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Course Code & Department -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-slate-800 mb-3 flex items-center gap-2">
                                <i class="fas fa-code text-violet-600"></i>
                                Course Code *
                            </label>
                            <input type="text" name="course_code" required minlength="3" maxlength="10"
                                class="w-full px-4 py-3.5 border border-slate-300 rounded-xl focus:outline-none input-focus transition"
                                placeholder="e.g. CSE201">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-800 mb-3 flex items-center gap-2">
                                <i class="fas fa-building text-violet-600"></i>
                                Department *
                            </label>
                            <select name="department" required 
                                class="w-full px-4 py-3.5 border border-slate-300 rounded-xl focus:outline-none input-focus transition">
                                <option value="">Select Department</option>
                                <option value="CSE">Computer Science & Engineering</option>
                                <option value="EEE">Electrical & Electronic Engineering</option>
                                <option value="BBA">Business Administration</option>
                                <option value="ENG">English</option>
                            </select>
                        </div>
                    </div>

                    <!-- Course Name & Type -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-slate-800 mb-3 flex items-center gap-2">
                                <i class="fas fa-book text-violet-600"></i>
                                Course Name *
                            </label>
                            <input type="text" name="course_name" required minlength="5"
                                class="w-full px-4 py-3.5 border border-slate-300 rounded-xl focus:outline-none input-focus transition"
                                placeholder="e.g. Data Structures">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-800 mb-3 flex items-center gap-2">
                                <i class="fas fa-tag text-violet-600"></i>
                                Course Type *
                            </label>
                            <select name="course_type" required 
                                class="w-full px-4 py-3.5 border border-slate-300 rounded-xl focus:outline-none input-focus transition">
                                <option value="">Select Type</option>
                                <option value="Theory">Theory</option>
                                <option value="Lab">Lab</option>
                            </select>
                        </div>
                    </div>

                    <!-- Sections & Seats -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-slate-800 mb-3 flex items-center gap-2">
                                <i class="fas fa-layer-group text-violet-600"></i>
                                Number of Sections *
                            </label>
                            <input type="number" name="section_count" min="1" max="20" value="1" required
                                class="w-full px-4 py-3.5 border border-slate-300 rounded-xl focus:outline-none input-focus transition">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-800 mb-3 flex items-center gap-2">
                                <i class="fas fa-users text-violet-600"></i>
                                Total Seats Per Section *
                            </label>
                            <input type="number" name="total_seats" min="1" max="100" value="40" required
                                class="w-full px-4 py-3.5 border border-slate-300 rounded-xl focus:outline-none input-focus transition">
                        </div>
                    </div>

                    <!-- Class Days -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-4 flex items-center gap-2">
                            <i class="fas fa-calendar-day text-violet-600"></i>
                            Course Class Days
                        </label>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
                            <?php 
                            $days = ["Saturday", "Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday"];
                            foreach ($days as $day): 
                            ?>
                            <label class="flex items-center space-x-3 p-3 bg-slate-50 rounded-lg cursor-pointer group hover:bg-slate-100 transition-colors">
                                <input type="checkbox" name="class_days[]" value="<?= $day ?>" 
                                    onchange="toggleTimeInput('<?= $day ?>')" 
                                    class="h-4 w-4 text-violet-600 rounded focus:ring-violet-400">
                                <span class="text-sm font-medium text-slate-700 group-hover:text-slate-900 transition-colors"><?= $day ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>

                        <div id="day-times" class="space-y-6">
                            <?php foreach ($days as $day): ?>
                            <div id="time_<?= $day ?>" class="hidden bg-slate-50 rounded-xl p-5 border border-slate-200">
                                <h4 class="font-semibold text-slate-800 mb-4 flex items-center gap-2">
                                    <i class="fas fa-clock text-violet-600"></i> <?= $day ?> Schedule
                                </h4>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm text-slate-700 mb-2">Start Time</label>
                                        <input type="time" name="class_time_start[<?= $day ?>]" 
                                            class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none input-focus transition">
                                    </div>
                                    <div>
                                        <label class="block text-sm text-slate-700 mb-2">End Time</label>
                                        <input type="time" name="class_time_end[<?= $day ?>]" 
                                            class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none input-focus transition">
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-6 text-center">
                        <button type="submit" 
                            class="px-10 py-4 bg-violet-500 hover:bg-violet-600 text-white font-semibold rounded-xl shadow-md hover:shadow-lg transform hover:-translate-y-0.5 transition-all duration-300 flex items-center gap-3 mx-auto">
                            <i class="fas fa-plus-circle"></i> 
                            <span>Add Course</span>
                        </button>
                    </div>
                </div>
            </form>

            <!-- Manage Link -->
            <div class="text-center mt-8">
                <a href="edit_course.php" 
                    class="inline-flex items-center gap-2 px-6 py-3 text-slate-700 hover:text-violet-700 font-medium rounded-lg transition-colors bg-white shadow-sm hover:shadow-md border border-slate-200">
                    <i class="fas fa-cog"></i> 
                    <span>Manage Existing Courses</span>
                </a>
            </div>
        </div>
    </main>

    <script>
        function toggleTimeInput(day) {
            const el = document.getElementById("time_" + day);
            if (el) el.classList.toggle("hidden");
        }

        document.getElementById('courseForm').addEventListener('submit', function(e) {
            let valid = true;
            const required = this.querySelectorAll('input[required], select[required]');
            required.forEach(input => {
                if (!input.value.trim()) {
                    input.classList.add('border-rose-400', 'bg-rose-50');
                    valid = false;
                } else {
                    input.classList.remove('border-rose-400', 'bg-rose-50');
                }
            });
            if (!valid) {
                e.preventDefault();
                const alertDiv = document.createElement('div');
                alertDiv.className = 'mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-start animate-slideIn';
                alertDiv.innerHTML = '<i class="fas fa-exclamation-triangle mt-0.5 mr-3 text-rose-600"></i><span>Please fill all required fields.</span>';
                document.querySelector('main').insertBefore(alertDiv, document.querySelector('.max-w-4xl'));
                
                // Scroll to top
                window.scrollTo({ top: 0, behavior: 'smooth' });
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
                // Close sidebar
                sidebar.classList.remove('open');
                mainContent.classList.remove('sidebar-open');
                sidebarOverlay.classList.remove('open');
            } else {
                // Open sidebar
                sidebar.classList.add('open');
                mainContent.classList.add('sidebar-open');
                sidebarOverlay.classList.add('open');
            }
        }

        // Toggle sidebar with button
        sidebarToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            toggleSidebar();
        });

        // Close sidebar when clicking on overlay
        sidebarOverlay.addEventListener('click', function() {
            toggleSidebar();
        });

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
                // On desktop, remove overlay but keep sidebar state
                sidebarOverlay.classList.remove('open');
            } else {
                // On mobile, ensure sidebar is closed by default
                if (sidebar.classList.contains('open')) {
                    sidebarOverlay.classList.add('open');
                }
            }
        });
    </script>
</body>
</html>