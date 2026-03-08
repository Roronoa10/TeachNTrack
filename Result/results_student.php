<?php
session_start();
require_once '../connection.php';

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id'])) {
    header("Location: ../Initial/login.php");
    exit();
}

if ($_SESSION['user_type'] !== 'student') {
    header("Location: ../unauthorized.php");
    exit();
}

$student_id = $_SESSION['user_id'];

// Get student info
$student_info = [];
$sql = "SELECT name, photo FROM students WHERE student_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $student_info = $result->fetch_assoc();
}

// Get all enrolled courses for this student
$enrolled_courses = [];
$sql = "SELECT c.course_code, c.course_name, sc.section_name, c.course_type 
        FROM student_courses sc
        JOIN courses c ON sc.course_code = c.course_code
        WHERE sc.student_id = ?
        ORDER BY c.course_name ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $enrolled_courses[] = $row;
}
// Get selected course (only if explicitly chosen)
$selected_course = null;
$course_code = isset($_GET['course_code']) ? $_GET['course_code'] : null;

if ($course_code) {
    foreach ($enrolled_courses as $course) {
        if ($course['course_code'] === $course_code) {
            $selected_course = $course;
            break;
        }
    }

    // If invalid course code provided, reset
    if (!$selected_course) {
        $selected_course = null;
        $course_code = null;
    }
}


// Initialize variables
$assignment_categories = [];
$category_marks = [];
$total_max_marks = 0;
$submissions = [];
$results = [];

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

// Only proceed with calculations if we have a valid course selected
if ($selected_course) {
    $section_name = $selected_course['section_name'];
    $course_type = strtolower($selected_course['course_type']) === 'lab' ? 'lab' : 'theory';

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
        $category = $row['category_name'];
        $assignment_categories[$category] = [];
        $category_marks[$category] = $row['assigned_mark'];
    }

    // --- Get All Assignments in This Course ---
    $sql = "SELECT assignment_id, title, assignment_type, max_marks 
            FROM assignments 
            WHERE course_code = ? AND section_name = ? 
            ORDER BY assignment_type, title";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $course_code, $section_name);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $category = $row['assignment_type'];
        $title = $row['title'];
        $max_mark = $row['max_marks'];
        $assignment_id = $row['assignment_id'];

        if (isset($assignment_categories[$category])) {
            $assignment_categories[$category][$title] = [
                'max_mark' => $max_mark,
                'assignment_id' => $assignment_id
            ];
        } else {
            // Fallback: uncategorized
            if (!isset($assignment_categories['Uncategorized'])) {
                $assignment_categories['Uncategorized'] = [];
                $category_marks['Uncategorized'] = 0;
            }
            $assignment_categories['Uncategorized'][$title] = [
                'max_mark' => $max_mark,
                'assignment_id' => $assignment_id
            ];
        }
    }

    // Calculate total max marks
    $total_max_marks = array_sum($category_marks);

    // Get submissions for this student
    $submissions = [];
    $sql = "SELECT a.assignment_id, a.title, s.grade
            FROM student_submissions s
            JOIN assignments a ON s.assignment_id = a.assignment_id
            WHERE a.course_code = ? AND a.section_name = ? AND s.student_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $course_code, $section_name, $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $assignment_id = $row['assignment_id'];
        if (!isset($submissions[$assignment_id])) {
            $submissions[$assignment_id] = [];
        }
        $submissions[$assignment_id] = $row['grade'];
    }

    // --- Load Category Settings from Database ---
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
        // Default: best of 3 for all categories
        $category_settings['best_of_values'] = array_fill_keys(array_keys($assignment_categories), 3);
    }

    // --- Recalculate Results Using Correct Logic ---
    $results = [
        'total' => 0,
        'grades' => []
    ];

    foreach ($assignment_categories as $category => $assignments) {
        $category_total = 0;
        $category_results = [];

        $should_average = in_array($category, $category_settings['average_categories']);
        $best_of = $category_settings['best_of_values'][$category] ?? 3;
        $category_max = $category_marks[$category] ?? 0;

        // Collect all marks for this category
        $all_marks = [];
        foreach ($assignments as $title => $assignment_data) {
            $assignment_id = $assignment_data['assignment_id'];
            $max_mark = $assignment_data['max_mark'];
            $mark = $submissions[$assignment_id] ?? null;
            
            if ($mark !== null) {
                $all_marks[] = $mark;
            }
            
            // Store per-assignment data for display
            $category_results[$title] = [
                'mark' => $mark,
                'max' => $max_mark,
                'submitted' => $mark !== null
            ];
        }

        if (empty($all_marks)) {
            $category_total = 0;
        } else {
            if ($should_average && count($all_marks) > 1) {
                // Sort descending, take best N
                rsort($all_marks);
                $selected_marks = array_slice($all_marks, 0, min($best_of, count($all_marks)));
            } else {
                // Use all marks
                $selected_marks = $all_marks;
            }

            // Compute average of selected marks
            $raw_average = array_sum($selected_marks) / count($selected_marks);

            // Cap at category max
            $category_total = min($raw_average, $category_max);
        }

        $category_total = round($category_total, 2);

        $results['grades'][$category] = [
            'assignments' => $category_results,
            'total' => $category_total,
            'max' => $category_max,
            'marks' => $all_marks,
            'selected_marks' => $selected_marks ?? [],
            'is_averaged' => $should_average,
            'best_of' => $best_of
        ];
        $results['total'] += $category_total;
    }

    // Final grade calculation
    if ($total_max_marks > 0) {
        $percentage = ($results['total'] / $total_max_marks) * 100;
        $results['letter_grade'] = calculateLetterGrade($percentage);
        $results['cgpa'] = calculateCGPA($percentage);
        $results['percentage'] = round($percentage, 2);
    } else {
        $results['letter_grade'] = 'N/A';
        $results['cgpa'] = 0.0;
        $results['percentage'] = 0;
    }
}

// Grade calculation functions
function calculateLetterGrade($percentage) {
    if ($percentage >= 80) return 'A+';
    if ($percentage >= 75) return 'A';
    if ($percentage >= 70) return 'A-';
    if ($percentage >= 65) return 'B+';
    if ($percentage >= 60) return 'B';
    if ($percentage >= 55) return 'B-';
    if ($percentage >= 50) return 'C+';
    if ($percentage >= 45) return 'C';
    if ($percentage >= 40) return 'D';
    return 'F';
}

function calculateCGPA($percentage) {
    if ($percentage >= 80) return 4.0;
    if ($percentage >= 75) return 3.75;
    if ($percentage >= 70) return 3.5;
    if ($percentage >= 65) return 3.25;
    if ($percentage >= 60) return 3.0;
    if ($percentage >= 55) return 2.75;
    if ($percentage >= 50) return 2.5;
    if ($percentage >= 45) return 2.25;
    if ($percentage >= 40) return 2.0;
    return 0.0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Results</title>
    <script src="https://cdn.tailwindcss.com"></script>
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
            color: #16a34a;
            border: 2px solid #16a34a;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            transition: all 0.2s;
        }
        
        .btn-outline:hover {
            background-color: #f0fdf4;
            box-shadow: 0 2px 4px rgba(22, 163, 74, 0.2);
        }
        
        .btn-secondary {
            background-color: #f3f4f6;
            color: #4b5563;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            transition: all 0.2s;
        }
        
        .btn-secondary:hover {
            background-color: #e5e7eb;
        }
        
        .grade-A-plus { background-color: #dcfce7; color: #166534; font-weight: 600; border-left: 4px solid #22c55e; }
        .grade-A { background-color: #dcfce7; color: #166534; font-weight: 600; border-left: 4px solid #22c55e; }
        .grade-A-minus { background-color: #f0fdf4; color: #15803d; border-left: 4px solid #4ade80; }
        .grade-B-plus { background-color: #fff7ed; color: #92400e; border-left: 4px solid #fed7aa; }
        .grade-B { background-color: #fef3c7; color: #92400e; border-left: 4px solid #fbbf24; }
        .grade-B-minus { background-color: #fed7aa; color: #9a3412; border-left: 4px solid #f97316; }
        .grade-C-plus { background-color: #fed7d7; color: #991b1b; border-left: 4px solid #f87171; }
        .grade-C { background-color: #fecaca; color: #991b1b; border-left: 4px solid #f87171; }
        .grade-D { background-color: #f3f4f6; color: #4b5563; border-left: 4px solid #9ca3af; }
        .grade-F { background-color: #fee2e2; color: #b91c1c; border-left: 4px solid #ef4444; }
        
        .category-card {
            border-left: 4px solid #16a34a;
            margin-bottom: 20px;
            background: linear-gradient(to right, #f8fafc 0%, #f0fdf4 100%);
        }
        
        .assignment-item {
            border-bottom: 1px solid #f3f4f6;
            padding: 12px 0;
        }
        
        .assignment-item:last-child {
            border-bottom: none;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #6b7280;
            background: linear-gradient(to right, #f8fafc 0%, #f0fdf4 100%);
            border-radius: 12px;
        }
        
        .marks-detail {
            font-size: 0.875rem;
            color: #166534;
            background-color: #f0fdf4;
            padding: 12px;
            border-radius: 8px;
            margin-top: 12px;
            border-left: 3px solid #16a34a;
        }
        
        .course-select {
            max-width: 400px;
            margin: 0 auto 30px;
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
        
        .modal-content {
            border-radius: 12px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            border-top: 4px solid #16a34a;
        }
        
        .close-btn {
            background: none;
            border: none;
            font-size: 18px;
            cursor: pointer;
            color: #6b7280;
        }
        
        .close-btn:hover {
            color: #1f2937;
        }
        
        .summary-card {
            border-top: 4px solid #16a34a;
            transition: transform 0.3s ease;
        }
        
        .summary-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(22, 163, 74, 0.15);
        }
        
        
        
        .course-info {
            border-left: 3px solid #16a34a;
            background-color: #f8fafc;
        }
    </style>
     <?php include '../nav.php'; ?>
</head>

<body class="bg-gray-50">
<br>
<!-- Page Header -->
        <div class="mb-8 animate-fadeIn justify-center text-center">
            <h2 class="text-3xl font-bold text-gray-900 mb-2">My Academic Progress</h2>
            <p class="text-gray-600">Track your academic progress across all enrolled courses</p>
        </div>
   
    <div class="min-h-screen">
        <div class="max-w-9xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <?php include '../Initial/student_info.php'; ?>
            
           <!-- Course Selection -->
<?php if (!empty($enrolled_courses)): ?>
    <div class="course-select justify-center ">
        <form method="get" class="mb-6">
            <select class="select-custom justify-center" name="course_code" onchange="this.form.submit()">
                <!-- Default placeholder -->
                <option value="" disabled <?= empty($course_code) ? 'selected' : '' ?>  align="center">
                      Select a course
                </option>

                <!-- Course options -->
                <?php foreach ($enrolled_courses as $course): ?>
                    <option value="<?= htmlspecialchars($course['course_code']) ?>"
                        <?= ($course['course_code'] === $course_code) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($course['course_name']) ?> 
                        (Section <?= htmlspecialchars($course['section_name']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
<?php endif; ?>


            <?php if ($selected_course): ?>
                <!-- Course Information -->
                <div class="card course-info mb-8">
                    <div class="p-6">
                        <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                            <div>
                                <h3 class="text-xl font-bold text-gray-900"><?= htmlspecialchars($selected_course['course_name']) ?></h3>
                                <div class="mt-2 flex flex-wrap gap-4 text-gray-600">
                                    <div><span class="font-medium">Course Code:</span> <?= htmlspecialchars($selected_course['course_code']) ?></div>
                                    <div><span class="font-medium">Section:</span> <?= htmlspecialchars($selected_course['section_name']) ?></div>
                                    <div><span class="font-medium">Type:</span> <?= ucfirst($selected_course['course_type']) ?></div>
                                </div>
                            </div>
                            <button class="btn-outline mt-4 md:mt-0" onclick="showMarksheetModal()">
                                <i class="fas fa-info-circle mr-2"></i> View Marksheet Details
                            </button>
                        </div>
                    </div>
                </div>

                

                <!-- Course Results Summary -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <div class="summary-card bg-white rounded-xl shadow-sm p-6 text-center">
                        <h5 class="text-gray-600 font-medium mb-2">Total Marks</h5>
                        <h2 class="text-3xl font-bold text-gray-900"><?= number_format($results['total'] ?? 0, 2) ?></h2>
                        <p class="text-gray-500 text-sm">out of <?= $total_max_marks ?></p>
                    </div>
                    <div class="summary-card bg-white rounded-xl shadow-sm p-6 text-center">
                        <h5 class="text-gray-600 font-medium mb-2">Percentage</h5>
                        <h2 class="text-3xl font-bold text-gray-900"><?= $results['percentage'] ?? 0 ?>%</h2>
                    </div>
                    <div class="summary-card bg-white rounded-xl shadow-sm p-6 text-center grade-<?= str_replace('+', '-plus', $results['letter_grade'] ?? 'F') ?>">
                        <h5 class="text-gray-600 font-medium mb-2">Letter Grade</h5>
                        <h2 class="text-3xl font-bold"><?= $results['letter_grade'] ?? 'N/A' ?></h2>
                    </div>
                    <div class="summary-card bg-white rounded-xl shadow-sm p-6 text-center">
                        <h5 class="text-gray-600 font-medium mb-2">CGPA</h5>
                        <h2 class="text-3xl font-bold text-gray-900"><?= isset($results['cgpa']) ? number_format($results['cgpa'], 2) : '0.00' ?></h2>
                    </div>
                </div>

                <!-- Course Results by Category -->
                <div class="mb-8">
                    <h4 class="text-xl font-bold text-gray-900 mb-6">Course Results</h4>

                    <?php if (!empty($assignment_categories)): ?>
                        <?php foreach ($assignment_categories as $category => $assignments): 
                            $category_info = $results['grades'][$category] ?? [];
                            $is_averaged = $category_info['is_averaged'] ?? false;
                        ?>
                            <div class="card category-card mb-6">
                                <div class="px-6 py-4 border-b border-gray-200">
                                    <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                                        <h5 class="font-bold text-gray-900">
                                            <?= htmlspecialchars($category) ?> 
                                            <span class="text-gray-600 ml-2">(<?= $category_info['total'] ?? 0 ?>/<?= $category_info['max'] ?? 0 ?>)</span>
                                        </h5>
                                        <?php if ($is_averaged): ?>
                                            <span class="mt-2 md:mt-0 text-sm bg-green-600 text-white px-3 py-1 rounded-full font-medium">
                                                Avg of best <?= $category_info['best_of'] ?? 3 ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="p-6">
                                    <?php foreach ($assignments as $title => $assignment_data): 
                                        $assignment_info = $category_info['assignments'][$title] ?? [];
                                    ?>
                                        <div class="assignment-item">
                                            <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                                                <div class="mb-2 md:mb-0">
                                                    <h6 class="font-medium text-gray-900"><?= htmlspecialchars($title) ?></h6>
                                                    <p class="text-sm text-gray-600">Max: <?= $assignment_data['max_mark'] ?></p>
                                                </div>
                                                <div class="text-right">
                                                    <?php if ($assignment_info['submitted'] ?? false): ?>
                                                        <p class="font-medium text-gray-900">Mark: <?= $assignment_info['mark'] ?></p>
                                                        <p class="text-sm text-green-600 font-medium">Submitted</p>
                                                    <?php else: ?>
                                                        <p class="text-sm text-gray-500">Not submitted</p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    
                                    <?php if ($is_averaged && !empty($category_info['marks'])): ?>
                                        <div class="marks-detail">
                                            <p class="mb-1">
                                                <span class="font-bold">All Marks:</span> <?= implode(', ', $category_info['marks']) ?>
                                            </p>
                                            <?php if (count($category_info['marks']) > $category_info['best_of']): ?>
                                                <p class="mb-1">
                                                    <span class="font-bold">Best <?= $category_info['best_of'] ?>:</span> <?= implode(', ', $category_info['selected_marks']) ?>
                                                </p>
                                            <?php endif; ?>
                                            <p class="mb-0">
                                                <span class="font-bold">Average:</span> <?= round(array_sum($category_info['selected_marks']) / count($category_info['selected_marks']), 2) ?>
                                                → Capped at: <?= $category_info['total'] ?>
                                            </p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-data">
                            <i class="fas fa-exclamation-circle fa-3x text-green-600 mb-4"></i>
                            <h4 class="text-xl font-bold text-gray-700 mb-2">No Assignment Categories Defined</h4>
                            <p class="text-gray-600">This course doesn't have any assignment categories set up yet.</p>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif (empty($enrolled_courses)): ?>
                <div class="bg-white rounded-xl shadow-sm p-12 text-center border-t-4 border-green-600">
                    <i class="fas fa-graduation-cap fa-3x text-green-600 mb-4"></i>
                    <h4 class="text-xl font-bold text-gray-700 mb-2">No Enrolled Courses</h4>
                    <p class="text-gray-600 mb-6">You are not currently enrolled in any courses.</p>
                    <a href="../Student/student_dashboard.php" class="btn-primary px-6 py-2.5">
                        <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Marksheet Modal -->
<div id="marksheetModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center p-4 z-50">
    <div class="modal-content bg-white w-full max-w-3xl rounded-xl flex flex-col max-h-[90vh]">
        <div class="px-6 py-4 flex justify-between items-center flex-shrink-0">
            <h3 class="text-lg font-semibold text-gray-800">
                Marksheet Details - <?= htmlspecialchars($selected_course['course_name'] ?? 'Course') ?>
            </h3>
            <button class="close-btn text-gray-500 hover:text-gray-700">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="p-6 overflow-y-auto flex-grow">
            <?php if ($selected_course && !empty($assignment_categories)): ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-green-50 sticky top-0">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-green-800 uppercase tracking-wider">Category</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-green-800 uppercase tracking-wider">Category Max</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-green-800 uppercase tracking-wider">Your Score</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-green-800 uppercase tracking-wider">Grading Rule</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach ($assignment_categories as $category => $assignments): 
                                $category_info = $results['grades'][$category] ?? [];
                            ?>
                                <tr class="hover:bg-green-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= htmlspecialchars($category) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700"><?= $category_info['max'] ?? 0 ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700"><?= $category_info['total'] ?? 0 ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-700">
                                        <?= ($category_info['is_averaged'] ?? false) ? 
                                           'Average of best ' . ($category_info['best_of'] ?? 3) : 
                                           'Average of all assignments' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="bg-green-100">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900">Total</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900"><?= $total_max_marks ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900"><?= number_format($results['total'] ?? 0, 2) ?></td>
                                <td></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <div class="mt-6 p-4 bg-green-600 rounded-lg">
                    <h6 class="font-bold text-white mb-2">Grading System:</h6>
                    <div class="grid grid-cols-2 gap-2 text-sm text-green-100">
                        <div>80%+ = A+ (4.0)</div>
                        <div>75-79% = A (3.75)</div>
                        <div>70-74% = A- (3.5)</div>
                        <div>65-69% = B+ (3.25)</div>
                        <div>60-64% = B (3.0)</div>
                        <div>55-59% = B- (2.75)</div>
                        <div>50-54% = C+ (2.5)</div>
                        <div>45-49% = C (2.25)</div>
                        <div>40-44% = D (2.0)</div>
                        <div>Below 40% = F (0.0)</div>
                    </div>
                </div>
            <?php else: ?>
                <div class="text-center py-8">
                    <i class="fas fa-exclamation-triangle text-yellow-500 text-xl mr-2"></i>
                    <span class="text-gray-600">No assignment categories defined for this course</span>
                </div>
            <?php endif; ?>
        </div>
        <div class="px-6 py-4 bg-gray-50 rounded-b-xl flex justify-end flex-shrink-0">
            <button class="btn-secondary px-6 py-2.5" onclick="closeModal('marksheetModal')">Close</button>
        </div>
    </div>
</div>

    <script>
        // Modal functions
        function showModal(modalId) {
            document.getElementById(modalId).classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
        
        function showMarksheetModal() {
            showModal('marksheetModal');
        }
        
        // Close modals when clicking the close button or outside
        document.querySelectorAll('.close-btn').forEach(button => {
            button.addEventListener('click', function() {
                const modal = this.closest('.fixed');
                if (modal) {
                    closeModal(modal.id);
                }
            });
        });
        
        // Close modal when clicking outside
        document.querySelectorAll('.fixed').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    closeModal(this.id);
                }
            });
        });
    </script>
</body>
</html>