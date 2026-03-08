<?php
require_once '../auth.php';
require_once '../connection.php';

// Check login
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
    header("Location: ../login.php");
    exit;
}

if (isset($_GET['id'])) {
    $notification_id = intval($_GET['id']);
    $user_id = $_SESSION['user_id'];
    
    // Mark notification as read
    $update_stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $update_stmt->bind_param("ii", $notification_id, $user_id);
    $update_stmt->execute();
    $update_stmt->close();
}

// Redirect to the intended page or back to notifications
$redirect_url = $_GET['redirect'] ?? 'notifications.php';
header("Location: " . $redirect_url);
exit;
?>