<?php
session_start();
require_once '../connection.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'teacher') {
    header("Location: ../Initial/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_code = isset($_GET['course_code']) ? trim($_GET['course_code']) : '';
$section_name = isset($_GET['section_name']) ? trim($_GET['section_name']) : '';

// Validate course and section
$valid_course = false;
$course_info = null;
$course_type = 'theory';

if (!empty($course_code) && !empty($section_name)) {
    $sql = "SELECT c.*, tc.section_name 
            FROM courses c
            JOIN teacher_courses tc ON c.course_code = tc.course_code
            WHERE c.course_code = ? AND tc.teacher_id = ? AND tc.section_name = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $course_code, $teacher_id, $section_name);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $valid_course = true;
        $course_info = $result->fetch_assoc();
        $course_type = (strtolower($course_info['course_type']) === 'lab') ? 'lab' : 'theory';
    }
}

if (!$valid_course) {
    header("Location: ../Teacher/teacher_dashboard.php?error=invalid_course");
    exit();
}

// --- Get All Categories from Database ---
$assignment_categories = [];

// Fetch categories based on course type
$sql = "SELECT category_name FROM assignment_categories WHERE category_type = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $course_type);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $category = $row['category_name'];
    $assignment_categories[$category] = []; // Just store category names
}

// Fallback if no categories exist
if (empty($assignment_categories)) {
    $assignment_categories = ['Uncategorized' => []];
}

// --- Handle Form Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_categories'])) {
    $categories_to_average = isset($_POST['average_categories']) ? $_POST['average_categories'] : [];
    $best_of_values = isset($_POST['best_of']) ? $_POST['best_of'] : [];

    // Ensure all categories have a best_of value (fallback to 3)
    foreach (array_keys($assignment_categories) as $category) {
        if (!isset($best_of_values[$category])) {
            $best_of_values[$category] = 3;
        }
    }

    // Save to database
    $sql = "INSERT INTO category_settings (course_code, section_name, teacher_id, average_categories, best_of_values)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                average_categories = VALUES(average_categories),
                best_of_values = VALUES(best_of_values),
                updated_at = CURRENT_TIMESTAMP";

    $avg_json = json_encode($categories_to_average);
    $best_json = json_encode($best_of_values);

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssss", $course_code, $section_name, $teacher_id, $avg_json, $best_json);

    if ($stmt->execute()) {
        // Update session
        $_SESSION['category_settings'][$course_code][$section_name] = [
            'average_categories' => $categories_to_average,
            'best_of_values' => $best_of_values
        ];

        header("Location: ../Result/results.php?course_code=" . urlencode($course_code) . "&section_name=" . urlencode($section_name) . "&success=1");
        exit();
    } else {
        $error = "Failed to save settings.";
    }
}

// --- Load Category Settings from Database ---
$category_settings = [
    'average_categories' => [],
    'best_of_values' => []
];

$sql = "SELECT average_categories, best_of_values FROM category_settings 
        WHERE course_code = ? AND section_name = ? AND teacher_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $course_code, $section_name, $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $category_settings['average_categories'] = json_decode($row['average_categories'], true) ?: [];
    $category_settings['best_of_values'] = json_decode($row['best_of_values'], true) ?: [];
} else {
    // Default: best of 3 for all categories
    $category_settings['best_of_values'] = array_fill_keys(array_keys($assignment_categories), 3);
}

// Ensure all categories have best_of value
foreach (array_keys($assignment_categories) as $category) {
    if (!isset($category_settings['best_of_values'][$category])) {
        $category_settings['best_of_values'][$category] = 3;
    }
}

// Update session
$_SESSION['category_settings'][$course_code][$section_name] = $category_settings;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Category Selection - <?php echo htmlspecialchars($course_info['course_name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        .card {
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            border: 1px solid #e5e7eb;
        }
        
        .btn-primary {
            background-color: #2563eb;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            transition: all 0.2s;
        }
        
        .btn-primary:hover {
            background-color: #1d4ed8;
            transform: translateY(-2px);
        }
        
        .btn-outline {
            background-color: transparent;
            color: #2563eb;
            border: 1px solid #2563eb;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            transition: all 0.2s;
        }
        
        .btn-outline:hover {
            background-color: #eff6ff;
        }
        
        .btn-secondary {
            background-color: #f3f4f6;
            color: #4b5563;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            transition: all 0.2s;
        }
        
        .btn-secondary:hover {
            background-color: #e5e7eb;
        }
        
        .alert {
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
        }
        
        .alert-danger {
            background-color: #fee2e2;
            color: #b91c1c;
            border-left: 4px solid #ef4444;
        }
        
        .category-card {
            border-radius: 10px;
            border: 1px solid #e5e7eb;
            padding: 16px;
            transition: all 0.2s;
        }
        
        .category-card:hover {
            border-color: #2563eb;
            box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.1);
        }
        
        .best-of-input {
            width: 70px;
            padding: 6px 10px;
            border-radius: 6px;
            border: 1px solid #d1d5db;
            font-size: 0.875rem;
        }
        
        .best-of-input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        .best-of-input:disabled {
            background-color: #f9fafb;
            color: #9ca3af;
            cursor: not-allowed;
        }
        
        .checkbox-custom {
            width: 20px;
            height: 20px;
            border-radius: 4px;
            border: 2px solid #d1d5db;
            margin-right: 10px;
            cursor: pointer;
            position: relative;
            transition: all 0.2s;
        }
        
        .checkbox-custom:checked {
            background-color: #2563eb;
            border-color: #2563eb;
        }
        
        .checkbox-custom:checked::after {
            content: '✓';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-size: 12px;
            font-weight: bold;
        }
        
        .form-label {
            font-weight: 600;
            color: #374151;
            margin-bottom: 4px;
            display: block;
        }
    </style>
    <?php include '../nav.php'; ?>
</head>
<body class="bg-gray-50">
    
    <div class="min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <!-- Header Section -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Category Selection</h1>
                    <h2 class="text-xl font-semibold text-gray-800 mt-1">
                        <?php echo htmlspecialchars($course_info['course_name']); ?> 
                        <span class="text-primary-600">(<?php echo htmlspecialchars($course_code); ?>)</span>
                    </h2>
                    <p class="text-gray-600 mt-2">
                        Section: <span class="font-medium"><?php echo htmlspecialchars($section_name); ?></span> | 
                        Course Type: <span class="font-medium"><?php echo strtoupper($course_type); ?></span>
                    </p>
                </div>
                <div class="mt-4 md:mt-0 flex flex-wrap gap-3">
                    <a href="../Teacher/teacher_dashboard.php" class="btn-outline">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                    </a>
                    <a href="../Result/results.php?course_code=<?php echo urlencode($course_code); ?>&section_name=<?php echo urlencode($section_name); ?>" class="btn-primary">
                        <i class="fas fa-chart-bar mr-2"></i>View Results
                    </a>
                </div>
            </div>

            <!-- Category Selection Card -->
            <div class="card bg-white">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-800">Category Settings</h3>
                </div>
                <div class="p-6">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger mb-6">
                            <i class="fas fa-exclamation-circle mr-3 text-red-500"></i>
                            <span><?php echo htmlspecialchars($error); ?></span>
                        </div>
                    <?php endif; ?>

                    <form method="post" class="space-y-6">
                        <input type="hidden" name="update_categories" value="1">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            <?php foreach ($assignment_categories as $category => $types): ?>
                                <div class="category-card">
                                    <div class="flex items-start">
                                        <input type="checkbox"
                                               id="category_<?php echo htmlspecialchars($category); ?>"
                                               name="average_categories[]"
                                               value="<?php echo htmlspecialchars($category); ?>"
                                               class="checkbox-custom mt-1"
                                            <?php echo in_array($category, $category_settings['average_categories']) ? 'checked' : ''; ?>>
                                        <label for="category_<?php echo htmlspecialchars($category); ?>" class="text-gray-800 font-medium">
                                            <?php echo htmlspecialchars($category); ?>
                                        </label>
                                    </div>
                                    
                                    <div class="mt-4">
                                        <label for="best_of_<?php echo htmlspecialchars($category); ?>" class="form-label">
                                            Best of:
                                        </label>
                                        <input type="number" 
                                               id="best_of_<?php echo htmlspecialchars($category); ?>"
                                               name="best_of[<?php echo htmlspecialchars($category); ?>]"
                                               min="1" 
                                               value="<?php echo $category_settings['best_of_values'][$category]; ?>"
                                               class="best-of-input"
                                               <?php echo !in_array($category, $category_settings['average_categories']) ? 'disabled' : ''; ?>>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="pt-4">
                            <button type="submit" class="btn-primary px-6 py-2.5">
                                <i class="fas fa-save mr-2"></i>Save Settings
                            </button>
                        </div>
                    </form>

                    <div class="mt-6 p-4 bg-blue-50 rounded-lg border border-blue-100">
                        <p class="text-sm text-blue-800">
                            <i class="fas fa-info-circle mr-2"></i>
                            <strong>Checked categories:</strong> Best N marks will be averaged.<br>
                            <strong>Unchecked categories:</strong> All marks will be summed.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Sync checkbox and input state
        document.querySelectorAll('.checkbox-custom').forEach(checkbox => {
            const category = checkbox.value;
            const input = document.querySelector(`input[name="best_of[${category}]"]`);
            
            // Set initial state
            input.disabled = !checkbox.checked;
            
            checkbox.addEventListener('change', function () {
                input.disabled = !this.checked;
                
                // Add visual feedback
                if (this.checked) {
                    input.parentElement.classList.add('ring-2', 'ring-blue-200');
                    setTimeout(() => {
                        input.parentElement.classList.remove('ring-2', 'ring-blue-200');
                    }, 300);
                }
            });
        });
    </script>
</body>
</html>