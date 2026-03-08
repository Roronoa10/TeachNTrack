<?php
session_start();
include '../connection.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Course Management - Admin Panel</title>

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
                        rose: '#F43F5E',
                        roseLight: '#FFE4E6',
                        emerald: '#10B981',
                        emeraldLight: '#D1FAE5',
                        slate: '#475569',
                        slateLight: '#F8FAFC'
                    }
                }
            }
        }
    </script>
    <style>
        .course-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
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
        <div class="flex items-center gap-4 mb-8">
            <button id="sidebarToggle" class="p-3 rounded-lg bg-white shadow-md hover:bg-slate-100 transition-all">
                <i class="fas fa-bars text-slate-700 text-lg"></i>
            </button>
            <div>
                <h1 class="text-2xl lg:text-3xl font-bold text-slate-800">Course Management</h1>
                <p class="text-slate-600">Manage all courses and curriculum efficiently</p>
            </div>
        </div>

        <!-- Course Management Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- Add Course -->
            <a href="add_course.php" class="course-card bg-white rounded-2xl shadow-sm border border-slate-200 p-6 group hover:border-violet-300 transition-all">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 bg-emeraldLight rounded-xl flex items-center justify-center group-hover:bg-emerald-100 transition-colors">
                        <i class="fas fa-plus-circle text-emerald-600 text-2xl"></i>
                    </div>
                    <div class="flex-1">
                        <h3 class="font-semibold text-slate-800 group-hover:text-emerald-700 transition-colors">
                            Courses
                        </h3>
                        <p class="text-sm text-slate-600 mt-1">Manage courses and curriculum</p>
                    </div>
                    <i class="fas fa-chevron-right text-slate-400 group-hover:text-emerald-600 transition-colors text-lg"></i>
                </div>
                <div class="card-hover mt-4">
                    <span class="text-sm text-slate-600">Manage Courses <i class="fas fa-arrow-right ml-1"></i></span>
                </div>
            </a>

            <!-- Assign Course -->
            <a href="assaign_course.php" class="course-card bg-white rounded-2xl shadow-sm border border-slate-200 p-6 group hover:border-amber-300 transition-all">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 bg-amberLight rounded-xl flex items-center justify-center group-hover:bg-amber-100 transition-colors">
                        <i class="fas fa-tasks text-amber-600 text-2xl"></i>
                    </div>
                    <div class="flex-1">
                        <h3 class="font-semibold text-slate-800 group-hover:text-amber-700 transition-colors">
                            Courses Assign
                        </h3>
                        <p class="text-sm text-slate-600 mt-1">Assign courses to teachers and students</p>
                    </div>
                    <i class="fas fa-chevron-right text-slate-400 group-hover:text-amber-600 transition-colors text-lg"></i>
                </div>
                <div class="card-hover mt-4">
                    <span class="text-sm text-slate-600">Assign Courses <i class="fas fa-arrow-right ml-1"></i></span>
                </div>
            </a>

            <!-- Edit Course -->
            <a href="edit_course.php" class="course-card bg-white rounded-2xl shadow-sm border border-slate-200 p-6 group hover:border-violet-300 transition-all">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 bg-violet-50 rounded-xl flex items-center justify-center group-hover:bg-violet-100 transition-colors">
                        <i class="fas fa-edit text-violet-600 text-2xl"></i>
                    </div>
                    <div class="flex-1">
                        <h3 class="font-semibold text-slate-800 group-hover:text-violet-700 transition-colors">
                            Edit Courses
                        </h3>
                        <p class="text-sm text-slate-600 mt-1">Modify existing course information</p>
                    </div>
                    <i class="fas fa-chevron-right text-slate-400 group-hover:text-violet-600 transition-colors text-lg"></i>
                </div>
                <div class="card-hover mt-4">
                    <span class="text-sm text-slate-600">Edit <i class="fas fa-arrow-right ml-1"></i></span>
                </div>
            </a>



            <!-- Edit section -->
            <a href="edit_sections.php" class="course-card bg-white rounded-2xl shadow-sm border border-slate-200 p-6 group hover:border-violet-300 transition-all">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 bg-violet-50 rounded-xl flex items-center justify-center group-hover:bg-violet-100 transition-colors">
                        <i class="fas fa-edit text-violet-600 text-2xl"></i>
                    </div>
                    <div class="flex-1">
                        <h3 class="font-semibold text-slate-800 group-hover:text-violet-700 transition-colors">
                            Edit Sections
                        </h3>
                        <p class="text-sm text-slate-600 mt-1">Modify existing Section(Users)</p>
                    </div>
                    <i class="fas fa-chevron-right text-slate-400 group-hover:text-violet-600 transition-colors text-lg"></i>
                </div>
                <div class="card-hover mt-4">
                    <span class="text-sm text-slate-600">Edit <i class="fas fa-arrow-right ml-1"></i></span>
                </div>
            </a>


        </div>
    </main>

    <script>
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