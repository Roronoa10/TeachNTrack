<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../auth.php';
require_once '../connection.php';

// 🔴 DEBUG: Show full session
echo "<!-- 
    DEBUG NOTIFICATIONS.PHP
    Session Status: " . session_status() . "
    Session ID: " . session_id() . "
    SESSION DATA: ";
print_r($_SESSION);
echo " -->";

// Check login
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
    echo "<p>Redirecting: Not logged in.</p>";
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = strtolower($_SESSION['user_type']); // 'student' or 'teacher'

// Handle marking notification as read
if (isset($_GET['read'])) {
    $notification_id = intval($_GET['read']);
    $update_stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $update_stmt->bind_param("ii", $notification_id, $user_id);
    $update_stmt->execute();
    $update_stmt->close();
    
    // Redirect to avoid resubmission on refresh
    header("Location: notifications.php");
    exit;
}

// Handle marking all notifications as read
if (isset($_GET['mark_all_read'])) {
    $update_stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND LOWER(role) = ?");
    $update_stmt->bind_param("ss", $user_id, $user_role);
    $update_stmt->execute();
    $update_stmt->close();
    
    // Redirect to avoid resubmission on refresh
    header("Location: notifications.php");
    exit;
}

// Fetch notifications
$stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? AND LOWER(role) = ? ORDER BY created_at DESC");
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

$stmt->bind_param("ss", $user_id, $user_role);
$stmt->execute();
$notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Notifications</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
     <!-- Header/Navigation -->
    <?php include '../nav.php'; ?>
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-teal-50 flex flex-col transition-colors duration-500">
   

    <!-- Main Content -->
    <div class="flex-1 flex flex-col md:flex-row p-6">
        <!-- Left Sidebar with Quick Actions -->
        <div class="w-full md:w-1/4 mb-8 md:mb-0 md:mr-8">
            <div class="bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp">
                <h2 class="text-2xl font-bold text-center text-blue-600 mb-6">Quick Actions</h2>
                
                <div class="space-y-4">
                    <button class="w-full py-3 rounded-xl font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 shadow-md transition transform hover:-translate-y-1 btn-hover">
    <a href="/Student_Wall/<?php echo ucfirst($_SESSION['user_type'] ?? 'Student'); ?>/<?php echo $_SESSION['user_type'] ?? 'student'; ?>_dashboard.php" class="flex items-center justify-center w-full h-full">
        <i class="fas fa-home mr-2"></i> Dashboard
    </a>
</button>

                    
                    <?php if (strtolower($_SESSION['user_type']) === 'teacher'): ?>
    <button onclick="location.href='../Teacher/my_account.php'" 
            class="w-full py-3 rounded-xl font-medium bg-blue-100 hover:bg-blue-200 text-blue-800 shadow-md transition transform hover:-translate-y-1 btn-hover">
        <i class="fas fa-user mr-2"></i> My Profile
    </button>
<?php else: ?>
    <button onclick="location.href='../Student/my_account.php'" 
            class="w-full py-3 rounded-xl font-medium bg-blue-100 hover:bg-blue-200 text-blue-800 shadow-md transition transform hover:-translate-y-1 btn-hover">
        <i class="fas fa-user mr-2"></i> My Profile
    </button>
<?php endif; ?>

                    
                    <?php if ($user_role == 'teacher'): ?>
                    <button onclick="location.href='../Course/manage_course.php'" 
                            class="w-full py-3 rounded-xl font-medium bg-green-100 hover:bg-green-200 text-green-800 shadow-md transition transform hover:-translate-y-1 btn-hover">
                        <i class="fas fa-chalkboard-teacher mr-2"></i> My Classes
                    </button>
                    <?php else: ?>
                    <button onclick="location.href='../Course/manage_course.php'" 
                            class="w-full py-3 rounded-xl font-medium bg-green-100 hover:bg-green-200 text-green-800 shadow-md transition transform hover:-translate-y-1 btn-hover">
                        <i class="fas fa-book mr-2"></i> My Courses
                    </button>
                    <?php endif; ?>
                    
                    <button onclick="markAllAsRead()" 
                            class="w-full py-3 rounded-xl font-medium bg-purple-100 hover:bg-purple-200 text-purple-800 shadow-md transition transform hover:-translate-y-1 btn-hover">
                        <i class="fas fa-check-double mr-2"></i> Mark All as Read
                    </button>
                </div>
            </div>
            
            <!-- Notification Stats -->
            <div class="mt-6 bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp" style="animation-delay: 0.2s;">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Notification Stats</h3>
                
                <?php
                $unread_count = 0;
                foreach ($notifications as $note) {
                    if (!$note['is_read']) $unread_count++;
                }
                ?>
                
                <div class="space-y-3">
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Total Notifications</span>
                        <span class="font-bold text-blue-600"><?php echo count($notifications); ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Unread Notifications</span>
                        <span class="font-bold <?php echo $user_role == 'teacher' ? 'text-blue-600' : 'text-green-600'; ?>"><?php echo $unread_count; ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Read Notifications</span>
                        <span class="font-bold text-gray-500"><?php echo count($notifications) - $unread_count; ?></span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Notifications List -->
        <div class="w-full md:w-3/4">
            <div class="bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp">
                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-3xl font-bold text-blue-600">Your Notifications</h1>
                    <div class="flex items-center space-x-2">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium <?php echo $user_role == 'teacher' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800'; ?>">
                            <i class="fas fa-bell mr-1"></i> <?php echo $unread_count; ?> unread
                        </span>
                    </div>
                </div>
                
                <div class="divide-y divide-gray-200">
                    <?php if (empty($notifications)): ?>
                        <div class="text-center py-12">
                            <i class="fas fa-bell-slash text-5xl text-gray-300 mb-4"></i>
                            <p class="text-xl text-gray-500">No notifications yet.</p>
                            <p class="text-gray-400 mt-2">When you have notifications, they'll appear here.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($notifications as $note): ?>
                            <div class="notification-item p-4 hover:bg-gray-50 transition-all duration-300 <?= $note['is_read'] ? 'opacity-75' : ($user_role == 'teacher' ? 'bg-blue-50 border-l-4 border-blue-500' : 'bg-green-50 border-l-4 border-green-500') ?>">
                                <div class="flex justify-between items-start">
                                    <div class="flex-1">
                                        <a href="mark_notification_read.php?id=<?= $note['id'] ?>&redirect=<?= urlencode($note['link'] ?? '#') ?>" 
                                           class="block hover:no-underline">
                                            <div class="flex items-center mb-1">
                                                <h3 class="text-lg font-semibold <?= $note['is_read'] ? 'text-gray-700' : ($user_role == 'teacher' ? 'text-blue-700' : 'text-green-700') ?>">
                                                    <?= htmlspecialchars($note['title']) ?>
                                                </h3>
                                                <?php if (!$note['is_read']): ?>
                                                    <span class="ml-2 inline-block h-2 w-2 rounded-full <?= $user_role == 'teacher' ? 'bg-blue-500' : 'bg-green-500' ?>"></span>
                                                <?php endif; ?>
                                            </div>
                                            <p class="text-gray-700"><?= htmlspecialchars($note['message']) ?></p>
                                        </a>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-xs text-gray-500 block">
                                            <?= date('M j, Y g:i A', strtotime($note['created_at'])) ?>
                                        </span>
                                        <?php if (!$note['is_read']): ?>
                                            <button onclick="markAsRead(<?= $note['id'] ?>)" 
                                                    class="text-sm <?= $user_role == 'teacher' ? 'text-blue-600 hover:text-blue-800' : 'text-green-600 hover:text-green-800' ?> mt-2 inline-flex items-center">
                                                <i class="fas fa-check mr-1"></i> Mark as Read
                                            </button>
                                        <?php else: ?>
                                            <span class="text-xs text-gray-400 mt-2 inline-flex items-center">
                                                <i class="fas fa-check mr-1"></i> Read
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-6 px-6 mt-auto transition-all duration-500">
        <div class="max-w-7xl mx-auto text-center">
            <p class="text-gray-400">© <?php echo date('Y'); ?> Student Wall. All rights reserved.</p>
        </div>
    </footer>

    <script>
    function markAsRead(id) {
        window.location.href = 'notifications.php?read=' + id;
    }
    
    function markAllAsRead() {
        if (confirm('Are you sure you want to mark all notifications as read?')) {
            window.location.href = 'notifications.php?mark_all_read=1';
        }
    }
    
    // Add animation classes
    document.addEventListener('DOMContentLoaded', function() {
        // Add hover effect to notification items
        const notificationItems = document.querySelectorAll('.notification-item');
        notificationItems.forEach(item => {
            item.addEventListener('mouseenter', function() {
                this.classList.add('transform', 'scale-[1.01]');
            });
            item.addEventListener('mouseleave', function() {
                this.classList.remove('transform', 'scale-[1.01]');
            });
        });
    });
    </script>
</body>
</html>