<?php
session_start();
require_once '../connection.php';

// Verify student login
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    header("Location: /login.php?error=access_denied");
    exit();
}

$student_id = $_SESSION['user_id'];

// ✅ Validate course_code is provided
$course_code = $_GET['course_code'] ?? '';
if (!$course_code) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Missing course parameters']);
        exit();
    } else {
        header("Location: /Student_Wall/Student/student_dashboard.php?error=missing_course");
        exit();
    }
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

// Get all assignments with submission status, EXCLUDE attendance assignments
$assignments = [];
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
WHERE a.course_code = ? 
AND LOWER(a.assignment_type) NOT IN ('attendance', 'attendence')
ORDER BY a.due_date DESC");
$stmt->bind_param("ss", $student_id, $course_code);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    // Determine status based on due date and submission
    $due_timestamp = strtotime($row['due_date']);
    $now = time();
    
    if ($row['submitted_at']) {
        $status = 'submitted';
        $statusText = 'Submitted';
        $statusClass = 'bg-green-200 text-green-800 border-green-300';
        $statusIcon = 'fas fa-check-circle';
    } elseif ($now > $due_timestamp) {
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

    $row['status'] = $status;
    $row['statusText'] = $statusText;
    $row['statusClass'] = $statusClass;
    $row['statusIcon'] = $statusIcon;
    $row['isOverdue'] = $now > $due_timestamp;

    $assignments[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($course['course_name']) ?> - Assignments</title>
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
                <p class="text-sm text-emerald-600 mt-1">View and submit assignments</p>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="mt-6 bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp border border-green-100" style="animation-delay: 0.2s;">
            <h3 class="text-lg font-bold text-gray-800 mb-4">Quick Actions</h3>
            
            <button onclick="location.href='../class.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'" 
                    class="w-full py-3 rounded-xl font-medium bg-green-100 hover:bg-green-200 text-green-800 shadow-md transition transform hover:-translate-y-1 mb-3 border border-green-200">
                <i class="fas fa-arrow-left mr-2"></i> Back to Class
            </button>

            <button onclick="window.location.reload()"
                    class="w-full py-3 rounded-xl font-medium bg-emerald-100 hover:bg-emerald-200 text-emerald-800 shadow-md transition transform hover:-translate-y-1 border border-emerald-200">
                <i class="fas fa-sync mr-2"></i> Refresh
            </button>
        </div>

        <!-- Status Legend -->
        <div class="mt-6 bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp border border-green-100" style="animation-delay: 0.4s;">
            <h3 class="text-lg font-bold text-gray-800 mb-4">Status Legend</h3>
            <div class="space-y-3">
                <div class="flex items-center">
                    <span class="w-3 h-3 bg-green-400 rounded-full mr-3"></span>
                    <span class="text-sm text-gray-700">Submitted</span>
                </div>
                <div class="flex items-center">
                    <span class="w-3 h-3 bg-yellow-400 rounded-full mr-3"></span>
                    <span class="text-sm text-gray-700">Not Submitted</span>
                </div>
                <div class="flex items-center">
                    <span class="w-3 h-3 bg-red-400 rounded-full mr-3"></span>
                    <span class="text-sm text-gray-700">Missed</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Assignment Content -->
    <div class="w-full md:w-3/4">
        <div class="bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp border border-green-100">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-green-600">Assignments</h1>
                    <p class="text-gray-600 mt-1">Manage your assignments for <?= htmlspecialchars($course['course_name']) ?></p>
                </div>
                <span class="inline-flex items-center px-4 py-2 rounded-full text-sm font-medium bg-green-100 text-green-800 border border-green-300">
                    <i class="fas fa-book mr-2"></i> <?= count($assignments) ?> Assignments
                </span>
            </div>

            <!-- Success/Error Messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 animate-fadeInUp flex items-center">
                    <i class="fas fa-check-circle mr-2"></i> <?= htmlspecialchars($_SESSION['success']) ?>
                    <button onclick="this.parentElement.remove()" class="ml-4 text-white hover:text-gray-200">&times;</button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 animate-fadeInUp flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i> <?= htmlspecialchars($_SESSION['error']) ?>
                    <button onclick="this.parentElement.remove()" class="ml-4 text-white hover:text-gray-200">&times;</button>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <!-- Assignments Grid -->
            <?php if (empty($assignments)): ?>
                <div class="text-center py-16 bg-green-50 rounded-xl border border-green-200">
                    <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-green-100 text-green-600 mb-4">
                        <i class="fas fa-file-alt text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-medium text-gray-800 mb-2">No Assignments Found</h3>
                    <p class="text-gray-600">There are no assignments available for this course yet.</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($assignments as $ass): ?>
                        <a href="s.submission.php?course_code=<?= urlencode($course_code) ?>&assignment_id=<?= $ass['assignment_id'] ?>" 
                           class="block bg-gradient-to-r from-green-50 to-emerald-50 rounded-xl p-6 border-2 border-green-200 hover:border-green-400 hover:shadow-lg transition-all duration-300 transform hover:-translate-y-1 cursor-pointer group">
                            
                            <div class="flex justify-between items-start mb-4">
                                <div class="flex-1">
                                    <div class="flex items-center mb-2">
                                        <h2 class="text-xl font-bold text-gray-800 group-hover:text-green-700 transition-colors">
                                            <?= htmlspecialchars($ass['title']) ?>
                                        </h2>
                                        <span class="ml-3 inline-flex items-center px-2 py-1 rounded-full text-xs font-medium <?= htmlspecialchars($ass['statusClass']) ?>">
                                            <i class="<?= htmlspecialchars($ass['statusIcon']) ?> mr-1"></i>
                                            <?= htmlspecialchars($ass['statusText']) ?>
                                        </span>
                                    </div>
                                    
                                    <p class="text-gray-600 text-sm mb-1">
                                     
                                        <strong>Type:</strong> <?= htmlspecialchars($ass['assignment_type']) ?>
                                    </p>
                                    
                                    <p class="text-gray-600 text-sm mb-1">
                                       
                                        <strong>Marks:</strong> <?= $ass['max_marks'] ?>
                                    </p>
                                </div>
                                
                                <div class="text-right">
                                    <?php if ($ass['submitted_at']): ?>
                                        <p class="text-sm text-green-600 font-medium">
                                           Submitted
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            <?= date('M j, Y', strtotime($ass['submitted_at'])) ?>
                                        </p>
                                        <?php if ($ass['grade'] !== null): ?>
                                            <p class="text-sm font-bold text-green-700 mt-1">
                                                Grade: <?= $ass['grade'] ?>/<?= $ass['max_marks'] ?>
                                            </p>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-gray-600">
                                <div>
                                    <p class="mb-1">
                                       </i>
                                        <strong>Posted:</strong> <?= date('M j, Y', strtotime($ass['created_at'] ?? 'now')) ?>
                                    </p>
                                    <p>
                                      
                                        <strong>Due:</strong> 
                                        <span class="<?= $ass['isOverdue'] ? 'text-red-600 font-medium' : 'text-gray-700' ?>">
                                            <?= date('M j, Y g:i A', strtotime($ass['due_date'])) ?>
                                        </span>
                                    </p>
                                </div>
                                
                                <div class="text-right md:text-left">
                                    <?php if ($ass['instructions']): ?>
                                        
                                    <?php endif; ?>
                                    
                                    <div class="mt-2 inline-flex items-center px-3 py-1 bg-white border border-green-300 rounded-full text-green-700 text-xs font-medium">
                                        
                                    </div>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="bg-gray-800 text-white py-6 px-6 mt-auto transition-all duration-500">
    <div class="max-w-7xl mx-auto text-center">
        <p class="text-gray-400">© <?php echo date('Y'); ?> Student Wall. All rights reserved.</p>
    </div>
</footer>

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

/* Smooth hover effects */
.group:hover {
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
}

/* Custom scrollbar for the page */
::-webkit-scrollbar {
    width: 8px;
}
::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}
::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 10px;
}
::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}
</style>

<script>
// Auto-close success/error messages after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(() => {
        const alerts = document.querySelectorAll('.fixed.top-4');
        alerts.forEach(alert => alert.remove());
    }, 5000);
});

// Add click animation to assignment cards
document.addEventListener('DOMContentLoaded', function() {
    const assignmentCards = document.querySelectorAll('a[href*="s.submission.php"]');
    assignmentCards.forEach(card => {
        card.addEventListener('click', function(e) {
            // Add ripple effect
            const ripple = document.createElement('span');
            const rect = card.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.cssText = `
                position: absolute;
                border-radius: 50%;
                background: rgba(34, 197, 94, 0.3);
                transform: scale(0);
                animation: ripple 0.6s linear;
                width: ${size}px;
                height: ${size}px;
                left: ${x}px;
                top: ${y}px;
            `;
            
            card.style.position = 'relative';
            card.style.overflow = 'hidden';
            card.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
    });
});

// Add ripple animation
const style = document.createElement('style');
style.textContent = `
    @keyframes ripple {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);
</script>

</body>
</html>