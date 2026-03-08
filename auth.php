<?php
// auth.php
session_start();

function require_user_auth() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
        header('Location: login.php');
        exit();
    }
}


// Initialize CSRF token if it doesn't exist
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}











/**
 * Verify if user is logged in (any role)
 */
function require_auth() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../Initial/login.php");
        exit;
    }
}


// Regenerate session ID periodically
if (!isset($_SESSION['created'])) {
    $_SESSION['created'] = time();
} else if (time() - $_SESSION['created'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}

/**
 * Verify student access
 */
function require_student_auth() {
    require_auth();
    if ($_SESSION['user_type'] !== 'student') {
        header("Location: ../Initial/login.php");
        exit;
    }
}

/**
 * Verify teacher access
 */
function require_teacher_auth() {
    require_auth();
    if ($_SESSION['user_type'] !== 'teacher') {
        header("Location: ../Initial/login.php");
        exit;
    }
}

/**
 * Verify admin access
 */
function require_admin_auth() {
    require_auth();
    if ($_SESSION['user_type'] !== 'admin') {
        header("Location: ../Initial/login.php");
        exit;
    }
}

/**
 * Get current user's role
 */
function get_user_role() {
    return $_SESSION['user_type'] ?? null;
}

/**
 * Get current user's ID
 */
function get_user_id() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user's name
 */
function get_user_name() {
    return $_SESSION['name'] ?? null;
}

/**
 * Verify course access for teachers
 */
function verify_teacher_course_access($conn, $course_code, $section_name) {
    $stmt = $conn->prepare("SELECT 1 FROM teacher_courses 
                          WHERE teacher_id = ? AND course_code = ? AND section_name = ?");
    $stmt->bind_param("sss", $_SESSION['user_id'], $course_code, $section_name);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

/**
 * Verify course access for students
 */
function verify_student_course_access($conn, $course_code, $section_name) {
    $stmt = $conn->prepare("SELECT 1 FROM student_courses 
                          WHERE student_id = ? AND course_code = ? AND section_name = ?");
    $stmt->bind_param("sss", $_SESSION['user_id'], $course_code, $section_name);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

/**
 * Verify course access based on user role
 */
function verify_course_access($conn, $course_code, $section_name) {
    if ($_SESSION['user_type'] === 'teacher') {
        return verify_teacher_course_access($conn, $course_code, $section_name);
    } elseif ($_SESSION['user_type'] === 'student') {
        return verify_student_course_access($conn, $course_code, $section_name);
    }
    return false;
}

// Security headers
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");

// Initialize connection if not already present
if (!isset($conn)) {
    require_once 'connection.php';
}