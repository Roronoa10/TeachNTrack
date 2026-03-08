<?php
session_start();
require_once '../connection.php';

// Verify teacher login
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'teacher') {
    header("Location: ../Initial/login.php?error=access_denied");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_code = $_GET['course_code'] ?? '';

// Verify teacher teaches this course and get section_name
$stmt = $conn->prepare("
    SELECT c.*, tc.section_name 
    FROM courses c 
    JOIN teacher_courses tc ON c.course_code = tc.course_code
    WHERE c.course_code = ? AND tc.teacher_id = ?
");
$stmt->bind_param("ss", $course_code, $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: ../Teacher/teacher_dashboard.php?error=invalid_course");
    exit();
}

$course = $result->fetch_assoc();
$section_name = $course['section_name'];

if (!$course) {
    header("Location: ../Teacher/teacher_dashboard.php?error=invalid_course");
    exit();
}

// Handle grade submission (skip if assignment is attendance)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_grade'])) {
    $submission_id = (int)$_POST['submission_id'];
    $grade = $_POST['grade'] !== '' ? (float)$_POST['grade'] : null;
    $comments = trim($_POST['comments'] ?? '');

    // Check if this is an attendance assignment
    $stmt = $conn->prepare("SELECT a.assignment_type FROM student_submissions ss
                            JOIN assignments a ON ss.assignment_id = a.assignment_id
                            WHERE ss.submission_id = ?");
    $stmt->bind_param("i", $submission_id);
    $stmt->execute();
    $type = $stmt->get_result()->fetch_assoc()['assignment_type'];
    $stmt->close();

    if (in_array(strtolower($type), ['attendance', 'attendence'])) {
        $_SESSION['error'] = "Attendance assignments cannot be graded manually.";
    } else {
        // Validate grade within range
        $stmt = $conn->prepare("SELECT max_marks FROM assignments a JOIN student_submissions ss ON a.assignment_id = ss.assignment_id WHERE ss.submission_id = ?");
        $stmt->bind_param("i", $submission_id);
        $stmt->execute();
        $max_marks = $stmt->get_result()->fetch_assoc()['max_marks'];
        $stmt->close();

        if ($grade !== null && ($grade < 0 || $grade > $max_marks)) {
            $_SESSION['error'] = "Grade must be between 0 and $max_marks.";
        } else {
            $stmt = $conn->prepare("UPDATE student_submissions 
                      SET grade = ?, teacher_comments = ?, graded_at = NOW()
                      WHERE submission_id = ?");
$stmt->bind_param("dsi", $grade, $comments, $submission_id);
$stmt->execute();

// Update status log
$status = $grade !== null ? 'Graded' : 'Submitted';
$log_stmt = $conn->prepare("INSERT INTO submission_status_log (submission_id, status) VALUES (?, ?)");
$log_stmt->bind_param("is", $submission_id, $status);
$log_stmt->execute();
$log_stmt->close();

$_SESSION['success'] = "Grade updated successfully!";

// === SEND NOTIFICATION TO STUDENT IF GRADE WAS SET OR UPDATED ===
if ($stmt->affected_rows > 0) {
    $info_sql = "
        SELECT ss.student_id, a.title, a.course_code, a.section_name
        FROM student_submissions ss
        JOIN assignments a ON ss.assignment_id = a.assignment_id
        WHERE ss.submission_id = ?
    ";
    $info_stmt = $conn->prepare($info_sql);
    $info_stmt->bind_param("i", $submission_id);
    $info_stmt->execute();
    $result = $info_stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $student_id = $row['student_id'];
        $assignment_title = $row['title'];
        $course_code = $row['course_code'];
        $section_name = $row['section_name'];

        $notify_title = "📝 Assignment Graded";
        $notify_message = match (true) {
            $grade !== null && $comments => "Your submission for '{$assignment_title}' has been graded. Feedback provided, for {$course_code}, section {$section_name}.",
            $grade !== null => "Your submission for '{$assignment_title}' has been graded, {$course_code}, section {$section_name}.",
            default => "Your submission for '{$assignment_title}' was updated by the teacher, {$course_code}, section {$section_name}.",
        };

        $link = "../Assignment/s.submission.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name). "&assignment_id=" . $_POST['assignment_id'];

        $insert_notify = $conn->prepare("
            INSERT INTO notifications 
            (user_id, role, title, message, link, is_read, created_at) 
            VALUES (?, 'student', ?, ?, ?, 0, NOW())
        ");
        $insert_notify->bind_param("ssss", $student_id, $notify_title, $notify_message, $link);
        $insert_notify->execute();
        $insert_notify->close();
    }
    $info_stmt->close();
}
// === END NOTIFICATION TO STUDENT ===
        }
    }

    header("Location: submission.php?course_code=" . urlencode($course_code). "&section_name=" . urlencode($section_name) . "&assignment_id=" . $_POST['assignment_id']);
    exit();
}

// Get all assignments EXCEPT attendance
$assignments = [];
$stmt = $conn->prepare("SELECT * FROM assignments 
                       WHERE course_code = ? 
                       AND LOWER(assignment_type) NOT IN ('attendance', 'attendence')
                       ORDER BY due_date DESC");
$stmt->bind_param("s", $course_code);
$stmt->execute();
$assignments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get submissions for a specific assignment if requested
$submissions = [];
$current_assignment = null;
$current_assignment_id = null;

if (isset($_GET['assignment_id'])) {
    $current_assignment_id = (int)$_GET['assignment_id'];

    // Get assignment details
    $stmt = $conn->prepare("SELECT * FROM assignments WHERE assignment_id = ?");
    $stmt->bind_param("i", $current_assignment_id);
    $stmt->execute();
    $current_assignment = $stmt->get_result()->fetch_assoc();

    // Skip if it's an attendance assignment
    if (in_array(strtolower($current_assignment['assignment_type']), ['attendance', 'attendence'])) {
        header("Location: submission.php?course_code=" . urlencode($course_code) . "&error=attendance_not_gradable");
        exit();
    }

    // Get submissions
    $stmt = $conn->prepare("SELECT 
        ss.*, 
        s.student_id, 
        s.name AS student_name,
        a.max_marks,
        (SELECT status FROM submission_status_log 
         WHERE submission_id = ss.submission_id 
         ORDER BY changed_at DESC LIMIT 1) AS status
        FROM student_submissions ss
        JOIN students s ON ss.student_id = s.student_id
        JOIN assignments a ON ss.assignment_id = a.assignment_id
        WHERE ss.assignment_id = ?
        ORDER BY ss.submitted_at DESC");
    $stmt->bind_param("i", $current_assignment_id);
    $stmt->execute();
    $submissions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submissions - <?php echo htmlspecialchars($course['course_name']); ?></title>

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
                        green: {
                            50: '#f0fdf4', 100: '#dcfce7', 200: '#bbf7d0',
                            500: '#22c55e', 600: '#16a34a'
                        },
                        red: {
                            50: '#fef2f2', 100: '#fee2e2', 200: '#fecaca',
                            500: '#ef4444', 600: '#dc2626'
                        },
                        yellow: {
                            50: '#fffbeb', 100: '#fef3c7', 200: '#fde68a'
                        }
                    }
                }
            }
        };
    </script>

    <style>
        [x-cloak] { display: none !important; }
        .animate-fadeInUp {
            animation: fadeInUp 0.4s ease-out forwards;
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
     <?php include '../nav.php'; ?>
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-sky-50 flex flex-col transition-colors duration-500">

   

    <!-- Main Content -->
    <div class="flex-1 flex flex-col md:flex-row p-6">

        <!-- Left Sidebar -->
        <div class="w-full md:w-1/4 mb-8 md:mb-0 md:mr-8">
            <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
                <h2 class="text-xl font-bold text-center text-blue-600 mb-6">Course Info</h2>

                <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 mb-5">
                    <h3 class="font-semibold text-gray-800 mb-1">Course Name</h3>
                    <p class="text-gray-700 font-medium"><?= htmlspecialchars($course['course_name']) ?></p>
                    <p class="text-sm text-gray-500 mt-1">
                        <?= htmlspecialchars($course_code) ?> • <?= htmlspecialchars($section_name) ?>
                    </p>
                </div>

                <div class="bg-sky-50 border border-sky-200 rounded-xl p-4">
                    <h3 class="font-semibold text-gray-800 mb-1">Your Role</h3>
                    <p class="text-gray-700 font-medium capitalize">Teacher</p>
                    <p class="text-sm text-sky-600 mt-1">Grade & manage submissions</p>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="mt-6 bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Quick Actions</h3>

                <button onclick="location.href='../class.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'" 
                        class="w-full py-3 rounded-xl font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 shadow-md transition transform hover:-translate-y-1 btn-hover mb-3">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Class
                </button>

                <button onclick="location.href='manual_mark.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>' "
                        class="w-full py-3 px-4 text-center rounded-xl font-medium bg-yellow-100 hover:bg-yellow-200 text-yellow-800 shadow-sm transition transform hover:-translate-y-1 mb-3">
                    <i class="fas fa-edit mr-2"></i> Manual Marks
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

                <!-- Success/Error Messages -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="mb-6 p-4 rounded-xl bg-green-50 border border-green-200 text-green-700 flex items-center animate-fadeInUp">
                        <i class="fas fa-check-circle mr-2"></i> <?= htmlspecialchars($_SESSION['success']) ?>
                        <button onclick="this.parentElement.remove()" class="ml-auto text-green-500 hover:text-green-700">&times;</button>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 flex items-center animate-fadeInUp">
                        <i class="fas fa-exclamation-circle mr-2"></i> <?= htmlspecialchars($_SESSION['error']) ?>
                        <button onclick="this.parentElement.remove()" class="ml-auto text-red-500 hover:text-red-700">&times;</button>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-2xl font-bold text-blue-600">Submissions</h1>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                        <i class="fas fa-tasks mr-1"></i> Grade
                    </span>
                </div>

                <p class="text-gray-700 mb-6">
                    Review and grade student submissions for <strong><?= htmlspecialchars($course['course_name']) ?></strong>.
                </p>

                <!-- Assignments List -->
                <?php if (empty($assignments)): ?>
                    <div class="text-center py-12">
                        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-blue-100 text-blue-600 mb-4">
                            <i class="fas fa-inbox text-2xl"></i>
                        </div>
                        <h3 class="text-xl font-medium text-gray-800 mb-2">No Gradable Assignments</h3>
                        <p class="text-gray-500">Create a non-attendance assignment first.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-3 mb-8">
                        <h3 class="text-lg font-bold text-gray-800 mb-4">Select Assignment</h3>
                        <?php foreach ($assignments as $assign): ?>
    <a href="?course_code=<?= urlencode($course_code) ?>&assignment_id=<?= $assign['assignment_id'] ?>#submissions-section"
       class="block p-4 border border-gray-200 rounded-xl hover:bg-blue-50 transition-all 
              <?= $current_assignment_id == $assign['assignment_id'] ? 'bg-blue-50 border-blue-300 ring-2 ring-blue-200' : 'bg-white' ?>">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-center">
            <div>
                <p class="font-semibold text-gray-900"><?= htmlspecialchars($assign['title']) ?></p>
                <p class="text-sm text-gray-500"><?= htmlspecialchars($assign['assignment_type']) ?></p>
            </div>
            <div>
                Max: <?= $assign['max_marks'] ?> marks
            </div>
            <div class="text-right">
                Due: <?= date('M j', strtotime($assign['due_date'])) ?>
            </div>
        </div>
    </a>
<?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Submission Details Panel -->
                <?php if ($current_assignment && !empty($submissions)): ?>
    <div id="submissions-section" class="border-t pt-6 scroll-mt-20">
                        <div class="flex justify-between items-center mb-6">
                            <h2 class="text-xl font-bold text-gray-800">
                                Submissions for: <?= htmlspecialchars($current_assignment['title']) ?>
                            </h2>
                            <button onclick="history.back()" class="text-sm text-gray-500 hover:text-gray-700">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>

                        <p class="text-gray-600 mb-4">
                            <strong>Max Marks:</strong> <?= $current_assignment['max_marks'] ?>
                        </p>

                        <div class="overflow-x-auto">
                            <table class="min-w-full border border-gray-200 rounded-lg overflow-hidden">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Late</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">File</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Comment</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Grade</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($submissions as $submission): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3 text-sm font-medium text-gray-900"><?= htmlspecialchars($submission['student_name']) ?></td>
                                            <td class="px-4 py-3 text-sm text-gray-500"><?= htmlspecialchars($submission['student_id']) ?></td>
                                            <td class="px-4 py-3 text-sm text-gray-500">
                                                <?= date('M j, H:i', strtotime($submission['submitted_at'])) ?>
                                            </td>
                                            <td class="px-4 py-3 text-sm">
                                                <span class="px-2 py-1 rounded-full text-xs <?= $submission['is_late'] ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' ?>">
                                                    <?= $submission['is_late'] ? 'Yes' : 'No' ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-sm">
                                                <?php if ($submission['file_name']): ?>
                                                    <a href="<?= htmlspecialchars($submission['file_path']) ?>" target="_blank"
                                                       class="text-blue-600 hover:underline">
                                                        <i class="fas fa-file-alt mr-1"></i> View
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-gray-400">None</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-sm text-gray-600 max-w-xs truncate">
                                                <?= htmlspecialchars($submission['comments'] ?? '—') ?>
                                            </td>
                                            <td class="px-4 py-3 text-sm">
                                                <?php if ($submission['grade'] !== null): ?>
                                                    <span class="font-medium text-green-700">
                                                        <?= number_format($submission['grade'], 2) ?>/<?= $submission['max_marks'] ?>
                                                        (<?= round(($submission['grade'] / $submission['max_marks']) * 100, 1) ?>%)
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-gray-500">Not graded</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3">
                                                <form method="post" class="space-y-2">
                                                    <input type="hidden" name="assignment_id" value="<?= $current_assignment_id ?>">
                                                    <input type="hidden" name="submission_id" value="<?= $submission['submission_id'] ?>">

                                                    <input type="number" name="grade" step="0.01" min="0" max="<?= $submission['max_marks'] ?>"
                                                           value="<?= $submission['grade'] ?? '' ?>"
                                                           placeholder="Marks"
                                                           class="w-full px-3 py-1 text-sm border border-gray-300 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500">

                                                    <textarea name="comments" rows="2"
                                                              placeholder="Feedback..."
                                                              class="w-full px-3 py-1 text-sm border border-gray-300 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                                              maxlength="500"><?= htmlspecialchars($submission['teacher_comments'] ?? '') ?></textarea>

                                                    <button type="submit" name="submit_grade"
                                                            class="w-full px-3 py-1 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded transition">
                                                        Save
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php elseif ($current_assignment): ?>
                    <div class="text-center py-12 bg-gray-50 rounded-xl">
                        <i class="fas fa-inbox text-4xl text-gray-400 mb-4"></i>
                        <h3 class="text-lg font-medium text-gray-800">No Submissions Yet</h3>
                        <p class="text-gray-500">Students haven't submitted anything for this assignment.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-6 px-6 mt-auto">
        <div class="max-w-7xl mx-auto text-center">
            <p class="text-gray-400">© <?= date('Y') ?> Student Wall. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>