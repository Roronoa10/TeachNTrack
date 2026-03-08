<?php
session_start();
require_once '../connection.php';

// Helper: verify teacher access
function verify_teacher_course_access_local($conn, $teacher_id, $course_code, $section_name) {
    $sql = "SELECT 1 FROM teacher_courses WHERE teacher_id = ? AND course_code = ? AND section_name = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('sss', $teacher_id, $course_code, $section_name);
    $stmt->execute();
    $res = $stmt->get_result();
    $exists = (bool)$res->fetch_assoc();
    $stmt->close();
    return $exists;
}

$teacher_id = $_SESSION['user_id'];

// Fetch teacher courses (unique list of courses)
$teacher_courses = [];
$stmt = $conn->prepare("SELECT DISTINCT tc.course_code, c.course_name, tc.section_name, c.course_type, c.semester_id
                       FROM teacher_courses tc
                       JOIN courses c ON tc.course_code = c.course_code
                       WHERE tc.teacher_id = ?
                       ORDER BY c.course_name, tc.section_name");
$stmt->bind_param('s', $teacher_id);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) $teacher_courses[] = $r;
$stmt->close();

// Build list of courses (unique codes) for course selector
$courses_unique = [];
foreach ($teacher_courses as $t) {
    if (!isset($courses_unique[$t['course_code']])) {
        $courses_unique[$t['course_code']] = $t['course_name'];
    }
}

$course_code = $_GET['course_code'] ?? '';
$section_name = $_GET['section_name'] ?? '';

$errors = [];
$stats = [
    'total_students' => 0,
    'avg_attendance' => 0,
    'class_sessions' => 0,
    'avg_marks_percentage' => 0
];
$attendance_dates = [];
$students = []; // id => name
$attendance_matrix = []; // student_id => [date => 'P'|'A'|'']
$student_att_stats = []; // student_id => ['present'=>x,'absent'=>y,'percentage'=>z]

$assignments = []; // assignment_id => [title, max_marks, type]
$category_marks = []; // category_name => assigned_mark
$category_settings = ['average_categories'=>[], 'best_of_values'=>[]];
$student_marks = []; // student_id => [category => obtained_points]
$student_total_percentage = []; // student_id => percentage
$distribution = ['0-49'=>0,'50-59'=>0,'60-69'=>0,'70-79'=>0,'80-100'=>0];
$top5 = [];
$bottom5 = [];
$chart_data = [];

// If course selected, prepare section list for the selected course
$available_sections = [];
if (!empty($course_code)) {
    $st = $conn->prepare("SELECT DISTINCT section_name FROM teacher_courses WHERE teacher_id = ? AND course_code = ? ORDER BY section_name");
    $st->bind_param('ss', $teacher_id, $course_code);
    $st->execute();
    $sr = $st->get_result();
    while ($s = $sr->fetch_assoc()) $available_sections[] = $s['section_name'];
    $st->close();
}

$load_stats = (!empty($course_code) && !empty($section_name));

if ($load_stats) {
    // verify teacher access
    if (!verify_teacher_course_access_local($conn, $teacher_id, $course_code, $section_name)) {
        $errors[] = 'You are not assigned to this course/section.';
    } else {
        // --- Attendance: get semester -> dates similar to your attendance file ---
        $stmt = $conn->prepare("SELECT semester_id FROM courses WHERE course_code = ? LIMIT 1");
        $stmt->bind_param('s', $course_code);
        $stmt->execute();
        $cres = $stmt->get_result();
        $course_row = $cres->fetch_assoc();
        $stmt->close();

        if (!$course_row || !$course_row['semester_id']) {
            $errors[] = 'Course is not assigned to a semester.';
        } else {
            $semester_id = (int)$course_row['semester_id'];

            $stmt = $conn->prepare("SELECT start_date, end_date FROM semesters WHERE id = ?");
            $stmt->bind_param('i', $semester_id);
            $stmt->execute();
            $sres = $stmt->get_result();
            $sem = $sres->fetch_assoc();
            $stmt->close();

            if (!$sem) {
                $errors[] = 'Semester not found.';
            } else {
                $start_date = new DateTime($sem['start_date']);
                $end_date = new DateTime($sem['end_date']);
                $end_date->setTime(23,59,59);

                // class days
                $stmt = $conn->prepare("SELECT class_day FROM section_schedule WHERE course_code = ? AND section_name = ?");
                $stmt->bind_param('ss', $course_code, $section_name);
                $stmt->execute();
                $dr = $stmt->get_result();
                $class_days = [];
                while ($d = $dr->fetch_assoc()) $class_days[] = $d['class_day'];
                $stmt->close();

                // restricted dates
                $stmt = $conn->prepare("SELECT restricted_date FROM restricted_dates WHERE semester_id = ?");
                $stmt->bind_param('i', $semester_id);
                $stmt->execute();
                $rr = $stmt->get_result();
                $restricted = [];
                while ($rd = $rr->fetch_assoc()) $restricted[] = $rd['restricted_date'];
                $stmt->close();

                // generate dates
                $cur = clone $start_date;
                while ($cur <= $end_date) {
                    $dn = $cur->format('l');
                    $ds = $cur->format('Y-m-d');
                    if (in_array($dn, $class_days) && !in_array($ds, $restricted)) $attendance_dates[] = $ds;
                    $cur->modify('+1 day');
                }

                // students
                $stmt = $conn->prepare("SELECT sc.student_id, s.name FROM student_courses sc JOIN students s ON sc.student_id = s.student_id WHERE sc.course_code = ? AND sc.section_name = ? ORDER BY s.name");
                $stmt->bind_param('ss', $course_code, $section_name);
                $stmt->execute();
                $sr = $stmt->get_result();
                while ($s = $sr->fetch_assoc()) {
                    $students[$s['student_id']] = $s['name'];
                }
                $stmt->close();

                // initialize attendance matrix
                foreach ($students as $id => $name) {
                    foreach ($attendance_dates as $dt) $attendance_matrix[$id][$dt] = '';
                }

                // fetch attendance for those dates
                if (!empty($attendance_dates)) {
                    $placeholders = implode(',', array_fill(0, count($attendance_dates), '?'));
                    $sql = "SELECT student_id, attendance_date, status FROM attendance WHERE course_code = ? AND section_name = ? AND attendance_date IN ($placeholders)";
                    $stmt = $conn->prepare($sql);
                    $bind_params = array_merge([$course_code, $section_name], $attendance_dates);
                    $types = str_repeat('s', count($bind_params));
                    $refs = [];
                    foreach ($bind_params as $k => $v) $refs[$k] = &$bind_params[$k];
                    array_unshift($refs, $types);
                    call_user_func_array([$stmt, 'bind_param'], $refs);
                    $stmt->execute();
                    $ar = $stmt->get_result();
                    while ($a = $ar->fetch_assoc()) {
                        $attendance_matrix[$a['student_id']][$a['attendance_date']] = ($a['status'] === 'Present') ? 'P' : 'A';
                    }
                    $stmt->close();
                }

                // compute per-student attendance stats
                foreach ($students as $id => $name) {
                    $present = 0; $absent = 0; $counted = 0;
                    foreach ($attendance_dates as $dt) {
                        $st = $attendance_matrix[$id][$dt];
                        if ($st === 'P') { $present++; $counted++; }
                        elseif ($st === 'A') { $absent++; $counted++; }
                    }
                    $perc = $counted ? round(($present / $counted) * 100, 1) : 0;
                    $student_att_stats[$id] = ['present'=>$present,'absent'=>$absent,'counted'=>$counted,'percentage'=>$perc];
                }

                // Summary attendance stats
                $total_present = array_sum(array_column($student_att_stats, 'present'));
                $total_absent = array_sum(array_column($student_att_stats, 'absent'));
                $total_sessions = $total_present + $total_absent;
                $stats['total_students'] = count($students);
                $stats['class_sessions'] = count($attendance_dates);
                $stats['avg_attendance'] = $total_sessions ? round(($total_present / $total_sessions) * 100, 1) : 0;

                // --- Marks: load assignments and submissions ---
                $stmt = $conn->prepare("SELECT assignment_id, assignment_type, title, max_marks FROM assignments WHERE course_code = ? AND section_name = ?");
                $stmt->bind_param('ss', $course_code, $section_name);
                $stmt->execute();
                $ar = $stmt->get_result();
                while ($r = $ar->fetch_assoc()) {
                    $assignments[$r['assignment_id']] = $r;
                }
                $stmt->close();

                // determine course type from teacher_courses list
                $course_type = 'theory';
                foreach ($teacher_courses as $tc) {
                    if ($tc['course_code'] === $course_code && $tc['section_name'] === $section_name) {
                        $course_type = strtolower($tc['course_type']) === 'lab' ? 'lab' : 'theory';
                        break;
                    }
                }

                // category marks for the semester and course type
                $stmt = $conn->prepare("SELECT ac.category_name, ccs.assigned_mark FROM course_category_selection ccs JOIN assignment_categories ac ON ccs.category_id = ac.id WHERE ccs.semester_id = ? AND ac.category_type = ?");
                $stmt->bind_param('is', $semester_id, $course_type);
                $stmt->execute();
                $cr = $stmt->get_result();
                while ($c = $cr->fetch_assoc()) $category_marks[$c['category_name']] = $c['assigned_mark'];
                $stmt->close();

                if (empty($category_marks)) {
                    // fallback - try to get from assignments by type
                    foreach ($assignments as $a) {
                        $category_marks[$a['assignment_type']] = $category_marks[$a['assignment_type']] ?? 15;
                    }
                }

                // load category settings (teacher-level override)
                $stmt = $conn->prepare("SELECT average_categories, best_of_values FROM category_settings WHERE course_code = ? AND section_name = ? AND teacher_id = ?");
                $stmt->bind_param('sss', $course_code, $section_name, $teacher_id);
                $stmt->execute();
                $csr = $stmt->get_result();
                if ($cs = $csr->fetch_assoc()) {
                    $category_settings['average_categories'] = json_decode($cs['average_categories'], true) ?: [];
                    $category_settings['best_of_values'] = json_decode($cs['best_of_values'], true) ?: [];
                } else {
                    foreach ($category_marks as $k => $v) $category_settings['best_of_values'][$k] = 3;
                }
                $stmt->close();

                // fetch all submissions for this course (joined with assignments)
                $stmt = $conn->prepare("SELECT s.student_id, a.assignment_id, a.assignment_type, s.grade, s.submitted_at FROM student_submissions s JOIN assignments a ON s.assignment_id = a.assignment_id WHERE a.course_code = ? AND a.section_name = ?");
                $stmt->bind_param('ss', $course_code, $section_name);
                $stmt->execute();
                $sr = $stmt->get_result();
                $sub_by_student = [];
                while ($row = $sr->fetch_assoc()) {
                    $sid = $row['student_id'];
                    $atype = $row['assignment_type'];
                    $aid = $row['assignment_id'];
                    if (!isset($sub_by_student[$sid])) $sub_by_student[$sid] = [];
                    if (!isset($sub_by_student[$sid][$atype])) $sub_by_student[$sid][$atype] = [];
                    if ($row['grade'] !== null) $sub_by_student[$sid][$atype][$aid] = (float)$row['grade'];
                }
                $stmt->close();

                // For each student compute category obtained and total percentage (scaled by category_marks)
                $total_possible = array_sum($category_marks);
                foreach ($students as $id => $name) {
                    $student_category_obtained = [];
                    $student_total_obt = 0;

                    foreach ($category_marks as $category => $cmax) {
                        // gather marks for student's assignments in this category
                        $marks = [];
                        if (isset($sub_by_student[$id][$category])) {
                            foreach ($sub_by_student[$id][$category] as $aid => $g) $marks[] = $g;
                        }

                        if (empty($marks)) {
                            $obt = 0;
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
                            $obt = min($raw_avg, $cmax);
                        }

                        $student_category_obtained[$category] = $obt;
                        $student_total_obt += $obt;
                    }

                    $perc = $total_possible ? round(($student_total_obt / $total_possible) * 100, 2) : 0;
                    $student_marks[$id] = $student_category_obtained;
                    $student_total_percentage[$id] = $perc;
                }

                // class average marks
                $avg_marks = $student_total_percentage ? round(array_sum($student_total_percentage) / count($student_total_percentage), 2) : 0;
                $stats['avg_marks_percentage'] = $avg_marks;

                // distribution bins (0-49,50-59,60-69,70-79,80-100)
                $distribution = ['0-49'=>0,'50-59'=>0,'60-69'=>0,'70-79'=>0,'80-100'=>0];
                foreach ($student_total_percentage as $sid => $p) {
                    if ($p < 50) $distribution['0-49']++;
                    elseif ($p < 60) $distribution['50-59']++;
                    elseif ($p < 70) $distribution['60-69']++;
                    elseif ($p < 80) $distribution['70-79']++;
                    else $distribution['80-100']++;
                }

                // top and bottom performers
                $sorted = $student_total_percentage;
                arsort($sorted);
                $top5 = array_slice($sorted, 0, 5, true);
                $bottom5 = array_slice($sorted, -5, 5, true);

                // prepare data for charts
                $chart_data = [
                    'attendance_dates' => $attendance_dates,
                    'student_att_stats' => $student_att_stats,
                    'student_total_percentage' => $student_total_percentage,
                    'distribution' => $distribution,
                    'category_marks' => $category_marks,
                    'category_averages' => []
                ];

                // category averages
                foreach ($category_marks as $cat => $cmax) {
                    $sum = 0; $cnt = 0;
                    foreach ($students as $id => $n) {
                        $sum += ($student_marks[$id][$cat] ?? 0);
                        $cnt++;
                    }
                    $chart_data['category_averages'][$cat] = $cnt ? round($sum / $cnt, 2) : 0;
                }

                // attendance per date totals (present counts)
                $att_per_date = [];
                foreach ($attendance_dates as $dt) {
                    $presentCount = 0; $totalCount = 0;
                    foreach ($students as $id => $n) {
                        $st = $attendance_matrix[$id][$dt] ?? '';
                        if ($st === 'P') { $presentCount++; $totalCount++; }
                        elseif ($st === 'A') { $totalCount++; }
                    }
                    $att_per_date[$dt] = $totalCount ? round(($presentCount / $totalCount) * 100, 1) : 0;
                }

                $chart_data['attendance_over_time'] = $att_per_date;

            }
        }
    }
}

// Get teacher photo for sidebar
$teacher_photo = null;
if (isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'teacher') {
    $stmt = $conn->prepare("SELECT photo FROM teachers WHERE teacher_id = ?");
    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $teacher = $result->fetch_assoc();
    $teacher_photo = $teacher['photo'] ?? null;
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Statistics - Teacher View</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Poppins', 'sans-serif'] },
                    colors: {
                        primary: '#3b82f6',
                        lightBg: '#f5f7fa',
                        softBg: '#e4edf9'
                    }
                }
            }
        }
    </script>
    <style>
        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, #3b82f6, #8b5cf6);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.5s ease;
            z-index: 10;
        }
        .feature-card:hover::before {
            transform: scaleX(1);
        }
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf9 100%);
            overflow-x: hidden;
        }
        /* Smooth sidebar slide */
        .sidebar {
            transition: transform 0.35s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        .sidebar.hidden {
            transform: translateX(-100%);
        }
        .main-content {
            transition: margin-left 0.35s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        .chart-box { height:300px; }
        .summary-box { border-radius:10px; padding:14px; box-shadow:0 4px 10px rgba(0,0,0,0.04); background:#fff; }
        .summary-number { font-size:26px; font-weight:700; }
        .course-item:hover {
            background-color: #eff6ff;
        }
        .course-item.active {
            background-color: #dbeafe;
            border-left: 4px solid #3b82f6;
        }
    </style>
     <?php include '../nav.php'; ?>
</head>
<body class="font-sans text-gray-800 min-h-screen">
  

   
    <!-- Main Content -->
    <main id="mainContent" class="main-content ml-0 pt-6 px-6 transition-all duration-300">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?php echo implode('<br>', $errors); ?>
            </div>
        <?php endif; ?>

        <?php if ($load_stats && empty($errors)): ?>
            <!-- Course Header -->
            <div class="bg-white/85 backdrop-blur-md rounded-2xl p-6 md:p-7 mb-10 shadow-lg border border-white/60">
                <div class="flex flex-col md:flex-row items-center justify-between gap-6">
                    <div>
                        <h1 class="text-2xl md:text-3xl font-semibold">
                            Course Analytics: <span class="text-blue-600"><?= htmlspecialchars($courses_unique[$course_code] ?? $course_code) ?></span>
                        </h1>
                        <p class="text-gray-500 mt-1 font-medium">Section: <?= htmlspecialchars($section_name) ?></p>
                    </div>
                    <button type="button" class="btn bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg" id="exportCsv">
                        <i class="fas fa-download mr-2"></i>Export CSV
                    </button>
                </div>
            </div>

            <!-- Stats Summary -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
                <div class="summary-box">
                    <p class="text-gray-500 mb-1">Total Students</p>
                    <div class="summary-number text-blue-600"><?= $stats['total_students'] ?></div>
                </div>
                <div class="summary-box">
                    <p class="text-gray-500 mb-1">Class Sessions</p>
                    <div class="summary-number text-blue-600"><?= $stats['class_sessions'] ?></div>
                </div>
                <div class="summary-box">
                    <p class="text-gray-500 mb-1">Avg Attendance</p>
                    <div class="summary-number text-blue-600"><?= $stats['avg_attendance'] ?>%</div>
                </div>
                <div class="summary-box">
                    <p class="text-gray-500 mb-1">Avg Marks</p>
                    <div class="summary-number text-blue-600"><?= $stats['avg_marks_percentage'] ?>%</div>
                </div>
            </div>

            <!-- Charts and Data -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-10">
                <!-- Attendance Pie Chart -->
                <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100">
                    <h6 class="text-lg font-semibold mb-4">Attendance: Present vs Absent</h6>
                    <div class="chart-box">
                        <canvas id="attPie"></canvas>
                    </div>
                </div>

                <!-- Marks Distribution -->
                <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100">
                    <h6 class="text-lg font-semibold mb-4">Marks Distribution</h6>
                    <div class="chart-box">
                        <canvas id="distBar"></canvas>
                    </div>
                </div>

                <!-- Category Averages -->
                <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100">
                    <h6 class="text-lg font-semibold mb-4">Category Averages</h6>
                    <div class="chart-box">
                        <canvas id="catBar"></canvas>
                    </div>
                </div>

                <!-- Attendance Over Time -->
                <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100">
                    <h6 class="text-lg font-semibold mb-4">Attendance Over Time</h6>
                    <div class="chart-box">
                        <canvas id="attLine"></canvas>
                    </div>
                </div>
            </div>

            <!-- Top and Bottom Performers -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-10">
                <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100">
                    <h6 class="text-lg font-semibold mb-4">Top Performers</h6>
                    <ol class="space-y-3">
                        <?php foreach ($top5 as $sid => $p): ?>
                            <li class="flex justify-between items-center">
                                <span class="text-gray-700"><?= htmlspecialchars($students[$sid] ?? $sid) ?></span>
                                <span class="font-semibold text-green-600"><?= $p ?>%</span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </div>

                <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100">
                    <h6 class="text-lg font-semibold mb-4">Bottom Performers</h6>
                    <ol class="space-y-3">
                        <?php foreach ($bottom5 as $sid => $p): ?>
                            <li class="flex justify-between items-center">
                                <span class="text-gray-700"><?= htmlspecialchars($students[$sid] ?? $sid) ?></span>
                                <span class="font-semibold text-red-600"><?= $p ?>%</span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </div>
            </div>

            <!-- Student Table -->
            <div class="bg-white rounded-xl p-6 shadow-md border border-gray-100 mb-10">
                <h6 class="text-lg font-semibold mb-4">Student Details</h6>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Attendance %</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Present</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Absent</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Marks %</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($students as $id => $name): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= htmlspecialchars($name) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($id) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= $student_att_stats[$id]['percentage'] ?? 0 ?>%</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= $student_att_stats[$id]['present'] ?? 0 ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= $student_att_stats[$id]['absent'] ?? 0 ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= $student_total_percentage[$id] ?? 0 ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php else: ?>
            <!-- Default View When No Course Selected -->
            <div class="bg-white/85 backdrop-blur-md rounded-2xl p-6 md:p-7 mb-10 shadow-lg border border-white/60 text-center py-20">
                <i class="fas fa-chart-bar text-6xl text-blue-500 mb-6"></i>
                <h2 class="text-2xl md:text-3xl font-semibold mb-4">Course Analytics Dashboard</h2>
                

               <button id="showSidebarBtn" 
        onclick="window.location.href='course_analytics_dashboard.php'"
        class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-medium">
    <i class="fas fa-bars mr-2"></i>Teaching Analytics Overview
</button>
<br><br>

               <button id="showSidebarBtn" 
        onclick="window.location.href='../Student_Progress/student_progress_teacher.php'"
        class="bg-green-400 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-medium">
    <i class="fas fa-bars mr-2"></i>Student Progress
</button>



            </div>
        <?php endif; ?>
    </main>


    <script>
        const chartData = <?= json_encode($chart_data ?? []) ?>;
        const stats = <?= json_encode($stats) ?>;


        // Course group toggle
        document.querySelectorAll('.course-group').forEach(group => {
            const toggle = group.querySelector('.flex.items-center.justify-between');
            const submenu = group.querySelector('.submenu-container');
            
            toggle.addEventListener('click', () => {
                submenu.classList.toggle('open');
                const icon = toggle.querySelector('.fa-chevron-down');
                icon.classList.toggle('rotate-180');
            });
        });

        // Charts
        document.addEventListener('DOMContentLoaded', function() {
            // Pie: present vs absent totals
            const totalPresent = Object.values(chartData.student_att_stats || {}).reduce((s,v)=>s+(v.present||0),0);
            const totalAbsent = Object.values(chartData.student_att_stats || {}).reduce((s,v)=>s+(v.absent||0),0);
            const ctx = document.getElementById('attPie');
            if (ctx) new Chart(ctx.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: ['Present','Absent'],
                    datasets: [{ 
                        data: [totalPresent, totalAbsent],
                        backgroundColor: ['#10b981', '#ef4444']
                    }]
                },
                options: { 
                    responsive: true, 
                    maintainAspectRatio: false,
                    plugins: { 
                        legend: { position: 'bottom' } 
                    } 
                }
            });

            // Distribution bar
            const dist = chartData.distribution || {};
            const labels = Object.keys(dist);
            const data = labels.map(l=>dist[l]);
            const ctx2 = document.getElementById('distBar');
            if (ctx2) new Chart(ctx2.getContext('2d'), {
                type: 'bar',
                data: { 
                    labels, 
                    datasets: [{ 
                        label: 'Students', 
                        data,
                        backgroundColor: '#3b82f6'
                    }] 
                },
                options: { 
                    responsive: true, 
                    maintainAspectRatio: false,
                    scales: { 
                        y:{ 
                            beginAtZero:true, 
                            precision:0 
                        } 
                    }, 
                    plugins: { 
                        legend: { display: false } 
                    } 
                }
            });

            // Category averages
            const cats = chartData.category_marks || {};
            const labels3 = Object.keys(cats);
            const data3 = labels3.map(l => chartData.category_averages ? (chartData.category_averages[l]||0) : 0);
            const ctx3 = document.getElementById('catBar');
            if (ctx3) new Chart(ctx3.getContext('2d'), {
                type: 'bar',
                data: { 
                    labels: labels3, 
                    datasets: [{ 
                        label: 'Average (points)', 
                        data: data3,
                        backgroundColor: '#8b5cf6'
                    }] 
                },
                options: { 
                    responsive: true, 
                    maintainAspectRatio: false,
                    scales: { 
                        y:{ 
                            beginAtZero:true 
                        } 
                    }, 
                    plugins: { 
                        legend: { display: false } 
                    } 
                }
            });

            // Attendance over time
            const att = chartData.attendance_over_time || {};
            const labels4 = Object.keys(att);
            const data4 = labels4.map(d => att[d]);
            const ctx4 = document.getElementById('attLine');
            if (ctx4) new Chart(ctx4.getContext('2d'), {
                type: 'line',
                data: { 
                    labels: labels4, 
                    datasets: [{ 
                        label: '% Present', 
                        data: data4, 
                        tension: 0.3, 
                        fill: true,
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        borderColor: '#3b82f6',
                        pointBackgroundColor: '#3b82f6'
                    }] 
                },
                options: { 
                    responsive: true, 
                    maintainAspectRatio: false,
                    scales:{ 
                        y:{ 
                            beginAtZero:true, 
                            max:100 
                        } 
                    }, 
                    plugins: { 
                        legend: { display: false } 
                    } 
                }
            });
        });

        // Export CSV button
        document.getElementById('exportCsv')?.addEventListener('click', function(){
            const headers = ['Student Name','Student ID','Present','Absent','Counted Sessions','Attendance %','Marks %'];
            const rows = [];
            for (const sid in chartData.student_att_stats) {
                rows.push([
                    (<?= json_encode($students) ?>[sid] || sid),
                    sid,
                    chartData.student_att_stats[sid].present || 0,
                    chartData.student_att_stats[sid].absent || 0,
                    chartData.student_att_stats[sid].counted || 0,
                    (chartData.student_att_stats[sid].percentage || 0) + '%',
                    (chartData.student_total_percentage && chartData.student_total_percentage[sid] ? chartData.student_total_percentage[sid] : 0) + '%'
                ]);
            }
            let csv = headers.join(',') + '\n' + rows.map(r=>r.map(v=>'"'+String(v).replace(/"/g,'""')+'"').join(',')).join('\n');
            const blob = new Blob([csv], {type: 'text/csv'});
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a'); 
            a.href = url; 
            a.download = 'course_stats_<?= htmlspecialchars($course_code) ?>_<?= htmlspecialchars($section_name) ?>.csv'; 
            a.click(); 
            URL.revokeObjectURL(url);
        });
    </script>
</body>
</html>