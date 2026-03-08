<?php
// course_info.php
session_start();
include '../connection.php';

// Function to fetch all courses
function getAllCourses($conn) {
    $sql = "SELECT c.*, 
                   (SELECT COUNT(*) FROM student_courses sc WHERE sc.course_code = c.course_code) AS enrolled_students
            FROM courses c 
            ORDER BY c.course_code";
    $result = mysqli_query($conn, $sql);
    
    $courses = array();
    if (mysqli_num_rows($result) > 0) {
        while($row = mysqli_fetch_assoc($result)) {
            $courses[] = $row;
        }
    }
    return $courses;
}

// Function to fetch course by course code
function getCourseByCode($conn, $course_code) {
    $sql = "SELECT c.*, 
                   (SELECT COUNT(*) FROM student_courses sc WHERE sc.course_code = c.course_code) AS enrolled_students
            FROM courses c 
            WHERE c.course_code = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $course_code);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    return null;
}

// Function to get course schedule with seat information
function getCourseSchedule($conn, $course_code) {
    $sql = "SELECT ss.*, 
                   s.total_seats,
                   (SELECT COUNT(*) FROM student_courses sc 
                    WHERE sc.course_code = ss.course_code AND sc.section_name = ss.section_name) AS enrolled_students
            FROM section_schedule ss
            JOIN sections s ON ss.course_code = s.course_code AND ss.section_name = s.section_name
            WHERE ss.course_code = ?
            ORDER BY ss.section_name, ss.class_day, ss.start_time";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $course_code);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $schedule = array();
    if (mysqli_num_rows($result) > 0) {
        while($row = mysqli_fetch_assoc($result)) {
            $row['available_seats'] = $row['total_seats'] - $row['enrolled_students'];
            $schedule[] = $row;
        }
    }
    return $schedule;
}

// Function to get complete course information
function getCompleteCourseInfo($conn, $course_code) {
    $course = getCourseByCode($conn, $course_code);
    if (!$course) return null;
    
    $course['schedule'] = getCourseSchedule($conn, $course_code);
    return $course;
}

// Initialize response array
$response = [
    'success' => false,
    'data' => null,
    'error' => null
];

// Handle requests
if ($_SERVER['REQUEST_METHOD'] === 'GET' || $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_REQUEST['action'] ?? '';
    
    try {
        switch ($action) {
            case 'all_courses':
                $courses = getAllCourses($conn);
                $response['success'] = true;
                $response['data'] = $courses;
                break;
                
            case 'course_info':
                if (isset($_REQUEST['code'])) {
                    $course_info = getCompleteCourseInfo($conn, $_REQUEST['code']);
                    if ($course_info) {
                        $response['success'] = true;
                        $response['data'] = $course_info;
                    } else {
                        $response['error'] = 'Course not found';
                    }
                } else {
                    $response['error'] = 'Course code not provided';
                }
                break;
                
            case 'course_schedule':
                if (isset($_REQUEST['code'])) {
                    $schedule = getCourseSchedule($conn, $_REQUEST['code']);
                    if (!empty($schedule)) {
                        $response['success'] = true;
                        $response['data'] = $schedule;
                    } else {
                        $response['error'] = 'No schedule found for this course';
                    }
                } else {
                    $response['error'] = 'Course code not provided';
                }
                break;
                
            default:
                $response['error'] = 'Invalid action';
        }
    } catch (Exception $e) {
        $response['error'] = $e->getMessage();
    }
} else {
    $response['error'] = 'Invalid request method';
}

// Close connection
mysqli_close($conn);

// Return the response array for other scripts to use
header('Content-Type: application/json');
echo json_encode($response);
exit;

?>