<?php
// Start session and include auth
require_once '../auth.php';
require_teacher_auth(); // Ensures only teachers can access

// Database connection
require_once '../connection.php';

$message = '';
$attendance_data = [];
$course_code = '';
$section_name = '';

// Get course and section from URL parameters
$course_code = $_GET['course_code'] ?? '';
$section_name = $_GET['section_name'] ?? '';

// Redirect if no course/section specified
if (empty($course_code) || empty($section_name)) {
    header("Location: ../Teacher/teacher_dashboard.php");
    exit;
}

// Verify access
if (!verify_teacher_course_access($conn, $course_code, $section_name)) {
    die("Access denied.");
}

// Get course's semester_id
$stmt = $conn->prepare("SELECT semester_id FROM courses WHERE course_code = ?");
$stmt->bind_param("s", $course_code);
$stmt->execute();
$course_result = $stmt->get_result();
$course = $course_result->fetch_assoc();
$stmt->close();

if (!$course || !$course['semester_id']) {
    die("Error: This course is not assigned to a semester.");
}

$semester_id = $course['semester_id'];

// Get semester details
$stmt = $conn->prepare("SELECT term, start_date, end_date FROM semesters WHERE id = ?");
$stmt->bind_param("i", $semester_id);
$stmt->execute();
$semester_result = $stmt->get_result();
$semester = $semester_result->fetch_assoc();
$stmt->close();

if (!$semester) {
    die("Error: Semester not found.");
}

$semester_start = new DateTime($semester['start_date']);
$semester_end = new DateTime($semester['end_date']);
$semester_end->setTime(23, 59, 59); // Include last day

// Get class days for this section
$stmt = $conn->prepare("SELECT class_day FROM section_schedule WHERE course_code = ? AND section_name = ?");
$stmt->bind_param("ss", $course_code, $section_name);
$stmt->execute();
$days_result = $stmt->get_result();
$class_days = [];
while ($day = $days_result->fetch_assoc()) {
    $class_days[] = $day['class_day'];
}
$stmt->close();

// Get restricted dates for this semester
$restricted_dates = [];
$stmt = $conn->prepare("SELECT restricted_date FROM restricted_dates WHERE semester_id = ?");
$stmt->bind_param("i", $semester_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $restricted_dates[] = $row['restricted_date'];
}
$stmt->close();

// Generate all valid class dates within semester (excluding restricted ones)
$valid_dates = [];
$current = clone $semester_start;

while ($current <= $semester_end) {
    $day_name = $current->format('l');
    $date_str = $current->format('Y-m-d');

    if (in_array($day_name, $class_days) && !in_array($date_str, $restricted_dates)) {
        $valid_dates[] = $date_str;
    }

    $current->modify('+1 day');
}

// Sort dates
sort($valid_dates);

// Get existing attendance dates
$existing_attendance_dates = [];
$stmt = $conn->prepare("SELECT DISTINCT attendance_date FROM attendance WHERE course_code = ? AND section_name = ? ORDER BY attendance_date DESC");
$stmt->bind_param("ss", $course_code, $section_name);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $existing_attendance_dates[] = $row['attendance_date'];
}
$stmt->close();

// Show all valid dates that already have attendance
$available_dates = array_intersect($valid_dates, $existing_attendance_dates);

// Get date from URL parameter
$attendance_date = $_GET['date'] ?? '';

// Automatically select the first date if none is selected
if (empty($attendance_date) && !empty($available_dates)) {
    $attendance_date = $available_dates[0];
}

// 🔧 HELPER FUNCTION: Get Attendance Percentage
function getAttendancePercentage($conn, $student_id, $course_code, $section_name) {
    $sql = "SELECT 
                COUNT(*) as total_sessions,
                SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_days
            FROM attendance 
            WHERE course_code = ? 
              AND section_name = ? 
              AND student_id = ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) return 0;

    $stmt->bind_param("sss", $course_code, $section_name, $student_id);
    if (!$stmt->execute()) {
        error_log("Failed to execute attendance percentage query");
        $stmt->close();
        return 0;
    }

    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $total = (int)$row['total_sessions'];
        $present = (int)$row['present_days'];
        return $total > 0 ? round(($present / $total) * 100, 2) : 0;
    }
    $stmt->close();
    return 0;
}

// 🔧 HELPER FUNCTION: Update Attendance Assignment Grade
function updateAttendanceAssignmentGrade($conn, $course_code, $section_name) {
    // Get the Attendance assignment
    $sql = "SELECT assignment_id, max_marks FROM assignments 
            WHERE course_code = ? AND section_name = ? 
            AND LOWER(assignment_type) IN ('attendance', 'attendence')";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $course_code, $section_name);
    $stmt->execute();
    $result = $stmt->get_result();
    $assignment = $result->fetch_assoc();
    $stmt->close();

    if (!$assignment) return; // No attendance assignment

    $assignment_id = $assignment['assignment_id'];
    $max_marks = $assignment['max_marks'];

    // Get all students in this section
    $student_sql = "SELECT student_id FROM student_courses WHERE course_code = ? AND section_name = ?";
    $student_stmt = $conn->prepare($student_sql);
    $student_stmt->bind_param("ss", $course_code, $section_name);
    $student_stmt->execute();
    $student_result = $student_stmt->get_result();

    while ($row = $student_result->fetch_assoc()) {
        $student_id = $row['student_id'];
        $pct = getAttendancePercentage($conn, $student_id, $course_code, $section_name);
        $grade = ($pct / 100) * $max_marks; // Scale to max_marks

        // Insert or update submission (only one row per student)
        $insert_sql = "INSERT INTO student_submissions 
                       (assignment_id, student_id, grade, submitted_at, is_late) 
                       VALUES (?, ?, ?, NOW(), 0)
                       ON DUPLICATE KEY UPDATE 
                           grade = VALUES(grade), 
                           submitted_at = NOW(), 
                           is_late = 0";
        $insert_stmt = $conn->prepare($insert_sql);
        $insert_stmt->bind_param("isd", $assignment_id, $student_id, $grade);
        $insert_stmt->execute();
        $insert_stmt->close();

        // Update status log
        $log_sql = "INSERT INTO submission_status_log (submission_id, status) 
                    SELECT submission_id, 'Graded' FROM student_submissions 
                    WHERE assignment_id = ? AND student_id = ?
                    ON DUPLICATE KEY UPDATE status = 'Graded'";
        $log_stmt = $conn->prepare($log_sql);
        $log_stmt->bind_param("is", $assignment_id, $student_id);
        $log_stmt->execute();
        $log_stmt->close();
    }
    $student_stmt->close();
}

// Handle form submission (Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("CSRF token mismatch!");
    }

    $course_code = trim($_POST['course_code']);
    $section_name = trim($_POST['section_name']);
    $attendance_date = $_POST['attendance_date'];

    if (!verify_teacher_course_access($conn, $course_code, $section_name)) {
        $message = "Access denied.";
    } else {
        $sql = "SELECT sc.student_id, s.name FROM student_courses sc JOIN students s ON sc.student_id = s.student_id WHERE sc.course_code = ? AND sc.section_name = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $course_code, $section_name);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $message = "No students enrolled.";
        } else {
            $insert_stmt = $conn->prepare("
                INSERT INTO attendance (course_code, section_name, student_id, attendance_date, status, recorded_by, remarks)
                VALUES (?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                    status = VALUES(status), 
                    recorded_by = VALUES(recorded_by), 
                    remarks = VALUES(remarks)
            ");

            while ($student = $result->fetch_assoc()) {
                $status = isset($_POST['attendance'][$student['student_id']]) ? 'Present' : 'Absent';
                $remark = $_POST['remarks'][$student['student_id']] ?? '';

                $insert_stmt->bind_param(
                    "sssssss",
                    $course_code,
                    $section_name,
                    $student['student_id'],
                    $attendance_date,
                    $status,
                    $_SESSION['user_id'],
                    $remark
                );
                $insert_stmt->execute();
            }

            // ✅ UPDATE Attendance Assignment Grade After Saving
            updateAttendanceAssignmentGrade($conn, $course_code, $section_name);

            $message = "Attendance updated successfully for $course_code - $section_name on $attendance_date.";
        }
        $stmt->close();
        if (isset($insert_stmt)) $insert_stmt->close();
    }

    // Show success popup and refresh
    if ($message) {
        echo "<script>
            alert('" . addslashes($message) . "');
            window.location.href = 'update.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name) . "';
        </script>";
        exit;
    }
}

// Load existing attendance for selected date
if (!empty($attendance_date)) {
    $sql = "SELECT student_id, status, remarks FROM attendance WHERE course_code = ? AND section_name = ? AND attendance_date = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $course_code, $section_name, $attendance_date);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $attendance_data[$row['student_id']] = $row;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Attendance</title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- Custom Animations -->
    <style>
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        .animate-float {
            animation: float 3s ease-in-out infinite;
        }

        .btn-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(16, 185, 129, 0.2);
        }

        .switch:checked {
            background-color: #10b981;
            border-color: #10b981;
        }

        .switch:checked::after {
            transform: translateX(100%);
            background-color: white;
        }

        .select-hover:hover {
            background-color: #ecfdf5;
            border-color: #10b981;
        }

        .table-row:hover {
            background-color: #f0fdfa;
            transition: background-color 0.2s ease;
        }
    </style>
    <?php include '../nav.php'; ?>
</head>
<body class="bg-gradient-to-br from-blue-50 via-white to-indigo-50 min-h-screen flex flex-col font-sans transition-all duration-700">

    <!-- Navbar Only in Body -->


    <!-- Main Content -->
    <div class="flex-1 container mx-auto px-4 py-10 max-w-7xl">
        <!-- Header -->
        <div class="text-center mb-10 animate__animated animate__fadeIn">
            <h1 class="text-5xl font-extrabold text-gray-800 mb-4 relative inline-block">
                <span class="bg-gradient-to-r from-blue-600 to-indigo-500 bg-clip-text text-transparent">
                    Update Attendance
                </span>
                <i class="fas fa-sync-alt text-blue-500 ml-3 animate-float" style="animation-delay: 0.5s"></i>
            </h1>
        </div>

        <!-- Back Link -->
        <div class="mb-8 text-center">
            <a href="../Teacher/teacher_dashboard.php"
               class="inline-flex items-center px-6 py-3 bg-white hover:bg-gray-50 text-gray-700 rounded-xl shadow-md border border-gray-200 transition-all duration-300 transform hover:-translate-y-1 hover:shadow-lg group">
                <i class="fas fa-arrow-left mr-2 group-hover:-translate-x-1 transition-transform"></i>
                Back to Dashboard
            </a>
        </div>

        <!-- Success Message -->
        <?php if (!empty($message)): ?>
            <div class="mb-6 animate-fadeInUp">
                <div class="bg-blue-100 border-l-6 border-blue-500 text-blue-700 p-5 rounded-xl shadow-md flex items-start space-x-3">
                    <i class="fas fa-check-circle text-2xl mt-0.5"></i>
                    <p class="font-medium"><?php echo htmlspecialchars($message); ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Mode Selection Tabs -->
        <div class="flex flex-wrap justify-center gap-4 mb-10">
            <button onclick="window.location.href='take.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'"
                    class="flex items-center space-x-2 px-7 py-4 rounded-2xl font-semibold text-lg transition-all duration-300 transform hover:-translate-y-1 btn-hover bg-white text-gray-700 hover:bg-green-50 shadow-md border border-gray-200">
                <i class="fas fa-calendar-check"></i>
                <span>Take Attendance</span>
            </button>
            <button class="flex items-center space-x-2 px-7 py-4 rounded-2xl font-semibold text-lg transition-all duration-300 transform btn-hover bg-blue-600 text-white shadow-xl">
                <i class="fas fa-sync-alt"></i>
                <span>Update Attendance</span>
            </button>
            <button onclick="window.location.href='view_attendance.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>' "
                    class="flex items-center space-x-2 px-7 py-4 rounded-2xl font-semibold text-lg transition-all duration-300 transform hover:-translate-y-1 btn-hover bg-white text-gray-700 hover:bg-purple-50 shadow-md border border-gray-200">
                <i class="fas fa-chart-bar"></i>
                <span>View Summary</span>
            </button>
        </div>

        <!-- Course Info Card -->
        <div class="bg-white rounded-3xl shadow-2xl p-8 mb-10 border border-gray-100 transform transition-all hover:shadow-3xl animate-fadeInUp">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
                <div>
                    <h3 class="text-2xl font-bold text-gray-800 flex items-center">
                        <i class="fas fa-book-reader text-blue-500 mr-3"></i>
                        Current Course
                    </h3>
                    <p class="text-xl text-blue-600 font-semibold mt-2">
                        <?= htmlspecialchars($course_code) ?> - Section: <?= htmlspecialchars($section_name) ?>
                    </p>
                </div>
                <div class="bg-gradient-to-r from-indigo-50 to-blue-50 p-5 rounded-2xl border border-indigo-100 text-sm text-center">
                    <p class="font-semibold text-indigo-700"><i class="fas fa-calendar-alt mr-2"></i>Semester: <?= htmlspecialchars($semester['term']) ?></p>
                    <p class="text-gray-600"><?= $semester['start_date'] ?> → <?= $semester['end_date'] ?></p>
                </div>
            </div>
        </div>

        <!-- Date Selection Dropdown -->
        <div class="mb-10 animate-fadeInUp" style="animation-delay: 0.3s;">
            <label class="block text-xl font-semibold text-gray-700 mb-4 flex items-center">
                <i class="fas fa-calendar-week text-blue-500 mr-3"></i>
                Select Class Date
            </label>
            <div class="relative max-w-md mx-auto">
                <select onchange="changeDate(this.value)"
                        class="w-full p-5 pl-14 pr-12 rounded-2xl border-2 border-gray-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 outline-none transition-all duration-300 bg-white shadow-lg hover:shadow-xl cursor-pointer text-gray-700 font-medium appearance-none">
                    <option value="" disabled>-- Choose a Date --</option>
                    <?php foreach ($available_dates as $date): ?>
                        <option value="<?= $date ?>" class="py-2 px-4 select-hover"
                                <?= ($attendance_date == $date) ? 'selected' : '' ?>>
                            <?= $date ?> (<?= date('l', strtotime($date)) ?>)
                        </option>
                    <?php endforeach; ?>
                    <?php if (empty($available_dates)): ?>
                        <option disabled class="text-gray-400">
                            No past records found
                        </option>
                    <?php endif; ?>
                </select>
                <div class="absolute inset-y-0 left-0 pl-6 flex items-center pointer-events-none">
                    <i class="fas fa-calendar-day text-gray-400"></i>
                </div>
                <div class="absolute inset-y-0 right-0 pr-5 flex items-center pointer-events-none">
                    <i class="fas fa-chevron-down text-gray-400"></i>
                </div>
            </div>
        </div>

        <!-- Attendance Form -->
        <?php if ($course_code && $section_name && !empty($attendance_date)): ?>
            <div class="animate-fadeInUp" style="animation-delay: 0.5s;">
                <div class="bg-white rounded-3xl shadow-2xl overflow-hidden border border-gray-100 transform transition-all hover:shadow-3xl">
                    <div class="bg-gradient-to-r from-blue-600 to-indigo-500 px-10 py-7">
                        <h2 class="text-3xl font-bold text-white flex items-center">
                            <i class="fas fa-user-clock mr-3"></i>
                            Update Attendance • <?= $attendance_date ?>
                        </h2>
                    </div>

                    <form method="POST" id="attendanceForm" class="p-10">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="course_code" value="<?= htmlspecialchars($course_code) ?>">
                        <input type="hidden" name="section_name" value="<?= htmlspecialchars($section_name) ?>">
                        <input type="hidden" name="attendance_date" value="<?= $attendance_date ?>">

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-8 py-5 text-left text-sm font-bold text-gray-700 uppercase tracking-wider rounded-tl-lg">Student ID</th>
                                        <th class="px-8 py-5 text-left text-sm font-bold text-gray-700 uppercase tracking-wider">Name</th>
                                        <th class="px-8 py-5 text-left text-sm font-bold text-gray-700 uppercase tracking-wider">Status</th>
                                        <th class="px-8 py-5 text-left text-sm font-bold text-gray-700 uppercase tracking-wider rounded-tr-lg">Remarks</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php
                                    $stmt = $conn->prepare("SELECT sc.student_id, s.name FROM student_courses sc JOIN students s ON sc.student_id = s.student_id WHERE sc.course_code = ? AND sc.section_name = ? ORDER BY s.name");
                                    $stmt->bind_param("ss", $course_code, $section_name);
                                    $stmt->execute();
                                    $result = $stmt->get_result();

                                    if ($result->num_rows > 0):
                                        while ($student = $result->fetch_assoc()):
                                            $current = $attendance_data[$student['student_id']] ?? ['status' => 'Present', 'remarks' => ''];
                                    ?>
                                        <tr class="table-row transition-all duration-150">
                                            <td class="px-8 py-5 whitespace-nowrap text-sm font-medium text-gray-800"><?= htmlspecialchars($student['student_id']) ?></td>
                                            <td class="px-8 py-5 text-sm text-gray-700"><?= htmlspecialchars($student['name']) ?></td>
                                            <td class="px-8 py-5">
    <label class="inline-flex items-center cursor-pointer group">
        <input type="checkbox"
               name="attendance[<?= $student['student_id'] ?>]"
               value="Present"
               class="sr-only peer"
               <?= $current['status'] === 'Present' ? 'checked' : '' ?>
               data-status="<?= $current['status'] === 'Present' ? 'Present' : 'Absent' ?>">
        <div class="relative w-12 h-6 bg-gray-300 peer-focus:outline-none rounded-full peer peer-checked:bg-blue-500 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all switch">
        </div>
        <span class="ml-3 text-sm font-medium text-gray-700 group-hover:text-blue-600 transition-colors">
            <?php echo htmlspecialchars($current['status']); ?>
        </span>
    </label>
</td>
                                            <td class="px-8 py-5">
                                                <input type="text"
                                                       name="remarks[<?= $student['student_id'] ?>]"
                                                       value="<?= htmlspecialchars($current['remarks'] ?? '') ?>"
                                                       placeholder="Notes (optional)..."
                                                       class="w-full px-5 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-200 focus:border-blue-500 outline-none transition-all duration-200 hover:border-blue-400">
                                            </td>
                                        </tr>
                                    <?php endwhile; else: ?>
                                        <tr>
                                            <td colspan="4" class="px-8 py-12 text-center text-gray-500 italic text-lg">
                                                <i class="fas fa-users-slash text-2xl mr-2"></i>
                                                No students enrolled in this section.
                                            </td>
                                        </tr>
                                    <?php endif; $stmt->close(); ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-10 text-right">
                            <button type="submit"
                                    class="px-10 py-4 rounded-xl font-bold text-white bg-blue-600 hover:bg-blue-700 transition-all duration-300 transform hover:-translate-y-1 btn-hover shadow-lg text-lg">
                                <i class="fas fa-sync-alt mr-2"></i> Update Attendance
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Dynamic Script -->
    <script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.switch').forEach(switchEl => {
        const input = switchEl.closest('label').querySelector('input[type="checkbox"]');
        const span = switchEl.closest('label').querySelector('span');

        input.addEventListener('change', function() {
            if (this.checked) {
                span.textContent = 'Present';
            } else {
                span.textContent = 'Absent';
            }
        });
    });
});

function changeDate(date) {
    window.location.href = `update.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>&date=${date}`;
}
</script>
</body>
</html>