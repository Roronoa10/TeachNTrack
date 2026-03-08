<?php
require_once 'connection.php';
require_once 'auth.php';

// Verify user login
if (
    !isset($_SESSION['user_id']) && 
    !isset($_SESSION['admin_logged_in'])
) {
    header("HTTP/1.1 401 Unauthorized");
    exit();
}

$id = $_GET['id'] ?? '';
$type = $_GET['type'] ?? '';

if (empty($id) || empty($type)) {
    header("HTTP/1.1 400 Bad Request");
    exit();
}

// Set table parameters
$table = ($type === 'teacher') ? 'teachers' : 'students';
$id_column = ($type === 'teacher') ? 'teacher_id' : 'student_id';

// Fetch photo data
$stmt = $conn->prepare("SELECT photo FROM $table WHERE $id_column = ?");
$stmt->bind_param("s", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    serve_default_image();
}

$row = $result->fetch_assoc();

// If photo is NULL or empty string
if (empty($row['photo'])) {
    serve_default_image();
}

// Check if photo contains binary data (BLOB) or file path/URL
if (is_binary_image($row['photo'])) {
    // Output binary image data directly
    header("Content-Type: image/jpeg"); // Default to JPEG
    echo $row['photo'];
} else {
    // Handle file path or URL
    $photo_path = $row['photo'];
    
    // Check if it's a URL
    if (filter_var($photo_path, FILTER_VALIDATE_URL)) {
        header("Location: $photo_path");
        exit();
    }
    
    // Clean up the path (remove ../ or ./ if present)
    $clean_path = ltrim(str_replace(['../', './'], '', $photo_path), '/');
    
    // Build absolute path based on your directory structure
    $absolute_path = realpath(__DIR__ . '/' . $clean_path);
    
    // Security check - ensure the path is within our directory structure
    $base_dir = realpath(__DIR__);
    if ($absolute_path === false || strpos($absolute_path, $base_dir) !== 0) {
        serve_default_image();
    }
    
    if ($absolute_path && file_exists($absolute_path)) {
        $mime_type = mime_content_type($absolute_path);
        header("Content-Type: $mime_type");
        readfile($absolute_path);
    } else {
        // Try alternative path resolution (for backward compatibility)
        $alternative_path = realpath(__DIR__ . '/../' . $clean_path);
        if ($alternative_path && file_exists($alternative_path)) {
            $mime_type = mime_content_type($alternative_path);
            header("Content-Type: $mime_type");
            readfile($alternative_path);
        } else {
            serve_default_image();
        }
    }
}

function serve_default_image() {
    $default_image = __DIR__ . '/../assets/default_profile.png';
    if (file_exists($default_image)) {
        header("Content-Type: image/png");
        readfile($default_image);
    } else {
        header("HTTP/1.1 404 Not Found");
        echo "Image not found";
    }
    exit();
}

function is_binary_image($data) {
    // Simple check for binary data (BLOB)
    return preg_match('~[^\x20-\x7E\t\r\n]~', $data) > 0;
}