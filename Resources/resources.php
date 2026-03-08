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

// AJAX endpoint to get file data (must be at the top!)
if (isset($_GET['action']) && $_GET['action'] === 'get_file' && isset($_GET['id'])) {
    $file_id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM resource_files WHERE id = ? AND teacher_id = ? AND course_code = ? AND section_name = ?");
    $stmt->bind_param("isss", $file_id, $teacher_id, $course_code, $section_name);
    $stmt->execute();
    $file = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    header('Content-Type: application/json');
    echo json_encode(['success' => !!$file, 'file' => $file]);
    exit;
}

// Define allowed file types
$allowed = [
    'pdf','doc','docx','rtf','odt','txt','md','tex',
    'xls','xlsx','ods','csv','tsv',
    'ppt','pptx','odp','key',
    'jpg','jpeg','png','gif','bmp','tiff','svg','webp','heif','heic',
    'mp4','avi','mov','wmv','mkv','flv','webm',
    'mp3','wav','aac','ogg','flac','m4a','wma',
    'zip','rar','7z','tar','gz','bz2','xz',
    'html','htm','css','js','ts','php','py','java','c','cpp','h','cs','rb','go','swift',
    'sql','db','sqlite','mdb','accdb','json','xml','yml','yaml',
    'stl','obj','fbx','dae','blend','3ds',
    'epub','mobi','azw','djvu',
    'exe','msi','bat','sh','apk','ipa','bin','iso','dmg',
    'other'
];

// Handle file upload
if (isset($_POST['upload_file'])) {
    $folder_id = $_POST['folder_id'] ?? null;
    $file_title = trim($_POST['file_title'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (empty($_FILES['file']['name'])) {
        $_SESSION['message'] = "Please select a file to upload.";
        header("Location: resources.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name));
        exit;
    }

    $original_file_name = basename($_FILES['file']['name']);
    $tmp_name = $_FILES['file']['tmp_name'];
    $file_type = strtolower(pathinfo($original_file_name, PATHINFO_EXTENSION));

    if (!in_array($file_type, $allowed)) {
        $file_type = 'other';
    }

    $base_dir = __DIR__ . "/resources/teacher_$teacher_id/$course_code/$section_name/";

    if ($folder_id) {
        $folder_info = $conn->prepare("SELECT folder_name FROM resource_folders WHERE id = ? AND teacher_id = ? AND course_code = ? AND section_name = ?");
        $folder_info->bind_param("isss", $folder_id, $teacher_id, $course_code, $section_name);
        $folder_info->execute();
        $folder_row = $folder_info->get_result()->fetch_assoc();
        $folder_info->close();

        if ($folder_row) {
            $base_dir .= $folder_row['folder_name'] . '/';
        }
    }

    if (!file_exists($base_dir) && !mkdir($base_dir, 0755, true)) {
        $_SESSION['message'] = "Failed to create upload directory.";
        header("Location: resources.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name));
        exit;
    }

    $file_path = $base_dir . $original_file_name;

    if (!move_uploaded_file($tmp_name, $file_path)) {
        $_SESSION['message'] = "Upload failed: Could not move file.";
        header("Location: resources.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name));
        exit;
    }

    $display_title = $file_title ?: $original_file_name;
    $final_description = $description ?: null;

    $stmt = $conn->prepare("INSERT INTO resource_files 
        (folder_id, teacher_id, file_name, file_title, description, file_type, file_path, course_code, section_name) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt->bind_param("issssssss", $folder_id, $teacher_id, $original_file_name, $display_title, $final_description, $file_type, $file_path, $course_code, $section_name);

    if (!$stmt->execute()) {
        $_SESSION['message'] = "Database error: " . htmlspecialchars($stmt->error);
    } else {
        $_SESSION['message'] = "File uploaded successfully.";
    }
    $stmt->close();

    header("Location: resources.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name));
    exit;
}

// Handle file update
if (isset($_POST['update_file'])) {
    $file_id = (int)$_POST['file_id'];
    $new_title = trim($_POST['updated_file_title']);
    $new_description = trim($_POST['updated_description']);
    $replace_file = isset($_POST['replace_file']);

    $stmt = $conn->prepare("SELECT * FROM resource_files WHERE id = ? AND teacher_id = ? AND course_code = ? AND section_name = ?");
    $stmt->bind_param("isss", $file_id, $teacher_id, $course_code, $section_name);
    $stmt->execute();
    $file = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($file) {
        $updates = [];
        $params = [];
        $types = "";

        if ($new_title && $new_title !== ($file['file_title'] ?? $file['file_name'])) {
            $updates[] = "file_title = ?";
            $params[] = $new_title;
            $types .= "s";
        }

        if ($new_description !== $file['description']) {
            $updates[] = "description = ?";
            $params[] = $new_description === '' ? null : $new_description;
            $types .= "s";
        }

        if ($replace_file && !empty($_FILES['new_file']['name'])) {
            $new_name = basename($_FILES['new_file']['name']);
            $tmp = $_FILES['new_file']['tmp_name'];
            $type = strtolower(pathinfo($new_name, PATHINFO_EXTENSION));

            if (!in_array($type, $allowed)) {
                $type = 'other';
            }

            if (!empty($file['file_path']) && file_exists($file['file_path'])) {
                unlink($file['file_path']);
            }

            $upload_dir = dirname($file['file_path']) . '/';
            $new_path = $upload_dir . $new_name;

            if (move_uploaded_file($tmp, $new_path)) {
                $updates[] = "file_name = ?, file_path = ?, file_type = ?";
                $params[] = $new_name;
                $params[] = $new_path;
                $params[] = $type;
                $types .= "sss";
            } else {
                $_SESSION['message'] = "Failed to replace file.";
                header("Location: resources.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name));
                exit;
            }
        }

        if (!empty($updates)) {
            $set_clause = implode(", ", $updates);
            $query = "UPDATE resource_files SET $set_clause WHERE id = ?";
            $update_stmt = $conn->prepare($query);
            $types .= "i";
            $params[] = $file_id;
            $update_stmt->bind_param($types, ...$params);
            $update_stmt->execute();
            $update_stmt->close();
        }

        $_SESSION['message'] = "File updated.";
    } else {
        $_SESSION['message'] = "File not found.";
    }

    header("Location: resources.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name));
    exit;
}

// Handle file deletion
if (isset($_GET['delete_file'])) {
    $file_id = (int)$_GET['delete_file'];

    $stmt = $conn->prepare("SELECT file_path FROM resource_files WHERE id = ? AND teacher_id = ? AND course_code = ? AND section_name = ?");
    $stmt->bind_param("isss", $file_id, $teacher_id, $course_code, $section_name);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        if (!empty($row['file_path']) && file_exists($row['file_path'])) {
            unlink($row['file_path']);
        }
        $stmt2 = $conn->prepare("DELETE FROM resource_files WHERE id = ?");
        $stmt2->bind_param("i", $file_id);
        $stmt2->execute();
        $stmt2->close();
        $_SESSION['message'] = "File deleted.";
    }
    $stmt->close();

    header("Location: resources.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name));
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

// Fetch files (only essential info)
$files = [];
$stmt = $conn->prepare("
    SELECT rf.*, f.folder_name as folder_name_real
    FROM resource_files rf
    LEFT JOIN resource_folders f ON rf.folder_id = f.id
    WHERE rf.teacher_id = ? AND rf.course_code = ? AND rf.section_name = ?
    ORDER BY rf.file_title
");
$stmt->bind_param("sss", $teacher_id, $course_code, $section_name);
$stmt->execute();
$files_result = $stmt->get_result();
while ($row = $files_result->fetch_assoc()) {
    $files[] = $row;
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
    <title>Resources - <?= htmlspecialchars($course['course_name'] ?? $course_code) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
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
        
        #edit-modal {
            transition: opacity 0.3s ease;
        }
        
        .modal-content {
            transform: scale(0.9);
            transition: transform 0.3s ease;
        }
        
        #edit-modal:not(.hidden) .modal-content {
            transform: scale(1);
        }
        
        /* Preview modal styling */
        #preview-modal iframe, #preview-modal video, #preview-modal audio {
            width: 100%;
            height: 80vh;
            border: none;
        }
        
        #preview-modal img {
            max-width: 100%;
            max-height: 80vh;
            display: block;
            margin: 0 auto;
        }
        
        .preview-content {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 50vh;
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
                <p class="text-gray-700 font-medium"><?= htmlspecialchars($course['course_name'] ?? 'Unknown') ?></p>
                <p class="text-sm text-gray-500 mt-1"><?= htmlspecialchars($course_code) ?> - <?= htmlspecialchars($section_name) ?></p>
            </div>
            
            <div class="bg-blue-50 rounded-xl p-4 border border-blue-100">
                <h3 class="font-semibold text-gray-800 mb-2">Your Role</h3>
                <p class="text-gray-700 font-medium capitalize">teacher</p>
                <p class="text-sm text-blue-600 mt-1">Manage resources</p>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="mt-6 bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp" style="animation-delay: 0.2s;">
            <h3 class="text-lg font-bold text-gray-800 mb-4">Quick Actions</h3>
            
            <button onclick="location.href='../class.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'" 
                    class="w-full py-3 rounded-xl font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 shadow-md transition transform hover:-translate-y-1 btn-hover mb-3">
                <i class="fas fa-arrow-left mr-2"></i> Back to Class
            </button>
            
            <button onclick="location.href='folder.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'" 
                    class="w-full py-3 rounded-xl font-medium bg-green-100 hover:bg-green-200 text-green-800 shadow-md transition transform hover:-translate-y-1 btn-hover mb-3">
                <i class="fas fa-folder mr-2"></i> Manage Folders
            </button>


            <button onclick="location.href='f.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'" 
                    class="w-full py-3 rounded-xl font-medium bg-green-100 hover:bg-green-200 text-green-800 shadow-md transition transform hover:-translate-y-1 btn-hover mb-3">
                <i class="fas fa-folder mr-2"></i> See Materials
            </button>
        </div>
    </div>
    
    <!-- Main Resources Content -->
    <div class="w-full md:w-3/4">
        <div class="bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-3xl font-bold text-green-600">Resources</h1>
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

            <!-- Upload File -->
            <div class="bg-gray-50 rounded-xl p-6 mb-8 border border-gray-100">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Upload File</h2>
                
                <form method="post" enctype="multipart/form-data" class="space-y-4">
                    <div>
                        <label for="folder_id" class="block text-sm font-medium text-gray-700 mb-2">Folder</label>
                        <select name="folder_id" id="folder_id" class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-green-500 transition">
                            <option value="">No Folder</option>
                            <?php foreach ($folders as $id => $f): ?>
                                <option value="<?= $id ?>"><?= htmlspecialchars($f['folder_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label for="file_title" class="block text-sm font-medium text-gray-700 mb-2">Title *</label>
                        <input type="text" id="file_title" name="file_title" required 
                               class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-green-500 transition"
                               placeholder="e.g., Week 3 Lecture Slides">
                    </div>
                    
                    <!-- Added back the description field -->
                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                        <textarea id="description" name="description" rows="3" 
                                  class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-green-500 transition"
                                  placeholder="Optional description of the file"></textarea>
                    </div>
                    
                    <div>
                        <label for="file" class="block text-sm font-medium text-gray-700 mb-2">Select File *</label>
                        <div class="flex items-center">
                            <input type="file" id="file" name="file" required 
                                   class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-green-50 file:text-green-700 hover:file:bg-green-100 transition">
                        </div>
                    </div>
                    
                    <div class="flex justify-end">
                        <button type="submit" name="upload_file" 
                                class="px-6 py-3 rounded-lg font-bold bg-green-600 hover:bg-green-700 text-white shadow-lg transition transform hover:-translate-y-1 btn-hover">
                            <i class="fas fa-upload mr-2"></i> Upload File
                        </button>
                    </div>
                </form>
            </div>

            <!-- Files List (Minimal View) -->
            <div class="bg-gray-50 rounded-xl p-6 border border-gray-100">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Uploaded Files</h2>
                
                <?php if (empty($files)): ?>
                    <p class="text-gray-500 italic py-6 text-center">No files uploaded yet.</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($files as $file): ?>
                            <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-200 flex items-center justify-between">
                                <div class="flex-1 min-w-0">
                                    <h3 class="font-medium text-gray-800 truncate"><?= htmlspecialchars($file['file_title']) ?></h3>
                                    <p class="text-sm text-gray-500 mt-1">
                                        <?= htmlspecialchars($file['folder_name_real'] ?? 'No folder') ?> • <?= ucfirst($file['file_type']) ?>
                                        
                                            
                                        
                                    </p>
                                </div>
                                
                                <div class="flex space-x-2 ml-4">
                                    <!-- Preview (opens in new tab) -->
                                    <?php
                                    $ext = $file['file_type'];
                                    // Fix the file path for preview - use relative path from web root
                                    $path = "resources/teacher_$teacher_id/$course_code/$section_name/";
                                    if ($file['folder_id']) {
                                        $folder_name = $file['folder_name_real'] ?? '';
                                        if ($folder_name) {
                                            $path .= $folder_name . '/';
                                        }
                                    }
                                    $path .= $file['file_name'];
                                    $full_path = htmlspecialchars($path);
                                    ?>
                                    <?php if (in_array($ext, ['pdf','jpg','jpeg','png','gif','webp','mp4','mp3','wav','ogg'])): ?>
                                        <button onclick="openPreviewModal('<?= $full_path ?>', '<?= $ext ?>')" class="text-green-600 hover:text-green-900 p-2 rounded-full hover:bg-green-50 transition">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    <?php else: ?>
                                        <a href="<?= $full_path ?>" download class="text-blue-600 hover:text-blue-900 p-2 rounded-full hover:bg-blue-50 transition">
                                            <i class="fas fa-download"></i>
                                        </a>
                                    <?php endif; ?>
                                    
                                    <!-- Edit Button (Opens Modal) -->
                                    <button onclick="openEditModal(<?= $file['id'] ?>)" class="text-yellow-600 hover:text-yellow-900 p-2 rounded-full hover:bg-yellow-50 transition">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    
                                    <!-- Delete -->
                                    <a href="?delete_file=<?= $file['id'] ?>&course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>" 
                                       onclick="return confirm('Are you sure you want to delete this file?')" 
                                       class="text-red-600 hover:text-red-900 p-2 rounded-full hover:bg-red-50 transition">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Edit Modal (Full Screen Overlay) -->
<div id="edit-modal" class="hidden fixed inset-0 z-50 overflow-auto bg-black bg-opacity-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-y-auto modal-content">
        <div class="flex justify-between items-center p-6 border-b border-gray-200">
            <h2 class="text-2xl font-bold text-gray-800">Edit Resource</h2>
            <button type="button" onclick="closeEditModal()" class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-times text-2xl"></i>
            </button>
        </div>
        
        <div class="p-6">
            <form method="post" enctype="multipart/form-data" id="edit-form" class="space-y-6">
                <input type="hidden" name="file_id" id="edit-file-id">
                
                <div>
                    <label for="updated_file_title" class="block text-sm font-medium text-gray-700 mb-2">Title *</label>
                    <input type="text" id="updated_file_title" name="updated_file_title" required 
                           class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-green-500 transition">
                </div>
                
                <div>
                    <label for="updated_description" class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea id="updated_description" name="updated_description" rows="4" 
                              class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-green-500 transition"
                              placeholder="Add notes about this resource..."></textarea>
                </div>
                
                <div class="border-t pt-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Replace File</h3>
                    <div class="flex items-center mb-4">
                        <input type="checkbox" id="replace_file" name="replace_file" class="h-5 w-5 text-green-600 focus:ring-green-500 border-gray-300 rounded">
                        <label for="replace_file" class="ml-2 block text-sm text-gray-700">
                            Replace current file
                        </label>
                    </div>
                    
                    <div id="file-upload-area" class="hidden">
                        <label for="new_file" class="block text-sm font-medium text-gray-700 mb-2">New File</label>
                        <input type="file" name="new_file" id="new_file" 
                               class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-green-50 file:text-green-700 hover:file:bg-green-100 transition">
                    </div>
                </div>
                
                <div class="flex justify-end space-x-4 pt-6">
                    <button type="button" onclick="closeEditModal()"
                            class="px-6 py-3 text-gray-700 bg-gray-200 rounded-lg hover:bg-gray-300 transition">
                        Cancel
                    </button>
                    <button type="submit" name="update_file" 
                            class="px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                        Update Resource
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Preview Modal -->
<div id="preview-modal" class="hidden fixed inset-0 z-50 overflow-auto bg-black bg-opacity-75 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-6xl max-h-[90vh] overflow-y-auto modal-content">
        <div class="flex justify-between items-center p-6 border-b border-gray-200">
            <h2 class="text-2xl font-bold text-gray-800">Preview Resource</h2>
            <button type="button" onclick="closePreviewModal()" class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-times text-2xl"></i>
            </button>
        </div>
        
        <div class="p-6 preview-content" id="preview-content">
            <!-- Preview content will be inserted here -->
        </div>
        
        <div class="flex justify-end p-6 border-t border-gray-200">
            <button type="button" onclick="closePreviewModal()"
                    class="px-6 py-3 text-gray-700 bg-gray-200 rounded-lg hover:bg-gray-300 transition">
                Close Preview
            </button>
        </div>
    </div>
</div>


<!-- Custom JavaScript -->
<script>
    // Open edit modal and populate data
    function openEditModal(fileId) {
        fetch(`resources.php?action=get_file&id=${fileId}&course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('edit-file-id').value = data.file.id;
                    document.getElementById('updated_file_title').value = data.file.file_title;
                    document.getElementById('updated_description').value = data.file.description || '';
                    document.getElementById('replace_file').checked = false;
                    document.getElementById('file-upload-area').classList.add('hidden');
                    
                    // Show modal
                    document.getElementById('edit-modal').classList.remove('hidden');
                    document.body.style.overflow = 'hidden'; // Prevent scrolling
                }
            })
            .catch(err => console.error('Error loading file:', err));
    }
    
    // Close edit modal
    function closeEditModal() {
        document.getElementById('edit-modal').classList.add('hidden');
        document.body.style.overflow = 'auto'; // Re-enable scrolling
    }
    
    // Open preview modal
    function openPreviewModal(filePath, fileType) {
        const previewContent = document.getElementById('preview-content');
        previewContent.innerHTML = '';
        
        if (fileType === 'pdf') {
            previewContent.innerHTML = `<iframe src="${filePath}"></iframe>`;
        } else if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(fileType)) {
            previewContent.innerHTML = `<img src="${filePath}" alt="Preview">`;
        } else if (['mp4', 'webm'].includes(fileType)) {
            previewContent.innerHTML = `<video controls><source src="${filePath}" type="video/${fileType}">Your browser does not support the video tag.</video>`;
        } else if (['mp3', 'wav', 'ogg'].includes(fileType)) {
            previewContent.innerHTML = `<audio controls><source src="${filePath}" type="audio/${fileType}">Your browser does not support the audio tag.</audio>`;
        } else {
            previewContent.innerHTML = `<div class="text-center p-8"><i class="fas fa-file text-6xl text-gray-400 mb-4"></i><p class="text-gray-600">Preview not available for this file type.</p><p class="text-sm text-gray-500 mt-2">Click the download button to get the file.</p></div>`;
        }
        
        // Show modal
        document.getElementById('preview-modal').classList.remove('hidden');
        document.body.style.overflow = 'hidden'; // Prevent scrolling
    }
    
    // Close preview modal
    function closePreviewModal() {
        document.getElementById('preview-modal').classList.add('hidden');
        document.body.style.overflow = 'auto'; // Re-enable scrolling
    }
    
    // Toggle file upload area when checkbox changes
    document.getElementById('replace_file')?.addEventListener('change', function() {
        const area = document.getElementById('file-upload-area');
        if (this.checked) {
            area.classList.remove('hidden');
        } else {
            area.classList.add('hidden');
        }
    });

    // Close modals on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeEditModal();
            closePreviewModal();
        }
    });

    // Close modals when clicking outside
    document.getElementById('edit-modal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeEditModal();
        }
    });
    
    document.getElementById('preview-modal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closePreviewModal();
        }
    });
</script>

</body>
</html>