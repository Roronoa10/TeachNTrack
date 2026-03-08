<?php
// Start session and includes
session_start();
require_once '../connection.php';
require_once '../auth.php';

// Verify request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../class.php?course_code={$_POST['course_code']}&section_name={$_POST['section_name']}&error=Invalid+request");
    exit;
}

// Validate session
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
    header("Location: login.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

// Validate required fields
$required = ['post_id', 'title', 'content', 'course_code', 'section_name'];
foreach ($required as $field) {
    if (empty($_POST[$field])) {
        header("Location: ../class.php?course_code={$_POST['course_code']}&section_name={$_POST['section_name']}&error=Missing+required+field");
        exit;
    }
}

// Process inputs
$post_id = (int)$_POST['post_id'];
$title = trim($_POST['title']);
$content = trim($_POST['content']);
$course_code = trim($_POST['course_code']);
$section_name = trim($_POST['section_name']);

// Input validation
if ($post_id <= 0 || strlen($title) === 0 || strlen($content) === 0) {
    header("Location: ../class.php?course_code=$course_code&section_name=$section_name&error=Invalid+input");
    exit;
}

// Verify ownership
$user_column = ($_SESSION['user_type'] == 'teacher') ? 'teacher_id' : 'student_id';
$stmt = $conn->prepare(
    "SELECT post_id FROM class_stream_posts 
    WHERE post_id = ? AND $user_column = ? 
    AND course_code = ? AND section_name = ?
    LIMIT 1"
);

if (!$stmt || !$stmt->bind_param('iiss', $post_id, $_SESSION['user_id'], $course_code, $section_name) || !$stmt->execute()) {
    header("Location: ../class.php?course_code=$course_code&section_name=$section_name&error=Database+error");
    exit;
}

if (!$stmt->get_result()->fetch_assoc()) {
    header("Location: ../class.php?course_code=$course_code&section_name=$section_name&error=Post+not+found");
    exit;
}

// Update post
$update = $conn->prepare(
    "UPDATE class_stream_posts 
    SET title = ?, content = ?
    WHERE post_id = ?"
);

if (!$update || !$update->bind_param('ssi', $title, $content, $post_id) || !$update->execute()) {
    header("Location: ../class.php?course_code=$course_code&section_name=$section_name&error=Update+failed");
    exit;
}

// Redirect back with success message
header("Location: ../class.php?course_code=$course_code&section_name=$section_name&success=Post+updated");
exit;