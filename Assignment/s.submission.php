<?php
session_start();
require_once '../connection.php';

// Verify student login
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    header("Location: /login.php?error=access_denied");
    exit();
}

$student_id = $_SESSION['user_id'];

// ✅ Validate course_code and assignment_id are provided
$course_code = $_GET['course_code'] ?? '';
$assignment_id = $_GET['assignment_id'] ?? '';

if (!$course_code || !$assignment_id) {
    header("Location: /Student_Wall/Student/student_dashboard.php?error=missing_parameters");
    exit();
}

// ✅ Validate enrollment and get course + section_name
$stmt = $conn->prepare("
    SELECT c.course_code, c.course_name, sc.section_name
    FROM courses c 
    JOIN student_courses sc ON c.course_code = sc.course_code
    WHERE c.course_code = ? AND sc.student_id = ?
");
$stmt->bind_param("ss", $course_code, $student_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$course) {
    header("Location: /Student_Wall/Student/student_dashboard.php?error=not_enrolled");
    exit();
}

$section_name = $course['section_name'];

// ✅ Get assignment details with submission status
$stmt = $conn->prepare("SELECT 
    a.*,
    ss.submission_id,
    ss.submitted_at,
    ss.is_late,
    ss.grade,
    ss.teacher_comments,
    ss.graded_at,
    ss.file_name,
    ss.file_path,
    ss.comments AS student_comment
FROM assignments a
LEFT JOIN student_submissions ss ON a.assignment_id = ss.assignment_id AND ss.student_id = ?
WHERE a.assignment_id = ? AND a.course_code = ?");
$stmt->bind_param("sis", $student_id, $assignment_id, $course_code);
$stmt->execute();
$assignment = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$assignment) {
    header("Location: student_assignment.php?course_code=" . urlencode($course_code) . "&error=assignment_not_found");
    exit();
}

// ✅ Get teacher attachments for this assignment
$stmt = $conn->prepare("SELECT * FROM assignment_files WHERE assignment_id = ?");
$stmt->bind_param("i", $assignment_id);
$stmt->execute();
$teacher_files = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Determine status
$due_timestamp = strtotime($assignment['due_date']);
$now = time();
$isOverdue = $now > $due_timestamp;

if ($assignment['submitted_at']) {
    $status = 'submitted';
    $statusText = 'Submitted';
    $statusClass = 'bg-green-200 text-green-800 border-green-300';
    $statusIcon = 'fas fa-check-circle';
} elseif ($isOverdue) {
    $status = 'missed';
    $statusText = 'Missed';
    $statusClass = 'bg-red-100 text-red-800 border-red-300';
    $statusIcon = 'fas fa-exclamation-circle';
} else {
    $status = 'not-submitted';
    $statusText = 'Not Submitted';
    $statusClass = 'bg-yellow-100 text-yellow-800 border-yellow-300';
    $statusIcon = 'fas fa-clock';
}

// Handle assignment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['submit_assignment'])) {
        $student_comment = $_POST['student_comment'] ?? '';

        // Validate assignment is NOT attendance
        if (strtolower($assignment['assignment_type']) === 'attendance' || strtolower($assignment['assignment_type']) === 'attendence') {
            $_SESSION['error'] = "Attendance assignments cannot be submitted manually.";
            header("Location: s.submission.php?course_code=" . urlencode($course_code) . "&assignment_id=" . $assignment_id);
            exit();
        } elseif (empty($_FILES['submission']['name'])) {
            $_SESSION['error'] = "Please select a file to upload.";
            header("Location: s.submission.php?course_code=" . urlencode($course_code) . "&assignment_id=" . $assignment_id);
            exit();
        } else {
            $is_late = time() > strtotime($assignment['due_date']);
            if ($is_late && !$assignment['allow_late_submission']) {
                $_SESSION['error'] = "Late submissions are not allowed.";
                header("Location: s.submission.php?course_code=" . urlencode($course_code) . "&assignment_id=" . $assignment_id);
                exit();
            } elseif ($_FILES['submission']['size'] > 10 * 1024 * 1024) { // 10MB
                $_SESSION['error'] = "File size exceeds 10MB limit.";
                header("Location: s.submission.php?course_code=" . urlencode($course_code) . "&assignment_id=" . $assignment_id);
                exit();
            } else {
                $upload_dir = "../uploads/submissions/$assignment_id/$student_id/";
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $file_name = basename($_FILES['submission']['name']);
                $file_path = $upload_dir . $file_name;

                if (move_uploaded_file($_FILES['submission']['tmp_name'], $file_path)) {
                    $stmt = $conn->prepare("INSERT INTO student_submissions 
                        (assignment_id, student_id, file_name, file_path, submitted_at, is_late, comments)
                        VALUES (?, ?, ?, ?, NOW(), ?, ?)");
                    $stmt->bind_param("isssis", $assignment_id, $student_id, $file_name, $file_path, $is_late, $student_comment);
                    $stmt->execute();
                    $stmt->close();

                    $_SESSION['success'] = "Assignment submitted successfully!";
                    header("Location: s.submission.php?course_code=" . urlencode($course_code) . "&assignment_id=" . $assignment_id);
                    exit();
                } else {
                    $_SESSION['error'] = "File upload failed. Check folder permissions.";
                    header("Location: s.submission.php?course_code=" . urlencode($course_code) . "&assignment_id=" . $assignment_id);
                    exit();
                }
            }
        }
    }

    // Handle comment update
    if (isset($_POST['update_comment'])) {
        $submission_id = (int)$_POST['submission_id'];
        $new_comment = $_POST['student_comment'] ?? '';

        // Prevent update on attendance assignments
        $stmt = $conn->prepare("SELECT a.assignment_type FROM student_submissions ss
                                JOIN assignments a ON ss.assignment_id = a.assignment_id
                                WHERE ss.submission_id = ? AND ss.student_id = ?");
        $stmt->bind_param("is", $submission_id, $student_id);
        $stmt->execute();
        $type = $stmt->get_result()->fetch_assoc()['assignment_type'];
        $stmt->close();

        if (strtolower($type) === 'attendance' || strtolower($type) === 'attendence') {
            $_SESSION['error'] = "Cannot update comment on attendance assignment.";
        } else {
            $stmt = $conn->prepare("UPDATE student_submissions 
                                   SET comments = ? 
                                   WHERE submission_id = ? AND student_id = ?");
            $stmt->bind_param("sis", $new_comment, $submission_id, $student_id);
            $stmt->execute();
            $stmt->close();

            if ($conn->affected_rows > 0) {
                $_SESSION['success'] = "Comment updated successfully!";
            }
        }

        header("Location: s.submission.php?course_code=" . urlencode($course_code) . "&assignment_id=" . $assignment_id);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($assignment['title']) ?> - Submission</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        green: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            200: '#bbf7d0',
                            300: '#86efac',
                            400: '#4ade80',
                            500: '#22c55e',
                            600: '#16a34a',
                            700: '#15803d',
                            800: '#166534',
                            900: '#14532d'
                        },
                        emerald: {
                            50: '#ecfdf5',
                            100: '#d1fae5',
                            200: '#a7f3d0',
                            300: '#6ee7b7',
                            400: '#34d399',
                            500: '#10b981',
                            600: '#059669',
                            700: '#047857',
                            800: '#065f46',
                            900: '#064e3b'
                        }
                    }
                }
            }
        }
    </script>
    <?php include '../nav.php'; ?>

</head>
<body class="min-h-screen bg-gradient-to-br from-green-50 via-white to-emerald-50 flex flex-col transition-colors duration-500" id="body">


<!-- Main Content -->
<div class="flex-1 flex flex-col md:flex-row p-6">
    <!-- Left Sidebar -->
    <div class="w-full md:w-1/4 mb-8 md:mb-0 md:mr-8">
        <div class="bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp border border-green-100">
            <h2 class="text-2xl font-bold text-center text-green-600 mb-6">Course Details</h2>
            
            <div class="bg-green-50 rounded-xl p-4 mb-6 border border-green-200">
                <h3 class="font-semibold text-gray-800 mb-2">Course</h3>
                <p class="text-gray-700 font-medium"><?= htmlspecialchars($course['course_name']) ?></p>
                <p class="text-sm text-green-600 mt-1 font-medium">
                    <?= htmlspecialchars($course_code) ?> • <?= htmlspecialchars($section_name) ?>
                </p>
            </div>
            
            <div class="bg-emerald-50 rounded-xl p-4 border border-emerald-200">
                <h3 class="font-semibold text-gray-800 mb-2">Your Role</h3>
                <p class="text-gray-700 font-medium capitalize">Student</p>
                <p class="text-sm text-emerald-600 mt-1">Assignment submission</p>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="mt-6 bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp border border-green-100" style="animation-delay: 0.2s;">
            <h3 class="text-lg font-bold text-gray-800 mb-4">Quick Actions</h3>
            
            <button onclick="location.href='student_assignment.php?course_code=<?= urlencode($course_code) ?>'" 
                    class="w-full py-3 rounded-xl font-medium bg-green-100 hover:bg-green-200 text-green-800 shadow-md transition transform hover:-translate-y-1 mb-3 border border-green-200">
                <i class="fas fa-arrow-left mr-2"></i> Back to Assignments
            </button>
            
            <button onclick="location.href='../class.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'" 
                    class="w-full py-3 rounded-xl font-medium bg-emerald-100 hover:bg-emerald-200 text-emerald-800 shadow-md transition transform hover:-translate-y-1 border border-emerald-200">
                <i class="fas fa-chalkboard mr-2"></i> Back to Class
            </button>
        </div>

        <!-- Status Info -->
        <div class="mt-6 bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp border border-green-100" style="animation-delay: 0.4s;">
            <h3 class="text-lg font-bold text-gray-800 mb-4">Submission Status</h3>
            <div class="flex items-center p-3 rounded-lg <?= $statusClass ?>">
                <i class="<?= $statusIcon ?> mr-3 text-lg"></i>
                <span class="font-medium"><?= $statusText ?></span>
            </div>
            <?php if ($assignment['submitted_at']): ?>
                <p class="text-sm text-gray-600 mt-2">
                    Submitted: <?= date('M j, Y', strtotime($assignment['submitted_at'])) ?>
                </p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Main Assignment Content -->
    <div class="w-full md:w-3/4">
        <div class="bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp border border-green-100">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-green-600">Assignment Details</h1>
                    <p class="text-gray-600 mt-1"><?= htmlspecialchars($course['course_name']) ?> • <?= htmlspecialchars($section_name) ?></p>
                </div>
                <div class="flex items-center space-x-2">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium <?= $statusClass ?>">
                        <i class="<?= $statusIcon ?> mr-1"></i> <?= $statusText ?>
                    </span>
                </div>
            </div>

            <!-- Success/Error Messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="mb-6 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg relative animate-fadeInUp">
                    <i class="fas fa-check-circle mr-2"></i> <?= htmlspecialchars($_SESSION['success']) ?>
                    <button onclick="this.parentElement.remove()" class="absolute top-0 right-0 mt-3 mr-4 text-green-700 hover:text-green-900">&times;</button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="mb-6 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg relative animate-fadeInUp">
                    <i class="fas fa-exclamation-circle mr-2"></i> <?= htmlspecialchars($_SESSION['error']) ?>
                    <button onclick="this.parentElement.remove()" class="absolute top-0 right-0 mt-3 mr-4 text-red-700 hover:text-red-900">&times;</button>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <!-- Assignment Details Card -->
            <div class="bg-gradient-to-r from-green-50 to-emerald-50 rounded-xl p-6 mb-8 border border-green-200">
                <h2 class="text-2xl font-bold text-gray-800 mb-4"><?= htmlspecialchars($assignment['title']) ?></h2>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    <div class="bg-white rounded-lg p-3 border border-green-100">
                        <p class="text-sm text-gray-600"><strong>Type:</strong> <?= htmlspecialchars($assignment['assignment_type']) ?></p>
                    </div>
                    <div class="bg-white rounded-lg p-3 border border-green-100">
                        <p class="text-sm text-gray-600"><strong>Posted:</strong> <?= date('M j, Y', strtotime($assignment['created_at'])) ?></p>
                    </div>
                    <div class="bg-white rounded-lg p-3 border border-green-100">
                        <p class="text-sm <?= $isOverdue ? 'text-red-600 font-medium' : 'text-gray-600' ?>">
                            <strong>Due:</strong> <?= date('M j, Y g:i A', strtotime($assignment['due_date'])) ?>
                        </p>
                    </div>
                </div>

                <?php if ($assignment['max_marks']): ?>
                <div class="inline-flex items-center px-3 py-1 bg-yellow-100 text-yellow-800 rounded-full text-sm font-medium mb-4">
                    <i class="fas fa-star mr-1"></i> Max Marks: <?= $assignment['max_marks'] ?>
                </div>
                <?php endif; ?>

                <!-- Teacher Attachments Section -->
                <?php if (!empty($teacher_files)): ?>
                <div class="mt-4">
                    <h3 class="font-bold text-gray-800 mb-3 flex items-center">
                        <i class="fas fa-paperclip mr-2 text-green-600"></i> Teacher Attachments
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                        <?php foreach ($teacher_files as $file): ?>
                            <div class="bg-white rounded-lg p-3 border border-green-200 hover:border-green-400 transition-colors group cursor-pointer" 
                                 onclick="openFilePreview('<?= htmlspecialchars($file['file_path']) ?>', '<?= htmlspecialchars($file['file_name']) ?>')">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center truncate">
                                        <i class="fas fa-file text-green-500 mr-2 text-lg"></i>
                                        <div class="truncate">
                                            <p class="text-sm font-medium text-gray-800 truncate"><?= htmlspecialchars($file['file_name']) ?></p>
                                            <p class="text-xs text-gray-500"><?= round($file['file_size'] / 1024, 1) ?> KB</p>
                                        </div>
                                    </div>
                                    <i class="fas fa-external-link-alt text-gray-400 group-hover:text-green-600 transition-colors"></i>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Instructions Section -->
            <div class="prose max-w-none mb-8">
                <h3 class="font-bold text-gray-800 mb-3 flex items-center">
                    <i class="fas fa-list-alt mr-2 text-blue-600"></i> Instructions
                </h3>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="text-gray-700 leading-relaxed">
                        <?= $assignment['instructions'] ? nl2br(htmlspecialchars($assignment['instructions'])) : '<p class="text-gray-500 italic">No instructions provided.</p>' ?>
                    </div>
                </div>
            </div>

            <!-- Submission Section -->
            <div class="border-t border-gray-200 pt-6">
                <?php if ($assignment['submitted_at']): ?>
                    <!-- Already submitted -->
                    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-check-circle mr-2 text-green-600"></i> Your Submission
                    </h3>
                    
                    <div class="bg-gray-50 rounded-lg p-6 mb-6 border border-gray-200">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div>
                                <p class="text-gray-700 mb-2">
                                    <strong>Submitted on:</strong> <?= date('M j, Y g:i A', strtotime($assignment['submitted_at'])) ?>
                                </p>
                                <?php if ($assignment['is_late']): ?>
                                    <span class="inline-flex items-center px-2 py-1 bg-red-100 text-red-800 rounded-full text-xs font-medium">
                                        <i class="fas fa-clock mr-1"></i> Late Submission
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($assignment['file_name']): ?>
                            <div>
                                <p class="text-gray-700 mb-1"><strong>Your File:</strong></p>
                                <a href="<?= $assignment['file_path'] ?>" target="_blank" 
                                   class="inline-flex items-center px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm hover:bg-blue-200 transition-colors">
                                    <i class="fas fa-download mr-1"></i> <?= htmlspecialchars($assignment['file_name']) ?>
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Private Comment Form -->
                        <div class="mt-6">
                            <h4 class="font-medium text-gray-700 mb-2 flex items-center">
                                <i class="fas fa-comment mr-2 text-purple-600"></i> Private Comment to Teacher
                            </h4>
                            <form method="post" class="space-y-3">
                                <input type="hidden" name="submission_id" value="<?= $assignment['submission_id'] ?>">
                                <textarea 
                                    name="student_comment" 
                                    rows="3" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                    placeholder="Add a note for your teacher..."><?= htmlspecialchars($assignment['student_comment'] ?? '') ?></textarea>
                                <button 
                                    type="submit" 
                                    name="update_comment" 
                                    class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white text-sm rounded-lg transition transform hover:-translate-y-1">
                                    <i class="fas fa-edit mr-1"></i> Update Comment
                                </button>
                            </form>
                        </div>
                        
                        <!-- Grading Results -->
                        <?php if ($assignment['grade'] !== null): ?>
                            <div class="mt-6 p-4 bg-green-50 border border-green-200 rounded-lg">
                                <h4 class="font-bold text-green-800 mb-3 flex items-center">
                                    <i class="fas fa-star mr-2"></i> Grading Results
                                </h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <p class="text-green-700"><strong>Grade:</strong> <?= $assignment['grade'] ?>/<?= $assignment['max_marks'] ?></p>
                                        <p class="text-green-700"><strong>Percentage:</strong> <?= round(($assignment['grade'] / $assignment['max_marks']) * 100) ?>%</p>
                                    </div>
                                    <div>
                                        <p class="text-green-700"><strong>Graded on:</strong> <?= date('M j, Y', strtotime($assignment['graded_at'])) ?></p>
                                    </div>
                                </div>
                                <?php if ($assignment['teacher_comments']): ?>
                                    <div class="mt-3 pt-3 border-t border-green-200">
                                        <strong class="text-green-700">Teacher Feedback:</strong>
                                        <p class="text-green-700 mt-1"><?= nl2br(htmlspecialchars($assignment['teacher_comments'])) ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="mt-6 p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                                <p class="text-yellow-800 font-medium flex items-center">
                                    <i class="fas fa-clock mr-2"></i> Pending grading by teacher.
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                <?php elseif (!$isOverdue): ?>
                    <!-- Still open for submission -->
                    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-upload mr-2 text-green-600"></i> Submit Your Work
                    </h3>
                    
                    <div class="bg-gray-50 rounded-lg p-6 border border-gray-200">
                        <form method="post" enctype="multipart/form-data" class="space-y-4">
                            <input type="hidden" name="assignment_id" value="<?= $assignment_id ?>">

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Upload File *</label>
                                <div class="flex items-center justify-center w-full">
                                    <label class="flex flex-col items-center justify-center w-full h-32 border-2 border-dashed border-gray-300 rounded-lg cursor-pointer bg-white hover:bg-gray-50 transition-colors">
                                        <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                            <i class="fas fa-cloud-upload-alt text-3xl text-gray-400 mb-2"></i>
                                            <p class="mb-2 text-sm text-gray-500"><span class="font-semibold">Click to upload</span> or drag and drop</p>
                                            <p class="text-xs text-gray-500">Maximum file size: 10MB</p>
                                        </div>
                                        <input type="file" name="submission" required class="hidden" />
                                    </label>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-comment mr-1 text-purple-600"></i> Private Comment to Teacher
                                </label>
                                <textarea 
                                    name="student_comment" 
                                    rows="3" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                    placeholder="Any notes or questions for your teacher..."></textarea>
                            </div>

                            <button 
                                type="submit" 
                                name="submit_assignment" 
                                class="px-6 py-3 bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg transition transform hover:-translate-y-1 flex items-center justify-center w-full">
                                <i class="fas fa-paper-plane mr-2"></i> Submit Assignment
                            </button>
                        </form>
                    </div>
                    
                <?php else: ?>
                    <!-- Missed (overdue) -->
                    <div class="bg-red-50 border border-red-200 rounded-lg p-6">
                        <h3 class="text-xl font-bold text-red-800 mb-2 flex items-center">
                            <i class="fas fa-times-circle mr-2"></i> Submission Closed
                        </h3>
                        <p class="text-red-700">This assignment is closed. Submissions are no longer accepted.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- File Preview Modal -->
<div id="filePreviewModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-hidden">
        <div class="flex justify-between items-center p-6 border-b border-gray-200">
            <h3 id="previewFileName" class="text-xl font-bold text-gray-800"></h3>
            <button onclick="closeFilePreview()" class="text-gray-500 hover:text-gray-700 text-2xl font-bold">&times;</button>
        </div>
        <div class="p-6 overflow-auto">
            <iframe id="previewFrame" src="" class="w-full h-96 border border-gray-200 rounded-lg" frameborder="0"></iframe>
            <div class="mt-4 flex justify-between items-center">
                <a id="downloadLink" href="#" target="_blank" 
                   class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg transition flex items-center">
                    <i class="fas fa-download mr-2"></i> Download File
                </a>
                <button onclick="closeFilePreview()" class="px-4 py-2 bg-gray-500 hover:bg-gray-600 text-white rounded-lg transition">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>



<style>
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
.animate-fadeInUp {
    animation: fadeInUp 0.4s ease-out forwards;
}

/* File upload area styling */
input[type="file"] {
    border: 2px dashed #d1d5db;
    border-radius: 0.5rem;
    padding: 2rem;
    text-align: center;
    transition: all 0.3s ease;
}

input[type="file"]:hover {
    border-color: #3b82f6;
    background-color: #f0f9ff;
}
</style>

<script>
// File preview functionality
function openFilePreview(filePath, fileName) {
    const modal = document.getElementById('filePreviewModal');
    const frame = document.getElementById('previewFrame');
    const fileNameElement = document.getElementById('previewFileName');
    const downloadLink = document.getElementById('downloadLink');
    
    fileNameElement.textContent = fileName;
    frame.src = filePath;
    downloadLink.href = filePath;
    downloadLink.download = fileName;
    
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeFilePreview() {
    const modal = document.getElementById('filePreviewModal');
    const frame = document.getElementById('previewFrame');
    
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    frame.src = '';
    
    // Remove the hidden class after animation
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}

// Close modal when clicking outside
document.getElementById('filePreviewModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeFilePreview();
    }
});

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeFilePreview();
    }
});

// File upload drag and drop
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.querySelector('input[type="file"]');
    const fileUploadArea = fileInput.parentElement;
    
    if (fileUploadArea) {
        // Drag over effect
        fileUploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            fileUploadArea.classList.add('border-green-400', 'bg-green-50');
        });
        
        // Drag leave effect
        fileUploadArea.addEventListener('dragleave', function(e) {
            e.preventDefault();
            fileUploadArea.classList.remove('border-green-400', 'bg-green-50');
        });
        
        // Drop effect
        fileUploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            fileUploadArea.classList.remove('border-green-400', 'bg-green-50');
            
            if (e.dataTransfer.files.length > 0) {
                fileInput.files = e.dataTransfer.files;
                
                // Update UI to show selected file
                const fileName = e.dataTransfer.files[0].name;
                fileUploadArea.innerHTML = `
                    <div class="flex flex-col items-center justify-center p-4">
                        <i class="fas fa-file text-3xl text-green-500 mb-2"></i>
                        <p class="text-sm font-medium text-gray-800">${fileName}</p>
                        <p class="text-xs text-gray-500">Click to change file</p>
                    </div>
                    <input type="file" name="submission" required class="hidden" />
                `;
            }
        });
    }
});

// Auto-close success/error messages after 5 seconds
setTimeout(() => {
    const alerts = document.querySelectorAll('.bg-green-100, .bg-red-100');
    alerts.forEach(alert => {
        alert.style.transition = 'opacity 0.5s ease';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 500);
    });
}, 5000);
</script>

</body>
</html>