<?php
// requests.php - Teacher Attendance Requests Management

require_once '../auth.php';
require_teacher_auth(); // Ensure only teachers can access

// Database connection
require_once '../connection.php';

$teacher_id = $_SESSION['user_id'];

// Fetch all courses and sections taught by this teacher
$teaching_query = "
    SELECT tc.course_code, c.course_name, tc.section_name
    FROM teacher_courses tc
    JOIN courses c ON tc.course_code = c.course_code
    WHERE tc.teacher_id = ?
    ORDER BY c.course_name, tc.section_name
";
$stmt = $conn->prepare($teaching_query);
$stmt->bind_param("s", $teacher_id);
$stmt->execute();
$teaching_courses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get selected course and section from GET
$selected_course = $_GET['course_code'] ?? '';
$selected_section = $_GET['section_name'] ?? '';

// Initialize messages
$success = '';
$error = '';

// Process actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $request_id = (int)($_POST['request_id'] ?? 0);
    $feedback = trim($_POST['feedback'] ?? '');

    if (!in_array($action, ['approve', 'reject', 'offline']) || !$request_id) {
        $error = "Invalid action or request ID.";
    } else {
        // Get request details
        $request_sql = "SELECT ar.*, s.name as student_name FROM attendance_requests ar JOIN students s ON ar.student_id = s.student_id WHERE ar.request_id = ?";
        $stmt = $conn->prepare($request_sql);
        $stmt->bind_param("i", $request_id);
        $stmt->execute();
        $request = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$request) {
            $error = "Request not found.";
        } else {
            // Verify teacher teaches this course/section
            $can_manage = false;
            foreach ($teaching_courses as $course) {
                if ($course['course_code'] === $request['course_code'] && 
                    $course['section_name'] === $request['section_name']) {
                    $can_manage = true;
                    break;
                }
            }

            if (!$can_manage) {
                $error = "You do not have permission to manage this request.";
            } else {
                try {
    if ($action === 'approve') {
        // Update attendance record
        $update_attendance_sql = "
            UPDATE attendance 
            SET status = 'Present', remarks = CONCAT(IFNULL(remarks, ''), ' Approved via request: ', ?)
            WHERE course_code = ? AND section_name = ? AND student_id = ? AND attendance_date = ?
        ";
        $stmt = $conn->prepare($update_attendance_sql);
        $stmt->bind_param("sssss", $feedback, $request['course_code'], $request['section_name'], 
                        $request['student_id'], $request['absent_date']);
        $stmt->execute();
        $stmt->close();

        $update_status = 'Approved';
    } elseif ($action === 'reject') {
        $update_status = 'Rejected';
    } elseif ($action === 'offline') {
        $update_status = 'Need_Offline_Meeting';
    }

    // Update request status
    $update_request_sql = "
        UPDATE attendance_requests 
        SET request_status = ?, teacher_feedback = ?
        WHERE request_id = ?
    ";
    $stmt = $conn->prepare($update_request_sql);
    $stmt->bind_param("ssi", $update_status, $feedback, $request_id);
    $stmt->execute();
    $stmt->close();

    // === SEND NOTIFICATION TO STUDENT ===
    $student_title = "📬 Attendance Request Updated";
    $student_message = match($action) {
        'approve' => "Your attendance request for {$request['absent_date']} in {$request['course_code']} has been approved.",
        'reject' => "Your attendance request for {$request['absent_date']} in {$request['course_code']} was rejected. {$feedback}",
        'offline' => "Your attendance request requires an offline meeting. Please visit your teacher."
    };

    $student_link = "../Absent/status.php";

    $insert_notify = $conn->prepare("
        INSERT INTO notifications 
        (user_id, role, title, message, link, is_read, created_at) 
        VALUES (?, 'student', ?, ?, ?, 0, NOW())
    ");
    $insert_notify->bind_param("ssss", $request['student_id'], $student_title, $student_message, $student_link);
    $insert_notify->execute();
    $insert_notify->close();
    // === END NOTIFICATION TO STUDENT ===

    $success = ucfirst($action) . " action completed successfully.";

} catch (Exception $e) {
    $error = "An error occurred while processing the request.";
}
            }
        }
    }
}

// Get requests for selected course and section
$requests = [];
if ($selected_course && $selected_section) {
    $requests_sql = "
        SELECT ar.*, s.name as student_name 
        FROM attendance_requests ar
        JOIN students s ON ar.student_id = s.student_id
        WHERE ar.course_code = ? AND ar.section_name = ?
        ORDER BY ar.created_at DESC
    ";
    $stmt = $conn->prepare($requests_sql);
    $stmt->bind_param("ss", $selected_course, $selected_section);
    $stmt->execute();
    $result = $stmt->get_result();
    $requests = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Requests - Teacher Panel</title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <!-- Prevent CSP Warnings (Optional Fix for Tailwind Console Spam) -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        blue: {
                            50: '#eff6ff', 100: '#dbeafe', 200: '#bfdbfe',
                            300: '#93c5fd', 400: '#60a5fa', 500: '#3b82f6',
                            600: '#2563eb', 700: '#1d4ed8', 800: '#1e40af', 900: '#1e3a8a'
                        },
                        sky: {
                            50: '#f0f9ff', 100: '#e0f2fe', 200: '#bae6fd',
                            300: '#7dd3fc', 400: '#38bdf8', 500: '#0ea5e9',
                            600: '#0284c7', 700: '#0369a1', 800: '#075985', 900: '#0c4a6e'
                        },
                        gray: {
                            50: '#f9fafb', 100: '#f3f4f6', 200: '#e5e7eb',
                            300: '#d1d5db', 400: '#9ca3af', 500: '#6b7280',
                            600: '#4b5563', 700: '#374151', 800: '#1f2937', 900: '#111827'
                        }
                    }
                }
            }
        };
    </script>

    <style>
        /* Ensure modal shows over everything */
        #detailModal {
            z-index: 9999;
        }
    </style>
        <?php include '../nav.php'; ?>
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-sky-50 flex flex-col transition-colors duration-500">



    <!-- Main Content -->
    <div class="flex-1 flex flex-col md:flex-row p-6">

        <!-- Left Sidebar -->
        <div class="w-full md:w-1/4 mb-8 md:mb-0 md:mr-8">
            <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
                <h2 class="text-xl font-bold text-center text-blue-600 mb-6">Course Selection</h2>

                <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 mb-5">
                    <h3 class="font-semibold text-gray-800 mb-1">Teacher</h3>
                    <p class="text-gray-700 font-medium"><?= htmlspecialchars($_SESSION['name']) ?></p>
                    <p class="text-sm text-gray-500 mt-1">ID: <?= htmlspecialchars($_SESSION['user_id']) ?></p>
                </div>

                <?php if ($selected_course && $selected_section): ?>
                    <div class="bg-sky-50 border border-sky-200 rounded-xl p-4">
                        <h3 class="font-semibold text-gray-800 mb-1">Selected Course</h3>
                        <p class="text-gray-700 font-medium"><?= htmlspecialchars($selected_course) ?></p>
                        <p class="text-sm text-gray-500 mt-1">Section: <?= htmlspecialchars($selected_section) ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Quick Actions -->
            <div class="mt-6 bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Quick Actions</h3>

                <a href="../Teacher/teacher_dashboard.php" 
                   class="block py-3 px-4 text-center rounded-xl font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 shadow-sm transition transform hover:-translate-y-1 mb-3">
                    <i class="fas fa-home mr-2"></i> Back to Dashboard
                </a>

                <a href="requests.php" 
                   class="block py-3 px-4 text-center rounded-xl font-medium bg-blue-100 hover:bg-blue-200 text-blue-800 shadow-sm transition transform hover:-translate-y-1 mb-3">
                    <i class="fas fa-list-alt mr-2"></i> View All Requests
                </a>

                <?php if ($selected_course && $selected_section): ?>
                    <button onclick="window.location.reload()"
                            class="w-full py-3 px-4 text-center rounded-xl font-medium bg-sky-100 hover:bg-sky-200 text-sky-800 shadow-sm transition transform hover:-translate-y-1">
                        <i class="fas fa-sync mr-2"></i> Refresh Data
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Main Content Area -->
        <div class="w-full md:w-3/4">
            <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100">
                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-2xl font-bold text-blue-600">Attendance Requests</h1>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                        <i class="fas fa-chalkboard-teacher mr-1"></i> Teacher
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

                <!-- Course Selection Form -->
                <?php if (!$selected_course || !$selected_section): ?>
                    <form method="GET" class="space-y-4 mb-6">
                        <div>
                            <label for="course_code" class="block text-sm font-medium text-gray-700 mb-2">Select Course *</label>
                            <select name="course_code" id="course_code" required onchange="updateSection()"
                                    class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                                <option value="">-- Select Course --</option>
                                <?php foreach ($teaching_courses as $course): ?>
                                    <option value="<?= htmlspecialchars($course['course_code']) ?>" 
                                            data-section="<?= htmlspecialchars($course['section_name']) ?>">
                                        <?= htmlspecialchars($course['course_code'] . ' - ' . $course['course_name'] . ' (' . $course['section_name'] . ')') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label for="section_name" class="block text-sm font-medium text-gray-700 mb-2">Section *</label>
                            <select name="section_name" id="section_name" required
                                    class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                                <option value="">-- Select Section --</option>
                                <?php foreach ($teaching_courses as $course): ?>
                                    <option value="<?= htmlspecialchars($course['section_name']) ?>" 
                                            data-course="<?= htmlspecialchars($course['course_code']) ?>">
                                        <?= htmlspecialchars($course['section_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit"
                                    class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg shadow transition transform hover:-translate-y-1">
                                <i class="fas fa-search mr-2"></i> Load Requests
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <h3 class="text-xl font-bold text-gray-800 mb-6">
                        Requests for <?= htmlspecialchars($selected_course) ?> (<?= htmlspecialchars($selected_section) ?>)
                    </h3>

                    <?php if (empty($requests)): ?>
                        <div class="text-center py-12">
                            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-blue-100 text-blue-600 mb-4">
                                <i class="fas fa-inbox text-2xl"></i>
                            </div>
                            <h3 class="text-xl font-medium text-gray-800 mb-2">No Requests Found</h3>
                            <p class="text-gray-500">There are no pending or processed requests for this course.</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($requests as $request):
                                $status_class = match(strtolower($request['request_status'])) {
                                    'pending' => 'bg-yellow-100 text-yellow-800',
                                    'approved' => 'bg-green-100 text-green-800',
                                    'rejected' => 'bg-red-100 text-red-800',
                                    'need_offline_meeting' => 'bg-blue-100 text-blue-800',
                                    default => 'bg-gray-100 text-gray-800'
                                };
                                $icon = match(strtolower($request['request_status'])) {
                                    'pending' => 'clock',
                                    'approved' => 'check-circle',
                                    'rejected' => 'times-circle',
                                    'need_offline_meeting' => 'info-circle',
                                    default => 'question-circle'
                                };
                            ?>
                                <!-- Clickable Request Card -->
                                <button 
                                    class="w-full text-left p-4 border border-gray-200 rounded-xl shadow-sm hover:shadow-md transition-all duration-300 bg-white hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-500 detail-modal-btn"
                                    data-request='<?= htmlspecialchars(json_encode($request)) ?>'>
                                    <div class="flex flex-wrap justify-between items-center gap-4">
                                        <div class="flex-1 min-w-[150px]">
                                            <p class="font-semibold text-gray-900"><?= htmlspecialchars($request['student_name']) ?></p>
                                            <p class="text-sm text-gray-500">ID: <?= htmlspecialchars($request['student_id']) ?></p>
                                        </div>
                                        <div class="flex-1 min-w-[120px]">
                                            <p class="text-gray-700"><strong>Date:</strong> <?= htmlspecialchars($request['absent_date']) ?></p>
                                        </div>
                                        <div class="flex-1 min-w-[180px]">
                                            <p><strong>Reason:</strong> <?= htmlspecialchars($request['short_reason']) ?></p>
                                        </div>
                                        <div class="shrink-0">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold <?= $status_class ?>">
                                                <i class="fas fa-<?= $icon ?> mr-1"></i>
                                                <?= htmlspecialchars(str_replace('_', ' ', ucfirst($request['request_status']))) ?>
                                            </span>
                                        </div>
                                    </div>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Detail Modal -->
    <div id="detailModal" class="fixed inset-0 hidden flex items-center justify-center bg-black bg-opacity-50 transition-opacity duration-300">
        <div id="modalContent" class="bg-white rounded-2xl shadow-2xl p-6 w-full max-w-2xl mx-4 transform scale-95 opacity-0 transition-transform duration-300">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-xl font-bold text-gray-800">Request Details</h3>
                <button onclick="closeModal()" class="text-gray-500 hover:text-gray-700 text-2xl font-bold">&times;</button>
            </div>

            <div class="space-y-4 text-sm text-gray-700">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <p><strong>Student:</strong> <span id="modalStudentName"></span> (ID: <span id="modalStudentId"></span>)</p>
                    <p><strong>Date:</strong> <span id="modalAbsentDate"></span></p>
                    <p><strong>Course:</strong> <span id="modalCourseCode"></span> (<span id="modalSectionName"></span>)</p>
                    <p><strong>Status:</strong> <span id="modalStatus" class="font-medium px-2 py-1 rounded-full text-xs"></span></p>
                    <p><strong>Submitted On:</strong> <span id="modalCreatedAt"></span></p>
                    <p><strong>Last Updated:</strong> <span id="modalUpdatedAt"></span></p>
                </div>

                <div class="border-t pt-4 space-y-3">
                    <p><strong>Short Reason:</strong> <span id="modalShortReason"></span></p>
                    <div>
    <label class="block text-sm font-medium text-gray-700 mb-1"><strong>Detailed Description:</strong></label>
    <div id="modalDescription" 
         class="w-full p-3 border border-gray-200 rounded-lg bg-gray-50 text-gray-700 italic text-sm 
                max-h-32 overflow-y-auto leading-relaxed
                scrollbar-thin scrollbar-thumb-gray-300 scrollbar-track-gray-100">
        No description provided.
    </div>
</div>
                    
                    <p><strong>Proof:</strong> 
                        <span id="modalProofLink"></span>
                        <span id="modalNoProof" class="text-gray-500">No proof uploaded</span>
                    </p>

                    <div id="modalFeedback" class="p-3 bg-gray-50 rounded-lg border-l-4 border-gray-300 hidden">
                        <strong>Feedback:</strong> 
                        <span class="italic text-gray-600" id="modalFeedbackText"></span>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div id="actionButtons" class="flex flex-wrap gap-3 mt-6 pt-4 border-t border-gray-200">
                <button onclick="performAction('approve')" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg shadow transition">Approve</button>
                <button onclick="performAction('reject')" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-medium rounded-lg shadow transition">Reject</button>
                <button onclick="performAction('offline')" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg shadow transition">Offline Meeting</button>
            </div>

            <!-- Feedback Form -->
            <form method="POST" id="actionForm" class="hidden mt-4 p-4 bg-gray-50 rounded-lg border border-gray-200 space-y-3" onsubmit="return submitAction()">
                <input type="hidden" name="request_id" id="actionRequestId">
                <input type="hidden" name="action" id="actionType">

                <label for="feedback" class="block text-sm font-medium text-gray-700">Add Feedback (Optional)</label>
                <textarea name="feedback" id="feedback" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>

                <div class="flex justify-end gap-3">
                    <button type="button" onclick="cancelAction()" class="px-4 py-2 bg-gray-500 hover:bg-gray-600 text-white font-medium rounded-lg transition">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg shadow transition">Submit</button>
                </div>
            </form>
        </div>
    </div>

    

    <script>
        // Sync section when course changes
        function updateSection() {
            const courseSelect = document.getElementById('course_code');
            const sectionSelect = document.getElementById('section_name');
            const selectedOption = courseSelect.options[courseSelect.selectedIndex];
            const sectionValue = selectedOption.getAttribute('data-section');

            for (let i = 0; i < sectionSelect.options.length; i++) {
                if (sectionSelect.options[i].value === sectionValue) {
                    sectionSelect.selectedIndex = i;
                    break;
                }
            }
        }

        // Open modal with safe data parsing
        document.querySelectorAll('.detail-modal-btn').forEach(button => {
            button.addEventListener('click', function () {
                const request = JSON.parse(this.getAttribute('data-request'));
                openModal(request);
            });
        });

        function openModal(request) {
            // Fill fields safely
            document.getElementById('modalStudentName').textContent = request.student_name;
            document.getElementById('modalStudentId').textContent = request.student_id;
            document.getElementById('modalAbsentDate').textContent = request.absent_date;
            document.getElementById('modalCourseCode').textContent = request.course_code;
            document.getElementById('modalSectionName').textContent = request.section_name;
            document.getElementById('modalShortReason').textContent = request.short_reason;
            document.getElementById('modalDescription').textContent = request.description || 'No description provided.';
            document.getElementById('modalCreatedAt').textContent = request.created_at;
            document.getElementById('modalUpdatedAt').textContent = request.updated_at;

            // Status badge
            const statusEl = document.getElementById('modalStatus');
            const statusLower = request.request_status.toLowerCase();
            const statusClassMap = {
                pending: 'bg-yellow-100 text-yellow-800',
                approved: 'bg-green-100 text-green-800',
                rejected: 'bg-red-100 text-red-800',
                'need_offline_meeting': 'bg-blue-100 text-blue-800'
            };
            statusEl.className = 'font-medium px-2 py-1 rounded-full text-xs ' + (statusClassMap[statusLower] || 'bg-gray-100 text-gray-800');
            statusEl.textContent = request.request_status.replace(/_/g, ' ');

            // Proof link
            const proofLink = document.getElementById('modalProofLink');
            const noProof = document.getElementById('modalNoProof');
            if (request.proof_file) {
                proofLink.innerHTML = `<a href="${request.proof_file}" target="_blank" class="text-blue-600 hover:underline">View Document</a>`;
                noProof.style.display = 'none';
            } else {
                proofLink.style.display = 'none';
                noProof.style.display = 'inline';
            }

            // Feedback
            const feedbackDiv = document.getElementById('modalFeedback');
            const feedbackText = document.getElementById('modalFeedbackText');
            if (request.teacher_feedback) {
                feedbackText.textContent = request.teacher_feedback;
                feedbackDiv.classList.remove('hidden');
            } else {
                feedbackDiv.classList.add('hidden');
            }

            // Show/hide action buttons based on status
            const actionButtons = document.getElementById('actionButtons');
            const actionForm = document.getElementById('actionForm');
            if (request.request_status === 'Pending') {
                actionButtons.style.display = 'flex';
                actionForm.classList.add('hidden');
            } else {
                actionButtons.style.display = 'none';
                actionForm.classList.add('hidden');
            }

            // Set form values
            document.getElementById('actionRequestId').value = request.request_id;

            // Show modal
            const modal = document.getElementById('detailModal');
            const content = document.getElementById('modalContent');
            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.add('scale-100', 'opacity-100');
            }, 10);
        }

        function closeModal() {
            const modal = document.getElementById('detailModal');
            const content = document.getElementById('modalContent');
            content.classList.remove('scale-100', 'opacity-100');
            content.classList.add('scale-95', 'opacity-0');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }

        function performAction(action) {
            document.getElementById('actionType').value = action;
            document.getElementById('actionForm').classList.remove('hidden');
            document.getElementById('actionButtons').style.display = 'none';
        }

        function cancelAction() {
            document.getElementById('actionForm').classList.add('hidden');
            document.getElementById('actionButtons').style.display = 'flex';
        }

        function submitAction() {
            document.getElementById('actionForm').submit();
            return true;
        }

        // Close modal when clicking outside
        window.onclick = function(e) {
            const modal = document.getElementById('detailModal');
            if (e.target === modal) closeModal();
        };

        // Escape key closes modal
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') closeModal();
        });
    </script>
</body>
</html>