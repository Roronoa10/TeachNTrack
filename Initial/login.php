<?php
// login.php in Initial folder
session_start();
include '../connection.php';

// Check if user is already logged in
if (isset($_SESSION['user_type'])) {
    // Redirect to appropriate dashboard
    $dashboard_path = '';
    switch($_SESSION['user_type']) {
        case 'teacher':
            $dashboard_path = '/Student_Wall/Teacher/teacher_dashboard.php';
            break;
        case 'student':
            $dashboard_path = '/Student_Wall/Student/student_dashboard.php';
            break;
    }
    header("Location: $dashboard_path");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $user_type = $_POST['user_type']; // teacher or student only

    try {
        $table = ($user_type == 'teacher') ? 'teachers' : 'students';
        $id_field = $user_type . '_id';
        
        $stmt = $conn->prepare("SELECT * FROM $table WHERE (email = ? OR $id_field = ?) AND approved = 1");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_type'] = $user_type;
            $_SESSION['user_id'] = $user[$id_field];
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['photo'] = $user['photo'] ?? '';
            
            $dashboard_path = ($user_type == 'teacher') 
                ? '/Student_Wall/Teacher/teacher_dashboard.php' 
                : '/Student_Wall/Student/student_dashboard.php';
            
            header("Location: $dashboard_path");
            exit;
        }

        $error = "Invalid credentials or account not approved!";
    } catch (Exception $e) {
        $error = "Database error: ".$e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Student Wall</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @keyframes fadeInUp {
            0% { opacity: 0; transform: translateY(30px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        
        .animate-fadeInUp {
            animation: fadeInUp 0.8s ease-out;
        }
        
        @keyframes modalSlide {
            0% { opacity: 0; transform: scale(0.8); }
            100% { opacity: 1; transform: scale(1); }
        }
        
        .modal-content {
            animation: modalSlide 0.3s ease-out;
        }
        
        .btn-hover {
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .btn-hover::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }
        
        .btn-hover:hover::before {
            left: 100%;
        }
        
        .floating {
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-green-50 via-white to-emerald-50 flex flex-col transition-colors duration-500" id="body">
    

    <!-- Main Content -->
    <div class="flex-1 flex flex-col md:flex-row">
        <!-- Left Side - Information Panel -->
        <div class="w-full md:w-1/2 bg-white-600 to-emerald-700 text-white p-8 pl-40 flex flex-col justify-center">

            <div class="mb-8">
                <h1 class="text-4xl md:text-7xl text-green-600 font-bold mb-4 animate-fadeInUp">Teach N Track</h1>
                <p class="text-xl text-green-600  font-bold opacity-90 mb-6 animate-fadeInUp" style="animation-delay: 0.0s;">
                    Bridging the gap between teachers and students
                </p>
               
            </div>
            
            
        </div>

        <!-- Right Side - Login Form -->
        <div class="w-full md:w-1/2 flex items-center justify-center p-8">
            <div class="bg-white rounded-2xl shadow-2xl p-8 w-full max-w-md animate-fadeInUp">
                <h1 class="text-3xl font-bold text-center mb-6 text-green-600">Welcome to Teach N Track</h1>
                <p class="text-center text-gray-600 mb-8">Please select your login option</p>
                
                <div class="space-y-4">
                    <button type="button" onclick="openModal('teacher')" class="w-full py-4 rounded-xl font-bold bg-green-600 hover:bg-green-700 text-white shadow-lg transition transform hover:-translate-y-1 btn-hover floating">
                        <i class="fas fa-chalkboard-teacher mr-3"></i> Teacher Login
                    </button>
                    <button type="button" onclick="openModal('student')" class="w-full py-4 rounded-xl font-bold bg-white hover:bg-gray-50 text-green-600 border border-green-600 shadow-lg transition transform hover:-translate-y-1 btn-hover floating" style="animation-delay: 0.3s;">
                        <i class="fas fa-user-graduate mr-3"></i> Student Login
                    </button>
                </div>
                
                <div class="mt-8 text-center">
                    <p class="text-gray-600 mb-2">Not registered yet?</p>
                    <a href="../index.php#cta-section" class="text-green-600 font-medium hover:text-green-700 transition">Sign Up Now</a>
                </div>
                
                <div class="mt-6 text-center">
                    <a href="../Admin/admin_login.php" class="text-gray-500 hover:text-green-600 transition">Admin Login</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Teacher Login Modal -->
    <div id="teacherModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-xl p-8 w-full max-w-md mx-4 modal-content">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold text-green-600">Teacher Login</h2>
                <button onclick="closeModal('teacher')" class="text-gray-500 hover:text-gray-700 text-2xl">&times;</button>
            </div>
            
            <?php if ($error && ($_POST['user_type'] ?? '') == 'teacher'): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="user_type" value="teacher">
                <div>
                    <label for="teacher-username" class="block text-sm font-medium text-gray-700 mb-2">Email or Teacher ID</label>
                    <input type="text" id="teacher-username" name="username" required class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-green-500 transition">
                </div>
                <div>
                    <label for="teacher-password" class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                    <input type="password" id="teacher-password" name="password" required class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-green-500 transition">
                </div>
                <button type="submit" class="w-full py-3 rounded-lg font-bold bg-green-600 hover:bg-green-700 text-white shadow-lg transition transform hover:-translate-y-1">
                    Login
                </button>
            </form>
            
            <div class="mt-4 text-center">
                <button onclick="closeModal('teacher')" class="text-gray-500 hover:text-green-600 transition">Cancel</button>
            </div>
        </div>
    </div>

    <!-- Student Login Modal -->
    <div id="studentModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-xl p-8 w-full max-w-md mx-4 modal-content">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold text-green-600">Student Login</h2>
                <button onclick="closeModal('student')" class="text-gray-500 hover:text-gray-700 text-2xl">&times;</button>
            </div>
            
            <?php if ($error && ($_POST['user_type'] ?? '') == 'student'): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="user_type" value="student">
                <div>
                    <label for="student-username" class="block text-sm font-medium text-gray-700 mb-2">Email or Student ID</label>
                    <input type="text" id="student-username" name="username" required class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-green-500 transition">
                </div>
                <div>
                    <label for="student-password" class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                    <input type="password" id="student-password" name="password" required class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-green-500 transition">
                </div>
                <button type="submit" class="w-full py-3 rounded-lg font-bold bg-green-600 hover:bg-green-700 text-white shadow-lg transition transform hover:-translate-y-1">
                    Login
                </button>
            </form>
            
            <div class="mt-4 text-center">
                <button onclick="closeModal('student')" class="text-gray-500 hover:text-green-600 transition">Cancel</button>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-6 px-6 mt-auto transition-all duration-500">
        <div class="max-w-7xl mx-auto text-center">
            <p class="text-gray-400">© <?php echo date('Y'); ?> Student Wall. All rights reserved.</p>
        </div>
    </footer>

    <!-- Theme toggle script -->
    <script src="../theme-toggle.js"></script>
    
    <!-- Modal JavaScript -->
    <script>
        // Modal functions
        function openModal(type) {
            document.getElementById(type + 'Modal').classList.remove('hidden');
            document.getElementById(type + 'Modal').classList.add('flex');
        }
        
        function closeModal(type) {
            document.getElementById(type + 'Modal').classList.add('hidden');
            document.getElementById(type + 'Modal').classList.remove('flex');
        }
        
        // Close modal when clicking outside
        window.addEventListener('click', function(event) {
            if (event.target.classList.contains('bg-black')) {
                document.getElementById('teacherModal').classList.add('hidden');
                document.getElementById('teacherModal').classList.remove('flex');
                document.getElementById('studentModal').classList.add('hidden');
                document.getElementById('studentModal').classList.remove('flex');
            }
        });
        
        // Open modal if there was an error
        <?php if ($error && isset($_POST['user_type'])): ?>
            document.addEventListener('DOMContentLoaded', function() {
                openModal('<?= $_POST["user_type"] ?>');
            });
        <?php endif; ?>
    </script>
</body>
</html>