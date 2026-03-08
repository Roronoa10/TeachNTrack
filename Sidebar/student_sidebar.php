<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../connection.php';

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

function isPageActive($paths) {
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $current = basename($_SERVER['PHP_SELF']);
    if (is_array($paths)) {
        foreach ($paths as $path) {
            if ($current === $path || strpos($uri, $path) !== false) return true;
        }
    } else {
        if ($current === $paths || strpos($uri, $paths) !== false) return true;
    }
    return false;
}

$learningActive = isPageActive(['manage_course_student.php', 'student_schedule.php', 'super_calender_student.php']);
$progressActive = isPageActive(['student_attendance.php', 'absent_courses.php', 'results_student.php', 'student_progress.php']);
$communicationActive = isPageActive(['messege_courses.php', 'notifications.php']);
?>

<!-- Add smooth transition for height -->
<style>
  .submenu-container {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
  }
  .menu-parent:hover .submenu-container,
  .menu-parent.active .submenu-container {
    max-height: 500px; /* adjust if you add more items */
  }
  .submenu-container > div {
    padding-left: 0.5rem;
    margin-top: 0.5rem;
  }
  .submenu-link {
    display: block;
    padding: 0.625rem 1rem 0.625rem 3rem;
    font-size: 0.875rem;
    border-radius: 0.5rem;
    transition: all 0.2s ease;
  }
  .submenu-link:hover {
    background: rgba(16, 185, 129, 0.1);
    color: #047857;
  }
</style>

<aside class="h-full w-64 bg-white/85 backdrop-blur-md border-r border-emerald-200/50 overflow-y-auto">
  <!-- Header -->
  <div class="p-5 border-b border-emerald-100/50">
    <div class="flex items-center justify-center gap-2.5 mb-5">
      
      <span class="text-lg font-bold text-gray-800">Student Panel</span>
    </div>

    <div class="flex flex-col items-center gap-3">
      <?php if (!empty($_SESSION['photo']) && file_exists($_SESSION['photo'])): ?>
        <img src="<?= htmlspecialchars($_SESSION['photo']) ?>" 
             alt="Student Photo" 
             class="w-16 h-16 rounded-full object-cover border-2 border-white shadow-sm" />
      <?php else: ?>
        <div class="w-16 h-16 rounded-full bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center text-white text-xl">
          <i class="fas fa-user-graduate"></i>
        </div>
      <?php endif; ?>
      <div class="text-center">
        <div class="font-semibold text-gray-800 text-sm max-w-[160px] truncate">
          <?= htmlspecialchars($_SESSION['name'] ?? 'Student') ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Navigation -->
  <nav class="p-3 space-y-1.5">
    <!-- Dashboard -->
    <a href="student_dashboard.php" 
       class="flex items-center gap-3.5 px-4 py-3 rounded-xl transition-all duration-200 
              <?= isPageActive('student_dashboard.php') ? 'bg-emerald-50 text-emerald-700' : 'text-gray-700 hover:bg-emerald-50 hover:text-emerald-600' ?>">
      <i class="fas fa-tachometer-alt w-5 text-center text-emerald-600"></i>
      <span>Dashboard</span>
    </a>

    <!-- 📚 Learning Section -->
    <div class="menu-parent <?= $learningActive ? 'active' : '' ?>">
      <div class="flex items-center justify-between w-full px-4 py-3 rounded-xl cursor-pointer transition-all duration-200 
                   text-gray-700 hover:bg-emerald-50 hover:text-emerald-600 group">
        <div class="flex items-center gap-3.5">
          <i class="fas fa-graduation-cap w-5 text-center text-emerald-600 group-hover:text-emerald-700"></i>
          <span>Learning</span>
        </div>
        <i class="fas fa-chevron-right text-gray-400 transition-transform duration-200 group-hover:text-emerald-600"></i>
      </div>
      <div class="submenu-container">
        <div class="space-y-1">
          <a href="../Course/manage_course.php" 
             class="submenu-link <?= isPageActive('manage_course_student.php') ? 'text-emerald-700 font-medium' : 'text-gray-600' ?>">
            My Courses
          </a>
          <a href="../Student/student_schedule.php" 
             class="submenu-link <?= isPageActive('student_schedule.php') ? 'text-emerald-700 font-medium' : 'text-gray-600' ?>">
            Class Schedule
          </a>
          <a href="../Super_Calender/super_calender_student.php?student_id=<?= $_SESSION['user_id'] ?>" 
             class="submenu-link <?= isPageActive('super_calender_student.php') ? 'text-emerald-700 font-medium' : 'text-gray-600' ?>">
            Academic Calendar
          </a>
        </div>
      </div>
    </div>

    <!-- 📈 Progress & Records -->
    <div class="menu-parent <?= $progressActive ? 'active' : '' ?>">
      <div class="flex items-center justify-between w-full px-4 py-3 rounded-xl cursor-pointer transition-all duration-200 
                   text-gray-700 hover:bg-emerald-50 hover:text-emerald-600 group">
        <div class="flex items-center gap-3.5">
          <i class="fas fa-chart-line w-5 text-center text-emerald-600 group-hover:text-emerald-700"></i>
          <span>Progress</span>
        </div>
        <i class="fas fa-chevron-right text-gray-400 transition-transform duration-200 group-hover:text-emerald-600"></i>
      </div>
      <div class="submenu-container">
        <div class="space-y-1">
          <a href="../Attendance/student_attendance.php" 
             class="submenu-link <?= isPageActive('student_attendance.php') ? 'text-emerald-700 font-medium' : 'text-gray-600' ?>">
            Attendance
          </a>
          <a href="../Absent/attendance_request.php" 
             class="submenu-link <?= isPageActive('absent_courses.php') ? 'text-emerald-700 font-medium' : 'text-gray-600' ?>">
            Absent Requests
          </a>
          <a href="../Result/results_student.php" 
             class="submenu-link <?= isPageActive('results_student.php') ? 'text-emerald-700 font-medium' : 'text-gray-600' ?>">
            Results
          </a>
          <a href="../Student_Progress/student_progress.php" 
             class="submenu-link <?= isPageActive('student_progress.php') ? 'text-emerald-700 font-medium' : 'text-gray-600' ?>">
            Learning Progress
          </a>
        </div>
      </div>
    </div>

    <!-- 💬 Communication -->
    <div class="menu-parent <?= $communicationActive ? 'active' : '' ?>">
      <div class="flex items-center justify-between w-full px-4 py-3 rounded-xl cursor-pointer transition-all duration-200 
                   text-gray-700 hover:bg-emerald-50 hover:text-emerald-600 group">
        <div class="flex items-center gap-3.5">
          <i class="fas fa-comments w-5 text-center text-emerald-600 group-hover:text-emerald-700"></i>
          <span>Communication</span>
        </div>
        <i class="fas fa-chevron-right text-gray-400 transition-transform duration-200 group-hover:text-emerald-600"></i>
      </div>
      <div class="submenu-container">
        <div class="space-y-1">
          <a href="../Messege/messege_courses.php" 
             class="submenu-link <?= isPageActive('messege_courses.php') ? 'text-emerald-700 font-medium' : 'text-gray-600' ?>">
            Messages
          </a>
          <a href="../Notifications/notifications.php" 
             class="submenu-link flex items-center gap-2 <?= isPageActive('notifications.php') ? 'text-emerald-700 font-medium' : 'text-gray-600' ?>">
            Notifications
            <?php if ($unread_count > 0): ?>
              <span class="ml-auto flex items-center justify-center w-5 h-5 text-[10px] font-bold text-white bg-red-500 rounded-full"><?= $unread_count ?></span>
            <?php endif; ?>
          </a>
        </div>
        
      </div>
    </div>

    <!-- 👤 Account -->
    <a href="../Student/my_account.php" 
       class="flex items-center gap-3.5 px-4 py-3 rounded-xl transition-all duration-200 
              <?= isPageActive('my_account.php') ? 'bg-emerald-50 text-emerald-700' : 'text-gray-700 hover:bg-emerald-50 hover:text-emerald-600' ?>">
      <i class="fas fa-user-cog w-5 text-center text-emerald-600"></i>
      <span>My Account</span>
    </a>

    <!-- 🔐 Logout -->
    <a href="../Initial/logout.php" 
       class="flex items-center gap-3.5 px-4 py-3 rounded-xl transition-all duration-200 
              text-gray-700 hover:bg-red-50 hover:text-red-600 mt-2">
      <i class="fas fa-sign-out-alt w-5 text-center text-red-600"></i>
      <span>Logout</span>
    </a>
  </nav>
</aside>