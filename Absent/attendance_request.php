<?php
// Start session and include auth
require_once '../auth.php';
require_student_auth(); // Ensures only students can access

// Database connection
require_once '../connection.php';

$student_id = $_SESSION['user_id'];

// Fetch all courses and sections the student is enrolled in
$enrollment_query = "
    SELECT sc.course_code, c.course_name, sc.section_name
    FROM student_courses sc
    JOIN courses c ON sc.course_code = c.course_code
    WHERE sc.student_id = ?
    ORDER BY c.course_name, sc.section_name
";
$stmt = $conn->prepare($enrollment_query);
$stmt->bind_param("s", $student_id);
$stmt->execute();
$enrollments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get course and section from URL parameters
$selected_course = $_GET['course_code'] ?? '';
$selected_section = $_GET['section_name'] ?? '';
$absent_date = $_POST['absent_date'] ?? '';
$short_reason = $_POST['short_reason'] ?? '';
$description = $_POST['description'] ?? '';
$error = '';
$success = '';

// Validate that the student is enrolled in the course/section from URL
$valid_enrollment = false;
$course_name = '';
if ($selected_course && $selected_section) {
    foreach ($enrollments as $course) {
        if ($course['course_code'] === $selected_course && $course['section_name'] === $selected_section) {
            $valid_enrollment = true;
            $course_name = $course['course_name'];
            break;
        }
    }
    if (!$valid_enrollment) {
        $error = "You are not enrolled in this course or section.";
        $selected_course = $selected_section = '';
    }
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($selected_course) || empty($selected_section) || empty($absent_date) || empty($short_reason)) {
        $error = "Please fill all required fields.";
    } else {
        // Check if attendance was taken on that date
        $date_check_sql = "
            SELECT COUNT(*) as count 
            FROM attendance 
            WHERE course_code = ? AND section_name = ? AND attendance_date = ?
        ";
        $stmt = $conn->prepare($date_check_sql);
        $stmt->bind_param("sss", $selected_course, $selected_section, $absent_date);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($result['count'] == 0) {
            $error = "No attendance was taken on this date for the selected course.";
        } else {
            // Check if student was actually absent
            $attendance_check_sql = "
                SELECT status 
                FROM attendance 
                WHERE course_code = ? AND section_name = ? AND student_id = ? AND attendance_date = ?
            ";
            $stmt = $conn->prepare($attendance_check_sql);
            $stmt->bind_param("ssss", $selected_course, $selected_section, $student_id, $absent_date);
            $stmt->execute();
            $attendance_result = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($attendance_result && $attendance_result['status'] === 'Present') {
                $error = "You were marked present on this date. No need for a request.";
            } else {
                // Check if request already exists
                $request_check_sql = "
                    SELECT COUNT(*) as count 
                    FROM attendance_requests 
                    WHERE student_id = ? AND course_code = ? AND section_name = ? AND absent_date = ?
                ";
                $stmt = $conn->prepare($request_check_sql);
                $stmt->bind_param("ssss", $student_id, $selected_course, $selected_section, $absent_date);
                $stmt->execute();
                $request_result = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($request_result['count'] > 0) {
                    $error = "You have already submitted a request for this date.";
                } else {
                    // Handle file upload
                    $proof_file = null;
                    if (isset($_FILES['proof_file']) && $_FILES['proof_file']['error'] === UPLOAD_ERR_OK) {
                        $upload_dir = '../uploads/attendance_proofs/';
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }

                        $file_ext = strtolower(pathinfo($_FILES['proof_file']['name'], PATHINFO_EXTENSION));
                        $file_name = 'proof_' . $student_id . '_' . time() . '.' . $file_ext;
                        $file_path = $upload_dir . $file_name;

                        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx'];
                        if (in_array($file_ext, $allowed_types)) {
                            if (move_uploaded_file($_FILES['proof_file']['tmp_name'], $file_path)) {
                                $proof_file = $file_path;
                            } else {
                                $error = "Failed to upload file.";
                            }
                        } else {
                            $error = "Invalid file type. Allowed: " . implode(', ', $allowed_types);
                        }
                    }

                    if (empty($error)) {
                        $insert_sql = "
                            INSERT INTO attendance_requests 
                            (student_id, course_code, section_name, absent_date, short_reason, description, proof_file) 
                            VALUES (?, ?, ?, ?, ?, ?, ?)
                        ";
                        $stmt = $conn->prepare($insert_sql);
                        $stmt->bind_param("sssssss", $student_id, $selected_course, $selected_section,
                            $absent_date, $short_reason, $description, $proof_file);

                        if ($stmt->execute()) {
                            $success = "Attendance request submitted successfully!";
                            $request_id = $conn->insert_id;
                            $stmt->close();

                            // Notify student
                            $student_title = "📬 Attendance Request Submitted";
                            $student_message = "Your request for {$absent_date} in {$selected_course} has been submitted successfully. Status: Pending review.";
                            $student_link = "/Student_Wall/Absent/status.php";

                            $notify_student = $conn->prepare("
                                INSERT INTO notifications 
                                (user_id, role, title, message, link, is_read, created_at) 
                                VALUES (?, 'student', ?, ?, ?, 0, NOW())
                            ");
                            $notify_student->bind_param("ssss", $student_id, $student_title, $student_message, $student_link);
                            $notify_student->execute();
                            $notify_student->close();

                            // Notify teachers
                            $teacher_title = "📬 New Attendance Request";
                            $teacher_message = "Student {$student_id} requested attendance update for {$absent_date} in {$selected_course} (Section {$selected_section}).";
                            $teacher_link = "../Absent/requests.php?course_code=" . urlencode($selected_course) . "&section_name=" . urlencode($selected_section);

                            $teacher_query = "SELECT teacher_id FROM teacher_courses WHERE course_code = ? AND section_name = ?";
                            $teacher_stmt = $conn->prepare($teacher_query);
                            $teacher_stmt->bind_param("ss", $selected_course, $selected_section);
                            $teacher_stmt->execute();
                            $teachers = $teacher_stmt->get_result();

                            while ($teacher = $teachers->fetch_assoc()) {
                                $notify_teacher = $conn->prepare("
                                    INSERT INTO notifications 
                                    (user_id, role, title, message, link, is_read, created_at) 
                                    VALUES (?, 'teacher', ?, ?, ?, 0, NOW())
                                ");
                                $notify_teacher->bind_param("ssss", $teacher['teacher_id'], $teacher_title, $teacher_message, $teacher_link);
                                $notify_teacher->execute();
                                $notify_teacher->close();
                            }
                            $teacher_stmt->close();

                            // Reset form
                            $absent_date = $short_reason = $description = '';
                        } else {
                            $error = "Failed to submit request. Please try again.";
                            $stmt->close();
                        }
                    }
                }
            }
        }
    }
}

// Get absent dates (if course selected)
$absent_dates = [];
if ($selected_course && $selected_section) {
    $absent_dates_sql = "
        SELECT DISTINCT attendance_date 
        FROM attendance 
        WHERE course_code = ? AND section_name = ? AND student_id = ? AND status = 'Absent'
        ORDER BY attendance_date DESC
    ";
    $stmt = $conn->prepare($absent_dates_sql);
    $stmt->bind_param("sss", $selected_course, $selected_section, $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $absent_dates[] = $row['attendance_date'];
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Attendance - Student Wall</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <?php include '../nav.php'; ?>
</head>
<body class="min-h-screen bg-gradient-to-br from-green-50 via-white to-emerald-50 flex flex-col transition-colors duration-500">

    <!-- Main Content -->
    <div class="flex-1 flex flex-col md:flex-row p-6">
        <!-- Left Sidebar -->
        <div class="w-full md:w-1/4 mb-8 md:mb-0 md:mr-8">
            <div class="bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp">
                <h2 class="text-2xl font-bold text-center text-green-600 mb-6">Course Details</h2>

                <div class="bg-green-50 rounded-xl p-4 mb-6 border border-green-100">
                    <h3 class="font-semibold text-gray-800 mb-2">Student</h3>
                    <p class="text-gray-700 font-medium"><?= htmlspecialchars($_SESSION['name']) ?></p>
                    <p class="text-sm text-gray-500 mt-1">ID: <?= htmlspecialchars($_SESSION['user_id']) ?></p>
                </div>

                <?php if ($selected_course && $selected_section): ?>
                    <div class="bg-blue-50 rounded-xl p-4 mb-6 border border-blue-100">
                        <h3 class="font-semibold text-gray-800 mb-2">Selected Course</h3>
                        <p class="text-gray-700 font-medium"><?= htmlspecialchars($selected_course) ?></p>
                        <p class="text-sm text-gray-500 mt-1">Section: <?= htmlspecialchars($selected_section) ?></p>
                    </div>
                <?php endif; ?>

                <div class="bg-emerald-50 rounded-xl p-4 border border-emerald-100">
                    <h3 class="font-semibold text-gray-800 mb-2">Your Role</h3>
                    <p class="text-gray-700 font-medium capitalize">Student</p>
                    <p class="text-sm text-emerald-600 mt-1">You can submit attendance requests</p>
                </div>
            </div>

            <!-- Quick Actions (without "Change Course") -->
            <div class="mt-6 bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp" style="animation-delay: 0.2s;">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Quick Actions</h3>

                <a href="../Student/student_dashboard.php"
                   class="w-full block py-3 text-center rounded-xl font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 shadow-md transition transform hover:-translate-y-1 btn-hover mb-3">
                    <i class="fas fa-home mr-2"></i> Back to Dashboard
                </a>

                <a href="status.php"
                   class="w-full block py-3 text-center rounded-xl font-medium bg-blue-100 hover:bg-blue-200 text-blue-800 shadow-md transition transform hover:-translate-y-1 btn-hover mb-3">
                    <i class="fas fa-list-alt mr-2"></i> Check Request Status
                </a>

                <br>
                <button onclick="window.location.reload()"
                        class="w-full py-3 rounded-xl font-medium bg-green-100 hover:bg-green-200 text-green-800 shadow-md transition transform hover:-translate-y-1 btn-hover">
                    <i class="fas fa-sync mr-2"></i> Refresh
                </button>
            </div>
        </div>

        <!-- Main Content Area -->
        <div class="w-full md:w-3/4">
            <div class="bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp">
                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-3xl font-bold text-green-600">Request Attendance Adjustment</h1>
                    <div class="flex items-center space-x-2">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                            <i class="fas fa-user-graduate mr-1"></i> Student
                        </span>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700">
                        <i class="fas fa-exclamation-circle mr-2"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="mb-6 p-4 rounded-xl bg-green-50 border border-green-200 text-green-700">
                        <i class="fas fa-check-circle mr-2"></i> <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <!-- Course & Section Selection (if not already selected) -->
                <?php if (!$selected_course || !$selected_section): ?>
                    <div class="mb-8 p-6 bg-gray-50 rounded-xl border border-gray-200">
                        <h2 class="text-xl font-bold text-gray-800 mb-4">Select a Course & Section</h2>
                        <p class="text-gray-600 mb-4">Choose one of your enrolled courses to submit an attendance request.</p>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <?php if (empty($enrollments)): ?>
                                <p class="text-gray-500">No enrolled courses found.</p>
                            <?php else: ?>
                                <?php
                                $grouped = [];
                                foreach ($enrollments as $e) {
                                    $grouped[$e['course_code']][$e['section_name']] = $e['course_name'];
                                }
                                foreach ($grouped as $code => $sections):
                                    $first_section = key($sections);
                                ?>
                                    <a href="attendance_request.php?course_code=<?= urlencode($code) ?>&section_name=<?= urlencode($first_section) ?>"
                                       class="block p-4 bg-white border border-gray-200 rounded-lg hover:bg-green-50 hover:border-green-300 transition">
                                        <h3 class="font-bold text-gray-800"><?= htmlspecialchars($code) ?></h3>
                                        <p class="text-sm text-gray-600"><?= htmlspecialchars($sections[$first_section]) ?></p>
                                        <p class="text-xs text-gray-500 mt-1">
                                            Sections: <?= implode(', ', array_keys($sections)) ?>
                                        </p>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Form (only if course/section selected) -->
                <?php if ($selected_course && $selected_section): ?>
                    <?php if (empty($absent_dates)): ?>
                        <div class="text-center py-12">
                            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-blue-100 text-blue-600 mb-4">
                                <i class="fas fa-check-circle text-2xl"></i>
                            </div>
                            <h3 class="text-xl font-medium text-gray-900 mb-2">No Absence Records</h3>
                            <p class="text-gray-500 mb-4">You don't have any recorded absences for this course.</p>
                            <div class="bg-blue-50 rounded-xl p-4 border border-blue-100 text-left max-w-md mx-auto">
                                <p class="text-blue-700 font-medium mb-2">This could mean:</p>
                                <ul class="list-disc list-inside text-gray-700 pl-4">
                                    <li>You haven't been marked absent in any classes</li>
                                    <li>Attendance hasn't been taken yet</li>
                                    <li>Your attendance is all marked as "Present"</li>
                                </ul>
                                <p class="mt-3 text-gray-700">If you believe this is an error, contact your teacher.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <form method="POST" enctype="multipart/form-data" class="space-y-6">
                            <input type="hidden" name="course_code" value="<?= htmlspecialchars($selected_course) ?>">
                            <input type="hidden" name="section_name" value="<?= htmlspecialchars($selected_section) ?>">

                            <div>
                                <label for="absent_date" class="block text-sm font-medium text-gray-700 mb-2">Absent Date *</label>
                                <select name="absent_date" id="absent_date" required
                                    class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-green-500 transition">
                                    <option value="">-- Select Date --</option>
                                    <?php foreach ($absent_dates as $date): ?>
                                        <option value="<?= htmlspecialchars($date) ?>" <?= ($absent_date === $date) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($date) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label for="short_reason" class="block text-sm font-medium text-gray-700 mb-2">Short Reason *</label>
                                <input type="text" name="short_reason" id="short_reason" value="<?= htmlspecialchars($short_reason) ?>"
                                    placeholder="e.g., Medical emergency, Family event" required
                                    class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-green-500 transition">
                            </div>

                            <div>
                                <label for="description" class="block text-sm font-medium text-gray-700 mb-2">Detailed Description</label>
                                <textarea name="description" id="description" rows="4"
                                    placeholder="Provide more details about why you were absent"
                                    class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-green-500 transition"><?= htmlspecialchars($description) ?></textarea>
                            </div>

                            <div>
                                <label for="proof_file" class="block text-sm font-medium text-gray-700 mb-2">Proof Document</label>
                                <input type="file" name="proof_file" id="proof_file" accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx,.xls,.xlsx"
                                    class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-green-50 file:text-green-700 hover:file:bg-green-100 transition">
                                <p class="mt-1 text-sm text-gray-500">Allowed: jpg, png, gif, pdf, doc, docx, xls, xlsx</p>
                            </div>

                            <div class="flex justify-end pt-4">
                                <button type="submit"
                                    class="px-6 py-3 rounded-lg font-bold bg-green-600 hover:bg-green-700 text-white shadow-lg transition transform hover:-translate-y-1">
                                    <i class="fas fa-paper-plane mr-2"></i> Submit Request
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

  

    <script src="../theme-toggle.js"></script>
</body>
</html>