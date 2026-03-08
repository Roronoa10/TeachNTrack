<?php
// Get counts only if not already set
if (!isset($teacher_count)) {
    $teacher_count = $conn->query("SELECT COUNT(*) FROM teachers WHERE approved = 0")->fetch_row()[0];
}
if (!isset($student_count)) {
    $student_count = $conn->query("SELECT COUNT(*) FROM students WHERE approved = 0")->fetch_row()[0];
}

function isAdminPageActive($page) {
    $current_page = basename($_SERVER['PHP_SELF']);
    return $current_page === $page ? 'bg-violet-50 text-violet-700 border-r-2 border-violet-600' : 'text-slate-700 hover:bg-slate-100';
}

// Check if current page is in any submenu
function isSubmenuActive($pages) {
    $current_page = basename($_SERVER['PHP_SELF']);
    foreach ($pages as $page) {
        if ($current_page === $page) {
            return true;
        }
    }
    return false;
}

$approvalPages = ['teacher_approve.php', 'student_approve.php'];
$managementPages = ['add_course.php', 'course.php', 'teacher_list.php', 'student_list.php'];
$systemPages = ['semister.php', 'setting.php', 'category.php'];
?>

<aside id="sidebar" class="sidebar fixed top-0 left-0 h-full w-64 bg-white shadow-xl">
    <div class="p-6 border-b border-slate-200">
        <!-- Logo -->
        <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 bg-gradient-to-br from-violet-500 to-purple-600 rounded-xl flex items-center justify-center">
                <i class="fas fa-shield-alt text-white text-lg"></i>
            </div>
            <div>
                <h1 class="font-bold text-slate-800 text-lg">Admin Panel</h1>
                <p class="text-xs text-slate-500">Control Center</p>
            </div>
        </div>

        <!-- Admin Info -->
        <div class="flex items-center gap-3 p-3 bg-slate-50 rounded-lg">
            <div class="w-10 h-10 bg-slate-200 rounded-full flex items-center justify-center">
                <i class="fas fa-user-shield text-slate-600"></i>
            </div>
            <div>
                <div class="font-medium text-slate-800 text-sm">Administrator</div>
                <div class="text-xs text-slate-500">Super Admin</div>
            </div>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="p-4 space-y-1 h-[calc(100vh-200px)] overflow-y-auto">
        <!-- Dashboard -->
        <a href="../Admin/admin_dashboard.php" 
           class="flex items-center gap-3 px-4 py-3 rounded-lg transition-all duration-200 <?= isAdminPageActive('admin_dashboard.php') ?>">
            <i class="fas fa-tachometer-alt w-5 text-center text-slate-600"></i>
            <span class="font-medium">Dashboard</span>
        </a>

        <!-- Approval Section -->
        <div class="menu-parent group <?= isSubmenuActive($approvalPages) ? 'active' : '' ?>">
            <div class="flex items-center justify-between w-full px-4 py-3 rounded-lg cursor-pointer transition-all duration-200 
                        text-slate-700 hover:bg-slate-100 hover:text-slate-900 group-hover:bg-violet-50 group-hover:text-violet-700
                        <?= isSubmenuActive($approvalPages) ? 'bg-violet-50 text-violet-700 border-r-2 border-violet-600' : '' ?>">
                <div class="flex items-center gap-3">
                    <i class="fas fa-user-check w-5 text-center text-amber-600 group-hover:text-violet-600"></i>
                    <span class="font-medium">Approvals</span>
                </div>
                <i class="fas fa-chevron-down text-xs text-slate-400 transition-transform duration-300 group-hover:text-violet-600 group-[.active]:rotate-180"></i>
            </div>
            
            <div class="submenu-container overflow-hidden transition-all duration-300 ease-in-out
                        group-hover:max-h-48 group-[.active]:max-h-48 max-h-0">
                <div class="py-2 space-y-1 ml-4 border-l-2 border-slate-200 group-hover:border-violet-300 ml-8">
                    <a href="../Admin/teacher_approve.php" 
                       class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-all duration-200 
                              <?= isAdminPageActive('teacher_approve.php') ? 'bg-violet-100 text-violet-700' : 'text-slate-600 hover:bg-violet-50 hover:text-violet-600' ?>">
                        <i class="fas fa-chalkboard-teacher w-4 text-center text-amber-500"></i>
                        <span class="text-sm font-medium flex-1">Approve Teachers</span>
                        <?php if ($teacher_count > 0): ?>
                            <span class="bg-amber-500 text-white text-xs px-1.5 py-0.5 rounded-full min-w-5 text-center text-[10px]">
                                <?= $teacher_count ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <a href="../Admin/student_approve.php" 
                       class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-all duration-200 
                              <?= isAdminPageActive('student_approve.php') ? 'bg-violet-100 text-violet-700' : 'text-slate-600 hover:bg-violet-50 hover:text-violet-600' ?>">
                        <i class="fas fa-user-graduate w-4 text-center text-rose-500"></i>
                        <span class="text-sm font-medium flex-1">Approve Students</span>
                        <?php if ($student_count > 0): ?>
                            <span class="bg-rose-500 text-white text-xs px-1.5 py-0.5 rounded-full min-w-5 text-center text-[10px]">
                                <?= $student_count ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </div>
            </div>
        </div>

        <!-- Management Section -->
        <div class="menu-parent group <?= isSubmenuActive($managementPages) ? 'active' : '' ?>">
            <div class="flex items-center justify-between w-full px-4 py-3 rounded-lg cursor-pointer transition-all duration-200 
                        text-slate-700 hover:bg-slate-100 hover:text-slate-900 group-hover:bg-violet-50 group-hover:text-violet-700
                        <?= isSubmenuActive($managementPages) ? 'bg-violet-50 text-violet-700 border-r-2 border-violet-600' : '' ?>">
                <div class="flex items-center gap-3">
                    <i class="fas fa-cogs w-5 text-center text-violet-600"></i>
                    <span class="font-medium">Management</span>
                </div>
                <i class="fas fa-chevron-down text-xs text-slate-400 transition-transform duration-300 group-hover:text-violet-600 group-[.active]:rotate-180"></i>
            </div>
            
            <div class="submenu-container overflow-hidden transition-all duration-300 ease-in-out
                        group-hover:max-h-64 group-[.active]:max-h-64 max-h-0">
                <div class="py-2 space-y-1 ml-4 border-l-2 border-slate-200 group-hover:border-violet-300 ml-8">
                    <a href="../Course/add_course.php" 
                       class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-all duration-200 
                              <?= isAdminPageActive('add_course.php') ? 'bg-violet-100 text-violet-700' : 'text-slate-600 hover:bg-violet-50 hover:text-violet-600' ?>">
                        <i class="fas fa-plus-circle w-4 text-center text-violet-500"></i>
                        <span class="text-sm font-medium">Add Course</span>
                    </a>

                    <a href="../Course/course.php" 
                       class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-all duration-200 
                              <?= isAdminPageActive('course.php') ? 'bg-violet-100 text-violet-700' : 'text-slate-600 hover:bg-violet-50 hover:text-violet-600' ?>">
                        <i class="fas fa-book-open w-4 text-center text-violet-500"></i>
                        <span class="text-sm font-medium">Manage Courses</span>
                    </a>

                    <a href="../Teacher/teacher_list.php" 
                       class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-all duration-200 
                              <?= isAdminPageActive('teacher_list.php') ? 'bg-violet-100 text-violet-700' : 'text-slate-600 hover:bg-violet-50 hover:text-violet-600' ?>">
                        <i class="fas fa-users w-4 text-center text-slate-500"></i>
                        <span class="text-sm font-medium">Teachers List</span>
                    </a>

                    <a href="../Student/student_list.php" 
                       class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-all duration-200 
                              <?= isAdminPageActive('student_list.php') ? 'bg-violet-100 text-violet-700' : 'text-slate-600 hover:bg-violet-50 hover:text-violet-600' ?>">
                        <i class="fas fa-user-friends w-4 text-center text-slate-500"></i>
                        <span class="text-sm font-medium">Students List</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- System Section -->
        <div class="menu-parent group <?= isSubmenuActive($systemPages) ? 'active' : '' ?>">
            <div class="flex items-center justify-between w-full px-4 py-3 rounded-lg cursor-pointer transition-all duration-200 
                        text-slate-700 hover:bg-slate-100 hover:text-slate-900 group-hover:bg-violet-50 group-hover:text-violet-700
                        <?= isSubmenuActive($systemPages) ? 'bg-violet-50 text-violet-700 border-r-2 border-violet-600' : '' ?>">
                <div class="flex items-center gap-3">
                    <i class="fas fa-sliders-h w-5 text-center text-slate-600 group-hover:text-violet-600"></i>
                    <span class="font-medium">System</span>
                </div>
                <i class="fas fa-chevron-down text-xs text-slate-400 transition-transform duration-300 group-hover:text-violet-600 group-[.active]:rotate-180"></i>
            </div>
            
            <div class="submenu-container overflow-hidden transition-all duration-300 ease-in-out
                        group-hover:max-h-48 group-[.active]:max-h-48 max-h-0">
                <div class="py-2 space-y-1 ml-4 border-l-2 border-slate-200 group-hover:border-violet-300 ml-8">
                    <a href="../Admin/semister.php" 
                       class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-all duration-200 
                              <?= isAdminPageActive('semister.php') ? 'bg-violet-100 text-violet-700' : 'text-slate-600 hover:bg-violet-50 hover:text-violet-600' ?>">
                        <i class="fas fa-calendar-alt w-4 text-center text-slate-500"></i>
                        <span class="text-sm font-medium">Semester</span>
                    </a>


                    <a href="../Assignment/category.php" 
                       class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-all duration-200 
                              <?= isAdminPageActive('category.php') ? 'bg-violet-100 text-violet-700' : 'text-slate-600 hover:bg-violet-50 hover:text-violet-600' ?>">
                        <i class="fas fa-tasks w-4 text-center text-slate-500"></i>
                        <span class="text-sm font-medium">Assignment</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Logout -->
        <div class="pt-4 mt-4 border-t border-slate-200">
            <a href="../Initial/logout.php" 
               class="flex items-center gap-3 px-4 py-3 rounded-lg transition-all duration-200 text-slate-700 hover:bg-red-50 hover:text-red-600">
                <i class="fas fa-sign-out-alt w-5 text-center text-red-600"></i>
                <span class="font-medium">Logout</span>
            </a>
        </div>
    </nav>
</aside>

<style>
    /* Smooth transitions for submenu */
    .submenu-container {
        transition: max-height 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    /* Parent menu hover effects */
    .menu-parent:hover .submenu-container {
        max-height: 200px;
    }
    
    /* Active state for current page */
    .menu-parent.active .submenu-container {
        max-height: 200px;
    }
    
    /* Submenu item hover effects */
    .submenu-container a {
        position: relative;
        transition: all 0.2s ease-in-out;
    }
    
    .submenu-container a:hover {
        transform: translateX(4px);
    }
    
    /* Chevron rotation */
    .menu-parent.group:hover .fa-chevron-down,
    .menu-parent.active .fa-chevron-down {
        transform: rotate(180deg);
    }
    
    /* Purple background on parent hover */
    .menu-parent.group:hover > div:first-child {
        background-color: rgba(139, 92, 246, 0.1);
        color: #7c3aed;
        border-right: 2px solid #8b5cf6;
    }
</style>