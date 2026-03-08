<?php
// submission_handler.php
session_start();
include '../connection.php';

header('Content-Type: application/json');

$response = [
    'success' => false,
    'message' => '',
    'data' => null
];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'submit_assignment':
                // Validate student login
                if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
                    throw new Exception('Unauthorized access');
                }

                $student_id = $_SESSION['user_id'];
                $assignment_id = (int)$_POST['assignment_id'];
                $comments = $_POST['comments'] ?? '';

                // Validate assignment exists
                $stmt = $conn->prepare("SELECT due_date, allow_late_submission FROM assignments WHERE assignment_id = ?");
                $stmt->bind_param("i", $assignment_id);
                $stmt->execute();
                $assignment = $stmt->get_result()->fetch_assoc();

                if (!$assignment) {
                    throw new Exception('Assignment not found');
                }

                // Check if submission is late
                $is_late = time() > strtotime($assignment['due_date']);
                if ($is_late && !$assignment['allow_late_submission']) {
                    throw new Exception('Late submissions are not allowed for this assignment');
                }

                // Handle file upload
                if (empty($_FILES['submission_file']['name'])) {
                    throw new Exception('No file uploaded');
                }

                $file_name = basename($_FILES['submission_file']['name']);
                $file_size = $_FILES['submission_file']['size'];
                $file_tmp = $_FILES['submission_file']['tmp_name'];
                $upload_dir = "../uploads/submissions/$assignment_id/$student_id/";

                // Create directory if not exists
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $file_path = $upload_dir . $file_name;

                // Move uploaded file
                if (!move_uploaded_file($file_tmp, $file_path)) {
                    throw new Exception('Failed to save uploaded file');
                }

                // Begin transaction
                $conn->begin_transaction();

                try {
                    // Insert/update submission
                    $stmt = $conn->prepare("INSERT INTO student_submissions 
                                          (assignment_id, student_id, file_name, file_path, file_size, comments, submitted_at, is_late)
                                          VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)
                                          ON DUPLICATE KEY UPDATE
                                          file_name = VALUES(file_name),
                                          file_path = VALUES(file_path),
                                          file_size = VALUES(file_size),
                                          comments = VALUES(comments),
                                          submitted_at = NOW(),
                                          is_late = VALUES(is_late)");
                    $stmt->bind_param("isssisi", $assignment_id, $student_id, $file_name, $file_path, $file_size, $comments, $is_late);
                    $stmt->execute();

                    // Get submission ID
                    $submission_id = $stmt->insert_id ?: $conn->query("SELECT submission_id FROM student_submissions 
                                                                     WHERE assignment_id = $assignment_id 
                                                                     AND student_id = '$student_id'")->fetch_assoc()['submission_id'];

                    // Log status change
                    $status = $is_late ? 'Late' : 'Submitted';
                    $stmt = $conn->prepare("INSERT INTO submission_status_log 
                                          (submission_id, status)
                                          VALUES (?, ?)");
                    $stmt->bind_param("is", $submission_id, $status);
                    $stmt->execute();

                    $conn->commit();

                    $response['success'] = true;
                    $response['message'] = 'Assignment submitted successfully';
                    $response['data'] = [
                        'submission_id' => $submission_id,
                        'file_path' => $file_path,
                        'submitted_at' => date('Y-m-d H:i:s'),
                        'is_late' => $is_late
                    ];
                } catch (Exception $e) {
                    $conn->rollback();
                    throw $e;
                }
                break;

            default:
                throw new Exception('Invalid action');
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
        switch ($_GET['action']) {
            case 'get_submission_status':
                if (!isset($_SESSION['user_id'])) {
                    throw new Exception('Unauthorized access');
                }

                $user_id = $_SESSION['user_id'];
                $assignment_id = (int)$_GET['assignment_id'];

                if ($_SESSION['user_type'] === 'student') {
                    $stmt = $conn->prepare("SELECT ss.*, 
                                          (SELECT status FROM submission_status_log 
                                           WHERE submission_id = ss.submission_id 
                                           ORDER BY changed_at DESC LIMIT 1) AS status
                                          FROM student_submissions ss
                                          WHERE ss.assignment_id = ? AND ss.student_id = ?");
                    $stmt->bind_param("is", $assignment_id, $user_id);
                } elseif ($_SESSION['user_type'] === 'teacher') {
                    $stmt = $conn->prepare("SELECT ss.*, s.name AS student_name,
                                          (SELECT status FROM submission_status_log 
                                           WHERE submission_id = ss.submission_id 
                                           ORDER BY changed_at DESC LIMIT 1) AS status
                                          FROM student_submissions ss
                                          JOIN students s ON ss.student_id = s.student_id
                                          WHERE ss.assignment_id = ?");
                    $stmt->bind_param("i", $assignment_id);
                } else {
                    throw new Exception('Unauthorized access');
                }

                $stmt->execute();
                $result = $stmt->get_result();

                if ($_SESSION['user_type'] === 'student') {
                    $response['data'] = $result->fetch_assoc();
                } else {
                    $response['data'] = $result->fetch_all(MYSQLI_ASSOC);
                }

                $response['success'] = true;
                break;

            default:
                throw new Exception('Invalid action');
        }
    } else {
        throw new Exception('Invalid request method or missing action');
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    http_response_code(400);
}

echo json_encode($response);
?>