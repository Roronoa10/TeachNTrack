<?php
// Start session and include auth
require_once '../auth.php';
require_auth(); // Both students and teachers can access

// Database connection
require_once '../connection.php';

// Get course_code and section_name from URL
$course_code = $_GET['course_code'] ?? '';
$section_name = $_GET['section_name'] ?? '';

if (!$course_code || !$section_name) {
    die("Error: Missing course or section.");
}

// Verify access: must be enrolled or teaching this course
if ($_SESSION['user_type'] === 'student') {
    if (!verify_student_course_access($conn, $course_code, $section_name)) {
        die("Access denied: You are not enrolled in this course.");
    }
    $user_id = $_SESSION['user_id'];
    $sender_type = 'student';
} elseif ($_SESSION['user_type'] === 'teacher') {
    if (!verify_teacher_course_access($conn, $course_code, $section_name)) {
        die("Access denied: You do not teach this course.");
    }
    $user_id = $_SESSION['user_id'];
    $sender_type = 'teacher';
} else {
    die("Access denied.");
}

// Create upload directory
$upload_dir = 'uploads/message/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Handle message submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['message'])) {
        $message = trim($_POST['message']);
        $file_path = null;
        $file_name = null;

        // Handle file upload
        if (isset($_FILES['file']) && $_FILES['file']['error'] === 0) {
            $file_name = basename($_FILES['file']['name']);
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'mp4', 'avi', 'mov', 'mp3', 'wav', 'txt'];

            if (in_array($file_ext, $allowed)) {
                $unique_name = uniqid('msg_', true) . '_' . $file_name;
                $file_path = $upload_dir . $unique_name;

                if (!move_uploaded_file($_FILES['file']['tmp_name'], $file_path)) {
                    $file_path = null;
                    $file_name = null;
                }
            }
        }

        // Insert message into database
        $stmt = $conn->prepare("INSERT INTO messages (course_code, section_name, sender_id, sender_type, message, file_name, file_path, sent_at, is_pinned) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), 0)");
        $stmt->bind_param("sssssss", $course_code, $section_name, $user_id, $sender_type, $message, $file_name, $file_path);
        $stmt->execute();
        $stmt->close();

        // Refresh to avoid re-post
        header("Location: messenger.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name));
        exit;
    }
    
    // Handle reply submission
    if (isset($_POST['reply_message'])) {
        $reply_to = (int)$_POST['reply_to'];
        $message = trim($_POST['reply_text']);
        
        if (!empty($message)) {
            $stmt = $conn->prepare("INSERT INTO messages (course_code, section_name, sender_id, sender_type, message, reply_to, sent_at, is_pinned) VALUES (?, ?, ?, ?, ?, ?, NOW(), 0)");
            $stmt->bind_param("sssssi", $course_code, $section_name, $user_id, $sender_type, $message, $reply_to);
            $stmt->execute();
            $stmt->close();
            
            header("Location: messenger.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name));
            exit;
        }
    }
    
    // Handle edit message
    if (isset($_POST['edit_message'])) {
        $message_id = (int)$_POST['message_id'];
        $new_message = trim($_POST['new_message']);
        
        if (!empty($new_message)) {
            $stmt = $conn->prepare("UPDATE messages SET message = ? WHERE id = ? AND sender_id = ? AND sender_type = ?");
            $stmt->bind_param("siss", $new_message, $message_id, $user_id, $sender_type);
            $stmt->execute();
            $stmt->close();
            
            header("Location: messenger.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name));
            exit;
        }
    }
    
    // Handle delete message
    if (isset($_POST['delete_message'])) {
        $message_id = (int)$_POST['message_id'];
        
        $stmt = $conn->prepare("DELETE FROM messages WHERE id = ? AND sender_id = ? AND sender_type = ?");
        $stmt->bind_param("iss", $message_id, $user_id, $sender_type);
        $stmt->execute();
        $stmt->close();
        
        header("Location: messenger.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name));
        exit;
    }
    
    // Handle pin message - FIXED
    if (isset($_POST['pin_message'])) {
        $message_id = (int)$_POST['message_id'];
        $is_pinned = (int)$_POST['is_pinned'];
        
        $stmt = $conn->prepare("UPDATE messages SET is_pinned = ? WHERE id = ?");
        $stmt->bind_param("ii", $is_pinned, $message_id);
        $stmt->execute();
        $stmt->close();
        
        header("Location: messenger.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name));
        exit;
    }
}

// Fetch messages (with sender info)
$messages = [];
$stmt = $conn->prepare("
    SELECT m.*, 
           COALESCE(s.name, t.name) AS sender_name,
           COALESCE(s.student_id, t.teacher_id) AS sender_id_display,
           COALESCE(s.photo, t.photo, 'default.png') AS profile_pic,
           rm.sender_name AS reply_sender_name,
           rm.message AS reply_message,
           CASE 
               WHEN m.file_name IS NOT NULL THEN 
                   CASE 
                       WHEN LOWER(SUBSTRING_INDEX(m.file_name, '.', -1)) IN ('jpg', 'jpeg', 'png', 'gif') THEN 'image'
                       WHEN LOWER(SUBSTRING_INDEX(m.file_name, '.', -1)) IN ('mp4', 'avi', 'mov') THEN 'video'
                       WHEN LOWER(SUBSTRING_INDEX(m.file_name, '.', -1)) IN ('mp3', 'wav') THEN 'audio'
                       WHEN LOWER(SUBSTRING_INDEX(m.file_name, '.', -1)) IN ('pdf', 'doc', 'docx') THEN 'document'
                       ELSE 'other'
                   END
               ELSE NULL
           END AS file_type,
           m.is_pinned
    FROM messages m
    LEFT JOIN students s ON m.sender_id = s.student_id AND m.sender_type = 'student'
    LEFT JOIN teachers t ON m.sender_id = t.teacher_id AND m.sender_type = 'teacher'
    LEFT JOIN (
        SELECT m2.id, 
               COALESCE(s2.name, t2.name) AS sender_name,
               m2.message
        FROM messages m2
        LEFT JOIN students s2 ON m2.sender_id = s2.student_id AND m2.sender_type = 'student'
        LEFT JOIN teachers t2 ON m2.sender_id = t2.teacher_id AND m2.sender_type = 'teacher'
    ) rm ON m.reply_to = rm.id
    WHERE m.course_code = ? AND m.section_name = ?
    ORDER BY m.sent_at ASC
");

if (!$stmt) {
    die("SQL Prepare Error: " . $conn->error);
}

$stmt->bind_param("ss", $course_code, $section_name);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}
$stmt->close();

// Helper function to format file size
function formatFileSize($bytes) {
    if ($bytes === 0) return '0 Bytes';
    $k = 1024;
    $sizes = ['Bytes', 'KB', 'MB', 'GB'];
    $i = floor(log($bytes) / log($k));
    return round($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
}

// Fetch pinned messages for display
$pinned_messages = [];
$pinned_stmt = $conn->prepare("
    SELECT m.*, 
           COALESCE(s.name, t.name) AS sender_name,
           COALESCE(s.student_id, t.teacher_id) AS sender_id_display,
           COALESCE(s.photo, t.photo, 'default.png') AS profile_pic,
           rm.sender_name AS reply_sender_name,
           rm.message AS reply_message,
           CASE 
               WHEN m.file_name IS NOT NULL THEN 
                   CASE 
                       WHEN LOWER(SUBSTRING_INDEX(m.file_name, '.', -1)) IN ('jpg', 'jpeg', 'png', 'gif') THEN 'image'
                       WHEN LOWER(SUBSTRING_INDEX(m.file_name, '.', -1)) IN ('mp4', 'avi', 'mov') THEN 'video'
                       WHEN LOWER(SUBSTRING_INDEX(m.file_name, '.', -1)) IN ('mp3', 'wav') THEN 'audio'
                       WHEN LOWER(SUBSTRING_INDEX(m.file_name, '.', -1)) IN ('pdf', 'doc', 'docx') THEN 'document'
                       ELSE 'other'
                   END
               ELSE NULL
           END AS file_type
    FROM messages m
    LEFT JOIN students s ON m.sender_id = s.student_id AND m.sender_type = 'student'
    LEFT JOIN teachers t ON m.sender_id = t.teacher_id AND m.sender_type = 'teacher'
    LEFT JOIN (
        SELECT m2.id, 
               COALESCE(s2.name, t2.name) AS sender_name,
               m2.message
        FROM messages m2
        LEFT JOIN students s2 ON m2.sender_id = s2.student_id AND m2.sender_type = 'student'
        LEFT JOIN teachers t2 ON m2.sender_id = t2.teacher_id AND m2.sender_type = 'teacher'
    ) rm ON m.reply_to = rm.id
    WHERE m.course_code = ? AND m.section_name = ? AND m.is_pinned = 1
    ORDER BY m.sent_at DESC
");

$pinned_stmt->bind_param("ss", $course_code, $section_name);
$pinned_stmt->execute();
$pinned_result = $pinned_stmt->get_result();
while ($row = $pinned_result->fetch_assoc()) {
    $pinned_messages[] = $row;
}
$pinned_stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messenger - <?= htmlspecialchars($course_code) ?> (<?= htmlspecialchars($section_name) ?>)</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .scrollbar-thin::-webkit-scrollbar {
            width: 6px;
        }
        .scrollbar-thin::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        .scrollbar-thin::-webkit-scrollbar-thumb {
            background: #c5c5c5;
            border-radius: 10px;
        }
        .scrollbar-thin::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .message-animation {
            animation: fadeIn 0.3s ease-out;
        }
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        .slide-in-right {
            animation: slideInRight 0.3s ease-out;
        }
        /* Fix for media sidebar positioning */
        #media-files-sidebar {
            margin-top: 80px;
            height: calc(100vh - 80px);
        }
        /* Ensure z-index works properly */
        .fixed {
            z-index: 50;
        }
    </style>
    <?php include '../nav.php'; ?>

</head>
<body class="min-h-screen flex flex-col <?= $_SESSION['user_type'] === 'teacher' ? 'bg-blue-50' : 'bg-green-50' ?>">
<a href="/photo_fetch.php">photo</a>
<!-- Header with Navigation -->
<header class="bg-white shadow-sm z-40 relative">
    <div class="max-w-7xl mx-auto px-4 py-3 flex justify-between items-center">
        <div class="flex items-center space-x-4">
            <a href="../dashboard.php" class="text-gray-600 hover:text-gray-900">
                <i class="fas fa-home"></i>
            </a>
            <span class="text-gray-400">|</span>
            <h1 class="text-xl font-semibold text-gray-800">Messenger</h1>
        </div>
        <div class="flex items-center space-x-4">
            <span class="text-sm text-gray-600"><?= htmlspecialchars($_SESSION['name']) ?> (<?= htmlspecialchars($_SESSION['user_type']) ?>)</span>
        </div>
    </div>
</header>

<!-- Pinned Messages Banner -->
<?php if (!empty($pinned_messages)): ?>
<div id="pinned-banner" class="bg-yellow-50 border-b border-yellow-200 p-3 z-30 relative">
    <div class="max-w-7xl mx-auto flex justify-between items-center">
        <div class="flex items-center space-x-3">
            <i class="fas fa-thumbtack text-yellow-500"></i>
            <div class="flex-1">
                <span class="font-medium text-yellow-800">Pinned Message:</span>
                <span class="text-yellow-700 ml-2"><?= htmlspecialchars($pinned_messages[0]['sender_name']) ?>: <?= htmlspecialchars(substr($pinned_messages[0]['message'], 0, 100)) ?><?= strlen($pinned_messages[0]['message']) > 100 ? '...' : '' ?></span>
            </div>
        </div>
        <div class="flex items-center space-x-2">
            <button onclick="scrollToMessage(<?= $pinned_messages[0]['id'] ?>)" class="text-yellow-600 hover:text-yellow-800 text-sm">
                <i class="fas fa-arrow-right mr-1"></i> View
            </button>
            <button onclick="closePinnedBanner()" class="text-yellow-500 hover:text-yellow-700">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="flex-1 flex flex-col md:flex-row p-6 relative z-10">
    <!-- Sidebar -->
    <div class="w-full md:w-1/4 mb-8 md:mb-0 md:mr-8">
        <div class="bg-white rounded-2xl shadow-xl p-6">
            <h2 class="text-2xl font-bold text-center <?= $_SESSION['user_type'] === 'teacher' ? 'text-blue-600' : 'text-green-600' ?> mb-6">Course Details</h2>
            
            <div class="<?= $_SESSION['user_type'] === 'teacher' ? 'bg-blue-50 border-blue-100' : 'bg-green-50 border-green-100' ?> rounded-xl p-4 mb-6 border">
                <h3 class="font-semibold text-gray-800 mb-2">Course</h3>
                <p class="text-gray-700 font-medium"><?= htmlspecialchars($course_code) ?></p>
                <p class="text-sm text-gray-500 mt-1">Section: <?= htmlspecialchars($section_name) ?></p>
            </div>
            
            <div class="<?= $_SESSION['user_type'] === 'teacher' ? 'bg-blue-50 border-blue-100' : 'bg-green-50 border-green-100' ?> rounded-xl p-4 mb-6 border">
                <h3 class="font-semibold text-gray-800 mb-2">Your Role</h3>
                <p class="text-gray-700 font-medium capitalize"><?= htmlspecialchars($_SESSION['user_type']) ?></p>
                <p class="text-sm text-gray-500 mt-1"><?= htmlspecialchars($_SESSION['name']) ?></p>
            </div>
            
            <a href="../class.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>" 
               class="w-full py-3 rounded-xl font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 shadow-md transition transform hover:-translate-y-1 flex items-center justify-center mb-3">
                <i class="fas fa-arrow-left mr-2"></i> Back to Class
            </a>
        </div>
    </div>

    <!-- Messenger Container -->
    <div class="w-full md:w-3/4 flex flex-col h-[calc(100vh-10rem)] bg-white rounded-2xl shadow-xl overflow-hidden">
        <!-- Chat Header -->
        <div class="bg-white p-4 border-b border-gray-200 flex justify-between items-center">
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 rounded-full <?= $_SESSION['user_type'] === 'teacher' ? 'bg-blue-100' : 'bg-green-100' ?> flex items-center justify-center">
                    <i class="<?= $_SESSION['user_type'] === 'teacher' ? 'fas fa-chalkboard-teacher text-blue-600' : 'fas fa-user-graduate text-green-600' ?> text-xl"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-800"><?= htmlspecialchars($course_code) ?> (<?= htmlspecialchars($section_name) ?>)</h2>
                    <p class="text-sm text-gray-500">Group Chat - <span id="online-count"><?= count($messages) > 0 ? count(array_unique(array_column($messages, 'sender_id'))) : 0 ?></span> participants</p>
                </div>
            </div>
            
            <!-- Three Dots Menu -->
            <div class="relative">
                <button id="header-menu-button" class="p-2 rounded-full hover:bg-gray-100 transition-colors">
                    <i class="fas fa-ellipsis-v text-gray-600"></i>
                </button>
                <div id="header-menu" class="absolute right-0 top-12 bg-white border border-gray-200 rounded-lg shadow-xl z-50 hidden w-48">
                    <div class="py-1">
                        <button onclick="showPinnedMessages()" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center">
                            <i class="fas fa-thumbtack mr-2 text-blue-500"></i> Pinned Messages
                        </button>
                        <button onclick="toggleMediaFiles()" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center">
                            <i class="fas fa-images mr-2 text-green-500"></i> Media & Files
                        </button>
                        <button onclick="searchMessages()" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center">
                            <i class="fas fa-search mr-2 text-purple-500"></i> Search Messages
                        </button>
                        <button onclick="toggleCustomizeChat()" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center">
                            <i class="fas fa-palette mr-2 text-yellow-500"></i> Customize Chat
                        </button>
                        <button onclick="togglePrivacySupport()" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center">
                            <i class="fas fa-shield-alt mr-2 text-red-500"></i> Privacy & Support
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search Bar -->
        <div class="p-4 border-b border-gray-200 bg-gray-50">
            <div class="relative">
                <input type="text" id="search-input" placeholder="Search messages..." 
                       class="w-full px-4 py-2 pl-10 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 <?= $_SESSION['user_type'] === 'teacher' ? 'focus:ring-blue-500' : 'focus:ring-green-500' ?> focus:border-transparent">
                <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                <button onclick="clearSearch()" class="absolute right-3 top-3 text-gray-400 hover:text-gray-600 hidden" id="clear-search">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        <!-- Messages Container -->
        <div id="message-list" class="flex-1 p-4 overflow-y-auto scrollbar-thin bg-gray-50">
            <?php if (empty($messages)): ?>
                <div class="text-center py-12 text-gray-500">
                    <i class="fas fa-comments text-6xl text-gray-300 mb-4"></i>
                    <p class="text-lg font-medium text-gray-600">No messages yet</p>
                    <p class="text-gray-500">Start the conversation by sending a message!</p>
                </div>
            <?php else: ?>
                <?php foreach ($messages as $msg): ?>
                    <div class="message-container mb-4 flex <?= $msg['sender_type'] === 'student' ? 'justify-start' : 'justify-end' ?> message-animation" data-message-id="<?= $msg['id'] ?>">
                        <div class="max-w-[80%] relative group">
                            <div class="<?= $msg['sender_type'] === 'student' ? 'bg-green-100 rounded-tr-xl rounded-bl-xl rounded-br-xl' : 'bg-blue-100 rounded-tl-xl rounded-bl-xl rounded-br-xl' ?> p-3 shadow-sm">
                                <!-- Message Header -->
                                <div class="flex justify-between items-start mb-1">
                                    <div class="flex items-center">
                                        <img src="<?= $msg['sender_type'] === 'teacher' ? '../photo_fetch.php?id=' . $msg['sender_id'] . '&type=teacher&t=' . time() : '../photo_fetch.php?id=' . $msg['sender_id'] . '&type=student&t=' . time() ?>" 
                                             alt="<?= htmlspecialchars($msg['sender_name']) ?>" 
                                             class="w-6 h-6 rounded-full mr-2 object-cover"
                                             onerror="this.src='../assets/default_profile.png'">
                                        <span class="font-medium text-sm <?= $msg['sender_type'] === 'student' ? 'text-green-700' : 'text-blue-700' ?>">
                                            <?= htmlspecialchars($msg['sender_name']) ?>
                                            <span class="text-xs text-gray-500 ml-1">(<?= htmlspecialchars($msg['sender_id_display']) ?>)</span>
                                        </span>
                                    </div>
                                    <span class="text-xs text-gray-500"><?= date('H:i', strtotime($msg['sent_at'])) ?></span>
                                </div>
                                
                                <!-- Reply Indicator -->
                                <?php if ($msg['reply_to']): ?>
                                    <div class="text-xs text-gray-600 mb-2 p-2 bg-white bg-opacity-50 rounded border-l-2 border-gray-400">
                                        <span class="font-medium">Replying to <?= htmlspecialchars($msg['reply_sender_name']) ?>:</span>
                                        <p class="truncate"><?= htmlspecialchars($msg['reply_message']) ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Message Content -->
                                <div class="text-gray-800">
                                    <?= nl2br(htmlspecialchars($msg['message'])) ?>
                                </div>
                                
                                <!-- File Attachment Preview -->
                                <?php if ($msg['file_name']): ?>
                                    <div class="mt-2">
                                        <?php if ($msg['file_type'] === 'image'): ?>
                                            <div class="max-w-xs max-h-48 overflow-hidden rounded-lg border border-gray-200">
                                                <img src="<?= htmlspecialchars($msg['file_path']) ?>" 
                                                     alt="<?= htmlspecialchars($msg['file_name']) ?>" 
                                                     class="w-full h-full object-cover cursor-pointer hover:opacity-90 transition-opacity"
                                                     onclick="openAttachment('<?= htmlspecialchars($msg['file_path']) ?>', '<?= htmlspecialchars($msg['file_name']) ?>')">
                                            </div>
                                        <?php elseif ($msg['file_type'] === 'video'): ?>
                                            <div class="max-w-xs max-h-48 overflow-hidden rounded-lg border border-gray-200">
                                                <video class="w-full h-full object-cover cursor-pointer" controls onclick="openAttachment('<?= htmlspecialchars($msg['file_path']) ?>', '<?= htmlspecialchars($msg['file_name']) ?>')">
                                                    <source src="<?= htmlspecialchars($msg['file_path']) ?>" type="video/mp4">
                                                    Your browser does not support the video tag.
                                                </video>
                                            </div>
                                        <?php else: ?>
                                            <button onclick="openAttachment('<?= htmlspecialchars($msg['file_path']) ?>', '<?= htmlspecialchars($msg['file_name']) ?>')" 
                                                    class="flex items-center gap-2 text-xs <?= $msg['sender_type'] === 'student' ? 'text-green-700 hover:text-green-900' : 'text-blue-700 hover:text-blue-900' ?> bg-white bg-opacity-50 px-3 py-2 rounded-lg border border-gray-200">
                                                <i class="fas fa-file <?= $msg['file_type'] === 'document' ? 'text-red-500' : 'text-gray-500' ?>"></i> 
                                                <span class="truncate max-w-xs"><?= htmlspecialchars($msg['file_name']) ?></span>
                                                <span class="text-gray-500 text-xs">(<?= formatFileSize(filesize($msg['file_path'])) ?>)</span>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Reactions -->
                                <div class="flex flex-wrap gap-1 mt-2" id="reactions-<?= $msg['id'] ?>">
                                    <!-- Reactions will be dynamically added here -->
                                </div>
                            </div>
                            
                            <!-- Message Actions (Three Dots) -->
                            <div class="absolute -top-2 <?= $msg['sender_type'] === 'student' ? '-left-2' : '-right-2' ?> opacity-0 group-hover:opacity-100 transition-opacity">
                                <div class="relative">
                                    <button class="message-actions-button w-8 h-8 bg-white rounded-full shadow-md flex items-center justify-center text-gray-600 hover:text-gray-800">
                                        <i class="fas fa-ellipsis-h text-sm"></i>
                                    </button>
                                    <div class="absolute <?= $msg['sender_type'] === 'student' ? 'left-0' : 'right-0' ?> top-10 bg-white border border-gray-200 rounded-lg shadow-xl z-10 hidden w-40 message-actions-menu">
                                        <div class="py-1">
                                            <button onclick="replyToMessage(<?= $msg['id'] ?>, '<?= htmlspecialchars($msg['sender_name']) ?>')" 
                                                    class="w-full text-left px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center">
                                                <i class="fas fa-reply mr-2 text-blue-500"></i> Reply
                                            </button>
                                            <button onclick="reactToMessage(<?= $msg['id'] ?>)" 
                                                    class="w-full text-left px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center">
                                                <i class="fas fa-smile mr-2 text-yellow-500"></i> React
                                            </button>
                                            <button onclick="pinMessage(<?= $msg['id'] ?>, <?= $msg['is_pinned'] ? 1 : 0 ?>)" 
                                                    class="w-full text-left px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center">
                                                <i class="fas fa-thumbtack mr-2 text-purple-500"></i> 
                                                <?= $msg['is_pinned'] ? 'Unpin' : 'Pin' ?>
                                            </button>
                                            <?php if ($msg['sender_id'] == $user_id && $msg['sender_type'] == $sender_type): ?>
                                                <button onclick="editMessage(<?= $msg['id'] ?>, '<?= htmlspecialchars($msg['message']) ?>')" 
                                                        class="w-full text-left px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center">
                                                    <i class="fas fa-edit mr-2 text-green-500"></i> Edit
                                                </button>
                                                <button onclick="deleteMessage(<?= $msg['id'] ?>)" 
                                                        class="w-full text-left px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center">
                                                    <i class="fas fa-trash mr-2 text-red-500"></i> Delete
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Reply Preview -->
        <div id="reply-preview" class="hidden bg-gray-100 px-4 py-3 border-t border-gray-200">
            <div class="flex justify-between items-center">
                <div class="flex items-center">
                    <i class="fas fa-reply mr-2 <?= $_SESSION['user_type'] === 'teacher' ? 'text-blue-600' : 'text-green-600' ?>"></i>
                    <span class="text-sm text-gray-700">Replying to <span id="reply-to-name" class="font-medium"></span></span>
                </div>
                <button onclick="cancelReply()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <p id="reply-preview-text" class="text-sm text-gray-600 mt-1 truncate"></p>
        </div>

        <!-- File Preview -->
        <div id="file-preview" class="hidden bg-gray-100 px-4 py-3 border-t border-gray-200">
            <div class="flex justify-between items-center">
                <div class="flex items-center">
                    <i class="fas fa-paperclip mr-2 <?= $_SESSION['user_type'] === 'teacher' ? 'text-blue-600' : 'text-green-600' ?>"></i>
                    <span class="text-sm text-gray-700">File attached: <span id="file-preview-name" class="font-medium"></span></span>
                </div>
                <button onclick="removeFilePreview()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        <!-- Message Input -->
        <form id="message-form" method="POST" enctype="multipart/form-data" class="p-4 bg-white border-t border-gray-200">
            <input type="hidden" name="reply_to" id="reply-to-id" value="">
            
            <div class="flex items-end space-x-2">
                <!-- File Upload -->
                <label for="file-upload" class="cursor-pointer p-2 text-gray-500 hover:<?= $_SESSION['user_type'] === 'teacher' ? 'text-blue-600' : 'text-green-600' ?> transition-colors">
                    <i class="fas fa-paperclip text-xl"></i>
                    <input id="file-upload" type="file" name="file" class="hidden" onchange="showFilePreview()">
                </label>
                
                <!-- Emoji Picker -->
                <div class="relative">
                    <button type="button" onclick="toggleEmojiPicker()" class="p-2 text-gray-500 hover:<?= $_SESSION['user_type'] === 'teacher' ? 'text-blue-600' : 'text-green-600' ?> transition-colors">
                        <i class="fas fa-smile text-xl"></i>
                    </button>
                    <div id="emoji-picker" class="absolute bottom-12 left-0 bg-white border border-gray-200 rounded-lg shadow-xl z-10 hidden w-64 p-3">
                        <div class="grid grid-cols-6 gap-2">
                            <?php 
                            $emojis = ['😀', '😂', '🥰', '😎', '🤩', '😍', '🙂', '🤗', '👍', '👏', '🎉', '🔥', '💯', '❤️', '😊', '🤔', '👀', '🙏', '💪', '✨', '🌟', '😁', '😉', '🤝', '📚', '🎓', '💡', '🚀', '✅', '⭐'];
                            foreach ($emojis as $emoji): 
                            ?>
                                <button type="button" class="emoji-item text-xl hover:scale-110 transition-transform" onclick="addEmoji('<?= $emoji ?>')">
                                    <?= $emoji ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-2 pt-2 border-t border-gray-200">
                            <button type="button" onclick="closeEmojiPicker()" class="w-full text-sm text-gray-600 hover:text-gray-800 py-1">
                                Close
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Message Input -->
                <div class="flex-1 relative">
                    <textarea name="message" id="message-input" rows="1" 
                              class="w-full px-4 py-3 border border-gray-300 rounded-full focus:outline-none focus:ring-2 <?= $_SESSION['user_type'] === 'teacher' ? 'focus:ring-blue-500' : 'focus:ring-green-500' ?> focus:border-transparent resize-none pr-12"
                              placeholder="Type your message..." 
                              oninput="autoResize(this)"></textarea>
                </div>
                
                <!-- Send Button -->
                <button type="submit" class="p-3 <?= $_SESSION['user_type'] === 'teacher' ? 'bg-blue-500 hover:bg-blue-600' : 'bg-green-500 hover:bg-green-600' ?> text-white rounded-full transition-colors shadow-md">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Media & Files Sidebar - FIXED POSITION -->
<div id="media-files-sidebar" class="fixed right-0 top-0 h-full w-80 bg-white shadow-2xl z-50 transform translate-x-full transition-transform duration-300 overflow-y-auto">
    <div class="p-4 border-b border-gray-200">
        <div class="flex justify-between items-center">
            <h3 class="text-lg font-semibold text-gray-800">Media & Files</h3>
            <button onclick="toggleMediaFiles()" class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
    
    <div class="p-4">
        <!-- Pinned Messages -->
        <div class="mb-6">
            <h4 class="font-medium text-gray-700 mb-3">Pinned Messages</h4>
            <div class="space-y-3 max-h-60 overflow-y-auto">
                <?php foreach ($pinned_messages as $pinned_msg): ?>
                    <div class="p-3 bg-gray-50 rounded-lg border-l-4 <?= $pinned_msg['sender_type'] === 'teacher' ? 'border-blue-400' : 'border-green-400' ?> cursor-pointer hover:bg-gray-100 transition-colors" 
                         onclick="scrollToMessage(<?= $pinned_msg['id'] ?>)">
                        <div class="flex justify-between items-start">
                            <div class="flex items-center">
                                <img src="<?= $pinned_msg['sender_type'] === 'teacher' ? '../photo_fetch.php?id=' . $pinned_msg['sender_id'] . '&type=teacher&t=' . time() : '../photo_fetch.php?id=' . $pinned_msg['sender_id'] . '&type=student&t=' . time() ?>" 
                                     alt="<?= htmlspecialchars($pinned_msg['sender_name']) ?>" 
                                     class="w-5 h-5 rounded-full mr-2 object-cover"
                                     onerror="this.src='../assets/default_profile.png'">
                                <span class="font-medium text-sm <?= $pinned_msg['sender_type'] === 'teacher' ? 'text-blue-600' : 'text-green-600' ?>">
                                    <?= htmlspecialchars($pinned_msg['sender_name']) ?>
                                </span>
                            </div>
                            <span class="text-xs text-gray-500"><?= date('H:i', strtotime($pinned_msg['sent_at'])) ?></span>
                        </div>
                        <p class="text-sm text-gray-700 mt-1"><?= htmlspecialchars($pinned_msg['message']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Media Gallery -->
        <div class="mb-6">
            <h4 class="font-medium text-gray-700 mb-3">Media Gallery</h4>
            <div class="grid grid-cols-3 gap-2">
                <?php foreach ($messages as $msg): ?>
                    <?php if ($msg['file_type'] === 'image'): ?>
                        <div class="aspect-square bg-gray-100 rounded-lg overflow-hidden cursor-pointer group relative">
                            <img src="<?= htmlspecialchars($msg['file_path']) ?>" 
                                 alt="Image" 
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform"
                                 onclick="openAttachmentModal('<?= htmlspecialchars($msg['file_path']) ?>', '<?= htmlspecialchars($msg['file_name']) ?>')">
                            <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-20 transition-all flex items-center justify-center">
                                <i class="fas fa-search-plus text-white opacity-0 group-hover:opacity-100 transition-opacity"></i>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Files List -->
        <div class="mb-6">
            <h4 class="font-medium text-gray-700 mb-3">Files</h4>
            <div class="space-y-2">
                <?php foreach ($messages as $msg): ?>
                    <?php if ($msg['file_name'] && $msg['file_type'] !== 'image'): ?>
                        <div class="flex items-center p-2 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors cursor-pointer" 
                             onclick="openAttachmentModal('<?= htmlspecialchars($msg['file_path']) ?>', '<?= htmlspecialchars($msg['file_name']) ?>')">
                            <i class="fas fa-file <?= $msg['file_type'] === 'document' ? 'text-red-500' : ($msg['file_type'] === 'video' ? 'text-purple-500' : 'text-blue-500') ?> mr-3"></i>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm text-gray-700 truncate"><?= htmlspecialchars($msg['file_name']) ?></p>
                                <p class="text-xs text-gray-500"><?= formatFileSize(filesize($msg['file_path'])) ?></p>
                            </div>
                            <i class="fas fa-download text-gray-400 hover:text-gray-600 ml-2"></i>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Attachment Modal -->
<div id="attachment-modal" class="fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center z-50 hidden p-4">
    <div class="bg-white rounded-xl max-w-4xl w-full max-h-[90vh] overflow-auto">
        <div class="flex justify-between items-center p-4 border-b border-gray-200">
            <h3 id="attachment-title" class="font-semibold text-gray-800 text-lg truncate flex-1 mr-4"></h3>
            <div class="flex items-center space-x-2">
                <a id="attachment-download" href="#" class="<?= $_SESSION['user_type'] === 'teacher' ? 'bg-blue-500 hover:bg-blue-600' : 'bg-green-500 hover:bg-green-600' ?> text-white px-4 py-2 rounded-lg flex items-center gap-2 transition-colors shadow-md text-sm" download>
                    <i class="fas fa-download"></i> Download
                </a>
                <button class="text-gray-500 text-xl hover:text-gray-700" onclick="closeAttachment()">&times;</button>
            </div>
        </div>
        <div class="p-4 text-center">
            <img id="attachment-image" class="max-w-full max-h-96 object-contain mx-auto hidden rounded-lg shadow-md" alt="Preview">
            <video id="attachment-video" class="max-w-full max-h-96 mx-auto hidden rounded-lg shadow-md" controls></video>
            <iframe id="attachment-pdf" class="w-full h-96 mx-auto hidden rounded-lg shadow-md" frameborder="0"></iframe>
            <div id="attachment-other" class="hidden p-8">
                <i class="fas fa-file text-6xl text-gray-400 mb-4"></i>
                <p class="text-gray-600 text-lg">Preview not available for this file type</p>
                <p class="text-sm text-gray-500 mt-2">You can download the file to view it</p>
            </div>
        </div>
    </div>
</div>

<!-- Reaction Picker Modal -->
<div id="reaction-modal" class="fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center z-50 hidden p-4">
    <div class="bg-white rounded-xl max-w-md w-full p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="font-semibold text-gray-800 text-lg">Add Reaction</h3>
            <button class="text-gray-500 hover:text-gray-700" onclick="closeReactionModal()">&times;</button>
        </div>
        <div class="grid grid-cols-6 gap-3 mb-6">
            <?php 
            $reactionEmojis = ['👍', '❤️', '😂', '😮', '😢', '😡', '👏', '🎉', '🔥', '💯', '🤔', '👀'];
            foreach ($reactionEmojis as $emoji): 
            ?>
                <button type="button" class="emoji-reaction text-2xl hover:scale-110 transition-transform p-2 rounded-lg hover:bg-gray-100" onclick="addReaction('<?= $emoji ?>')">
                    <?= $emoji ?>
                </button>
            <?php endforeach; ?>
        </div>
        <div class="flex justify-end">
            <button onclick="closeReactionModal()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
                Cancel
            </button>
        </div>
    </div>
</div>

<script>
    // Global variables
    let currentMessageId = null;
    let isEmojiPickerOpen = false;
    let lastMessageId = <?= empty($messages) ? 0 : end($messages)['id'] ?>;
    
    // Format file size helper function
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
    
    // Auto-scroll to bottom of messages
    const messageList = document.getElementById('message-list');
    function scrollToBottom() {
        messageList.scrollTop = messageList.scrollHeight;
    }
    
    // Scroll to specific message
    function scrollToMessage(messageId) {
        const messageElement = document.querySelector(`[data-message-id="${messageId}"]`);
        if (messageElement) {
            messageElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
            // Add highlight effect
            messageElement.classList.add('bg-yellow-100');
            setTimeout(() => {
                messageElement.classList.remove('bg-yellow-100');
            }, 2000);
        }
        // Close media sidebar if open
        toggleMediaFiles();
    }
    
    // Close pinned banner
    function closePinnedBanner() {
        document.getElementById('pinned-banner').style.display = 'none';
    }
    
    // Auto-resize textarea
    function autoResize(textarea) {
        textarea.style.height = 'auto';
        textarea.style.height = (textarea.scrollHeight) + 'px';
    }
    
    // Toggle emoji picker
    function toggleEmojiPicker() {
        const emojiPicker = document.getElementById('emoji-picker');
        emojiPicker.classList.toggle('hidden');
        isEmojiPickerOpen = !isEmojiPickerOpen;
    }
    
    // Close emoji picker
    function closeEmojiPicker() {
        document.getElementById('emoji-picker').classList.add('hidden');
        isEmojiPickerOpen = false;
    }
    
    // Add emoji to message (multiple emojis can be added without closing picker)
    function addEmoji(emoji) {
        const messageInput = document.getElementById('message-input');
        const cursorPos = messageInput.selectionStart;
        const textBefore = messageInput.value.substring(0, cursorPos);
        const textAfter = messageInput.value.substring(cursorPos);
        
        messageInput.value = textBefore + emoji + textAfter;
        messageInput.focus();
        messageInput.selectionStart = cursorPos + emoji.length;
        messageInput.selectionEnd = cursorPos + emoji.length;
        autoResize(messageInput);
    }
    
    // Close emoji picker when clicking outside
    document.addEventListener('click', function(e) {
        const emojiPicker = document.getElementById('emoji-picker');
        const emojiButton = document.querySelector('button[onclick="toggleEmojiPicker()"]');
        
        if (isEmojiPickerOpen && !emojiPicker.contains(e.target) && !emojiButton.contains(e.target)) {
            closeEmojiPicker();
        }
    });
    
    // Show file preview
    function showFilePreview() {
        const fileInput = document.getElementById('file-upload');
        const filePreview = document.getElementById('file-preview');
        const fileName = document.getElementById('file-preview-name');
        
        if (fileInput.files.length > 0) {
            fileName.textContent = fileInput.files[0].name;
            filePreview.classList.remove('hidden');
        }
    }
    
    // Remove file preview
    function removeFilePreview() {
        const fileInput = document.getElementById('file-upload');
        const filePreview = document.getElementById('file-preview');
        
        fileInput.value = '';
        filePreview.classList.add('hidden');
    }
    
    // Open attachment in modal - FIXED FUNCTION
    function openAttachment(filePath, fileName) {
        const modal = document.getElementById('attachment-modal');
        const title = document.getElementById('attachment-title');
        const image = document.getElementById('attachment-image');
        const video = document.getElementById('attachment-video');
        const pdf = document.getElementById('attachment-pdf');
        const other = document.getElementById('attachment-other');
        const downloadLink = document.getElementById('attachment-download');
        
        title.textContent = fileName;
        downloadLink.href = filePath;
        downloadLink.download = fileName;
        
        // Hide all elements first
        image.classList.add('hidden');
        video.classList.add('hidden');
        pdf.classList.add('hidden');
        other.classList.add('hidden');
        
        // Determine file type and show appropriate preview
        const ext = fileName.split('.').pop().toLowerCase();
        
        if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) {
            image.src = filePath;
            image.classList.remove('hidden');
        } else if (['mp4', 'avi', 'mov', 'webm'].includes(ext)) {
            video.src = filePath;
            video.classList.remove('hidden');
        } else if (ext === 'pdf') {
            pdf.src = filePath;
            pdf.classList.remove('hidden');
        } else {
            other.classList.remove('hidden');
        }
        
        modal.classList.remove('hidden');
    }
    
    // Separate function for media gallery to ensure it works
    function openAttachmentModal(filePath, fileName) {
        openAttachment(filePath, fileName);
    }
    
    // Close attachment modal
    function closeAttachment() {
        document.getElementById('attachment-modal').classList.add('hidden');
    }
    
    // Reply to a message
    function replyToMessage(messageId, senderName) {
        document.getElementById('reply-to-id').value = messageId;
        document.getElementById('reply-to-name').textContent = senderName;
        
        // Get message text for preview (truncate if too long)
        const messageElement = document.querySelector(`[data-message-id="${messageId}"] .text-gray-800`);
        let messageText = messageElement ? messageElement.textContent : '';
        if (messageText.length > 50) {
            messageText = messageText.substring(0, 50) + '...';
        }
        
        document.getElementById('reply-preview-text').textContent = messageText;
        document.getElementById('reply-preview').classList.remove('hidden');
        
        // Focus on message input
        document.getElementById('message-input').focus();
        
        // Close message actions menu
        closeAllMessageActions();
    }
    
    // Cancel reply
    function cancelReply() {
        document.getElementById('reply-to-id').value = '';
        document.getElementById('reply-preview').classList.add('hidden');
        document.getElementById('message-input').focus();
    }
    
    // Show reaction modal
    function reactToMessage(messageId) {
        currentMessageId = messageId;
        document.getElementById('reaction-modal').classList.remove('hidden');
        closeAllMessageActions();
    }
    
    // Add reaction to message
    function addReaction(emoji) {
        if (currentMessageId) {
            // In a real app, you would send this to the server
            const reactionsContainer = document.getElementById(`reactions-${currentMessageId}`);
            
            // Check if this emoji already exists
            let existingReaction = null;
            reactionsContainer.querySelectorAll('.reaction').forEach(reaction => {
                if (reaction.textContent.includes(emoji)) {
                    existingReaction = reaction;
                }
            });
            
            if (existingReaction) {
                // Increment count
                const countSpan = existingReaction.querySelector('.reaction-count');
                let count = parseInt(countSpan.textContent) + 1;
                countSpan.textContent = count;
            } else {
                // Create new reaction
                const reactionDiv = document.createElement('div');
                reactionDiv.className = 'reaction inline-flex items-center bg-white bg-opacity-70 px-2 py-1 rounded-full text-xs mr-1';
                reactionDiv.innerHTML = `${emoji} <span class="reaction-count ml-1">1</span>`;
                reactionsContainer.appendChild(reactionDiv);
            }
            
            closeReactionModal();
        }
    }
    
    // Close reaction modal
    function closeReactionModal() {
        document.getElementById('reaction-modal').classList.add('hidden');
        currentMessageId = null;
    }
    
    // Pin/Unpin message - FIXED FUNCTION
    function pinMessage(messageId, isPinned) {
        const newIsPinned = isPinned ? 0 : 1;
        
        // Create form and submit
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = window.location.href;
        
        const pinInput = document.createElement('input');
        pinInput.type = 'hidden';
        pinInput.name = 'pin_message';
        pinInput.value = 'true';
        form.appendChild(pinInput);
        
        const messageInput = document.createElement('input');
        messageInput.type = 'hidden';
        messageInput.name = 'message_id';
        messageInput.value = messageId;
        form.appendChild(messageInput);
        
        const isPinnedInput = document.createElement('input');
        isPinnedInput.type = 'hidden';
        isPinnedInput.name = 'is_pinned';
        isPinnedInput.value = newIsPinned;
        form.appendChild(isPinnedInput);
        
        document.body.appendChild(form);
        form.submit();
        
        closeAllMessageActions();
    }
    
    // Edit message
    function editMessage(messageId, currentMessage) {
        Swal.fire({
            title: 'Edit Message',
            input: 'textarea',
            inputValue: currentMessage,
            inputAttributes: {
                'aria-label': 'Type your message here'
            },
            showCancelButton: true,
            confirmButtonText: 'Update',
            cancelButtonText: 'Cancel',
            inputValidator: (value) => {
                if (!value) {
                    return 'You need to write something!'
                }
            }
        }).then((result) => {
            if (result.isConfirmed) {
                // Submit form to edit message
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = window.location.href;
                
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'edit_message';
                input.value = 'true';
                form.appendChild(input);
                
                const messageInput = document.createElement('input');
                messageInput.type = 'hidden';
                messageInput.name = 'message_id';
                messageInput.value = messageId;
                form.appendChild(messageInput);
                
                const newTextInput = document.createElement('input');
                newTextInput.type = 'hidden';
                newTextInput.name = 'new_message';
                newTextInput.value = result.value;
                form.appendChild(newTextInput);
                
                document.body.appendChild(form);
                form.submit();
            }
        });
        
        closeAllMessageActions();
    }
    
    // Delete message
    function deleteMessage(messageId) {
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                // Submit form to delete message
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = window.location.href;
                
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'delete_message';
                input.value = 'true';
                form.appendChild(input);
                
                const messageInput = document.createElement('input');
                messageInput.type = 'hidden';
                messageInput.name = 'message_id';
                messageInput.value = messageId;
                form.appendChild(messageInput);
                
                document.body.appendChild(form);
                form.submit();
            }
        });
        
        closeAllMessageActions();
    }
    
    // Toggle header menu
    document.getElementById('header-menu-button').addEventListener('click', function(e) {
        e.stopPropagation();
        const menu = document.getElementById('header-menu');
        menu.classList.toggle('hidden');
    });
    
    // Close header menu when clicking outside
    document.addEventListener('click', function() {
        document.getElementById('header-menu').classList.add('hidden');
    });
    
    // Toggle message actions menus
    document.addEventListener('click', function(e) {
        if (e.target.closest('.message-actions-button')) {
            e.stopPropagation();
            const menu = e.target.closest('.relative').querySelector('.message-actions-menu');
            
            // Close all other menus
            closeAllMessageActions();
            
            // Toggle current menu
            menu.classList.toggle('hidden');
        } else {
            closeAllMessageActions();
        }
    });
    
    // Close all message action menus
    function closeAllMessageActions() {
        document.querySelectorAll('.message-actions-menu').forEach(menu => {
            menu.classList.add('hidden');
        });
    }
    
    // Search messages
    function searchMessages() {
        const searchTerm = document.getElementById('search-input').value.toLowerCase();
        const clearButton = document.getElementById('clear-search');
        
        if (searchTerm) {
            clearButton.classList.remove('hidden');
        } else {
            clearButton.classList.add('hidden');
        }
        
        const messages = document.querySelectorAll('.message-container');
        
        messages.forEach(message => {
            const messageContent = message.querySelector('.text-gray-800').textContent.toLowerCase();
            const senderName = message.querySelector('.font-medium').textContent.toLowerCase();
            
            if (messageContent.includes(searchTerm) || senderName.includes(searchTerm)) {
                message.style.display = 'flex';
                // Highlight search term
                const contentElement = message.querySelector('.text-gray-800');
                const originalContent = contentElement.innerHTML;
                const highlightedContent = originalContent.replace(
                    new RegExp(searchTerm, 'gi'),
                    match => `<span class="bg-yellow-200">${match}</span>`
                );
                contentElement.innerHTML = highlightedContent;
            } else {
                message.style.display = 'none';
            }
        });
    }
    
    // Clear search
    function clearSearch() {
        document.getElementById('search-input').value = '';
        document.getElementById('clear-search').classList.add('hidden');
        
        const messages = document.querySelectorAll('.message-container');
        messages.forEach(message => {
            message.style.display = 'flex';
            // Remove highlighting
            const contentElement = message.querySelector('.text-gray-800');
            contentElement.innerHTML = contentElement.textContent;
        });
    }
    
    // Toggle media files sidebar - FIXED FUNCTION
    function toggleMediaFiles() {
        const mediaFilesSidebar = document.getElementById('media-files-sidebar');
        mediaFilesSidebar.classList.toggle('translate-x-full');
        document.getElementById('header-menu').classList.add('hidden');
    }
    
    // Show pinned messages
    function showPinnedMessages() {
        // Create modal with all pinned messages
        let pinnedHtml = '<div class="text-left max-h-96 overflow-y-auto space-y-3">';
        <?php foreach ($pinned_messages as $pinned_msg): ?>
            pinnedHtml += `
                <div class="p-3 bg-gray-50 rounded-lg border-l-4 <?= $pinned_msg['sender_type'] === 'teacher' ? 'border-blue-400' : 'border-green-400' ?> cursor-pointer hover:bg-gray-100 transition-colors" 
                     onclick="scrollToMessage(<?= $pinned_msg['id'] ?>)">
                    <div class="flex justify-between items-start">
                        <div class="flex items-center">
                            <img src="<?= $pinned_msg['sender_type'] === 'teacher' ? '../photo_fetch.php?id=' . $pinned_msg['sender_id'] . '&type=teacher&t=' . time() : '../photo_fetch.php?id=' . $pinned_msg['sender_id'] . '&type=student&t=' . time() ?>" 
                                 alt="<?= htmlspecialchars($pinned_msg['sender_name']) ?>" 
                                 class="w-5 h-5 rounded-full mr-2 object-cover"
                                 onerror="this.src='../assets/default_profile.png'">
                            <span class="font-medium text-sm <?= $pinned_msg['sender_type'] === 'teacher' ? 'text-blue-600' : 'text-green-600' ?>">
                                <?= htmlspecialchars($pinned_msg['sender_name']) ?>
                            </span>
                        </div>
                        <span class="text-xs text-gray-500"><?= date('H:i', strtotime($pinned_msg['sent_at'])) ?></span>
                    </div>
                    <p class="text-sm text-gray-700 mt-1"><?= htmlspecialchars($pinned_msg['message']) ?></p>
                </div>
            `;
        <?php endforeach; ?>
        pinnedHtml += '</div>';
        
        Swal.fire({
            title: 'Pinned Messages',
            html: pinnedHtml,
            showCloseButton: true,
            showConfirmButton: false,
            width: '600px'
        });
        document.getElementById('header-menu').classList.add('hidden');
    }
    
    // Toggle customize chat
    function toggleCustomizeChat() {
        Swal.fire({
            title: 'Customize Chat',
            html: `
                <div class="text-left">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Theme Color</label>
                        <div class="flex space-x-2">
                            <button class="w-8 h-8 rounded-full bg-blue-500 border-2 border-blue-700"></button>
                            <button class="w-8 h-8 rounded-full bg-green-500 border-2 border-gray-300"></button>
                            <button class="w-8 h-8 rounded-full bg-purple-500 border-2 border-gray-300"></button>
                            <button class="w-8 h-8 rounded-full bg-red-500 border-2 border-gray-300"></button>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Font Size</label>
                        <select class="w-full border border-gray-300 rounded-lg px-3 py-2">
                            <option>Small</option>
                            <option selected>Medium</option>
                            <option>Large</option>
                        </select>
                    </div>
                    <div>
                        <label class="flex items-center">
                            <input type="checkbox" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                            <span class="ml-2 text-sm text-gray-700">Show message timestamps</span>
                        </label>
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Save Changes',
            cancelButtonText: 'Cancel'
        });
        document.getElementById('header-menu').classList.add('hidden');
    }
    
    // Toggle privacy support
    function togglePrivacySupport() {
        Swal.fire({
            title: 'Privacy & Support',
            html: `
                <div class="text-left">
                    <div class="mb-4">
                        <h3 class="font-medium text-gray-800 mb-2">Privacy Settings</h3>
                        <div class="space-y-2">
                            <label class="flex items-center">
                                <input type="checkbox" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50" checked>
                                <span class="ml-2 text-sm text-gray-700">Allow others to see when I'm online</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                <span class="ml-2 text-sm text-gray-700">Allow message reactions</span>
                            </label>
                        </div>
                    </div>
                    <div>
                        <h3 class="font-medium text-gray-800 mb-2">Support</h3>
                        <p class="text-sm text-gray-600 mb-3">If you're experiencing issues with the messenger, please contact support.</p>
                        <button class="w-full bg-blue-100 text-blue-700 py-2 rounded-lg hover:bg-blue-200 transition-colors">
                            <i class="fas fa-headset mr-2"></i> Contact Support
                        </button>
                    </div>
                </div>
            `,
            showCloseButton: true,
            showConfirmButton: false,
            width: '500px'
        });
        document.getElementById('header-menu').classList.add('hidden');
    }
    
    // Real-time message checking
    function checkForNewMessages() {
        fetch(`check_new_messages.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>&last_id=${lastMessageId}`)
            .then(response => response.json())
            .then(data => {
                if (data.newMessages && data.newMessages.length > 0) {
                    data.newMessages.forEach(message => {
                        addNewMessage(message);
                        lastMessageId = Math.max(lastMessageId, message.id);
                    });
                }
            })
            .catch(error => console.error('Error checking for new messages:', error));
    }
    
    // Add new message to the chat
    function addNewMessage(message) {
        const messageList = document.getElementById('message-list');
        const isEmpty = messageList.querySelector('.text-center');
        
        if (isEmpty) {
            messageList.innerHTML = '';
        }
        
        const messageDiv = document.createElement('div');
        messageDiv.className = `message-container mb-4 flex ${message.sender_type === 'student' ? 'justify-start' : 'justify-end'} message-animation`;
        messageDiv.setAttribute('data-message-id', message.id);
        
        messageDiv.innerHTML = `
            <div class="max-w-[80%] relative group">
                <div class="${message.sender_type === 'student' ? 'bg-green-100 rounded-tr-xl rounded-bl-xl rounded-br-xl' : 'bg-blue-100 rounded-tl-xl rounded-bl-xl rounded-br-xl'} p-3 shadow-sm">
                    <!-- Message Header -->
                    <div class="flex justify-between items-start mb-1">
                        <div class="flex items-center">
                            <img src="${message.sender_type === 'teacher' ? '../photo_fetch.php?id=' + message.sender_id + '&type=teacher&t=' + Date.now() : '../photo_fetch.php?id=' + message.sender_id + '&type=student&t=' + Date.now()}" 
                                 alt="${message.sender_name}" 
                                 class="w-6 h-6 rounded-full mr-2 object-cover"
                                 onerror="this.src='../assets/default_profile.png'">
                            <span class="font-medium text-sm ${message.sender_type === 'student' ? 'text-green-700' : 'text-blue-700'}">
                                ${message.sender_name}
                                <span class="text-xs text-gray-500 ml-1">(${message.sender_id_display})</span>
                            </span>
                        </div>
                        <span class="text-xs text-gray-500">${new Date(message.sent_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</span>
                    </div>
                    
                    <!-- Message Content -->
                    <div class="text-gray-800">
                        ${message.message.replace(/\n/g, '<br>')}
                    </div>
                    
                    ${message.file_name ? `
                    <div class="mt-2">
                        ${message.file_type === 'image' ? `
                        <div class="max-w-xs max-h-48 overflow-hidden rounded-lg border border-gray-200">
                            <img src="${message.file_path}" 
                                 alt="${message.file_name}" 
                                 class="w-full h-full object-cover cursor-pointer hover:opacity-90 transition-opacity"
                                 onclick="openAttachment('${message.file_path}', '${message.file_name}')">
                        </div>
                        ` : message.file_type === 'video' ? `
                        <div class="max-w-xs max-h-48 overflow-hidden rounded-lg border border-gray-200">
                            <video class="w-full h-full object-cover cursor-pointer" controls onclick="openAttachment('${message.file_path}', '${message.file_name}')">
                                <source src="${message.file_path}" type="video/mp4">
                                Your browser does not support the video tag.
                            </video>
                        </div>
                        ` : `
                        <button onclick="openAttachment('${message.file_path}', '${message.file_name}')" 
                                class="flex items-center gap-2 text-xs ${message.sender_type === 'student' ? 'text-green-700 hover:text-green-900' : 'text-blue-700 hover:text-blue-900'} bg-white bg-opacity-50 px-3 py-2 rounded-lg border border-gray-200">
                            <i class="fas fa-file ${message.file_type === 'document' ? 'text-red-500' : 'text-gray-500'}"></i> 
                            <span class="truncate max-w-xs">${message.file_name}</span>
                            <span class="text-gray-500 text-xs">(${formatFileSize(message.file_size || 0)})</span>
                        </button>
                        `}
                    </div>
                    ` : ''}
                    
                    <!-- Reactions -->
                    <div class="flex flex-wrap gap-1 mt-2" id="reactions-${message.id}">
                        <!-- Reactions will be dynamically added here -->
                    </div>
                </div>
                
                <!-- Message Actions (Three Dots) -->
                <div class="absolute -top-2 ${message.sender_type === 'student' ? '-left-2' : '-right-2'} opacity-0 group-hover:opacity-100 transition-opacity">
                    <div class="relative">
                        <button class="message-actions-button w-8 h-8 bg-white rounded-full shadow-md flex items-center justify-center text-gray-600 hover:text-gray-800">
                            <i class="fas fa-ellipsis-h text-sm"></i>
                        </button>
                        <div class="absolute ${message.sender_type === 'student' ? 'left-0' : 'right-0'} top-10 bg-white border border-gray-200 rounded-lg shadow-xl z-10 hidden w-40 message-actions-menu">
                            <div class="py-1">
                                <button onclick="replyToMessage(${message.id}, '${message.sender_name}')" 
                                        class="w-full text-left px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center">
                                    <i class="fas fa-reply mr-2 text-blue-500"></i> Reply
                                </button>
                                <button onclick="reactToMessage(${message.id})" 
                                        class="w-full text-left px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center">
                                    <i class="fas fa-smile mr-2 text-yellow-500"></i> React
                                </button>
                                <button onclick="pinMessage(${message.id}, ${message.is_pinned ? 1 : 0})" 
                                        class="w-full text-left px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center">
                                    <i class="fas fa-thumbtack mr-2 text-purple-500"></i> 
                                    ${message.is_pinned ? 'Unpin' : 'Pin'}
                                </button>
                                ${message.sender_id == <?= $user_id ?> && message.sender_type == '<?= $sender_type ?>' ? `
                                <button onclick="editMessage(${message.id}, '${message.message.replace(/'/g, "\\'")}')" 
                                        class="w-full text-left px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center">
                                    <i class="fas fa-edit mr-2 text-green-500"></i> Edit
                                </button>
                                <button onclick="deleteMessage(${message.id})" 
                                        class="w-full text-left px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center">
                                    <i class="fas fa-trash mr-2 text-red-500"></i> Delete
                                </button>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        messageList.appendChild(messageDiv);
        scrollToBottom();
    }
    
    // Prevent form submission on Enter key if it's not meant to send
    document.getElementById('message-input').addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            document.getElementById('message-form').dispatchEvent(new Event('submit'));
        }
    });
    
    // Auto-scroll when new messages arrive
    document.addEventListener('DOMContentLoaded', function() {
        // Add observer to detect new messages
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.type === 'childList') {
                    scrollToBottom();
                }
            });
        });
        
        observer.observe(messageList, {
            childList: true,
            subtree: true,
            attributes: false,
            characterData: false
        });
        
        // Initial scroll
        scrollToBottom();
        
        // Check for new messages every 2 seconds
        setInterval(checkForNewMessages, 2000);
        
        // Simulate real-time updates (in a real app, this would be WebSockets)
        setInterval(function() {
            // This would be replaced with actual WebSocket code
            // For now, we'll just update the online count randomly
            const onlineCount = document.getElementById('online-count');
            const currentCount = parseInt(onlineCount.textContent);
            onlineCount.textContent = Math.max(1, currentCount + Math.floor(Math.random() * 3) - 1);
        }, 30000);
    });
    
    // Close modal when clicking outside
    document.getElementById('attachment-modal').addEventListener('click', function(e) {
        if (e.target.id === 'attachment-modal') {
            closeAttachment();
        }
    });
    
    document.getElementById('reaction-modal').addEventListener('click', function(e) {
        if (e.target.id === 'reaction-modal') {
            closeReactionModal();
        }
    });
</script>

</body>
</html>