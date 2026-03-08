<?php
session_start();
require_once '../connection.php'; // Adjust path as needed

// Allow both students and teachers
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_type'], ['student', 'teacher'])) {
    header("Location: login.php");
    exit();
}

// Get course and section from URL if available
$course_code = $_GET['course_code'] ?? '';
$section_name = $_GET['section_name'] ?? '';

// Get folder_id for filtering
$folder_id = $_GET['folder_id'] ?? null;
$expanded_folder = null;

// Fetch expanded folder details if folder_id is set
if ($folder_id) {
    $stmt = $conn->prepare("SELECT * FROM resource_folders WHERE id = ? AND (teacher_id = ? OR EXISTS (SELECT 1 FROM teacher_courses tc WHERE tc.teacher_id = ? AND tc.course_code = resource_folders.course_code AND tc.section_name = resource_folders.section_name))");
    $stmt->bind_param("iss", $folder_id, $_SESSION['user_id'], $_SESSION['user_id']);
    $stmt->execute();
    $expanded_folder = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Fetch course details if available
$course_name = "";
if ($course_code) {
    $course_query = $conn->prepare("SELECT course_name FROM courses WHERE course_code = ?");
    $course_query->bind_param("s", $course_code);
    $course_query->execute();
    $course_result = $course_query->get_result();
    if ($course_row = $course_result->fetch_assoc()) {
        $course_name = $course_row['course_name'];
    }
    $course_query->close();
}

// Build base path for web access (relative to document root)
$base_web_path = "/Student_Wall/Resources/resources/"; // <-- IMPORTANT: Match your actual web-accessible folder
$teacher_id = $_SESSION['user_id'];

// Determine which files to show
if ($expanded_folder) {
    // Show files inside this folder
    $file_stmt = $conn->prepare("
        SELECT rf.*, f.folder_name 
        FROM resource_files rf 
        LEFT JOIN resource_folders f ON rf.folder_id = f.id 
        WHERE rf.folder_id = ? 
        ORDER BY rf.uploaded_at DESC 
        LIMIT 6
    ");
    $file_stmt->bind_param("i", $expanded_folder['id']);
} else if ($course_code && $section_name) {
    // Show latest 6 files in this course/section (no folder filter)
    $file_stmt = $conn->prepare("
        SELECT rf.*, f.folder_name 
        FROM resource_files rf 
        LEFT JOIN resource_folders f ON rf.folder_id = f.id 
        WHERE rf.course_code = ? AND rf.section_name = ? 
        ORDER BY rf.uploaded_at DESC 
        LIMIT 6
    ");
    $file_stmt->bind_param("ss", $course_code, $section_name);
} else {
    // Show latest 6 files overall
    $file_stmt = $conn->prepare("
        SELECT rf.*, f.folder_name 
        FROM resource_files rf 
        LEFT JOIN resource_folders f ON rf.folder_id = f.id 
        ORDER BY rf.uploaded_at DESC 
        LIMIT 6
    ");
}
$file_stmt->execute();
$files = $file_stmt->get_result();
$file_stmt->close();

// Fetch folders based on context
$folders = [];
if ($course_code && $section_name) {
    $stmt = $conn->prepare("SELECT * FROM resource_folders WHERE course_code = ? AND section_name = ? ORDER BY folder_name");
    $stmt->bind_param("ss", $course_code, $section_name);
} else {
    $stmt = $conn->prepare("SELECT * FROM resource_folders ORDER BY folder_name");
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $folders[] = $row;
}
$stmt->close();

// Page title
$page_title = $course_name ? "Resources - $course_name" : "All Resources";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .file-card {
            transition: all 0.3s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        .file-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        .preview-image {
    height: 80px; /* Changed from 120px */
    object-fit: cover;
    width: 100%;
    border-top-left-radius: 0.5rem;
    border-top-right-radius: 0.5rem;
}
.preview-placeholder {
    height: 80px; /* Changed from 120px */
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8fafc;
    color: #64748b;
    border-top-left-radius: 0.5rem;
    border-top-right-radius: 0.5rem;
}
        .folder-item {
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
            padding: 0.75rem;
            border-radius: 0.5rem;
        }
        .folder-item:hover {
            background-color: #f0fdf4;
            border-left-color: #10b981;
        }
        .folder-item.active {
            background-color: #ecfdf5;
            border-left-color: #10b981;
            font-weight: 500;
        }
        .animate-fadeInUp {
            animation: fadeInUp 0.5s ease-out;
        }
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .btn-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
    </style>
    <?php include '../nav.php'; ?>
</head>
<body class="min-h-screen bg-gradient-to-br from-green-50 via-white to-emerald-50 flex flex-col transition-colors duration-500" id="body">


<!-- Main Content -->
<div class="flex-1 flex flex-col md:flex-row p-6">
    <!-- Left Sidebar -->
    <div class="w-full md:w-1/4 mb-8 md:mb-0 md:mr-8">
        <div class="bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp">
            <h2 class="text-2xl font-bold text-center text-green-600 mb-6">Course Details</h2>
            
            <div class="bg-green-50 rounded-xl p-4 mb-6 border border-green-100">
                <h3 class="font-semibold text-gray-800 mb-2">Course</h3>
                <p class="text-gray-700 font-medium"><?php echo htmlspecialchars($course_name ?: 'All Resources'); ?></p>
                <?php if ($course_code): ?>
                <p class="text-sm text-gray-500 mt-1"><?php echo htmlspecialchars($course_code); ?> - <?php echo htmlspecialchars($section_name); ?></p>
                <?php endif; ?>
            </div>
            
            <div class="bg-blue-50 rounded-xl p-4 border border-blue-100">
                <h3 class="font-semibold text-gray-800 mb-2">Your Role</h3>
                <p class="text-gray-700 font-medium capitalize"><?php echo htmlspecialchars($_SESSION['user_type']); ?></p>
                <p class="text-sm text-blue-600 mt-1">Access learning materials</p>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="mt-6 bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp" style="animation-delay: 0.2s;">
            <h3 class="text-lg font-bold text-gray-800 mb-4">Quick Actions</h3>
            
            <?php if (strtolower($_SESSION['user_type']) === 'teacher'): ?>
    <button onclick="location.href='../Teacher/teacher_dashboard.php'" 
            class="w-full py-3 rounded-xl font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 shadow-md transition transform hover:-translate-y-1 btn-hover mb-3">
        <i class="fas fa-home mr-2"></i> Back to Dashboard
    </button>
<?php else: ?>
    <button onclick="location.href='../Student/student_dashboard.php'" 
            class="w-full py-3 rounded-xl font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 shadow-md transition transform hover:-translate-y-1 btn-hover mb-3">
        <i class="fas fa-home mr-2"></i> Back to Dashboard
    </button>
<?php endif; ?>

            
            <?php if ($course_code && $section_name): ?>
            <button onclick="location.href='../class.php?course_code=<?php echo urlencode($course_code); ?>&section_name=<?php echo urlencode($section_name); ?>'" 
                    class="w-full py-3 rounded-xl font-medium bg-blue-100 hover:bg-blue-200 text-blue-800 shadow-md transition transform hover:-translate-y-1 btn-hover mb-3">
                <i class="fas fa-chalkboard-teacher mr-2"></i> Back to Class
            </button>
            <?php endif; ?>
            
            <?php if ($_SESSION['user_type'] === 'teacher' && $course_code && $section_name): ?>
            <button onclick="location.href='resources.php?course_code=<?php echo urlencode($course_code); ?>&section_name=<?php echo urlencode($section_name); ?>'" 
                    class="w-full py-3 rounded-xl font-medium bg-green-100 hover:bg-green-200 text-green-800 shadow-md transition transform hover:-translate-y-1 btn-hover">
                <i class="fas fa-cog mr-2"></i> Manage Resources
            </button>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Main Resources Content -->
    <div class="w-full md:w-3/4">
        <div class="bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-3xl font-bold text-green-600">Resources</h1>
                <div class="flex items-center space-x-2">
                    <?php if ($course_code && $section_name): ?>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                        <i class="fas fa-chalkboard-teacher mr-1"></i> <?php echo htmlspecialchars($section_name); ?>
                    </span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Folder and File Content -->
            <div class="flex flex-col lg:flex-row gap-8">
                <!-- Folder List (Right Side) -->
                <div class="lg:w-1/3 order-2 lg:order-1">
                    <div class="bg-gray-50 rounded-xl p-6 border border-gray-100">
                        <h3 class="text-xl font-bold text-gray-800 mb-4">Folders</h3>
                        <div class="space-y-2 max-h-96 overflow-y-auto">
                            <?php if (empty($folders)): ?>
                                <p class="text-gray-500 py-3 text-center">No folders available.</p>
                            <?php else: ?>
                                <?php foreach ($folders as $folder): ?>
                                    <?php 
                                        $is_active = ($expanded_folder && $expanded_folder['id'] == $folder['id']) ? 'active' : '';
                                        $folder_id = $folder['id'];
                                        $folder_name = htmlspecialchars($folder['folder_name']);
                                        
                                        // Count files in folder
                                        $file_count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM resource_files WHERE folder_id = ?");
                                        $file_count_stmt->bind_param("i", $folder_id);
                                        $file_count_stmt->execute();
                                        $file_count = $file_count_stmt->get_result()->fetch_assoc()['count'];
                                        $file_count_stmt->close();
                                    ?>
                                    <a href="?folder_id=<?php echo $folder_id; ?><?php echo $course_code ? "&course_code=" . urlencode($course_code) : ""; ?><?php echo $section_name ? "&section_name=" . urlencode($section_name) : ""; ?>" 
                                       class="block folder-item <?php echo $is_active; ?>">
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center">
                                                <i class="fas fa-folder text-green-500 mr-3"></i>
                                                <span class="font-medium"><?php echo $folder_name; ?></span>
                                            </div>
                                            <span class="text-xs bg-gray-200 text-gray-600 px-2 py-1 rounded-full"><?php echo $file_count; ?></span>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Files Display (Left Side) -->
                <div class="lg:w-2/3 order-1 lg:order-2">
                    <!-- Header -->
                    <div class="bg-gray-50 rounded-xl p-6 mb-6 border border-gray-100">
                        <h2 class="text-xl font-bold text-gray-800">
                            <?php 
                            if ($expanded_folder) {
                                echo '<i class="fas fa-folder-open text-green-500 mr-2"></i>' . htmlspecialchars($expanded_folder['folder_name']);
                            } else {
                                echo "Latest Files";
                            }
                            ?>
                        </h2>
                        
                        <?php if ($expanded_folder && !empty($expanded_folder['description'])): ?>
                            <p class="text-gray-600 mt-2"><?php echo htmlspecialchars($expanded_folder['description']); ?></p>
                        <?php endif; ?>
                    </div>

                    <!-- Files Grid -->
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <?php if ($files->num_rows == 0): ?>
        <div class="col-span-full text-center py-10 bg-white rounded-lg shadow">
            <p class="text-gray-500">No files available.</p>
        </div>
    <?php else: ?>
        <?php while ($file = $files->fetch_assoc()): ?>
            <?php
                $file_id = $file['id'];
                $file_title = htmlspecialchars($file['file_title'] ?: $file['file_name']);
                $file_type = $file['file_type'];
                $file_path = $file['file_path'];

                // Convert SERVER PATH to WEB ACCESSIBLE URL
                $web_path = str_replace('\\', '/', $file_path);
                $web_path = str_replace($_SERVER['DOCUMENT_ROOT'], '', $web_path);
                $web_path = ltrim($web_path, '/');
                $web_url = "/" . $web_path;

                // Validate file exists
                $file_exists = file_exists($file_path);

                // Preview HTML - only image or placeholder
                // Preview HTML - only image or placeholder
$preview_html = '';
if ($file_exists && in_array($file_type, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) { // <-- REMOVE 'pdf' here!
    $preview_html = "<img src='$web_url' alt='Preview' class='preview-image'>";
} else {
    $icon_class = 'fa-file';
    $icon_color = 'text-gray-400';

    if ($file_type === 'pdf') {
        $icon_class = 'fa-file-pdf';
        $icon_color = 'text-red-500';
    } elseif (in_array($file_type, ['doc', 'docx'])) {
        $icon_class = 'fa-file-word';
        $icon_color = 'text-blue-500';
    } elseif (in_array($file_type, ['xls', 'xlsx'])) {
        $icon_class = 'fa-file-excel';
        $icon_color = 'text-green-500';
    } elseif (in_array($file_type, ['ppt', 'pptx'])) {
        $icon_class = 'fa-file-powerpoint';
        $icon_color = 'text-orange-500';
    }

    $preview_html = "
    <div class='preview-placeholder'>
        <div class='text-center'>
            <i class='fas {$icon_class} text-2xl {$icon_color}'></i>
        </div>
    </div>";
}        ?>
            <a href="file_view.php?file_id=<?php echo $file_id; ?>" class="block">
                <div class="file-card bg-white rounded-lg shadow-md overflow-hidden h-full">
                    <?php echo $preview_html; ?>
                    <div class="p-3">
                        <h4 class="font-medium text-gray-800 text-sm truncate" title="<?php echo $file_title; ?>">
                            <?php echo $file_title; ?>
                        </h4>
                        <span class="text-xs text-gray-500 mt-1 flex items-center">
                            <i class="far fa-clock mr-1"></i>
                            <?php echo date('M j, Y', strtotime($file['uploaded_at'] ?? $file['created_at'])); ?>
                        </span>
                    </div>
                </div>
            </a>
        <?php endwhile; ?>
    <?php endif; ?>
</div>
                </div>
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
</body>
</html>