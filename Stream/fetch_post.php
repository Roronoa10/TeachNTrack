<?php
declare(strict_types=1);
header('Content-Type: application/json');

// Error reporting
ini_set('display_errors', '0');
error_reporting(E_ALL);

try {
    require __DIR__ . '/../connection.php';
    require __DIR__ . '/../auth.php';
    
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    // Start session securely
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'secure' => true,
            'httponly' => true,
            'samesite' => 'Strict'
        ]);
        session_start();
    }

    // Validate authentication
    if (empty($_SESSION['user_id']) || empty($_SESSION['user_type'])) {
        throw new RuntimeException('Unauthorized access', 401);
    }

    // Validate and sanitize input
    $course_code = filter_input(INPUT_GET, 'course_code', FILTER_SANITIZE_STRING) ?? '';
    $section_name = filter_input(INPUT_GET, 'section_name', FILTER_SANITIZE_STRING) ?? '';
    
    if (empty($course_code) || empty($section_name)) {
        throw new InvalidArgumentException('Missing course parameters', 400);
    }

    // Updated SQL query with photo data
    $posts_stmt = $conn->prepare("
        SELECT 
            p.*,
            CASE 
                WHEN p.teacher_id IS NOT NULL THEN (SELECT name FROM teachers WHERE teacher_id = p.teacher_id)
                ELSE (SELECT name FROM students WHERE student_id = p.student_id)
            END AS author_name,
            CASE 
                WHEN p.teacher_id IS NOT NULL THEN 'teacher'
                ELSE 'student'
            END AS author_type,
            CASE 
                WHEN p.teacher_id IS NOT NULL THEN (SELECT photo FROM teachers WHERE teacher_id = p.teacher_id)
                ELSE (SELECT photo FROM students WHERE student_id = p.student_id)
            END AS author_photo,
            COALESCE(p.teacher_id, p.student_id) AS author_id
        FROM class_stream_posts p
        WHERE p.course_code = ? AND p.section_name = ?
        ORDER BY p.is_pinned DESC, p.created_at DESC
    ");
    $posts_stmt->bind_param("ss", $course_code, $section_name);
    $posts_stmt->execute();
    $posts = $posts_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Get comments for each post with photo data
    $comments_stmt = $conn->prepare("
        SELECT c.*, 
               c.user_type,
               IF(c.user_type = 'teacher', 
                  (SELECT name FROM teachers WHERE teacher_id = c.user_id),
                  (SELECT name FROM students WHERE student_id = c.user_id)) as user_name,
               IF(c.user_type = 'teacher', 
                  (SELECT photo FROM teachers WHERE teacher_id = c.user_id),
                  (SELECT photo FROM students WHERE student_id = c.user_id)) as user_photo
        FROM post_comments c
        WHERE c.post_id = ?
        ORDER BY c.created_at ASC
    ");

    // Add current user info and permissions to each post
    $current_user_id = $_SESSION['user_id'];
    $current_user_type = $_SESSION['user_type'];
    
    // In fetch_posts.php, after fetching posts, add debug logging:
foreach ($posts as &$post) {
    $comments_stmt->bind_param("i", $post['post_id']);
    $comments_stmt->execute();
    $post['comments'] = $comments_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Add permission flags
    $post['can_edit'] = ($post['author_id'] == $current_user_id);
    $post['can_delete'] = ($post['author_id'] == $current_user_id || $current_user_type == 'teacher');
    $post['is_teacher_post'] = ($post['author_type'] == 'teacher');
    
    // Debug logging
    error_log("Post ID: {$post['post_id']} - Author: {$post['author_name']} - Type: {$post['author_type']} - Photo: {$post['author_photo']}");
    
    // Also debug comments
    foreach ($post['comments'] as &$comment) {
        error_log("Comment ID: {$comment['comment_id']} - User: {$comment['user_name']} - Type: {$comment['user_type']} - Photo: {$comment['user_photo']}");
    }
}

    // Return successful response
    echo json_encode([
        'success' => true,
        'data' => [
            'posts' => $posts,
            'current_user' => [
                'id' => $current_user_id,
                'type' => $current_user_type
            ],
            'meta' => [
                'count' => count($posts),
                'timestamp' => time()
            ]
        ]
    ]);

} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'code' => $e->getCode()
    ]);
} catch (RuntimeException $e) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'code' => $e->getCode()
    ]);
} catch (mysqli_sql_exception $e) {
    error_log("Database error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error occurred',
        'code' => 500,
        'sql_error' => $e->getMessage() // Include SQL error for debugging
    ]);
} catch (Exception $e) {
    error_log("Unexpected error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'An unexpected error occurred',
        'code' => 500
    ]);
}

exit;