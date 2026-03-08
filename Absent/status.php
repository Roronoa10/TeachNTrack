<?php
// status.php - Student Attendance Request Status Page

require_once '../auth.php';
require_student_auth(); // Ensures only students can access

// Database connection
require_once '../connection.php';

$student_id = $_SESSION['user_id'];

// Initialize variables
$error = '';
$success = '';
$requests = [];

// Fetch all attendance requests for the student
try {
    $request_query = "
        SELECT 
            ar.*,
            c.course_name,
            ar.request_status as status,
            ar.teacher_feedback
        FROM attendance_requests ar
        JOIN courses c ON ar.course_code = c.course_code
        WHERE ar.student_id = ?
        ORDER BY ar.created_at DESC
    ";
    $stmt = $conn->prepare($request_query);
    $stmt->bind_param("s", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $requests = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
}

// Handle request update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_request'])) {
    $request_id = $_POST['request_id'];
    $short_reason = $_POST['short_reason'];
    $description = $_POST['description'];
    
    // Verify the request belongs to the student
    $verify_sql = "SELECT student_id FROM attendance_requests WHERE request_id = ?";
    $stmt = $conn->prepare($verify_sql);
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $verify_result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($verify_result && $verify_result['student_id'] === $student_id) {
        // Handle file upload if a new file is provided
        $proof_file = null;
        $delete_old_file = isset($_POST['delete_attachment']);
        
        if (isset($_FILES['proof_file']) && $_FILES['proof_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/attendance_proofs/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_ext = pathinfo($_FILES['proof_file']['name'], PATHINFO_EXTENSION);
            $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx'];
            
            if (in_array(strtolower($file_ext), $allowed_types)) {
                $file_name = 'proof_' . $student_id . '_' . time() . '.' . $file_ext;
                $file_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['proof_file']['tmp_name'], $file_path)) {
                    $proof_file = $file_path;
                    $delete_old_file = true; // Delete old file when uploading new one
                } else {
                    $error = "Failed to upload file.";
                }
            } else {
                $error = "Invalid file type. Allowed: " . implode(', ', $allowed_types);
            }
        }
        
        if (empty($error)) {
            // Get old file path if needed
            $old_file_path = null;
            if ($delete_old_file) {
                $get_file_sql = "SELECT proof_file FROM attendance_requests WHERE request_id = ?";
                $stmt = $conn->prepare($get_file_sql);
                $stmt->bind_param("i", $request_id);
                $stmt->execute();
                $file_result = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                $old_file_path = $file_result['proof_file'];
            }
            
            // Update query
            $update_sql = "UPDATE attendance_requests SET short_reason = ?, description = ?";
            if ($proof_file) {
                $update_sql .= ", proof_file = ?";
            } elseif ($delete_old_file) {
                $update_sql .= ", proof_file = NULL";
            }
            $update_sql .= " WHERE request_id = ?";
            
            $stmt = $conn->prepare($update_sql);
            if ($proof_file) {
                $stmt->bind_param("sssi", $short_reason, $description, $proof_file, $request_id);
            } else {
                $stmt->bind_param("ssi", $short_reason, $description, $request_id);
            }
            
            if ($stmt->execute()) {
                // Remove old file if replaced or deleted
                if ($delete_old_file && $old_file_path && file_exists($old_file_path)) {
                    unlink($old_file_path);
                }
                
                $success = "Request updated successfully!";
                
                // Refresh data
                $stmt->close();
                $stmt = $conn->prepare($request_query);
                $stmt->bind_param("s", $student_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $requests = $result->fetch_all(MYSQLI_ASSOC);
            } else {
                $error = "Failed to update request.";
            }
            $stmt->close();
        }
    } else {
        $error = "You don't have permission to edit this request.";
    }
}

// Handle deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_request'])) {
    $request_id = $_POST['request_id'];
    
    $verify_sql = "SELECT student_id, proof_file FROM attendance_requests WHERE request_id = ?";
    $stmt = $conn->prepare($verify_sql);
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $verify_result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($verify_result && $verify_result['student_id'] === $student_id) {
        $delete_sql = "DELETE FROM attendance_requests WHERE request_id = ?";
        $stmt = $conn->prepare($delete_sql);
        $stmt->bind_param("i", $request_id);
        
        if ($stmt->execute()) {
            // Delete attached file
            if ($verify_result['proof_file'] && file_exists($verify_result['proof_file'])) {
                unlink($verify_result['proof_file']);
            }
            
            $success = "Request deleted successfully!";
            
            // Refresh list
            $stmt->close();
            $stmt = $conn->prepare($request_query);
            $stmt->bind_param("s", $student_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $requests = $result->fetch_all(MYSQLI_ASSOC);
        } else {
            $error = "Failed to delete request.";
        }
        $stmt->close();
    } else {
        $error = "Invalid request or no permission.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Attendance Requests - Student Wall</title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <!-- Tailwind Config -->
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        green: {
                            50: '#f0fdf4', 100: '#dcfce7', 200: '#bbf7d0',
                            300: '#86efac', 400: '#4ade80', 500: '#22c55e',
                            600: '#16a34a', 700: '#15803d', 800: '#166534', 900: '#14532d'
                        },
                        emerald: {
                            50: '#ecfdf5', 100: '#d1fae5', 200: '#a7f3d0',
                            300: '#6ee7b7', 400: '#34d399', 500: '#10b981',
                            600: '#059669', 700: '#047857', 800: '#065f46', 900: '#064e3b'
                        },
                        blue: {
                            50: '#eff6ff', 100: '#dbeafe', 200: '#bfdbfe',
                            300: '#93c5fd', 400: '#60a5fa', 500: '#3b82f6',
                            600: '#2563eb', 700: '#1d4ed8', 800: '#1e40af', 900: '#1e3a8a'
                        }
                    },
                    animation: {
                        fadeInUp: 'fadeInUp 0.6s ease-out',
                        fadeIn: 'fadeIn 0.3s ease-in'
                    },
                    keyframes: {
                        fadeInUp: {
                            '0%': { opacity: '0', transform: 'translateY(20px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' }
                        },
                        fadeIn: {
                            '0%': { opacity: '0' },
                            '100%': { opacity: '1' }
                        }
                    }
                }
            }
        };
    </script>

    <style>
        .btn-hover:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
    </style>
    <?php include '../nav.php'; ?>
</head>
<body class="min-h-screen bg-gradient-to-br from-green-50 via-white to-emerald-50 flex flex-col transition-colors duration-500">

    

    <!-- Main Content -->
    <div class="flex-1 flex flex-col md:flex-row p-6">

        <!-- Left Sidebar -->
        <div class="w-full md:w-1/4 mb-8 md:mb-0 md:mr-8">
            <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100 animate-fadeInUp">
                <h2 class="text-xl font-bold text-center text-green-600 mb-6">Course Details</h2>

                <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4 mb-5">
                    <h3 class="font-semibold text-gray-800 mb-1">Student</h3>
                    <p class="text-gray-700 font-medium"><?= htmlspecialchars($_SESSION['name']) ?></p>
                    <p class="text-sm text-gray-500 mt-1">ID: <?= htmlspecialchars($_SESSION['user_id']) ?></p>
                </div>

                <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4">
                    <h3 class="font-semibold text-gray-800 mb-1">Your Role</h3>
                    <p class="text-gray-700 font-medium capitalize">Student</p>
                    <p class="text-sm text-emerald-600 mt-1">View or edit attendance requests</p>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="mt-6 bg-white rounded-2xl shadow-lg p-6 border border-gray-100 animate-fadeInUp" style="animation-delay: 0.2s;">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Quick Actions</h3>

                <a href="../Student/student_dashboard.php" 
                   class="block py-3 px-4 text-center rounded-xl font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 shadow-sm transition transform hover:-translate-y-1 mb-3">
                    <i class="fas fa-home mr-2"></i> Back to Dashboard
                </a>

                <a href="status.php" 
                   class="block py-3 px-4 text-center rounded-xl font-medium bg-blue-100 hover:bg-blue-200 text-blue-800 shadow-sm transition transform hover:-translate-y-1 mb-3">
                    <i class="fas fa-list-alt mr-2"></i> View Request Status
                </a>

                <a href="attendance_request.php" 
                   class="block py-3 px-4 text-center rounded-xl font-medium bg-green-100 hover:bg-green-200 text-green-800 shadow-sm transition transform hover:-translate-y-1">
                    <i class="fas fa-plus-circle mr-2"></i> Submit New Request
                </a>
            </div>
        </div>

        <!-- Main Content Area -->
        <div class="w-full md:w-3/4">
            <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100 animate-fadeInUp">
                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-2xl font-bold text-green-600">My Attendance Requests</h1>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                        <i class="fas fa-user-graduate mr-1"></i> Student
                    </span>
                </div>

                <p class="text-gray-700 mb-6">
                    <strong>Welcome:</strong> <?= htmlspecialchars($_SESSION['name']) ?>
                    <span class="text-sm text-gray-500">(ID: <?= htmlspecialchars($_SESSION['user_id']) ?>)</span>
                </p>

                <?php if ($error): ?>
                    <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 flex items-center">
                        <i class="fas fa-exclamation-circle mr-2"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="mb-6 p-4 rounded-xl bg-green-50 border border-green-200 text-green-700 flex items-center">
                        <i class="fas fa-check-circle mr-2"></i> <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($requests)): ?>
                    <div class="text-center py-12 space-y-4">
                        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-blue-100 text-blue-600 mx-auto mb-4">
                            <i class="fas fa-inbox text-2xl"></i>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-800">No Requests Found</h3>
                        <p class="text-gray-500">You haven’t submitted any attendance requests yet.</p>
                        <a href="attendance_request.php">
                            <button class="mt-3 px-6 py-3 bg-green-600 hover:bg-green-700 text-white font-bold rounded-lg shadow-md transition transform hover:-translate-y-1">
                                <i class="fas fa-pen mr-2"></i> Create First Request
                            </button>
                        </a>
                    </div>
                <?php else: ?>
                    <div class="space-y-5">
                        <?php foreach ($requests as $request):
                            $status_class = match(strtolower($request['status'])) {
                                'pending' => 'bg-yellow-100 text-yellow-800',
                                'approved' => 'bg-green-100 text-green-800',
                                'rejected' => 'bg-red-100 text-red-800',
                                'need_offline_meeting' => 'bg-blue-100 text-blue-800',
                                default => 'bg-gray-100 text-gray-800'
                            };
                            $icon = match(strtolower($request['status'])) {
                                'pending' => 'clock',
                                'approved' => 'check-circle',
                                'rejected' => 'times-circle',
                                'need_offline_meeting' => 'info-circle',
                                default => 'question-circle'
                            };
                        ?>
                            <div class="border border-gray-200 rounded-xl shadow-md hover:shadow-lg transition-all duration-300 bg-white">
                                <div class="p-6">
                                    <div class="flex flex-col md:flex-row md:justify-between md:items-start gap-4 mb-4">
                                        <div>
                                            <h3 class="text-xl font-bold text-gray-900">
                                                <?= htmlspecialchars($request['course_code'] . ' - ' . $request['course_name']) ?>
                                            </h3>
                                            <p class="text-gray-600 mt-1">
                                                <span class="font-medium">Section:</span> <?= htmlspecialchars($request['section_name']) ?> |
                                                <span class="font-medium">Date:</span> <?= htmlspecialchars($request['absent_date']) ?>
                                            </p>
                                        </div>
                                        <span class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-semibold <?= $status_class ?>">
                                            <i class="fas fa-<?= $icon ?> mr-1.5"></i>
                                            <?= htmlspecialchars(str_replace('_', ' ', ucfirst($request['status']))) ?>
                                        </span>
                                    </div>

                                    <div class="space-y-3 text-gray-700">
                                        <p><strong>Reason:</strong> <?= htmlspecialchars($request['short_reason']) ?></p>

                                        <?php if (!empty($request['description'])): ?>
                                            <p><strong>Details:</strong> <?= htmlspecialchars($request['description']) ?></p>
                                        <?php endif; ?>

                                        <?php if (!empty($request['proof_file'])): ?>
                                            <p>
                                                <strong>Attachment:</strong>
                                                <a href="<?= htmlspecialchars($request['proof_file']) ?>" target="_blank"
                                                   class="ml-2 text-blue-600 hover:text-blue-800 underline font-medium">
                                                    View Document <i class="fas fa-external-link-alt ml-1"></i>
                                                </a>
                                            </p>
                                        <?php endif; ?>

                                        <?php if (!empty($request['teacher_feedback'])): ?>
                                            <div class="p-3 bg-gray-50 rounded-lg border-l-4 border-gray-300">
                                                <strong>Feedback:</strong>
                                                <span class="italic text-gray-600"><?= htmlspecialchars($request['teacher_feedback']) ?></span>
                                            </div>
                                        <?php endif; ?>

                                        <div class="text-sm text-gray-500 mt-2">
                                            <p>Submitted on: <?= htmlspecialchars($request['created_at']) ?></p>
                                            <?php if ($request['updated_at'] !== $request['created_at']): ?>
                                                <p>Last updated: <?= htmlspecialchars($request['updated_at']) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap gap-3 mt-5 pt-4 border-t border-gray-100">
                                        <?php if ($request['status'] === 'Pending'): ?>
                                            <button type="button"
    class="edit-btn px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg shadow transition transform hover:-translate-y-1"
    data-request-id="<?= (int)$request['request_id'] ?>"
    data-short-reason="<?= htmlspecialchars(addslashes($request['short_reason'])) ?>"
    data-description="<?= htmlspecialchars(addslashes($request['description'] ?? '')) ?>">
    <i class="fas fa-edit mr-1"></i> Edit
</button>
                                        <?php endif; ?>

                                        <?php if (in_array($request['status'], ['Pending', 'Rejected'])): ?>
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="request_id" value="<?= $request['request_id'] ?>">
                                                <button type="submit" name="delete_request"
                                                        class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-medium rounded-lg shadow transition transform hover:-translate-y-1"
                                                        onclick="return confirm('Are you sure you want to delete this request?')">
                                                    <i class="fas fa-trash mr-1"></i> Delete
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($request['status'] === 'Need_Offline_Meeting'): ?>
                                            <div class="w-full mt-2 text-blue-800 bg-blue-50 border border-blue-200 rounded-lg p-3 text-sm font-medium flex items-center">
                                                <i class="fas fa-info-circle mr-2"></i>
                                                Your teacher has requested an offline meeting. Please visit during office hours.
                                            </div>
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

  

    <!-- Edit Modal -->
    <div id="editModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black bg-opacity-50 transition-opacity duration-300">
        <div id="modalContent" class="bg-white rounded-2xl shadow-2xl p-6 w-full max-w-lg mx-4 transform scale-95 opacity-0 transition-all duration-300">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-2xl font-bold text-gray-800">Edit Request</h3>
                <button onclick="closeEditModal()" class="text-gray-500 hover:text-gray-700 text-2xl font-bold">&times;</button>
            </div>

            <form method="POST" id="editForm" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="request_id" id="editRequestId">
                <input type="hidden" name="update_request" value="1">

                <div>
                    <label for="editShortReason" class="block text-sm font-medium text-gray-700 mb-1">Short Reason *</label>
                    <input type="text" name="short_reason" id="editShortReason" required
                           class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-green-500">
                </div>

                <div>
                    <label for="editDescription" class="block text-sm font-medium text-gray-700 mb-1">Detailed Description</label>
                    <textarea name="description" id="editDescription" rows="4"
                              class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-green-500"></textarea>
                </div>

                <div>
                    <label for="editProofFile" class="block text-sm font-medium text-gray-700 mb-1">New Proof Document (Optional)</label>
                    <input type="file" name="proof_file" id="editProofFile"
                           accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx,.xls,.xlsx"
                           class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-green-50 file:text-green-700 hover:file:bg-green-100">
                    <p class="text-xs text-gray-500 mt-1">Max 5MB. Allowed: JPG, PNG, PDF, DOC, XLSX, etc.</p>
                </div>

                <div class="flex items-center mt-2">
                    <input type="checkbox" name="delete_attachment" id="deleteAttachment" class="mr-2">
                    <label for="deleteAttachment" class="text-sm text-gray-700">Remove current attachment</label>
                </div>

                <div class="flex justify-end gap-3 pt-4">
                    <button type="button" onclick="closeEditModal()"
                            class="px-5 py-2 bg-gray-500 hover:bg-gray-600 text-white font-medium rounded-lg transition">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-5 py-2 bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg shadow transition transform hover:-translate-y-1">
                        Update Request
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    // Wait for DOM to load
    document.addEventListener('DOMContentLoaded', function () {
        // Select all edit buttons
        const editButtons = document.querySelectorAll('.edit-btn');

        editButtons.forEach(button => {
            button.addEventListener('click', function () {
                const requestId = this.getAttribute('data-request-id');
                const shortReason = this.getAttribute('data-short-reason');
                const description = this.getAttribute('data-description');

                openEditModal(requestId, shortReason, description);
            });
        });
    });

    function openEditModal(id, reason, desc) {
        const modal = document.getElementById('editModal');
        const content = document.getElementById('modalContent');
        const form = document.getElementById('editForm');

        // Set form values
        document.getElementById('editRequestId').value = id;
        document.getElementById('editShortReason').value = reason || '';
        document.getElementById('editDescription').value = desc || '';

        // Show modal
        modal.classList.remove('hidden');
        setTimeout(() => {
            content.classList.add('scale-100', 'opacity-100');
        }, 10);
    }

    function closeEditModal() {
        const modal = document.getElementById('editModal');
        const content = document.getElementById('modalContent');

        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');

        setTimeout(() => {
            modal.classList.add('hidden');
            document.getElementById('editForm').reset();
        }, 300);
    }

    // Close modal when clicking outside
    window.onclick = function (e) {
        const modal = document.getElementById('editModal');
        if (e.target === modal) {
            closeEditModal();
        }
    };

    // Escape key closes modal
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeEditModal();
        }
    });
</script>
</body>
</html>