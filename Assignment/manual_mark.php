<?php
session_start();
require_once '../connection.php';

// -----------------------------
// Security Check: Teacher Only
// -----------------------------
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'teacher') {
    header("Location: ../Initial/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_code = isset($_GET['course_code']) ? trim($_GET['course_code']) : '';

if (empty($course_code)) {
    header("Location: ../Teacher/teacher_dashboard.php?error=missing_course");
    exit();
}

// -----------------------------
// Validate Course & Get Info
// -----------------------------
$sql = "SELECT c.*, tc.section_name 
        FROM courses c
        JOIN teacher_courses tc ON c.course_code = tc.course_code
        WHERE c.course_code = ? AND tc.teacher_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $course_code, $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: ../Teacher/teacher_dashboard.php?error=invalid_course");
    exit();
}

$course_info     = $result->fetch_assoc();
$db_section_name = $course_info['section_name'];
$course_type     = strtolower($course_info['course_type']) === 'lab' ? 'lab' : 'theory';
$section_name    = isset($_GET['section_name']) ? trim($_GET['section_name']) : $db_section_name;

// Optional: Validate that section_name matches assigned one
if ($section_name !== $db_section_name) {
    $_SESSION['error'] = "Invalid section name.";
    $section_name = $db_section_name;
}

// -----------------------------
// Get Available Categories
// -----------------------------
$categories = [];
$sql = "SELECT ac.category_name, ccs.assigned_mark 
        FROM course_category_selection ccs
        JOIN assignment_categories ac ON ccs.category_id = ac.id
        WHERE ac.category_type = ?
        ORDER BY ac.category_name";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $course_type);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}

if (empty($categories)) {
    die("<div class='alert alert-danger text-center'>
            ⚠️ No categories configured for <strong>" . ucfirst($course_type) . "</strong> courses. 
            Please <a href='../Admin/c_selecting.php?tab=$course_type'>configure categories first</a>.
         </div>");
}

// -----------------------------
// Handle Creating New Manual Assignment
// -----------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_manual'])) {
    $title         = trim($_POST['title'] ?? '');
    $category_name = trim($_POST['category'] ?? '');

    $max_marks = 0;
    foreach ($categories as $cat) {
        if (strcasecmp($cat['category_name'], $category_name) === 0) {
            $max_marks     = (float)$cat['assigned_mark'];
            $category_name = $cat['category_name']; // normalize case
            break;
        }
    }

    $errors = [];
    if ($title === '') {
        $errors[] = "Title is required.";
    }
    if ($category_name === '' || $max_marks == 0) {
        $errors[] = "Valid category is required.";
    }

    if (empty($errors)) {
        $sql = "INSERT INTO assignments 
                (course_code, section_name, teacher_id, title, max_marks, 
                 assignment_type, course_type, created_at, updated_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssssdss",
            $course_code,
            $section_name,
            $teacher_id,
            $title,
            $max_marks,
            $category_name,
            $course_type
        );

        if ($stmt->execute()) {
            $_SESSION['success'] = "Manual grading item created successfully.";
            header("Location: manual_mark.php?course_code=" . urlencode($course_code));
            exit();
        } else {
            $errors[] = "Database error: Could not create assignment.";
        }
    }

    $_SESSION['errors'] = $errors;
}

// -----------------------------
// Handle Saving Grades (robust)
// -----------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_grades'])) {
    $assignment_id = (int)$_POST['assignment_id'];

    // Verify this assignment belongs to the teacher and course
    $sql = "SELECT a.*, c.course_type 
            FROM assignments a
            JOIN courses c ON a.course_code = c.course_code
            WHERE a.assignment_id = ? AND a.course_code = ? AND a.teacher_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iss", $assignment_id, $course_code, $teacher_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 0) {
        $_SESSION['error'] = "Invalid assignment.";
        header("Location: manual_mark.php?course_code=" . urlencode($course_code));
        exit();
    }

    $assignment = $res->fetch_assoc();
    $max_marks  = $assignment['max_marks'];

    // Read posted grades as associative array: grade[student_id] => value
    $posted_grades = $_POST['grade'] ?? [];

    // Get all students in this course & section
    $student_sql = "SELECT student_id FROM student_courses WHERE course_code = ? AND section_name = ?";
    $student_stmt = $conn->prepare($student_sql);
    $student_stmt->bind_param("ss", $course_code, $section_name);
    $student_stmt->execute();
    $students = $student_stmt->get_result();

    $conn->begin_transaction();
    $saved_count = 0;

    try {
        // Prepare once, reuse
        $sub_sql = "INSERT INTO student_submissions 
                    (assignment_id, student_id, grade, submitted_at, is_late) 
                    VALUES (?, ?, ?, NOW(), 0)
                    ON DUPLICATE KEY UPDATE 
                        grade = VALUES(grade), 
                        submitted_at = NOW(),
                        is_late = 0";
        $sub_stmt = $conn->prepare($sub_sql);

        while ($row = $students->fetch_assoc()) {
            $student_id = $row['student_id']; // KEEP AS STRING

            // Get posted grade for this student (if set); default empty string
            $raw = isset($posted_grades[$student_id]) ? trim($posted_grades[$student_id]) : '';

            // If empty, default to 0 (per your request)
            $grade_value = ($raw === '') ? 0.0 : floatval($raw);

            if ($grade_value < 0) $grade_value = 0.0;
            if ($grade_value > $max_marks) $grade_value = (float)$max_marks;

            // Bind as: assignment_id (int), student_id (string), grade (double)
            $sub_stmt->bind_param("isd", $assignment_id, $student_id, $grade_value);

            if ($sub_stmt->execute()) {
                $saved_count++;
            } else {
                error_log("Failed to save grade for student_id={$student_id}. Stmt error: " . $sub_stmt->error);
            }
        }

        $sub_stmt->close();
        $conn->commit();
        $_SESSION['success'] = "Grades saved successfully! ($saved_count students updated)";
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Manual Grade Save Error: " . $e->getMessage());
        $_SESSION['error'] = "Failed to save grades: " . $e->getMessage();
    }

    header("Location: manual_mark.php?course_code=" . urlencode($course_code) . "&assignment_id=" . $assignment_id . "#grade-section");
    exit();
}

// -----------------------------
// Get Existing Manual Assignments
// -----------------------------
$manual_assignments = [];
$sql = "SELECT * FROM assignments 
        WHERE course_code = ? AND teacher_id = ? AND due_date IS NULL
        ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $course_code, $teacher_id);
$stmt->execute();
$manual_assignments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// -----------------------------
// Get Selected Assignment & Students (if any)
// -----------------------------
$current_assignment = null;
$student_list = [];

if (isset($_GET['assignment_id'])) {
    $assignment_id = (int)$_GET['assignment_id'];

    $sql = "SELECT * FROM assignments 
            WHERE assignment_id = ? AND course_code = ? AND teacher_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iss", $assignment_id, $course_code, $teacher_id);
    $stmt->execute();
    $current_assignment = $stmt->get_result()->fetch_assoc();

    if ($current_assignment) {
        $sql = "SELECT sc.student_id, s.name 
                FROM student_courses sc
                JOIN students s ON sc.student_id = s.student_id
                WHERE sc.course_code = ? AND sc.section_name = ?
                ORDER BY s.name";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $course_code, $section_name);
        $stmt->execute();
        $student_list = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // Get existing grades and default to 0 for display
        $grade_sql = "SELECT student_id, grade FROM student_submissions WHERE assignment_id = ?";
        $grade_stmt = $conn->prepare($grade_sql);
        $grade_stmt->bind_param("i", $assignment_id);
        $grade_stmt->execute();
        $existing_grades = $grade_stmt->get_result();
        $grades_map = [];
        while ($g = $existing_grades->fetch_assoc()) {
            $grades_map[$g['student_id']] = ($g['grade'] === null) ? 0 : $g['grade'];
        }

        foreach ($student_list as &$student) {
            $student_id = $student['student_id'];
            $student['grade'] = $grades_map[$student_id] ?? 0;
        }
        unset($student);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manual Marks - <?= htmlspecialchars($course_info['course_name']) ?></title>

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
                        yellow: {
                            50: '#fffbeb', 100: '#fef3c7', 200: '#fde68a',
                            500: '#eab308'
                        },
                        red: {
                            50: '#fef2f2', 100: '#fee2e2', 200: '#fecaca',
                            500: '#ef4444', 600: '#dc2626'
                        }
                    }
                }
            }
        };
    </script>

    <style>
        html { scroll-behavior: smooth; }
        .scroll-mt-20 { scroll-margin-top: 5rem; }
        .animate-fadeInUp {
            animation: fadeInUp 0.4s ease-out forwards;
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-sky-50 flex flex-col transition-colors duration-500">

    <?php include '../nav.php'; ?>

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
                    <p class="text-sm text-sky-600 mt-1">Manage manual marks</p>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="mt-6 bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Quick Actions</h3>

                <button onclick="location.href='../class.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>' "
                        class="block py-3 px-4 text-center rounded-xl font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 shadow-sm transition transform hover:-translate-y-1 mb-3">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Class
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

                <?php if (!empty($_SESSION['errors'])): ?>
                    <div class="mb-6 p-4 rounded-xl bg-yellow-50 border border-yellow-200 text-yellow-700">
                        <ul class="list-disc ml-5 space-y-1">
                            <?php foreach ($_SESSION['errors'] as $err): ?>
                                <li><?= htmlspecialchars($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button onclick="this.parentElement.remove()" class="absolute top-2 right-2 text-yellow-500">&times;</button>
                    </div>
                    <?php unset($_SESSION['errors']); ?>
                <?php endif; ?>

                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-2xl font-bold text-blue-600">Manual Grading</h1>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                        <i class="fas fa-edit mr-1"></i> Teacher
                    </span>
                </div>

                <p class="text-gray-700 mb-6">
                    Add custom grading items like <strong>Participation, Viva, Lab Performance</strong> without due dates.
                </p>

                <!-- Step 1: Create New Manual Item -->
                <div class="border-t pt-6 mb-8">
                    <h3 class="text-lg font-bold text-gray-800 mb-4">Create New Manual Item</h3>
                    <form method="post" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Category *</label>
                            <select name="category" class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                                <option value="">-- Select --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat['category_name']) ?>">
                                        <?= htmlspecialchars($cat['category_name']) ?> (<?= $cat['assigned_mark'] ?> marks)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Title *</label>
                            <input type="text" name="title"
                                   placeholder="E.g., Participation, Viva, Lab Skills"
                                   class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                   required>
                        </div>
                        <div class="flex items-end">
                            <button type="submit" name="create_manual"
                                    class="w-full px-4 py-3 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg shadow transition">
                                <i class="fas fa-plus mr-1"></i> Create
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Step 2: List Existing Items -->
                <div class="border-t pt-6 mb-8">
                    <h3 class="text-lg font-bold text-gray-800 mb-4">Saved Manual Items</h3>
                    <?php if (empty($manual_assignments)): ?>
                        <p class="text-gray-500">No manual grading items created yet.</p>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($manual_assignments as $ma): ?>
                                <a href="?course_code=<?= urlencode($course_code) ?>&assignment_id=<?= $ma['assignment_id'] ?>#grade-section"
                                   class="block p-4 border border-gray-200 rounded-xl hover:bg-blue-50 transition-all
                                          <?= (isset($_GET['assignment_id']) && $_GET['assignment_id'] == $ma['assignment_id']) ? 'bg-blue-50 ring-2 ring-blue-200' : 'bg-white' ?>">
                                    <div class="flex flex-wrap justify-between items-center gap-4">
                                        <div>
                                            <p class="font-semibold text-gray-900"><?= htmlspecialchars($ma['title']) ?></p>
                                            <p class="text-sm text-gray-500">
                                                <span class="bg-gray-100 px-2 py-1 rounded text-xs"><?= htmlspecialchars($ma['assignment_type']) ?></span>
                                                Max: <?= $ma['max_marks'] ?> marks
                                            </p>
                                        </div>
                                        <span class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                            Grade Students →
                                        </span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Step 3: Grade Students -->
                <?php if ($current_assignment && !empty($student_list)): ?>
                    <div id="grade-section" class="border-t pt-6 scroll-mt-20">
                        <h3 class="text-xl font-bold text-gray-800 mb-4">
                            Enter Grades: <span class="font-semibold text-blue-600"><?= htmlspecialchars($current_assignment['title']) ?></span>
                            <span class="text-sm text-gray-500">(Max: <?= $current_assignment['max_marks'] ?> marks)</span>
                        </h3>

                        <form method="post">
                            <input type="hidden" name="assignment_id" value="<?= $current_assignment['assignment_id'] ?>">

                            <button type="submit" name="save_grades"
                                    class="mb-4 px-6 py-2 bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg shadow transition">
                                <i class="fas fa-save mr-2"></i> Save All Grades
                            </button>

                            <div class="overflow-x-auto">
                                <table class="min-w-full border border-gray-200 rounded-lg overflow-hidden">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">S.No</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Grade</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        <?php foreach ($student_list as $index => $s): ?>
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-4 py-3 text-sm text-gray-500"><?= $index + 1 ?></td>
                                                <td class="px-4 py-3 text-sm font-medium text-gray-900"><?= htmlspecialchars($s['student_id']) ?></td>
                                                <td class="px-4 py-3 text-sm text-gray-700"><?= htmlspecialchars($s['name']) ?></td>
                                                <td class="px-4 py-3">
                                                    <input type="number"
                                                           step="0.01"
                                                           min="0"
                                                           max="<?= $current_assignment['max_marks'] ?>"
                                                           name="grade[<?= htmlspecialchars($s['student_id'], ENT_QUOTES) ?>]"
                                                           value="<?= number_format($s['grade'], 2) ?>"
                                                           class="w-full px-3 py-2 text-sm border border-gray-300 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                                           placeholder="Marks">
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <button type="submit" name="save_grades"
                                    class="mt-4 px-6 py-2 bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg shadow transition">
                                <i class="fas fa-save mr-2"></i> Save All Grades
                            </button>
                        </form>
                    </div>
                <?php elseif (isset($_GET['assignment_id'])): ?>
                    <div class="text-center py-12 bg-gray-50 rounded-xl">
                        <i class="fas fa-users-slash text-4xl text-gray-400 mb-4"></i>
                        <h3 class="text-lg font-medium text-gray-800">No Students Found</h3>
                        <p class="text-gray-500">There are no students enrolled in this section.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

   
</body>
</html>