<?php
// seat_left.php
session_start();
include '../connection.php'; // adjust path if needed

// Step 1: Fetch all sections
$result = $conn->query("SELECT id, total_seats, total_student_assign FROM sections");

if ($result->num_rows > 0) {
    $updatedCount = 0;

    while ($row = $result->fetch_assoc()) {
        $id = $row['id'];
        $seat_left = $row['total_seats'] - $row['total_student_assign'];
        
        // Step 2: Update each section
        $stmt = $conn->prepare("UPDATE sections SET seat_left = ? WHERE id = ?");
        $stmt->bind_param("ii", $seat_left, $id);

        if ($stmt->execute()) {
            $updatedCount++;
        }
        $stmt->close();
    }

    echo "Updated seat_left for $updatedCount sections.<br><br>";

    // Optional: Show updated table
    $result2 = $conn->query("SELECT course_code, section_name, total_seats, total_student_assign, seat_left FROM sections");

    echo "<table border='1' cellpadding='5' cellspacing='0'>";
    echo "<tr><th>Course Code</th><th>Section</th><th>Total Seats</th><th>Assigned Students</th><th>Seats Left</th></tr>";
    while ($row = $result2->fetch_assoc()) {
        echo "<tr>
                <td>{$row['course_code']}</td>
                <td>{$row['section_name']}</td>
                <td>{$row['total_seats']}</td>
                <td>{$row['total_student_assign']}</td>
                <td>{$row['seat_left']}</td>
              </tr>";
    }
    echo "</table>";
} else {
    echo "No sections found in the database.";
}

$conn->close();
?>
