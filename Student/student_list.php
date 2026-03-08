<?php
session_start();
include '../connection.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: Admin/admin_login.php");
    exit;
}

// Initialize variables
$search_student_id = '';
$search_department = '';
$department_filter = '';

// Handle search and filter
if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $search_student_id = isset($_GET['student_id']) ? trim($_GET['student_id']) : '';
    $search_department = isset($_GET['department']) ? trim($_GET['department']) : '';
    $department_filter = isset($_GET['dept_filter']) ? trim($_GET['dept_filter']) : '';
}

// Build query
$query = "SELECT * FROM students WHERE approved = 1";
$conditions = [];
$params = [];
$types = '';

// Add search conditions
if (!empty($search_student_id)) {
    $conditions[] = "student_id LIKE ?";
    $params[] = '%' . $search_student_id . '%';
    $types .= 's';
}

if (!empty($search_department)) {
    $conditions[] = "department = ?";
    $params[] = $search_department;
    $types .= 's';
}

// Add department filter
if (!empty($department_filter)) {
    $conditions[] = "department = ?";
    $params[] = $department_filter;
    $types .= 's';
}

// Combine conditions
if (!empty($conditions)) {
    $query .= " AND " . implode(" AND ", $conditions);
}

// Get all departments for filter links
$dept_query = $conn->query("SELECT DISTINCT department FROM students WHERE approved = 1 ORDER BY department");
$departments = $dept_query->fetch_all(MYSQLI_ASSOC);

// Get students
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$students = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Student List - StudentWall</title>
    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font: Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            overflow-x: hidden;
        }
        .input-focus:focus {
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.3);
            border-color: #8B5CF6;
        }
        /* Sidebar styles — identical to dashboard */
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
    </style>
</head>
<body class="min-h-screen">
    <!-- Mobile Overlay -->
    <div id="sidebarOverlay" class="sidebar-overlay lg:hidden"></div>

    <!-- Sidebar -->
    <?php include '../Sidebar/admin_sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content min-h-screen p-6">
        <!-- Header -->
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl lg:text-3xl font-bold text-slate-800">
                    <i class="fas fa-user-graduate text-violet-600 mr-2"></i>
                    Student List
                </h1>
                <p class="text-slate-600 mt-1">View and manage all approved students</p>
            </div>
            <button id="sidebarToggle" class="lg:hidden p-2 rounded-lg bg-slate-800 text-white">
                <i class="fas fa-bars"></i>
            </button>
        </div>

        <!-- Search Section -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 mb-6">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-800 mb-2">Student ID</label>
                    <input type="text" name="student_id" value="<?= htmlspecialchars($search_student_id) ?>" 
                           placeholder="Enter student ID"
                           class="w-full px-4 py-2.5 border border-slate-300 rounded-lg focus:outline-none input-focus">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-800 mb-2">Department</label>
                    <select name="department" class="w-full px-4 py-2.5 border border-slate-300 rounded-lg focus:outline-none input-focus">
                        <option value="">All Departments</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?= htmlspecialchars($dept['department']) ?>" 
                                    <?= $search_department == $dept['department'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dept['department']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full btn btn-primary">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>
            </form>
        </div>

        <!-- Department Filter Links -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 mb-6">
            <h3 class="text-lg font-semibold text-slate-800 mb-3">Filter by Department:</h3>
            <div class="flex flex-wrap gap-2">
                <a href="student_list.php" 
                   class="px-4 py-2 rounded-lg <?= empty($department_filter) ? 'bg-violet-100 text-violet-700 font-medium' : 'bg-slate-100 text-slate-700' ?>">
                    All
                </a>
                <?php foreach ($departments as $dept): ?>
                    <a href="student_list.php?dept_filter=<?= urlencode($dept['department']) ?>" 
                       class="px-4 py-2 rounded-lg <?= $department_filter == $dept['department'] ? 'bg-violet-100 text-violet-700 font-medium' : 'bg-slate-100 text-slate-700' ?>">
                        <?= htmlspecialchars($dept['department']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Students Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-violet-500 text-white">
                            <th class="text-left py-3 px-4 font-semibold">Student</th>
                            <th class="text-left py-3 px-4 font-semibold">Department</th>
                            <th class="text-left py-3 px-4 font-semibold">Email</th>
                            <th class="text-left py-3 px-4 font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($students->num_rows > 0): ?>
                            <?php while($student = $students->fetch_assoc()): ?>
                            <tr class="border-b border-slate-200 hover:bg-slate-50 transition">
                                <td class="py-4 px-4">
                                    <div class="flex items-center gap-3">
                                        <img src="../photo_fetch.php?id=<?= urlencode($student['student_id']) ?>&type=student&t=<?= time() ?>" 
                                             alt="<?= htmlspecialchars($student['name']) ?>"
                                             class="avatar-img"
                                             onerror="this.src='../Images/default_student.png'">
                                        <div>
                                            <div class="font-semibold text-slate-800"><?= htmlspecialchars($student['name']) ?></div>
                                            <div class="text-sm text-slate-600"><?= htmlspecialchars($student['student_id']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 px-4"><?= htmlspecialchars($student['department']) ?></td>
                                <td class="py-4 px-4"><?= htmlspecialchars($student['email']) ?></td>
                                <td class="py-4 px-4">
                                    <a href="my_account.php?student_id=<?= urlencode($student['student_id']) ?>" 
                                       class="btn btn-primary text-sm">
                                        <i class="fas fa-edit"></i> View & Edit
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="py-12 text-center text-slate-500">
                                    <i class="fas fa-user-graduate fa-2x mb-3"></i><br>
                                    No students found matching your criteria.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- JavaScript: Sidebar Toggle (identical to dashboard) -->
    <script>
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        function toggleSidebar() {
            const isOpen = sidebar?.classList.contains('open');
            if (isOpen) {
                sidebar.classList.remove('open');
                mainContent.classList.remove('sidebar-open');
                sidebarOverlay?.classList.remove('open');
            } else {
                sidebar?.classList.add('open');
                mainContent.classList.add('sidebar-open');
                sidebarOverlay?.classList.add('open');
            }
        }

        sidebarToggle?.addEventListener('click', (e) => {
            e.stopPropagation();
            toggleSidebar();
        });

        sidebarOverlay?.addEventListener('click', toggleSidebar);

        document.querySelectorAll('#sidebar a').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 1024) toggleSidebar();
            });
        });

        document.addEventListener('click', (e) => {
            if (window.innerWidth < 1024 && sidebar?.classList.contains('open') &&
                !sidebar.contains(e.target) && e.target !== sidebarToggle && !sidebarToggle?.contains(e.target)) {
                toggleSidebar();
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 1024) {
                sidebarOverlay?.classList.remove('open');
            } else if (sidebar?.classList.contains('open')) {
                sidebarOverlay?.classList.add('open');
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            sidebar?.classList.remove('open');
            mainContent?.classList.remove('sidebar-open');
            sidebarOverlay?.classList.remove('open');
        });
    </script>
</body>
</html>