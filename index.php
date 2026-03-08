<?php
session_start();
include 'connection.php';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Wall - Education Collaboration Platform</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
    <style>
        /* Custom Styles */
        .hero {
            background: linear-gradient(135deg, #f0fdf4, #e0f2f1);
            background-size: 400% 400%;
            animation: gradientShift 10s ease infinite;
        }
        
        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        .btn-hover-effect {
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        
        .btn-hover-effect::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }
        
        .btn-hover-effect:hover::before {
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
        
        .transition-fade {
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.8s ease-out, transform 0.8s ease-out;
        }
        
        .animate-fade-in {
            opacity: 1;
            transform: translateY(0);
        }
        
        .card-shadow {
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .card-shadow:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
        
        .feature-card {
            border: 1px solid #e5e7eb;
            transition: all 0.3s ease;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .section-title {
            font-weight: 700;
            margin-bottom: 2rem;
            color: #10b981;
            position: relative;
            padding-bottom: 0.5rem;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 50px;
            height: 3px;
            background-color: #10b981;
        }
        
        .cta-button {
            background-color: #10b981;
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 0.5rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(16, 185, 129, 0.2);
        }
        
        .cta-button:hover {
            background-color: #059669;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(16, 185, 129, 0.3);
        }
        
        .secondary-button {
            background-color: transparent;
            color: #10b981;
            border: 1px solid #10b981;
            padding: 1rem 2rem;
            border-radius: 0.5rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .secondary-button:hover {
            background-color: #10b981;
            color: white;
        }
        
        .nav-link {
            transition: all 0.3s ease;
        }
        
        .nav-link:hover {
            color: #10b981;
            transform: translateY(-2px);
        }
        
        .footer-links a {
            color: #6b7280;
            transition: all 0.3s ease;
        }
        
        .footer-links a:hover {
            color: #10b981;
            text-decoration: underline;
        }
    </style>
</head>
<body class="min-h-screen bg-white">
    <!-- Navigation -->
    <nav class="bg-white/80 backdrop-blur-md border-b border-gray-200 py-4 px-6 sticky top-0 z-50 shadow-sm">
        <div class="max-w-7xl mx-auto flex justify-between items-center">
            <a href="index.php"><div class="logo flex items-center space-x-3">
                <div class="w-12 h-10 bg-green-600 rounded-lg flex items-center justify-center text-white font-bold text-xl">
                    TNT
                </div>
                <span class="text-gray-800 font-bold text-xl">TeachNTrack</span>
            </div></a>
            <div class="nav-links flex items-center space-x-8">
                <a href="#features" class="nav-link text-gray-700 hover:text-green-600 transition font-medium">Features</a>
               
                <a href="#contact" class="nav-link text-gray-700 hover:text-green-600 transition font-medium">Contact</a>
                <div class="auth-buttons flex items-center space-x-4">
                    <a href="Initial/login.php" class="btn login bg-white text-green-600 border border-green-600 hover:bg-green-600 hover:text-white px-4 py-2 rounded-lg font-medium transition-all duration-300 btn-hover-effect">Login</a>
                    <a href="#cta-section" class="btn signup bg-green-600 text-white hover:bg-green-700 px-4 py-2 rounded-lg font-medium transition-all duration-300 btn-hover-effect">Sign Up</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <header class="hero py-20 px-6" id="cta-section">
        <div class="max-w-7xl mx-auto text-center">
            <div class="hero-content">
                <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold text-gray-800 mb-6">
                    Connecting Students and Teachers through Academic Bridge with <span class="text-green-600">TeachNTrack</span>
                </h1>
                <p class="text-xl text-gray-600 mb-10 max-w-3xl mx-auto">
                    A multi-featured platform for teachers and students. Bridging the gap through seamless communication and smart tracking.
                </p>
                <br>
                <h1 class="text-green-600 font-bold " >Register Now</h1>
                <br>
                <br>
                <div class="cta-buttons flex flex-col sm:flex-row justify-center gap-4">
                    <a href="Initial/teacher-signup.php" class="cta-button floating">
                        <i class="fas fa-chalkboard-teacher mr-2"></i> I'm a Teacher
                    </a>
                    <a href="Initial/student-signup.php" class="secondary-button floating" style="animation-delay: 0.5s;">
                        <i class="fas fa-user-graduate mr-2"></i> I'm a Student
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Features Section -->
    <section class="features py-20 px-6 bg-white" id="features">
        <div class="max-w-7xl mx-auto">
            <h2 class="section-title text-center">Key Features</h2>
            <div class="feature-grid grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <div class="feature-card p-8 card-shadow">
                    <div class="text-green-600 text-4xl mb-4">
                        <i class="fas fa-comments"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">Real-time Communication</h3>
                    <p class="text-gray-600">Instant messaging and discussion boards for quick queries and clarifications</p>
                </div>
                <div class="feature-card p-8 card-shadow">
                    <div class="text-green-600 text-4xl mb-4">
                        <i class="fas fa-file-upload"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">Resource Sharing</h3>
                    <p class="text-gray-600">Share notes, assignments, and learning materials securely</p>
                </div>
                <div class="feature-card p-8 card-shadow">
                    <div class="text-green-600 text-4xl mb-4">
                        <i class="fas fa-tasks"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">Assignment Management</h3>
                    <p class="text-gray-600">Track submissions, deadlines, and feedback in one place</p>
                </div>
                <div class="feature-card p-8 card-shadow">
                    <div class="text-green-600 text-4xl mb-4">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-3">Progress Tracking</h3>
                    <p class="text-gray-600">Monitor academic progress with detailed analytics</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Collaboration Section -->
    <section class="collaboration py-20 px-6 bg-gray-50">
        <div class="max-w-7xl mx-auto">
            <div class="collab-content grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <div class="collab-text">
                    <h2 class="section-title">Enhanced Learning Experience</h2>
                    <ul class="space-y-4">
                        <li class="flex items-start">
                            <div class="w-6 h-6 bg-green-600 rounded-full flex items-center justify-center mr-4 mt-1">
                                <i class="fas fa-check text-white text-xs"></i>
                            </div>
                            <span class="text-gray-700 text-lg">Virtual classrooms with video conferencing</span>
                        </li>
                        <li class="flex items-start">
                            <div class="w-6 h-6 bg-green-600 rounded-full flex items-center justify-center mr-4 mt-1">
                                <i class="fas fa-check text-white text-xs"></i>
                            </div>
                            <span class="text-gray-700 text-lg">Interactive whiteboard for explanations</span>
                        </li>
                        <li class="flex items-start">
                            <div class="w-6 h-6 bg-green-600 rounded-full flex items-center justify-center mr-4 mt-1">
                                <i class="fas fa-check text-white text-xs"></i>
                            </div>
                            <span class="text-gray-700 text-lg">Group project management tools</span>
                        </li>
                        <li class="flex items-start">
                            <div class="w-6 h-6 bg-green-600 rounded-full flex items-center justify-center mr-4 mt-1">
                                <i class="fas fa-check text-white text-xs"></i>
                            </div>
                            <span class="text-gray-700 text-lg">Automated grading system</span>
                        </li>
                    </ul>
                    <div class="mt-10">
                        <a href="#cta-section" class="inline-block cta-button">
                            Get Started Today
                        </a>
                    </div>
                </div>
                <div class="collab-image">
                    <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-2xl p-8 shadow-xl transform hover:scale-105 transition-transform duration-500">
                        <div class="bg-white rounded-xl p-8 aspect-video flex items-center justify-center">
                            <div class="text-center">
                                <div class="w-24 h-24 bg-green-600 rounded-full flex items-center justify-center mx-auto mb-4">
                                    <i class="fas fa-laptop text-white text-3xl"></i>
                                </div>
                                <h3 class="text-xl font-bold text-gray-800">Interactive Learning Platform</h3>
                                <p class="text-gray-600 mt-2">Experience the future of education</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="main-footer bg-gray-800 text-white py-12 px-6" id="contact" >
        <div class="max-w-7xl mx-auto">
            <div class="footer-content grid grid-cols-1 md:grid-cols-3 gap-12">
                <div class="footer-section about">
                    <h3 class="text-2xl font-bold mb-4 text-green-400">TeachNTrack</h3>
                    <p class="text-gray-300">Empowering educators and learners through innovative collaboration tools that transform the educational experience.</p>
                    <div class="mt-6 flex space-x-4">
                        <a href="https://www.facebook.com/maruf.hasan.shitol/" class="w-10 h-10 bg-gray-700 rounded-full flex items-center justify-center hover:bg-green-600 transition-colors duration-300">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="w-10 h-10 bg-gray-700 rounded-full flex items-center justify-center hover:bg-blue-400 transition-colors duration-300">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="w-10 h-10 bg-gray-700 rounded-full flex items-center justify-center hover:bg-blue-800 transition-colors duration-300">
                            <i class="fab fa-linkedin-in"></i>
                        </a>
                        <a href="#" class="w-10 h-10 bg-gray-700 rounded-full flex items-center justify-center hover:bg-pink-600 transition-colors duration-300">
                            <i class="fab fa-instagram"></i>
                        </a>
                    </div>
                </div>
                <div class="footer-section links">
                    <h3 class="text-xl font-bold mb-6 text-green-400">Quick Links</h3>
                    <ul class="space-y-3">
                        <li><a href="#" class="text-gray-300 hover:text-white transition-colors duration-300 hover:translate-x-1 inline-block">Privacy Policy</a></li>
                        <li><a href="#" class="text-gray-300 hover:text-white transition-colors duration-300 hover:translate-x-1 inline-block">Terms of Service</a></li>
                        <li><a href="#" class="text-gray-300 hover:text-white transition-colors duration-300 hover:translate-x-1 inline-block">Support</a></li>
                        <li><a href="#" class="text-gray-300 hover:text-white transition-colors duration-300 hover:translate-x-1 inline-block">FAQ</a></li>
                        <li><a href="#" class="text-gray-300 hover:text-white transition-colors duration-300 hover:translate-x-1 inline-block">Blog</a></li>
                    </ul>
                </div>
                <div class="footer-section contact">
                    <h3 class="text-xl font-bold mb-6 text-green-400">Contact Us</h3>
                    <div class="space-y-3 text-gray-300">
                        <p><i class="fas fa-map-marker-alt mr-2"></i> maruf08hasan@gmail.com</p>
                        <p><i class="fas fa-map-marker-alt mr-2"></i> shahariarhossainrakib@gmail.com</p>
                        <p><i class="fas fa-map-marker-alt mr-2"></i> rakibbepari113@gmail.com.com</p>
                        <p><i class="fas fa-envelope mr-2"></i> Middle Badda, Dhaka - 1212</p>
                        <p><i class="fas fa-phone mr-2"></i> +880 1614134695, </p>
                    </div>
                    
                </div>
            </div>
            <div class="border-t border-gray-700 mt-12 pt-8 text-center text-gray-400">
                <p>&copy; <?php echo date('Y'); ?> Teach N Track</p>
            </div>
        </div>
    </footer>

    <!-- Animation on scroll -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, { threshold: 0.1 });
            
            document.querySelectorAll('.transition-fade').forEach(el => {
                observer.observe(el);
            });
        });
    </script>
</body>
</html>