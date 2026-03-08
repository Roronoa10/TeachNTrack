<?php
session_start();
require_once '../connection.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'teacher') {
    header("Location: ../Initial/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_code = isset($_GET['course_code']) ? trim($_GET['course_code']) : '';
$section_name = isset($_GET['section_name']) ? trim($_GET['section_name']) : '';

// Validate course and section
$valid_course = false;
$course_info = null;
$course_type = 'theory';

if (!empty($course_code) && !empty($section_name)) {
    $sql = "SELECT c.*, tc.section_name 
            FROM courses c
            JOIN teacher_courses tc ON c.course_code = tc.course_code
            WHERE c.course_code = ? AND tc.teacher_id = ? AND tc.section_name = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $course_code, $teacher_id, $section_name);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $valid_course = true;
        $course_info = $result->fetch_assoc();
        $course_type = (strtolower($course_info['course_type']) === 'lab') ? 'lab' : 'theory';
    }
}

if (!$valid_course) {
    header("Location: ../Teacher/teacher_dashboard.php?error=invalid_course");
    exit();
}

// --- Get Latest Semester (by start_date) ---
$semester_id = null;
$stmt = $conn->prepare("SELECT id FROM semesters ORDER BY start_date DESC LIMIT 1");
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $semester_id = $row['id'];
} else {
    die("❌ No semester found. Please contact admin to add a semester.");
}

// --- Get Selected Categories for This Semester & Course Type ---
$assignment_categories = [];
$category_marks = [];

$sql = "SELECT ac.category_name, ccs.assigned_mark
        FROM course_category_selection ccs
        JOIN assignment_categories ac ON ccs.category_id = ac.id
        WHERE ccs.semester_id = ? AND ac.category_type = ?
        ORDER BY ac.category_name";

$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $semester_id, $course_type);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $category = $row['category_name'];
    $assignment_categories[$category] = [];
    $category_marks[$category] = $row['assigned_mark'];
}

// Fallback if no categories selected
if (empty($assignment_categories)) {
    die("❌ No category set defined for <strong>$course_type</strong> in the current semester.
         Please go to <a href='../Assignment/c_selecting.php'>Category Selection</a> to configure it.");
}

// --- Get All Assignments in This Course ---
$sql = "SELECT title, assignment_type, max_marks 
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

    if (isset($assignment_categories[$category])) {
        $assignment_categories[$category][$title] = $max_mark;
    } else {
        // Fallback: uncategorized
        if (!isset($assignment_categories['Uncategorized'])) {
            $assignment_categories['Uncategorized'] = [];
            $category_marks['Uncategorized'] = 0;
        }
        $assignment_categories['Uncategorized'][$title] = $max_mark;
    }
}

// Calculate total max marks
$total_max_marks = array_sum($category_marks);

// --- Load Category Settings from Database ---
$category_settings = [
    'average_categories' => [],
    'best_of_values' => []
];

$sql = "SELECT average_categories, best_of_values FROM category_settings 
        WHERE course_code = ? AND section_name = ? AND teacher_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $course_code, $section_name, $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $category_settings['average_categories'] = json_decode($row['average_categories'], true) ?: [];
    $category_settings['best_of_values'] = json_decode($row['best_of_values'], true) ?: [];
} else {
    $category_settings['best_of_values'] = array_fill_keys(array_keys($assignment_categories), 3);
}

$_SESSION['category_settings'][$course_code][$section_name] = $category_settings;

// Get students in this course section
$students = [];
$sql = "SELECT s.student_id, s.name, s.photo
        FROM students s
        JOIN student_courses sc ON s.student_id = sc.student_id
        WHERE sc.course_code = ? AND sc.section_name = ?
        ORDER BY s.name ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $course_code, $section_name);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $students[$row['student_id']] = [
        'name' => $row['name'],
        'photo' => $row['photo']
    ];
}

// Get all submissions for these students
$submissions = [];
if (!empty($students)) {
    $student_ids = array_keys($students);
    $placeholders = implode(',', array_fill(0, count($student_ids), '?'));

    $sql = "SELECT s.student_id, a.title, s.grade
            FROM student_submissions s
            JOIN assignments a ON s.assignment_id = a.assignment_id
            WHERE a.course_code = ? AND a.section_name = ? AND s.student_id IN ($placeholders)";

    $stmt = $conn->prepare($sql);
    $types = str_repeat('s', count($student_ids));
    $stmt->bind_param("ss" . $types, $course_code, $section_name, ...$student_ids);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $student_id = $row['student_id'];
        $title = $row['title'];
        if (!isset($submissions[$student_id][$title])) {
            $submissions[$student_id][$title] = [];
        }
        $submissions[$student_id][$title][] = $row['grade'];
    }
}

// Calculate results for each student
$results = [];
foreach ($students as $student_id => $student_info) {
    $student_results = ['total' => 0, 'grades' => []];

    foreach ($assignment_categories as $category => $assignments) {
        $category_total = 0;
        $category_results = [];

        $should_average = in_array($category, $category_settings['average_categories']);
        $best_of = $category_settings['best_of_values'][$category] ?? 3;
        $category_max = $category_marks[$category] ?? 15;

        // Collect all marks for this category
        $all_marks = [];
        foreach ($assignments as $title => $max_mark) {
            $marks = $submissions[$student_id][$title] ?? [];
            foreach ($marks as $mark) {
                $all_marks[] = $mark;
            }
        }

        if (empty($all_marks)) {
            $category_total = 0;
        } else {
            if ($should_average && count($all_marks) > 1) {
                rsort($all_marks);
                $selected_marks = array_slice($all_marks, 0, min($best_of, count($all_marks)));
            } else {
                $selected_marks = $all_marks;
            }

            $raw_average = array_sum($selected_marks) / count($selected_marks);
            $category_total = min($raw_average, $category_max); // Cap at category max
        }

        $category_total = round($category_total, 2);


// Handle mark updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_marks'])) {
    $student_id = trim($_POST['student_id']);
    $marks = $_POST['marks'] ?? [];

    if (empty($marks)) {
        header("Location: results.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name) . "&error=no_marks");
        exit();
    }

    foreach ($marks as $assignment_title => $grade) {
        $assignment_title = trim($assignment_title);
        $grade = is_numeric($grade) ? (float)$grade : null;

        // Get assignment_id
        $sql = "SELECT assignment_id, max_marks FROM assignments WHERE course_code = ? AND section_name = ? AND title = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $course_code, $section_name, $assignment_title);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            continue; // Invalid assignment
        }

        $assignment = $result->fetch_assoc();
        $assignment_id = $assignment['assignment_id'];
        $max_marks = $assignment['max_marks'];

        // Clamp grade between 0 and max_marks
        if ($grade === null) {
            $grade = null; // Allow null if needed
        } else {
            $grade = max(0, min($grade, $max_marks)); // Enforce max
        }

        // Check if submission exists
        $check_sql = "SELECT submission_id FROM student_submissions WHERE student_id = ? AND assignment_id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("ss", $student_id, $assignment_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            // Update existing
            $update_sql = "UPDATE student_submissions SET grade = ? WHERE student_id = ? AND assignment_id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("dss", $grade, $student_id, $assignment_id);
            $update_stmt->execute();
        } else {
            // Insert new
            $insert_sql = "INSERT INTO student_submissions (student_id, assignment_id, grade) VALUES (?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("ssd", $student_id, $assignment_id, $grade);
            $insert_stmt->execute();
        }
    }

    // ✅ Success: Redirect back with success
    header("Location: results.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name) . "&success=1");
    exit();
}

        // Store per-assignment data
        foreach ($assignments as $title => $max_mark) {
            $marks = $submissions[$student_id][$title] ?? [];
            $used_marks = $should_average ? array_intersect($marks, $selected_marks) : $marks;
            $category_results[$title] = [
                'marks' => $marks,
                'best_marks' => $used_marks,
                'total' => array_sum($used_marks),
                'max' => $max_mark,
                'count' => count($marks)
            ];
        }

        $student_results['grades'][$category] = [
            'types' => $category_results,
            'total' => $category_total,
            'max' => $category_max
        ];
        $student_results['total'] += $category_total;
    }

    // Final percentage
    $percentage = $total_max_marks > 0 ? ($student_results['total'] / $total_max_marks) * 100 : 0;
    $student_results['letter_grade'] = calculateLetterGrade($percentage);
    $student_results['cgpa'] = calculateCGPA($percentage);
    $student_results['percentage'] = round($percentage, 2);

    $results[$student_id] = $student_results;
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
    <title>Results - <?php echo htmlspecialchars($course_info['course_name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- jsPDF and html2canvas for PDF generation -->
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        .student-photo { 
            width: 40px; 
            height: 40px; 
            border-radius: 50%; 
            object-fit: cover; 
            border: 2px solid #2563eb;
        }
        
        .grade-A-plus { background-color: #dcfce7; color: #166534; font-weight: 600; }
        .grade-A { background-color: #dcfce7; color: #166534; font-weight: 600; }
        .grade-A-minus { background-color: #f0fdf4; color: #15803d; }
        .grade-B-plus { background-color: #fff7ed; color: #92400e; }
        .grade-B { background-color: #fef3c7; color: #92400e; }
        .grade-B-minus { background-color: #fed7aa; color: #9a3412; }
        .grade-C-plus { background-color: #fed7d7; color: #991b1b; }
        .grade-C { background-color: #fecaca; color: #991b1b; }
        .grade-D { background-color: #f3f4f6; color: #4b5563; }
        .grade-F { background-color: #fee2e2; color: #b91c1c; }
        
        .averaged-category { background-color: #dbeafe; }
        .best-mark { font-weight: bold; color: #166534; }
        .marks-cell { min-width: 120px; }
        
        .card {
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            border: 1px solid #e5e7eb;
        }
        
        .table-header {
            background-color: #f9fafb;
            border-bottom: 2px solid #e5e7eb;
        }
        
        .table-row:nth-child(even) {
            background-color: #f9fafb;
        }
        
        .table-row:hover {
            background-color: #f0f9ff;
        }
        
        .btn-primary {
            background-color: #2563eb;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            transition: all 0.2s;
        }
        
        .btn-primary:hover {
            background-color: #1d4ed8;
            transform: translateY(-2px);
        }
        
        .btn-outline {
            background-color: transparent;
            color: #2563eb;
            border: 1px solid #2563eb;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            transition: all 0.2s;
        }
        
        .btn-outline:hover {
            background-color: #eff6ff;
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
        
        .modal-content {
            border-radius: 12px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        
        .alert {
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.3s ease;
        }
        
        .alert-success {
            background-color: #dcfce7;
            color: #166534;
            border-left: 4px solid #22c55e;
        }
        
        .alert-warning {
            background-color: #fef3c7;
            color: #92400e;
            border-left: 4px solid #f59e0b;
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
        
        /* Enhanced table styling */
        .custom-table {
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            overflow: hidden;
        }
        
        .custom-table th,
        .custom-table td {
            padding: 12px 16px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .custom-table th {
            background-color: #f9fafb;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
            color: #6b7280;
        }
        
        .custom-table tr:last-child td {
            border-bottom: none;
        }
        
        .custom-table tbody tr:hover {
            background-color: #f0f9ff;
        }
        
        /* Edit marks modal styling */
        .edit-marks-modal {
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .edit-marks-input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 0.875rem;
            transition: border-color 0.2s;
        }
        
        .edit-marks-input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.1);
        }
        
        .assignment-row {
            border-top: 1px solid #e5e7eb;
            padding: 12px 0;
        }
        
        .assignment-row:first-child {
            border-top: none;
        }
        
        .modal-header {
            border-bottom: 1px solid #e5e7eb;
            padding: 16px 24px;
        }
        
        .modal-body {
            padding: 24px;
        }
        
        .modal-footer {
            border-top: 1px solid #e5e7eb;
            padding: 16px 24px;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }
        
       
    </style>
</head>
<?php include '../nav.php'; ?>
<body class="bg-gray-50">
    <div class="min-h-screen">
        <!-- Alerts -->
        <?php if (isset($_GET['success'])): ?>
            <div id="successAlert" class="alert alert-success max-w-6xl mx-auto mt-4 px-6">
                <div class="flex items-center">
                    <i class="fas fa-check-circle mr-3 text-green-500"></i>
                    <span>Updated successfully!</span>
                </div>
                <button type="button" class="close-btn" onclick="closeAlert('successAlert')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error']) && $_GET['error'] === 'no_marks'): ?>
            <div id="errorAlert" class="alert alert-warning max-w-6xl mx-auto mt-4 px-6">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-triangle mr-3 text-yellow-500"></i>
                    <span>No marks were submitted.</span>
                </div>
                <button type="button" class="close-btn" onclick="closeAlert('errorAlert')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <!-- Header Section -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Course Results</h1>
                    <h2 class="text-xl font-semibold text-gray-800 mt-1">
                        <?php echo htmlspecialchars($course_info['course_name']); ?> 
                        <span class="text-primary-600">(<?php echo htmlspecialchars($course_code); ?>)</span>
                    </h2>
                    <p class="text-gray-600 mt-2">
                        Section: <span class="font-medium"><?php echo htmlspecialchars($section_name); ?></span> | 
                        Course Type: <span class="font-medium"><?php echo strtoupper($course_type); ?></span>
                    </p>
                </div>
                <div class="mt-4 md:mt-0 flex flex-wrap gap-3">
                    <a href="../Teacher/teacher_dashboard.php" class="btn-outline">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                    </a>
                    <a href="../Result/category_select.php?course_code=<?php echo urlencode($course_code); ?>&section_name=<?php echo urlencode($section_name); ?>" class="btn-outline">
                        <i class="fas fa-cog mr-2"></i>Category Settings
                    </a>
                    <button class="btn-primary" onclick="showMarksheet()">
                        <i class="fas fa-file-alt mr-2"></i>See Marksheet
                    </button>
                    
                    
                </div>
            </div>

            <!-- Student Summary Card -->
            <div class="card bg-white mb-8">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-800">Students Summary</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="table-header">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Photo</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student ID</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Marks</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach ($students as $student_id => $student_info): 
                                $student_result = $results[$student_id] ?? [];
                            ?>
                                <tr class="table-row hover:bg-blue-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <img src="../photo_fetch.php?id=<?= $student_id ?>&type=student" 
                                             class="student-photo" 
                                             alt="<?= htmlspecialchars($student_info['name']) ?>"
                                             onerror="this.onerror=null;this.src='../assets/default_profile.png'">
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        <?= htmlspecialchars($student_id) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                        <?= htmlspecialchars($student_info['name']) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                        <?= number_format($student_result['total'] ?? 0, 2) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <button class="btn-primary text-xs py-1.5 px-3 edit-marks-btn" 
                                                data-student-id="<?= htmlspecialchars($student_id) ?>"
                                                data-student-name="<?= htmlspecialchars($student_info['name']) ?>">
                                            Edit Marks
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Detailed Results Card -->
            <div id="detailedResults" class="card bg-white">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-800">Detailed Results</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="table-header">
                            <tr>
                                <th scope="col" rowspan="2" class="px-6 py-3 text-left text-xs font-medium text-black-500 uppercase border-2 tracking-wider">Student</th>
                                <th scope="col" rowspan="2" class="px-6 py-3 text-left text-xs font-medium text-black-500 uppercase border-2 tracking-wider">Student ID </th>
                                <?php foreach ($assignment_categories as $category => $assignments): ?>
                                    <th scope="col" colspan="<?= count($assignments) + 1 ?>" class="px-6 py-3 text-center border-2 text-xs font-medium text-black-500 uppercase tracking-wider">
                                        <div class="flex flex-col items-center">
                                            <span><?= htmlspecialchars($category) ?></span>
                                            <?php if (in_array($category, $category_settings['average_categories'])): ?>
                                                <small class="text-xs text-primary-600 mt-1">(Avg of best <?= $category_settings['best_of_values'][$category] ?? 3 ?>)</small>
                                            <?php endif; ?>
                                        </div>
                                    </th>
                                <?php endforeach; ?>
                                <th scope="col" rowspan="2" class="px-6 py-3 text-center text-xs border-2 font-medium text-black-500 uppercase tracking-wider">%</th>
                                <th scope="col" rowspan="2" class="px-6 py-3 text-center text-xs border-2 font-medium text-black-500 uppercase tracking-wider">Grade</th>
                                <th scope="col" rowspan="2" class="px-6 py-3 text-center text-xs border-2 font-medium text-black-500 uppercase tracking-wider">GPA</th>
                            </tr>
                            <tr>
                                <?php foreach ($assignment_categories as $category => $assignments): ?>
                                    <?php foreach ($assignments as $title => $max): ?>
                                        <th scope="col" class="px-6 py-3 text-center text-xs border-2 font-medium text-black-500 uppercase tracking-wider"><?= htmlspecialchars($title) ?></th>
                                    <?php endforeach; ?>
                                    <th scope="col" class="px-6 py-3 text-center text-xs border-2 font-medium text-black-500 uppercase tracking-wider">Avg</th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach ($students as $student_id => $student_info): 
                                $student_result = $results[$student_id] ?? [];
                            ?>
                                <tr class="table-row hover:bg-blue-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm border-2 font-medium text-gray-900">
                                        <?= htmlspecialchars($student_info['name']) ?> 
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm border-2 font-medium text-gray-900">
                                         <span class="text-black-800"><?= $student_id ?></span>
                                    </td>
                                    
                                    <?php foreach ($assignment_categories as $category => $assignments): 
                                        $cat_info = $student_result['grades'][$category] ?? [];
                                        $is_averaged = in_array($category, $category_settings['average_categories']);
                                    ?>
                                        <?php foreach ($assignments as $title => $max): 
                                            $type_info = $cat_info['types'][$title] ?? [];
                                            $best_marks = $type_info['best_marks'] ?? [];
                                        ?>
                                            <td class="marks-cell px-6 py-4 border-2 whitespace-nowrap text-sm text-center <?= $is_averaged ? 'averaged-category' : '' ?>">
                                                <?php if (!empty($type_info['marks'])): ?>
                                                    <?php foreach ($type_info['marks'] as $mark): ?>
                                                        <?php if (in_array($mark, $best_marks)): ?>
                                                            <span class="best-mark"><?= $mark ?></span>
                                                        <?php else: ?>
                                                            <span><?= $mark ?></span>
                                                        <?php endif; ?>
                                                        <?php if ($mark !== end($type_info['marks'])): ?>, <?php endif; ?>
                                                    <?php endforeach; ?>
                                                <?php else: ?> - <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                        <td class="px-6 py-4 whitespace-nowrap border-2 text-sm text-center <?= $is_averaged ? 'averaged-category' : '' ?>">
                                            <strong><?= number_format($cat_info['total'] ?? 0, 2) ?></strong>
                                            <?php if ($is_averaged): ?>
                                                <br><small class="text-primary-600">Avg</small>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                    <td class="px-6 py-4 whitespace-nowrap border-2 text-sm text-center">
                                        <strong><?= $student_result['percentage'] ?? 0 ?>%</strong>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap  border-2 text-center">
                                        <span class="grade-<?= str_replace('+', '-plus', $student_result['letter_grade'] ?? 'F') ?> px-3 py-1 rounded-full text-xs font-semibold">
                                            <?= $student_result['letter_grade'] ?? 'F' ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm border-2 text-center">
                                        <strong><?= number_format($student_result['cgpa'] ?? 0, 2) ?></strong>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Marksheet Modal -->
    <div id="marksheetModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center p-4 z-50">
        <div class="modal-content bg-white w-full max-w-4xl rounded-xl">
            <div class="modal-header">
                <h3 class="text-lg font-semibold text-gray-800">Marksheet - <?= htmlspecialchars($course_info['course_name']) ?></h3>
                <button class="close-btn text-gray-500 hover:text-gray-700" onclick="closeModal('marksheetModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="overflow-x-auto">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Assigned Mark</th>
                                <th>Grading Rule</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assignment_categories as $category => $assignments): ?>
                                <tr>
                                    <td class="font-medium"><?= htmlspecialchars($category) ?></td>
                                    <td><?= $category_marks[$category] ?></td>
                                    <td>
                                        <?= in_array($category, $category_settings['average_categories']) ? 
                                           'Average of best ' . ($category_settings['best_of_values'][$category] ?? 3) : 
                                           'Average of all assignments' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="bg-gray-50">
                                <td class="font-semibold">Total</td>
                                <td class="font-semibold"><?= $total_max_marks ?></td>
                                <td></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn-secondary" onclick="closeModal('marksheetModal')">Close</button>
            </div>
        </div>
    </div>

    <!-- Edit Marks Modal -->
    <div id="editMarksModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center p-4 z-50">
        <div class="modal-content bg-white w-full max-w-3xl rounded-xl">
            <div class="modal-header">
                <h3 class="text-lg font-semibold text-gray-800">Edit Marks for <span id="modalStudentName" class="text-primary-600"></span></h3>
                <button class="close-btn text-gray-500 hover:text-gray-700" onclick="closeModal('editMarksModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="post" id="editMarksForm">
                <input type="hidden" name="update_marks" value="1">
                <input type="hidden" name="student_id" id="modalStudentId">
                <div class="modal-body edit-marks-modal">
                    <div class="overflow-x-auto">
                        <table class="custom-table">
                            <thead>
                                <tr>
                                    <th>Assignment</th>
                                    <th>Max</th>
                                    <th>Mark</th>
                                </tr>
                            </thead>
                            <tbody id="marksTableBody">
                                <!-- Dynamic content will be inserted here -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeModal('editMarksModal')">Close</button>
                    <button type="submit" class="btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Pass PHP data safely to JavaScript
        const allAssignments = <?php echo json_encode($assignment_categories); ?>;
        const allSubmissions = <?php echo json_encode($submissions); ?>; // All students' submissions

        // Alert functions
        function closeAlert(alertId) {
            const alert = document.getElementById(alertId);
            if (alert) {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-20px)';
                setTimeout(() => {
                    alert.remove();
                }, 300);
            }
        }

        // Modal functions
        function showModal(modalId) {
            document.getElementById(modalId).classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
        
        function showMarksheet() {
            showModal('marksheetModal');
        }
        
        // Edit marks functionality
        document.querySelectorAll('.edit-marks-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const studentId = this.getAttribute('data-student-id');
                const studentName = this.getAttribute('data-student-name');

                document.getElementById('modalStudentId').value = studentId;
                document.getElementById('modalStudentName').textContent = studentName;

                populateMarksTable(studentId);
                showModal('editMarksModal');
            });
        });

        function populateMarksTable(studentId) {
            const tbody = document.getElementById('marksTableBody');
            tbody.innerHTML = '';

            const studentSubmissions = allSubmissions[studentId] || {};

            Object.values(allAssignments).forEach(category => {
                Object.keys(category).forEach(title => {
                    const max = category[title];
                    const marks = studentSubmissions[title] || [];
                    const current = marks.length > 0 ? marks[0] : '';

                    const tr = document.createElement('tr');
                    tr.className = 'assignment-row';
                    tr.innerHTML = `
                        <td class="font-medium">${title}</td>
                        <td>${max}</td>
                        <td>
                            <input type="number" step="0.01" min="0" max="${max}" 
                                   class="edit-marks-input" name="marks[${title}]" 
                                   value="${current}" >
                        </td>
                    `;
                    tbody.appendChild(tr);
                });
            });
        }

       
    </script>
</body>
</html>