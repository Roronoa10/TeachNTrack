<?php
// student_info_card.php
// Self-contained student info card — include anywhere after session_start()

// Ensure session is active
if (!isset($_SESSION['user_id'])) {
    die("❌ Not logged in.");
}

// Load database connection
require_once __DIR__ . '/../connection.php'; // Adjust path if needed

$student_id = $_SESSION['user_id'];

// Fetch student name and basic info
$stmt = $conn->prepare("SELECT name FROM students WHERE student_id = ?");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    die("❌ Student record not found.");
}

$student = $result->fetch_assoc();
$student_name = htmlspecialchars($student['name']);

// Optional: Course & Section (passed via include context)
$show_course = isset($course_code) && isset($section_name);

$course_name = '';
if ($show_course) {
    // Fetch course name securely
    $stmt = $conn->prepare("SELECT course_name FROM courses WHERE course_code = ? AND EXISTS (
        SELECT 1 FROM student_courses 
        WHERE student_id = ? AND course_code = ? AND section_name = ?
    )");
    $stmt->bind_param("ssss", $course_code, $student_id, $course_code, $section_name);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $course = $result->fetch_assoc();
        $course_name = htmlspecialchars($course['course_name']);
    } else {
        // Optional: hide course info if not enrolled
        $show_course = false;
    }
}
?>

<style>

    .student-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #16a34a;
            box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.2);
        }
        
</style>
<div class="card bg-white mb-8">
    <div class="px-6 py-4 border-b border-gray-200">
        <h3 class="text-lg font-semibold text-gray-800">My Information</h3>
    </div>
    <div class="p-6">
        <div class="flex flex-col md:flex-row">
            <div class="flex justify-center md:w-1/4 mb-6 md:mb-0">
                <img src="../photo_fetch.php?id=<?= urlencode($student_id) ?>&type=student" 
                     class="student-photo" alt="Student Photo"
                     onerror="this.onerror=null;this.src='../assets/default_profile.png'">
            </div>
            <div class="md:w-3/4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <p class="text-sm text-gray-600">Name</p>
                        <p class="font-medium"><?= $student_name ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Student ID</p>
                        <p class="font-medium"><?= htmlspecialchars($student_id) ?></p>
                    </div>
                    <?php if ($show_course): ?>
                        <div>
                            <p class="text-sm text-gray-600">Course</p>
                            <p class="font-medium"><?= $course_name ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Section</p>
                            <p class="font-medium"><?= htmlspecialchars($section_name) ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>