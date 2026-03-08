<?php
session_start();
require_once '../connection.php';

// Admin authentication
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: ../Admin/admin_login.php");
    exit;
}

// Database connection
try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=studentwall;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$message = '';

// Handle Add Semester
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_semester'])) {
    $term = trim($_POST['term']);
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];

    if ($term && $start_date && $end_date) {
        if ($start_date > $end_date) {
            $message = "Start date cannot be after end date.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO semesters (term, start_date, end_date) VALUES (?, ?, ?)");
                $stmt->execute([$term, $start_date, $end_date]);
                $message = "Semester added successfully.";
            } catch (Exception $e) {
                $message = "Error: " . $e->getMessage();
            }
        }
    } else {
        $message = "All fields are required.";
    }
}

// Handle Delete Semester
if (isset($_GET['delete_semester'])) {
    $id = (int)$_GET['delete_semester'];
    try {
        $stmt = $pdo->prepare("DELETE FROM semesters WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Semester deleted.";
    } catch (Exception $e) {
        $message = "Error deleting semester.";
    }
}

// Handle Update Semester
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_semester'])) {
    $id = (int)$_POST['semester_id'];
    $term = trim($_POST['term']);
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];

    if ($term && $start_date && $end_date) {
        if ($start_date > $end_date) {
            $message = "Start date cannot be after end date.";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE semesters SET term = ?, start_date = ?, end_date = ? WHERE id = ?");
                $stmt->execute([$term, $start_date, $end_date, $id]);
                $message = "Semester updated.";
            } catch (Exception $e) {
                $message = "Error: " . $e->getMessage();
            }
        }
    } else {
        $message = "All fields are required.";
    }
}

// Handle Restrict Date Range
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restrict_date_range'])) {
    $semester_id = (int)$_POST['semester_id'];
    $start = $_POST['restrict_start'];
    $end = $_POST['restrict_end'];

    if ($semester_id <= 0) {
        $message = "Invalid semester.";
    } elseif (!$start || !$end) {
        $message = "Both start and end dates are required.";
    } elseif ($start > $end) {
        $message = "Start date cannot be after end date.";
    } else {
        try {
            $start_dt = new DateTime($start);
            $end_dt = new DateTime($end);
            $end_dt->modify('+1 day'); // Include end date
            $interval = new DateInterval('P1D');
            $period = new DatePeriod($start_dt, $interval, $end_dt);

            $restricted_count = 0;
            foreach ($period as $date) {
                $formatted_date = $date->format('Y-m-d');
                $stmt = $pdo->prepare("INSERT IGNORE INTO restricted_dates (semester_id, restricted_date) VALUES (?, ?)");
                $stmt->execute([$semester_id, $formatted_date]);
                if ($stmt->rowCount() > 0) {
                    $restricted_count++;
                }
            }

            $message = "Successfully restricted $restricted_count day(s) from $start to $end.";
        } catch (Exception $e) {
            $message = "Error processing date range: " . $e->getMessage();
        }
    }
}

// Handle Remove Restricted Date
if (isset($_GET['remove_restriction'])) {
    $rid = (int)$_GET['remove_restriction'];
    try {
        $stmt = $pdo->prepare("DELETE FROM restricted_dates WHERE id = ?");
        $stmt->execute([$rid]);
        $message = "Restricted date removed.";
    } catch (Exception $e) {
        $message = "Error removing restriction.";
    }
}

// Fetch all semesters
$stmt = $pdo->query("SELECT * FROM semesters ORDER BY start_date DESC");
$semesters = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Manage Semesters - Admin Panel</title>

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
                <h1 class="text-2xl lg:text-3xl font-bold text-slate-800">Manage Semesters</h1>
                <p class="text-slate-600 mt-1">Create and manage academic semesters and restricted dates</p>
            </div>
            <button id="sidebarToggle" class="lg:hidden p-3 rounded-lg bg-white shadow-md hover:bg-slate-100 transition-all">
                <i class="fas fa-bars text-slate-700 text-lg"></i>
            </button>
        </div>

        <!-- Alert Message -->
        <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 animate-slideIn">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Add New Semester Card -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                    <h2 class="text-xl font-bold text-slate-800 mb-4 flex items-center gap-2">
                        <i class="fas fa-plus-circle text-emerald-600"></i>
                        Add New Semester
                    </h2>
                    
                    <form method="POST" class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-800 mb-2">Term</label>
                            <select name="term" required 
                                    class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none input-focus transition">
                                <option value="">Select Term</option>
                                <option value="Spring">Spring</option>
                                <option value="Summer">Summer</option>
                                <option value="Fall">Fall</option>
                            </select>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-slate-800 mb-2">Start Date</label>
                                <input type="date" name="start_date" required 
                                       class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none input-focus transition">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-semibold text-slate-800 mb-2">End Date</label>
                                <input type="date" name="end_date" required 
                                       class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none input-focus transition">
                            </div>
                        </div>
                        
                        <button type="submit" name="add_semester"
                                class="w-full py-3 bg-gradient-to-r from-emerald-500 to-green-500 hover:from-emerald-600 hover:to-green-600 text-white font-semibold rounded-lg transition-all duration-300 flex items-center justify-center gap-2">
                            <i class="fas fa-calendar-plus"></i>
                            <span>Add Semester</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Semesters List -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                    <h2 class="text-xl font-bold text-slate-800 mb-6 flex items-center gap-2">
                        <i class="fas fa-calendar-alt text-violet-600"></i>
                        Existing Semesters
                    </h2>

                    <?php if (empty($semesters)): ?>
                        <div class="text-center py-12 text-slate-500 border-2 border-dashed border-slate-300 rounded-xl">
                            <i class="fas fa-calendar-times fa-2x mb-3 text-slate-400"></i><br>
                            <p class="text-lg mb-2">No semesters found</p>
                            <p class="text-sm">Add your first semester using the form on the left</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($semesters as $sem): ?>
                                <div class="border border-slate-200 rounded-xl p-6 hover:border-slate-300 transition-colors">
                                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
                                        <div>
                                            <h3 class="text-lg font-bold text-slate-800 mb-2">
                                                <?= htmlspecialchars($sem['term']) ?> Semester
                                            </h3>
                                            <div class="text-sm text-slate-600">
                                                <?= date('M d, Y', strtotime($sem['start_date'])) ?> 
                                                to 
                                                <?= date('M d, Y', strtotime($sem['end_date'])) ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Edit Form -->
                                    <div class="mt-4 p-4 bg-slate-50 rounded-lg">
                                        <form method="POST" class="space-y-4">
                                            <input type="hidden" name="semester_id" value="<?= $sem['id'] ?>">
                                            
                                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                                <div>
                                                    <label class="block text-sm font-semibold text-slate-800 mb-2">Term</label>
                                                    <select name="term" required 
                                                            class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none input-focus transition">
                                                        <option value="Spring" <?= $sem['term'] == 'Spring' ? 'selected' : '' ?>>Spring</option>
                                                        <option value="Summer" <?= $sem['term'] == 'Summer' ? 'selected' : '' ?>>Summer</option>
                                                        <option value="Fall" <?= $sem['term'] == 'Fall' ? 'selected' : '' ?>>Fall</option>
                                                    </select>
                                                </div>
                                                
                                                <div>
                                                    <label class="block text-sm font-semibold text-slate-800 mb-2">Start Date</label>
                                                    <input type="date" name="start_date" value="<?= $sem['start_date'] ?>" required 
                                                           class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none input-focus transition">
                                                </div>
                                                
                                                <div>
                                                    <label class="block text-sm font-semibold text-slate-800 mb-2">End Date</label>
                                                    <input type="date" name="end_date" value="<?= $sem['end_date'] ?>" required 
                                                           class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none input-focus transition">
                                                </div>
                                            </div>
                                            
                                            <div class="flex gap-2">
                                                <button type="submit" name="edit_semester" class="px-4 py-2 bg-violet-600 hover:bg-violet-700 text-white font-semibold rounded-lg transition-colors">
                                                    Update Semester
                                                </button>
                                                <a href="?delete_semester=<?= $sem['id'] ?>" 
                                                   onclick="return confirm('Delete this semester?')"
                                                   class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white font-semibold rounded-lg transition-colors">
                                                    Delete
                                                </a>
                                            </div>
                                        </form>
                                    </div>
                                    
                                    <!-- Restrict Date Range -->
                                    <div class="mt-6">
                                        <h4 class="text-sm font-semibold text-slate-800 mb-3">Restrict Class Dates (Date Range)</h4>
                                        <form method="POST" class="space-y-4">
                                            <input type="hidden" name="semester_id" value="<?= $sem['id'] ?>">
                                            
                                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                                <div>
                                                    <label class="block text-sm text-slate-700 mb-2">From</label>
                                                    <input type="date" name="restrict_start" required 
                                                           class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none input-focus transition">
                                                </div>
                                                
                                                <div>
                                                    <label class="block text-sm text-slate-700 mb-2">To</label>
                                                    <input type="date" name="restrict_end" required 
                                                           class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none input-focus transition">
                                                </div>
                                                
                                                <div class="flex items-end">
                                                    <button type="submit" name="restrict_date_range" 
                                                            class="w-full px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white font-semibold rounded-lg transition-colors">
                                                        Restrict Range
                                                    </button>
                                                </div>
                                            </div>
                                        </form>
                                        
                                        <!-- Show Restricted Dates -->
                                        <?php
                                        $restrictStmt = $pdo->prepare("SELECT id, restricted_date FROM restricted_dates WHERE semester_id = ? ORDER BY restricted_date");
                                        $restrictStmt->execute([$sem['id']]);
                                        $restrictions = $restrictStmt->fetchAll(PDO::FETCH_ASSOC);
                                        ?>
                                        <div class="mt-4">
                                            <h5 class="text-sm font-semibold text-slate-800 mb-2">Currently Restricted Dates:</h5>
                                            <?php if ($restrictions): ?>
                                                <div class="space-y-1">
                                                    <?php foreach ($restrictions as $r): ?>
                                                        <div class="flex items-center justify-between p-2 bg-rose-50 border border-rose-200 rounded">
                                                            <span class="text-sm text-slate-700">
                                                                <?= date('M d, Y', strtotime($r['restricted_date'])) ?>
                                                            </span>
                                                            <a href="?remove_restriction=<?= $r['id'] ?>" 
                                                               class="text-xs text-rose-600 hover:text-rose-800 transition-colors">
                                                                Remove
                                                            </a>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php else: ?>
                                                <p class="text-sm text-slate-500">No dates restricted for this semester.</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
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

    // Auto-hide alert after 5 seconds
    setTimeout(() => {
        const alert = document.querySelector('.bg-blue-50');
        if (alert) {
            alert.style.transition = 'opacity 0.3s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }
    }, 5000);
    </script>
</body>
</html>