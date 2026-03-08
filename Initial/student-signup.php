<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

include '../connection.php';
session_start();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = trim($_POST['student_id']);
    $name = trim($_POST['name']);
    $department = trim($_POST['department']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $photo = $_FILES['photo'];

    $validation_errors = [];

    if (empty($student_id)) $validation_errors[] = 'Student ID is required';
    if (empty($name)) $validation_errors[] = 'Name is required';
    if (empty($department)) $validation_errors[] = 'Department is required';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $validation_errors[] = 'Invalid email format';
    if (strlen($password) < 8) $validation_errors[] = 'Password must be at least 8 characters';

    // Handle photo upload
    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
    $upload_dir = '../Image/Student/';
    $photo_path = '';

    if ($photo && $photo['error'] === 0) {
        $ext = strtolower(pathinfo($photo['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed_ext)) {
            $validation_errors[] = 'Only JPG, JPEG, PNG, GIF images are allowed.';
        } else {
            $new_filename = uniqid('student_', true) . '.' . $ext;
            $photo_path = $upload_dir . $new_filename;
            move_uploaded_file($photo['tmp_name'], $photo_path);
        }
    }

    if (empty($validation_errors)) {
        try {
            $stmt = $conn->prepare("SELECT student_id, email FROM students WHERE email = ? OR student_id = ?");
            $stmt->bind_param("ss", $email, $student_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $error = 'Email or Student ID already exists!';
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                $insert_stmt = $conn->prepare("INSERT INTO students 
                    (student_id, name, department, email, phone, password, photo) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)");
                $insert_stmt->bind_param("sssssss",
                    $student_id,
                    $name,
                    $department,
                    $email,
                    $phone,
                    $hashed_password,
                    $photo_path
                );

                if ($insert_stmt->execute()) {
                    $success = 'Registration submitted for admin approval!';
                    $_POST = array(); // Clear form data
                } else {
                    $error = 'Database error: ' . $insert_stmt->error;
                }

                $insert_stmt->close();
            }
            $stmt->close();
        } catch (Exception $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    } else {
        $error = implode('<br>', $validation_errors);
    }

    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Registration - TeachNTrack</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../Modal-css/modal.css">
    <style>
        /* Custom animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .animate-fadeInUp {
            animation: fadeInUp 0.5s ease-out;
        }
        
        .animate-fadeIn {
            animation: fadeIn 0.3s ease-out;
        }
        
        /* Custom modal styles for white theme */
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
            padding: 2.5rem;
            max-width: 400px;
            width: 90%;
            transform: scale(0.9);
            transition: transform 0.3s ease;
            text-align: center;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        
        .modal-overlay.active .modal-content {
            transform: scale(1);
        }
        
        .modal-icon {
            font-size: 4rem;
            margin-bottom: 1.5rem;
        }
        
        .modal-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 2rem;
        }
        
        .modal-btn {
            background: #10B981;
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 0.5rem;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }
        
        .modal-btn:hover {
            background: #059669;
        }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #9CA3AF;
            border-radius: 4px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #6B7280;
        }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-gray-50 via-white to-gray-100 flex flex-col">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg py-6 px-8 flex justify-between items-center">
        <div class="logo flex items-center space-x-3">
            <div class="w-10 h-10 bg-green-600 rounded-lg flex items-center justify-center text-white font-bold text-xl">
                TNT
            </div>
            <span class="text-gray-900 font-bold text-xl">TeachNTrack</span>
        </div>
        <div class="flex items-center space-x-8">
            <!-- Navigation Links -->
            <div class="space-x-4 md:space-x-6">
                <a href="../index.php" class="px-5 py-2.5 text-gray-700 font-medium text-lg rounded-full border border-gray-300 hover:border-green-500 hover:text-green-600 hover:bg-green-50 transition-all duration-300 hover:scale-105">
                    Home
                </a>
                <a href="../Initial/login.php" class="px-5 py-2.5 bg-green-600 text-white font-medium text-lg rounded-full shadow hover:shadow-lg hover:bg-green-500 transform hover:-translate-y-1 transition-all duration-300 active:scale-95">
                    Login
                </a>
            </div>
        </div>
    </nav>

    <!-- Registration Form -->
    <section class="flex flex-1 justify-center items-center p-6">
        <div class="bg-white shadow-2xl rounded-2xl p-8 w-full max-w-2xl animate-fadeInUp border border-gray-200">
            <div class="text-center mb-8">
                <h2 class="text-3xl text-gray-900 font-bold mb-2">🎓 Student Registration</h2>
                <p class="text-gray-600">Create your student account</p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded mb-6 animate-fadeIn">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="font-medium">Registration Error</p>
                            <p class="mt-1"><?= $error ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <form action="student-signup.php" method="POST" enctype="multipart/form-data" class="space-y-6" id="registrationForm">
                <!-- First Row -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label class="text-gray-900 font-medium flex items-center gap-1">
                            Student ID
                            <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="student_id" required value="<?= htmlspecialchars($_POST['student_id'] ?? '') ?>"
                               class="w-full px-4 py-3 rounded-lg bg-gray-50 border border-gray-300 text-gray-900 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all duration-200"
                               pattern="^[a-zA-Z0-9]+$" 
                               title="Student ID should contain only letters and numbers"
                               placeholder="e.g., 202311001">
                        <p class="text-xs text-gray-500 mt-1">Alphanumeric characters only</p>
                    </div>
                    <div class="space-y-2">
                        <label class="text-gray-900 font-medium flex items-center gap-1">
                            Full Name
                            <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="name" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                               class="w-full px-4 py-3 rounded-lg bg-gray-50 border border-gray-300 text-gray-900 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all duration-200"
                               pattern="^[a-zA-Z\s.]+$" 
                               title="Name should contain only letters, spaces, and dots"
                               placeholder="e.g., John Doe">
                    </div>
                </div>

                <!-- Second Row -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label class="text-gray-900 font-medium flex items-center gap-1">
                            Department
                            <span class="text-red-500">*</span>
                        </label>
                        <select name="department" required
                               class="w-full px-4 py-3 rounded-lg bg-gray-50 border border-gray-300 text-gray-900 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all duration-200 appearance-none">
                            <option value="" disabled selected>Select your department</option>
                            <option value="CSE" <?= (isset($_POST['department']) && $_POST['department'] == 'CSE') ? 'selected' : '' ?>>Computer Science & Engineering (CSE)</option>
                            <option value="BBA" <?= (isset($_POST['department']) && $_POST['department'] == 'BBA') ? 'selected' : '' ?>>Business Administration (BBA)</option>
                            <option value="Textile" <?= (isset($_POST['department']) && $_POST['department'] == 'Textile') ? 'selected' : '' ?>>Textile Engineering</option>
                            <option value="EEE" <?= (isset($_POST['department']) && $_POST['department'] == 'EEE') ? 'selected' : '' ?>>Electrical & Electronic Engineering (EEE)</option>
                            <option value="Civil" <?= (isset($_POST['department']) && $_POST['department'] == 'Civil') ? 'selected' : '' ?>>Civil Engineering</option>
                            <option value="Mechanical" <?= (isset($_POST['department']) && $_POST['department'] == 'Mechanical') ? 'selected' : '' ?>>Mechanical Engineering</option>
                            <option value="Pharmacy" <?= (isset($_POST['department']) && $_POST['department'] == 'Pharmacy') ? 'selected' : '' ?>>Pharmacy</option>
                            <option value="Architecture" <?= (isset($_POST['department']) && $_POST['department'] == 'Architecture') ? 'selected' : '' ?>>Architecture</option>
                        </select>
                    </div>
                    <div class="space-y-2">
                        <label class="text-gray-900 font-medium flex items-center gap-1">
                            Email Address
                            <span class="text-red-500">*</span>
                        </label>
                        <input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                               class="w-full px-4 py-3 rounded-lg bg-gray-50 border border-gray-300 text-gray-900 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all duration-200"
                               placeholder="student@example.com">
                    </div>
                </div>

                <!-- Third Row -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label class="text-gray-900 font-medium flex items-center gap-1">
                            Phone Number
                            <span class="text-red-500">*</span>
                        </label>
                        <input type="tel" name="phone" required value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                               class="w-full px-4 py-3 rounded-lg bg-gray-50 border border-gray-300 text-gray-900 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all duration-200"
                               pattern="^[0-9+\-\s\(\)]{10,15}$" 
                               title="Please enter a valid phone number (10-15 digits)"
                               placeholder="e.g., +8801XXXXXXXXX">
                    </div>
                    <div class="space-y-2">
                        <label class="text-gray-900 font-medium flex items-center gap-1">
                            Password
                            <span class="text-red-500">*</span>
                        </label>
                        <input type="password" name="password" required
                               class="w-full px-4 py-3 rounded-lg bg-gray-50 border border-gray-300 text-gray-900 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all duration-200"
                               pattern="^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,16}$"
                               title="Password must be 8-16 characters with at least one uppercase letter, one lowercase letter, one number, and one special character (@$!%*?&)"
                               placeholder="Enter a strong password">
                        <div class="text-xs text-gray-500 mt-1 space-y-1">
                            <div class="flex items-center gap-1">
                                <span id="length" class="text-red-500">• 8-16 characters</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <span id="uppercase" class="text-red-500">• One uppercase letter</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <span id="number" class="text-red-500">• One number</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <span id="special" class="text-red-500">• One special character (@$!%*?&)</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Photo Upload -->
                <div class="space-y-2">
                    <label class="text-gray-900 font-medium flex items-center gap-1">
                        Upload Photo
                        <span class="text-red-500">*</span>
                    </label>
                    <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center hover:border-green-400 transition-colors duration-200">
                        <input type="file" name="photo" accept="image/*" required
                               class="hidden" id="photoInput">
                        <label for="photoInput" class="cursor-pointer">
                            <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <p class="mt-2 text-sm text-gray-600">
                                <span class="font-medium text-green-600">Click to upload</span> or drag and drop
                            </p>
                            <p class="text-xs text-gray-500 mt-1">PNG, JPG, GIF up to 5MB</p>
                        </label>
                        <p id="fileName" class="mt-2 text-sm text-green-600 font-medium hidden"></p>
                    </div>
                </div>

                <!-- Terms and Submit -->
                <div class="space-y-4">
                    <div class="flex items-center">
                        <input type="checkbox" id="terms" required
                               class="h-4 w-4 text-green-600 focus:ring-green-500 border-gray-300 rounded">
                        <label for="terms" class="ml-2 block text-sm text-gray-700">
                            I agree to the <a href="#" class="text-green-600 hover:text-green-500 font-medium">Terms of Service</a> and <a href="#" class="text-green-600 hover:text-green-500 font-medium">Privacy Policy</a>
                        </label>
                    </div>
                    
                    <button type="submit" 
                            class="w-full py-3 rounded-lg font-bold bg-gradient-to-r from-green-600 to-emerald-600 text-white shadow-lg hover:shadow-xl transform hover:-translate-y-0.5 transition-all duration-300 flex items-center justify-center gap-2 group">
                        <svg class="w-5 h-5 group-hover:rotate-12 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                        </svg>
                        <span>Register as Student</span>
                    </button>
                </div>
            </form>

            <div class="mt-8 pt-6 border-t border-gray-200 text-center">
                <p class="text-gray-600">
                    Already have an account? 
                    <a href="../Initial/login.php" class="text-green-600 font-medium hover:text-green-500 transition-colors duration-200 inline-flex items-center gap-1">
                        Login here
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path>
                        </svg>
                    </a>
                </p>
            </div>
        </div>
    </section>

    <!-- Success Modal -->
    <div class="modal-overlay" id="successModal">
        <div class="modal-content">
            <div class="modal-icon">✅</div>
            <h3 class="modal-title">Registration submitted for admin approval!</h3>
            <p class="text-gray-600 mb-4">Your registration has been received and is pending admin approval. You will be notified via email once approved.</p>
            <button class="modal-btn" id="modalOkBtn">OK</button>
        </div>
    </div>

    <script>
        // File upload preview
        document.getElementById('photoInput').addEventListener('change', function(e) {
            const fileName = document.getElementById('fileName');
            if (this.files.length > 0) {
                fileName.textContent = 'Selected: ' + this.files[0].name;
                fileName.classList.remove('hidden');
            } else {
                fileName.classList.add('hidden');
            }
        });

        // Password validation indicators
        document.querySelector('input[name="password"]').addEventListener('input', function(e) {
            const password = e.target.value;
            
            // Length validation
            document.getElementById('length').className = 
                password.length >= 8 && password.length <= 16 ? 'text-green-500' : 'text-red-500';
            
            // Uppercase validation
            document.getElementById('uppercase').className = 
                /[A-Z]/.test(password) ? 'text-green-500' : 'text-red-500';
            
            // Number validation
            document.getElementById('number').className = 
                /\d/.test(password) ? 'text-green-500' : 'text-red-500';
            
            // Special character validation
            document.getElementById('special').className = 
                /[@$!%*?&]/.test(password) ? 'text-green-500' : 'text-red-500';
        });

        // Form validation
        document.getElementById('registrationForm').addEventListener('submit', function(e) {
            const passwordInput = document.querySelector('input[name="password"]');
            const password = passwordInput.value;
            
            // Check password requirements
            const hasUpperCase = /[A-Z]/.test(password);
            const hasLowerCase = /[a-z]/.test(password);
            const hasNumber = /\d/.test(password);
            const hasSpecialChar = /[@$!%*?&]/.test(password);
            const isLengthValid = password.length >= 8 && password.length <= 16;
            
            if (!hasUpperCase || !hasLowerCase || !hasNumber || !hasSpecialChar || !isLengthValid) {
                e.preventDefault();
                // Show error message
                const errorDiv = document.createElement('div');
                errorDiv.className = 'bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded mb-6 animate-fadeIn';
                errorDiv.innerHTML = `
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="font-medium">Password Requirements Not Met</p>
                            <p class="mt-1">Please ensure your password meets all requirements above.</p>
                        </div>
                    </div>
                `;
                
                // Insert error before form
                const form = document.getElementById('registrationForm');
                form.parentNode.insertBefore(errorDiv, form);
                
                // Scroll to error
                errorDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
                passwordInput.focus();
            }
        });
        
        // Show modal on success
        <?php if ($success): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('successModal');
            const okBtn = document.getElementById('modalOkBtn');
            
            // Show modal with delay for animation
            setTimeout(() => {
                modal.classList.add('active');
            }, 100);
            
            // Handle OK button click
            okBtn.addEventListener('click', function() {
                modal.classList.remove('active');
                // Redirect to home page after closing modal
                setTimeout(() => {
                    window.location.href = '../index.php';
                }, 300);
            });
            
            // Close modal when clicking outside
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.classList.remove('active');
                    setTimeout(() => {
                        window.location.href = '../index.php';
                    }, 300);
                }
            });
            
            // Close with Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal.classList.contains('active')) {
                    modal.classList.remove('active');
                    setTimeout(() => {
                        window.location.href = '../index.php';
                    }, 300);
                }
            });
        });
        <?php endif; ?>
        
        // Drag and drop for file upload
        const dropArea = document.querySelector('.border-dashed');
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropArea.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        ['dragenter', 'dragover'].forEach(eventName => {
            dropArea.addEventListener(eventName, highlight, false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            dropArea.addEventListener(eventName, unhighlight, false);
        });
        
        function highlight() {
            dropArea.classList.add('border-green-400', 'bg-green-50');
        }
        
        function unhighlight() {
            dropArea.classList.remove('border-green-400', 'bg-green-50');
        }
        
        dropArea.addEventListener('drop', handleDrop, false);
        
        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            const input = document.getElementById('photoInput');
            
            input.files = files;
            
            // Trigger change event
            const event = new Event('change');
            input.dispatchEvent(event);
        }
    </script>
    
    <?php include '../footer.php'; ?>
</body>
</html>