<?php
// Ensure no output before headers
if (ob_get_level()) ob_end_clean();

// Set headers first
header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

// Error handling setup
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Absolute path requires
require_once __DIR__ . '/../connection.php';
require_once __DIR__ . '/../auth.php';

// Main processing function
function processCommentUpdate() {
    // 1. Verify request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('Only POST requests allowed', 405);
    }

    // 2. Authenticate
    if (!isset($_SESSION['user_id'])) {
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

    if (empty($data['comment_id']) || empty($data['content'])) {
        throw new RuntimeException('Missing required fields', 400);
    }

    $comment_id = (int)$data['comment_id'];
    $content = trim($data['content']);

    if ($comment_id < 1) {
        throw new RuntimeException('Invalid comment ID', 400);
    }

    if (strlen($content) === 0) {
        throw new RuntimeException('Comment cannot be empty', 400);
    }

    // 4. Verify ownership
    $stmt = $GLOBALS['conn']->prepare(
        "SELECT 1 FROM post_comments 
        WHERE comment_id = ? AND user_id = ? LIMIT 1"
    );
    if (!$stmt) {
        throw new RuntimeException('Database prepare failed', 500);
    }

    $stmt->bind_param('is', $comment_id, $_SESSION['user_id']);
    if (!$stmt->execute()) {
        throw new RuntimeException('Database query failed', 500);
    }

    if (!$stmt->get_result()->fetch_assoc()) {
        throw new RuntimeException('Comment not found or access denied', 403);
    }
    $stmt->close();

    // 5. Update comment
    $update = $GLOBALS['conn']->prepare(
        "UPDATE post_comments 
        SET content = ?, updated_at = NOW() 
        WHERE comment_id = ?"
    );
    if (!$update) {
        throw new RuntimeException('Database prepare failed', 500);
    }

    $update->bind_param('si', $content, $comment_id);
    if (!$update->execute()) {
        throw new RuntimeException('Update failed', 500);
    }

    if ($update->affected_rows === 0) {
        throw new RuntimeException('No changes made', 400);
    }
    $update->close();

    return [
        'success' => true,
        'comment_id' => $comment_id,
        'updated_at' => date('Y-m-d H:i:s')
    ];
}

// Execute with error handling
try {
    $response = processCommentUpdate();
    echo json_encode($response);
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

// Ensure no extra output
exit;