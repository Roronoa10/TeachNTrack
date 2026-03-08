<?php
session_start();
require_once '../connection.php';

// Helper: Get attendance percentage for a student in a course
function getAttendancePercentage($conn, $student_id, $course_code, $section_name) {
    $sql = "SELECT 
                COUNT(*) as total_sessions,
                SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_days
            FROM attendance 
            WHERE course_code = ? 
              AND section_name = ? 
              AND student_id = ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        return 0;
    }

    $stmt->bind_param("sss", $course_code, $section_name, $student_id);
    if (!$stmt->execute()) {
        error_log("Execute failed: " . $stmt->error);
        return 0;
    }

    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $total = (int)$row['total_sessions'];
        $present = (int)$row['present_days'];
        return $total > 0 ? round(($present / $total) * 100, 2) : 0;
    }
    return 0;
}

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'teacher') {
    header("Location: ../Initial/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_code = isset($_GET['course_code']) ? trim($_GET['course_code']) : '';

// Validate course and get section & course type
$valid_course = false;
$course_info = null;
$section_name = null;
$course_type = 'theory';

if (!empty($course_code)) {
    $sql = "SELECT c.*, tc.section_name 
            FROM courses c
            JOIN teacher_courses tc ON c.course_code = tc.course_code
            WHERE c.course_code = ? AND tc.teacher_id = ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("Database error: " . $conn->error);
    }
    $stmt->bind_param("ss", $course_code, $teacher_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $valid_course = true;
        $course_info = $result->fetch_assoc();
        $section_name = $course_info['section_name'];
        $course_type = (strtolower($course_info['course_type']) === 'lab') ? 'lab' : 'theory';
    }
}

if (!$valid_course) {
    header("Location: ../Teacher/teacher_dashboard.php?error=invalid_course");
    exit();
}

// Get ONLY selected categories for this course type
$categories = [];
$sql = "SELECT ac.category_name, ccs.assigned_mark as category_mark
        FROM course_category_selection ccs
        JOIN assignment_categories ac ON ccs.category_id = ac.id
        WHERE ac.category_type = ? 
        ORDER BY ccs.assigned_mark DESC, ac.category_name";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $course_type);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}

// Optional: Show error if no categories selected
if (empty($categories)) {
    die("<div class='alert alert-danger text-center'>
            ⚠️ No categories selected for <strong>" . ucfirst($course_type) . "</strong> courses. 
            Please <a href='../Admin/c_selecting.php?tab=$course_type'>select categories first</a>.
         </div>");
}

// Handle form submission
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $instructions = trim($_POST['instructions'] ?? '');
    $due_date = trim($_POST['due_date'] ?? '');
    $due_time = trim($_POST['due_time'] ?? '');
    $allow_late = isset($_POST['allow_late']) ? 1 : 0;
    $category_name = trim($_POST['assignment_category'] ?? '');

    // Find selected category (case-insensitive)
    $category_mark = 0;
    foreach ($categories as $cat) {
        if (strtolower($cat['category_name']) == strtolower($category_name)) {
            $category_mark = $cat['category_mark'];
            $category_name = $cat['category_name']; // Normalize case
            break;
        }
    }

    // Validation
    if (empty($title)) {
        $errors[] = "Assignment title is required";
    }

    if (empty($category_name) || $category_mark == 0) {
        $errors[] = "Valid assignment category is required";
    }

    // Normalize category name for comparison
    $is_attendance = in_array(strtolower($category_name), ['attendance', 'attendence']);

    // Only validate due date/time if NOT attendance
    if (!$is_attendance) {
        if (empty($due_date) || empty($due_time)) {
            $errors[] = "Due date and time are required";
        } else {
            $due_datetime = "$due_date $due_time";
            if (strtotime($due_datetime) < time()) {
                $errors[] = "Due date must be in the future";
            }
        }
    } else {
        // Explicitly allow NULL for attendance
        $due_datetime = null;
    }

    // Process if no errors
    if (empty($errors)) {
        $conn->begin_transaction();

        try {
            // Insert assignment
            $sql = "INSERT INTO assignments 
                    (course_code, section_name, teacher_id, title, instructions, 
                     max_marks, due_date, allow_late_submission, assignment_type, course_type)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                "sssssdsiss",
                $course_code,
                $section_name,
                $teacher_id,
                $title,
                $instructions,
                $category_mark,
                $due_datetime,
                $allow_late,
                $category_name,
                $course_type
            );

            $stmt->execute();
            $assignment_id = $conn->insert_id;

            // --- SPECIAL: Handle Attendance Assignment ---
            if ($is_attendance) {
                $student_sql = "SELECT student_id FROM student_courses WHERE course_code = ? AND section_name = ?";
                $student_stmt = $conn->prepare($student_sql);
                $student_stmt->bind_param("ss", $course_code, $section_name);
                $student_stmt->execute();
                $student_result = $student_stmt->get_result();

                while ($row = $student_result->fetch_assoc()) {
                    $student_id = $row['student_id'];
                    $attendance_percentage = getAttendancePercentage($conn, $student_id, $course_code, $section_name);
                    $grade = ($attendance_percentage / 100) * $category_mark;

                    $submit_sql = "INSERT INTO student_submissions 
                                   (assignment_id, student_id, grade, submitted_at, is_late) 
                                   VALUES (?, ?, ?, NOW(), 0) 
                                   ON DUPLICATE KEY UPDATE 
                                       grade = VALUES(grade), 
                                       submitted_at = NOW(), 
                                       is_late = 0";
                    $submit_stmt = $conn->prepare($submit_sql);
                    $submit_stmt->bind_param("isd", $assignment_id, $student_id, $grade);
                    $submit_stmt->execute();
                    $submit_stmt->close();
                }
                $student_stmt->close();
            }
            // --- END Attendance Logic ---

            // --- File Upload Handling (skip for Attendance) ---
            if (!$is_attendance && !empty($_FILES['files']['name'][0])) {
                $upload_dir = "../Student_Wall/uploads/assignments/$assignment_id/";
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $file_count = count($_FILES['files']['name']);
                for ($i = 0; $i < $file_count; $i++) {
                    if ($_FILES['files']['error'][$i] === UPLOAD_ERR_OK) {
                        $file_name = basename($_FILES['files']['name'][$i]);
                        $file_tmp = $_FILES['files']['tmp_name'][$i];
                        $file_size = $_FILES['files']['size'][$i];
                        $file_path = $upload_dir . $file_name;

                        if (move_uploaded_file($file_tmp, $file_path)) {
                            $file_sql = "INSERT INTO assignment_files (assignment_id, file_name, file_path, file_size)
                                         VALUES (?, ?, ?, ?)";
                            $file_stmt = $conn->prepare($file_sql);
                            $file_stmt->bind_param("issi", $assignment_id, $file_name, $file_path, $file_size);
                            $file_stmt->execute();
                            $file_stmt->close();
                        }
                    }
                }
            }

            $conn->commit();

// ✅ Set success message
$_SESSION['assignment_success'] = "Assignment created successfully!";

// === SEND NOTIFICATION TO ALL STUDENTS ===
try {
    $notify_title = "📄 New Assignment Created";
    $notify_message = "A new assignment has been created: '{$title}' for {$course_code} (Section {$section_name}).";
    
    $student_query = "SELECT student_id FROM student_courses WHERE course_code = ? AND section_name = ?";
    $student_stmt = $conn->prepare($student_query);
    $student_stmt->bind_param("ss", $course_code, $section_name);
    $student_stmt->execute();
    $students = $student_stmt->get_result();

    while ($student = $students->fetch_assoc()) {
        $stmt = $conn->prepare("
            INSERT INTO notifications 
            (user_id, role, title, message, link, is_read, created_at) 
            VALUES (?, 'student', ?, ?, ?, 0, NOW())
        ");
        $link = "../Assignment/student_assignment.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name);
        
        $stmt->bind_param("ssss", $student['student_id'], $notify_title, $notify_message, $link);
        $stmt->execute();
        $stmt->close();
    }
    $student_stmt->close();
} catch (Exception $e) {
    error_log("Failed to send assignment notification: " . $e->getMessage());
}
// === END NOTIFICATION TO STUDENTS ===

// Redirect
header("Location: assignment.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name));
exit();

        } catch (Exception $e) {
            $conn->rollback();
            error_log("Create Assignment Error: " . $e->getMessage());
            $errors[] = "Failed to create assignment: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Assignment - <?php echo htmlspecialchars($course_info['course_name']); ?></title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .animate-fadeInUp {
            animation: fadeInUp 0.4s ease-out forwards;
        }
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .drag-over {
            border-color: #3b82f6; /* Tailwind's blue-500 */
            background-color: #eff6ff; /* Tailwind's blue-50 */
        }
        .file-preview-item {
            transition: all 0.2s ease;
        }
        .file-preview-item:hover {
            background-color: #f3f4f6;
        }
    </style>
        <?php include '../nav.php'; ?>
        
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-indigo-50 flex flex-col transition-colors duration-500">

    <!-- Navigation -->


    <!-- Main Content -->
    <div class="flex-1 flex flex-col md:flex-row p-6">
        <!-- Left Sidebar -->
        <div class="w-full md:w-1/4 mb-8 md:mb-0 md:mr-8">
            <div class="bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp">
                <h2 class="text-2xl font-bold text-center text-blue-600 mb-6">Course Info</h2>

                <div class="bg-blue-50 rounded-xl p-4 mb-6 border border-blue-100">
                    <h3 class="font-semibold text-gray-800 mb-2">Course Name</h3>
                    <p class="text-gray-700 font-medium"><?php echo htmlspecialchars($course_info['course_name']); ?></p>
                    <p class="text-sm text-gray-500 mt-1"><?php echo htmlspecialchars($course_code); ?> • Section: <?php echo htmlspecialchars($section_name); ?></p>
                </div>

                <div class="bg-indigo-50 rounded-xl p-4 border border-indigo-100">
                    <h3 class="font-semibold text-gray-800 mb-2">Course Type</h3>
                    <span class="inline-block px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                        <i class="fas fa-book mr-1"></i> <?php echo strtoupper($course_type); ?>
                    </span>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="mt-6 bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp" style="animation-delay: 0.2s;">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Quick Actions</h3>

                <button onclick="location.href='/Student_Wall/class.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'"
                        class="w-full py-3 rounded-xl font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 shadow-md transition transform hover:-translate-y-1 mb-3">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Class
                </button>
<button onclick="location.href='view_assignments.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'"
                        class="w-full py-3 rounded-xl font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 shadow-md transition transform hover:-translate-y-1 mb-3">
                    <i class="fas fa-tasks mr-2"></i> View Assignments
                </button>
                

                <button onclick="location.href='submission.php?course_code=<?= urlencode($course_code) ?>' "
                        class="w-full py-3 rounded-xl font-medium bg-blue-100 hover:bg-blue-200 text-blue-800 shadow-md transition transform hover:-translate-y-1">
                    <i class="fas fa-tasks mr-2"></i> View Submissions
                </button>
            </div>
        </div>

        <!-- Main Form Content -->
        <div class="w-full md:w-3/4">
            <div class="bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp">
                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-3xl font-bold text-blue-600">Create New Assignment</h1>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                        <i class="fas fa-chalkboard-teacher mr-1"></i> Teacher Mode
                    </span>
                </div>

                <!-- Error Messages -->
                <?php if (!empty($errors)): ?>
                    <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-xl">
                        <ul class="list-disc ml-5 space-y-1">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Create Assignment Form -->
                <form method="post" enctype="multipart/form-data" class="space-y-6">
                    <input type="hidden" name="course_code" value="<?php echo htmlspecialchars($course_code); ?>">
                    <input type="hidden" name="section_name" value="<?php echo htmlspecialchars($section_name); ?>">

                    <!-- Category Selection -->
                    <div>
                        <label for="assignment_category" class="block text-sm font-medium text-gray-700 mb-2">Category *</label>
                        <select id="assignment_category" name="assignment_category" class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500 transition" required>
                            <option value="">-- Select Category --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= htmlspecialchars($cat['category_name']) ?>"
                                    data-mark="<?= (float)$cat['category_mark'] ?>"
                                    <?= (isset($_POST['assignment_category']) && $_POST['assignment_category'] === $cat['category_name']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['category_name']) ?> (<?= $cat['category_mark'] ?> marks)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p id="category-hint" class="text-sm text-blue-600 mt-2 hidden">
                            <i class="fas fa-info-circle mr-1"></i>
                            <strong>Note:</strong> This will auto-grade based on attendance.
                        </p>
                    </div>

                    <!-- Title -->
                    <div>
                        <label for="title" class="block text-sm font-medium text-gray-700 mb-2">Assignment Title *</label>
                        <input type="text" id="title" name="title"
                               value="<?= htmlspecialchars($_POST['title'] ?? '') ?>"
                               class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500 transition"
                               placeholder="E.g., Quiz 1, Lab Report, Final Project" required>
                    </div>

                    <!-- Instructions -->
                    <div>
                        <label for="instructions" class="block text-sm font-medium text-gray-700 mb-2">Instructions</label>
                        <textarea id="instructions" name="instructions" rows="4"
                                  class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500 transition"
                                  placeholder="Provide clear instructions..."><?= htmlspecialchars($_POST['instructions'] ?? '') ?></textarea>
                    </div>

                    <!-- Due Date & Time -->
                    <div id="due-date-row" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="due_date" class="block text-sm font-medium text-gray-700 mb-2">Due Date</label>
                            <input type="date" id="due_date" name="due_date"
                                   value="<?= htmlspecialchars($_POST['due_date'] ?? '') ?>"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                        </div>
                        <div>
                            <label for="due_time" class="block text-sm font-medium text-gray-700 mb-2">Due Time</label>
                            <input type="time" id="due_time" name="due_time"
                                   value="<?= htmlspecialchars($_POST['due_time'] ?? '23:59') ?>"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                        </div>
                    </div>

                    <!-- Max Marks & Late Submission -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="max_marks" class="block text-sm font-medium text-gray-700 mb-2">Maximum Marks</label>
                            <input type="number" id="max_marks" name="max_marks" readonly
                                   class="w-full px-4 py-3 rounded-lg border border-gray-300 bg-gray-50 cursor-not-allowed text-gray-600">
                        </div>
                        <div class="flex items-end" id="allow-late">
                            <label class="flex items-center">
                                <input type="checkbox" id="allow_late" name="allow_late" class="h-5 w-5 text-blue-600 rounded focus:ring-blue-500"
                                       <?= isset($_POST['allow_late']) ? 'checked' : '' ?>>
                                <span class="ml-2 text-sm text-gray-700">Allow late submissions</span>
                            </label>
                        </div>
                    </div>

                    <!-- File Upload Section -->
                    <div id="file-upload-section">
                        <h3 class="text-lg font-semibold text-gray-800 mb-3">Supporting Files (Optional)</h3>
                        <div class="border-2 border-dashed border-gray-300 rounded-xl p-6 text-center hover:border-blue-400 transition cursor-pointer">
                            <label for="file-upload" class="cursor-pointer">
                                <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-2"></i>
                                <p class="text-gray-600">Click to upload or drag and drop</p>
                                <input type="file" id="file-upload" name="files[]" multiple class="sr-only">
                            </label>
                            <div id="file-preview" class="mt-4 text-left text-sm">
                                <p class="text-gray-500">No files selected</p>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="flex justify-end pt-4">
                        <button type="reset" class="px-6 py-3 rounded-lg font-medium bg-gray-200 hover:bg-gray-300 text-gray-800 mr-3 transition">
                            Reset
                        </button>
                        <button type="submit" class="px-6 py-3 rounded-lg font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-lg transition transform hover:-translate-y-1">
                            <i class="fas fa-plus-circle mr-2"></i> Create Assignment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

   

    <!-- JavaScript -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const categorySelect = document.getElementById('assignment_category');
            const maxMarksInput = document.getElementById('max_marks');
            const dueDateRow = document.getElementById('due-date-row');
            const allowLateRow = document.getElementById('allow-late');
            const fileUploadSection = document.getElementById('file-upload-section');
            const categoryHint = document.getElementById('category-hint');
            const fileInput = document.getElementById('file-upload');
            const filePreview = document.getElementById('file-preview');

            let selectedFiles = [];

            // Update form based on category selection
            function updateForm() {
                const selectedOption = categorySelect.options[categorySelect.selectedIndex];
                const mark = selectedOption ? parseFloat(selectedOption.getAttribute('data-mark')) : 0;
                const categoryName = selectedOption ? selectedOption.value.toLowerCase() : '';
                const isAttendance = ['attendance', 'attendence'].includes(categoryName);

                maxMarksInput.value = mark || '';

                if (isAttendance) {
                    dueDateRow.classList.add('hidden');
                    allowLateRow.classList.add('hidden');
                    fileUploadSection.classList.add('hidden');
                    categoryHint.classList.remove('hidden');
                } else {
                    dueDateRow.classList.remove('hidden');
                    allowLateRow.classList.remove('hidden');
                    fileUploadSection.classList.remove('hidden');
                    categoryHint.classList.add('hidden');
                }
            }

            categorySelect.addEventListener('change', updateForm);
            updateForm();

            // File Preview
            function updateFilePreview() {
                filePreview.innerHTML = '';
                if (selectedFiles.length === 0) {
                    filePreview.innerHTML = '<p class="text-gray-500">No files selected</p>';
                    return;
                }

                const fileList = document.createElement('div');
                fileList.className = 'space-y-2';

                selectedFiles.forEach((file, index) => {
                    const fileItem = document.createElement('div');
                    fileItem.className = 'file-preview-item flex items-center justify-between bg-gray-50 p-3 rounded-lg border border-gray-200';

                    const fileInfo = document.createElement('div');
                    fileInfo.className = 'flex items-center';

                    let fileIcon = 'fa-file';
                    if (file.type.startsWith('image/')) fileIcon = 'fa-file-image';
                    else if (file.type.startsWith('video/')) fileIcon = 'fa-file-video';
                    else if (file.type.includes('pdf')) fileIcon = 'fa-file-pdf';
                    else if (file.type.includes('word')) fileIcon = 'fa-file-word';
                    else if (file.type.includes('excel')) fileIcon = 'fa-file-excel';
                    else if (file.type.includes('zip')) fileIcon = 'fa-file-archive';

                    fileInfo.innerHTML = `
                        <i class="fas ${fileIcon} text-blue-500 mr-3"></i>
                        <div>
                            <p class="font-medium text-gray-800">${file.name}</p>
                            <p class="text-xs text-gray-500">${(file.size / 1024).toFixed(2)} KB</p>
                        </div>
                    `;

                    const removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.className = 'text-red-500 hover:text-red-700';
                    removeBtn.innerHTML = '<i class="fas fa-times"></i>';
                    removeBtn.onclick = () => {
                        selectedFiles.splice(index, 1);
                        const dt = new DataTransfer();
                        selectedFiles.forEach(f => dt.items.add(f));
                        fileInput.files = dt.files;
                        updateFilePreview();
                    };

                    fileItem.appendChild(fileInfo);
                    fileItem.appendChild(removeBtn);
                    fileList.appendChild(fileItem);
                });

                filePreview.appendChild(fileList);
            }

            fileInput.addEventListener('change', function (e) {
                Array.from(e.target.files).forEach(file => {
                    if (!selectedFiles.some(f => f.name === file.name && f.size === file.size)) {
                        selectedFiles.push(file);
                    }
                });
                updateFilePreview();
            });

            // Drag & Drop
            const dropArea = fileUploadSection.querySelector('.border-dashed');
            ['dragenter', 'dragover'].forEach(e => {
                dropArea.addEventListener(e, () => {
                    dropArea.classList.add('border-blue-500', 'bg-blue-50');
                }, false);
            });
            ['dragleave', 'drop'].forEach(e => {
                dropArea.addEventListener(e, () => {
                    dropArea.classList.remove('border-blue-500', 'bg-blue-50');
                }, false);
            });
            dropArea.addEventListener('drop', e => {
                e.preventDefault();
                const files = Array.from(e.dataTransfer.files);
                files.forEach(file => {
                    if (!selectedFiles.some(f => f.name === file.name && f.size === file.size)) {
                        selectedFiles.push(file);
                    }
                });
                const dt = new DataTransfer();
                selectedFiles.forEach(file => dt.items.add(file));
                fileInput.files = dt.files;
                updateFilePreview();
            });

            // ✅ Show Success Modal if Session Exists
            <?php if (isset($_SESSION['assignment_success'])): ?>
                const modalHtml = `
                    <div id="success-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
                        <div class="bg-white rounded-2xl shadow-2xl p-8 w-full max-w-md mx-4 transform animate-fadeInUp">
                            <div class="text-center">
                                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-green-100 text-green-600 mb-4">
                                    <i class="fas fa-check-circle text-3xl"></i>
                                </div>
                                <h3 class="text-xl font-bold text-gray-800 mb-2">Success!</h3>
                                <p class="text-gray-600 mb-6"><?= htmlspecialchars($_SESSION['assignment_success']) ?></p>
                                <button id="modal-ok-btn"
                                        class="px-8 py-3 rounded-xl font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-lg transition transform hover:-translate-y-1 focus:outline-none">
                                    OK
                                </button>
                            </div>
                        </div>
                    </div>`;
                document.body.insertAdjacentHTML('beforeend', modalHtml);

                document.getElementById('modal-ok-btn').addEventListener('click', function () {
                    const modal = document.getElementById('success-modal');
                    modal.style.opacity = '0';
                    setTimeout(() => {
                        if (modal.parentNode) modal.remove();
                        // 🔁 Redirect to class page after OK
                        window.location.href = '/Student_Wall/Assignment/assignment.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>';
                    }, 300);
                });

                <?php unset($_SESSION['assignment_success']); ?>
            <?php endif; ?>
        });
    </script>
</body>
</html>