<?php
session_start();
include '../connection.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: Admin/admin_login.php");
    exit;
}

// Get pending counts
$teacher_count = $conn->query("SELECT COUNT(*) FROM teachers WHERE approved = 0")->fetch_row()[0];
$student_count = $conn->query("SELECT COUNT(*) FROM students WHERE approved = 0")->fetch_row()[0];
$total_teachers = $conn->query("SELECT COUNT(*) FROM teachers WHERE approved = 1")->fetch_row()[0];
$total_students = $conn->query("SELECT COUNT(*) FROM students WHERE approved = 1")->fetch_row()[0];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Control Panel - StudentWall</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Poppins', 'sans-serif'] },
                    colors: {
                        primary: '#8B5CF6',        // violet-500
                        primaryLight: '#EDE9FE',   // violet-50
                        primaryDark: '#7C3AED',    // violet-600
                        amber: '#F59E0B',
                        amberLight: '#FEF3C7',
                        rose: '#F43F5E',
                        roseLight: '#FFE4E6',
                        slate: '#475569',
                        slateLight: '#F8FAFC'
                    }
                }
            }
        }
    </script>
    <style>
        body {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            overflow-x: hidden;
        }
        .stat-card {
            transition: all 0.3s ease;
            border-left: 4px solid;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .quick-action-card {
            transition: all 0.3s ease;
            background: white;
            border: 1px solid #e2e8f0;
        }
        .quick-action-card:hover {
            transform: translateY(-3px);
            border-color: #8B5CF6;
            box-shadow: 0 10px 15px -3px rgba(139, 92, 246, 0.1), 0 4px 6px -2px rgba(139, 92, 246, 0.05);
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
<body class="font-sans text-slate-800 min-h-screen">

    <!-- Mobile Overlay -->
    <div id="sidebarOverlay" class="sidebar-overlay fixed inset-0 bg-black bg-opacity-50 lg:hidden"></div>

    <!-- Sidebar -->
    <?php include '../Sidebar/admin_sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content min-h-screen p-6">
        <!-- Header with Toggle Button -->
        <div class="flex items-center gap-4 mb-8">
            <button id="sidebarToggle" class="p-3 rounded-lg bg-white shadow-md hover:bg-slate-100 transition-all">
                <i class="fas fa-bars text-slate-700 text-lg"></i>
            </button>
            <div>
                <h1 class="text-2xl lg:text-3xl font-bold text-slate-800">Admin Control Panel</h1>
                <p class="text-slate-600">Manage your educational platform efficiently</p>
            </div>
        </div>

        <!-- Statistics Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Pending Teachers -->
            <div class="stat-card bg-white rounded-lg p-6 shadow-sm border-l-4 border-amber-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-600">Pending Teachers</p>
                        <p class="text-2xl font-bold text-slate-800 mt-1"><?= $teacher_count ?></p>
                    </div>
                    <div class="w-12 h-12 bg-amberLight rounded-full flex items-center justify-center">
                        <i class="fas fa-chalkboard-teacher text-amber-500 text-xl"></i>
                    </div>
                </div>
                <div class="mt-4">
                    <span class="text-xs font-medium text-amber-600 bg-amber-50 px-2 py-1 rounded-full">
                        Awaiting Approval
                    </span>
                </div>
            </div>

            <!-- Pending Students -->
            <div class="stat-card bg-white rounded-lg p-6 shadow-sm border-l-4 border-rose-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-600">Pending Students</p>
                        <p class="text-2xl font-bold text-slate-800 mt-1"><?= $student_count ?></p>
                    </div>
                    <div class="w-12 h-12 bg-roseLight rounded-full flex items-center justify-center">
                        <i class="fas fa-user-graduate text-rose-500 text-xl"></i>
                    </div>
                </div>
                <div class="mt-4">
                    <span class="text-xs font-medium text-rose-600 bg-rose-50 px-2 py-1 rounded-full">
                        Needs Review
                    </span>
                </div>
            </div>

            <!-- Total Teachers -->
            <div class="stat-card bg-white rounded-lg p-6 shadow-sm border-l-4 border-violet-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-600">Active Teachers</p>
                        <p class="text-2xl font-bold text-slate-800 mt-1"><?= $total_teachers ?></p>
                    </div>
                    <div class="w-12 h-12 bg-violet-50 rounded-full flex items-center justify-center">
                        <i class="fas fa-users text-violet-500 text-xl"></i>
                    </div>
                </div>
                <div class="mt-4">
                    <span class="text-xs font-medium text-violet-600 bg-violet-50 px-2 py-1 rounded-full">
                        Verified
                    </span>
                </div>
            </div>

            <!-- Total Students -->
            <div class="stat-card bg-white rounded-lg p-6 shadow-sm border-l-4 border-slate-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-600">Active Students</p>
                        <p class="text-2xl font-bold text-slate-800 mt-1"><?= $total_students ?></p>
                    </div>
                    <div class="w-12 h-12 bg-slate-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-user-friends text-slate-600 text-xl"></i>
                    </div>
                </div>
                <div class="mt-4">
                    <span class="text-xs font-medium text-slate-600 bg-slate-100 px-2 py-1 rounded-full">
                        Registered
                    </span>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- Approve Teachers -->
            <a href="teacher_approve.php" class="quick-action-card rounded-xl p-6 group">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 bg-amberLight rounded-xl flex items-center justify-center group-hover:bg-amber-100 transition-colors">
                        <i class="fas fa-user-check text-amber-600 text-2xl"></i>
                    </div>
                    <div class="flex-1">
                        <h3 class="font-semibold text-slate-800 group-hover:text-amber-700 transition-colors">
                            Teacher Approvals
                        </h3>
                        <p class="text-sm text-slate-600 mt-1">Review and approve teacher registrations</p>
                    </div>
                    <i class="fas fa-chevron-right text-slate-400 group-hover:text-amber-600 transition-colors"></i>
                </div>
            </a>

            <!-- Approve Students -->
            <a href="student_approve.php" class="quick-action-card rounded-xl p-6 group">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 bg-roseLight rounded-xl flex items-center justify-center group-hover:bg-rose-100 transition-colors">
                        <i class="fas fa-user-graduate text-rose-600 text-2xl"></i>
                    </div>
                    <div class="flex-1">
                        <h3 class="font-semibold text-slate-800 group-hover:text-rose-700 transition-colors">
                            Student Approvals
                        </h3>
                        <p class="text-sm text-slate-600 mt-1">Manage student registration requests</p>
                    </div>
                    <i class="fas fa-chevron-right text-slate-400 group-hover:text-rose-600 transition-colors"></i>
                </div>
            </a>

            <!-- Course Management -->
            <a href="../Course/course.php" class="quick-action-card rounded-xl p-6 group">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 bg-violet-50 rounded-xl flex items-center justify-center group-hover:bg-violet-100 transition-colors">
                        <i class="fas fa-book-open text-violet-600 text-2xl"></i>
                    </div>
                    <div class="flex-1">
                        <h3 class="font-semibold text-slate-800 group-hover:text-violet-700 transition-colors">
                            Course Management
                        </h3>
                        <p class="text-sm text-slate-600 mt-1">Manage all courses and curriculum</p>
                    </div>
                    <i class="fas fa-chevron-right text-slate-400 group-hover:text-violet-600 transition-colors"></i>
                </div>
            </a>

            <!-- User Management -->
            <a href="../Teacher/teacher_list.php" class="quick-action-card rounded-xl p-6 group">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 bg-slate-100 rounded-xl flex items-center justify-center group-hover:bg-slate-200 transition-colors">
                        <i class="fas fa-users-cog text-slate-600 text-2xl"></i>
                    </div>
                    <div class="flex-1">
                        <h3 class="font-semibold text-slate-800 group-hover:text-slate-700 transition-colors">
                            User Management
                        </h3>
                        <p class="text-sm text-slate-600 mt-1">Manage teachers and students</p>
                    </div>
                    <i class="fas fa-chevron-right text-slate-400 group-hover:text-slate-600 transition-colors"></i>
                </div>
            </a>

            <!-- System Settings -->
            <a href="semister.php" class="quick-action-card rounded-xl p-6 group">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 bg-slate-100 rounded-xl flex items-center justify-center group-hover:bg-slate-200 transition-colors">
                        <i class="fas fa-cogs text-slate-600 text-2xl"></i>
                    </div>
                    <div class="flex-1">
                        <h3 class="font-semibold text-slate-800 group-hover:text-slate-700 transition-colors">
                            Work Semister
                        </h3>
                        <p class="text-sm text-slate-600 mt-1">Semister settings</p>
                    </div>
                    <i class="fas fa-chevron-right text-slate-400 group-hover:text-slate-600 transition-colors"></i>
                </div>
            </a>

            <!-- Assignment Center -->
            <a href="../Assignment/category.php" class="quick-action-card rounded-xl p-6 group">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 bg-amberLight rounded-xl flex items-center justify-center group-hover:bg-amber-100 transition-colors">
                        <i class="fas fa-tasks text-amber-600 text-2xl"></i>
                    </div>
                    <div class="flex-1">
                        <h3 class="font-semibold text-slate-800 group-hover:text-amber-700 transition-colors">
                            Assignment Center
                        </h3>
                        <p class="text-sm text-slate-600 mt-1">Manage assignment categories</p>
                    </div>
                    <i class="fas fa-chevron-right text-slate-400 group-hover:text-amber-600 transition-colors"></i>
                </div>
            </a>


            <a href="../Super_Calender/extra_types.php" class="quick-action-card rounded-xl p-6 group">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 bg-amberLight rounded-xl flex items-center justify-center group-hover:bg-amber-100 transition-colors">
                        <i class="fas fa-tasks text-amber-600 text-2xl"></i>
                    </div>
                    <div class="flex-1">
                        <h3 class="font-semibold text-slate-800 group-hover:text-amber-700 transition-colors">
                        Extention Center
                        </h3>
                        <p class="text-sm text-slate-600 mt-1">Manage Academic Extension Type</p>
                    </div>
                    <i class="fas fa-chevron-right text-slate-400 group-hover:text-amber-600 transition-colors"></i>
                </div>
            </a>

        </div>
    </main>

    <script>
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

            <a href="../test.php">Hello</a>
            
</body>
</html>