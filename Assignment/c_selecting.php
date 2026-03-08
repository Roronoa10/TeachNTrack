<?php
session_start();
require_once '../connection.php';

// Admin authentication
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: ../Admin/admin_login.php");
    exit;
}

$message = '';
$semester_id = $_POST['semester_id'] ?? $_GET['semester_id'] ?? null;
$course_type = $_POST['course_type'] ?? $_GET['course_type'] ?? 'theory';
$course_type = in_array($course_type, ['theory', 'lab']) ? $course_type : 'theory';

// Fetch all semesters
$semesters = [];
$stmt = $conn->prepare("SELECT id, term, start_date, end_date FROM semesters ORDER BY start_date DESC");
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $semesters[] = $row;
}

// Validate semester
$selected_semester = null;
if ($semester_id && is_numeric($semester_id)) {
    foreach ($semesters as $s) {
        if ($s['id'] == $semester_id) {
            $selected_semester = $s;
            break;
        }
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_categories'])) {
    $semester_id = (int)$_POST['semester_id'];
    $course_type = $_POST['course_type'] === 'lab' ? 'lab' : 'theory';
    $selected_ids = $_POST['category_ids'] ?? [];
    $marks = $_POST['category_marks'] ?? [];
    $total = 0;
    $valid = true;

    foreach ($selected_ids as $id) {
        $mark = floatval($marks[$id] ?? 0);
        if ($mark <= 0) {
            $valid = false;
        }
        $total += $mark;
    }

    if (!$valid) {
        $message = "error:All assigned marks must be greater than zero.";
    } elseif (abs($total - 100.0) > 0.01) {
        $message = "error:Total must be exactly 100. Current total: " . number_format($total, 2);
    } else {
        // Delete old for (semester + type)
        $stmt = $conn->prepare("DELETE FROM course_category_selection WHERE semester_id = ? AND category_type = ?");
        $stmt->bind_param("is", $semester_id, $course_type);
        $stmt->execute();

        // Insert new
        $insert = $conn->prepare("INSERT INTO course_category_selection (semester_id, category_id, category_type, assigned_mark) VALUES (?, ?, ?, ?)");
        foreach ($selected_ids as $id) {
            $mark = floatval($marks[$id]);
            $insert->bind_param("iisd", $semester_id, $id, $course_type, $mark);
            $insert->execute();
        }
        $message = "success:Categories saved for <strong>{$selected_semester['term']} - " . ucfirst($course_type) . "</strong>!";
    }
}

// Load categories and selected data if semester is selected
$categories = [];
$selected_data = [];

if ($selected_semester) {
    // Get all categories of selected type
    $stmt = $conn->prepare("SELECT id, category_name, category_mark FROM assignment_categories WHERE category_type = ? ORDER BY category_name");
    $stmt->bind_param("s", $course_type);
    if (!$stmt->execute()) {
        die("Query failed: " . $conn->error);
    }
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }

    // Get already assigned marks for this semester & type
    $stmt = $conn->prepare("SELECT category_id, assigned_mark FROM course_category_selection WHERE semester_id = ? AND category_type = ?");
    $stmt->bind_param("is", $semester_id, $course_type);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $selected_data[$row['category_id']] = $row['assigned_mark'];
    }
}

// Split message into type and text
$message_type = '';
$message_text = '';
if ($message) {
    list($message_type, $message_text) = explode(':', $message, 2);
}
?>

<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Category Assignment - Admin Panel</title>

    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font: Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>

    <style>
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        .input-focus:focus {
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.3);
            border-color: #8B5CF6;
        }
        
        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }
        .modal-content {
            background: white;
            border-radius: 1rem;
            padding: 2rem;
            max-width: 600px;
            width: 90%;
            transform: scale(0.9);
            transition: transform 0.3s ease;
            max-height: 90vh;
            overflow-y: auto;
        }
        .modal-overlay.active .modal-content {
            transform: scale(1);
        }
        
        /* Table Styles */
        .data-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        .data-table th {
            background: #8B5CF6;
            color: white;
            font-weight: 600;
            padding: 1rem;
            text-align: left;
        }
        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }
        .data-table tr:hover {
            background: #f8fafc;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            border: none;
            font-size: 0.875rem;
            text-decoration: none;
        }
        
        .btn-primary {
            background: #8B5CF6;
            color: white;
        }
        
        .btn-primary:hover {
            background: #7C3AED;
        }
        
        .btn-danger {
            background: #b5394dff;
            color: white;
        }
        
        .btn-danger:hover {
            background: #E11D48;
        }
        
        .btn-success {
            background: #10B981;
            color: white;
        }
        
        .btn-success:hover {
            background: #059669;
        }
        
        .btn-warning {
            background: #F59E0B;
            color: white;
        }
        
        .btn-warning:hover {
            background: #D97706;
        }
        
        /* Animation */
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .animate-slideIn {
            animation: slideIn 0.3s ease-out;
        }
        
        /* Progress indicator */
        .progress-bar {
            height: 6px;
            background: #e2e8f0;
            border-radius: 3px;
            overflow: hidden;
            margin: 1rem 0;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #10B981, #059669);
            transition: width 0.3s ease;
        }
        
        /* Step indicators */
        .step-container {
            display: flex;
            align-items: center;
            margin: 2rem 0;
        }
        
        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            flex: 1;
        }
        
        .step-circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            z-index: 2;
            transition: all 0.3s;
        }
        
        .step.active .step-circle {
            background: #8B5CF6;
            color: white;
        }
        
        .step.inactive .step-circle {
            background: #e2e8f0;
            color: #64748b;
        }
        
        .step.completed .step-circle {
            background: #10B981;
            color: white;
        }
        
        .step-line {
            height: 2px;
            background: #e2e8f0;
            position: absolute;
            top: 20px;
            left: 50%;
            right: -50%;
            z-index: 1;
        }
        
        .step:last-child .step-line {
            display: none;
        }
        
        /* FIXED: Sidebar and Main Content Styles - MATCHING DASHBOARD */
        body {
            overflow-x: hidden;
        }
        
        /* Target the sidebar container from admin_sidebar.php */
        #sidebar {
            position: fixed;
            left: -16rem;
            top: 0;
            height: 100vh;
            width: 16rem;
            transition: left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 50;
            background: white;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
        }
        
        #sidebar.open {
            left: 0;
        }
        
        .main-content {
            min-height: 100vh;
            transition: margin-left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            margin-left: 0;
        }
        
        .main-content.sidebar-open {
            margin-left: 16rem;
        }
        
        /* Mobile overlay */
        .sidebar-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 40;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        .sidebar-overlay.open {
            opacity: 1;
            visibility: visible;
        }
        
        /* Desktop styles - IMPORTANT: match the admin dashboard behavior */
        @media (min-width: 1024px) {
            #sidebar {
                left: 0;
                transform: translateX(-100%) !important;
            }
            
            #sidebar.open {
                transform: translateX(0) !important;
            }
            
            .main-content {
                margin-left: 0;
                transition: margin-left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            }
            
            .main-content.sidebar-open {
                margin-left: 16rem;
            }
            
            #sidebarToggle {
                display: block !important;
            }
            
            .sidebar-overlay {
                display: none !important;
            }
        }
        
        @media (max-width: 1023px) {
            #sidebar {
                left: -16rem;
                transform: translateX(-100%);
            }
            
            #sidebar.open {
                left: 0;
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0 !important;
            }
            
            .main-content.sidebar-open {
                margin-left: 0 !important;
            }
            
            #sidebarToggle {
                display: block !important;
            }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-slate-50 to-slate-100 min-h-screen">

    <!-- Mobile Overlay -->
    <div id="sidebarOverlay" class="sidebar-overlay lg:hidden"></div>

    <!-- Sidebar - DIRECTLY include it without wrapper -->
    <?php include '../Sidebar/admin_sidebar.php'; ?>
    
    <!-- Main Content Area -->
    <div id="mainContent" class="main-content min-h-screen p-6">
        <!-- Page Header -->
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl lg:text-3xl font-bold text-slate-800">Assign Categories to Semester</h1>
                <p class="text-slate-600 mt-1">Select and assign marks for theory/lab categories</p>
            </div>
            <button id="sidebarToggle" class="lg:hidden p-3 rounded-lg bg-white shadow-md hover:bg-slate-100 transition-all">
                <i class="fas fa-bars text-slate-700 text-lg"></i>
            </button>
        </div>

        <!-- Alerts -->
        <?php if ($message_text): ?>
            <div class="mb-6 p-4 rounded-xl <?= $message_type === 'success' ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : 'bg-rose-50 border border-rose-200 text-rose-800' ?> flex items-start animate-slideIn">
                <i class="fas <?= $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle' ?> mt-0.5 mr-3 <?= $message_type === 'success' ? 'text-emerald-600' : 'text-rose-600' ?>"></i>
                <span><?= $message_text ?></span>
            </div>
        <?php endif; ?>

        <!-- Step Indicators -->
        <div class="step-container">
            <div class="step <?= !$selected_semester ? 'active' : 'completed' ?>">
                <div class="step-circle">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <span class="mt-2 text-sm font-medium text-slate-700">Select Semester</span>
            </div>
            
            <div class="step-line"></div>
            
            <div class="step <?= $selected_semester ? 'active' : 'inactive' ?>">
                <div class="step-circle">
                    <i class="fas fa-tasks"></i>
                </div>
                <span class="mt-2 text-sm font-medium text-slate-700">Assign Categories</span>
            </div>
        </div>

        <!-- Step 1: Select Semester -->
        <?php if (!$selected_semester): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8 mb-8">
            <div class="text-center mb-8">
                <div class="w-16 h-16 bg-violet-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-calendar-alt text-violet-600 text-2xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-slate-800">Select a Semester</h2>
                <p class="text-slate-600 mt-2">Choose a semester to assign categories</p>
            </div>
            
            <?php if (empty($semesters)): ?>
                <div class="text-center py-8 border-2 border-dashed border-slate-300 rounded-xl">
                    <i class="fas fa-calendar-times fa-2x text-slate-400 mb-3"></i>
                    <p class="text-lg mb-2">No semesters found</p>
                    <p class="text-slate-600 mb-4">Please add semesters first to continue</p>
                    <a href="manage_semesters.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        Manage Semesters
                    </a>
                </div>
            <?php else: ?>
                <form method="post" class="max-w-lg mx-auto">
                    <div class="mb-6">
                        <label class="block text-sm font-semibold text-slate-800 mb-2">Select Semester</label>
                        <select name="semester_id" required 
                                class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none input-focus transition">
                            <option value="">-- Choose Semester --</option>
                            <?php foreach ($semesters as $s): ?>
                                <option value="<?= $s['id'] ?>" <?= ($semester_id == $s['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($s['term']) ?> (<?= date('M d, Y', strtotime($s['start_date'])) ?> to <?= date('M d, Y', strtotime($s['end_date'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="flex gap-3">
                        <a href="../Admin/admin_dashboard.php" class="btn btn-danger flex-1">
                            <i class="fas fa-arrow-left"></i>
                            Back to Dashboard
                        </a>
                        <button type="submit" class="btn btn-primary flex-1">
                            <i class="fas fa-arrow-right"></i>
                            Continue
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
        
        <!-- Step 2: Assign Categories -->
        <?php else: ?>
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8 mb-8">
            <!-- Semester Info Header -->
            <div class="flex flex-col md:flex-row md:items-center justify-between mb-8 gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-slate-800"><?= htmlspecialchars($selected_semester['term']) ?></h2>
                    <p class="text-slate-600">
                        <i class="far fa-calendar-alt mr-1"></i>
                        <?= date('M d, Y', strtotime($selected_semester['start_date'])) ?> - <?= date('M d, Y', strtotime($selected_semester['end_date'])) ?>
                    </p>
                </div>
                <div class="flex gap-2">
                    <button onclick="openChangeSemesterModal()" class="btn btn-warning">
                        <i class="fas fa-exchange-alt"></i>
                        Change Semester
                    </button>
                    <a href="category.php" class="btn">
                        <i class="fas fa-cog"></i>
                        Manage Categories
                    </a>
                </div>
            </div>
            
            <!-- Theory/Lab Tabs -->
            <div class="mb-8 bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="flex border-b border-slate-200">
                    <a href="c_selecting.php?semester_id=<?= $semester_id ?>&course_type=theory" 
                       class="flex-1 py-4 text-center font-medium transition-all <?= $course_type === 'theory' ? 'bg-violet-600 text-white' : 'text-slate-700 hover:bg-slate-100' ?>">
                        <i class="fas fa-book mr-2"></i>
                        Theory Categories
                    </a>
                    <a href="c_selecting.php?semester_id=<?= $semester_id ?>&course_type=lab" 
                       class="flex-1 py-4 text-center font-medium transition-all <?= $course_type === 'lab' ? 'bg-violet-600 text-white' : 'text-slate-700 hover:bg-slate-100' ?>">
                        <i class="fas fa-flask mr-2"></i>
                        Lab Categories
                    </a>
                </div>
            </div>
            
            <!-- Instructions -->
            <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-xl">
                <div class="flex items-start gap-3">
                    <i class="fas fa-info-circle text-blue-600 mt-0.5"></i>
                    <div>
                        <h4 class="font-semibold text-blue-800">Assignment Rules</h4>
                        <ul class="text-blue-700 text-sm mt-1 space-y-1">
                            <li>• Select categories for <strong><?= ucfirst($course_type) ?></strong> courses</li>
                            <li>• Assign marks for each selected category</li>
                            <li>• Total must be <strong>exactly 100</strong></li>
                            <li>• All assigned marks must be greater than zero</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <!-- Categories Form -->
            <?php if (!empty($categories)): ?>
            <form method="post" id="categoryForm">
                <input type="hidden" name="semester_id" value="<?= $semester_id ?>">
                <input type="hidden" name="course_type" value="<?= $course_type ?>">
                <input type="hidden" name="save_categories" value="1">
                
                <div class="overflow-x-auto rounded-lg border border-slate-200 mb-6">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th class="w-12"></th>
                                <th>Category Name</th>
                                <th class="w-32">Default Mark</th>
                                <th class="w-40">Assign Mark</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $cat): ?>
                                <?php $saved = $selected_data[$cat['id']] ?? $cat['category_mark']; ?>
                                <tr>
                                    <td class="text-center">
                                        <input type="checkbox" 
                                               name="category_ids[]" 
                                               value="<?= $cat['id'] ?>"
                                               id="cat_<?= $cat['id'] ?>"
                                               <?= isset($selected_data[$cat['id']]) ? 'checked' : '' ?>
                                               onchange="updateTotal()"
                                               class="w-4 h-4 text-violet-600 border-slate-300 rounded focus:ring-violet-500">
                                    </td>
                                    <td>
                                        <label for="cat_<?= $cat['id'] ?>" class="cursor-pointer">
                                            <div class="flex items-center gap-2">
                                                <div class="w-8 h-8 rounded-full flex items-center justify-center <?= $course_type === 'lab' ? 'bg-blue-100 text-blue-600' : 'bg-amber-100 text-amber-600' ?>">
                                                    <i class="fas <?= $course_type === 'lab' ? 'fa-flask' : 'fa-book' ?> text-sm"></i>
                                                </div>
                                                <span class="font-medium"><?= htmlspecialchars($cat['category_name']) ?></span>
                                            </div>
                                        </label>
                                    </td>
                                    <td>
                                        <span class="px-3 py-1 bg-slate-100 text-slate-800 rounded-full text-sm font-semibold">
                                            <?= number_format($cat['category_mark'], 2) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0" max="100"
                                               name="category_marks[<?= $cat['id'] ?>]"
                                               value="<?= number_format($saved, 2) ?>"
                                               disabled
                                               onchange="updateTotal()"
                                               oninput="validateMark(this)"
                                               class="w-full px-3 py-2 border border-slate-300 rounded-lg input-focus transition mark-input">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Total and Progress -->
                <div class="bg-slate-50 rounded-xl p-6 mb-6 border border-slate-200">
                    <div class="flex justify-between items-center mb-3">
                        <div>
                            <h4 class="font-semibold text-slate-800">Total Marks</h4>
                            <p class="text-sm text-slate-600">Must be exactly 100.00</p>
                        </div>
                        <div class="text-right">
                            <div class="text-2xl font-bold <?= abs($total - 100) < 0.01 ? 'text-emerald-600' : 'text-rose-600' ?>" id="totalDisplay">
                                0.00
                            </div>
                            <div class="text-sm <?= abs($total - 100) < 0.01 ? 'text-emerald-600' : 'text-rose-600' ?>" id="totalStatus">
                                / 100.00
                            </div>
                        </div>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" id="progressFill" style="width: 0%"></div>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="flex gap-3">
                    <a href="c_selecting.php" class="btn btn-danger flex-1">
                        <i class="fas fa-arrow-left"></i>
                        Back to Semesters
                    </a>
                    <button type="submit" id="saveBtn" disabled
                            class="btn btn-success flex-1">
                        <i class="fas fa-save"></i>
                        Save <?= ucfirst($course_type) ?> Categories
                    </button>
                    <button type="button" onclick="selectAllCategories()" class="btn btn-primary">
                        <i class="fas fa-check-square"></i>
                        Select All
                    </button>
                </div>
            </form>
            <?php else: ?>
                <div class="text-center py-12 border-2 border-dashed border-slate-300 rounded-xl">
                    <i class="fas fa-inbox fa-2x <?= $course_type === 'lab' ? 'text-blue-400' : 'text-amber-400' ?> mb-3"></i>
                    <p class="text-lg font-medium text-slate-700 mb-2">No <?= $course_type ?> categories found</p>
                    <p class="text-slate-600 mb-4">Create categories first to assign them to semesters</p>
                    <a href="category.php?tab=<?= $course_type ?>" class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        Create <?= ucfirst($course_type) ?> Categories
                    </a>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Change Semester Modal -->
    <div id="changeSemesterModal" class="modal-overlay">
        <div class="modal-content">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
                    <i class="fas fa-exchange-alt text-violet-600"></i>
                    Change Semester
                </h2>
                <button onclick="closeModal('changeSemesterModal')" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <p class="text-slate-600 mb-6">
                Select a different semester to continue. Current progress will be lost.
            </p>
            
            <form method="get" action="c_selecting.php">
                <div class="mb-6">
                    <label class="block text-sm font-semibold text-slate-800 mb-2">Select Semester</label>
                    <select name="semester_id" required 
                            class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none input-focus transition">
                        <option value="">-- Choose Semester --</option>
                        <?php foreach ($semesters as $s): ?>
                            <option value="<?= $s['id'] ?>">
                                <?= htmlspecialchars($s['term']) ?> (<?= date('M d, Y', strtotime($s['start_date'])) ?> to <?= date('M d, Y', strtotime($s['end_date'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <input type="hidden" name="course_type" value="<?= $course_type ?>">
                
                <div class="flex gap-3">
                    <button type="button" onclick="closeModal('changeSemesterModal')" 
                            class="flex-1 px-6 py-3 bg-slate-500 hover:bg-slate-600 text-white font-semibold rounded-lg transition-all duration-300">
                        Cancel
                    </button>
                    <button type="submit"
                            class="flex-1 px-6 py-3 bg-violet-500 hover:bg-violet-600 text-white font-semibold rounded-lg transition-all duration-300">
                        Change Semester
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    // Sidebar toggle functionality - MATCHING ADMIN DASHBOARD
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    function toggleSidebar() {
        const isOpen = sidebar.classList.contains('open');
        
        if (isOpen) {
            // Close sidebar
            sidebar.classList.remove('open');
            mainContent.classList.remove('sidebar-open');
            if (sidebarOverlay) sidebarOverlay.classList.remove('open');
        } else {
            // Open sidebar
            sidebar.classList.add('open');
            mainContent.classList.add('sidebar-open');
            if (sidebarOverlay) sidebarOverlay.classList.add('open');
        }
    }

    // Toggle sidebar with button
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            toggleSidebar();
        });
    }

    // Close sidebar when clicking on overlay
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', function() {
            toggleSidebar();
        });
    }

    // Close sidebar when clicking on a link (mobile)
    document.addEventListener('DOMContentLoaded', function() {
        const sidebarLinks = document.querySelectorAll('#sidebar a');
        sidebarLinks.forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth < 1024) {
                    toggleSidebar();
                }
            });
        });
    });

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(e) {
        if (window.innerWidth < 1024 && 
            sidebar && 
            sidebar.classList.contains('open') &&
            !sidebar.contains(e.target) && 
            e.target !== sidebarToggle &&
            !sidebarToggle.contains(e.target)) {
            toggleSidebar();
        }
    });

    // Handle window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth >= 1024) {
            // On desktop (lg and above), remove overlay
            if (sidebarOverlay) sidebarOverlay.classList.remove('open');
        } else {
            // On mobile, ensure overlay matches sidebar state
            if (sidebar && sidebar.classList.contains('open')) {
                if (sidebarOverlay) sidebarOverlay.classList.add('open');
            }
        }
    });

    // Initialize sidebar state based on screen size
    document.addEventListener('DOMContentLoaded', function() {
        // Start with sidebar closed on all screens (matching admin dashboard)
        if (sidebar) sidebar.classList.remove('open');
        if (mainContent) mainContent.classList.remove('sidebar-open');
        if (sidebarOverlay) sidebarOverlay.classList.remove('open');
    });

    // Category Form Functions
    function updateTotal() {
        let total = 0;
        let checkedCount = 0;
        
        document.querySelectorAll('input[name="category_ids[]"]').forEach(cb => {
            if (cb.checked) {
                const input = cb.closest('tr').querySelector('.mark-input');
                input.disabled = false;
                const value = parseFloat(input.value) || 0;
                total += value;
                checkedCount++;
            } else {
                cb.closest('tr').querySelector('.mark-input').disabled = true;
            }
        });
        
        // Update display
        const totalDisplay = document.getElementById('totalDisplay');
        const totalStatus = document.getElementById('totalStatus');
        const progressFill = document.getElementById('progressFill');
        const saveBtn = document.getElementById('saveBtn');
        
        totalDisplay.textContent = total.toFixed(2);
        
        // Calculate progress percentage (max 100%)
        const percentage = Math.min(total, 100);
        progressFill.style.width = percentage + '%';
        
        // Update status message
        const diff = Math.abs(total - 100);
        if (diff < 0.01) {
            totalDisplay.className = 'text-2xl font-bold text-emerald-600';
            totalStatus.textContent = '✓ Perfect! Total is 100.00';
            totalStatus.className = 'text-sm text-emerald-600';
            saveBtn.disabled = false;
            progressFill.style.background = 'linear-gradient(90deg, #10B981, #059669)';
        } else if (total < 100) {
            totalDisplay.className = 'text-2xl font-bold text-amber-600';
            totalStatus.textContent = `Need ${(100 - total).toFixed(2)} more points`;
            totalStatus.className = 'text-sm text-amber-600';
            saveBtn.disabled = true;
            progressFill.style.background = 'linear-gradient(90deg, #F59E0B, #D97706)';
        } else {
            totalDisplay.className = 'text-2xl font-bold text-rose-600';
            totalStatus.textContent = `Remove ${(total - 100).toFixed(2)} points`;
            totalStatus.className = 'text-sm text-rose-600';
            saveBtn.disabled = true;
            progressFill.style.background = 'linear-gradient(90deg, #F43F5E, #E11D48)';
        }
        
        // Update save button text
        if (checkedCount > 0) {
            saveBtn.innerHTML = `<i class="fas fa-save"></i> Save ${checkedCount} ${document.querySelector('input[name="course_type"]').value} Categories`;
        }
    }
    
    function validateMark(input) {
        const value = parseFloat(input.value);
        if (value < 0) {
            input.value = 0;
        } else if (value > 100) {
            input.value = 100;
        }
        updateTotal();
    }
    
    function selectAllCategories() {
        const checkboxes = document.querySelectorAll('input[name="category_ids[]"]');
        const allChecked = Array.from(checkboxes).every(cb => cb.checked);
        
        checkboxes.forEach(cb => {
            cb.checked = !allChecked;
            const input = cb.closest('tr').querySelector('.mark-input');
            if (!allChecked) {
                input.disabled = false;
                if (!input.value || parseFloat(input.value) === 0) {
                    input.value = '10.00'; // Default value when selecting all
                }
            } else {
                input.disabled = true;
            }
        });
        
        updateTotal();
        
        // Show notification
        const action = allChecked ? 'unselected' : 'selected';
        showNotification(`${action} all categories`, allChecked ? 'info' : 'success');
    }
    
    function showNotification(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50 animate-slideIn ${
            type === 'success' ? 'bg-emerald-500 text-white' :
            type === 'error' ? 'bg-rose-500 text-white' :
            'bg-blue-500 text-white'
        }`;
        notification.innerHTML = `
            <div class="flex items-center gap-2">
                <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'}"></i>
                <span>${message}</span>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Remove after 3 seconds
        setTimeout(() => {
            notification.style.opacity = '0';
            notification.style.transform = 'translateX(100%)';
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }
    
    // Modal Functions
    function openChangeSemesterModal() {
        document.getElementById('changeSemesterModal').classList.add('active');
    }
    
    function closeModal(modalId) {
        document.getElementById(modalId).classList.remove('active');
    }
    
    // Close modal when clicking outside
    document.addEventListener('click', (e) => {
        if (e.target.classList.contains('modal-overlay')) {
            e.target.classList.remove('active');
        }
    });
    
    // Form validation before submission
    document.getElementById('categoryForm')?.addEventListener('submit', function(e) {
        let total = 0;
        let hasSelection = false;
        
        document.querySelectorAll('input[name="category_ids[]"]:checked').forEach(cb => {
            hasSelection = true;
            const input = cb.closest('tr').querySelector('.mark-input');
            total += parseFloat(input.value) || 0;
        });
        
        if (!hasSelection) {
            e.preventDefault();
            showNotification('Please select at least one category', 'error');
            return;
        }
        
        if (Math.abs(total - 100) > 0.01) {
            e.preventDefault();
            showNotification(`Total must be exactly 100. Current total: ${total.toFixed(2)}`, 'error');
            return;
        }
        
        // Validate individual marks
        let allValid = true;
        document.querySelectorAll('.mark-input:not([disabled])').forEach(input => {
            const value = parseFloat(input.value);
            if (value <= 0 || isNaN(value)) {
                allValid = false;
                input.classList.add('border-rose-500');
            } else {
                input.classList.remove('border-rose-500');
            }
        });
        
        if (!allValid) {
            e.preventDefault();
            showNotification('All assigned marks must be greater than zero', 'error');
        }
    });
    
    // Initialize total on page load
    document.addEventListener('DOMContentLoaded', function() {
        <?php if ($selected_semester): ?>
        updateTotal();
        <?php endif; ?>
        
        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.bg-emerald-50, .bg-rose-50');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.3s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);
    });
    
    // Auto-calculate marks when selecting
    function autoCalculateMarks() {
        const checkedBoxes = document.querySelectorAll('input[name="category_ids[]"]:checked');
        if (checkedBoxes.length === 0) return;
        
        const equalMark = (100 / checkedBoxes.length).toFixed(2);
        
        checkedBoxes.forEach(cb => {
            const input = cb.closest('tr').querySelector('.mark-input');
            input.value = equalMark;
        });
        
        updateTotal();
        showNotification(`Automatically distributed ${equalMark} marks each`, 'info');
    }
    
    // Add keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Ctrl + A to select all
        if (e.ctrlKey && e.key === 'a') {
            e.preventDefault();
            selectAllCategories();
        }
        
        // Ctrl + E to equal distribute
        if (e.ctrlKey && e.key === 'e') {
            e.preventDefault();
            autoCalculateMarks();
        }
        
        // Esc to close modals
        if (e.key === 'Escape') {
            closeModal('changeSemesterModal');
        }
    });
    </script>
</body>
</html>