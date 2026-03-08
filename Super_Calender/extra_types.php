<?php
// extra_types.php
include '../connection.php'; // or use $conn if already available

$extra_success = '';
$extra_error = '';

// Handle submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['extra_type'])) {
    $extra_type = trim($_POST['extra_type']);

    if (!empty($extra_type)) {
        $stmt = $conn->prepare("INSERT INTO extra_types (extra_type) VALUES (?)");
        $stmt->bind_param("s", $extra_type);

        if ($stmt->execute()) {
            $extra_success = "Extra type inserted successfully.";
        } else {
            if ($conn->errno === 1062) {
                $extra_error = "This extra type already exists.";
            } else {
                $extra_error = "Error: " . $stmt->error;
            }
        }

        $stmt->close();
    } else {
        $extra_error = "Extra type cannot be empty.";
    }
}

// Fetch existing
$extra_result = $conn->query("SELECT * FROM extra_types ORDER BY created_at DESC");
?>

<h2>Add Extra Type</h2>

<?php if ($extra_success): ?>
    <p style="color:green;"><?php echo $extra_success; ?></p>
<?php endif; ?>
<?php if ($extra_error): ?>
    <p style="color:red;"><?php echo $extra_error; ?></p>
<?php endif; ?>

<form method="POST">
    <label for="extra_type">Extra Type:</label><br>
    <input type="text" id="extra_type" name="extra_type" required><br><br>
    <button type="submit">Add Extra Type</button>
</form>

<hr>

<h3>Existing Extra Types</h3>
<?php if ($extra_result->num_rows > 0): ?>
    <table border="1" cellpadding="8" cellspacing="0">
        <tr>
            <th>ID</th>
            <th>Extra Type</th>
            <th>Created At</th>
        </tr>
        <?php while ($row = $extra_result->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['extra_id']); ?></td>
                <td><?php echo htmlspecialchars($row['extra_type']); ?></td>
                <td><?php echo htmlspecialchars($row['created_at']); ?></td>
            </tr>
        <?php endwhile; ?>
    </table>
<?php else: ?>
    <p>No extra types found.</p>
<?php endif; ?>
