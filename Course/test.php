<?php
// test.php

// Helper: Call local API using cURL
function callAPI($url) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);

    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        return ['success' => false, 'data' => null, 'error' => 'cURL error: ' . curl_error($ch)];
    }

    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($status !== 200) {
        return ['success' => false, 'data' => null, 'error' => "HTTP status $status from $url"];
    }

    $decoded = json_decode($response, true);
    if ($decoded === null) {
        return ['success' => false, 'data' => null, 'error' => 'Invalid JSON from: ' . $url];
    }

    return $decoded;
}

// Helper: Display test result
function displayTest($title, $data) {
    echo "<h2>$title</h2>";
    if ($data['success']) {
        echo "<div style='color:green;'>✓ Success</div>";
        echo "<pre>" . htmlspecialchars(print_r($data['data'], true)) . "</pre>";
    } else {
        echo "<div style='color:red;'>✗ Error: " . htmlspecialchars($data['error']) . "</div>";
    }
    echo "<hr>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>API Test Results</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h1 { color: #333; border-bottom: 1px solid #ddd; }
        h2 { color: #444; margin-top: 30px; }
        pre { 
            background: #f5f5f5; 
            padding: 10px; 
            border-radius: 5px;
            overflow-x: auto;
        }
        hr { margin: 20px 0; border: 0; border-top: 1px solid #eee; }
    </style>
</head>
<body>

<h1>User Information Tests</h1>

<?php
$base = 'http://localhost/Student_Wall';

// All user_info.php calls (in Data/)
displayTest("Student Info (ID: 221902071)", callAPI("$base/Data/user_info.php?action=student_info&id=221902071"));
displayTest("Teacher Info (ID: 1000)", callAPI("$base/Data/user_info.php?action=teacher_info&id=1000"));
displayTest("All Students", callAPI("$base/Data/user_info.php?action=all_students"));
displayTest("All Teachers", callAPI("$base/Data/user_info.php?action=all_teachers"));
?>

<h1>Course Information Tests</h1>

<?php
// All course_info.php calls (in Data/)
displayTest("All Courses", callAPI("$base/Data/course_info.php?action=all_courses"));
displayTest("Course Info (CSE 101)", callAPI("$base/Data/course_info.php?action=course_info&code=CSE+101"));
displayTest("Course Schedule (CSE 101)", callAPI("$base/Data/course_info.php?action=course_schedule&code=CSE+101"));
?>

<h1>Error Case Tests</h1>

<?php
// Invalid and missing cases
displayTest("Invalid Student ID", callAPI("$base/Data/user_info.php?action=student_info&id=INVALID"));
displayTest("Invalid Course Code", callAPI("$base/Data/course_info.php?action=course_info&code=INVALID"));
displayTest("Missing Action Parameter", callAPI("$base/Data/user_info.php"));
displayTest("Invalid Action", callAPI("$base/Data/course_info.php?action=invalid_action"));
?>

</body>
</html>
