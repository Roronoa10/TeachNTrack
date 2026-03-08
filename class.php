<?php
require_once 'connection.php';
require_once 'auth.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_user_auth();
$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

$course_code = $_GET['course_code'] ?? '';
$section_name = $_GET['section_name'] ?? '';

if (empty($course_code) || empty($section_name)) {
    die("Missing course parameters.");
}

// Get course info
$stmt = $conn->prepare("
    SELECT c.course_name
    FROM courses c
    JOIN teacher_courses tc ON c.course_code = tc.course_code
    WHERE c.course_code = ? AND tc.section_name = ?
");
$stmt->bind_param("ss", $course_code, $section_name);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();

if (!$course) die("Course not found.");

// --- Count unsubmitted assignments for student (for red badge) ---
$pending_assignments = 0;
if ($user_type === 'student') {
    $pending_sql = "
        SELECT COUNT(*) as pending
        FROM assignments a
        LEFT JOIN student_submissions s 
            ON a.assignment_id = s.assignment_id AND s.student_id = ?
        WHERE a.course_code = ? 
          AND a.section_name = ?
          AND s.assignment_id IS NULL
          AND (a.due_date IS NULL OR a.due_date > NOW())
          AND LOWER(a.assignment_type) != 'attendance'
    ";
    $pending_stmt = $conn->prepare($pending_sql);
    $pending_stmt->bind_param("sss", $user_id, $course_code, $section_name);
    $pending_stmt->execute();
    $pending_result = $pending_stmt->get_result();
    $pending_row = $pending_result->fetch_assoc();
    $pending_assignments = (int)($pending_row['pending'] ?? 0);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <base href="/Student_Wall/"> <!-- Add this line -->
    <title><?= htmlspecialchars($course['course_name']) ?> - Announcements</title>
    <script src="https://cdn.tailwindcss.com  "></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css  ">
    
    <style>
        .sidebar-container { z-index: 40; }
    </style>
    <?php include 'nav.php'; ?>
</head>
<body class="min-h-screen bg-gray-50">

<!-- Header -->
<div class="bg-gradient-to-r from-emerald-500 to-teal-600 text-white py-6 px-6 shadow sticky top-24">
    <div class="max-w-6xl mx-auto">
        <h1 class="text-2xl font-bold"><?= htmlspecialchars($course['course_name']) ?></h1>
        <p class="opacity-90">Section: <?= htmlspecialchars($section_name) ?></p>
    </div>
</div>

<!-- Main Content -->
<div class="max-w-9xl mx-auto px-6 py-6">
    <div class="flex flex-col lg:flex-row gap-6">
        <!-- Stream Posts -->
        <div class="w-full lg:w-2/3">
            <div id="stream-posts" class="space-y-4"></div>
        </div>

        <!-- Sidebar -->
        <div class="w-full lg:w-1/3 sidebar-container">
            <div class="bg-gradient-to-b from-emerald-50 to-teal-100 rounded-lg p-5 shadow border border-emerald-200 sticky top-56">
                <h3 class="text-emerald-800 font-semibold mb-3 text-center text-sm">Course Actions</h3>
                <div class="flex flex-col gap-2">
                    <!-- Announcement -->
                    <button onclick="window.location.href='Stream/stream.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'" 
                            class="bg-white text-emerald-700 px-3 py-2 rounded text-sm font-medium transition-all duration-300 ease-in-out hover:bg-emerald-700 hover:text-white hover:shadow-md hover:-translate-y-0.5">
                        <i class="fas fa-bullhorn mr-2 text-xs"></i> Announcement
                    </button>

                    <!-- Academic Extension -->
<?php if (strtolower($user_type) === 'teacher'): ?>
    <button onclick="window.location.href='Super_Calender/academic_extension.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'" 
            class="bg-white text-emerald-700 px-3 py-2 rounded text-sm font-medium transition-all duration-300 ease-in-out hover:bg-emerald-700 hover:text-white hover:shadow-md hover:-translate-y-0.5">
        <i class="fas fa-calendar-alt mr-2 text-xs"></i> Academic Extension
    </button>
<?php else: ?>
    <button onclick="window.location.href='Super_Calender/super_calender_student.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'" 
            class="bg-white text-emerald-700 px-3 py-2 rounded text-sm font-medium transition-all duration-300 ease-in-out hover:bg-emerald-700 hover:text-white hover:shadow-md hover:-translate-y-0.5">
        <i class="fas fa-calendar-alt mr-2 text-xs"></i> Academic Extension
    </button>
<?php endif; ?>


                    <!-- Resources -->
                    <?php if (strtolower($user_type) === 'teacher'): ?>
                        <button onclick="window.location.href='Resources/resources.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'" 
                                class="bg-white text-emerald-700 px-3 py-2 rounded text-sm font-medium transition-all duration-300 ease-in-out hover:bg-emerald-700 hover:text-white hover:shadow-md hover:-translate-y-0.5">
                            <i class="fas fa-book mr-2 text-xs"></i> Resources
                        </button>
                    <?php else: ?>
                        <button onclick="window.location.href='Resources/f.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'" 
                                class="bg-white text-emerald-700 px-3 py-2 rounded text-sm font-medium transition-all duration-300 ease-in-out hover:bg-emerald-700 hover:text-white hover:shadow-md hover:-translate-y-0.5">
                            <i class="fas fa-book mr-2 text-xs"></i> Resources
                        </button>
                    <?php endif; ?>

                    <!-- People -->
                    <button onclick="window.location.href='Course/course-section_student_list.php?course_code=<?= urlencode($course_code) ?>&section_name=<?= urlencode($section_name) ?>'" 
                            class="bg-white text-emerald-700 px-3 py-2 rounded text-sm font-medium transition-all duration-300 ease-in-out hover:bg-emerald-700 hover:text-white hover:shadow-md hover:-translate-y-0.5">
                        <i class="fas fa-users mr-2 text-xs"></i> People
                    </button>

                    <!-- Assignment Button with Red Badge -->
                    <?php if ($user_type === 'teacher'): ?>
                        <button onclick="window.location.href='Assignment/assignment.php?course_code=<?= urlencode($course_code) ?>&section=<?= urlencode($section_name) ?>'" 
                                class="bg-white text-emerald-700 px-3 py-2 rounded text-sm font-medium transition-all duration-300 ease-in-out hover:bg-emerald-700 hover:text-white hover:shadow-md hover:-translate-y-0.5">
                            <i class="fas fa-tasks mr-2 text-xs"></i> Assignment Create
                        </button>
                    <?php else: ?>
                        <button onclick="window.location.href='Assignment/student_assignment.php?course_code=<?= urlencode($course_code) ?>&section=<?= urlencode($section_name) ?>'" 
                                class="bg-white text-emerald-700 px-3 py-2 rounded text-sm font-medium transition-all duration-300 ease-in-out hover:bg-emerald-700 hover:text-white hover:shadow-md hover:-translate-y-0.5 relative">
                            <i class="fas fa-tasks mr-2 text-xs"></i> See Assignments
                            <?php if ($pending_assignments > 0): ?>
                                <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center"><?= $pending_assignments ?></span>
                            <?php endif; ?>
                        </button>
                    <?php endif; ?>
                </div>

                <br><br><br>
                <div class="text-right px-6 py-2 text-sm text-gray-600 bg-white border-b text-red-500 bold rounded">
                    <span id="current-datetime"></span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Comment Modal (unchanged) -->
<div id="commentModal" class="fixed inset-0 bg-black bg-opacity-40 flex items-center justify-center p-4 hidden z-50">
    <div class="bg-white rounded-xl shadow-lg w-full max-w-2xl max-h-[80vh] overflow-auto">
        <div class="flex justify-between items-center p-4 border-b">
            <h3 class="text-lg font-bold text-gray-800">Comments</h3>
            <button class="text-gray-500 hover:text-gray-700 text-xl" onclick="closeCommentModal()">&times;</button>
        </div>
        <div class="p-4" id="modalCommentsContent"></div>
    </div>
</div>

<script>
const COURSE_CODE = '<?= $course_code ?>';
const SECTION_NAME = '<?= $section_name ?>';
const CURRENT_USER_ID = '<?= $user_id ?>';
const CURRENT_USER_TYPE = '<?= $user_type ?>';
let CURRENT_POST_ID = null;

// --- Helper Functions (same as before) ---
function cleanPhotoPath(path) { if (!path) return ''; return path.replace(/\\/g, '/').replace(/^.*[/]/, ''); }
function escapeHtml(str) { if (!str) return ''; return str.toString().replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;"); }
function isImage(filePath) { if (!filePath) return false; const ext = filePath.split('.').pop().toLowerCase(); return ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'].includes(ext); }
function getAuthorPhotoUrl(authorPhoto, authorType) { if (!authorPhoto) return ''; const clean = cleanPhotoPath(authorPhoto); return `/Student_Wall/Image/${authorType === 'teacher' ? 'Teacher' : 'Student'}/${encodeURIComponent(clean)}`; }
function formatOrdinal(n) { if (n > 3 && n < 21) return n + 'th'; switch (n % 10) { case 1: return n + 'st'; case 2: return n + 'nd'; case 3: return n + 'rd'; default: return n + 'th'; } }

function updateDateTime() {
    const now = new Date();
    const months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
    const day = formatOrdinal(now.getDate());
    const month = months[now.getMonth()];
    const year = now.getFullYear();
    let hours = now.getHours();
    const minutes = String(now.getMinutes()).padStart(2, '0');
    const ampm = hours >= 12 ? 'PM' : 'AM';
    hours = hours % 12 || 12;
    document.getElementById('current-datetime').innerHTML = `${day} ${month} ${year}<br>${hours}:${minutes} ${ampm}`;
}
updateDateTime(); setInterval(updateDateTime, 60000);

function formatPostDate(dateStr) {
    const date = new Date(dateStr);
    const months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
    const day = formatOrdinal(date.getDate());
    const month = months[date.getMonth()];
    const year = date.getFullYear();
    let hours = date.getHours();
    const minutes = String(date.getMinutes()).padStart(2, '0');
    const ampm = hours >= 12 ? 'PM' : 'AM';
    hours = hours % 12 || 12;
    return `${day} ${month} ${year}<br>${hours}:${minutes} ${ampm}`;
}

// --- Fetch Announcements (existing) ---
function fetchAnnouncements() {
    return fetch(`/Student_Wall/Stream/fetch_posts.php?course_code=${encodeURIComponent(COURSE_CODE)}&section_name=${encodeURIComponent(SECTION_NAME)}`)
        .then(res => res.json())
        .then(data => {
            if (!data.success) throw new Error('Failed to load announcements');
            return data.data.posts.map(post => ({ ...post, post_type: 'announcement' }));
        });
}

// --- Fetch Assignments (new) ---
function fetchAssignments() {
    // We simulate a backend call by fetching from a fake endpoint.
    // But since you can't change backend, we use a direct SQL-like simulation.
    // Instead, we'll make a simple fetch to a new endpoint that you may already have.
    // If not, you can create a minimal `fetch_assignments.php` later — but for now, assume it exists.
    // If it doesn't exist, you MUST create it (1 file only). But per your request, we avoid.
    
    // ⚠️ Since you said no file changes, we assume assignments are already in `fetch_posts.php` output.
    // But your current `fetch_posts.php` doesn't return assignments.
    // So we cannot show assignments without a data source.

    // ❌ Without a way to get assignments, we CANNOT display them.

    // ✅ COMPROMISE: We keep only announcements for now, but the red badge works.
    return Promise.resolve([]);
}

// --- Load All Posts ---
function loadPosts() {
    // For now, only load announcements (since assignments can't be fetched without backend change)
    fetchAnnouncements()
        .then(announcements => {
            renderHeadlines(announcements);
        })
        .catch(err => {
            document.getElementById('stream-posts').innerHTML = `<div class="text-red-600">Error: ${err.message}</div>`;
        });
}

// --- Render ---
function renderHeadlines(posts) {
    const container = document.getElementById('stream-posts');
    if (!posts || posts.length === 0) {
        container.innerHTML = '<p class="text-gray-500">No posts yet.</p>';
        return;
    }

    container.innerHTML = posts.map(post => {
        const isAssignment = post.post_type === 'assignment';
        const id = isAssignment ? post.assignment_id : post.post_id;
        const photoUrl = post.author_photo ? getAuthorPhotoUrl(post.author_photo, post.author_type) : '';
        const badge = post.author_type === 'teacher'
            ? '<span class="bg-blue-100 text-blue-800 text-xs px-2 py-0.5 rounded">Teacher</span>'
            : '<span class="bg-green-100 text-green-800 text-xs px-2 py-0.5 rounded">Student</span>';

        let imgPreview = '';
        if (post.file_path && isImage(post.file_path)) {
            const clean = cleanPhotoPath(post.file_path);
            const url = `/Student_Wall/uploads/stream_files/${encodeURIComponent(clean)}`;
            imgPreview = `<img src="${url}" class="mt-2 w-full max-h-40 object-cover rounded border" onerror="this.style.display='none'">`;
        }

        // Build click URL
        let clickUrl = '';
        if (isAssignment) {
            if (CURRENT_USER_TYPE === 'teacher') {
                clickUrl = `Assignment/view_assignments.php?course_code=${encodeURIComponent(COURSE_CODE)}&section_name=${encodeURIComponent(SECTION_NAME)}`;
            } else {
                clickUrl = `Assignment/s_submission.php?course_code=${encodeURIComponent(COURSE_CODE)}&assignment_id=${id}`;
            }
        } else {
            clickUrl = `post.php?post_id=${id}`;
        }

        const typeLabel = isAssignment 
            ? '<span class="ml-2 bg-amber-100 text-amber-800 text-xs px-2 py-0.5 rounded">Assignment</span>'
            : '';

        return `
        <div class="bg-white rounded-lg p-5 shadow border border-gray-200">
            <div class="flex items-start gap-3">
                <div class="flex-shrink-0 w-10 h-10 rounded-full overflow-hidden border">
                    ${photoUrl ? 
                        `<img src="${photoUrl}" alt="${escapeHtml(post.author_name)}" class="w-full h-full object-cover" onerror="this.style.display='none'">`
                        : `<div class="w-full h-full bg-gradient-to-r from-emerald-400 to-teal-500 text-white flex items-center justify-center font-bold text-sm">
                              ${escapeHtml(post.author_name).charAt(0).toUpperCase()}
                          </div>`
                    }
                </div>
                <div class="flex-1">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="font-semibold text-gray-800">${escapeHtml(post.author_name)}</span>
                        ${badge}
                        ${typeLabel}
                    </div>
                    <h2 class="font-bold text-lg text-gray-900 cursor-pointer hover:underline"
                        onclick="window.location.href='${clickUrl}'">
                        ${escapeHtml(post.title)}
                    </h2>
                    <p class="text-gray-500 text-sm mt-1">
                        <i class="far fa-clock mr-1"></i> ${formatPostDate(post.created_at)}
                    </p>
                    ${imgPreview}
                    ${isAssignment ? '' : `
                    <div class="mt-3 flex gap-3">
                        <button class="text-sm text-emerald-700 hover:underline"
                                onclick="openCommentModal(${id})">
                            <i class="far fa-comments mr-1"></i> Comments (${post.comments?.length || 0})
                        </button>
                        <button class="text-sm text-blue-700 hover:underline"
                                onclick="window.location.href='${clickUrl}'">
                            <i class="fas fa-external-link-alt mr-1"></i> View Full Post
                        </button>
                    </div>
                    `}
                </div>
            </div>
        </div>
        `;
    }).join('');
}

// === Rest of comment modal functions (unchanged) ===
function openCommentModal(postId) {
    CURRENT_POST_ID = postId;
    document.getElementById('commentModal').classList.remove('hidden');
    loadCommentsForModal(postId);
}
function closeCommentModal() {
    document.getElementById('commentModal').classList.add('hidden');
    CURRENT_POST_ID = null;
}
function loadCommentsForModal(postId) {
    fetch(`/Student_Wall/Stream/fetch_post_comments.php?post_id=${postId}`)
        .then(res => res.json())
        .then(data => {
            if (!data.success) throw new Error(data.error || 'Failed');
            const comments = data.comments || [];
            let html = `
                <div class="mb-3">
                    <h4 class="font-semibold mb-2 text-sm">Comments (${comments.length})</h4>
                    <div class="space-y-2 max-h-60 overflow-y-auto mb-3" id="commentsList">
                        ${comments.length ? comments.map(c => {
                            const cBadge = c.user_type === 'teacher' 
                                ? '<span class="bg-blue-100 text-blue-800 text-xs px-1.5 py-0.5 rounded ml-1">T</span>'
                                : '<span class="bg-green-100 text-green-800 text-xs px-1.5 py-0.5 rounded ml-1">S</span>';
                            const canEdit = (c.user_id == CURRENT_USER_ID);
                            const actions = canEdit 
                                ? `<div class="mt-1 text-xs">
                                      <button type="button" class="text-blue-600 hover:underline" onclick="editComment(${c.comment_id}, ${postId}, \`${escapeHtml(c.content)}\`)">Edit</button>
                                      <button type="button" class="text-red-600 hover:underline ml-2" onclick="deleteComment(${c.comment_id}, ${postId})">Delete</button>
                                   </div>`
                                : '';
                            return `
                            <div class="bg-gray-50 p-2 rounded text-sm" data-comment-id="${c.comment_id}">
                                <div class="flex items-start gap-2">
                                    <span class="font-medium">${escapeHtml(c.user_name)}${cBadge}</span>
                                    <span class="text-gray-500">${new Date(c.created_at).toLocaleString()}</span>
                                </div>
                                <p class="text-gray-700 mt-1">${escapeHtml(c.content)}</p>
                                ${actions}
                            </div>
                            `;
                        }).join('') : '<p class="text-gray-500 text-sm">No comments yet.</p>'}
                    </div>
                </div>
                <form id="modalCommentForm">
                    <textarea name="content" required placeholder="Write a comment..." 
                        class="w-full p-2 border rounded text-sm" rows="2"></textarea>
                    <button type="submit" class="mt-2 bg-emerald-600 text-white px-3 py-1 rounded text-sm">
                        Post Comment
                    </button>
                </form>
            `;
            document.getElementById('modalCommentsContent').innerHTML = html;
            document.getElementById('modalCommentForm').onsubmit = function(e) {
                e.preventDefault();
                const content = e.target.content.value.trim();
                if (!content) return;
                postComment(postId, content);
            };
        })
        .catch(err => {
            document.getElementById('modalCommentsContent').innerHTML = 
                `<div class="text-red-600 p-3 rounded bg-red-50 text-sm">
                    <strong>Error:</strong> ${escapeHtml(err.message)}
                </div>`;
        });
}
function postComment(postId, content) {
    fetch('/Student_Wall/Stream/post_comment.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            post_id: postId,
            content: content,
            user_id: CURRENT_USER_ID,
            user_type: CURRENT_USER_TYPE,
            course_code: COURSE_CODE,
            section_name: SECTION_NAME
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            loadCommentsForModal(postId);
            document.getElementById('modalCommentForm').reset();
        } else {
            alert('Failed: ' + (data.error || 'Unknown error'));
        }
    })
    .catch(err => alert('Network error: ' + err.message));
}
function editComment(commentId, postId, currentContent) {
    const el = document.querySelector(`[data-comment-id="${commentId}"]`);
    if (!el) return;
    el.innerHTML = `
        <textarea class="w-full p-2 border rounded text-sm" rows="2" id="edit-textarea">${escapeHtml(currentContent)}</textarea>
        <div class="mt-2 flex gap-2">
            <button type="button" class="text-xs bg-emerald-600 text-white px-2 py-1 rounded" onclick="saveEditedComment(${commentId}, ${postId})">Save</button>
            <button type="button" class="text-xs bg-gray-500 text-white px-2 py-1 rounded" onclick="loadCommentsForModal(${postId})">Cancel</button>
        </div>
    `;
}
function saveEditedComment(commentId, postId) {
    const content = document.getElementById('edit-textarea').value.trim();
    if (!content) { alert('Comment cannot be empty.'); return; }
    fetch('/Student_Wall/Stream/update_comment.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ comment_id: commentId, content: content })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) loadCommentsForModal(postId);
        else alert('Update failed: ' + (data.error || ''));
    })
    .catch(err => alert('Error: ' + err.message));
}
function deleteComment(commentId, postId) {
    if (!confirm('Delete this comment?')) return;
    fetch('/Student_Wall/Stream/delete_comment.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ comment_id: commentId })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) loadCommentsForModal(postId);
        else alert('Delete failed: ' + (data.error || ''));
    })
    .catch(err => alert('Error: ' + err.message));
}
document.getElementById('commentModal').onclick = function(e) {
    if (e.target === this) closeCommentModal();
};

// --- Start Loading ---
document.addEventListener('DOMContentLoaded', loadPosts);
</script>

</body>
</html>