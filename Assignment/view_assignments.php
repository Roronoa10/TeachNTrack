<?php
session_start();
require_once '../connection.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'teacher') {
    header("Location: ../Initial/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_code = isset($_GET['course_code']) ? trim($_GET['course_code']) : '';
$section_name = isset($_GET['section_name']) ? trim($_GET['section_name']) : '';

// Validate course access
$valid_course = false;
$course_info = null;

if (!empty($course_code) && !empty($section_name)) {
    $sql = "SELECT c.* FROM courses c 
            JOIN teacher_courses tc ON c.course_code = tc.course_code 
            WHERE c.course_code = ? AND tc.teacher_id = ? AND tc.section_name = ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) die("DB Error: " . $conn->error);
    $stmt->bind_param("sss", $course_code, $teacher_id, $section_name);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $valid_course = true;
        $course_info = $result->fetch_assoc();
    }
}

if (!$valid_course) {
    header("Location: ../Teacher/teacher_dashboard.php?error=invalid_course");
    exit();
}

// Handle form submission for updating assignments
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_assignment'])) {
    $assignment_id = $_POST['assignment_id'] ?? null;
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['assignment_category'] ?? '');
    $instructions = trim($_POST['instructions'] ?? '');
    $due_date = trim($_POST['due_date'] ?? '');
    $due_time = trim($_POST['due_time'] ?? '');
    $allow_late = isset($_POST['allow_late']) ? 1 : 0;

    // Validate assignment ownership
    $check_sql = "SELECT a.* FROM assignments a 
                  JOIN teacher_courses tc ON a.course_code = tc.course_code AND a.section_name = tc.section_name 
                  WHERE a.assignment_id = ? AND tc.teacher_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ii", $assignment_id, $teacher_id);
    $check_stmt->execute();
    $assignment_check = $check_stmt->get_result();

    if ($assignment_check->num_rows > 0) {
        // Construct due datetime
        $due_datetime = (!empty($due_date) && !empty($due_time)) ? "$due_date $due_time:00" : null;

        // Update assignment
        $update_sql = "UPDATE assignments SET title=?, instructions=?, assignment_type=?, 
                       due_date=?, allow_late_submission=?, updated_at=NOW() WHERE assignment_id=?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("sssssi", $title, $instructions, $category, $due_datetime, $allow_late, $assignment_id);
        
        if ($update_stmt->execute()) {
            // Handle file upload if new file is provided
            if (isset($_FILES['new_file']) && $_FILES['new_file']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = "../Student_Wall/uploads/assignments/$assignment_id/";
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $file_name = basename($_FILES['new_file']['name']);
                $file_tmp = $_FILES['new_file']['tmp_name'];
                $file_size = $_FILES['new_file']['size'];
                $file_path = $upload_dir . $file_name;

                // Validate file size (max 10MB)
                if ($file_size <= 10 * 1024 * 1024) {
                    if (move_uploaded_file($file_tmp, $file_path)) {
                        // Delete existing files for this assignment
                        $delete_sql = "DELETE FROM assignment_files WHERE assignment_id = ?";
                        $delete_stmt = $conn->prepare($delete_sql);
                        $delete_stmt->bind_param("i", $assignment_id);
                        $delete_stmt->execute();

                        // Insert new file
                        $file_sql = "INSERT INTO assignment_files (assignment_id, file_name, file_path, file_size) VALUES (?, ?, ?, ?)";
                        $file_stmt = $conn->prepare($file_sql);
                        $file_stmt->bind_param("issi", $assignment_id, $file_name, $file_path, $file_size);
                        $file_stmt->execute();
                    }
                }
            }
            
            $success_message = "Assignment updated successfully!";
        } else {
            $error_message = "Error updating assignment: " . $update_stmt->error;
        }
    } else {
        $error_message = "Invalid assignment or permission denied.";
    }
}

// Handle assignment deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_assignment'])) {
    $assignment_id = $_POST['assignment_id'] ?? null;

    // Validate assignment ownership
    $check_sql = "SELECT a.* FROM assignments a 
                  JOIN teacher_courses tc ON a.course_code = tc.course_code AND a.section_name = tc.section_name 
                  WHERE a.assignment_id = ? AND tc.teacher_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ii", $assignment_id, $teacher_id);
    $check_stmt->execute();
    $assignment_check = $check_stmt->get_result();

    if ($assignment_check->num_rows > 0) {
        $conn->begin_transaction();
        try {
            // Delete files physically from server
            $file_sql = "SELECT file_path FROM assignment_files WHERE assignment_id = ?";
            $file_stmt = $conn->prepare($file_sql);
            $file_stmt->bind_param("i", $assignment_id);
            $file_stmt->execute();
            $file_result = $file_stmt->get_result();
            
            while ($file = $file_result->fetch_assoc()) {
                if (file_exists($file['file_path'])) {
                    unlink($file['file_path']);
                }
            }
            
            // Delete assignment directory if exists
            $assignment_dir = "../Student_Wall/uploads/assignments/$assignment_id/";
            if (file_exists($assignment_dir)) {
                array_map('unlink', glob("$assignment_dir/*.*"));
                rmdir($assignment_dir);
            }
            
            // Delete from database
            $conn->query("DELETE FROM assignment_files WHERE assignment_id = $assignment_id");
            $conn->query("DELETE FROM student_submissions WHERE assignment_id = $assignment_id");
            $conn->query("DELETE FROM assignments WHERE assignment_id = $assignment_id");
            
            $conn->commit();
            $success_message = "Assignment deleted successfully!";
        } catch (Exception $e) {
            $conn->rollback();
            $error_message = "Error deleting assignment: " . $e->getMessage();
        }
    } else {
        $error_message = "Invalid assignment or permission denied.";
    }
}

// Fetch assignments - FIXED: using assignment_id instead of id
$assignments = [];
$sql = "SELECT * FROM assignments 
        WHERE course_code = ? AND section_name = ? 
        ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $course_code, $section_name);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    // Get files - FIXED: using assignment_id instead of id
    $file_sql = "SELECT * FROM assignment_files WHERE assignment_id = ?";
    $file_stmt = $conn->prepare($file_sql);
    $file_stmt->bind_param("i", $row['assignment_id']);
    $file_stmt->execute();
    $file_result = $file_stmt->get_result();
    $files = [];
    while ($f = $file_result->fetch_assoc()) {
        $files[] = $f;
    }
    $row['files'] = $files;
    $assignments[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assignments - <?php echo htmlspecialchars($course_info['course_name']); ?></title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <!-- Prevent CSP Warnings -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        blue: {
                            50: '#eff6ff', 100: '#dbeafe', 200: '#bfdbfe',
                            300: '#93c5fd', 400: '#60a5fa', 500: '#3b82f6',
                            600: '#2563eb', 700: '#1d4ed8', 800: '#1e40af', 900: '#1e3a8a'
                        },
                        sky: {
                            50: '#f0f9ff', 100: '#e0f2fe', 200: '#bae6fd',
                            300: '#7dd3fc', 400: '#38bdf8', 500: '#0ea5e9',
                            600: '#0284c7', 700: '#0369a1', 800: '#075985', 900: '#0c4a6e'
                        },
                        gray: {
                            50: '#f9fafb', 100: '#f3f4f6', 200: '#e5e7eb',
                            300: '#d1d5db', 400: '#9ca3af', 500: '#6b7280',
                            600: '#4b5563', 700: '#374151', 800: '#1f2937', 900: '#111827'
                        },
                        red: {
                            50: '#fef2f2', 100: '#fee2e2', 200: '#fecaca',
                            500: '#ef4444', 600: '#dc2626'
                        },
                        green: {
                            50: '#f0fdf4', 100: '#dcfce7', 500: '#22c55e', 600: '#16a34a'
                        }
                    }
                }
            }
        };
    </script>

    <style>
        #editModal, #deleteModal { z-index: 9999; }
        .file-preview-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.5rem;
            background-color: #f9fafb;
            border-radius: 0.5rem;
            border: 1px solid #e5e7eb;
            margin-bottom: 0.5rem;
        }
        .scrollbar-thin::-webkit-scrollbar { width: 6px; }
        .scrollbar-thin::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 3px; }
        .scrollbar-thin::-webkit-scrollbar-track { background: #f1f5f9; }
        .fade-in { animation: fadeIn 0.3s ease-in; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        .file-upload-area {
            border: 2px dashed #d1d5db;
            border-radius: 0.5rem;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s ease;
        }
        .file-upload-area:hover {
            border-color: #3b82f6;
            background-color: #f0f9ff;
        }
        .file-upload-area.dragover {
            border-color: #3b82f6;
            background-color: #dbeafe;
        }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-sky-50 flex flex-col transition-colors duration-500">

    <?php include '../nav.php'; ?>

    <!-- Success/Error Messages -->
    <?php if (isset($success_message)): ?>
        <div class="fixed top-20 right-4 z-50 fade-in">
            <div class="bg-green-50 border border-green-200 rounded-xl p-4 shadow-lg">
                <div class="flex items-center">
                    <i class="fas fa-check-circle text-green-500 text-xl mr-3"></i>
                    <span class="text-green-800 font-medium"><?php echo $success_message; ?></span>
                    <button onclick="this.parentElement.parentElement.parentElement.remove()" class="ml-4 text-green-600 hover:text-green-800">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        </div>
        <script>
            setTimeout(() => {
                const alert = document.querySelector('.fixed.top-20');
                if (alert) alert.remove();
            }, 5000);
        </script>
    <?php endif; ?>

    <?php if (isset($error_message)): ?>
        <div class="fixed top-20 right-4 z-50 fade-in">
            <div class="bg-red-50 border border-red-200 rounded-xl p-4 shadow-lg">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle text-red-500 text-xl mr-3"></i>
                    <span class="text-red-800 font-medium"><?php echo $error_message; ?></span>
                    <button onclick="this.parentElement.parentElement.parentElement.remove()" class="ml-4 text-red-600 hover:text-red-800">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        </div>
        <script>
            setTimeout(() => {
                const alert = document.querySelector('.fixed.top-20');
                if (alert) alert.remove();
            }, 5000);
        </script>
    <?php endif; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col md:flex-row p-6">

        <!-- Left Sidebar -->
        <div class="w-full md:w-1/4 mb-8 md:mb-0 md:mr-8">
            <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
                <h2 class="text-xl font-bold text-center text-blue-600 mb-6">Course Info</h2>

                <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 mb-5">
                    <h3 class="font-semibold text-gray-800 mb-1">Course Name</h3>
                    <p class="text-gray-700 font-medium"><?= htmlspecialchars($course_info['course_name']) ?></p>
                    <p class="text-sm text-gray-500 mt-1">
                        <?= htmlspecialchars($course_code) ?> • <?= htmlspecialchars($section_name) ?>
                    </p>
                </div>

                <div class="bg-sky-50 border border-sky-200 rounded-xl p-4">
                    <h3 class="font-semibold text-gray-800 mb-1">Your Role</h3>
                    <p class="text-gray-700 font-medium capitalize">Teacher</p>
                    <p class="text-sm text-sky-600 mt-1">Manage assignments & submissions</p>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="mt-6 bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Quick Actions</h3>

                <button onclick="location.href='../class.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'"
                        class="block w-full py-3 px-4 text-center rounded-xl font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 shadow-sm transition transform hover:-translate-y-1 mb-3">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Class
                </button>

                <button onclick="location.href='assignment.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'"
                        class="block w-full py-3 px-4 text-center rounded-xl font-medium bg-blue-100 hover:bg-blue-200 text-blue-800 shadow-sm transition transform hover:-translate-y-1 mb-3">
                    <i class="fas fa-plus-circle mr-2"></i> Create New Assignment
                </button>

                <button onclick="window.location.reload()"
                        class="w-full py-3 px-4 text-center rounded-xl font-medium bg-sky-100 hover:bg-sky-200 text-sky-800 shadow-sm transition transform hover:-translate-y-1">
                    <i class="fas fa-sync mr-2"></i> Refresh
                </button>
            </div>
        </div>

        <!-- Main Content Area -->
        <div class="w-full md:w-3/4">
            <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-2xl font-bold text-blue-600">Assignments</h1>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                        <i class="fas fa-tasks mr-1"></i> Manage
                    </span>
                </div>

                <p class="text-gray-700 mb-6">
                    View and manage all assignments for <strong><?= htmlspecialchars($course_info['course_name']) ?></strong>.
                </p>

                <?php if (empty($assignments)): ?>
                    <div class="text-center py-12">
                        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-blue-100 text-blue-600 mb-4">
                            <i class="fas fa-folder-open text-2xl"></i>
                        </div>
                        <h3 class="text-xl font-medium text-gray-800 mb-2">No Assignments Found</h3>
                        <p class="text-gray-500">Create your first assignment to get started.</p>
                        <button onclick="location.href='assignment.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'"
                                class="mt-4 px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg shadow transition">
                            <i class="fas fa-plus mr-2"></i> Create Assignment
                        </button>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($assignments as $assign): ?>
                            <button 
                                class="w-full text-left p-5 border border-gray-200 rounded-xl shadow-sm hover:shadow-md transition-all duration-300 bg-white hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-500 assignment-item"
                                onclick="openEditModal(<?= htmlspecialchars(json_encode($assign), ENT_QUOTES, 'UTF-8') ?>)">
                                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-center">
                                    <div>
                                        <p class="font-semibold text-gray-900"><?= htmlspecialchars($assign['title']) ?></p>
                                        <p class="text-sm text-gray-500"><?= htmlspecialchars($assign['assignment_type']) ?></p>
                                        <?php if (!empty($assign['files'])): ?>
                                            <p class="text-xs text-blue-600 mt-1">
                                                <i class="fas fa-paperclip mr-1"></i> Has attachment
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <p class="text-gray-700"><strong>Marks:</strong> <?= $assign['max_marks'] ?></p>
                                    </div>
                                    <div>
                                        <p><strong>Created:</strong> <?= date('M j', strtotime($assign['created_at'])) ?></p>
                                    </div>
                                    <div>
                                        <?php if ($assign['due_date']): ?>
                                            <p><strong>Due:</strong> <?= date('M j, H:i', strtotime($assign['due_date'])) ?></p>
                                        <?php else: ?>
                                            <p class="text-gray-500"><em>No due date</em></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="fixed inset-0 hidden flex items-center justify-center bg-black bg-opacity-50 transition-opacity duration-300">
        <div id="modalContent" class="bg-white rounded-2xl shadow-2xl p-6 w-full max-w-4xl mx-4 transform scale-95 opacity-0 transition-transform duration-300 max-h-screen overflow-y-auto scrollbar-thin">
            <form method="post" action="" enctype="multipart/form-data">
                <input type="hidden" name="assignment_id" id="modalAssignmentId">
                <input type="hidden" name="update_assignment" value="1">
                <input type="hidden" name="course_code" value="<?= htmlspecialchars($course_code) ?>">
                <input type="hidden" name="section_name" value="<?= htmlspecialchars($section_name) ?>">

                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-2xl font-bold text-gray-800">Edit Assignment</h3>
                    <button type="button" onclick="closeEditModal()" class="text-gray-500 hover:text-gray-700 text-2xl font-bold">&times;</button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Title *</label>
                        <input type="text" name="title" id="modalTitle" required
                               class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Category *</label>
                        <select name="assignment_category" id="modalCategory" required
                                class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <?php
                            // Refetch categories for this course type
                            $course_type = strtolower($course_info['course_type']) === 'lab' ? 'lab' : 'theory';
                            $cat_sql = "SELECT ac.category_name, ccs.assigned_mark 
                                        FROM course_category_selection ccs 
                                        JOIN assignment_categories ac ON ccs.category_id = ac.id 
                                        WHERE ac.category_type = ? ORDER BY ac.category_name";
                            $cat_stmt = $conn->prepare($cat_sql);
                            $cat_stmt->bind_param("s", $course_type);
                            $cat_stmt->execute();
                            $cat_result = $cat_stmt->get_result();
                            while ($cat = $cat_result->fetch_assoc()): ?>
                                <option value="<?= htmlspecialchars($cat['category_name']) ?>">
                                    <?= htmlspecialchars($cat['category_name']) ?> (<?= $cat['assigned_mark'] ?> marks)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Instructions</label>
                    <textarea name="instructions" id="modalInstructions" rows="4"
                              class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Due Date</label>
                        <input type="date" name="due_date" id="modalDueDate"
                               class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Due Time</label>
                        <input type="time" name="due_time" id="modalDueTime"
                               class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="flex items-center mb-6">
                    <input type="checkbox" name="allow_late" id="modalAllowLate" class="h-5 w-5 text-blue-600 rounded">
                    <label for="modalAllowLate" class="ml-2 text-sm text-gray-700">Allow late submissions</label>
                </div>

                <!-- File Attachment Section -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Assignment Attachment</label>
                    
                    <!-- Current File Display -->
                    <div id="currentFileSection" class="mb-4">
                        <div id="currentFileDisplay" class="p-3 bg-gray-50 rounded-lg border border-gray-200">
                            <p class="text-sm text-gray-500" id="noFileMessage">No file attached</p>
                            <div id="fileInfo" class="hidden">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <i class="fas fa-file text-blue-500 mr-2"></i>
                                        <div>
                                            <span id="fileName" class="font-medium text-gray-800"></span>
                                            <span id="fileSize" class="text-sm text-gray-500 ml-2"></span>
                                        </div>
                                    </div>
                                    <a id="fileDownload" href="#" target="_blank" class="text-blue-600 hover:text-blue-800">
                                        <i class="fas fa-download"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- File Upload Area -->
                    <div class="file-upload-area" id="fileUploadArea">
                        <i class="fas fa-cloud-upload-alt text-3xl text-gray-400 mb-2"></i>
                        <p class="text-gray-600 mb-1">Click to upload or drag and drop</p>
                        <p class="text-xs text-gray-500">Maximum file size: 10MB</p>
                        <input type="file" id="newFileUpload" name="new_file" class="hidden" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip,.rar">
                        <button type="button" onclick="document.getElementById('newFileUpload').click()" 
                                class="mt-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition">
                            Choose File
                        </button>
                    </div>
                    <div id="filePreview" class="mt-3"></div>
                </div>

                <!-- Action Buttons -->
                <div class="flex justify-between gap-3 pt-6 border-t">
                    <div>
                        <button type="button" onclick="confirmDelete()" class="px-6 py-2 bg-red-600 hover:bg-red-700 text-white font-medium rounded-lg shadow transition flex items-center">
                            <i class="fas fa-trash mr-2"></i> Delete Assignment
                        </button>
                    </div>
                    <div class="flex gap-3">
                        <button type="button" onclick="closeEditModal()" class="px-6 py-2 bg-gray-500 hover:bg-gray-600 text-white font-medium rounded-lg shadow transition">
                            <i class="fas fa-times mr-2"></i> Cancel
                        </button>
                        <button type="submit" class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg shadow transition">
                            <i class="fas fa-save mr-2"></i> Save Changes
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="fixed inset-0 hidden flex items-center justify-center bg-black bg-opacity-50 z-50">
        <div class="bg-white rounded-2xl shadow-2xl p-6 w-full max-w-md mx-4">
            <div class="text-center">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
                    <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-900 mt-3">Delete Assignment</h3>
                <p class="text-sm text-gray-500 mt-2">Are you sure you want to delete this assignment? This action cannot be undone.</p>
                
                <div class="mt-6 flex justify-center gap-3">
                    <button type="button" onclick="closeDeleteModal()" class="px-4 py-2 bg-gray-300 hover:bg-gray-400 text-gray-800 font-medium rounded-lg transition">
                        Cancel
                    </button>
                    <form method="post" action="" class="inline">
                        <input type="hidden" name="assignment_id" id="deleteAssignmentId">
                        <input type="hidden" name="delete_assignment" value="1">
                        <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-medium rounded-lg transition">
                            Delete
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-6 px-6 mt-auto">
        <div class="max-w-7xl mx-auto text-center">
            <p class="text-gray-400">© <?= date('Y') ?> Student Wall. All rights reserved.</p>
        </div>
    </footer>

    <!-- JavaScript -->
    <script>
        function openEditModal(data) {
            try {
                // Parse the data if it's a string
                if (typeof data === 'string') {
                    data = JSON.parse(data);
                }

                console.log('Opening modal with data:', data);

                // Set form values
                document.getElementById('modalAssignmentId').value = data.assignment_id;
                document.getElementById('modalTitle').value = data.title || '';
                document.getElementById('modalInstructions').value = data.instructions || '';
                document.getElementById('modalCategory').value = data.assignment_type || '';

                // Set due date/time
                if (data.due_date && data.due_date !== 'null') {
                    try {
                        const due = new Date(data.due_date);
                        if (!isNaN(due.getTime())) {
                            document.getElementById('modalDueDate').value = due.toISOString().slice(0, 10);
                            document.getElementById('modalDueTime').value = due.toISOString().slice(11, 16);
                        }
                    } catch (e) {
                        console.error('Error parsing date:', e);
                    }
                } else {
                    document.getElementById('modalDueDate').value = '';
                    document.getElementById('modalDueTime').value = '';
                }

                document.getElementById('modalAllowLate').checked = data.allow_late_submission == 1;

                // Display current file
                displayCurrentFile(data.files);

                // Show modal with animation
                const modal = document.getElementById('editModal');
                const content = document.getElementById('modalContent');
                modal.classList.remove('hidden');
                
                // Force reflow
                modal.offsetHeight;
                
                setTimeout(() => {
                    content.classList.remove('scale-95', 'opacity-0');
                    content.classList.add('scale-100', 'opacity-100');
                }, 10);

            } catch (error) {
                console.error('Error opening modal:', error);
                alert('Error loading assignment data: ' + error.message);
            }
        }

        function displayCurrentFile(files) {
            const fileInfo = document.getElementById('fileInfo');
            const noFileMessage = document.getElementById('noFileMessage');
            const fileName = document.getElementById('fileName');
            const fileSize = document.getElementById('fileSize');
            const fileDownload = document.getElementById('fileDownload');

            if (files && files.length > 0) {
                const file = files[0];
                fileName.textContent = file.file_name;
                fileSize.textContent = `(${(file.file_size / 1024).toFixed(2)} KB)`;
                fileDownload.href = file.file_path;
                
                fileInfo.classList.remove('hidden');
                noFileMessage.classList.add('hidden');
            } else {
                fileInfo.classList.add('hidden');
                noFileMessage.classList.remove('hidden');
            }
        }

        function closeEditModal() {
            const modal = document.getElementById('editModal');
            const content = document.getElementById('modalContent');
            content.classList.remove('scale-100', 'opacity-100');
            content.classList.add('scale-95', 'opacity-0');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }

        function confirmDelete() {
            const assignmentId = document.getElementById('modalAssignmentId').value;
            if (assignmentId) {
                document.getElementById('deleteAssignmentId').value = assignmentId;
                document.getElementById('deleteModal').classList.remove('hidden');
            }
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.add('hidden');
        }

        // File upload handling
        document.addEventListener('DOMContentLoaded', function() {
            const fileUpload = document.getElementById('newFileUpload');
            const fileUploadArea = document.getElementById('fileUploadArea');
            const filePreview = document.getElementById('filePreview');

            // Drag and drop functionality
            fileUploadArea.addEventListener('dragover', function(e) {
                e.preventDefault();
                fileUploadArea.classList.add('dragover');
            });

            fileUploadArea.addEventListener('dragleave', function(e) {
                e.preventDefault();
                fileUploadArea.classList.remove('dragover');
            });

            fileUploadArea.addEventListener('drop', function(e) {
                e.preventDefault();
                fileUploadArea.classList.remove('dragover');
                if (e.dataTransfer.files.length > 0) {
                    fileUpload.files = e.dataTransfer.files;
                    handleFileSelect(e.dataTransfer.files[0]);
                }
            });

            fileUpload.addEventListener('change', function(e) {
                if (this.files.length > 0) {
                    handleFileSelect(this.files[0]);
                }
            });

            function handleFileSelect(file) {
                if (file.size > 10 * 1024 * 1024) {
                    alert('File size must be less than 10MB');
                    return;
                }

                filePreview.innerHTML = `
                    <div class="flex items-center justify-between p-3 bg-green-50 border border-green-200 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-file text-green-500 mr-3"></i>
                            <div>
                                <p class="font-medium text-green-800">${file.name}</p>
                                <p class="text-sm text-green-600">${(file.size / 1024).toFixed(2)} KB</p>
                            </div>
                        </div>
                        <button type="button" onclick="clearFileSelection()" class="text-red-500 hover:text-red-700">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `;
            }
        });

        function clearFileSelection() {
            document.getElementById('newFileUpload').value = '';
            document.getElementById('filePreview').innerHTML = '';
        }

        // Close modals on click outside
        window.onclick = function(e) {
            const editModal = document.getElementById('editModal');
            const deleteModal = document.getElementById('deleteModal');
            
            if (e.target === editModal) closeEditModal();
            if (e.target === deleteModal) closeDeleteModal();
        };

        // Escape key closes modals
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                closeEditModal();
                closeDeleteModal();
            }
        });

        // Auto-close success/error messages
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(() => {
                const alerts = document.querySelectorAll('.fixed.top-20');
                alerts.forEach(alert => alert.remove());
            }, 5000);
        });
    </script>
</body>
</html>