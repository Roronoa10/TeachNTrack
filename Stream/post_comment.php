<?php
// Absolute first lines - no whitespace before!
declare(strict_types=1);
header('Content-Type: application/json');

// Error reporting
ini_set('display_errors', '0');
error_reporting(E_ALL);

try {
    // Use absolute paths for includes
    require __DIR__ . '/../connection.php';
    require __DIR__ . '/../auth.php';
    
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    
    // Start session securely
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Validate authentication
    if (empty($_SESSION['user_id']) || empty($_SESSION['user_type'])) {
        throw new RuntimeException('Unauthorized access', 401);
    }

    // Get and validate input
    $input = json_decode(file_get_contents('php://input'), true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new InvalidArgumentException('Invalid JSON input', 400);
    }

    $post_id = filter_var($input['post_id'] ?? null, FILTER_VALIDATE_INT);
    $content = trim($input['content'] ?? '');
    $course_code = $input['course_code'] ?? '';
    $section_name = $input['section_name'] ?? '';

    if (!$post_id || empty($content) || empty($course_code) || empty($section_name)) {
        throw new InvalidArgumentException('Missing required fields', 400);
    }

    // Verify post exists and allows comments
    $stmt = $conn->prepare("
        SELECT 1 FROM class_stream_posts 
        WHERE post_id = ? AND course_code = ? AND section_name = ? AND allow_comments = 1
    ");
    $stmt->bind_param("iss", $post_id, $course_code, $section_name);
    $stmt->execute();
    
    if (!$stmt->get_result()->num_rows) {
        throw new RuntimeException('Cannot comment on this post', 403);
    }

    // Insert comment
    $stmt = $conn->prepare("
        INSERT INTO post_comments (post_id, user_id, user_type, content)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param(
        "isss", 
        $post_id, 
        $_SESSION['user_id'],
        $_SESSION['user_type'],
        $content
    );
    $stmt->execute();

    echo json_encode([
        'success' => true,
        'message' => 'Comment added successfully'
    ]);

} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
} catch (RuntimeException $e) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'An error occurred'
    ]);
    error_log("Comment error: " . $e->getMessage());
}

exit;