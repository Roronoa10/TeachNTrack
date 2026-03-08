<?php
// Ensure session is active
if (!isset($_SESSION['user_id'])) {
    header("Location: ../Initial/login.php");
    exit;
}

// Get unread notification count
$unread_count = 0;
if (isset($_SESSION['user_id']) && isset($_SESSION['user_type'])) {
    $user_id = $_SESSION['user_id'];
    $user_role = strtolower($_SESSION['user_type']);
    $count_stmt = $conn->prepare("SELECT COUNT(*) as unread_count FROM notifications WHERE user_id = ? AND LOWER(role) = ? AND is_read = 0");
    $count_stmt->bind_param("ss", $user_id, $user_role);
    $count_stmt->execute();
    $result = $count_stmt->get_result();
    $unread_data = $result->fetch_assoc();
    $unread_count = $unread_data['unread_count'] ?? 0;
    $count_stmt->close();
}

// Helper: check active state
function isActive($paths) {
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $current = basename($_SERVER['PHP_SELF']);
    if (is_array($paths)) {
        foreach ($paths as $p) {
            if ($current === $p || strpos($uri, $p) !== false) return true;
        }
    } else {
        if ($current === $paths || strpos($uri, $paths) !== false) return true;
    }
    return false;
}
?>

<!-- Tailwind + Font Awesome -->
<style>
  /* Enable smooth height transition for submenu */
  .submenu-container {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.35s cubic-bezier(0.25, 0.46, 0.45, 0.94);
  }
  .submenu-container.open {
    max-height: 300px; /* Adjust if you add more items */
  }
</style>

<aside class="fixed left-0 top-0 h-screen w-64 bg-white/85 backdrop-blur-md border-r border-gray-200/60 overflow-y-auto z-40">
  <!-- Header -->
  <div class="p-6 pb-4 border-b border-gray-200/50 text-center">
    <div class="flex items-center justify-center gap-2.5 mb-5">
      
      <span class="text-lg font-bold text-gray-800">Teacher Panel</span>
    </div>

    <div class="flex flex-col items-center gap-3">
      <div class="relative">
        <?php if (!empty($_SESSION['photo']) && file_exists($_SESSION['photo'])): ?>
          <img src="<?= htmlspecialchars($_SESSION['photo']) ?>" 
               alt="Teacher Photo" 
               class="w-16 h-16 rounded-full object-cover border-2 border-white shadow-sm" />
        <?php else: ?>
          <div class="w-16 h-16 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center text-white text-xl">
            <i class="fas fa-user-tie"></i>
          </div>
        <?php endif; ?>
      </div>
      <div class="text-sm font-semibold text-gray-800 max-w-[160px] truncate">
        <?= htmlspecialchars($_SESSION['name']) ?>
      </div>
    </div>
  </div>

  <!-- Navigation -->
  <nav class="p-3 space-y-1.5">
    <!-- Dashboard -->
    <a href="teacher_dashboard.php" 
       class="flex items-center gap-3.5 px-4 py-3 rounded-xl transition-all duration-200 text-gray-700 hover:bg-blue-50 hover:text-blue-700 font-medium
              <?= isActive('teacher_dashboard.php') ? 'bg-blue-50 text-blue-700' : '' ?>">
      <i class="fas fa-tachometer-alt w-5 text-center text-blue-600"></i>
      <span>Dashboard</span>
    </a>

    <!-- Teaching Section -->
    <div class="nav-parent group"
         onmouseenter="this.querySelector('.submenu-container').classList.add('open')"
         onmouseleave="this.querySelector('.submenu-container').classList.remove('open')">
      <div class="flex items-center justify-between w-full px-4 py-3 rounded-xl cursor-pointer transition-all duration-200 text-gray-700 hover:bg-blue-50 hover:text-blue-700 font-medium">
        <div class="flex items-center gap-3.5">
          <i class="fas fa-chalkboard w-5 text-center text-blue-600 group-hover:text-blue-700"></i>
          <span>Teaching</span>
        </div>
        <i class="fas fa-chevron-down text-gray-400 transition-transform duration-200 group-hover:text-blue-600"></i>
      </div>
      <div class="submenu-container overflow-hidden">
        <div class="ml-2 mt-1 space-y-1">
          <a href="../Course/manage_course.php" 
             class="block px-4 py-2.5 pl-12 text-sm rounded-lg transition-all <?= isActive('manage_course.php') ? 'text-blue-700 font-medium' : 'text-gray-600 hover:text-blue-600' ?>">
            Manage Courses
          </a>
          <a href="teacher_schedule.php" 
             class="block px-4 py-2.5 pl-12 text-sm rounded-lg transition-all <?= isActive('teacher_schedule.php') ? 'text-blue-700 font-medium' : 'text-gray-600 hover:text-blue-600' ?>">
            Teaching Schedule
          </a>
          <a href="../Super_Calender/super_calender.php" 
             class="block px-4 py-2.5 pl-12 text-sm rounded-lg transition-all <?= isActive('calender_courses.php') ? 'text-blue-700 font-medium' : 'text-gray-600 hover:text-blue-600' ?>">
            Super Calendar
          </a>
        </div>
      </div>
    </div>

    <!-- Evaluation Section -->
    <div class="nav-parent group"
         onmouseenter="this.querySelector('.submenu-container').classList.add('open')"
         onmouseleave="this.querySelector('.submenu-container').classList.remove('open')">
      <div class="flex items-center justify-between w-full px-4 py-3 rounded-xl cursor-pointer transition-all duration-200 text-gray-700 hover:bg-blue-50 hover:text-blue-700 font-medium">
        <div class="flex items-center gap-3.5">
          <i class="fas fa-clipboard-check w-5 text-center text-blue-600 group-hover:text-blue-700"></i>
          <span>Evaluation</span>
        </div>
        <i class="fas fa-chevron-down text-gray-400 transition-transform duration-200 group-hover:text-blue-600"></i>
      </div>
      <div class="submenu-container overflow-hidden">
        <div class="ml-2 mt-1 space-y-1">
          <a href="../Result/result_courses.php" 
             class="block px-4 py-2.5 pl-12 text-sm rounded-lg transition-all <?= isActive('result_courses.php') ? 'text-blue-700 font-medium' : 'text-gray-600 hover:text-blue-600' ?>">
            Grade Submissions
          </a>
          <a href="../Attendance/attendence_courses.php" 
             class="block px-4 py-2.5 pl-12 text-sm rounded-lg transition-all <?= isActive('attendence_courses.php') ? 'text-blue-700 font-medium' : 'text-gray-600 hover:text-blue-600' ?>">
            Attendance
          </a>
          <a href="../Absent/requests.php" 
             class="block px-4 py-2.5 pl-12 text-sm rounded-lg transition-all <?= isActive('absent_courses.php') ? 'text-blue-700 font-medium' : 'text-gray-600 hover:text-blue-600' ?>">
            Absent Requests
          </a>
        </div>
      </div>
    </div>

    <!-- Student Progress -->
    <a href="../Student_Progress/student_progress_courses.php" 
       class="flex items-center gap-3.5 px-4 py-3 rounded-xl transition-all duration-200 text-gray-700 hover:bg-blue-50 hover:text-blue-700 font-medium
              <?= isActive(['student_progress', 'student_progress_courses.php']) ? 'bg-blue-50 text-blue-700' : '' ?>">
      <i class="fas fa-chart-line w-5 text-center text-blue-600"></i>
      <span>Student Progress</span>
    </a>

    <!-- Messages -->
    <a href="../Messege/messege_courses.php" 
       class="flex items-center gap-3.5 px-4 py-3 rounded-xl transition-all duration-200 text-gray-700 hover:bg-blue-50 hover:text-blue-700 font-medium
              <?= isActive(['messege', 'messege_courses.php']) ? 'bg-blue-50 text-blue-700' : '' ?>">
      <i class="fas fa-comments w-5 text-center text-blue-600"></i>
      <span>Messages</span>
    </a>

    <!-- Notifications -->
    <a href="../Notifications/notifications.php" 
       class="flex items-center gap-3.5 px-4 py-3 rounded-xl transition-all duration-200 relative text-gray-700 hover:bg-blue-50 hover:text-blue-700 font-medium
              <?= isActive('notifications.php') ? 'bg-blue-50 text-blue-700' : '' ?>">
      <i class="fas fa-bell w-5 text-center text-blue-600"></i>
      <span>Notifications</span>
      <?php if ($unread_count > 0): ?>
        <span class="absolute right-4 flex items-center justify-center w-5 h-5 text-[10px] font-bold text-white bg-red-500 rounded-full"><?= $unread_count ?></span>
      <?php endif; ?>
    </a>

    <!-- My Account -->
    <a href="my_account.php" 
       class="flex items-center gap-3.5 px-4 py-3 rounded-xl transition-all duration-200 text-gray-700 hover:bg-blue-50 hover:text-blue-700 font-medium
              <?= isActive('my_account.php') ? 'bg-blue-50 text-blue-700' : '' ?>">
      <i class="fas fa-user-cog w-5 text-center text-blue-600"></i>
      <span>My Account</span>
    </a>

    <!-- Logout -->
    <a href="../Initial/logout.php" 
       class="flex items-center gap-3.5 px-4 py-3 rounded-xl transition-all duration-200 text-gray-700 hover:bg-red-50 hover:text-red-600 font-medium mt-2">
      <i class="fas fa-sign-out-alt w-5 text-center text-red-600"></i>
      <span>Logout</span>
    </a>
  </nav>
</aside>