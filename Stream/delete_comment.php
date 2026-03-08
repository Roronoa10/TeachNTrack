<?php
// Ensure no output before headers
if (ob_get_level()) ob_end_clean();

// Set headers first
header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

// Error handling
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Require files
require_once __DIR__ . '/../connection.php';
require_once __DIR__ . '/../auth.php';

try {
    // 1. Verify request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('Only POST requests allowed', 405);
    }

    // 2. Authenticate user (either student or teacher)
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
        throw new RuntimeException('Authentication required', 401);
    }

    // 3. Get and validate input
    $json = file_get_contents('php://input');
    if ($json === false) {
        throw new RuntimeException('Failed to read input', 400);
    }

    $data = json_decode($json, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new RuntimeException('Invalid JSON: ' . json_last_error_msg(), 400);
    }

    if (empty($data['comment_id'])) {
        throw new RuntimeException('Missing comment ID', 400);
    }

    $comment_id = (int)$data['comment_id'];
    if ($comment_id < 1) {
        throw new RuntimeException('Invalid comment ID', 400);
    }

    // 4. Verify ownership
    $stmt = $conn->prepare("
        SELECT comment_id 
        FROM post_comments 
        WHERE comment_id = ? 
        AND user_id = ? 
        AND user_type = ?
        LIMIT 1
    ");
    
    if (!$stmt) {
        throw new RuntimeException('Database prepare failed', 500);
    }

    $stmt->bind_param(
        'iss', 
        $comment_id, 
        $_SESSION['user_id'], 
        $_SESSION['user_type']
    );
    
    if (!$stmt->execute()) {
        throw new RuntimeException('Database query failed', 500);
    }

    if (!$stmt->get_result()->fetch_assoc()) {
        throw new RuntimeException('Comment not found or access denied', 403);
    }
    $stmt->close();

    // 5. Delete comment
    $delete = $conn->prepare("DELETE FROM post_comments WHERE comment_id = ?");
    if (!$delete) {
        throw new RuntimeException('Database prepare failed', 500);
    }

    $delete->bind_param('i', $comment_id);
    if (!$delete->execute()) {
        throw new RuntimeException('Delete failed', 500);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Comment deleted successfully'
    ]);

} catch (RuntimeException $e) {
    http_response_code($e->getCode() ?: 500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'code' => $e->getCode() ?: 500
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Internal server error',
        'code' => 500
    ]);
}

exit;