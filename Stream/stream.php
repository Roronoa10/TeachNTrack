<?php
require_once '../connection.php';
require_once '../auth.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Authentication check
if ($_SESSION['user_type'] == 'teacher') {
    require_teacher_auth();
} else {
    require_student_auth();
}

// Get and validate course parameters
$course_code = $_GET['course_code'] ?? '';
$section_name = $_GET['section_name'] ?? '';

if (empty($course_code) || empty($section_name)) {
    header("Location: ../" . $_SESSION['user_type'] . "_dashboard.php");
    exit;
}

// Fetch course details from database
$course_query = $conn->prepare("
    SELECT course_name FROM courses WHERE course_code = ?
");
$course_query->bind_param("s", $course_code);
$course_query->execute();
$course_result = $course_query->get_result();
$course = $course_result->fetch_assoc();

if (!$course) {
    header("Location: ../" . $_SESSION['user_type'] . "_dashboard.php?error=course_not_found");
    exit;
}



// Get user info
$user_info = json_decode(file_get_contents("http://localhost/Student_Wall/Data/user_info.php?action=user_info&id=".$_SESSION['user_id']."&type=".$_SESSION['user_type']), true);
$user = $user_info['success'] ? $user_info['data'] : null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Classroom - <?php echo htmlspecialchars($course['course_name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<?php include '../nav.php'; ?>
</head>
<body class="min-h-screen bg-gradient-to-br from-green-50 via-white to-emerald-50 flex flex-col transition-colors duration-500" id="body">


    <!-- Main Content -->
    <div class="flex-1 flex flex-col md:flex-row p-6">
        <!-- Left Sidebar -->
        <div class="w-full md:w-1/4 mb-8 md:mb-0 md:mr-8">
            <div class="bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp">
                <h2 class="text-2xl font-bold text-center text-green-600 mb-6">Course Details</h2>
                
                <div class="bg-green-50 rounded-xl p-4 mb-6 border border-green-100">
                    <h3 class="font-semibold text-gray-800 mb-2">Course</h3>
                    <p class="text-gray-700 font-medium"><?php echo htmlspecialchars($course['course_name']); ?></p>
                    <p class="text-sm text-gray-500 mt-1"><?php echo htmlspecialchars($course_code); ?> - <?php echo htmlspecialchars($section_name); ?></p>
                </div>
                
                <div class="bg-blue-50 rounded-xl p-4 border border-blue-100">
                    <h3 class="font-semibold text-gray-800 mb-2">Your Role</h3>
                    <p class="text-gray-700 font-medium capitalize"><?php echo htmlspecialchars($_SESSION['user_type']); ?></p>
                    <?php if ($_SESSION['user_type'] == 'teacher'): ?>
                        <p class="text-sm text-blue-600 mt-1">You can create and manage posts</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="mt-6 bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp" style="animation-delay: 0.2s;">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Quick Actions</h3>
                
                <button onclick="location.href='../class.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'" 
                        class="w-full py-3 rounded-xl font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 shadow-md transition transform hover:-translate-y-1 btn-hover mb-3">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Class
                </button>
                
                <button onclick="window.location.reload()"
                        class="w-full py-3 px-4 text-center rounded-xl font-medium bg-sky-100 hover:bg-sky-200 text-sky-800 shadow-sm transition transform hover:-translate-y-1">
                    <i class="fas fa-sync mr-2"></i> Refresh
                </button>
            </div>
        </div>
        
        <!-- Main Classroom Content -->
        <div class="w-full md:w-3/4">
            <div class="bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp">
                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-3xl font-bold text-green-600">Classroom - <?php echo htmlspecialchars($course['course_name']); ?></h1>
                    <div class="flex items-center space-x-2">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                            <i class="fas fa-chalkboard-teacher mr-1"></i> <?php echo htmlspecialchars($section_name); ?>
                        </span>
                    </div>
                </div>
                
                <!-- Create Post Form -->
                <div class="bg-gray-50 rounded-xl p-6 mb-8 border border-gray-100">
                    <h2 class="text-xl font-bold text-gray-800 mb-4">Create New Post</h2>
                    
                    <form id="post-form" enctype="multipart/form-data" class="space-y-4">
                        <input type="hidden" name="course_code" value="<?php echo htmlspecialchars($course_code); ?>">
                        <input type="hidden" name="section_name" value="<?php echo htmlspecialchars($section_name); ?>">
                        
                        <div>
                            <label for="title" class="block text-sm font-medium text-gray-700 mb-2">Title *</label>
                            <input type="text" id="title" name="title" required 
                                   class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-green-500 transition form-control">
                        </div>
                        
                        <div>
                            <label for="content" class="block text-sm font-medium text-gray-700 mb-2">Content</label>
                            <textarea id="content" name="content" rows="4" 
                                      class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-green-500 transition form-control"
                                      placeholder="Share your thoughts, announcements, or questions..."></textarea>
                        </div>
                        
                        <div>
                            <label for="attachment" class="block text-sm font-medium text-gray-700 mb-2">Attachment</label>
                            <div class="flex items-center">
                                <input type="file" id="attachment" name="attachment" 
                                       class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-green-50 file:text-green-700 hover:file:bg-green-100 transition">
                            </div>
                        </div>
                        
                        <div class="flex items-center">
                            <input type="checkbox" id="allow_comments" name="allow_comments" checked class="h-5 w-5 text-green-600 focus:ring-green-500 border-gray-300 rounded">
                            <label for="allow_comments" class="ml-2 block text-sm text-gray-700">
                                Allow comments on this post
                            </label>
                        </div>
                        
                        <?php if ($_SESSION['user_type'] == 'teacher'): ?>
                        <div class="flex items-center">
                            <input type="checkbox" id="is_pinned" name="is_pinned" class="h-5 w-5 text-green-600 focus:ring-green-500 border-gray-300 rounded">
                            <label for="is_pinned" class="ml-2 block text-sm text-gray-700">
                                Pin this post (will appear at the top)
                            </label>
                        </div>
                        <?php endif; ?>
                        
                        <div class="flex justify-end">
                            <button type="submit" 
                                    class="px-6 py-3 rounded-lg font-bold bg-green-600 hover:bg-green-700 text-white shadow-lg transition transform hover:-translate-y-1 btn-hover">
                                <i class="fas fa-paper-plane mr-2"></i> Post
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Success Message Container -->
<div id="success-message" class="hidden fixed bottom-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 animate-fadeInUp">
    <i class="fas fa-check-circle mr-2"></i> Post created successfully!
</div>

            </div>
        </div>
    </div>

    

    
    <!-- Custom JavaScript -->
    <script>
    // Handle post submission
    document.addEventListener('DOMContentLoaded', function() {
        const postForm = document.getElementById('post-form');
        if (postForm) {
            postForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                formData.append('action', 'create_post');
                
                // Show loading state
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Posting...';
                submitBtn.disabled = true;
                
                fetch('stream_handler.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                    
                    if (data.success) {
                        // Reset form
                        this.reset();
                        
                        // Show success message
                        const successMessage = document.getElementById('success-message');
                        successMessage.classList.remove('hidden');
                        
                        setTimeout(() => {
                            successMessage.classList.add('hidden');
                        }, 3000);
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                    alert('Network error occurred. Please try again.');
                    console.error('Error:', error);
                });
            });
        }
    });
    </script>

    
</body>
</html>