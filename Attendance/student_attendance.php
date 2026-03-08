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

// Get selected course and section from GET
$selected_course = $_GET['course_code'] ?? '';
$selected_section = $_GET['section_name'] ?? '';

// Initialize variables
$attendance_data = [];
$monthly_data = [];
$dates = [];
$present = $absent = $percentage = 0;
$error = ''; // ✅ Fixed: Undefined variable

// If course and section are selected
if ($selected_course && $selected_section) {
    // Validate if student is enrolled in this course and section
    $valid_enrollment = false;
    foreach ($enrollments as $course) {
        if ($course['course_code'] === $selected_course && $course['section_name'] === $selected_section) {
            $valid_enrollment = true;
            break;
        }
    }

    if (!$valid_enrollment) {
        $error = "You are not enrolled in this course or section.";
    } else {
        // Get all attendance records for this student in this course/section
        $att_sql = "
            SELECT attendance_date, status 
            FROM attendance 
            WHERE course_code = ? AND section_name = ? AND student_id = ?
            ORDER BY attendance_date
        ";
        $stmt = $conn->prepare($att_sql);
        $stmt->bind_param("sss", $selected_course, $selected_section, $student_id);
        $stmt->execute();
        $result = $stmt->get_result();

        $attendance_data = [];
        while ($row = $result->fetch_assoc()) {
            $attendance_data[$row['attendance_date']] = $row['status'];
        }
        $stmt->close();

        // Get all dates when attendance was taken (regardless of student)
        $date_sql = "
            SELECT DISTINCT attendance_date 
            FROM attendance 
            WHERE course_code = ? AND section_name = ? 
            ORDER BY attendance_date
        ";
        $stmt = $conn->prepare($date_sql);
        $stmt->bind_param("ss", $selected_course, $selected_section);
        $stmt->execute();
        $dates_result = $stmt->get_result();
        $dates = [];
        while ($row = $dates_result->fetch_assoc()) {
            $dates[] = $row['attendance_date'];
        }
        $stmt->close();

        // Calculate present/absent counts
        $present = 0;
        foreach ($dates as $date) {
            // If no record, assume 'Absent'
            if (!isset($attendance_data[$date])) {
                $attendance_data[$date] = 'Absent';
            }
            if ($attendance_data[$date] === 'Present') {
                $present++;
            }
        }
        $absent = count($dates) - $present;
        $percentage = count($dates) > 0 ? round(($present / count($dates)) * 100, 1) : 0;

        // Group by month for monthly view
        foreach ($dates as $date) {
            $month_key = (new DateTime($date))->format('Y-m');
            $month_name = (new DateTime($date))->format('F Y');

            if (!isset($monthly_data[$month_key])) {
                $monthly_data[$month_key] = [
                    'month' => $month_name,
                    'total' => 0,
                    'present' => 0
                ];
            }
            $monthly_data[$month_key]['total']++;
            if ($attendance_data[$date] === 'Present') {
                $monthly_data[$month_key]['present']++;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Attendance - Student Portal</title>

    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- Google Fonts: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Custom Styles -->
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 50%, #f0f9ff 100%);
        }

        .card-hover {
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.04);
        }

        .card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.08);
        }

        .nav-tab {
            transition: all 0.2s ease;
            border-bottom: 3px solid transparent;
        }

        .nav-tab:hover {
            border-bottom-color: #10b981;
            color: #10b981;
        }

        .status-present {
            background-color: #dcfce7;
            color: #16a34a;
            padding: 0.25rem 0.5rem;
            border-radius: 0.375rem;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .status-absent {
            background-color: #fee2e2;
            color: #dc2626;
            padding: 0.25rem 0.5rem;
            border-radius: 0.375rem;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .progress-bar {
            height: 6px;
            border-radius: 3px;
            background-color: #e5e7eb;
            overflow: hidden;
            margin-top: 0.5rem;
        }

        .progress-fill {
            height: 100%;
            border-radius: 3px;
            transition: width 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .animate-fadeIn {
            animation: fadeIn 0.5s ease-out forwards;
        }

        .sticky-header {
            position: sticky;
            top: 0;
            background-color: white;
            z-index: 10;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .attendance-cell {
            width: 3rem;
            height: 3rem;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            border-radius: 0.5rem;
            font-weight: 600;
        }

        .date-header {
            writing-mode: horizontal-tb;
            text-align: center;
            padding: 0.5rem;
            font-size: 0.75rem;
            font-weight: 600;
            color: #4b5563;
        }
    </style>
     <?php include '../nav.php'; ?>
</head>
<body class="min-h-screen flex flex-col bg-gray-50">

   
    <!-- Main Content -->
    <main class="flex-1 container mx-auto px-4 py-8 max-w-9xl">
        <!-- Page Header -->
        <div class="mb-8 animate-fadeIn">
            <h2 class="text-3xl font-bold text-gray-900 mb-2">My Attendance Records</h2>
            <p class="text-gray-600">Track your attendance across all enrolled courses</p>
        </div>

        <?php include '../Initial/student_info.php'; ?>

        <?php if (empty($enrollments)): ?>
            <!-- No enrollments -->
            <div class="bg-white rounded-xl p-8 max-w-md mx-auto text-center card-hover border border-gray-100">
                <div class="p-3 rounded-full bg-yellow-100 text-yellow-600 inline-flex items-center justify-center mb-4">
                    <i class="fas fa-book-open text-xl"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No Courses Enrolled</h3>
                <p class="text-gray-600">You are not currently enrolled in any courses.</p>
            </div>
        <?php else: ?>
            <!-- Course Selection Card -->
            <div class="bg-white rounded-xl p-6 mb-6 card-hover border border-gray-100 animate-fadeIn" style="animation-delay: 0.1s;">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Select Course</h3>
                <form method="GET" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Course</label>
                            <select name="course_code" id="course_select" 
                                    class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-colors"
                                    required>
                                <option value="">-- Choose a Course --</option>
                                <?php foreach ($enrollments as $course): ?>
                                    <option value="<?= htmlspecialchars($course['course_code']) ?>"
                                            data-section="<?= htmlspecialchars($course['section_name']) ?>"
                                            <?= ($selected_course === $course['course_code']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Section</label>
                            <div class="relative">
                                <input type="text" 
                                       readonly
                                       value="<?= htmlspecialchars($selected_section) ?: 'Select a course first' ?>" 
                                       class="w-full p-3 border border-gray-300 rounded-lg bg-gray-50 text-gray-500 cursor-not-allowed"
                                       id="section_display">
                                <input type="hidden" name="section_name" id="section_name" 
                                       value="<?= htmlspecialchars($selected_section) ?>">
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Show error if any -->
            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 rounded-xl p-4 mb-6 animate-fadeIn">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-triangle text-red-400 mt-0.5"></i>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-red-800">Error</h3>
                            <p class="text-sm text-red-700"><?= htmlspecialchars($error) ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Attendance Data Section -->
            <?php if ($selected_course && $selected_section && !$error): ?>
                <?php if (empty($dates)): ?>
                    <div class="bg-white rounded-xl p-8 text-center card-hover border border-gray-100 animate-fadeIn">
                        <i class="fas fa-calendar-times text-gray-400 text-4xl mb-4"></i>
                        <h3 class="text-lg font-medium text-gray-900 mb-2">No Attendance Records</h3>
                        <p class="text-gray-600">No attendance has been taken yet for this course.</p>
                    </div>
                <?php else: ?>
                    <div class="animate-fadeIn" style="animation-delay: 0.2s;">
                        <!-- Course Info Header -->
                        <div class="bg-white rounded-xl p-6 mb-6 card-hover border border-gray-100">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                                <div>
                                    <h3 class="text-xl font-semibold text-gray-900">
                                        <?= htmlspecialchars($selected_course) ?> - Section <?= htmlspecialchars($selected_section) ?>
                                    </h3>
                                    <p class="text-gray-600 mt-1">
                                        <?= count($dates) ?> class sessions • <?= $present ?> days present • <?= $absent ?> days absent
                                    </p>
                                </div>
                                
                                <div class="text-right">
                                    <div class="text-3xl font-bold text-gray-900"><?= $percentage ?>%</div>
                                    <div class="text-sm text-gray-600">Current Attendance Rate</div>
                                </div>
                            </div>
                        </div>

                        <!-- Summary Cards -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                            <!-- Total Classes -->
                            <div class="bg-white p-6 rounded-xl card-hover border border-gray-100">
                                <div class="flex items-center">
                                    <div class="p-3 rounded-lg bg-blue-50 text-blue-600 mr-4">
                                        <i class="fas fa-calendar-week text-lg"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-gray-600">Total Classes</p>
                                        <p class="text-2xl font-bold text-gray-900"><?= count($dates) ?></p>
                                    </div>
                                </div>
                            </div>

                            <!-- Present Days -->
                            <div class="bg-white p-6 rounded-xl card-hover border border-gray-100">
                                <div class="flex items-center">
                                    <div class="p-3 rounded-lg bg-green-50 text-green-600 mr-4">
                                        <i class="fas fa-check-circle text-lg"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-gray-600">Present</p>
                                        <p class="text-2xl font-bold text-gray-900"><?= $present ?></p>
                                    </div>
                                </div>
                            </div>

                            <!-- Absent Days -->
                            <div class="bg-white p-6 rounded-xl card-hover border border-gray-100">
                                <div class="flex items-center">
                                    <div class="p-3 rounded-lg bg-red-50 text-red-600 mr-4">
                                        <i class="fas fa-times-circle text-lg"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-gray-600">Absent</p>
                                        <p class="text-2xl font-bold text-gray-900"><?= $absent ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Progress Bar -->
                        <div class="bg-white rounded-xl p-6 mb-8 card-hover border border-gray-100">
                            <div class="flex justify-between items-center mb-2">
                                <h4 class="text-lg font-semibold text-gray-900">Attendance Progress</h4>
                                <span class="text-lg font-bold <?= $percentage >= 85 ? 'text-green-600' : ($percentage >= 75 ? 'text-orange-600' : 'text-red-600') ?>">
                                    <?= $percentage ?>%
                                </span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill 
                                    <?= $percentage >= 85 ? 'bg-green-500' : ($percentage >= 75 ? 'bg-orange-500' : 'bg-red-500') ?>" 
                                     style="width: <?= $percentage ?>%"></div>
                            </div>
                            <div class="flex justify-between text-sm text-gray-600 mt-2">
                                <span>75% Minimum Requirement</span>
                                <span>85% Recommended</span>
                            </div>
                        </div>

                        <!-- Daily Attendance Table -->
                        <div class="bg-white rounded-xl overflow-hidden border border-gray-200 card-hover mb-8">
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="py-4 px-6 text-left text-sm font-semibold text-gray-900 uppercase tracking-wider rounded-tl-lg">
                                                Date
                                            </th>
                                            <?php foreach ($dates as $date): ?>
                                                <th class="py-3 px-2 text-center text-xs font-medium text-gray-600 uppercase tracking-wider date-header"
                                                    title="<?= date('l, F j, Y', strtotime($date)) ?>">
                                                    <?= (new DateTime($date))->format('M j') ?><br>
                                                    <span class="text-xs text-gray-500"><?= (new DateTime($date))->format('D') ?></span>
                                                </th>
                                            <?php endforeach; ?>
                                            <th class="py-4 px-6 text-center text-sm font-semibold text-gray-900 uppercase tracking-wider bg-gray-100 rounded-tr-lg">
                                                Status
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        <tr class="hover:bg-gray-50">
                                            <td class="py-4 px-6 whitespace-nowrap text-sm font-medium text-gray-900">
                                                Attendance
                                            </td>
                                            <?php foreach ($dates as $date): ?>
                                                <td class="py-4 px-2 text-center">
                                                    <div class="attendance-cell 
                                                        <?= $attendance_data[$date] === 'Present' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                                        <?= $attendance_data[$date] === 'Present' ? 'P' : 'A' ?>
                                                    </div>
                                                </td>
                                            <?php endforeach; ?>
                                            <td class="py-4 px-6 text-center">
                                                <div class="space-y-2">
                                                    <div class="status-present"><?= $present ?> Present</div>
                                                    <div class="status-absent"><?= $absent ?> Absent</div>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Monthly Summary -->
                        <div class="bg-white rounded-xl p-6 mb-8 card-hover border border-gray-100">
                            <h4 class="text-lg font-semibold text-gray-900 mb-4">Monthly Attendance Summary</h4>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-600 uppercase tracking-wider rounded-tl-lg">
                                                Month
                                            </th>
                                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-600 uppercase tracking-wider">
                                                Total Classes
                                            </th>
                                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-600 uppercase tracking-wider">
                                                Present
                                            </th>
                                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-600 uppercase tracking-wider rounded-tr-lg">
                                                Percentage
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        <?php foreach ($monthly_data as $key => $data): ?>
                                            <?php $monthly_percentage = round(($data['present'] / $data['total']) * 100, 1); ?>
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                                    <?= htmlspecialchars($data['month']) ?>
                                                </td>
                                                <td class="px-6 py-4 text-center text-sm text-gray-900">
                                                    <?= $data['total'] ?>
                                                </td>
                                                <td class="px-6 py-4 text-center text-sm text-gray-900">
                                                    <?= $data['present'] ?>
                                                </td>
                                                <td class="px-6 py-4 text-center">
                                                    <div class="flex flex-col items-center">
                                                        <span class="font-semibold 
                                                            <?= $monthly_percentage >= 85 ? 'text-green-700' : ($monthly_percentage >= 75 ? 'text-orange-700' : 'text-red-700') ?>">
                                                            <?= $monthly_percentage ?>%
                                                        </span>
                                                        <div class="progress-bar w-20 mt-1">
                                                            <div class="progress-fill 
                                                                <?= $monthly_percentage >= 85 ? 'bg-green-500' : ($monthly_percentage >= 75 ? 'bg-orange-500' : 'bg-red-500') ?>" 
                                                                 style="width: <?= $monthly_percentage ?>%"></div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Attendance Warning System -->
                        <div class="bg-white rounded-xl p-6 card-hover border border-gray-100">
                            <div class="flex items-start">
                                <?php if ($percentage < 75): ?>
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-exclamation-triangle text-red-400 mt-1"></i>
                                    </div>
                                    <div class="ml-3">
                                        <h3 class="text-lg font-medium text-red-800">⚠️ Attendance Alert</h3>
                                        <div class="mt-2 text-sm text-red-700">
                                            <p>Your current attendance rate is <strong><?= $percentage ?>%</strong>, which is below the minimum requirement of 75%.</p>
                                            <p class="mt-1 font-semibold">Warning: You may be ineligible to sit for final examinations if your attendance does not improve.</p>
                                            <p class="mt-2">Please contact your instructor or academic advisor immediately to discuss your situation.</p>
                                        </div>
                                    </div>
                                <?php elseif ($percentage < 85): ?>
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-exclamation-circle text-orange-400 mt-1"></i>
                                    </div>
                                    <div class="ml-3">
                                        <h3 class="text-lg font-medium text-orange-800">⚠️ Attendance Notice</h3>
                                        <div class="mt-2 text-sm text-orange-700">
                                            <p>Your current attendance rate is <strong><?= $percentage ?>%</strong>.</p>
                                            <p class="mt-1">While you meet the minimum requirement of 75%, many programs recommend maintaining at least 85% attendance for optimal learning and safety margin.</p>
                                            <p class="mt-2">Consider improving your attendance to ensure you don't fall below requirements due to unforeseen absences.</p>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-check-circle text-green-400 mt-1"></i>
                                    </div>
                                    <div class="ml-3">
                                        <h3 class="text-lg font-medium text-green-800">✅ Excellent Attendance</h3>
                                        <div class="mt-2 text-sm text-green-700">
                                            <p>Your current attendance rate is an excellent <strong><?= $percentage ?>%</strong>.</p>
                                            <p class="mt-1">You are well above the minimum requirement of 75% and have a healthy buffer against future absences.</p>
                                            <p class="mt-2">Keep up the great work! Consistent attendance is strongly correlated with academic success.</p>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php elseif (!$selected_course && !empty($enrollments)): ?>
                <div class="bg-white rounded-xl p-8 text-center card-hover border border-gray-100 animate-fadeIn">
                    <i class="fas fa-info-circle text-gray-400 text-4xl mb-4"></i>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Select a Course</h3>
                    <p class="text-gray-600">Please select a course from the dropdown above to view your attendance details.</p>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-gray-200 py-6">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p class="text-gray-500 text-sm">
                © <?= date('Y') ?> Student Attendance System
            </p>
            <p class="text-gray-400 text-xs mt-1">Maintaining accurate attendance records for academic success</p>
        </div>
    </footer>

    <script>
        // Sync section when course changes
        document.getElementById('course_select').onchange = function () {
            const selected = this.options[this.selectedIndex];
            const sectionName = selected.getAttribute('data-section');
            
            if (sectionName) {
                document.getElementById('section_name').value = sectionName;
                document.getElementById('section_display').value = sectionName;
            }
            
            this.form.submit();
        };

        // Set section on page load if course is selected
        window.onload = function () {
            const courseSelect = document.getElementById('course_select');
            const sectionInput = document.getElementById('section_name');
            const sectionDisplay = document.getElementById('section_display');
            
            if (courseSelect.value && !sectionInput.value && courseSelect.selectedIndex > 0) {
                const selectedOption = courseSelect.options[courseSelect.selectedIndex];
                const sectionValue = selectedOption.getAttribute('data-section');
                
                if (sectionValue) {
                    sectionInput.value = sectionValue;
                    sectionDisplay.value = sectionValue;
                }
            }
        };
    </script>
</body>
</html>