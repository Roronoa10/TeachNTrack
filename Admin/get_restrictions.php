<?php
session_start();
require_once '../connection.php';

// Admin authentication
if (!isset($_SESSION['admin_logged_in'])) {
    exit('Access denied');
}

$semester_id = (int)$_GET['semester_id'] ?? 0;

try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=studentwall;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->prepare("SELECT id, restricted_date, reason, created_at 
                          FROM restricted_dates 
                          WHERE semester_id = ? 
                          ORDER BY restricted_date");
    $stmt->execute([$semester_id]);
    $restrictions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($restrictions)) {
        echo '<div class="text-center py-4 text-slate-500">No restricted dates found.</div>';
    } else {
        echo '<div class="space-y-2">';
        foreach ($restrictions as $r) {
            echo '<div class="flex items-center justify-between p-3 bg-rose-50 border border-rose-200 rounded-lg">';
            echo '<div>';
            echo '<div class="font-medium text-slate-800">' . date('F j, Y (l)', strtotime($r['restricted_date'])) . '</div>';
            if ($r['reason']) {
                echo '<div class="text-sm text-slate-600 mt-1">' . htmlspecialchars($r['reason']) . '</div>';
            }
            echo '<div class="text-xs text-slate-500 mt-1">Added: ' . date('M j, Y', strtotime($r['created_at'])) . '</div>';
            echo '</div>';
            echo '<a href="?remove_restriction=' . $r['id'] . '" onclick="return confirm(\'Remove this restriction?\')" 
                   class="px-3 py-1 bg-rose-100 text-rose-700 hover:bg-rose-200 rounded-lg text-sm transition-colors">
                   Remove</a>';
            echo '</div>';
        }
        echo '</div>';
    }
} catch (Exception $e) {
    echo '<div class="text-rose-600 p-4">Error loading restrictions: ' . htmlspecialchars($e->getMessage()) . '</div>';
}
?>