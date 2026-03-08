<?php
require_once '../connection.php';
session_start();

$response = ['success' => false, 'message' => ''];

try {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
        throw new Exception("Unauthorized access");
    }

    $action = $_POST['action'] ?? '';
    $course_code = $_POST['course_code'] ?? '';
    $section_name = $_POST['section_name'] ?? '';

    // Verify user has access to this course/section
    if ($_SESSION['user_type'] == 'teacher') {
        $stmt = $conn->prepare("SELECT 1 FROM teacher_courses WHERE teacher_id=? AND course_code=? AND section_name=?");
    } else {
        $stmt = $conn->prepare("SELECT 1 FROM student_courses WHERE student_id=? AND course_code=? AND section_name=?");
    }
    $stmt->bind_param("sss", $_SESSION['user_id'], $course_code, $section_name);
    $stmt->execute();
    if (!$stmt->get_result()->num_rows) {
        throw new Exception("Access denied to this course");
    }

    switch ($action) {
        case 'create_post':
            $title = trim($_POST['title']);
            $content = trim($_POST['content'] ?? '');
            $allow_comments = isset($_POST['allow_comments']) ? 1 : 0;
            $is_pinned = ($_SESSION['user_type'] == 'teacher' && isset($_POST['is_pinned'])) ? 1 : 0;

            if (empty($title)) {
                throw new Exception("Post title is required");
            }

            // Handle file upload
            $file_path = null;
            if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] == UPLOAD_ERR_OK) {
                $upload_dir = '../uploads/stream_files/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                $file_name = time() . '_' . basename($_FILES['attachment']['name']);
                $target_path = $upload_dir . $file_name;
                if (move_uploaded_file($_FILES['attachment']['tmp_name'], $target_path)) {
                    $file_path = $target_path;
                }
            }

            // Insert the post
            $id_column = ($_SESSION['user_type'] == 'teacher') ? 'teacher_id' : 'student_id';
            $stmt = $conn->prepare("
                INSERT INTO class_stream_posts 
                (course_code, section_name, $id_column, title, content, file_path, allow_comments, is_pinned)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("ssssssii", 
                $course_code, 
                $section_name, 
                $_SESSION['user_id'],
                $title, 
                $content, 
                $file_path, 
                $allow_comments, 
                $is_pinned
            );
            $stmt->execute();
            $post_id = $stmt->insert_id; // Get the new post ID

            $response['success'] = true;
            $response['message'] = "Post created successfully";
            $response['post_id'] = $post_id;

            // 🔔 Send Notifications to All Enrolled Users (Students & Teachers) in This Course/Section
            $author_name = $_SESSION['name'] ?? ucfirst($_SESSION['user_type']); // Fallback if name not in session

            // Fetch all students in this course/section
            $enrolled_users = [];
            $stmt_users = $conn->prepare("SELECT student_id FROM student_courses WHERE course_code = ? AND section_name = ?");
            $stmt_users->bind_param("ss", $course_code, $section_name);
            $stmt_users->execute();
            $result = $stmt_users->get_result();
            while ($row = $result->fetch_assoc()) {
                $enrolled_users[] = ['user_id' => $row['student_id'], 'role' => 'student'];
            }

            // Fetch the teacher(s) for this course/section
            $stmt_teacher = $conn->prepare("SELECT teacher_id FROM teacher_courses WHERE course_code = ? AND section_name = ?");
            $stmt_teacher->bind_param("ss", $course_code, $section_name);
            $stmt_teacher->execute();
            $result = $stmt_teacher->get_result();
            while ($row = $result->fetch_assoc()) {
                $enrolled_users[] = ['user_id' => $row['teacher_id'], 'role' => 'teacher'];
            }

            // Prepare notification insert statement
            $notify_stmt = $conn->prepare("
                INSERT INTO notifications 
                (user_id, role, title, message, link, is_read, created_at) 
                VALUES (?, ?, ?, ?, ?, 0, NOW())
            ");

            foreach ($enrolled_users as $user) {
                // Skip the author of the post
                if ($user['user_id'] === $_SESSION['user_id']) continue;

                $notification_title = "New Post in {$course_code} - {$section_name}";
                $notification_message = "{$author_name} posted: \"{$title}\"";
                $link = "/Student_Wall/class.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name) . "#post-{$post_id}";

                $notify_stmt->bind_param("sssss", 
                    $user['user_id'], 
                    $user['role'], 
                    $notification_title, 
                    $notification_message, 
                    $link
                );
                $notify_stmt->execute();
            }
            break;

        case 'update_post':
            $post_id = intval($_POST['post_id']);
            $title = trim($_POST['title']);
            $content = trim($_POST['content'] ?? '');

            if (empty($title)) {
                throw new Exception("Post title is required");
            }

            // Verify post exists and user is the owner
            $id_column = ($_SESSION['user_type'] == 'teacher') ? 'teacher_id' : 'student_id';
            $verify_stmt = $conn->prepare("
                SELECT 1 FROM class_stream_posts 
                WHERE post_id = ? AND $id_column = ?
            ");
            $verify_stmt->bind_param("is", $post_id, $_SESSION['user_id']);
            $verify_stmt->execute();

            if (!$verify_stmt->get_result()->num_rows) {
                throw new Exception("You can only edit your own posts");
            }

            $stmt = $conn->prepare("
                UPDATE class_stream_posts 
                SET title = ?, content = ?, updated_at = CURRENT_TIMESTAMP
                WHERE post_id = ?
            ");
            $stmt->bind_param("ssi", $title, $content, $post_id);
            $stmt->execute();

            $response['success'] = true;
            $response['message'] = "Post updated successfully";
            break;

        case 'get_posts':
            $stmt = $conn->prepare("
                SELECT p.*, 
                    IF(p.teacher_id IS NOT NULL, 
                        (SELECT name FROM teachers WHERE teacher_id = p.teacher_id),
                        (SELECT name FROM students WHERE student_id = p.student_id)
                    ) as author_name,
                    IF(p.teacher_id IS NOT NULL, 'teacher', 'student') as author_type,
                    COALESCE(p.teacher_id, p.student_id) as author_id
                FROM class_stream_posts p
                WHERE p.course_code = ? AND p.section_name = ?
                ORDER BY p.is_pinned DESC, p.created_at DESC
            ");
            $stmt->bind_param("ss", $course_code, $section_name);
            $stmt->execute();
            $posts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

            // Get comments for each post
            foreach ($posts as &$post) {
                $stmt_comment = $conn->prepare("
                    SELECT c.*, 
                        IF(c.user_type='teacher', 
                            (SELECT name FROM teachers WHERE teacher_id = c.user_id),
                            (SELECT name FROM students WHERE student_id = c.user_id)
                        ) as user_name
                    FROM post_comments c
                    WHERE c.post_id = ?
                    ORDER BY c.created_at ASC
                ");
                $stmt_comment->bind_param("i", $post['post_id']);
                $stmt_comment->execute();
                $post['comments'] = $stmt_comment->get_result()->fetch_all(MYSQLI_ASSOC);

                // Add permission flags
                $post['can_edit'] = ($post['author_id'] == $_SESSION['user_id']);
                $post['can_delete'] = ($post['author_id'] == $_SESSION['user_id'] || $_SESSION['user_type'] == 'teacher');
            }

            $response['success'] = true;
            $response['data'] = $posts;
            break;

        case 'add_comment':
            $post_id = intval($_POST['post_id']);
            $content = trim($_POST['content']);

            if (empty($content)) {
                throw new Exception("Comment cannot be empty");
            }

            // Verify post exists and allows comments
            $stmt = $conn->prepare("SELECT 1 FROM class_stream_posts WHERE post_id=? AND allow_comments=1");
            $stmt->bind_param("i", $post_id);
            $stmt->execute();
            if (!$stmt->get_result()->num_rows) {
                throw new Exception("Cannot comment on this post");
            }

            $stmt = $conn->prepare("INSERT INTO post_comments (post_id, user_id, user_type, content) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $post_id, $_SESSION['user_id'], $_SESSION['user_type'], $content);
            $stmt->execute();

            $response['success'] = true;
            $response['message'] = "Comment added successfully";
            break;

        case 'delete_post':
            $post_id = intval($_POST['post_id']);

            // Verify post exists and user has permission
            $id_column = ($_SESSION['user_type'] == 'teacher') ? 'teacher_id' : 'student_id';
            $verify_stmt = $conn->prepare("
                SELECT 1 FROM class_stream_posts 
                WHERE post_id = ? AND ($id_column = ? OR ? = 'teacher')
            ");
            $verify_stmt->bind_param("iss", $post_id, $_SESSION['user_id'], $_SESSION['user_type']);
            $verify_stmt->execute();
            if (!$verify_stmt->get_result()->num_rows) {
                throw new Exception("You don't have permission to delete this post");
            }

            $stmt = $conn->prepare("DELETE FROM class_stream_posts WHERE post_id = ?");
            $stmt->bind_param("i", $post_id);
            $stmt->execute();

            $response['success'] = true;
            $response['message'] = "Post deleted successfully";
            break;

        default:
            throw new Exception("Invalid action");
    }

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

header('Content-Type: application/json');
echo json_encode($response);