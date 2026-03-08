<?php
require_once '../connection.php';

$post_id = (int)($_GET['post_id'] ?? 0);

if ($post_id === 0) {
    echo json_encode([
        'success' => false,
        'error' => 'Invalid post ID'
    ]);
    exit;
}

try {
    $stmt = $conn->prepare("
        SELECT pc.*, 
               COALESCE(t.name, s.name) as user_name,
               CASE 
                   WHEN t.teacher_id IS NOT NULL THEN 'teacher' 
                   ELSE 'student' 
               END as user_type
        FROM post_comments pc
        LEFT JOIN teachers t ON pc.user_id = t.teacher_id
        LEFT JOIN students s ON pc.user_id = s.student_id
        WHERE pc.post_id = ?
        ORDER BY pc.created_at ASC
    ");
    $stmt->bind_param("i", $post_id);
    $stmt->execute();
    $comments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    echo json_encode([
        'success' => true,
        'comments' => $comments
    ]);

} catch (Exception $e) {
    // Return a proper JSON error message
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>