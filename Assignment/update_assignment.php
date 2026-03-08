<?php
session_start();
require_once '../connection.php';

// Check if user is teacher
if ($_SESSION['user_type'] !== 'teacher') {
    die("Unauthorized access.");
}

// Get assignment ID
$assignment_id = $_POST['assignment_id'] ?? null;
if (!$assignment_id || !is_numeric($assignment_id)) {
    die("Invalid assignment ID.");
}
$assignment_id = (int)$assignment_id;

// Sanitize other inputs
$title = trim($_POST['title'] ?? '');
$category = trim($_POST['assignment_category'] ?? '');
$instructions = trim($_POST['instructions'] ?? '');
$due_date = trim($_POST['due_date'] ?? '');
$due_time = trim($_POST['due_time'] ?? '');
$allow_late = isset($_POST['allow_late']) ? 1 : 0;

// Validate required fields
if (empty($title) || empty($category)) {
    die("Title and category are required.");
}

// Construct due datetime
$due_datetime = null;
if (!empty($due_date) && !empty($due_time)) {
    $due_datetime = "$due_date $due_time";
    // Optional: Validate date/time is in correct format
    if (strtotime($due_datetime) === false) {
        die("Invalid due date or time.");
    }
}

// --- VERIFY ASSIGNMENT OWNERSHIP ---
$sql_check = "SELECT course_code, section_name FROM assignments WHERE id = ?";
$stmt_check = $conn->prepare($sql_check);

if (!$stmt_check) {
    die("Prepare failed for ownership check: " . $conn->error);
}

$stmt_check->bind_param("i", $assignment_id);
$stmt_check->execute();
$result_check = $stmt_check->get_result();

if ($result_check->num_rows === 0) {
    die("Assignment not found.");
}

$assignment = $result_check->fetch_assoc();
$stmt_check->close();

// Ensure the teacher owns this course
$course_code = $assignment['course_code'];
$section_name = $assignment['section_name'];

$verify_sql = "SELECT COUNT(*) as count FROM teacher_courses 
               WHERE teacher_id = ? AND course_code = ? AND section_name = ?";
$verify_stmt = $conn->prepare($verify_sql);
$verify_stmt->bind_param("iss", $_SESSION['user_id'], $course_code, $section_name);
$verify_stmt->execute();
$verify_result = $verify_stmt->get_result();
$exists = $verify_result->fetch_assoc();
$verify_stmt->close();

if ((int)$exists['count'] === 0) {
    die("You do not have permission to edit this assignment.");
}

// --- UPDATE ASSIGNMENT ---
$update_sql = "UPDATE assignments 
               SET title = ?, instructions = ?, assignment_type = ?, due_date = ?, allow_late_submission = ?
               WHERE id = ?";

$stmt_update = $conn->prepare($update_sql);

if (!$stmt_update) {
    die("Prepare failed for update: " . $conn->error);
}

$stmt_update->bind_param("sssssi", $title, $instructions, $category, $due_datetime, $allow_late, $assignment_id);

if (!$stmt_update->execute()) {
    die("Execute failed: " . $stmt_update->error);
}

$stmt_update->close();

// --- HANDLE FILE DELETIONS ---
if (isset($_POST['existing_files']) && is_array($_POST['existing_files'])) {
    $kept_file_ids = array_map('intval', $_POST['existing_files']);

    // Delete files NOT in the kept list
    if (count($kept_file_ids) > 0) {
        $placeholders = str_repeat('i', count($kept_file_ids));
        $delete_sql = "DELETE FROM assignment_files 
                       WHERE assignment_id = ? AND id NOT IN (" . implode(',', array_fill(0, count($kept_file_ids), '?')) . ")";
        $del_stmt = $conn->prepare($delete_sql);
        if (!$del_stmt) {
            die("Prepare failed for file deletion: " . $conn->error);
        }

        $types = "i" . $placeholders;
        $params = array_merge([$assignment_id], $kept_file_ids);
        $refs = [];
        foreach ($params as $key => $value) {
            $refs[$key] = &$params[$key];
        }
        call_user_func_array([$del_stmt, 'bind_param'], [$types, ...$refs]);
        $del_stmt->execute();
        $del_stmt->close();
    } else {
        // Delete all files if none are kept
        $del_all_stmt = $conn->prepare("DELETE FROM assignment_files WHERE assignment_id = ?");
        $del_all_stmt->bind_param("i", $assignment_id);
        $del_all_stmt->execute();
        $del_all_stmt->close();
    }
} else {
    // No existing files were submitted → delete all
    $del_all_stmt = $conn->prepare("DELETE FROM assignment_files WHERE assignment_id = ?");
    $del_all_stmt->bind_param("i", $assignment_id);
    $del_all_stmt->execute();
    $del_all_stmt->close();
}

// --- HANDLE NEW FILE UPLOAD ---
if (isset($_FILES['new_file']) && $_FILES['new_file']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = "../Student_Wall/uploads/assignments/$assignment_id/";
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $file_name = basename($_FILES['new_file']['name']);
    $file_tmp = $_FILES['new_file']['tmp_name'];
    $file_size = $_FILES['new_file']['size'];
    $file_path = $upload_dir . $file_name;

    if (move_uploaded_file($file_tmp, $file_path)) {
        $file_insert_sql = "INSERT INTO assignment_files (assignment_id, file_name, file_path, file_size) VALUES (?, ?, ?, ?)";
        $file_stmt = $conn->prepare($file_insert_sql);
        if (!$file_stmt) {
            die("File insert prepare failed: " . $conn->error);
        }
        $file_stmt->bind_param("issi", $assignment_id, $file_name, $file_path, $file_size);
        $file_stmt->execute();
        $file_stmt->close();
    }
}

// --- HANDLE DELETE REQUEST ---
if (isset($_POST['delete_assignment'])) {
    // Start transaction
    $conn->begin_transaction();

    try {
        // Delete related data
        $conn->query("DELETE FROM assignment_files WHERE assignment_id = $assignment_id");
        $conn->query("DELETE FROM student_submissions WHERE assignment_id = $assignment_id");
        $conn->query("DELETE FROM assignments WHERE id = $assignment_id");

        $conn->commit();

        // Redirect after successful deletion
        header("Location: ../class.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name) . "&success=assignment_deleted");
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        die("Error deleting assignment: " . $e->getMessage());
    }
}

// ✅ Success: Redirect back
header("Location: view_assignments.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name) . "&success=updated");
exit();
?>