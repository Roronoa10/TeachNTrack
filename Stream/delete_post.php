<?php
require_once '../connection.php';
session_start();

$response = ['success' => false, 'message' => ''];

try {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
        throw new Exception("Unauthorized access");
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $post_id = $data['post_id'] ?? 0;
    $course_code = $data['course_code'] ?? '';
    $section_name = $data['section_name'] ?? '';

    // Verify post exists and user has permission
    $stmt = $conn->prepare("
        SELECT teacher_id, student_id 
        FROM class_stream_posts 
        WHERE post_id = ? AND course_code = ? AND section_name = ?
    ");
    $stmt->bind_param("iss", $post_id, $course_code, $section_name);
    $stmt->execute();
    $post = $stmt->get_result()->fetch_assoc();

    if (!$post) {
        throw new Exception("Post not found");
    }

    // Check permissions
    $is_owner = ($_SESSION['user_type'] == 'teacher' && $post['teacher_id'] == $_SESSION['user_id']) || 
                ($_SESSION['user_type'] == 'student' && $post['student_id'] == $_SESSION['user_id']);
    
    $is_teacher = $_SESSION['user_type'] == 'teacher';

    if (!$is_owner && !$is_teacher) {
        throw new Exception("You don't have permission to delete this post");
    }

    // Delete the post
    $stmt = $conn->prepare("DELETE FROM class_stream_posts WHERE post_id = ?");
    $stmt->bind_param("i", $post_id);
    $stmt->execute();

    $response['success'] = true;
    $response['message'] = "Post deleted successfully";

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

header('Content-Type: application/json');
echo json_encode($response);