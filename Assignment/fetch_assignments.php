<?php
require_once '../connection.php';
require_once '../auth.php';

header('Content-Type: application/json');

$response = ['success' => false];

try {
    $course_code = $_GET['course_code'] ?? '';
    $section_name = $_GET['section_name'] ?? '';
    
    if (empty($course_code) || empty($section_name)) {
        throw new Exception('Missing course parameters');
    }
    
    // Verify user access
    require_user_auth();
    $user_id = $_SESSION['user_id'];
    $user_type = $_SESSION['user_type'];
    
    $query = "SELECT a.*";
    
    if ($user_type === 'student') {
        $query .= ", ss.submission_id, ss.submitted_at, ss.is_late";
    } else {
        $query .= ", (SELECT COUNT(*) FROM student_submissions ss WHERE ss.assignment_id = a.assignment_id) AS submission_count";
    }
    
    $query .= " FROM assignments a";
    
    if ($user_type === 'student') {
        $query .= " LEFT JOIN student_submissions ss ON a.assignment_id = ss.assignment_id AND ss.student_id = ?";
    }
    
    $query .= " WHERE a.course_code = ? AND a.section_name = ? ORDER BY a.due_date DESC";
    
    $stmt = $conn->prepare($query);
    
    if ($user_type === 'student') {
        $stmt->bind_param("sss", $user_id, $course_code, $section_name);
    } else {
        $stmt->bind_param("ss", $course_code, $section_name);
    }
    
    $stmt->execute();
    $assignments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $response = [
        'success' => true,
        'data' => [
            'assignments' => $assignments
        ]
    ];
    
} catch (Exception $e) {
    $response['error'] = $e->getMessage();
    http_response_code(400);
}

echo json_encode($response);
?>