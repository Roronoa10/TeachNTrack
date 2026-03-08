<?php

require_once '../auth.php';
require_teacher_auth(); // Only teachers

// Ensure session is started
if (!isset($_SESSION)) {
    session_start();
}

$teacher_id = $_SESSION['user_id'];

// Get course and section from URL
$course_code = $_GET['course_code'] ?? '';
$section_name = $_GET['section_name'] ?? '';

if (!$course_code || !$section_name) {
    header("Location: ../" . $_SESSION['user_type'] . "_dashboard.php?error=missing_params");
    exit;
}

// Verify teacher teaches this course/section
$stmt = $conn->prepare("SELECT * FROM teacher_courses WHERE teacher_id = ? AND course_code = ? AND section_name = ?");
$stmt->bind_param("sss", $teacher_id, $course_code, $section_name);
$stmt->execute();
if ($stmt->get_result()->num_rows == 0) {
    header("Location: ../" . $_SESSION['user_type'] . "_dashboard.php?error=access_denied");
    exit;
}
$stmt->close();

// Handle folder creation
if (isset($_POST['create_folder'])) {
    $folder_name = trim($_POST['folder_name']);
    if (!empty($folder_name)) {
        $stmt = $conn->prepare("INSERT INTO resource_folders (folder_name, teacher_id, course_code, section_name) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $folder_name, $teacher_id, $course_code, $section_name);
        $stmt->execute();
        $stmt->close();
        $_SESSION['message'] = "Folder created.";
    }
    header("Location: folder.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name));
    exit;
}

// Handle folder rename
if (isset($_POST['rename_folder'])) {
    $folder_id = (int)$_POST['folder_id'];
    $new_name = trim($_POST['new_folder_name']);

    if (!empty($new_name)) {
        $stmt = $conn->prepare("UPDATE resource_folders SET folder_name = ? WHERE id = ? AND teacher_id = ? AND course_code = ? AND section_name = ?");
        $stmt->bind_param("sisss", $new_name, $folder_id, $teacher_id, $course_code, $section_name);
        $stmt->execute();
        $stmt->close();
        $_SESSION['message'] = "Folder renamed.";
    }
    header("Location: folder.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name));
    exit;
}

// Handle folder deletion
if (isset($_GET['delete_folder'])) {
    $folder_id = (int)$_GET['delete_folder'];

    $stmt = $conn->prepare("SELECT id FROM resource_files WHERE folder_id = ? AND course_code = ? AND section_name = ?");
    $stmt->bind_param("iss", $folder_id, $course_code, $section_name);
    $stmt->execute();
    if ($stmt->get_result()->num_rows == 0) {
        $stmt2 = $conn->prepare("DELETE FROM resource_folders WHERE id = ? AND teacher_id = ? AND course_code = ? AND section_name = ?");
        $stmt2->bind_param("isss", $folder_id, $teacher_id, $course_code, $section_name);
        $stmt2->execute();
        $stmt2->close();
        $_SESSION['message'] = "Folder deleted.";
    } else {
        $_SESSION['message'] = "Cannot delete: folder has files.";
    }
    $stmt->close();

    header("Location: folder.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name));
    exit;
}

// Fetch folders
$folders = [];
$stmt = $conn->prepare("SELECT * FROM resource_folders WHERE teacher_id = ? AND course_code = ? AND section_name = ? ORDER BY folder_name");
$stmt->bind_param("sss", $teacher_id, $course_code, $section_name);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $folders[$row['id']] = $row;
}
$stmt->close();

// Fetch course name
$course_query = $conn->prepare("SELECT course_name FROM courses WHERE course_code = ?");
$course_query->bind_param("s", $course_code);
$course_query->execute();
$course_result = $course_query->get_result();
$course = $course_result->fetch_assoc();
$course_query->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Folders - <?= htmlspecialchars($course['course_name'] ?? $course_code) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
                <p class="text-gray-700 font-medium"><?= htmlspecialchars($course['course_name'] ?? 'Unknown') ?></p>
                <p class="text-sm text-gray-500 mt-1"><?= htmlspecialchars($course_code) ?> - <?= htmlspecialchars($section_name) ?></p>
            </div>
            
            <div class="bg-blue-50 rounded-xl p-4 border border-blue-100">
                <h3 class="font-semibold text-gray-800 mb-2">Your Role</h3>
                <p class="text-gray-700 font-medium capitalize">teacher</p>
                <p class="text-sm text-blue-600 mt-1">Manage folders and resources</p>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="mt-6 bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp" style="animation-delay: 0.2s;">
            <h3 class="text-lg font-bold text-gray-800 mb-4">Quick Actions</h3>
            
            <button onclick="location.href='../class.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'" 
                    class="w-full py-3 rounded-xl font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 shadow-md transition transform hover:-translate-y-1 btn-hover mb-3">
                <i class="fas fa-arrow-left mr-2"></i> Back to Class
            </button>
            
            <button onclick="location.href='resources.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'" 
                    class="w-full py-3 rounded-xl font-medium bg-green-100 hover:bg-green-200 text-green-800 shadow-md transition transform hover:-translate-y-1 btn-hover mb-3">
                <i class="fas fa-file-alt mr-2"></i> Manage Files
            </button>
            
            
        </div>
    </div>
    
    <!-- Main Folders Content -->
    <div class="w-full md:w-3/4">
        <div class="bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-3xl font-bold text-green-600">Folders</h1>
                <div class="flex items-center space-x-2">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                        <i class="fas fa-folder-open mr-1"></i> <?= htmlspecialchars($section_name) ?>
                    </span>
                </div>
            </div>

            <?php if (isset($_SESSION['message'])): ?>
                <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-r-lg animate-fadeInUp">
                    <i class="fas fa-check-circle mr-2"></i> <?= htmlspecialchars($_SESSION['message']) ?>
                </div>
                <?php unset($_SESSION['message']); ?>
            <?php endif; ?>

            <!-- Create Folder -->
            <div class="bg-gray-50 rounded-xl p-6 mb-8 border border-gray-100">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Create New Folder</h2>
                
                <form method="post" class="space-y-4">
                    <div>
                        <label for="folder_name" class="block text-sm font-medium text-gray-700 mb-2">Folder Name *</label>
                        <input type="text" id="folder_name" name="folder_name" required 
                               class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-green-500 transition form-control"
                               placeholder="e.g., Lecture Notes, Assignments">
                    </div>
                    
                    <div class="flex justify-end">
                        <button type="submit" name="create_folder" 
                                class="px-6 py-3 rounded-lg font-bold bg-green-600 hover:bg-green-700 text-white shadow-lg transition transform hover:-translate-y-1 btn-hover">
                            <i class="fas fa-folder-plus mr-2"></i> Create Folder
                        </button>
                    </div>
                </form>
            </div>

            <!-- Folders List -->
            <div class="bg-gray-50 rounded-xl p-6 border border-gray-100">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Existing Folders</h2>
                
                <ul class="space-y-3">
                    <?php if (empty($folders)): ?>
                        <li class="text-gray-500 italic py-6 text-center">No folders created yet.</li>
                    <?php else: ?>
                        <?php foreach ($folders as $folder): ?>
                            <li class="flex items-center justify-between bg-white p-4 rounded-lg shadow-sm border border-gray-200">
                                <div class="flex items-center">
                                    <i class="fas fa-folder text-green-500 mr-3 text-lg"></i>
                                    <span class="font-medium text-gray-800"><?= htmlspecialchars($folder['folder_name']) ?></span>
                                </div>
                                
                                <div class="flex space-x-2">
                                    <!-- Rename Form (Inline Modal Trigger) -->
                                    <button onclick="document.getElementById('edit_<?= $folder['id'] ?>').classList.remove('hidden')" 
                                            class="px-3 py-1 bg-yellow-500 text-white text-sm rounded hover:bg-yellow-600 transition">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    
                                    <!-- Delete Button -->
                                    <a href="?delete_folder=<?= $folder['id'] ?>&course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>" 
                                       onclick="return confirm('Are you sure you want to delete this folder? All files inside will be lost.')" 
                                       class="px-3 py-1 bg-red-600 text-white text-sm rounded hover:bg-red-700 transition">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </li>

                            <!-- Edit Modal (Hidden by default) -->
                            <tr id="edit_<?= $folder['id'] ?>" class="hidden fixed inset-0 z-50 overflow-auto bg-black bg-opacity-50 flex items-center justify-center p-4">
                                <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-6 animate-fadeInUp">
                                    <div class="flex justify-between items-center mb-4">
                                        <h3 class="text-xl font-bold text-gray-800">Rename Folder</h3>
                                        <button onclick="this.closest('.fixed').classList.add('hidden')" class="text-gray-500 hover:text-gray-700">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                    
                                    <form method="post" class="space-y-4">
                                        <input type="hidden" name="folder_id" value="<?= $folder['id'] ?>">
                                        
                                        <div>
                                            <label for="new_folder_name" class="block text-sm font-medium text-gray-700 mb-2">New Name *</label>
                                            <input type="text" id="new_folder_name" name="new_folder_name" value="<?= htmlspecialchars($folder['folder_name']) ?>" required 
                                                   class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-green-500 transition">
                                        </div>
                                        
                                        <div class="flex justify-end space-x-3 pt-4">
                                            <button type="button" onclick="this.closest('.fixed').classList.add('hidden')"
                                                    class="px-4 py-2 text-gray-700 bg-gray-200 rounded-lg hover:bg-gray-300 transition">
                                                Cancel
                                            </button>
                                            <button type="submit" name="rename_folder" 
                                                    class="px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                                                Save Changes
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="bg-gray-800 text-white py-6 px-6 mt-auto transition-all duration-500">
    <div class="max-w-7xl mx-auto text-center">
        <p class="text-gray-400">© <?= date('Y'); ?> Student Wall. All rights reserved.</p>
    </div>
</footer>


<!-- Custom JavaScript -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.fixed').forEach(modal => {
                    modal.classList.add('hidden');
                });
            }
        });
    });
</script>

</body>
</html>