<?php
session_start();
require_once '../connection.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id'])) {
    header("Location: ../Initial/login.php");
    exit();
}

if ($_SESSION['user_type'] !== 'student') {
    header("Location: ../Initial/login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$student_name = $_SESSION['name'] ?? 'Student';

// Get all courses the student is enrolled in
$courses = [];
$sql = "SELECT c.course_code, c.course_name, sc.section_name, c.course_type 
        FROM student_courses sc
        JOIN courses c ON sc.course_code = c.course_code
        WHERE sc.student_id = ?
        ORDER BY c.course_name, sc.section_name";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $courses[] = $row;
}

// Initialize variables
$course_code = $_POST['course_code'] ?? '';
$section_name = $_POST['section_name'] ?? '';
$show_progress = false;
$course_info = null;
$category_data = [];
$overall_stats = [];
$all_assignments = [];
$performance_feedback = '';
$submission_stats = ['taken' => 0, 'submitted' => 0];

// --- Get Latest Semester (for category marks) ---
$semester_id = null;
$stmt = $conn->prepare("SELECT id FROM semesters ORDER BY start_date DESC LIMIT 1");
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $semester_id = $row['id'];
} else {
    die("❌ No semester found. Please contact admin.");
}

// If a course is selected, get progress data
if (!empty($course_code)) {
    // Find the selected course
    foreach ($courses as $course) {
        if ($course['course_code'] == $course_code && $course['section_name'] == $section_name) {
            $course_info = $course;
            $course_type = (strtolower($course['course_type']) === 'lab') ? 'lab' : 'theory';
            $show_progress = true;
            break;
        }
    }

    if ($show_progress) {
        // --- Get Selected Category Marks for This Semester & Course Type ---
        $category_marks = [];
        $sql = "SELECT ac.category_name, ccs.assigned_mark
                FROM course_category_selection ccs
                JOIN assignment_categories ac ON ccs.category_id = ac.id
                WHERE ccs.semester_id = ? AND ac.category_type = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("is", $semester_id, $course_type);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $category_marks[$row['category_name']] = $row['assigned_mark'];
        }

        // Fallback if no categories selected
        if (empty($category_marks)) {
            die("❌ No category set defined for <strong>$course_type</strong> in the current semester.
                 Please contact admin to configure it.");
        }

        // --- Count Total Assignments Taken ---
        $submission_stats['taken'] = 0;
        $sql = "SELECT COUNT(*) as total_count 
                FROM assignments 
                WHERE course_code = ? AND section_name = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $course_code, $section_name);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $submission_stats['taken'] = (int)$row['total_count'];
        }

        // --- Load Assignments by Category ---
        $all_assignments = [];
        $sql = "SELECT assignment_type, title, max_marks 
                FROM assignments 
                WHERE course_code = ? AND section_name = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $course_code, $section_name);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $type = $row['assignment_type'];
            $title = $row['title'];
            $max_mark = $row['max_marks'];

            if (!isset($all_assignments[$type])) {
                $all_assignments[$type] = [];
            }
            $all_assignments[$type][$title] = $max_mark;
        }

        // --- Get Category Settings (Best of N) ---
        $category_settings = [
            'average_categories' => [],
            'best_of_values' => []
        ];

        $sql = "SELECT average_categories, best_of_values FROM category_settings 
                WHERE course_code = ? AND section_name = ? AND teacher_id IN (
                    SELECT teacher_id FROM teacher_courses WHERE course_code = ? AND section_name = ?
                )";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $course_code, $section_name, $course_code, $section_name);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            $category_settings['average_categories'] = json_decode($row['average_categories'], true) ?: [];
            $category_settings['best_of_values'] = json_decode($row['best_of_values'], true) ?: [];
        } else {
            $category_settings['best_of_values'] = array_fill_keys(array_keys($category_marks), 3);
        }

        // --- Get Student Submissions ---
        $submissions = [];
        $sql = "SELECT a.assignment_type, s.grade, s.submitted_at
                FROM student_submissions s
                JOIN assignments a ON s.assignment_id = a.assignment_id
                WHERE a.course_code = ? AND a.section_name = ? AND s.student_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $course_code, $section_name, $student_id);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            if ($row['submitted_at'] !== null) {
                $submission_stats['submitted']++;
            }

            $type = $row['assignment_type'];
            if (!isset($submissions[$type])) {
                $submissions[$type] = [];
            }
            if ($row['grade'] !== null) {
                $submissions[$type][] = $row['grade'];
            }
        }

        // --- Calculate Category Performance ---
        $total_obtained = 0;
        $total_possible = 0;

        foreach ($all_assignments as $category => $assignments) {
            $category_max = $category_marks[$category] ?? 15; // ✅ Now from c_selecting
            $category_obtained = 0;
            $marks = $submissions[$category] ?? [];

            if (empty($marks)) {
                $category_percentage = 0;
            } else {
                $should_average = in_array($category, $category_settings['average_categories']);
                $best_of = $category_settings['best_of_values'][$category] ?? 3;

                if ($should_average && count($marks) > 1) {
                    rsort($marks);
                    $selected = array_slice($marks, 0, min($best_of, count($marks)));
                } else {
                    $selected = $marks;
                }

                $raw_avg = array_sum($selected) / count($selected);
                $category_obtained = min($raw_avg, $category_max); // Cap at category max
            }

            $total_obtained += $category_obtained;
            $total_possible += $category_max;

            $category_percentage = $category_max > 0 ? ($category_obtained / $category_max) * 100 : 0;

            $category_data[$category] = [
                'obtained' => round($category_obtained, 2),
                'max' => $category_max,
                'percentage' => round($category_percentage, 2),
                'count' => count($assignments),
                'submitted_count' => count($submissions[$category] ?? []),
                'marks' => $submissions[$category] ?? []
            ];
        }

        // --- Overall Stats ---
        $overall_percentage = $total_possible > 0 ? ($total_obtained / $total_possible) * 100 : 0;

        $overall_stats = [
            'total' => round($total_obtained, 2),
            'possible' => $total_possible,
            'percentage' => round($overall_percentage, 2)
        ];

        // --- Performance Feedback ---
        if ($overall_percentage >= 80) {
            $performance_feedback = "Excellent performance! Keep up the good work.";
        } elseif ($overall_percentage >= 70) {
            $performance_feedback = "Very good result. You're doing well.";
        } elseif ($overall_percentage >= 60) {
            $performance_feedback = "Good performance, but there's room for improvement.";
        } elseif ($overall_percentage >= 50) {
            $performance_feedback = "Average performance. Need to work harder.";
        } elseif ($overall_percentage >= 40) {
            $performance_feedback = "Below average. Must focus more on studies.";
        } else {
            $performance_feedback = "Poor performance. Need significant improvement.";
        }
    }
}

// Helper Functions
function getProgressBarClass($percentage) {
    if ($percentage >= 80) return 'progress-bar-A-plus';
    if ($percentage >= 75) return 'progress-bar-A';
    if ($percentage >= 70) return 'progress-bar-A-minus';
    if ($percentage >= 65) return 'progress-bar-B-plus';
    if ($percentage >= 60) return 'progress-bar-B';
    if ($percentage >= 55) return 'progress-bar-B-minus';
    if ($percentage >= 50) return 'progress-bar-C-plus';
    if ($percentage >= 45) return 'progress-bar-C';
    if ($percentage >= 40) return 'progress-bar-D';
    return 'progress-bar-F';
}

function getPerformanceClass($percentage) {
    if ($percentage >= 80) return 'text-success';
    if ($percentage >= 70) return 'text-primary';
    if ($percentage >= 60) return 'text-info';
    if ($percentage >= 50) return 'text-warning';
    return 'text-danger';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Progress</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            200: '#bbf7d0',
                            300: '#86efac',
                            400: '#4ade80',
                            500: '#22c55e',
                            600: '#16a34a',
                            700: '#15803d',
                            800: '#166534',
                            900: '#14532d',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        .card {
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            border: 1px solid #e5e7eb;
        }
        
        .btn-primary {
            background-color: #16a34a;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            transition: all 0.2s;
            box-shadow: 0 2px 4px rgba(22, 163, 74, 0.3);
        }
        
        .btn-primary:hover {
            background-color: #15803d;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(22, 163, 74, 0.4);
        }
        
        .btn-outline {
            background-color: transparent;
            color: #4b5563;
            border: 1px solid #d1d5db;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            transition: all 0.2s;
        }
        
        .btn-outline:hover {
            background-color: #f9fafb;
        }
        
        .student-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #16a34a;
            box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.2);
        }
        
        .search-box {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 24px;
            border: 1px solid #bbf7d0;
        }
        
        .progress-bar {
            height: 25px;
            border-radius: 12px;
            overflow: hidden;
        }
        
        .progress-bar-A-plus { background-color: #4CAF50; }
        .progress-bar-A { background-color: #8BC34A; }
        .progress-bar-A-minus { background-color: #CDDC39; }
        .progress-bar-B-plus { background-color: #FFEB3B; }
        .progress-bar-B { background-color: #FFC107; }
        .progress-bar-B-minus { background-color: #FF9800; }
        .progress-bar-C-plus { background-color: #FF5722; }
        .progress-bar-C { background-color: #795548; }
        .progress-bar-D { background-color: #9E9E9E; }
        .progress-bar-F { background-color: #F44336; }
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #6b7280;
            font-style: italic;
        }
        
        .performance-feedback {
            font-size: 1.1rem;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #16a34a;
            background-color: #f0fdf4;
        }
        
        .category-details {
            background-color: #f8fafc;
            padding: 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 3px solid #16a34a;
        }
        
        .submission-stats {
            background: linear-gradient(to right, #f8fafc 0%, #f0fdf4 100%);
            padding: 16px;
            border-radius: 10px;
            margin-bottom: 24px;
            border-left: 3px solid #16a34a;
        }
        
        .stat-card {
            border-top: 4px solid #16a34a;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(22, 163, 74, 0.15);
        }
        
        .select-custom {
            background-color: white;
            border: 2px solid #16a34a;
            border-radius: 8px;
            padding: 12px 16px;
            font-size: 1rem;
            color: #374151;
            width: 100%;
            appearance: none;
            background-image: url("image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%2316a34a' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 1rem center;
            background-repeat: no-repeat;
            background-size: 1.5em 1.5em;
            padding-right: 3.5rem;
            box-shadow: 0 2px 4px rgba(22, 163, 74, 0.1);
        }
        
        .select-custom:focus {
            outline: none;
            border-color: #16a34a;
            box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.3);
        }
        
        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 20px;
        }
    </style>
    <?php include '../nav.php'; ?>
</head>
<body class="bg-gray-50">
    
    <div class="min-h-screen">
        <div class="max-w-9xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <!-- Header -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8">
                <h2 class="text-2xl font-bold text-gray-900">My Course Progress</h2>
                <a href="student_dashboard.php" class="btn-outline mt-4 md:mt-0">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
                </a>
            </div>

            <?php include '../Initial/student_info.php'; ?>

            <!-- Course Selection -->
            <div class="search-box">
                <form method="post" class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    <div class="md:col-span-9">
                        <label for="course_code" class="block text-sm font-medium text-gray-700 mb-2">Select Course</label>
                        <select class="select-custom" id="course_code" name="course_code" required>
                            <option value="">-- Select Course --</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?= htmlspecialchars($course['course_code']) ?>" 
                                    <?= ($course_code == $course['course_code'] && $section_name == $course['section_name']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($course['course_name']) ?> - Section <?= htmlspecialchars($course['section_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" name="section_name" id="section_name" value="<?= htmlspecialchars($section_name) ?>">
                    </div>
                    <div class="md:col-span-3 flex items-end">
                        <button type="submit" class="btn-primary w-full py-2.5">
                            <i class="fas fa-chart-line mr-2"></i> View Progress
                        </button>
                    </div>
                </form>
            </div>

            <?php if ($show_progress): ?>
                

                <!-- Submission Stats -->
                <div class="submission-stats">
                    <h5 class="font-semibold text-gray-800 mb-2">Submission Status</h5>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm text-gray-600">Assignments Taken</p>
                            <p class="text-xl font-bold text-gray-900"><?= $submission_stats['taken'] ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Submitted</p>
                            <p class="text-xl font-bold text-gray-900"><?= $submission_stats['submitted'] ?></p>
                        </div>
                    </div>
                </div>

                <?php if ($submission_stats['taken'] > 0): ?>
                    <!-- Performance Feedback -->
                    <?php if (!empty($performance_feedback)): ?>
                        <div class="performance-feedback">
                            <strong>Feedback:</strong> <?= $performance_feedback ?>
                        </div>
                    <?php endif; ?>

                    <!-- Overall Progress -->
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                        <div class="stat-card bg-white rounded-xl shadow-sm p-6">
                            <h5 class="text-lg font-semibold text-gray-800 mb-4">Overall Progress</h5>
                            <div class="text-4xl font-bold text-gray-900 mb-4"><?= $overall_stats['percentage'] ?>%</div>
                            <div class="progress-bar mb-4">
                                <div class="h-full <?= getProgressBarClass($overall_stats['percentage']) ?>" 
                                     style="width: <?= $overall_stats['percentage'] ?>%"></div>
                            </div>
                            <p class="text-sm text-gray-600">
                                <span class="font-medium">Total Score:</span> <?= $overall_stats['total'] ?> / <?= $overall_stats['possible'] ?><br>
                                <span class="text-xs">(Based on selected category weights)</span>
                            </p>
                        </div>

                        <div class="card bg-white rounded-xl shadow-sm p-6">
                            <h5 class="text-lg font-semibold text-gray-800 mb-4">Category Performance</h5>
                            <div class="chart-container">
                                <canvas id="categoryChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Category Breakdown -->
                    <div class="card bg-white mb-8">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-semibold text-gray-800">Category Details</h3>
                        </div>
                        <div class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                                <?php foreach ($category_data as $category => $data): ?>
                                    <div class="category-details">
                                        <h6 class="font-semibold text-gray-800 mb-3"><?= htmlspecialchars($category) ?></h6>
                                        <div class="chart-container mb-4" style="height: 200px;">
                                            <canvas id="pie<?= md5($category) ?>"></canvas>
                                        </div>
                                        <div class="space-y-2">
                                            <div class="flex justify-between">
                                                <span class="text-sm text-gray-600">Score:</span>
                                                <span class="font-medium"><?= $data['obtained'] ?> / <?= $data['max'] ?></span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span class="text-sm text-gray-600">Percentage:</span>
                                                <span class="font-medium"><?= $data['percentage'] ?>%</span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span class="text-sm text-gray-600">Given:</span>
                                                <span class="font-medium"><?= $data['count'] ?></span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span class="text-sm text-gray-600">Submitted:</span>
                                                <span class="font-medium"><?= $data['submitted_count'] ?></span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- JavaScript Charts -->
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            // Category Bar Chart
                            new Chart(document.getElementById('categoryChart').getContext('2d'), {
                                type: 'bar',
                                data: {
                                    labels: <?= json_encode(array_keys($category_data)) ?>,
                                    datasets: [{
                                        label: 'Category Percentage',
                                        data: <?= json_encode(array_column($category_data, 'percentage')) ?>,
                                        backgroundColor: 'rgba(22, 163, 74, 0.7)',
                                        borderColor: 'rgba(22, 163, 74, 1)',
                                        borderWidth: 1
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    scales: { 
                                        y: { 
                                            beginAtZero: true, 
                                            max: 100,
                                            grid: {
                                                color: 'rgba(0, 0, 0, 0.05)'
                                            },
                                            ticks: {
                                                callback: function(value) {
                                                    return value + '%';
                                                }
                                            }
                                        },
                                        x: {
                                            grid: {
                                                display: false
                                            }
                                        }
                                    },
                                    plugins: {
                                        legend: {
                                            display: false
                                        }
                                    }
                                }
                            });

                            // Category Pie Charts
                            <?php foreach ($category_data as $category => $data): ?>
                                new Chart(document.getElementById('pie<?= md5($category) ?>').getContext('2d'), {
                                    type: 'doughnut',
                                    data: {
                                        labels: ['Obtained', 'Remaining'],
                                        datasets: [{
                                            data: [<?= $data['obtained'] ?>, <?= $data['max'] - $data['obtained'] ?>],
                                            backgroundColor: ['rgba(22, 163, 74, 0.8)', 'rgba(220, 220, 220, 0.5)'],
                                            borderWidth: 0
                                        }]
                                    },
                                    options: { 
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        plugins: {
                                            legend: {
                                                position: 'bottom'
                                            }
                                        }
                                    }
                                });
                            <?php endforeach; ?>
                        });
                    </script>
                <?php else: ?>
                    <div class="card bg-white rounded-xl shadow-sm">
                        <div class="p-12 text-center no-data">
                            <i class="fas fa-clipboard-list fa-3x text-gray-400 mb-4"></i>
                            <h5 class="text-xl font-medium text-gray-700">No assignments given yet.</h5>
                        </div>
                    </div>
                <?php endif; ?>
            <?php elseif (!empty($_POST)): ?>
                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-6 rounded-lg">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-triangle text-yellow-400"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-yellow-700">Please select a valid course.</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.getElementById('course_code').addEventListener('change', function() {
            const courseCode = this.value;
            const courses = <?= json_encode($courses) ?>;
            const selected = courses.find(c => c.course_code === courseCode);
            if (selected) {
                document.getElementById('section_name').value = selected.section_name;
            }
        });
    </script>
</body>
</html>