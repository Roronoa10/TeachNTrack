<?php
require_once '../connection.php';
require_once '../auth.php';

// Verify user login (teacher or admin)
if (!isset($_SESSION['user_id']) || ($_SESSION['user_type'] !== 'teacher' && $_SESSION['user_type'] !== 'admin' && $_SESSION['user_type'] !== 'student')) {
    header("Location: ../Initial/login.php?error=access_denied");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

// Get course and section from URL
$course_code = $_GET['course_code'] ?? '';
$section_name = $_GET['section_name'] ?? '';

// Validate course and section
if (empty($course_code) || empty($section_name)) {
    die("Course and section parameters are required");
}

// Get course information
$course_info = $conn->prepare("
    SELECT c.course_code, c.course_name 
    FROM courses c
    WHERE c.course_code = ?
");
$course_info->bind_param("s", $course_code);
$course_info->execute();
$course = $course_info->get_result()->fetch_assoc();

if (!$course) {
    die("Invalid course");
}

// Get teachers for this course-section
$teachers = [];
$teachers_query = $conn->prepare("
    SELECT t.teacher_id, t.name, t.email, t.photo
    FROM teacher_courses tc
    JOIN teachers t ON tc.teacher_id = t.teacher_id
    WHERE tc.course_code = ? AND tc.section_name = ?
");
$teachers_query->bind_param("ss", $course_code, $section_name);
$teachers_query->execute();
$teachers = $teachers_query->get_result()->fetch_all(MYSQLI_ASSOC);

// Get students for this course-section
$students = [];
$students_query = $conn->prepare("
    SELECT s.student_id, s.name, s.email, s.photo
    FROM student_courses sc
    JOIN students s ON sc.student_id = s.student_id
    WHERE sc.course_code = ? AND sc.section_name = ?
    ORDER BY s.name
");
$students_query->bind_param("ss", $course_code, $section_name);
$students_query->execute();
$students = $students_query->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($course['course_name']) ?> - Section <?= htmlspecialchars($section_name) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
                <p class="text-gray-700 font-medium"><?= htmlspecialchars($course['course_name']) ?></p>
                <p class="text-sm text-gray-500 mt-1"><?= htmlspecialchars($course_code) ?> - <?= htmlspecialchars($section_name) ?></p>
            </div>
            
            <div class="bg-blue-50 rounded-xl p-4 border border-blue-100">
                <h3 class="font-semibold text-gray-800 mb-2">Your Role</h3>
                <p class="text-gray-700 font-medium capitalize"><?= htmlspecialchars($_SESSION['user_type']) ?></p>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="mt-6 bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp" style="animation-delay: 0.2s;">
            <h3 class="text-lg font-bold text-gray-800 mb-4">Quick Actions</h3>
            
            <button onclick="location.href='../class.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'" 
                    class="w-full py-3 rounded-xl font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 shadow-md transition transform hover:-translate-y-1 btn-hover mb-3">
                <i class="fas fa-arrow-left mr-2"></i> Back to Class
            </button>
        </div>
    </div>

    <!-- Main Content -->
    <div class="w-full md:w-3/4">
        <div class="bg-white rounded-2xl shadow-2xl p-8 animate-fadeInUp">
            <div class="flex justify-between items-center mb-8">
                <h1 class="text-3xl font-bold text-green-600">
                    <?= htmlspecialchars($course['course_name']) ?>
                </h1>
                <div class="flex items-center space-x-2">
                    <span class="inline-flex items-center px-4 py-2 rounded-full text-sm font-medium bg-green-100 text-green-800">
                        <i class="fas fa-chalkboard-teacher mr-1"></i> <?= htmlspecialchars($section_name) ?>
                    </span>
                </div>
            </div>

            <!-- Teachers Section -->
<div class="mb-12 flex justify-center items-center">
    <div class="w-full max-w-md mx-auto">
        <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center justify-center">
            <i class="fas fa-user-tie text-blue-600 mr-2"></i> Teachers
        </h2>

        <?php if (empty($teachers)): ?>
            <div class="text-center py-12 bg-gray-50 rounded-xl">
                <i class="fas fa-user-times text-6xl text-gray-300 mb-4"></i>
                <p class="text-gray-600 text-lg">No teachers assigned to this section.</p>
            </div>
        <?php else: ?>
            <!-- Show only one teacher card in the center -->
            <?php foreach ($teachers as $teacher): ?>
                <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100 hover:shadow-xl transition-all duration-300 text-center">
                    <img 
                        src="../photo_fetch.php?id=<?= $teacher['teacher_id'] ?>&type=teacher&t=<?= time() ?>" 
                        alt="<?= htmlspecialchars($teacher['name']) ?>"
                        onerror="this.onerror=null;this.src='../assets/default_profile.png'"
                        class="w-32 h-32 rounded-full object-cover border-4 border-gray-200 mx-auto mb-4 shadow-md"
                    >
                    <h3 class="text-xl font-semibold text-gray-800"><?= htmlspecialchars($teacher['name']) ?></h3>
                    <p class="text-sm text-gray-500 mt-1">ID: <?= htmlspecialchars($teacher['teacher_id']) ?></p>
                    <p class="text-sm text-blue-600 mt-2 flex items-center justify-center">
                        <i class="fas fa-envelope mr-1"></i> <?= htmlspecialchars($teacher['email']) ?>
                    </p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
            <!-- Students Section -->
            <div>
                <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
                    <i class="fas fa-user-graduate text-green-600 mr-2"></i> Students (<?= count($students) ?>)
                </h2>
                
                <?php if (empty($students)): ?>
                    <div class="text-center py-12 bg-gray-50 rounded-xl">
                        <i class="fas fa-users-slash text-6xl text-gray-300 mb-4"></i>
                        <p class="text-gray-600 text-lg">No students enrolled in this section.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($students as $student): ?>
                            <div class="bg-gray-50 rounded-xl p-6 border border-gray-100 hover:shadow-lg transition-all duration-300 flex items-center">
                                <img 
                                    src="../photo_fetch.php?id=<?= $student['student_id'] ?>&type=student&t=<?= time() ?>" 
                                    alt="<?= htmlspecialchars($student['name']) ?>"
                                    onerror="this.onerror=null;this.src='../assets/default_profile.png'"
                                    class="w-14 h-14 rounded-full object-cover border-2 border-gray-200 mr-4 shadow-sm"
                                >
                                <div class="flex-1">
                                    <h3 class="text-lg font-semibold text-gray-800"><?= htmlspecialchars($student['name']) ?></h3>
                                    <p class="text-sm text-gray-600">ID: <?= htmlspecialchars($student['student_id']) ?></p>
                                    <p class="text-sm text-blue-600 mt-1 truncate max-w-full">
                                        <i class="fas fa-envelope mr-1"></i> <?= htmlspecialchars($student['email']) ?>
                                    </p>
                                </div>
                                <div class="flex items-center text-gray-400">
                                    <i class="fas fa-id-card-alt text-xs"></i>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="bg-gray-800 text-white py-6 px-6 mt-auto transition-all duration-500">
    <div class="max-w-7xl mx-auto text-center">
        <p class="text-gray-400">© <?php echo date('Y'); ?> Student Wall. All rights reserved.</p>
    </div>
</footer>

<!-- Theme toggle script -->
<script src="../theme-toggle.js"></script>

<!-- Custom JavaScript -->
<script>
// Ensure profile images load properly
document.addEventListener('error', function(e) {
    if (e.target.tagName.toLowerCase() === 'img') {
        e.target.src = '../assets/default_profile.png';
    }
}, true);

// Add animation delay for staggered card appearance
document.querySelectorAll('.animate-fadeInUp').forEach((el, i) => {
    el.style.animationDelay = `${i * 0.1}s`;
});
</script>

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
.btn-hover {
    transition: all 0.2s ease;
}
</style>

</body>
</html>