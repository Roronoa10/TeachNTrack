<?php
// my_courses.php - Unified page for students and teachers

require_once '../connection.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Start session
session_start();

// Redirect if not logged in or invalid user type
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || !in_array($_SESSION['user_type'], ['student', 'teacher'])) {
    header("Location: ../Initial/login.php");
    exit;
}

$user_type = $_SESSION['user_type'];
$user_id = $_SESSION['user_id'];

$courses = [];

try {
    if ($user_type === 'student') {
        // Fetch courses the student is enrolled in
        $stmt = $conn->prepare("
            SELECT 
                c.course_code, 
                c.course_name, 
                c.department, 
                s.section_name,
                t.teacher_id,
                t.name as teacher_name,
                t.photo as teacher_photo
            FROM student_courses sc
            JOIN sections s ON sc.section_name = s.section_name AND sc.course_code = s.course_code
            JOIN courses c ON s.course_code = c.course_code
            JOIN teacher_courses tc ON s.section_name = tc.section_name AND s.course_code = tc.course_code
            JOIN teachers t ON tc.teacher_id = t.teacher_id
            WHERE sc.student_id = ?
            ORDER BY c.course_name, s.section_name
        ");
        $stmt->bind_param("s", $user_id);
    } else {
        // Fetch courses the teacher is assigned to
        $stmt = $conn->prepare("
            SELECT 
                c.course_code, 
                c.course_name, 
                c.department, 
                s.section_name,
                t.name as teacher_name,
                t.photo as teacher_photo
            FROM teacher_courses tc
            JOIN sections s ON tc.section_name = s.section_name AND tc.course_code = s.course_code
            JOIN courses c ON s.course_code = c.course_code
            JOIN teachers t ON tc.teacher_id = t.teacher_id
            WHERE tc.teacher_id = ?
            ORDER BY c.course_name, s.section_name
        ");
        $stmt->bind_param("s", $user_id);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $courses = $result->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses - Student Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fadeInUp {
            animation: fadeInUp 0.5s ease-out forwards;
        }
        .card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-green-50 via-white to-emerald-50 flex flex-col transition-colors duration-500" id="body">

<?php include '../nav.php'; ?>

<!-- Main Content -->
<div class="flex-1 flex flex-col p-6 md:p-8">
    <div class="max-w-7xl mx-auto w-full">
        <!-- Header -->
        <div class="mb-10 text-center md:text-left">
            <h1 class="text-4xl font-bold text-gray-800 mb-2">My Courses</h1>
        </div>

        <?php if (empty($courses)): ?>
            <div class="text-center py-20 bg-white rounded-3xl shadow-xl border border-gray-100">
                <i class="fas fa-book-open text-8xl text-gray-200 mb-6"></i>
                <h2 class="text-2xl font-semibold text-gray-700 mb-3">No Courses Found</h2>
                <p class="text-gray-500 max-w-md mx-auto">
                    <?php echo $user_type === 'student' 
                        ? 'You haven’t been enrolled in any courses yet. Check back later or contact your academic advisor.' 
                        : 'You are not currently assigned to any courses. Please reach out to the department coordinator.'; ?>
                </p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
    <?php if ($user_type === 'student'): ?>
        <?php
        $grouped_courses = [];
        foreach ($courses as $course) {
            $key = $course['course_code'];
            if (!isset($grouped_courses[$key])) {
                $grouped_courses[$key] = [
                    'course_name' => $course['course_name'],
                    'department' => $course['department'],
                    'sections' => []
                ];
            }
            $grouped_courses[$key]['sections'][] = [
                'section_name' => $course['section_name'],
                'teacher_name' => $course['teacher_name'],
                'teacher_photo' => $course['teacher_photo']
            ];
        }

        foreach ($grouped_courses as $course_code => $course_data):
            $first_section = $course_data['sections'][0];
        ?>
            <a href="messenger.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($first_section['section_name']) ?>" class="block group">
                <div class="bg-white rounded-3xl p-6 shadow-lg border border-gray-100 hover:shadow-2xl transition-all duration-300 card-hover h-full flex flex-col">
                    <!-- Course Header -->
                    <div class="flex items-start justify-between mb-4">
                        <div>
                            <h3 class="text-xl font-bold text-gray-800 mb-1"><?= htmlspecialchars($course_data['course_name']) ?></h3>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                <?= htmlspecialchars($course_code) ?>
                            </span>
                        </div>
                        <i class="fas fa-arrow-right text-gray-400 opacity-0 group-hover:opacity-100 transition-opacity ml-2"></i>
                    </div>

                    <!-- Department -->
                    <p class="text-sm text-gray-600 mb-5"><?= htmlspecialchars($course_data['department']) ?></p>

                    <!-- Sections & Instructors -->
                    <div class="mb-6">
                        <h4 class="text-sm font-semibold text-gray-700 mb-3">Sections & Instructors</h4>
                        <?php foreach ($course_data['sections'] as $section): ?>
                            <div class="flex items-center space-x-3 p-3 bg-gray-50 rounded-xl mb-2">
                                <img 
                                    src="<?= $section['teacher_photo'] ? '../Image/Teacher/' . basename(htmlspecialchars($section['teacher_photo'])) : '../assets/default_profile.png' ?>"
                                    alt="<?= htmlspecialchars($section['teacher_name']) ?>"
                                    onerror="this.onerror=null; this.src='../assets/default_profile.png';"
                                    class="w-10 h-10 rounded-full object-cover border-2 border-gray-200"
                                >
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-800 truncate"><?= htmlspecialchars($section['teacher_name']) ?></p>
                                    <p class="text-xs text-gray-500"><?= htmlspecialchars($section['section_name']) ?></p>
                                </div>
                                <i class="fas fa-user-graduate text-blue-500 text-xs"></i>
                            </div>
                            
                        <?php endforeach; ?>
                    </div>

                    <p class="inline-flex items-center px-3 py-1 rounded-full text-xl  font-medium bg-green-100 text-green-800"><?= htmlspecialchars($course['section_name']) ?></p>

                    <!-- CTA Badge -->
                    <div class="mt-4 pt-4 border-t border-gray-100">
                        <span class="inline-flex items-center text-sm font-medium text-green-700">
                            <i class="fas fa-graduation-cap mr-1"></i> View Class
                        </span>
                    </div>
                </div>
            </a>
        <?php endforeach; ?>
    <?php else: ?>
        <?php foreach ($courses as $course): ?>
            <a href="messenger.php?course_code=<?= urlencode($course['course_code']) ?>&section_name=<?= urlencode($course['section_name']) ?>" class="block group">
                <div class="bg-white rounded-3xl p-6 shadow-lg border border-gray-100 hover:shadow-2xl transition-all duration-300 card-hover h-full flex flex-col">
                    <!-- Course Header -->
                    <div class="flex items-start justify-between mb-4">
                        <div>
                            <h3 class="text-xl font-bold text-gray-800 mb-1"><?= htmlspecialchars($course['course_name']) ?></h3>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                <?= htmlspecialchars($course['course_code']) ?>
                            </span>
                        </div>
                        <i class="fas fa-arrow-right text-gray-400 opacity-0 group-hover:opacity-100 transition-opacity ml-2"></i>
                    </div>

                    <!-- Department -->
                    <p class="text-sm text-gray-600 mb-5"><?= htmlspecialchars($course['department']) ?></p>

                    <!-- Your Section -->
                    <div class="mb-6">
                        <h4 class="text-sm font-semibold text-gray-700 mb-3">Your Section</h4>
                        <div class="flex items-center space-x-3 p-3 bg-gray-50 rounded-xl">
                            <img 
                                src="<?= isset($course['teacher_photo']) && !empty($course['teacher_photo']) ? '../Image/Teacher/' . basename(htmlspecialchars($course['teacher_photo'])) : '../assets/default_profile.png' ?>"
                                alt="<?= htmlspecialchars($course['teacher_name']) ?>"
                                onerror="this.onerror=null; this.src='../assets/default_profile.png';"
                                class="w-10 h-10 rounded-full object-cover border-2 border-gray-200"
                            >
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-gray-800 truncate"><?= htmlspecialchars($course['teacher_name']) ?></p>
                                <p class="text-xs text-gray-500"><?= htmlspecialchars($course['section_name']) ?></p>
                            </div>
                            <i class="fas fa-chalkboard-teacher text-green-500 text-xs"></i>
                            <p class="text-xs text-gray-500"><?= htmlspecialchars($course['section_name']) ?></p>
                        </div>
                    </div>
<p class="inline-flex items-center px-3 py-1 rounded-full text-xl font-medium bg-blue-100 text-blue-800"><?= htmlspecialchars($course['section_name']) ?></p>
                    <!-- CTA Badge -->
                    <div class="mt-4 pt-4 border-t border-gray-100">
                        <span class="inline-flex items-center text-sm font-medium text-blue-700">
                            <i class="fas fa-clipboard-list mr-1"></i> Manage Class
                        </span>
                    </div>
                </div>
            </a>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
        <?php endif; ?>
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

</body>
</html>