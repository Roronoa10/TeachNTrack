<?php
// user_info.php
session_start();
include '../connection.php';

// Function to get student information
function getStudentInfo($conn, $student_id) {
    $sql = "SELECT student_id as id, name, department, email, phone, created_at, approved, photo 
            FROM students 
            WHERE student_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $student_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    return null;
}

// Function to get teacher information
function getTeacherInfo($conn, $teacher_id) {
    $sql = "SELECT teacher_id as id, name, department, email, phone, created_at, approved, photo 
            FROM teachers 
            WHERE teacher_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $teacher_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    return null;
}

// Function to get all students (for admin)
function getAllStudents($conn) {
    $sql = "SELECT student_id as id, name, department, email, phone, created_at, approved, photo 
            FROM students 
            ORDER BY name";
    $result = mysqli_query($conn, $sql);
    
    $students = array();
    if (mysqli_num_rows($result) > 0) {
        while($row = mysqli_fetch_assoc($result)) {
            $students[] = $row;
        }
    }
    return $students;
}

// Function to get all teachers (for admin)
function getAllTeachers($conn) {
    $sql = "SELECT teacher_id as id, name, department, email, phone, created_at, approved, photo 
            FROM teachers 
            ORDER BY name";
    $result = mysqli_query($conn, $sql);
    
    $teachers = array();
    if (mysqli_num_rows($result) > 0) {
        while($row = mysqli_fetch_assoc($result)) {
            $teachers[] = $row;
        }
    }
    return $teachers;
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
            case 'student_info':
                if (isset($_REQUEST['id'])) {
                    $student = getStudentInfo($conn, $_REQUEST['id']);
                    if ($student) {
                        $response['success'] = true;
                        $response['data'] = $student;
                    } else {
                        $response['error'] = 'Student not found';
                    }
                } else {
                    $response['error'] = 'Student ID not provided';
                }
                break;
                
            case 'teacher_info':
                if (isset($_REQUEST['id'])) {
                    $teacher = getTeacherInfo($conn, $_REQUEST['id']);
                    if ($teacher) {
                        $response['success'] = true;
                        $response['data'] = $teacher;
                    } else {
                        $response['error'] = 'Teacher not found';
                    }
                } else {
                    $response['error'] = 'Teacher ID not provided';
                }
                break;
                
            case 'all_students':
                $students = getAllStudents($conn);
                $response['success'] = true;
                $response['data'] = $students;
                break;
                
            case 'all_teachers':
                $teachers = getAllTeachers($conn);
                $response['success'] = true;
                $response['data'] = $teachers;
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