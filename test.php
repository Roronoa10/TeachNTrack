<?php
session_start();
include 'connection.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Test - Section Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
</head>
<body class="bg-gray-100 p-6">
    <div class="max-w-7xl mx-auto">
        <h1 class="text-3xl font-bold text-gray-800 mb-6">Database Test - Section Management</h1>
        
        <?php
        // Test 1: Check departments
        echo "<div class='mb-8 bg-white p-6 rounded-lg shadow'>";
        echo "<h2 class='text-xl font-bold text-gray-700 mb-4'><i class='fas fa-building mr-2 text-blue-500'></i>Departments from courses table</h2>";
        $dept_query = "SELECT DISTINCT department FROM courses WHERE department IS NOT NULL AND department != '' ORDER BY department";
        $dept_result = $conn->query($dept_query);
        
        if ($dept_result->num_rows > 0) {
            echo "<p class='text-green-600 mb-2'><i class='fas fa-check-circle'></i> Found {$dept_result->num_rows} departments</p>";
            echo "<table class='min-w-full border border-gray-300'>";
            echo "<thead><tr class='bg-gray-100'><th class='border p-2'>Department</th></tr></thead>";
            echo "<tbody>";
            while($dept = $dept_result->fetch_assoc()) {
                echo "<tr><td class='border p-2'>{$dept['department']}</td></tr>";
            }
            echo "</tbody></table>";
        } else {
            echo "<p class='text-red-600'><i class='fas fa-exclamation-circle'></i> No departments found in courses table</p>";
        }
        echo "</div>";
        
        // Test 2: Check courses for CSE department
        echo "<div class='mb-8 bg-white p-6 rounded-lg shadow'>";
        echo "<h2 class='text-xl font-bold text-gray-700 mb-4'><i class='fas fa-book mr-2 text-green-500'></i>Courses for CSE Department</h2>";
        $cse_query = "SELECT course_code, course_name, department FROM courses WHERE department = 'CSE' ORDER BY course_name";
        $cse_result = $conn->query($cse_query);
        
        if ($cse_result->num_rows > 0) {
            echo "<p class='text-green-600 mb-2'><i class='fas fa-check-circle'></i> Found {$cse_result->num_rows} courses for CSE department</p>";
            echo "<table class='min-w-full border border-gray-300'>";
            echo "<thead><tr class='bg-gray-100'><th class='border p-2'>Course Code</th><th class='border p-2'>Course Name</th><th class='border p-2'>Department</th></tr></thead>";
            echo "<tbody>";
            while($course = $cse_result->fetch_assoc()) {
                echo "<tr>";
                echo "<td class='border p-2'>{$course['course_code']}</td>";
                echo "<td class='border p-2'>{$course['course_name']}</td>";
                echo "<td class='border p-2'>{$course['department']}</td>";
                echo "</tr>";
            }
            echo "</tbody></table>";
        } else {
            echo "<p class='text-red-600'><i class='fas fa-exclamation-circle'></i> No courses found for CSE department</p>";
        }
        echo "</div>";
        
        // Test 3: Check all courses
        echo "<div class='mb-8 bg-white p-6 rounded-lg shadow'>";
        echo "<h2 class='text-xl font-bold text-gray-700 mb-4'><i class='fas fa-list mr-2 text-purple-500'></i>All Courses in Database</h2>";
        $all_courses_query = "SELECT course_code, course_name, department, course_type FROM courses ORDER BY department, course_name";
        $all_courses_result = $conn->query($all_courses_query);
        
        if ($all_courses_result->num_rows > 0) {
            echo "<p class='text-green-600 mb-2'><i class='fas fa-check-circle'></i> Found {$all_courses_result->num_rows} total courses</p>";
            echo "<table class='min-w-full border border-gray-300'>";
            echo "<thead><tr class='bg-gray-100'>";
            echo "<th class='border p-2'>Course Code</th>";
            echo "<th class='border p-2'>Course Name</th>";
            echo "<th class='border p-2'>Department</th>";
            echo "<th class='border p-2'>Type</th>";
            echo "</tr></thead>";
            echo "<tbody>";
            while($course = $all_courses_result->fetch_assoc()) {
                echo "<tr>";
                echo "<td class='border p-2'>{$course['course_code']}</td>";
                echo "<td class='border p-2'>{$course['course_name']}</td>";
                echo "<td class='border p-2'>{$course['department']}</td>";
                echo "<td class='border p-2'>{$course['course_type']}</td>";
                echo "</tr>";
            }
            echo "</tbody></table>";
        } else {
            echo "<p class='text-red-600'><i class='fas fa-exclamation-circle'></i> No courses found in database</p>";
        }
        echo "</div>";
        
        // Test 4: Check sections for a specific course (e.g., CSE 101)
        echo "<div class='mb-8 bg-white p-6 rounded-lg shadow'>";
        echo "<h2 class='text-xl font-bold text-gray-700 mb-4'><i class='fas fa-users mr-2 text-yellow-500'></i>Sections for CSE 101</h2>";
        $sections_query = "SELECT s.*, t.name as teacher_name, t.teacher_id 
                          FROM sections s 
                          LEFT JOIN teachers t ON s.assigned_teacher_id = t.teacher_id 
                          WHERE s.course_code = 'CSE 101' 
                          ORDER BY s.section_name";
        $sections_result = $conn->query($sections_query);
        
        if ($sections_result->num_rows > 0) {
            echo "<p class='text-green-600 mb-2'><i class='fas fa-check-circle'></i> Found {$sections_result->num_rows} sections for CSE 101</p>";
            echo "<table class='min-w-full border border-gray-300'>";
            echo "<thead><tr class='bg-gray-100'>";
            echo "<th class='border p-2'>ID</th>";
            echo "<th class='border p-2'>Course Code</th>";
            echo "<th class='border p-2'>Section</th>";
            echo "<th class='border p-2'>Total Seats</th>";
            echo "<th class='border p-2'>Teacher</th>";
            echo "<th class='border p-2'>Students Assigned</th>";
            echo "</tr></thead>";
            echo "<tbody>";
            while($section = $sections_result->fetch_assoc()) {
                echo "<tr>";
                echo "<td class='border p-2'>{$section['id']}</td>";
                echo "<td class='border p-2'>{$section['course_code']}</td>";
                echo "<td class='border p-2'>{$section['section_name']}</td>";
                echo "<td class='border p-2'>{$section['total_seats']}</td>";
                echo "<td class='border p-2'>" . ($section['teacher_name'] ?? 'No Teacher') . "</td>";
                echo "<td class='border p-2'>{$section['total_student_assign']}</td>";
                echo "</tr>";
            }
            echo "</tbody></table>";
        } else {
            echo "<p class='text-red-600'><i class='fas fa-exclamation-circle'></i> No sections found for CSE 101</p>";
        }
        echo "</div>";
        
        // Test 5: Check all sections
        echo "<div class='mb-8 bg-white p-6 rounded-lg shadow'>";
        echo "<h2 class='text-xl font-bold text-gray-700 mb-4'><i class='fas fa-layer-group mr-2 text-red-500'></i>All Sections in Database</h2>";
        $all_sections_query = "SELECT s.*, c.course_name, c.department, t.name as teacher_name
                              FROM sections s 
                              JOIN courses c ON s.course_code = c.course_code
                              LEFT JOIN teachers t ON s.assigned_teacher_id = t.teacher_id
                              ORDER BY c.department, c.course_name, s.section_name";
        $all_sections_result = $conn->query($all_sections_query);
        
        if ($all_sections_result->num_rows > 0) {
            echo "<p class='text-green-600 mb-2'><i class='fas fa-check-circle'></i> Found {$all_sections_result->num_rows} total sections</p>";
            echo "<table class='min-w-full border border-gray-300'>";
            echo "<thead><tr class='bg-gray-100'>";
            echo "<th class='border p-2'>Department</th>";
            echo "<th class='border p-2'>Course</th>";
            echo "<th class='border p-2'>Section</th>";
            echo "<th class='border p-2'>Teacher</th>";
            echo "<th class='border p-2'>Seats</th>";
            echo "<th class='border p-2'>Assigned</th>";
            echo "<th class='border p-2'>Available</th>";
            echo "</tr></thead>";
            echo "<tbody>";
            while($section = $all_sections_result->fetch_assoc()) {
                echo "<tr>";
                echo "<td class='border p-2'>{$section['department']}</td>";
                echo "<td class='border p-2'>{$section['course_code']} - {$section['course_name']}</td>";
                echo "<td class='border p-2'>{$section['section_name']}</td>";
                echo "<td class='border p-2'>" . ($section['teacher_name'] ?? 'No Teacher') . "</td>";
                echo "<td class='border p-2'>{$section['total_seats']}</td>";
                echo "<td class='border p-2'>{$section['total_student_assign']}</td>";
                echo "<td class='border p-2'>{$section['seat_left']}</td>";
                echo "</tr>";
            }
            echo "</tbody></table>";
        } else {
            echo "<p class='text-red-600'><i class='fas fa-exclamation-circle'></i> No sections found in database</p>";
        }
        echo "</div>";
        
        // Test 6: Check connection and basic queries
        echo "<div class='mb-8 bg-white p-6 rounded-lg shadow'>";
        echo "<h2 class='text-xl font-bold text-gray-700 mb-4'><i class='fas fa-database mr-2 text-indigo-500'></i>Database Connection Test</h2>";
        
        if ($conn) {
            echo "<p class='text-green-600 mb-2'><i class='fas fa-check-circle'></i> Database connection successful</p>";
            
            // Test sample query
            $test_query = "SELECT COUNT(*) as total_courses FROM courses";
            $test_result = $conn->query($test_query);
            if ($test_result) {
                $row = $test_result->fetch_assoc();
                echo "<p class='text-green-600'><i class='fas fa-check-circle'></i> Query execution successful: {$row['total_courses']} courses found</p>";
            } else {
                echo "<p class='text-red-600'><i class='fas fa-exclamation-circle'></i> Query failed: " . $conn->error . "</p>";
            }
        } else {
            echo "<p class='text-red-600'><i class='fas fa-exclamation-circle'></i> Database connection failed</p>";
        }
        echo "</div>";
        
        // Test 7: Show PHP GET parameters
        echo "<div class='mb-8 bg-white p-6 rounded-lg shadow'>";
        echo "<h2 class='text-xl font-bold text-gray-700 mb-4'><i class='fas fa-code mr-2 text-pink-500'></i>Current GET Parameters</h2>";
        echo "<pre class='bg-gray-100 p-4 rounded'>";
        print_r($_GET);
        echo "</pre>";
        echo "</div>";
        ?>
        
        <div class="bg-white p-6 rounded-lg shadow">
            <h2 class="text-xl font-bold text-gray-700 mb-4"><i class="fas fa-bug mr-2 text-orange-500"></i>Debug Form Submission</h2>
            <form method="get" action="section_user.php" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select Department</label>
                    <select name="department" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option value="">Select Department</option>
                        <?php
                        $dept_result2 = $conn->query("SELECT DISTINCT department FROM courses WHERE department IS NOT NULL AND department != '' ORDER BY department");
                        while($dept = $dept_result2->fetch_assoc()) {
                            $selected = ($_GET['department'] ?? '') == $dept['department'] ? 'selected' : '';
                            echo "<option value='{$dept['department']}' $selected>{$dept['department']}</option>";
                        }
                        ?>
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    <i class="fas fa-search mr-2"></i>Test Form Submit
                </button>
            </form>
            
            <div class="mt-6">
                <a href="section_user.php" class="px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Section Management
                </a>
            </div>
        </div>
    </div>
</body>
</html>