<?php
// Ensure user is logged in and data is available
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_type'], ['teacher', 'student'])) {
    header("Location: login.php");
    exit;
}

$user_type = $_SESSION['user_type'];
$user_name = $_SESSION['name'] ?? 'User';
$user_photo = $_SESSION['photo'] ?? '';

// Build correct photo path based on user type
$photo_path = '';
if ($user_photo && file_exists($_SERVER['DOCUMENT_ROOT'] . "/Student_Wall/Image/" . ucfirst($user_type) . "/" . basename($user_photo))) {
    $photo_path = "/Student_Wall/Image/" . ucfirst($user_type) . "/" . basename($user_photo);
} else {
    // Fallback: Show initial letter if no photo
    $photo_path = false;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Navigation</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
        :root {
            --primary: #10b981;
            --primary-dark: #059669;
            --primary-light: #a7f3d0;
            --secondary: #ecfdf5;
            --accent: #06d6a0;
            --text: #1f2937;
            --text-light: #6b7280;
        }
        
        .nav-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1000;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.15);
            transition: all 0.4s ease;
        }
        
        .nav-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0.8rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.68, -0.55, 0.27, 1.55);
        }
        
        .logo:hover {
            transform: translateY(-2px);
        }
        
        .logo-icon {
            width: 42px;
            height: 42px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.25rem;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.4);
            transition: all 0.3s ease;
        }
        
        .logo:hover .logo-icon {
            transform: rotate(10deg) scale(1.1);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.6);
        }
        
        .logo-text {
            font-size: 1.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            position: relative;
        }
        
        .logo-text::after {
            content: '';
            position: absolute;
            bottom: -4px;
            left: 0;
            width: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            border-radius: 2px;
            transition: width 0.5s ease;
        }
        
        .logo:hover .logo-text::after {
            width: 100%;
        }
        
        .nav-links {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        
        .nav-link {
            position: relative;
            padding: 0.6rem 1.2rem;
            font-weight: 500;
            text-decoration: none;
            border-radius: 50px;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.68, -0.55, 0.27, 1.55);
            z-index: 1;
        }
        
        .nav-link::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            opacity: 0;
            border-radius: 50px;
            transition: all 0.4s ease;
            z-index: -1;
        }
        
        .nav-link:hover {
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3);
        }
        
        .nav-link:hover::before {
            opacity: 1;
        }
        
        .nav-link i {
            margin-right: 0.5rem;
            transition: transform 0.3s ease;
        }
        
        .nav-link:hover i {
            transform: translateY(-2px) rotate(10deg);
        }
        
        .nav-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            border-radius: 2px;
            transition: all 0.4s ease;
            transform: translateX(-50%);
        }
        
        .nav-link:hover::after {
            width: 70%;
        }
        
        /* User Profile Section with Enhanced Dropdown */
        .user-profile {
            position: relative;
            margin-left: 1rem;
        }
        
        .profile-trigger {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.5rem 1rem;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50px;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.4s ease;
            cursor: pointer;
        }
        
        .profile-trigger:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(16, 185, 129, 0.2);
        }
        
        .user-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1rem;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.3);
            transition: all 0.3s ease;
            overflow: hidden;
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
        }
        
        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
        }
        
        .profile-trigger:hover .user-avatar {
            transform: scale(1.1) rotate(5deg);
        }
        
        .user-details {
            display: flex;
            flex-direction: column;
        }
        
        .user-name {
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--text);
        }
        
        .user-role {
            font-size: 0.75rem;
            color: var(--text-light);
            text-transform: capitalize;
        }
        
        .dropdown-arrow {
            transition: transform 0.4s cubic-bezier(0.68, -0.55, 0.27, 1.55);
        }
        
        .user-profile.active .dropdown-arrow {
            transform: rotate(180deg);
        }
        
        .profile-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            width: 220px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            padding: 0.5rem;
            margin-top: 0.75rem;
            opacity: 0;
            visibility: hidden;
            transform: translateY(10px);
            transition: all 0.4s cubic-bezier(0.68, -0.55, 0.27, 1.55);
            z-index: 1001;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .user-profile.active .profile-dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        .dropdown-item {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            border-radius: 12px;
            color: var(--text);
            text-decoration: none;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .dropdown-item:hover {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--secondary) 100%);
            color: var(--primary-dark);
            transform: translateX(5px);
        }
        
        .dropdown-item i {
            width: 20px;
            margin-right: 0.75rem;
            color: var(--primary);
            transition: all 0.3s ease;
        }
        
        .dropdown-item:hover i {
            transform: scale(1.2);
            color: var(--primary-dark);
        }
        
        .dropdown-divider {
            height: 1px;
            background: rgba(0, 0, 0, 0.1);
            margin: 0.25rem 0;
        }
        
        .mobile-menu-btn {
            display: none;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            cursor: pointer;
            transition: all 0.4s ease;
        }
        
        .mobile-menu-btn:hover {
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
        }
        
        .mobile-menu-btn span {
            width: 24px;
            height: 2px;
            background: var(--text);
            margin: 2px 0;
            transition: all 0.3s ease;
            border-radius: 2px;
        }
        
        .mobile-menu-btn:hover span {
            background: white;
        }
        
        /* Animation for the navigation bar on scroll */
        .nav-container.scrolled {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(30px);
            -webkit-backdrop-filter: blur(30px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            padding: 0.2rem 0;
        }
        
        /* Responsive design */
        @media (max-width: 968px) {
            .nav-links {
                position: fixed;
                top: 70px;
                left: 0;
                width: 100%;
                flex-direction: column;
                background: rgba(255, 255, 255, 0.95);
                backdrop-filter: blur(30px);
                -webkit-backdrop-filter: blur(30px);
                padding: 1rem;
                gap: 1rem;
                transform: translateY(-100%);
                opacity: 0;
                visibility: hidden;
                transition: all 0.4s ease;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            }
            
            .nav-links.active {
                transform: translateY(0);
                opacity: 1;
                visibility: visible;
            }
            
            .mobile-menu-btn {
                display: flex;
            }
            
            .user-profile {
                margin-top: 1rem;
                width: 100%;
            }
            
            .profile-trigger {
                width: 100%;
                justify-content: space-between;
            }
            
            .profile-dropdown {
                position: static;
                width: 100%;
                margin-top: 0.5rem;
                box-shadow: none;
                transform: none;
                display: none;
            }
            
            .user-profile.active .profile-dropdown {
                display: block;
                opacity: 1;
                visibility: visible;
            }
        }
        
        /* Pulse animation for special elements */
        @keyframes pulse {
            0% {
                transform: scale(1);
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            }
            70% {
                transform: scale(1.05);
                box-shadow: 0 0 0 10px rgba(16, 185, 129, 0);
            }
            100% {
                transform: scale(1);
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
            }
        }
        
        .pulse-effect {
            animation: pulse 2s infinite;
        }
        
        /* Floating animation */
        @keyframes float {
            0% {
                transform: translateY(0px);
            }
            50% {
                transform: translateY(-5px);
            }
            100% {
                transform: translateY(0px);
            }
        }
        
        .float-effect {
            animation: float 3s ease-in-out infinite;
        }

        /* Tailwind utility classes for layout */
        .tailwind-body {
            background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 50%, #d1fae5 100%);
            min-height: 100vh;
            padding-top: 80px;
        }
    </style>
</head>
<body class="tailwind-body">
    <!-- Premium Navigation Bar -->
    <nav class="nav-container" id="navContainer">
        <div class="nav-content">
            <!-- Back Button -->
            <div class="back-btn mr-4 cursor-pointer flex items-center justify-center w-10 h-10 rounded-full text-white shadow-md transition hover:scale-110" onclick="history.back()" style="background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);">
                <i class="fas fa-arrow-left"></i>
            </div>

           <!-- Logo -->
<div class="logo" 
     onclick="window.location.href='<?php echo (strtolower($_SESSION['user_type']) === 'teacher') 
     ? "../Teacher/teacher_dashboard.php" 
     : "../Student/student_dashboard.php"; ?>'">

    <div class="logo-icon float-effect">TNT</div>
    <div class="logo-text">TeachNTrack</div>
</div>

            
            <!-- Navigation Links -->
            <div class="nav-links" id="navLinks">
                <a href="/Student_Wall/<?php echo ucfirst($_SESSION['user_type'] ?? 'Student'); ?>/<?php echo $_SESSION['user_type'] ?? 'student'; ?>_dashboard.php" class="nav-link">
                    <i class="fas fa-home"></i> Home
                </a>
                <a href="/Student_Wall/Course/manage_course.php" class="nav-link">
                    <i class="fas fa-book"></i> Classes
                </a>
                <a href="/Student_Wall/<?php 
                    $userType = $_SESSION['user_type'] ?? 'student'; 
                    echo ucfirst($userType) . "/" . strtolower($userType) . "_schedule.php"; 
                ?>" class="nav-link">
                    <i class="fas fa-calendar"></i> Schedule
                </a>
                <a href="/Student_Wall/Messege/messege_courses.php" class="nav-link">
                    <i class="fas fa-envelope"></i> Messages
                </a>
                
                <!-- User Profile with Enhanced Dropdown -->
                <div class="user-profile" id="userProfile">
                    <div class="profile-trigger">
                        <div class="user-avatar">
                            <?php if ($photo_path): ?>
                                <img src="<?php echo htmlspecialchars($photo_path); ?>" alt="User Avatar">
                            <?php else: ?>
                                <?php 
                                    $initial = isset($_SESSION['user_name']) ? strtoupper(substr($_SESSION['user_name'], 0, 1)) : 'U';
                                    echo $initial;
                                ?>
                            <?php endif; ?>
                        </div>
                        <div class="user-details">
                            <div class="user-name"><?php echo htmlspecialchars($user_name); ?></div>
                            <div class="user-role"><?php echo htmlspecialchars($user_type); ?></div>
                        </div>
                        <div class="dropdown-arrow">
                            <i class="fas fa-chevron-down"></i>
                        </div>
                    </div>
                    
                    <div class="profile-dropdown">
                
                        <?php if (strtolower($user_type) === 'teacher'): ?>
    <a href="../Teacher/my_account.php" class="dropdown-item">
        <i class="fas fa-user-circle"></i>
        <span>My Account</span>
    </a>
<?php else: ?>
    <a href="../Student/my_account.php" class="dropdown-item">
        <i class="fas fa-user-circle"></i>
        <span>My Account</span>
    </a>
<?php endif; ?>

                        <div class="dropdown-divider"></div>
                        <a href="../Initial/logout.php" class="dropdown-item">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Logout</span>
                        </a>
                    </div>
                </div>
                
                <!-- Notification Bell -->
                <a href="../Notifications/notifications.php" class="relative text-gray-700 hover:text-green-600 mx-3">
                    <div class="relative">
                        <i class="fas fa-bell text-xl"></i>
                        <?php
                        // Default unread count
                        $unread_count = 0;

                        if (isset($_SESSION['user_id']) && isset($_SESSION['user_type'])) {
                            $user_id = $_SESSION['user_id'];
                            $user_role = strtolower($_SESSION['user_type']);

                            // Query to count unread notifications
                            $count_stmt = $conn->prepare("SELECT COUNT(*) as unread_count FROM notifications WHERE user_id = ? AND LOWER(role) = ? AND is_read = 0");
                            $count_stmt->bind_param("ss", $user_id, $user_role);
                            $count_stmt->execute();
                            $result = $count_stmt->get_result();
                            $unread_data = $result->fetch_assoc();
                            $unread_count = $unread_data['unread_count'] ?? 0;
                            $count_stmt->close();
                        }

                        // Show badge only if unread_count > 0
                        if ($unread_count > 0): ?>
                            <span class="absolute -top-1 -right-2 bg-red-500 text-white text-xs font-bold rounded-full px-1.5 py-0.5">
                                <?php echo $unread_count; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </a>

                <!-- Logout Button (Far Right) -->
                <a href="/Student_Wall/Initial/logout.php" 
                   class="ml-4 flex items-center justify-center w-10 h-10 rounded-full text-white shadow-md transition hover:scale-110"
                   style="background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);">
                   <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
            
            <!-- Mobile Menu Button -->
            <div class="mobile-menu-btn" id="mobileMenuBtn">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <script>
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const navLinks = document.getElementById('navLinks');
        
        mobileMenuBtn.addEventListener('click', () => {
            navLinks.classList.toggle('active');
            mobileMenuBtn.classList.toggle('active');
        });
        
        // Navbar scroll effect
        const navContainer = document.getElementById('navContainer');
        
        window.addEventListener('scroll', () => {
            if (window.scrollY > 50) {
                navContainer.classList.add('scrolled');
            } else {
                navContainer.classList.remove('scrolled');
            }
        });
        
        // User profile dropdown functionality
        const userProfile = document.getElementById('userProfile');
        
        userProfile.addEventListener('click', function(e) {
            // Prevent closing when clicking inside dropdown
            if (e.target.closest('.profile-dropdown')) return;
            
            this.classList.toggle('active');
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (!userProfile.contains(e.target)) {
                userProfile.classList.remove('active');
            }
            
            if (!navLinks.contains(e.target) && !mobileMenuBtn.contains(e.target) && navLinks.classList.contains('active')) {
                navLinks.classList.remove('active');
            }
        });
        
        // Prevent dropdown from closing when clicking inside it
        const dropdown = document.querySelector('.profile-dropdown');
        dropdown.addEventListener('click', (e) => {
            e.stopPropagation();
        });
    </script>
</body>
</html>