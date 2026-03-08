<?php
require_once 'connection.php';
require_once 'auth.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_user_auth();
$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

$post_id = $_GET['post_id'] ?? null;
if (!$post_id) die("Post ID missing.");

// Fetch post with author from correct table
$stmt = $conn->prepare("
    SELECT p.*,
           COALESCE(t.name, s.name) as author_name,
           COALESCE(t.photo, s.photo) as author_photo,
           CASE 
               WHEN p.teacher_id IS NOT NULL THEN 'teacher'
               ELSE 'student'
           END as author_type,
           c.course_code, c.course_name, tc.section_name
    FROM class_stream_posts p
    JOIN courses c ON p.course_code = c.course_code
    JOIN teacher_courses tc ON p.course_code = tc.course_code AND p.section_name = tc.section_name
    LEFT JOIN teachers t ON p.teacher_id = t.teacher_id
    LEFT JOIN students s ON p.student_id = s.student_id
    WHERE p.post_id = ?
");
$stmt->bind_param("i", $post_id);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();

if (!$post) die("Post not found.");

$course_code = $post['course_code'];
$section_name = $post['section_name'];
$author_photo = $post['author_photo'];
$author_type = $post['author_type'];

// Check if current user owns the post
$is_owner = false;
if ($post['teacher_id'] == $user_id && $user_type === 'teacher') {
    $is_owner = true;
} elseif ($post['student_id'] == $user_id && $user_type === 'student') {
    $is_owner = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($post['title']) ?></title>
    <script src="https://cdn.tailwindcss.com  "></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css  ">
    <?php include 'nav.php'; ?>
</head>
<body class="min-h-screen bg-gradient-to-br from-green-50 via-white to-emerald-50 flex flex-col transition-colors duration-500">

<div class="flex-1 flex flex-col md:flex-row p-6">
    <!-- Left Sidebar -->
    <div class="w-full md:w-1/4 mb-8 md:mb-0 md:mr-8">
        <!-- Course Details -->
        <div class="bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp">
            <h2 class="text-2xl font-bold text-center text-green-600 mb-6">Course Details</h2>
            
            <div class="bg-green-50 rounded-xl p-4 mb-6 border border-green-100">
                <h3 class="font-semibold text-gray-800 mb-2">Course</h3>
                <p class="text-gray-700 font-medium"><?= htmlspecialchars($post['course_name']) ?></p>
                <p class="text-sm text-gray-500 mt-1"><?= htmlspecialchars($post['course_code']) ?> - <?= htmlspecialchars($post['section_name']) ?></p>
            </div>
            
            <div class="bg-blue-50 rounded-xl p-4 border border-blue-100">
                <h3 class="font-semibold text-gray-800 mb-2">Your Role</h3>
                <p class="text-gray-700 font-medium capitalize"><?= $author_type === 'teacher' ? 'Teacher' : 'Student' ?></p>
                <?php if ($author_type === 'teacher'): ?>
                    <p class="text-sm text-blue-600 mt-1">You can edit and delete posts</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="mt-6 bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp" style="animation-delay: 0.2s;">
            <h3 class="text-lg font-bold text-gray-800 mb-4">Quick Actions</h3>
            
            <button onclick="location.href='class.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'" 
                    class="w-full py-3 rounded-xl font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 shadow-md transition transform hover:-translate-y-1 btn-hover mb-3">
                <i class="fas fa-arrow-left mr-2"></i> Back to Class
            </button>
            
            <button onclick="window.location.reload()"
                    class="w-full py-3 px-4 text-center rounded-xl font-medium bg-sky-100 hover:bg-sky-200 text-sky-800 shadow-sm transition transform hover:-translate-y-1">
                <i class="fas fa-sync mr-2"></i> Refresh
            </button>
        </div>
    </div>

    <!-- Main Content -->
    <div class="w-full md:w-3/4">
        <div class="bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp">
            <!-- Back Link -->
            <a href="class.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>"
               class="inline-flex items-center text-green-700 hover:text-green-900 mb-6">
                <i class="fas fa-arrow-left mr-1"></i> Back to Announcements
            </a>

            <!-- Post Content -->
            <div class="bg-white rounded-xl p-6 shadow mb-6">
                <!-- Author Header -->
                <div class="flex items-start gap-4 mb-5">
                    <?php if ($author_photo): ?>
                        <img src="/Student_Wall/Image/<?= $author_type === 'teacher' ? 'Teacher' : 'Student' ?>/<?= basename($author_photo) ?>"
                             class="w-12 h-12 rounded-full object-cover border">
                    <?php else: ?>
                        <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-blue-500 text-white rounded-full flex items-center justify-center font-bold">
                            <?= htmlspecialchars($post['author_name'][0]) ?>
                        </div>
                    <?php endif; ?>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-bold"><?= htmlspecialchars($post['author_name']) ?></span>
                            <span class="text-xs <?= $author_type === 'teacher' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800' ?> px-2 py-0.5 rounded">
                                <?= $author_type === 'teacher' ? 'Teacher' : 'Student' ?>
                            </span>
                        </div>
                        <p class="text-gray-500 text-sm">
                            <i class="far fa-clock mr-1"></i>
                            <?= date('jS F Y \a\t g:i A', strtotime($post['created_at'])) ?>
                        </p>
                    </div>
                </div>

                <!-- Title & Content -->
                <h1 class="text-2xl font-bold text-gray-900 mb-3"><?= htmlspecialchars($post['title']) ?></h1>
                <div class="text-gray-700 whitespace-pre-wrap leading-relaxed">
                    <?= nl2br(htmlspecialchars($post['content'])) ?>
                </div>

                <!-- Attachment -->
                <?php if ($post['file_path']): 
                    $file = basename($post['file_path']);
                    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                    $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp']);
                    $isPdf = ($ext === 'pdf');
                    $url = '/Student_Wall/uploads/stream_files/' . urlencode($file);
                ?>
                    <div class="mt-6 p-4 bg-gray-50 rounded-lg border">
                        <div class="flex justify-between items-center">
                            <span class="font-medium">Attachment: <?= htmlspecialchars($file) ?></span>
                            <a href="<?= $url ?>" download class="text-green-700 text-sm">
                                <i class="fas fa-download mr-1"></i> Download
                            </a>
                        </div>
                        <?php if ($isImage): ?>
                            <img src="<?= $url ?>" class="mt-3 max-w-full max-h-96 mx-auto rounded border" onerror="this.style.display='none'">
                        <?php elseif ($isPdf): ?>
                            <iframe src="<?= $url ?>#toolbar=0" class="w-full h-96 mt-3 rounded border" onerror="this.style.display='none'"></iframe>
                        <?php else: ?>
                            <p class="mt-2 text-gray-600 italic">Preview not available.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Edit/Delete Buttons (only for owner) -->
                <?php if ($is_owner): ?>
                    <div class="mt-6 flex gap-3">
                        <a href="/Student_Wall/Stream/update_post_form.php?post_id=<?= $post_id ?>&course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>"
                           class="text-blue-600 hover:underline text-sm">
                            <i class="fas fa-edit mr-1"></i>Edit
                        </a>
                        <a href="/Student_Wall/Stream/delete_post.php?post_id=<?= $post_id ?>&course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>"
                           class="text-red-600 hover:underline text-sm"
                           onclick="return confirm('Are you sure you want to delete this post?')">
                            <i class="fas fa-trash mr-1"></i>Delete
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Comments Section -->
            <div class="bg-white rounded-xl p-6 shadow">
                <h2 class="text-xl font-bold mb-4"><i class="far fa-comments mr-2"></i> Comments</h2>

                <!-- Comment Form -->
                <form id="commentForm" class="mb-6">
                    <textarea name="content" required placeholder="Add a comment..." class="w-full p-3 border rounded-lg"></textarea>
                    <button type="submit" class="mt-2 bg-green-600 text-white px-4 py-2 rounded">Post Comment</button>
                </form>

                <!-- Comments List -->
                <div id="commentsList" class="space-y-4"></div>
            </div>
        </div>
    </div>
</div>

<script>
const POST_ID = <?= (int)$post_id ?>;
const COURSE_CODE = '<?= $course_code ?>';
const SECTION_NAME = '<?= $section_name ?>';
const CURRENT_USER_ID = '<?= $user_id ?>';

function escapeHtml(str) {
    return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
}

function loadComments() {
    fetch(`/Student_Wall/Stream/fetch_post_comments.php?post_id=${POST_ID}`)
        .then(res => res.json())
        .then(data => {
            if (!data.success) return;
            const html = data.comments.map(c => {
                const badge = c.user_type === 'teacher' 
                    ? '<span class="bg-blue-100 text-blue-800 text-xs px-1.5 py-0.5 rounded ml-1">T</span>'
                    : '<span class="bg-green-100 text-green-800 text-xs px-1.5 py-0.5 rounded ml-1">S</span>';
                
                const actions = (c.user_id == CURRENT_USER_ID) 
                    ? `<div class="mt-1 flex gap-2">
                          <button type="button" class="text-xs text-blue-600" onclick="editComment(${c.comment_id}, \`${escapeHtml(c.content)}\`)">Edit</button>
                          <button type="button" class="text-xs text-red-600" onclick="deleteComment(${c.comment_id})">Delete</button>
                       </div>`
                    : '';

                return `
                <div class="bg-gray-50 p-3 rounded" data-comment-id="${c.comment_id}">
                    <div class="flex items-start gap-2">
                        <div class="w-6 h-6 bg-blue-500 text-white text-xs rounded-full flex items-center justify-center">
                            ${escapeHtml(c.user_name).charAt(0).toUpperCase()}
                        </div>
                        <div class="flex-1">
                            <div class="text-sm">
                                <span class="font-medium">${escapeHtml(c.user_name)}${badge}</span>
                                <span class="text-gray-500 ml-2">${new Date(c.created_at).toLocaleString()}</span>
                            </div>
                            <p class="text-gray-700 mt-1" id="comment-content-${c.comment_id}">${escapeHtml(c.content)}</p>
                            ${actions}
                        </div>
                    </div>
                </div>
                `;
            }).join('');
            document.getElementById('commentsList').innerHTML = html || '<p class="text-gray-500">No comments yet.</p>';
        });
}

// Post Comment
document.getElementById('commentForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const content = e.target.content.value.trim();
    if (!content) return;

    const res = await fetch('/Student_Wall/Stream/post_comment.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            post_id: POST_ID,
            content: content,
            user_id: CURRENT_USER_ID,
            user_type: '<?= $user_type ?>',
            course_code: COURSE_CODE,
            section_name: SECTION_NAME
        })
    });

    const data = await res.json();
    if (data.success) {
        e.target.reset();
        loadComments();
    } else {
        alert('Failed: ' + (data.error || 'Unknown error'));
    }
});

// Edit Comment
function editComment(id, currentContent) {
    const commentDiv = document.querySelector(`[data-comment-id="${id}"]`);
    commentDiv.innerHTML = `
        <textarea id="edit-textarea-${id}" class="w-full p-2 border rounded text-sm" rows="2">${escapeHtml(currentContent)}</textarea>
        <div class="mt-2 flex gap-2">
            <button type="button" class="text-xs bg-blue-600 text-white px-2 py-1 rounded" onclick="saveEditedComment(${id})">Save</button>
            <button type="button" class="text-xs bg-gray-500 text-white px-2 py-1 rounded" onclick="loadComments()">Cancel</button>
        </div>
    `;
}

async function saveEditedComment(id) {
    const newContent = document.getElementById(`edit-textarea-${id}`).value.trim();
    if (!newContent) {
        alert('Comment cannot be empty.');
        return;
    }

    const res = await fetch('/Student_Wall/Stream/update_comment.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ comment_id: id, content: newContent })
    });

    const data = await res.json();
    if (data.success) {
        loadComments();
    } else {
        alert('Update failed: ' + (data.error || ''));
    }
}

// Delete Comment
async function deleteComment(id) {
    if (!confirm('Delete this comment?')) return;

    const res = await fetch('/Student_Wall/Stream/delete_comment.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ comment_id: id })
    });

    const data = await res.json();
    if (data.success) {
        loadComments();
    } else {
        alert('Delete failed: ' + (data.error || ''));
    }
}

document.addEventListener('DOMContentLoaded', loadComments);
</script>

</body>
</html>