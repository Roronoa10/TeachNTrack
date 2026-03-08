<?php
session_start();
require_once '../connection.php';

// Admin authentication
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: ../Admin/admin_login.php");
    exit;
}

$success = '';
$error = '';
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'lab';

// Handle Add Category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $name = trim($_POST['category_name']);
    $type = $_POST['category_type'];
    $mark = floatval($_POST['category_mark']);
    $order = intval($_POST['display_order']);

    if (empty($name)) {
        $error = "Category name is required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO assignment_categories (category_name, category_type, category_mark, display_order) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssdi", $name, $type, $mark, $order);

        if ($stmt->execute()) {
            $success = "Category '$name' added successfully.";
        } else {
            if ($conn->errno === 1062) {
                $error = "A category with this name already exists for $type.";
            } else {
                $error = "Database error: " . $stmt->error;
            }
        }
        $stmt->close();
    }
}

// Handle Update Category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_category'])) {
    $id = intval($_POST['cat_id']);
    $name = trim($_POST['edit_name']);
    $mark = floatval($_POST['edit_mark']);
    $order = intval($_POST['edit_order']);

    if (empty($name)) {
        $error = "Category name is required.";
    } else {
        $stmt = $conn->prepare("UPDATE assignment_categories SET category_name = ?, category_mark = ?, display_order = ? WHERE id = ?");
        $stmt->bind_param("sdii", $name, $mark, $order, $id);
        if ($stmt->execute()) {
            $success = "Category updated successfully.";
        }
        $stmt->close();
        header("Location: category.php?tab=$tab");
        exit();
    }
}

// Handle Delete
if (isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM assignment_categories WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    $success = "Category deleted successfully.";
    header("Location: category.php?tab=$tab");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Manage Categories - Admin Panel</title>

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
            max-width: 500px;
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
            background: #b74190ff;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5f37a4ff;
        }
        
        .btn-danger {
            background: #969625ff;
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
                <h1 class="text-2xl lg:text-3xl font-bold text-slate-800">Assignment Categories</h1>
                <p class="text-slate-600 mt-1">Manage lab and theory categories</p>
            </div>
            <button id="sidebarToggle" class="lg:hidden p-3 rounded-lg bg-white shadow-md hover:bg-slate-100 transition-all">
                <i class="fas fa-bars text-slate-700 text-lg"></i>
            </button>
        </div>

        <!-- Tabs -->
        <div class="mb-8 bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="flex border-b border-slate-200">
                <a href="category.php?tab=lab" 
                   class="flex-1 py-4 text-center font-medium transition-all <?= $tab === 'lab' ? 'bg-purple-600 text-white' : 'text-slate-700 hover:bg-slate-100' ?>">
                    <i class="fas fa-flask mr-2"></i>
                    Lab Categories
                </a>
                <a href="category.php?tab=theory" 
                   class="flex-1 py-4 text-center font-medium transition-all <?= $tab === 'theory' ? 'bg-purple-600 text-white' : 'text-slate-700 hover:bg-slate-100' ?>">
                    <i class="fas fa-book mr-2"></i>
                    Theory Categories
                </a>
            </div>
        </div>

        <!-- Alerts -->
        <?php if ($success): ?>
            <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-start animate-slideIn">
                <i class="fas fa-check-circle mt-0.5 mr-3 text-emerald-600"></i>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-start animate-slideIn">
                <i class="fas fa-exclamation-triangle mt-0.5 mr-3 text-rose-600"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Add Category Card -->
            <div class="lg:col-span-1 bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                <h2 class="text-xl font-bold text-slate-800 mb-4 flex items-center gap-2">
                    <i class="fas fa-plus-circle text-emerald-600"></i>
                    Add New Category
                </h2>
                <button onclick="openAddModal()" class="w-full py-3 bg-emerald-100 hover:bg-emerald-200 text-emerald-700 rounded-xl font-medium transition-all flex items-center justify-center gap-2">
                    <i class="fas fa-plus"></i>
                    Click to Add New <?= ucfirst($tab) ?> Category
                </button>
                
                <!-- Quick Stats -->
                <?php
                $stats_stmt = $conn->prepare("SELECT COUNT(*) as count, SUM(category_mark) as total_marks FROM assignment_categories WHERE category_type = ?");
                $stats_stmt->bind_param("s", $tab);
                $stats_stmt->execute();
                $stats = $stats_stmt->get_result()->fetch_assoc();
                $stats_stmt->close();
                ?>
                <div class="mt-6 space-y-3">
                    <div class="flex items-center justify-between p-3 bg-slate-50 rounded-lg">
                        <span class="text-slate-700">Total Categories:</span>
                        <span class="font-bold text-slate-800"><?= $stats['count'] ?? 0 ?></span>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-slate-50 rounded-lg">
                        <span class="text-slate-700">Total Marks:</span>
                        <span class="font-bold text-slate-800"><?= number_format($stats['total_marks'] ?? 0, 2) ?></span>
                    </div>
                </div>
            </div>

            <!-- Categories Table -->
            <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                        <i class="fas fa-list text-violet-600"></i>
                        <?= ucfirst($tab) ?> Categories
                    </h2>
                    <div class="flex gap-2">
                        <button onclick="openCategorySelector()" class="btn btn-warning">
                            <i class="fas fa-crosshairs"></i>
                            Select for Course
                        </button>
                        <a href="../Admin/admin_dashboard.php" class="btn">
                            <i class="fas fa-arrow-left"></i>
                            Dashboard
                        </a>
                    </div>
                </div>

                <?php
                $stmt = $conn->prepare("SELECT * FROM assignment_categories WHERE category_type = ? ORDER BY display_order, category_name");
                $stmt->bind_param("s", $tab);
                $stmt->execute();
                $result = $stmt->get_result();
                ?>

                <?php if ($result->num_rows > 0): ?>
                    <div class="overflow-x-auto rounded-lg border border-slate-200">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Category Name</th>
                                    <th>Marks</th>
                                    <th>Order</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td class="font-medium"><?= $row['id'] ?></td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <div class="w-8 h-8 rounded-full flex items-center justify-center <?= $tab === 'lab' ? 'bg-blue-100 text-blue-600' : 'bg-amber-100 text-amber-600' ?>">
                                                <i class="fas <?= $tab === 'lab' ? 'fa-flask' : 'fa-book' ?> text-sm"></i>
                                            </div>
                                            <span class="font-medium"><?= htmlspecialchars($row['category_name']) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="px-3 py-1 bg-emerald-100 text-emerald-800 rounded-full text-sm font-semibold">
                                            <?= number_format($row['category_mark'], 2) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="px-3 py-1 bg-slate-100 text-slate-800 rounded-full text-sm font-semibold">
                                            <?= $row['display_order'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="flex gap-2">
                                            <button onclick="openEditModal(
                                                <?= $row['id'] ?>,
                                                '<?= htmlspecialchars($row['category_name']) ?>',
                                                <?= $row['category_mark'] ?>,
                                                <?= $row['display_order'] ?>
                                            )" class="btn btn-primary">
                                                <i class="fas fa-edit text-xs"></i>
                                                Edit
                                            </button>
                                            <button onclick="openDeleteModal(<?= $row['id'] ?>, '<?= htmlspecialchars($row['category_name']) ?>')" 
                                                    class="btn btn-danger">
                                                <i class="fas fa-trash-alt text-xs"></i>
                                                Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-12 text-slate-500 border-2 border-dashed border-slate-300 rounded-xl">
                        <i class="fas fa-inbox fa-2x mb-3 <?= $tab === 'lab' ? 'text-blue-400' : 'text-amber-400' ?>"></i><br>
                        <p class="text-lg mb-2">No <?= $tab ?> categories found</p>
                        <p class="text-sm">Click "Add New Category" to create your first one</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Add Category Modal -->
    <div id="addModal" class="modal-overlay">
        <div class="modal-content">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
                    <i class="fas fa-plus-circle text-emerald-600"></i>
                    Add New <?= ucfirst($tab) ?> Category
                </h2>
                <button onclick="closeModal('addModal')" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form method="POST" action="category.php?tab=<?= $tab ?>">
                <input type="hidden" name="add_category" value="1">
                <input type="hidden" name="category_type" value="<?= htmlspecialchars($tab) ?>">
                
                <div class="space-y-4 mb-6">
                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-2">Category Name</label>
                        <input type="text" name="category_name" required 
                               class="w-full px-4 py-3 border border-slate-300 rounded-lg input-focus transition"
                               placeholder="e.g., Lab Report, Final Exam">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-2">Category Mark</label>
                        <input type="number" step="0.01" name="category_mark" required min="0.01"
                               class="w-full px-4 py-3 border border-slate-300 rounded-lg input-focus transition"
                               placeholder="e.g., 25.00">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-2">Display Order</label>
                        <input type="number" name="display_order" value="1" min="1"
                               class="w-full px-4 py-3 border border-slate-300 rounded-lg input-focus transition">
                    </div>
                </div>
                
                <div class="flex gap-3">
                    <button type="button" onclick="closeModal('addModal')" 
                            class="flex-1 px-6 py-3 bg-slate-500 hover:bg-slate-600 text-white font-semibold rounded-lg transition-all duration-300">
                        Cancel
                    </button>
                    <button type="submit"
                            class="flex-1 px-6 py-3 bg-emerald-500 hover:bg-emerald-600 text-white font-semibold rounded-lg transition-all duration-300 flex items-center justify-center gap-2">
                        <i class="fas fa-plus"></i>
                        <span>Add Category</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div id="editModal" class="modal-overlay">
        <div class="modal-content">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
                    <i class="fas fa-edit text-violet-600"></i>
                    Edit Category
                </h2>
                <button onclick="closeModal('editModal')" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form method="POST" action="category.php?tab=<?= $tab ?>" id="editForm">
                <input type="hidden" name="update_category" value="1">
                <input type="hidden" name="cat_id" id="editCatId">
                
                <div class="space-y-4 mb-6">
                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-2">Category Name</label>
                        <input type="text" name="edit_name" id="editName" required 
                               class="w-full px-4 py-3 border border-slate-300 rounded-lg input-focus transition">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-2">Category Mark</label>
                        <input type="number" step="0.01" name="edit_mark" id="editMark" required min="0.01"
                               class="w-full px-4 py-3 border border-slate-300 rounded-lg input-focus transition">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-2">Display Order</label>
                        <input type="number" name="edit_order" id="editOrder" required min="1"
                               class="w-full px-4 py-3 border border-slate-300 rounded-lg input-focus transition">
                    </div>
                </div>
                
                <div class="flex gap-3">
                    <button type="button" onclick="closeModal('editModal')" 
                            class="flex-1 px-6 py-3 bg-slate-500 hover:bg-slate-600 text-white font-semibold rounded-lg transition-all duration-300">
                        Cancel
                    </button>
                    <button type="submit"
                            class="flex-1 px-6 py-3 bg-violet-500 hover:bg-violet-600 text-white font-semibold rounded-lg transition-all duration-300 flex items-center justify-center gap-2">
                        <i class="fas fa-save"></i>
                        <span>Update Category</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Category Modal -->
    <div id="deleteModal" class="modal-overlay">
        <div class="modal-content">
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-rose-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-exclamation-triangle text-rose-600 text-2xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-slate-800">Delete Category</h2>
                <p class="text-slate-600 mt-2" id="deleteCategoryName"></p>
            </div>
            
            <p class="text-slate-700 mb-6 text-center">
                Are you sure you want to delete this category? This action cannot be undone and may affect existing assignments.
            </p>
            
            <form method="GET" action="category.php" id="deleteForm">
                <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
                <input type="hidden" name="delete_id" id="deleteCatId">
                
                <div class="flex gap-3">
                    <button type="button" onclick="closeModal('deleteModal')" 
                            class="flex-1 px-6 py-3 bg-slate-500 hover:bg-slate-600 text-white font-semibold rounded-lg transition-all duration-300">
                        Cancel
                    </button>
                    <button type="submit"
                            class="flex-1 px-6 py-3 bg-rose-500 hover:bg-rose-600 text-white font-semibold rounded-lg transition-all duration-300 flex items-center justify-center gap-2">
                        <i class="fas fa-trash-alt"></i>
                        <span>Delete Category</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Category Selector Modal -->
    <div id="categorySelectorModal" class="modal-overlay">
        <div class="modal-content">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
                    <i class="fas fa-crosshairs text-amber-600"></i>
                    Select Categories for Course
                </h2>
                <button onclick="closeModal('categorySelectorModal')" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <p class="text-slate-600 mb-6">
                Redirecting to category selection page where you can assign categories to specific courses.
            </p>
            
            <div class="flex gap-3">
                <button type="button" onclick="closeModal('categorySelectorModal')" 
                        class="flex-1 px-6 py-3 bg-slate-500 hover:bg-slate-600 text-white font-semibold rounded-lg transition-all duration-300">
                    Cancel
                </button>
                <a href="c_selecting.php" 
                   class="flex-1 px-6 py-3 bg-amber-500 hover:bg-amber-600 text-white font-semibold rounded-lg transition-all duration-300 flex items-center justify-center gap-2">
                    <i class="fas fa-external-link-alt"></i>
                    <span>Go to Selector</span>
                </a>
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

    // Modal Functions
    function openAddModal() {
        document.getElementById('addModal').classList.add('active');
    }
    
    function openEditModal(id, name, mark, order) {
        document.getElementById('editCatId').value = id;
        document.getElementById('editName').value = name;
        document.getElementById('editMark').value = mark;
        document.getElementById('editOrder').value = order;
        document.getElementById('editModal').classList.add('active');
    }
    
    function openDeleteModal(id, name) {
        document.getElementById('deleteCatId').value = id;
        document.getElementById('deleteCategoryName').textContent = `Delete "${name}"?`;
        document.getElementById('deleteModal').classList.add('active');
    }
    
    function openCategorySelector() {
        document.getElementById('categorySelectorModal').classList.add('active');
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
    
    // Auto-hide alerts after 5 seconds
    setTimeout(() => {
        const alerts = document.querySelectorAll('.bg-emerald-50, .bg-rose-50');
        alerts.forEach(alert => {
            alert.style.transition = 'opacity 0.3s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        });
    }, 5000);
    
    // Form validation
    document.getElementById('editForm')?.addEventListener('submit', function(e) {
        const mark = parseFloat(document.getElementById('editMark').value);
        if (mark <= 0) {
            e.preventDefault();
            alert('Category mark must be greater than 0.');
        }
    });
    
    // Add confirm to delete form
    document.getElementById('deleteForm')?.addEventListener('submit', function(e) {
        if (!confirm('Are you absolutely sure? This may affect existing assignments.')) {
            e.preventDefault();
        }
    });
    </script>
</body>
</html>