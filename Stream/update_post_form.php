<?php
require_once '../connection.php';
require_once '../auth.php';
require_user_auth();

$post_id = (int)($_GET['post_id'] ?? 0);
$course_code = $_GET['course_code'] ?? '';
$section_name = $_GET['section_name'] ?? '';

if (!$post_id || !$course_code || !$section_name) {
    die("Invalid request.");
}

// Verify ownership
$user_column = ($_SESSION['user_type'] == 'teacher') ? 'teacher_id' : 'student_id';
$stmt = $conn->prepare("SELECT title, content FROM class_stream_posts WHERE post_id = ? AND $user_column = ? AND course_code = ? AND section_name = ?");
$stmt->bind_param("iiss", $post_id, $_SESSION['user_id'], $course_code, $section_name);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();

if (!$post) die("Post not found or access denied.");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Post</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
<div class="max-w-2xl mx-auto p-6">
    <h2 class="text-2xl font-bold mb-4">Edit Post</h2>
    <form method="POST" action="update_post.php">
        <input type="hidden" name="post_id" value="<?= $post_id ?>">
        <input type="hidden" name="course_code" value="<?= htmlspecialchars($course_code) ?>">
        <input type="hidden" name="section_name" value="<?= htmlspecialchars($section_name) ?>">
        
        <div class="mb-4">
            <label class="block mb-2">Title</label>
            <input type="text" name="title" value="<?= htmlspecialchars($post['title']) ?>" required class="w-full p-2 border rounded">
        </div>
        <div class="mb-4">
            <label class="block mb-2">Content</label>
            <textarea name="content" rows="6" required class="w-full p-2 border rounded"><?= htmlspecialchars($post['content']) ?></textarea>
        </div>
        <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded">Save Changes</button>
        <a href="../post.php?post_id=<?= $post_id ?>" class="ml-2 text-gray-600">Cancel</a>
    </form>
</div>
</body>
</html>