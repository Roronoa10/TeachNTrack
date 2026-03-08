<?php
session_start();
require_once '../connection.php';

// Verify teacher login
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'teacher') {
    header("Location: ../Initial/login.php?error=access_denied");
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Get course parameters from URL
$course_code = $_GET['course_code'] ?? '';
$section_name = $_GET['section_name'] ?? '';

// Validate course parameters
if (empty($course_code) || empty($section_name)) {
    die("Missing course parameters");
}

// Get course information
$course_info = $conn->prepare("
    SELECT c.course_code, c.course_name, tc.section_name 
    FROM courses c
    JOIN teacher_courses tc ON c.course_code = tc.course_code
    WHERE c.course_code = ? AND tc.section_name = ? AND tc.teacher_id = ?
");
$course_info->bind_param("sss", $course_code, $section_name, $teacher_id);
$course_info->execute();
$course = $course_info->get_result()->fetch_assoc();

if (!$course) {
    die("Invalid course or section");
}




// 🔧 HELPER: Send notification to user
function sendNotification($conn, $user_id, $role, $title, $message, $link = null) {
    $stmt = $conn->prepare("
        INSERT INTO notifications 
        (user_id, role, title, message, link, is_read, created_at) 
        VALUES (?, ?, ?, ?, ?, 0, NOW())
    ");
    if ($stmt) {
        $stmt->bind_param("sssss", $user_id, $role, $title, $message, $link);
        $stmt->execute();
        $stmt->close();
    }
}




// Handle form submission for new extension
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_extension'])) {
        // Handle extension update
        $extension_id = (int)$_POST['extension_id'];
        $extra_type_id = (int)$_POST['extra_type'];
        $extension_date = $_POST['extension_date'];
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];
        $instruction = $_POST['instruction'] ?? '';

        if (empty($extension_date) || empty($start_time) || empty($end_time)) {
            $error = "Please fill all required fields";
        } elseif ($start_time >= $end_time) {
            $error = "End time must be after start time";
        } else {
            $stmt = $conn->prepare("UPDATE academic_extensions 
                                  SET extra_type_id = ?, 
                                      extension_date = ?, 
                                      start_time = ?, 
                                      end_time = ?, 
                                      instruction = ?
                                  WHERE extension_id = ? AND created_by = ?");
            $stmt->bind_param("issssii", $extra_type_id, $extension_date, $start_time, $end_time, $instruction, $extension_id, $teacher_id);

            if ($stmt->execute()) {
    $_SESSION['success'] = "Academic extension updated successfully!";

    // Get extension type name
    $extension_type_name = '';
    foreach ($extra_types as $type) {
        if ($type['extra_id'] == $extra_type_id) {
            $extension_type_name = $type['extra_type'];
            break;
        }
    }

    // === SEND NOTIFICATION TO TEACHER ===
    $notify_title = "✏️ Extension Updated";
    $notify_message = "Academic Extension '{$extension_type_name}' updated for {$course_code} - Section {$section_name} on {$extension_date}.";
    $link = "/Student_Wall/Academic/acdemic_extension.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name);

    sendNotification($conn, $teacher_id, 'teacher', $notify_title, $notify_message, $link);
    // === END NOTIFICATION ===

    header("Location: academic_extension.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name));
    exit();
} else {
    $error = "Failed to update academic extension.";
}
        }
    } else {
        // Handle new extension creation
        $extra_type_id = (int)$_POST['extra_type'];
        $extension_date = $_POST['extension_date'];
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];
        $instruction = $_POST['instruction'] ?? '';
        $force_create = isset($_POST['force_create']) && $_POST['force_create'] === '1';

        if (empty($extension_date) || empty($start_time) || empty($end_time)) {
            $error = "Please fill all required fields";
        } elseif ($start_time >= $end_time) {
            $error = "End time must be after start time";
        } else {
            $conflicts = checkConflictingExtensions($conn, $course_code, $section_name, $extension_date, $start_time, $end_time);

            if (!$force_create && !empty($conflicts)) {
                $_SESSION['conflict_data'] = [
                    'conflicts' => $conflicts,
                    'form_data' => compact('extra_type_id', 'extension_date', 'start_time', 'end_time', 'instruction')
                ];
                header("Location: academic_extension.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name));
                exit();
            }

            $stmt = $conn->prepare("INSERT INTO academic_extensions 
                                  (extra_type_id, course_code, section_name, 
                                   extension_date, start_time, end_time, instruction, created_by)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issssssi", $extra_type_id, $course_code, $section_name,
                $extension_date, $start_time, $end_time, $instruction, $teacher_id);

            if ($stmt->execute()) {
    $_SESSION['success'] = "Academic extension created successfully!";
    unset($_SESSION['conflict_data']);

    // === SEND NOTIFICATION TO TEACHER ===
    $extension_type_name = '';
    foreach ($extra_types as $type) {
        if ($type['extra_id'] == $extra_type_id) {
            $extension_type_name = $type['extra_type'];
            break;
        }
    }

    $notify_title = "📅 Extension Created";
    $notify_message = "Academic Extension '{$extension_type_name}' created for {$course_code} - Section {$section_name} on {$extension_date}.";
    $link = "/Student_Wall/Academic/acdemic_extension.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name);

    sendNotification($conn, $teacher_id, 'teacher', $notify_title, $notify_message, $link);
    // === END NOTIFICATION ===

    header("Location: academic_extension.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name));
    exit();
} else {
    $error = "Failed to create academic extension.";
}
        }
    }
}

// Handle extension deletion
if (isset($_GET['delete'])) {
    $extension_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM academic_extensions WHERE extension_id = ? AND created_by = ?");
    $stmt->bind_param("ii", $extension_id, $teacher_id);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Academic extension deleted successfully!";
        header("Location: academic_extension.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name));
        exit();
    } else {
        $error = "Failed to delete academic extension.";
    }
}

// Get teacher's extensions for this course/section
$teacher_extensions = [];
$stmt = $conn->prepare("
    SELECT ae.*, et.extra_type 
    FROM academic_extensions ae
    JOIN extra_types et ON ae.extra_type_id = et.extra_id
    WHERE ae.course_code = ? AND ae.section_name = ? AND ae.created_by = ?
    ORDER BY ae.extension_date, ae.start_time
");
$stmt->bind_param("ssi", $course_code, $section_name, $teacher_id);
$stmt->execute();
$teacher_extensions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Function to check for conflicting extensions across all courses/sections
function checkConflictingExtensions($conn, $course_code, $section_name, $date, $new_start, $new_end) {
    $students_query = $conn->prepare("
        SELECT student_id FROM student_courses 
        WHERE course_code = ? AND section_name = ?
    ");
    $students_query->bind_param("ss", $course_code, $section_name);
    $students_query->execute();
    $student_ids = $students_query->get_result()->fetch_all(MYSQLI_ASSOC);

    if (empty($student_ids)) return [];

    $student_ids_str = implode("','", array_column($student_ids, 'student_id'));

    $query = $conn->prepare("
        SELECT ae.extension_id, ae.start_time, ae.end_time, 
               s.student_id, s.name as student_name, 
               et.extra_type, c.course_name, c.course_code,
               ae.section_name
        FROM academic_extensions ae
        JOIN student_courses sc ON ae.course_code = sc.course_code AND ae.section_name = sc.section_name
        JOIN students s ON sc.student_id = s.student_id
        JOIN extra_types et ON ae.extra_type_id = et.extra_id
        JOIN courses c ON ae.course_code = c.course_code
        WHERE sc.student_id IN ('" . $student_ids_str . "') 
          AND ae.extension_date = ?
          AND (ae.course_code != ? OR ae.section_name != ?)
    ");
    $query->bind_param("sss", $date, $course_code, $section_name);
    $query->execute();
    $result = $query->get_result();

    $conflicts = [];
    $new_start_min = timeToMinutes($new_start);
    $new_end_min = timeToMinutes($new_end);

    while ($row = $result->fetch_assoc()) {
        $existing_start = timeToMinutes($row['start_time']);
        $existing_end = timeToMinutes($row['end_time']);

        if (!($new_end_min <= ($existing_start - 10) || $new_start_min >= ($existing_end + 10))) {
            $conflicts[] = [
                'extension_id' => $row['extension_id'],
                'student_id' => $row['student_id'],
                'student_name' => $row['student_name'],
                'existing_start' => $row['start_time'],
                'existing_end' => $row['end_time'],
                'extra_type' => $row['extra_type'],
                'course_name' => $row['course_name'],
                'course_code' => $row['course_code'],
                'section_name' => $row['section_name']
            ];
        }
    }

    return $conflicts;
}

function timeToMinutes($time) {
    $parts = explode(':', $time);
    return $parts[0] * 60 + $parts[1];
}

// Get all extra types for dropdown
$extra_types = [];
$stmt = $conn->prepare("SELECT * FROM extra_types ORDER BY extra_type");
$stmt->execute();
$extra_types = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic Extension - <?= htmlspecialchars($course['course_name']) ?></title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <!-- Custom Tailwind Config -->
    <script>
        tailwind.config = {
            darkMode: 'class',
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
                        }
                    },
                    animation: {
                        fadeInUp: 'fadeInUp 0.6s ease-out'
                    },
                    keyframes: {
                        fadeInUp: {
                            '0%': { opacity: '0', transform: 'translateY(20px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' }
                        }
                    }
                }
            }
        };
    </script>

    <style>
        .btn-hover:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
    </style>
     <?php include '../nav.php'; ?>
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-sky-50 flex flex-col transition-colors duration-500">

   
  

    <!-- Main Content -->
    <div class="flex-1 flex flex-col md:flex-row p-6">

        <!-- Left Sidebar -->
        <div class="w-full md:w-1/4 mb-8 md:mb-0 md:mr-8">
            <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100 animate-fadeInUp">
                <h2 class="text-xl font-bold text-center text-blue-600 mb-6">Course Info</h2>

                <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 mb-5">
                    <h3 class="font-semibold text-gray-800 mb-1">Teacher</h3>
                    <p class="text-gray-700 font-medium"><?= htmlspecialchars($_SESSION['name']) ?></p>
                    <p class="text-sm text-gray-500 mt-1">ID: <?= htmlspecialchars($_SESSION['user_id']) ?></p>
                </div>

                <div class="bg-sky-50 border border-sky-200 rounded-xl p-4">
                    <h3 class="font-semibold text-gray-800 mb-1">Selected Course</h3>
                    <p class="text-gray-700 font-medium"><?= htmlspecialchars($course['course_name']) ?></p>
                    <p class="text-sm text-gray-500 mt-1">Code: <?= htmlspecialchars($course['course_code']) ?></p>
                    <p class="text-sm text-gray-500">Section: <?= htmlspecialchars($course['section_name']) ?></p>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="mt-6 bg-white rounded-2xl shadow-lg p-6 border border-gray-100 animate-fadeInUp" style="animation-delay: 0.2s;">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Quick Actions</h3>

                <a href="../Teacher/teacher_dashboard.php"
                   class="block py-3 px-4 text-center rounded-xl font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 shadow-sm transition transform hover:-translate-y-1 mb-3">
                    <i class="fas fa-home mr-2"></i> Back to Dashboard
                </a>
                <a href="../class.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>" 
                        class="block py-3 px-4 text-center rounded-xl font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 shadow-sm transition transform hover:-translate-y-1 mb-3">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Class
                </a>


                <button onclick="window.location.reload()"
                        class="w-full py-3 px-4 text-center rounded-xl font-medium bg-sky-100 hover:bg-sky-200 text-sky-800 shadow-sm transition transform hover:-translate-y-1">
                    <i class="fas fa-sync mr-2"></i> Refresh Page
                </button>
            </div>
        </div>

        <!-- Main Content Area -->
        <div class="w-full md:w-3/4 space-y-6">
            <!-- Create New Extension Form -->
            <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100 animate-fadeInUp">
                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-2xl font-bold text-blue-600">Create Academic Extension</h1>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                        <i class="fas fa-calendar-plus mr-1"></i> Teacher
                    </span>
                </div>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="mb-6 p-4 rounded-xl bg-green-50 border border-green-200 text-green-700 flex items-center">
                        <i class="fas fa-check-circle mr-2"></i> <?= htmlspecialchars($_SESSION['success']) ?>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 flex items-center">
                        <i class="fas fa-exclamation-circle mr-2"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form id="extensionForm" method="post">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="form-group">
                            <label for="extra_type" class="block text-sm font-medium text-gray-700 mb-1">Extension Type *</label>
                            <select name="extra_type" id="extra_type" required
                                    class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">Select Type</option>
                                <?php foreach ($extra_types as $type): ?>
                                    <option value="<?= $type['extra_id'] ?>" <?= isset($_SESSION['conflict_data']['form_data']['extra_type_id']) && $_SESSION['conflict_data']['form_data']['extra_type_id'] == $type['extra_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($type['extra_type']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="extension_date" class="block text-sm font-medium text-gray-700 mb-1">Date *</label>
                            <input type="date" name="extension_date" id="extension_date" value="<?= isset($_SESSION['conflict_data']['form_data']['extension_date']) ? htmlspecialchars($_SESSION['conflict_data']['form_data']['extension_date']) : '' ?>" required
                                   class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div class="form-group">
                            <label for="start_time" class="block text-sm font-medium text-gray-700 mb-1">Start Time *</label>
                            <input type="time" name="start_time" id="start_time" value="<?= isset($_SESSION['conflict_data']['form_data']['start_time']) ? htmlspecialchars($_SESSION['conflict_data']['form_data']['start_time']) : '' ?>" required
                                   class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div class="form-group">
                            <label for="end_time" class="block text-sm font-medium text-gray-700 mb-1">End Time *</label>
                            <input type="time" name="end_time" id="end_time" value="<?= isset($_SESSION['conflict_data']['form_data']['end_time']) ? htmlspecialchars($_SESSION['conflict_data']['form_data']['end_time']) : '' ?>" required
                                   class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>

                    <div class="form-group mt-6">
                        <label for="instruction" class="block text-sm font-medium text-gray-700 mb-1">Instruction (Optional)</label>
                        <textarea name="instruction" id="instruction" rows="3"
                                  class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500"><?= isset($_SESSION['conflict_data']['form_data']['instruction']) ? htmlspecialchars($_SESSION['conflict_data']['form_data']['instruction']) : '' ?></textarea>
                    </div>

                    <div class="flex justify-end pt-6">
                        <button type="submit"
                                class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg shadow transition transform hover:-translate-y-1">
                            <i class="fas fa-plus-circle mr-2"></i> Create Extension
                        </button>
                    </div>
                </form>
            </div>

            <!-- Existing Extensions List -->
            <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100 animate-fadeInUp">
                <h2 class="text-xl font-bold text-gray-800 mb-6">My Extensions for This Course</h2>

                <?php if (empty($teacher_extensions)): ?>
                    <div class="text-center py-12">
                        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-blue-100 text-blue-600 mb-4">
                            <i class="fas fa-calendar-times text-2xl"></i>
                        </div>
                        <h3 class="text-xl font-medium text-gray-800 mb-2">No Extensions Created</h3>
                        <p class="text-gray-500">Create an academic extension above.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-5">
                        <?php foreach ($teacher_extensions as $ext): ?>
                            <div class="border border-gray-200 rounded-xl shadow-md hover:shadow-lg transition-all duration-300 bg-white">
                                <div class="p-6">
                                    <div class="flex flex-col md:flex-row md:justify-between md:items-start gap-4 mb-4">
                                        <div>
                                            <h3 class="text-xl font-bold text-gray-900"><?= htmlspecialchars($ext['extra_type']) ?></h3>
                                            <p class="text-gray-600 mt-1">
                                                <span class="font-medium">Date:</span> <?= htmlspecialchars($ext['extension_date']) ?> |
                                                <span class="font-medium">Time:</span> <?= htmlspecialchars($ext['start_time']) ?> – <?= htmlspecialchars($ext['end_time']) ?>
                                            </p>
                                        </div>
                                        <div class="flex flex-wrap gap-2 mt-2 md:mt-0">
                                            <button 
                                                class="edit-btn px-3 py-1 bg-blue-600 hover:bg-blue-700 text-white text-sm rounded shadow transition"
                                                data-extension='<?= htmlspecialchars(json_encode($ext)) ?>'>
                                                <i class="fas fa-edit mr-1"></i> Edit
                                            </button>
                                            <a href="academic_extension.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>&delete=<?= $ext['extension_id'] ?>"
                                               class="px-3 py-1 bg-red-600 hover:bg-red-700 text-white text-sm rounded shadow transition"
                                               onclick="return confirm('Are you sure you want to delete this extension?')">
                                                <i class="fas fa-trash mr-1"></i> Delete
                                            </a>
                                        </div>
                                    </div>

                                    <div class="space-y-2 text-gray-700">
                                        <?php if (!empty($ext['instruction'])): ?>
                                            <p><strong>Instructions:</strong> <?= htmlspecialchars($ext['instruction']) ?></p>
                                        <?php endif; ?>
                                        <p class="text-sm text-gray-500"><strong>Created:</strong> <?= htmlspecialchars($ext['created_at']) ?></p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black bg-opacity-50 transition-opacity duration-300">
        <div id="modalContent" class="bg-white rounded-2xl shadow-2xl p-6 w-full max-w-lg mx-4 transform scale-95 opacity-0 transition-all duration-300">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-gray-800">Edit Extension</h3>
                <button onclick="closeEditModal()" class="text-gray-500 hover:text-gray-700 text-2xl font-bold">&times;</button>
            </div>

            <form id="editExtensionForm" method="post">
                <input type="hidden" name="update_extension" value="1">
                <input type="hidden" id="edit_extension_id" name="extension_id">
                <input type="hidden" name="course_code" value="<?= htmlspecialchars($course_code) ?>">
                <input type="hidden" name="section_name" value="<?= htmlspecialchars($section_name) ?>">

                <div class="space-y-4">
                    <div>
                        <label for="edit_extra_type" class="block text-sm font-medium text-gray-700 mb-1">Extension Type *</label>
                        <select name="extra_type" id="edit_extra_type" required
                                class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Select Type</option>
                            <?php foreach ($extra_types as $type): ?>
                                <option value="<?= $type['extra_id'] ?>"><?= htmlspecialchars($type['extra_type']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label for="edit_extension_date" class="block text-sm font-medium text-gray-700 mb-1">Date *</label>
                        <input type="date" name="extension_date" id="edit_extension_date" required
                               class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="edit_start_time" class="block text-sm font-medium text-gray-700 mb-1">Start Time *</label>
                            <input type="time" name="start_time" id="edit_start_time" required
                                   class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label for="edit_end_time" class="block text-sm font-medium text-gray-700 mb-1">End Time *</label>
                            <input type="time" name="end_time" id="edit_end_time" required
                                   class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>

                    <div>
                        <label for="edit_instruction" class="block text-sm font-medium text-gray-700 mb-1">Instruction (Optional)</label>
                        <textarea name="instruction" id="edit_instruction" rows="3"
                                  class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-6">
                    <button type="button" onclick="closeEditModal()"
                            class="px-5 py-2 bg-gray-500 hover:bg-gray-600 text-white font-medium rounded-lg transition">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg shadow transition transform hover:-translate-y-1">
                        Update Extension
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Conflict Modal -->
    <div id="conflictModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 transition-opacity duration-300 <?= !isset($_SESSION['conflict_data']) ? 'hidden' : '' ?>">
        <div class="bg-white rounded-2xl shadow-2xl p-6 w-full max-w-2xl mx-4 animate-fadeInUp">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-red-600">Scheduling Conflict Detected</h3>
                <button onclick="closeConflictModal()" class="text-gray-500 hover:text-gray-700 text-2xl font-bold">&times;</button>
            </div>

            <p class="text-gray-700 mb-4">The following students already have extensions during this time in other courses:</p>

            <div class="max-h-60 overflow-y-auto border border-gray-200 rounded-lg p-4 mb-4 space-y-3">
                <?php if (isset($_SESSION['conflict_data']['conflicts'])): ?>
                    <?php foreach ($_SESSION['conflict_data']['conflicts'] as $conflict): ?>
                        <div class="p-3 bg-red-50 rounded border-l-4 border-red-300">
                            <p><strong><?= htmlspecialchars($conflict['student_name']) ?></strong> (<?= htmlspecialchars($conflict['student_id']) ?>)</p>
                            <p class="text-sm text-gray-600">In <strong><?= htmlspecialchars($conflict['course_name']) ?></strong> (<?= htmlspecialchars($conflict['course_code']) ?> - <?= htmlspecialchars($conflict['section_name']) ?>)</p>
                            <p class="text-sm text-gray-600">From <?= htmlspecialchars($conflict['existing_start']) ?> to <?= htmlspecialchars($conflict['existing_end']) ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <p class="text-gray-700 mb-6">Do you want to create the extension anyway?</p>

            <div class="flex justify-end gap-3">
                <button onclick="closeConflictModal()" class="px-5 py-2 bg-gray-500 hover:bg-gray-600 text-white font-medium rounded-lg transition">
                    Cancel
                </button>
                <form method="post" class="inline">
                    <?php if (isset($_SESSION['conflict_data']['form_data'])): ?>
                        <?php foreach ($_SESSION['conflict_data']['form_data'] as $key => $value): ?>
                            <input type="hidden" name="<?= htmlspecialchars($key) ?>" value="<?= htmlspecialchars($value) ?>">
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <input type="hidden" name="force_create" value="1">
                    <button type="submit" class="px-5 py-2 bg-red-600 hover:bg-red-700 text-white font-medium rounded-lg shadow transition">
                        Create Anyway
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-6 px-6 mt-auto transition-all duration-500">
        <div class="max-w-7xl mx-auto text-center">
            <p class="text-gray-400">© <?= date('Y') ?> Student Wall. All rights reserved.</p>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Set default values
            const dateInput = document.getElementById('extension_date');
            const startTimeInput = document.getElementById('start_time');
            const endTimeInput = document.getElementById('end_time');

            if (!dateInput.value) dateInput.valueAsDate = new Date();
            if (!startTimeInput.value) {
                const now = new Date();
                const nextHour = new Date(now.getTime() + 60 * 60 * 1000);
                startTimeInput.value = `${nextHour.getHours().toString().padStart(2, '0')}:${nextHour.getMinutes().toString().padStart(2, '0')}`;
            }
            if (!endTimeInput.value && startTimeInput.value) {
                const [hours, minutes] = startTimeInput.value.split(':').map(Number);
                const endHour = new Date();
                endHour.setHours(hours + 1, minutes);
                endTimeInput.value = `${endHour.getHours().toString().padStart(2, '0')}:${endHour.getMinutes().toString().padStart(2, '0')}`;
            }

            // Attach edit modal listeners
            document.querySelectorAll('.edit-btn').forEach(button => {
                button.addEventListener('click', function () {
                    const ext = JSON.parse(this.getAttribute('data-extension'));
                    openEditModal(ext);
                });
            });
        });

        function openEditModal(ext) {
            document.getElementById('edit_extension_id').value = ext.extension_id;
            document.getElementById('edit_extension_date').value = ext.extension_date;
            document.getElementById('edit_start_time').value = ext.start_time;
            document.getElementById('edit_end_time').value = ext.end_time;
            document.getElementById('edit_instruction').value = ext.instruction || '';

            const select = document.getElementById('edit_extra_type');
            for (let i = 0; i < select.options.length; i++) {
                if (parseInt(select.options[i].value) === ext.extra_type_id) {
                    select.selectedIndex = i;
                    break;
                }
            }

            const modal = document.getElementById('editModal');
            const content = document.getElementById('modalContent');
            modal.classList.remove('hidden');
            setTimeout(() => content.classList.add('scale-100', 'opacity-100'), 10);
        }

        function closeEditModal() {
            const modal = document.getElementById('editModal');
            const content = document.getElementById('modalContent');
            content.classList.remove('scale-100', 'opacity-100');
            content.classList.add('scale-95', 'opacity-0');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }

        function closeConflictModal() {
            document.getElementById('conflictModal').classList.add('hidden');
            fetch('clear_conflict.php', { method: 'POST' });
        }

        window.onclick = (e) => {
            if (e.target.id === 'editModal') closeEditModal();
            if (e.target.id === 'conflictModal') closeConflictModal();
        };

        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                closeEditModal();
                closeConflictModal();
            }
        });
    </script>
</body>
</html>