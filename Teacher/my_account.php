<?php
session_start();
include '../connection.php';

// If teacher_id parameter is provided (admin viewing), override session user_id
if (isset($_GET['teacher_id']) && isset($_SESSION['admin_logged_in'])) {
    // Admin is viewing a teacher's account
    $viewing_teacher_id = $_GET['teacher_id'];
    $is_admin_view = true;
    
    // Get teacher data
    try {
        $stmt = $conn->prepare("SELECT * FROM teachers WHERE teacher_id = ?");
        $stmt->bind_param("s", $viewing_teacher_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_data = $result->fetch_assoc();
        $stmt->close();
        
        if (!$user_data) {
            die("Teacher not found");
        }
    } catch (Exception $e) {
        die("Database error: " . $e->getMessage());
    }
} 
// Normal teacher access
elseif (isset($_SESSION['user_id']) && $_SESSION['user_type'] === 'teacher') {
    $viewing_teacher_id = $_SESSION['user_id'];
    $is_admin_view = false;
    
    // Get teacher data
    try {
        $stmt = $conn->prepare("SELECT * FROM teachers WHERE teacher_id = ?");
        $stmt->bind_param("s", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_data = $result->fetch_assoc();
        $stmt->close();
    } catch (Exception $e) {
        die("Database error: " . $e->getMessage());
    }
} 
// Not authorized
else {
    header("Location: ../Initial/login.php");
    exit();
}

// Handle password change (allowed for both admin and teacher)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // If admin is changing password, skip current password verification
    if ($is_admin_view) {
        if ($new_password === $confirm_password) {
            // Update password directly
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_stmt = $conn->prepare("UPDATE teachers SET password = ? WHERE teacher_id = ?");
            $update_stmt->bind_param("ss", $hashed_password, $viewing_teacher_id);
            $update_stmt->execute();
            
            $_SESSION['success_message'] = "Password changed successfully by admin!";
            header("Location: my_account.php?teacher_id=" . $viewing_teacher_id);
            exit();
        } else {
            $password_error = "New passwords don't match!";
        }
    } 
    // Normal teacher password change (requires current password)
    else {
        // Verify current password first
        try {
            $stmt = $conn->prepare("SELECT password FROM teachers WHERE teacher_id = ?");
            $stmt->bind_param("s", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $teacher = $result->fetch_assoc();
                if (password_verify($current_password, $teacher['password'])) {
                    if ($new_password === $confirm_password) {
                        // Update password
                        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        $update_stmt = $conn->prepare("UPDATE teachers SET password = ? WHERE teacher_id = ?");
                        $update_stmt->bind_param("ss", $hashed_password, $_SESSION['user_id']);
                        $update_stmt->execute();
                        
                        $_SESSION['success_message'] = "Password changed successfully!";
                        header("Location: my_account.php");
                        exit();
                    } else {
                        $password_error = "New passwords don't match!";
                    }
                } else {
                    $password_error = "Current password is incorrect!";
                }
            }
            $stmt->close();
        } catch (Exception $e) {
            $password_error = "Error changing password: " . $e->getMessage();
        }
    }
}

// Handle form submission for editing profile (allowed for both admin and teacher)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = $_POST['name'] ?? '';
    $department = $_POST['department'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';

    
    // Handle file upload
    $photo = $user_data['photo'] ?? '';
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../Student_Wall/uploads/teachers/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $new_filename = 'teacher_' . $viewing_teacher_id . '_' . time() . '.' . $file_ext;
        $target_path = $upload_dir . $new_filename;
        
        if (move_uploaded_file($_FILES['photo']['tmp_name'], $target_path)) {
            $photo = $target_path;
            // Delete old photo if it exists
            if (!empty($user_data['photo']) && file_exists($user_data['photo'])) {
                unlink($user_data['photo']);
            }
        }
    }
    
    try {
        $stmt = $conn->prepare("UPDATE teachers SET name = ?, department = ?, email = ?, phone = ?,  photo = ? WHERE teacher_id = ?");
        $stmt->bind_param("ssssss", $name, $department, $email, $phone, $photo, $viewing_teacher_id);
        $stmt->execute();
        
        if ($stmt->affected_rows > 0) {
            $_SESSION['success_message'] = "Profile updated successfully!";
            // Update session name if teacher is editing their own profile
            if (!$is_admin_view) {
                $_SESSION['name'] = $name;
            }
            // Redirect appropriately
            if ($is_admin_view) {
                header("Location: my_account.php?teacher_id=" . $viewing_teacher_id);
            } else {
                header("Location: my_account.php");
            }
            exit();
        }
        $stmt->close();
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error updating profile: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Teacher Account</title>
    <link rel="stylesheet" href="../Style/style2.css">
    <link rel="stylesheet" href="../Style/my_account.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
   
</head>

<body>
    <div class="admin-container">
        
     <div class="ad">
    <?php if (!$is_admin_view): ?>
     
    <?php endif; ?>
    
    <div class="main" style="<?= $is_admin_view ? 'margin-left: 0; width: 100%;' : '' ?>">
        <?php if ($is_admin_view): ?>
        <div style="background: #f0f8ff; padding: 12px 20px; margin-bottom: 20px; border-left: 4px solid #00887A; display: flex; justify-content: space-between; align-items: center;">
            <span style="font-weight: 500; color: #00887A;">
                <i class="fas fa-eye" style="margin-right: 8px;"></i> Admin Edit Mode
            </span>
            <a href="teacher_list.php" style="background: #00887A; color: white; padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 13px;">
                <i class="fas fa-arrow-left" style="margin-right: 5px;"></i> Return to List
            </a>
        </div>
        <?php endif; ?>
        
        <div class="main-content">
            <div class="account-card">
                <h1 style="color: #00887A; margin-bottom: 1.5rem;">Teacher Account</h1>

                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success">
                        <?= $_SESSION['success_message'] ?>
                        <?php unset($_SESSION['success_message']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-error">
                        <?= $_SESSION['error_message'] ?>
                        <?php unset($_SESSION['error_message']); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($user_data)): ?>
                    <!-- Teacher Account Info -->
                    <?php if (!empty($user_data['photo'])): ?>
                        <img src="<?= htmlspecialchars($user_data['photo']) ?>" class="profile-img">
                    <?php else: ?>
                        <div class="profile-img" style="background: #f0f0f0; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-user" style="font-size: 3rem; color: #00887A;"></i>
                        </div>
                    <?php endif; ?>

                    <div class="info-item">
                        <strong>Name:</strong> <?= htmlspecialchars($user_data['name'] ?? '') ?>
                    </div>
                    
                    <div class="info-item">
                        <strong>Teacher ID:</strong> <?= htmlspecialchars($user_data['teacher_id'] ?? '') ?>
                    </div>
                    
                    <div class="info-item">
                        <strong>Department:</strong> <?= htmlspecialchars($user_data['department'] ?? 'Not specified') ?>
                    </div>
                    
                    
                    
                    <div class="info-item">
                        <strong>Email:</strong> <?= htmlspecialchars($user_data['email'] ?? '') ?>
                    </div>
                    
                    <div class="info-item">
                        <strong>Phone:</strong> <?= htmlspecialchars($user_data['phone'] ?? 'Not provided') ?>
                    </div>

                    <button onclick="openEditModal()" class="edit-btn">
                        <i class="fas fa-edit"></i> <?= $is_admin_view ? 'Edit Teacher Profile' : 'Edit Profile' ?>
                    </button>

                    <button onclick="openPasswordModal()" class="edit-btn" style="margin-left: 10px;">
                        <i class="fas fa-key"></i> <?= $is_admin_view ? 'Reset Password' : 'Change Password' ?>
                    </button>

                <?php else: ?>
                    <p>No additional account information found.</p>
                    <div class="info-item">
                        <strong>Name:</strong> <?= htmlspecialchars($_SESSION['name'] ?? '') ?>
                    </div>
                    <div class="info-item">
                        <strong>Email:</strong> <?= htmlspecialchars($_SESSION['email'] ?? '') ?>
                    </div>
                    <div class="info-item">
                        <strong>User ID:</strong> <?= htmlspecialchars($_SESSION['user_id'] ?? '') ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Edit Profile Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal-content">
            <h1 style="color: #00887A; margin-bottom: 1.5rem;"><?= $is_admin_view ? 'Edit Teacher Profile' : 'Edit Profile' ?></h1>
            
            <form action="my_account.php<?= $is_admin_view ? '?teacher_id=' . $viewing_teacher_id : '' ?>" method="POST" enctype="multipart/form-data">
                <div class="profile-img-container">
                    <?php if (!empty($user_data['photo'])): ?>
                        <img src="<?= htmlspecialchars($user_data['photo']) ?>" class="profile-img-preview" id="profile-preview">
                    <?php else: ?>
                        <div class="profile-img-preview" id="profile-preview" style="background: #f0f0f0; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-user" style="font-size: 3rem; color: #00887A;"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="file-upload">
                        <label for="photo-upload" class="file-upload-label">
                            <i class="fas fa-camera"></i> Change Photo
                        </label>
                        <input type="file" id="photo-upload" name="photo" accept="image/*" onchange="previewImage(this)">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="teacher_id">Teacher ID</label>
                    <input type="text" id="teacher_id" value="<?= htmlspecialchars($user_data['teacher_id'] ?? '') ?>" readonly>
                </div>
                
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" value="<?= htmlspecialchars($user_data['name'] ?? '') ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="department">Department</label>
                    <input type="text" id="department" name="department" value="<?= htmlspecialchars($user_data['department'] ?? '') ?>">
                </div>
                
               
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($user_data['email'] ?? '') ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($user_data['phone'] ?? '') ?>">
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary" name="update_profile">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Change Password Modal -->
    <div class="modal-overlay" id="passwordModal">
        <div class="modal-content">
            <h1 style="color: #00887A; margin-bottom: 1.5rem;"><?= $is_admin_view ? 'Reset Teacher Password' : 'Change Password' ?></h1>
            
            <?php if (isset($password_error)): ?>
                <div class="alert alert-error" style="margin-bottom: 1.5rem;">
                    <?= htmlspecialchars($password_error) ?>
                </div>
            <?php endif; ?>
            
            <form action="my_account.php<?= $is_admin_view ? '?teacher_id=' . $viewing_teacher_id : '' ?>" method="POST" id="passwordForm">
                <?php if (!$is_admin_view): ?>
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" required>
                </div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="new_password"><?= $is_admin_view ? 'New Password' : 'New Password' ?></label>
                    <input type="password" id="new_password" name="new_password" required minlength="8">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required minlength="8">
                    <small id="passwordError" style="color: red; display: none;">Passwords don't match!</small>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closePasswordModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary" name="change_password"><?= $is_admin_view ? 'Reset Password' : 'Change Password' ?></button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Modal functions
        function openEditModal() {
            document.getElementById('editModal').style.display = 'flex';
        }
        
        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        // Image preview function
        function previewImage(input) {
            const preview = document.getElementById('profile-preview');
            const file = input.files[0];
            const reader = new FileReader();
            
            reader.onload = function(e) {
                // If it's a div with icon, convert it to an image
                if (preview.tagName === 'DIV') {
                    const newImg = document.createElement('img');
                    newImg.src = e.target.result;
                    newImg.className = 'profile-img-preview';
                    newImg.id = 'profile-preview';
                    preview.parentNode.replaceChild(newImg, preview);
                } else {
                    preview.src = e.target.result;
                }
            }
            
            if (file) {
                reader.readAsDataURL(file);
            }
        }
        
        // Password modal functions
        function openPasswordModal() {
            document.getElementById('passwordModal').style.display = 'flex';
            // Don't clear the form if we're showing an error
            <?php if (!isset($password_error)): ?>
                document.getElementById('passwordForm').reset();
            <?php endif; ?>
            document.getElementById('passwordError').style.display = 'none';
        }
        
        function closePasswordModal() {
            document.getElementById('passwordModal').style.display = 'none';
        }

        // After page loads, check if we need to show password modal
        window.onload = function() {
            <?php if (isset($password_error)): ?>
                openPasswordModal();
            <?php endif; ?>
        };

        // Password validation
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const errorElement = document.getElementById('passwordError');
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                errorElement.style.display = 'block';
            } else {
                errorElement.style.display = 'none';
            }
        });

        // Close modal when clicking outside
        window.onclick = function(event) {
            const editModal = document.getElementById('editModal');
            const passwordModal = document.getElementById('passwordModal');
            
            if (event.target === editModal) {
                closeEditModal();
            }
            if (event.target === passwordModal) {
                closePasswordModal();
            }
        }
    </script>
</body>
</html>