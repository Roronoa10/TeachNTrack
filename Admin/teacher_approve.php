<?php
session_start();
include '../connection.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit;
}

// Handle Approve, Reject, or Update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['approve'])) {
        $id = $_POST['id'];
        $stmt = $conn->prepare("UPDATE teachers SET approved = 1 WHERE teacher_id = ?");
        $stmt->bind_param("s", $id);
        $stmt->execute();
        $stmt->close();
        $success_message = "Teacher approved successfully!";
    } elseif (isset($_POST['reject'])) {
        $id = $_POST['id'];
        $stmt = $conn->prepare("DELETE FROM teachers WHERE teacher_id = ?");
        $stmt->bind_param("s", $id);
        $stmt->execute();
        $stmt->close();
        $success_message = "Teacher request rejected!";
    } elseif (isset($_POST['update_teacher'])) {
        $id = $_POST['teacher_id'];
        $name = $_POST['name'];
        $dept = $_POST['department'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $teacher_id_new = $_POST['teacher_id_new']; // New field for teacher ID update

        // If teacher ID is being changed, update it
        if ($teacher_id_new !== $id) {
            $stmt = $conn->prepare("UPDATE teachers SET teacher_id = ?, name = ?, department = ?, email = ?, phone = ? WHERE teacher_id = ?");
            $stmt->bind_param("ssssss", $teacher_id_new, $name, $dept, $email, $phone, $id);
        } else {
            $stmt = $conn->prepare("UPDATE teachers SET name = ?, department = ?, email = ?, phone = ? WHERE teacher_id = ?");
            $stmt->bind_param("sssss", $name, $dept, $email, $phone, $id);
        }
        $stmt->execute();
        $stmt->close();
        $success_message = "Teacher information updated!";
        
        // Refresh the page to show updated data
        header("Location: teacher_approve.php");
        exit;
    }
}

// Fetch all unapproved teachers
$teachers_result = $conn->query("SELECT * FROM teachers WHERE approved = 0 ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Approve Teachers - Admin Panel</title>

    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font: Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>

    <!-- Tailwind Config -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Poppins', 'sans-serif'],
                    },
                    colors: {
                        primary: '#8B5CF6',
                        primaryLight: '#EDE9FE',
                        primaryDark: '#7C3AED',
                        amber: '#F59E0B',
                        amberLight: '#FEF3C7',
                        rose: '#F43F5E',
                        roseLight: '#FFE4E6',
                        red: '#EF4444',
                        redLight: '#FEE2E2',
                        slate: '#475569',
                        slateLight: '#F8FAFC'
                    },
                    animation: {
                        fadeInUp: 'fadeInUp .6s ease-out',
                        slideIn: 'slideIn 0.3s ease-out',
                    },
                    keyframes: {
                        fadeInUp: {
                            '0%': { opacity: '0', transform: 'translateY(20px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' },
                        },
                        slideIn: {
                            '0%': { opacity: '0', transform: 'translateX(-10px)' },
                            '100%': { opacity: '1', transform: 'translateX(0)' },
                        }
                    }
                }
            }
        }
    </script>
    <style>
        .teacher-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .teacher-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .edit-form {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease-out;
        }
        .edit-form.open {
            max-height: 500px;
            transition: max-height 0.5s ease-in;
        }
        
        /* Sidebar Animation */
        .sidebar {
            transform: translateX(-100%);
            transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 50;
        }
        .sidebar.open {
            transform: translateX(0);
        }
        
        /* Main Content Animation */
        .main-content {
            transition: margin-left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            margin-left: 0;
        }
        .main-content.sidebar-open {
            margin-left: 16rem;
        }
        
        /* Overlay for mobile */
        .sidebar-overlay {
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            z-index: 40;
        }
        .sidebar-overlay.open {
            opacity: 1;
            visibility: visible;
        }
        
        /* Desktop: Sidebar always hidden by default */
        @media (min-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .main-content {
                margin-left: 0;
            }
            .sidebar.open {
                transform: translateX(0);
            }
            .main-content.sidebar-open {
                margin-left: 16rem;
            }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-slate-50 to-slate-100 min-h-screen font-sans">

    <!-- Mobile Overlay -->
    <div id="sidebarOverlay" class="sidebar-overlay fixed inset-0 bg-black bg-opacity-50 lg:hidden"></div>

    <!-- Sidebar -->
    <?php include '../Sidebar/admin_sidebar.php'; ?>

    <!-- Main Content -->
    <main id="mainContent" class="main-content min-h-screen p-6">
        <!-- Header -->
        <div class="flex items-center gap-4 mb-2">
            <button id="sidebarToggle" class="p-3 rounded-lg bg-white shadow-md hover:bg-slate-100 transition-all">
                <i class="fas fa-bars text-slate-700 text-lg"></i>
            </button>
            <div>
                <h1 class="text-2xl lg:text-3xl font-bold text-slate-800">Teacher Approvals</h1>
                <p class="text-slate-600 mt-1">Review and manage teacher registration requests</p>
            </div>
        </div>

        <!-- Success Message -->
        <?php if (isset($success_message)): ?>
            <div class="bg-green-50 border border-green-200 rounded-xl p-4 mb-6 animate-slideIn">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-check text-green-600 text-sm"></i>
                    </div>
                    <p class="text-green-800 font-medium"><?= $success_message ?></p>
                </div>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 xl:grid-cols-4 gap-6">
            <!-- Stats Sidebar -->
            <div class="xl:col-span-1 space-y-6">
                <!-- Summary Card -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-12 h-12 bg-amberLight rounded-xl flex items-center justify-center">
                            <i class="fas fa-chalkboard-teacher text-amber-600 text-xl"></i>
                        </div>
                        <div>
                            <h3 class="font-semibold text-slate-800">Pending Approvals</h3>
                            <p class="text-2xl font-bold text-slate-800 mt-1"><?= $teachers_result->num_rows ?></p>
                        </div>
                    </div>
                    <div class="space-y-3">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-600">Awaiting Review</span>
                            <span class="font-medium text-amber-600"><?= $teachers_result->num_rows ?> requests</span>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                    <h3 class="font-semibold text-slate-800 mb-4 flex items-center gap-2">
                        <i class="fas fa-lightbulb text-violet-600"></i>
                        Quick Guide
                    </h3>
                    <div class="space-y-3 text-sm">
                        <div class="flex items-start gap-3 p-3 bg-slate-50 rounded-lg">
                            <i class="fas fa-search text-amber-600 mt-0.5"></i>
                            <div>
                                <p class="font-medium text-slate-800">Review Details</p>
                                <p class="text-slate-600 text-xs mt-1">Check all information carefully</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3 p-3 bg-slate-50 rounded-lg">
                            <i class="fas fa-edit text-violet-600 mt-0.5"></i>
                            <div>
                                <p class="font-medium text-slate-800">Edit if Needed</p>
                                <p class="text-slate-600 text-xs mt-1">Correct any incorrect information</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3 p-3 bg-slate-50 rounded-lg">
                            <i class="fas fa-check-circle text-green-500 mt-0.5"></i>
                            <div>
                                <p class="font-medium text-slate-800">Approve/Reject</p>
                                <p class="text-slate-600 text-xs mt-1">Make final decision</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Admin Info -->
                <div class="bg-slate-50 rounded-2xl border border-slate-200 p-5 text-center">
                    <div class="w-12 h-12 bg-slate-200 rounded-full flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-user-shield text-slate-600"></i>
                    </div>
                    <p class="text-sm font-medium text-slate-800">Administrator</p>
                    <p class="text-xs text-slate-500 mt-1"><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Super Admin') ?></p>
                </div>
            </div>

            <!-- Teacher List -->
            <div class="xl:col-span-3">
                <?php if ($teachers_result->num_rows > 0): ?>
                    <div class="grid grid-cols-1 gap-6">
                        <?php while ($teacher = $teachers_result->fetch_assoc()): ?>
                            <div class="teacher-card bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                                <!-- Header -->
                                <div class="bg-gradient-to-r from-slate-50 to-violet-50/30 px-6 py-5 border-b border-slate-200">
                                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                                        <div class="flex items-center gap-4">
                                            <!-- Avatar -->
                                            <div class="relative">
                                                <img 
                                                    src="../photo_fetch.php?id=<?= urlencode($teacher['teacher_id']) ?>&type=teacher&t=<?= time() ?>" 
                                                    alt="<?= htmlspecialchars($teacher['name']) ?>" 
                                                    class="w-14 h-14 rounded-xl object-cover border-2 border-white shadow-sm"
                                                    onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name=<?= urlencode($teacher['name']) ?>&background=8B5CF6&color=fff'"
                                                >
                                            </div>
                                            <div>
                                                <h2 class="text-xl font-bold text-slate-800"><?= htmlspecialchars($teacher['name']) ?></h2>
                                                <p class="text-violet-600 font-medium"><?= htmlspecialchars($teacher['department']) ?></p>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <span class="text-xs font-medium text-amber-600 bg-amber-50 px-3 py-1.5 rounded-full">
                                                <i class="fas fa-clock mr-1"></i>
                                                <?= date('M j, Y', strtotime($teacher['created_at'])) ?>
                                            </span>
                                            <button onclick="toggleEdit('edit-<?= $teacher['teacher_id'] ?>')" 
                                                    class="text-slate-600 hover:text-violet-600 transition-colors">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Details -->
                                <div class="p-6">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                        <!-- Personal Info -->
                                        <div class="space-y-4">
                                            <h3 class="font-semibold text-slate-800 flex items-center gap-2">
                                                <i class="fas fa-user text-violet-600"></i>
                                                Personal Information
                                            </h3>
                                            <div class="space-y-3">
                                                <div class="flex items-center gap-3">
                                                    <div class="w-8 h-8 bg-violet-50 rounded-lg flex items-center justify-center">
                                                        <i class="fas fa-id-card text-violet-600 text-sm"></i>
                                                    </div>
                                                    <div>
                                                        <p class="text-sm text-slate-500">Teacher ID</p>
                                                        <p class="font-semibold text-slate-800"><?= htmlspecialchars($teacher['teacher_id']) ?></p>
                                                    </div>
                                                </div>
                                                <div class="flex items-center gap-3">
                                                    <div class="w-8 h-8 bg-violet-50 rounded-lg flex items-center justify-center">
                                                        <i class="fas fa-envelope text-violet-600 text-sm"></i>
                                                    </div>
                                                    <div>
                                                        <p class="text-sm text-slate-500">Email</p>
                                                        <p class="font-semibold text-slate-800"><?= htmlspecialchars($teacher['email']) ?></p>
                                                    </div>
                                                </div>
                                                <div class="flex items-center gap-3">
                                                    <div class="w-8 h-8 bg-violet-50 rounded-lg flex items-center justify-center">
                                                        <i class="fas fa-phone text-violet-600 text-sm"></i>
                                                    </div>
                                                    <div>
                                                        <p class="text-sm text-slate-500">Phone</p>
                                                        <p class="font-semibold text-slate-800"><?= htmlspecialchars($teacher['phone']) ?></p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Additional Info -->
                                        <div class="space-y-4">
                                            <h3 class="font-semibold text-slate-800 flex items-center gap-2">
                                                <i class="fas fa-info-circle text-amber-600"></i>
                                                Additional Information
                                            </h3>
                                            <div class="space-y-3">
                                                <div class="flex items-center gap-3">
                                                    <div class="w-8 h-8 bg-amber-50 rounded-lg flex items-center justify-center">
                                                        <i class="fas fa-image text-amber-600 text-sm"></i>
                                                    </div>
                                                    <div>
                                                        <p class="text-sm text-slate-500">Profile Photo</p>
                                                        <a href="../photo_fetch.php?id=<?= urlencode($teacher['teacher_id']) ?>&type=teacher&t=<?= time() ?>" 
                                                           target="_blank" 
                                                           class="inline-block">
                                                            <img src="../photo_fetch.php?id=<?= urlencode($teacher['teacher_id']) ?>&type=teacher&t=<?= time() ?>"
                                                                 class="w-24 h-24 rounded-full object-cover border border-violet-300 hover:opacity-80 transition"/>
                                                        </a>
                                                    </div>
                                                </div>
                                                <div class="flex items-center gap-3">
                                                    <div class="w-8 h-8 bg-slate-100 rounded-lg flex items-center justify-center">
                                                        <i class="fas fa-calendar text-slate-600 text-sm"></i>
                                                    </div>
                                                    <div>
                                                        <p class="text-sm text-slate-500">Registration Date</p>
                                                        <p class="font-semibold text-slate-800"><?= date('F j, Y g:i A', strtotime($teacher['created_at'])) ?></p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Edit Form -->
                                    <div id="edit-<?= $teacher['teacher_id'] ?>" class="edit-form mt-6">
                                        <form method="POST" class="bg-slate-50 rounded-xl p-5 space-y-4">
                                            <input type="hidden" name="teacher_id" value="<?= htmlspecialchars($teacher['teacher_id']) ?>">
                                            <h4 class="font-semibold text-slate-800 mb-3 flex items-center gap-2">
                                                <i class="fas fa-edit text-amber-600"></i>
                                                Edit Information
                                            </h4>
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                <div>
                                                    <label class="block text-sm font-medium text-slate-700 mb-1">Teacher ID</label>
                                                    <input type="text" name="teacher_id_new" value="<?= htmlspecialchars($teacher['teacher_id']) ?>" 
                                                           class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500 focus:border-transparent"
                                                           placeholder="Enter Teacher ID">
                                                </div>
                                                <div>
                                                    <label class="block text-sm font-medium text-slate-700 mb-1">Full Name</label>
                                                    <input type="text" name="name" value="<?= htmlspecialchars($teacher['name']) ?>" 
                                                           class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500 focus:border-transparent">
                                                </div>
                                                <div>
                                                    <label class="block text-sm font-medium text-slate-700 mb-1">Department</label>
                                                    <input type="text" name="department" value="<?= htmlspecialchars($teacher['department']) ?>" 
                                                           class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500 focus:border-transparent">
                                                </div>
                                                <div>
                                                    <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                                                    <input type="email" name="email" value="<?= htmlspecialchars($teacher['email']) ?>" 
                                                           class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500 focus:border-transparent">
                                                </div>
                                                <div>
                                                    <label class="block text-sm font-medium text-slate-700 mb-1">Phone</label>
                                                    <input type="text" name="phone" value="<?= htmlspecialchars($teacher['phone']) ?>" 
                                                           class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-violet-500 focus:border-transparent">
                                                </div>
                                            </div>
                                            <div class="flex gap-3 pt-2">
                                                <button type="submit" name="update_teacher" 
                                                        class="bg-amber-500 hover:bg-amber-600 text-white px-5 py-2.5 rounded-lg transition font-medium flex items-center gap-2">
                                                    <i class="fas fa-save"></i> Save Changes
                                                </button>
                                                <button type="button" onclick="toggleEdit('edit-<?= $teacher['teacher_id'] ?>')" 
                                                        class="bg-slate-500 hover:bg-slate-600 text-white px-5 py-2.5 rounded-lg transition font-medium flex items-center gap-2">
                                                    <i class="fas fa-times"></i> Cancel
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                <!-- Action Buttons -->
                                <div class="bg-slate-50 px-6 py-4 border-t border-slate-200">
                                    <div class="flex flex-col sm:flex-row gap-3">
                                        <!-- Approve Button -->
                                        <form method="POST" class="flex-1">
                                            <input type="hidden" name="id" value="<?= htmlspecialchars($teacher['teacher_id']) ?>">
                                            <button type="submit" name="approve"
                                                    class="w-full bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg transition font-medium flex items-center justify-center gap-2 shadow-sm hover:shadow-md">
                                                <i class="fas fa-check"></i> Approve Teacher
                                            </button>
                                        </form>
                                        
                                        <!-- Reject Button - Updated to Red -->
                                        <form method="POST" class="flex-1">
                                            <input type="hidden" name="id" value="<?= htmlspecialchars($teacher['teacher_id']) ?>">
                                            <button type="submit" name="reject"
                                                    class="w-full bg-blue-500 hover:bg-blue-600 text-white px-6 py-3 rounded-lg transition font-medium flex items-center justify-center gap-2 shadow-sm hover:shadow-md"
                                                    onclick="return confirm('Are you sure you want to reject and delete this teacher request? This action cannot be undone.');">
                                                <i class="fas fa-times"></i> Reject Request
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <!-- Empty State -->
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-12 text-center">
                        <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-check-circle text-green-500 text-2xl"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-slate-800 mb-2">All Caught Up!</h3>
                        <p class="text-slate-600 mb-6">There are no pending teacher approval requests at the moment.</p>
                        <a href="../Admin/admin_dashboard.php" 
                           class="inline-flex items-center gap-2 bg-violet-500 hover:bg-violet-600 text-white px-6 py-3 rounded-lg transition font-medium">
                            <i class="fas fa-arrow-left"></i> Back to Dashboard
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        // Toggle edit form
        function toggleEdit(formId) {
            const form = document.getElementById(formId);
            form.classList.toggle('open');
        }

        // Sidebar toggle functionality (same as dashboard)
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
                sidebarOverlay.classList.remove('open');
            } else {
                // Open sidebar
                sidebar.classList.add('open');
                mainContent.classList.add('sidebar-open');
                sidebarOverlay.classList.add('open');
            }
        }

        // Toggle sidebar with button
        sidebarToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            toggleSidebar();
        });

        // Close sidebar when clicking on overlay
        sidebarOverlay.addEventListener('click', function() {
            toggleSidebar();
        });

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
                // On desktop, remove overlay but keep sidebar state
                sidebarOverlay.classList.remove('open');
            } else {
                // On mobile, ensure sidebar is closed by default
                if (sidebar.classList.contains('open')) {
                    sidebarOverlay.classList.add('open');
                }
            }
        });
    </script>
</body>
</html>