<?php
session_start();
include '../connection.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    try {
        $stmt = $conn->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();
            if (password_verify($password, $admin['password'])) {
                $_SESSION['admin_logged_in'] = true;
                header("Location: admin_dashboard.php");
                exit;
            }
        }
        $error = "Invalid credentials!";
    } catch (Exception $e) {
        $error = "Database error: " . $e->getMessage();
    }
    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Student Wall</title>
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
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-green-50 via-white to-emerald-50 flex flex-col transition-colors duration-500" id="body">
    <!-- Navigation -->
    <nav class="bg-white border-b border-gray-200 py-4 px-6 sticky top-0 z-50 transition-all duration-300 shadow-sm" id="nav">
        <div class="max-w-7xl mx-auto flex justify-between items-center">
            <a href="../index.php"><div class="logo flex items-center space-x-3">
                <div class="w-10 h-10 bg-green-600 rounded-lg flex items-center justify-center text-white font-bold text-xl">
                    SW
                </div>
                <span class="text-gray-800 font-bold text-xl">Student Wall</span>
            </div></a>
            <div class="nav-links flex items-center space-x-8">
                <a href="../index.php" class="px-5 py-2.5 text-white font-medium text-lg rounded-full border border-white/30 backdrop-blur-sm hover:border-white/60 hover:bg-white/10 transition-all duration-300 hover:scale-105 hover:shadow-lg">
                    Home
                </a>
                <a href="admin_login.php" class="px-5 py-2.5 bg-green-500 via-emerald-500 to-teal-500 text-white font-medium text-lg rounded-full shadow-lg hover:shadow-xl hover:from-green-400 hover:via-emerald-400 hover:to-teal-400 transform hover:-translate-y-1 transition-all duration-300 active:scale-95 group">
                    <span class="relative">Login
                        <span class="absolute -bottom-1 left-0 w-0 h-0.5 bg-white/60 group-hover:w-full transition-all duration-300"></span>
                    </span>
                </a>
                <!-- Theme Toggle Button -->
                <button id="themeToggle" class="p-2 rounded-full bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" id="themeIcon">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </button>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col md:flex-row">
        <!-- Left Side - Information Panel -->
        <div class="w-full md:w-1/2 bg-white-600 to-emerald-700 text-white p-8 pl-40 flex flex-col justify-center">
            <div class="mb-8">
                <h1 class="text-4xl md:text-7xl text-green-600 font-bold mb-4 animate-fadeInUp">Student Wall</h1>
                <p class="text-xl text-green-600 font-bold opacity-90 mb-6 animate-fadeInUp" style="animation-delay: 0.0s;">
                    Bridging the gap between teachers and students
                </p>
            </div>
        </div>

        <!-- Right Side - Admin Login Form -->
        <div class="w-full md:w-1/2 flex items-center justify-center p-8">
            <div class="bg-white rounded-2xl shadow-2xl p-8 w-full max-w-md animate-fadeInUp">
                <h1 class="text-3xl font-bold text-center mb-6 text-green-600">Admin Dashboard Login</h1>
                <p class="text-center text-gray-600 mb-8">Please enter your credentials to access the admin panel</p>
                
                <?php if ($error): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" class="space-y-6">
                    <div>
                        <label for="username" class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                        <input type="text" id="username" name="username" required 
                               class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-green-500 transition"
                               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                    </div>
                    
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                        <input type="password" id="password" name="password" required 
                               class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-green-500 transition">
                    </div>
                    
                    <button type="submit" class="w-full py-3 rounded-lg font-bold bg-green-600 hover:bg-green-700 text-white shadow-lg transition transform hover:-translate-y-1 btn-hover">
                        Login to Admin Panel
                    </button>
                </form>
                
                <div class="mt-8 text-center">
                    <p class="text-gray-600 mb-2">Not an admin?</p>
                    <a href="../index.php#cta-section" class="text-green-600 font-medium hover:text-green-700 transition">Return to Student Wall</a>
                </div>
                
                <div class="mt-6 text-center">
                    <a href="../Initial/login.php" class="text-gray-500 hover:text-green-600 transition">Teacher/Student Login</a>
                </div>
            </div>
        </div>
    </div>

   

    <!-- Theme toggle script -->
    <script src="../theme-toggle.js"></script>
    
</body>
</html>