<?php
session_start();
require_once '../connection.php';

// Allow both students and teachers
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_type'], ['student', 'teacher'])) {
    header("Location: login.php");
    exit();
}

// Get file ID from URL
$file_id = $_GET['file_id'] ?? 0;

// Fetch file details
$stmt = $conn->prepare("
    SELECT rf.*, f.folder_name, c.course_name 
    FROM resource_files rf 
    LEFT JOIN resource_folders f ON rf.folder_id = f.id 
    LEFT JOIN courses c ON rf.course_code = c.course_code 
    WHERE rf.id = ?
");
$stmt->bind_param("i", $file_id);
$stmt->execute();
$file = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$file) {
    die("File not found.");
}

$file_title = htmlspecialchars($file['file_title'] ?: $file['file_name']);
$file_type = $file['file_type'];
$file_path = $file['file_path'];
$description = htmlspecialchars($file['description'] ?? '');
$upload_date = date('M j, Y', strtotime($file['uploaded_at'] ?? $file['upload_date']));
$course_code = $file['course_code'] ?? '';
$section_name = $file['section_name'] ?? '';
$folder_name = htmlspecialchars($file['folder_name'] ?? 'No Folder');
$course_name = htmlspecialchars($file['course_name'] ?? 'Unknown Course');

// Convert server path to web-accessible URL
$web_path = str_replace('\\', '/', $file_path);
$web_path = str_replace($_SERVER['DOCUMENT_ROOT'], '', $web_path);
$web_path = ltrim($web_path, '/');
$web_url = "/" . $web_path;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $file_title; ?> - Student Wall</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .preview-container {
            min-height: 500px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8fafc;
            border-radius: 0.5rem;
            overflow: hidden;
            transition: all 0.2s ease;
        }
        .preview-image {
            max-height: 500px;
            object-fit: contain;
            max-width: 100%;
        }
        .preview-placeholder {
            text-align: center;
            color: #6b7280;
            padding: 2rem;
        }
        .preview-placeholder i {
            font-size: 4rem;
            margin-bottom: 0.5rem;
        }
        .btn-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        /* Fixed height description box with scroll */
        .description-box {
            max-height: 180px;
            overflow-y: auto;
            padding: 1rem;
            border: 1px solid #e5e7eb;
            border-radius: 0.5rem;
            background-color: #fcfcfc;
        }
        .description-box::-webkit-scrollbar {
            width: 6px;
        }
        .description-box::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        .description-box::-webkit-scrollbar-thumb {
            background: #ccc;
            border-radius: 10px;
        }
        .description-box::-webkit-scrollbar-thumb:hover {
            background: #aaa;
        }
        .preview-iframe {
    width: 100%;
    max-width: 800px;   /* optional: limit max width */
    aspect-ratio: 1 / 1.414;  /* keeps A4 proportion */
    border: none;
    display: block;
    margin: 0 auto;     /* center in section */
}


        .preview-video {
            width: 100%;
            max-height: 500px;
        }
        .preview-audio {
            width: 100%;
        }
        #pdf-preview {
            width: 100%;
            height: 500px;
            overflow: auto;
            background: #f0f0f0;
        }
        .pdf-page {
            margin-bottom: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-green-50 via-white to-emerald-50 flex flex-col transition-colors duration-500" id="body">

<div id="navbar">
<?php include '../nav.php'; ?>
</div>


<!-- Main Content -->
<div class="flex-1 flex flex-col md:flex-row p-6">
    <!-- Left Sidebar -->
    <div class="w-full md:w-1/4 mb-8 md:mb-0 md:mr-8">
        <div class="bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp">
            <h2 class="text-2xl font-bold text-center text-green-600 mb-6">Course Details</h2>

            <div class="bg-green-50 rounded-xl p-4 mb-6 border border-green-100">
                <h3 class="font-semibold text-gray-800 mb-2">Course</h3>
                <p class="text-gray-700 font-medium"><?php echo $course_name; ?></p>
                <?php if ($course_code): ?>
                    <p class="text-sm text-gray-500 mt-1"><?php echo $course_code; ?> - <?php echo $section_name; ?></p>
                <?php endif; ?>
            </div>

            <div class="bg-blue-50 rounded-xl p-4 border border-blue-100">
                <h3 class="font-semibold text-gray-800 mb-2">Your Role</h3>
                <p class="text-gray-700 font-medium capitalize"><?php echo htmlspecialchars($_SESSION['user_type']); ?></p>
                <p class="text-sm text-blue-600 mt-1">Access learning materials</p>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="mt-6 bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp" style="animation-delay: 0.2s;">
            <h3 class="text-lg font-bold text-gray-800 mb-4">Quick Actions</h3>

            <?php if (strtolower($_SESSION['user_type']) === 'teacher'): ?>
    <button onclick="location.href='../Teacher/teacher_dashboard.php'" 
            class="w-full py-3 rounded-xl font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 shadow-md transition transform hover:-translate-y-1 btn-hover mb-3">
        <i class="fas fa-home mr-2"></i> Back to Dashboard
    </button>
<?php else: ?>
    <button onclick="location.href='../Student/student_dashboard.php'" 
            class="w-full py-3 rounded-xl font-medium bg-gray-100 hover:bg-gray-200 text-gray-800 shadow-md transition transform hover:-translate-y-1 btn-hover mb-3">
        <i class="fas fa-home mr-2"></i> Back to Dashboard
    </button>
<?php endif; ?>


            <?php if ($course_code && $section_name): ?>
                <button onclick="location.href='../class.php?course_code=<?php echo urlencode($course_code); ?>&section_name=<?php echo urlencode($section_name); ?>'" 
                        class="w-full py-3 rounded-xl font-medium bg-blue-100 hover:bg-blue-200 text-blue-800 shadow-md transition transform hover:-translate-y-1 btn-hover mb-3">
                    <i class="fas fa-chalkboard-teacher mr-2"></i> Back to Class
                </button>
            <?php endif; ?>

            <button onclick="location.href='f.php<?php echo $course_code ? '?course_code=' . urlencode($course_code) . '&section_name=' . urlencode($section_name) : ''; ?>'" 
                    class="w-full py-3 rounded-xl font-medium bg-green-100 hover:bg-green-200 text-green-800 shadow-md transition transform hover:-translate-y-1 btn-hover">
                <i class="fas fa-arrow-left mr-2"></i> Back to Resources
            </button>
        </div>
    </div>

    <!-- Main File Preview Content -->
    <div class="w-full md:w-3/4">
        <div class="bg-white rounded-2xl shadow-2xl p-6 animate-fadeInUp">
            <div class="flex items-center mb-6">
                <i class="fas fa-file text-3xl text-gray-700 mr-3"></i>
                <h1 class="text-3xl font-bold text-gray-800"><?php echo $file_title; ?></h1>
            </div>

            <!-- Breadcrumb -->
            <div class="mb-6 text-sm text-gray-500">
                <a href="../<?php echo $_SESSION['user_type']; ?>_dashboard.php" class="hover:text-green-600">Dashboard</a>
                <span class="mx-2">/</span>
                <a href="resources_browse.php<?php echo $course_code ? '?course_code=' . urlencode($course_code) . '&section_name=' . urlencode($section_name) : ''; ?>" class="hover:text-green-600">Resources</a>
                <span class="mx-2">/</span>
                <span class="text-gray-700"><?php echo $file_title; ?></span>
            </div>

            <!-- File Info Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                <div class="bg-gray-50 rounded-xl p-6 border border-gray-100">
                    <h3 class="font-semibold text-gray-800 mb-3">Details</h3>
                    <ul class="space-y-2 text-sm">
                        <li><strong class="text-gray-600">Type:</strong> <?php echo strtoupper($file_type); ?></li>
                        <li><strong class="text-gray-600">Uploaded:</strong> <?php echo $upload_date; ?></li>
                        <li><strong class="text-gray-600">Folder:</strong> <?php echo $folder_name; ?></li>
                    </ul>
                </div>

                <div class="bg-gray-50 rounded-xl p-6 border border-gray-100">
                    <h3 class="font-semibold text-gray-800 mb-3">Title</h3>
                    <span class="text-gray-700"><?php echo $file_title; ?></span>
                </div>
            </div>

            <!-- Description - Fixed Height Scrollable -->
            <?php if (!empty($description)): ?>
                <div class="bg-gray-50 rounded-xl p-6 mb-8 border border-gray-100">
                    <h3 class="text-xl font-bold text-gray-800 mb-4">Description</h3>
                    <div class="description-box">
                        <?php echo nl2br($description); ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Preview Section - Direct Preview -->
            <div class="bg-gray-50 rounded-xl p-6 border border-gray-100">
                <h3 class="text-xl font-bold text-gray-800 mb-4">Preview</h3>

                <div class="preview-container">
                    <?php
                    if (in_array($file_type, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                        // Image preview
                        echo "<img src='$web_url' alt='Preview' class='preview-image'>";
                    } else if ($file_type === 'pdf') {
                        // PDF preview using iframe
                      echo "
<div class='relative w-full flex justify-center cursor-pointer' onclick=\"openPdfModal('$web_url')\">
    <iframe src='$web_url#toolbar=0&navpanes=0&scrollbar=0' class='preview-iframe'></iframe>
    <div class='absolute inset-0'></div>
</div>";




                    } else if (in_array($file_type, ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'])) {
                        // Office documents using Microsoft Office Online Viewer
                        $full_file_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$web_url";
                        $office_online_url = "https://view.officeapps.live.com/op/embed.aspx?src=" . urlencode($full_file_url);
                        echo "<iframe src='$office_online_url' class='preview-iframe'></iframe>";
                    } else if (in_array($file_type, ['mp4', 'webm'])) {
                        // Video files
                        echo "<video controls class='preview-video'><source src='$web_url' type='video/$file_type'>Your browser does not support the video tag.</video>";
                    } else if (in_array($file_type, ['mp3', 'wav', 'ogg'])) {
                        // Audio files
                        echo "<div class='w-full flex items-center justify-center'><audio controls class='preview-audio'><source src='$web_url' type='audio/$file_type'>Your browser does not support the audio tag.</audio></div>";
                    } else if ($file_type === 'txt') {
                        // Text files - load via AJAX
                        echo "<div id='text-preview' class='w-full h-full p-4 bg-white overflow-auto'></div>";
                    } else {
                        // Generic icon for unsupported types
                        $icon_class = "fa-file";
                        $icon_color = "text-gray-400";
                        
                        if ($file_type === 'zip' || $file_type === 'rar') {
                            $icon_class = "fa-file-archive";
                            $icon_color = "text-purple-500";
                        }
                        
                        echo "
                        <div class='preview-placeholder'>
                            <i class='fas $icon_class text-6xl $icon_color'></i>
                            <p class='text-lg font-medium'>" . strtoupper($file_type) . " File</p>
                            <p class='text-sm text-gray-500 mt-2'>Preview not available for this file type</p>
                        </div>";
                    }
                    ?>
                </div>
                
                
            </div>

            <!-- Download Button -->
            <div class="mt-6 text-center">
                <a href="<?php echo $web_url; ?>" download class="inline-block w-full  py-4 bg-green-600 hover:bg-green-700 text-white text-center rounded-xl font-medium shadow-md transition transform hover:-translate-y-3 btn-hover">
                    <i class="fas fa-download mr-2"></i> Download File
                </a>
            </div>

        </div>
    </div>
</div>

<!-- Footer -->
<footer class="bg-gray-800 text-white py-6 px-6 mt-auto transition-all duration-500">
    <div class="max-w-7xl mx-auto text-center">
        <p class="text-gray-400">© <?php echo date('Y'); ?> Student Wall. All rights reserved.</p>
    </div>
</footer>

<script>
// Load text files for preview
document.addEventListener('DOMContentLoaded', function() {
    const textPreview = document.getElementById('text-preview');
    if (!textPreview) return;

    const textUrl = '<?php echo $web_url; ?>';
    
    fetch(textUrl)
        .then(response => response.text())
        .then(data => {
            // Limit preview to first 5000 characters
            const previewText = data.length > 5000 ? data.substring(0, 5000) + '...' : data;
            textPreview.textContent = previewText;
            textPreview.style.whiteSpace = 'pre-wrap';
            textPreview.style.fontFamily = 'monospace';
        })
        .catch(error => {
            console.error("Error loading text file:", error);
            textPreview.innerHTML = '<div class="text-center py-4">Failed to load text preview. <a href="<?php echo $web_url; ?>" target="_blank" class="text-blue-600 underline">Open in new tab</a></div>';
        });
});
</script>


<!-- PDF Fullscreen Modal -->
<div id="pdfModal"
     class="fixed inset-0 bg-black bg-opacity-90 z-50 hidden flex justify-center items-center overflow-hidden">
  <!-- Large Close Button -->
  <button onclick="closePdfModal()"
          class="absolute top-6 right-6 w-20 h-20 flex items-center justify-center rounded-full
                 bg-white/90 hover:bg-gray-200 text-black text-7xl font-extrabold shadow-2xl
                 transition-transform transform hover:scale-110">
    &times;
  </button>

  <!-- PDF iframe -->
  <iframe id="pdfFrame"
          class="w-9/12 h-5/6 border-0 shadow-xl"></iframe>
</div>

<script>
function openPdfModal(url) {
    document.getElementById("navbar").classList.add("hidden");
    document.body.classList.add("overflow-hidden");      // <─ NEW
    const modal = document.getElementById("pdfModal");
    const frame = document.getElementById("pdfFrame");
    frame.src = url + "#toolbar=0&navpanes=0&scrollbar=0&view=FitH&zoom=page-fit";
    modal.classList.remove("hidden");
}

function closePdfModal() {
    document.getElementById("navbar").classList.remove("hidden");
    document.body.classList.remove("overflow-hidden");   // <─ NEW
    const modal = document.getElementById("pdfModal");
    const frame = document.getElementById("pdfFrame");
    frame.src = "";
    modal.classList.add("hidden");
}
</script>



</body>
</html>