<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

include('connect.php');

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $course_code = trim($_POST['course_code'] ?? '');
    $course_title = trim($_POST['course_title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $lecturer_id = trim($_POST['lecturer_id'] ?? '');
    $programme = trim($_POST['programme'] ?? '');
    $major = trim($_POST['major'] ?? '');
    $start_date = trim($_POST['start_date'] ?? '');
    $end_date = trim($_POST['end_date'] ?? '');
    $credit_hours = trim($_POST['credit_hours'] ?? '');
    $max_enrollments = trim($_POST['max_enrollments'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $level = trim($_POST['level'] ?? '');

    // Ensure numeric fields are integers
    $lecturer_id = !empty($lecturer_id) ? (int)$lecturer_id : null;
    $credit_hours = !empty($credit_hours) ? (int)$credit_hours : null;
    $max_enrollments = !empty($max_enrollments) ? (int)$max_enrollments : null;

    if ($action === 'add') {
        if (empty($course_code) || empty($course_title) || empty($lecturer_id) || empty($credit_hours) || empty($department) || empty($level)) {
            $message = "<span style='color:#ef4444;'>Required fields are missing for adding a course.</span>";
            error_log("Add course failed: Missing required fields");
        } elseif ($credit_hours <= 0 || ($max_enrollments !== null && $max_enrollments <= 0)) {
            $message = "<span style='color:#ef4444;'>Credit hours and max enrollments must be positive numbers.</span>";
            error_log("Add course failed: Invalid credit hours ($credit_hours) or max enrollments ($max_enrollments)");
        } else {
            $stmt_check = $conn->prepare("SELECT course_code FROM courses WHERE course_code = ?");
            if (!$stmt_check) {
                $message = "<span style='color:#ef4444;'>Database error: Unable to prepare query.</span>";
                error_log("SQL prepare error: " . $conn->error);
            } else {
                $stmt_check->bind_param("s", $course_code);
                $stmt_check->execute();
                $stmt_check->store_result();
                if ($stmt_check->num_rows > 0) {
                    $message = "<span style='color:#ef4444;'>Course code already exists.</span>";
                    error_log("Add course failed: Course code ($course_code) already exists");
                    $stmt_check->close();
                } else {
                    $stmt_check->close();
                    $insert_stmt = $conn->prepare("INSERT INTO courses (course_code, course_title, description, lecturer_id, programme, major, start_date, end_date, credit_hours, max_enrollments, department, level) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    if (!$insert_stmt) {
                        $message = "<span style='color:#ef4444;'>Database error: Unable to prepare insert query.</span>";
                        error_log("SQL prepare error for insert: " . $conn->error);
                    } else {
                        // Handle null values for optional fields
                        $description = !empty($description) ? $description : null;
                        $programme = !empty($programme) ? $programme : null;
                        $major = !empty($major) ? $major : null;
                        $start_date = !empty($start_date) ? $start_date : null;
                        $end_date = !empty($end_date) ? $end_date : null;
                        $max_enrollments = !empty($max_enrollments) ? $max_enrollments : null;
                        $insert_stmt->bind_param("sssissssiiis", $course_code, $course_title, $description, $lecturer_id, $programme, $major, $start_date, $end_date, $credit_hours, $max_enrollments, $department, $level);
                        if ($insert_stmt->execute()) {
                            $message = "<span style='color:#15803d;'>New course added successfully!</span>";
                            error_log("New course added successfully: $course_code");
                            // Clear form fields after successful add
                            $course_code = $course_title = $description = $lecturer_id = $programme = $major = $start_date = $end_date = $credit_hours = $max_enrollments = $department = $level = '';
                        } else {
                            $message = "<span style='color:#ef4444;'>Error: " . htmlspecialchars($insert_stmt->error) . "</span>";
                            error_log("SQL insert error: " . $insert_stmt->error);
                        }
                        $insert_stmt->close();
                    }
                }
            }
        }
    } elseif ($action === 'update') {
        if (empty($course_code) || empty($course_title) || empty($lecturer_id) || empty($credit_hours) || empty($department) || empty($level)) {
            $message = "<span style='color:#ef4444;'>Required fields are missing for updating a course.</span>";
            error_log("Update course failed: Missing required fields");
        } elseif ($credit_hours <= 0 || ($max_enrollments !== null && $max_enrollments <= 0)) {
            $message = "<span style='color:#ef4444;'>Credit hours and max enrollments must be positive numbers.</span>";
            error_log("Update course failed: Invalid credit hours ($credit_hours) or max enrollments ($max_enrollments)");
        } else {
            $update_stmt = $conn->prepare("UPDATE courses SET course_title = ?, description = ?, lecturer_id = ?, programme = ?, major = ?, start_date = ?, end_date = ?, credit_hours = ?, max_enrollments = ?, department = ?, level = ? WHERE course_code = ?");
            if (!$update_stmt) {
                $message = "<span style='color:#ef4444;'>Database error: Unable to prepare update query.</span>";
                error_log("SQL prepare error for update: " . $conn->error);
            } else {
                // Handle null values for optional fields
                $description = !empty($description) ? $description : null;
                $programme = !empty($programme) ? $programme : null;
                $major = !empty($major) ? $major : null;
                $start_date = !empty($start_date) ? $start_date : null;
                $end_date = !empty($end_date) ? $end_date : null;
                $max_enrollments = !empty($max_enrollments) ? $max_enrollments : null;
                $update_stmt->bind_param("ssissssiiiss", $course_title, $description, $lecturer_id, $programme, $major, $start_date, $end_date, $credit_hours, $max_enrollments, $department, $level, $course_code);
                if ($update_stmt->execute()) {
                    $message = "<span style='color:#15803d;'>Course updated successfully!</span>";
                    error_log("Course updated successfully: $course_code");
                } else {
                    $message = "<span style='color:#ef4444;'>Error: " . htmlspecialchars($update_stmt->error) . "</span>";
                    error_log("SQL update error: " . $update_stmt->error);
                }
                $update_stmt->close();
            }
        }
    } elseif ($action === 'delete') {
        if (empty($course_code)) {
            $message = "<span style='color:#ef4444;'>Course code is required for deletion.</span>";
            error_log("Delete course failed: Missing course_code");
        } else {
            $delete_stmt = $conn->prepare("DELETE FROM courses WHERE course_code = ?");
            if (!$delete_stmt) {
                $message = "<span style='color:#ef4444;'>Database error: Unable to prepare delete query.</span>";
                error_log("SQL prepare error for delete: " . $conn->error);
            } else {
                $delete_stmt->bind_param("s", $course_code);
                if ($delete_stmt->execute()) {
                    $message = "<span style='color:#15803d;'>Course deleted successfully!</span>";
                    error_log("Course deleted successfully: $course_code");
                    // Clear form fields after successful delete
                    $course_code = $course_title = $description = $lecturer_id = $programme = $major = $start_date = $end_date = $credit_hours = $max_enrollments = $department = $level = '';
                } else {
                    $message = "<span style='color:#ef4444;'>Error: " . htmlspecialchars($delete_stmt->error) . "</span>";
                    error_log("SQL delete error: " . $delete_stmt->error);
                }
                $delete_stmt->close();
            }
        }
    } elseif ($action === 'search') {
        if (empty($course_code)) {
            $message = "<span style='color:#ef4444;'>Course code is required for search.</span>";
            error_log("Search course failed: Missing course_code");
            // Clear form fields (except course_code) if no course_code is provided
            $course_title = $description = $lecturer_id = $programme = $major = $start_date = $end_date = $credit_hours = $max_enrollments = $department = $level = '';
        } else {
            $search_stmt = $conn->prepare("SELECT course_code, course_title, description, lecturer_id, programme, major, start_date, end_date, credit_hours, max_enrollments, department, level FROM courses WHERE course_code = ?");
            if (!$search_stmt) {
                $message = "<span style='color:#ef4444;'>Database error: Unable to prepare search query.</span>";
                error_log("SQL prepare error for search: " . $conn->error);
            } else {
                $search_stmt->bind_param("s", $course_code);
                $search_stmt->execute();
                $result = $search_stmt->get_result();
                if ($result->num_rows > 0) {
                    $course = $result->fetch_assoc();
                    $course_code = $course['course_code'];
                    $course_title = $course['course_title'];
                    $description = $course['description'];
                    $lecturer_id = $course['lecturer_id'];
                    $programme = $course['programme'];
                    $major = $course['major'];
                    $start_date = $course['start_date'];
                    $end_date = $course['end_date'];
                    $credit_hours = $course['credit_hours'];
                    $max_enrollments = $course['max_enrollments'];
                    $department = $course['department'];
                    $level = $course['level'];
                    $message = "<span style='color:#15803d;'>Course found!</span>";
                    error_log("Course found: $course_code");
                } else {
                    $message = "<span style='color:#ef4444;'>No course found with code: $course_code</span>";
                    error_log("Search course failed: No course found with code $course_code");
                    // Clear form fields (except course_code) if no course is found
                    $course_title = $description = $lecturer_id = $programme = $major = $start_date = $end_date = $credit_hours = $max_enrollments = $department = $level = '';
                }
                $search_stmt->close();
            }
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Courses</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f3f4f6;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 1rem;
        }
        .container {
            max-width: 1200px;
            margin: 60px auto;
            background: #fff;
            padding: 2rem;
            border-radius: 1rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        h2 {
            text-align: center;
            margin-bottom: 1.5rem;
            color: #0a2351;
            font-size: 2rem;
            font-weight: bold;
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #0a2351;
            font-size: 0.875rem;
        }
        input[type="text"],
        input[type="number"],
        input[type="date"],
        select,
        textarea {
            width: 100%;
            padding: 0.75rem;
            margin-bottom: 1rem;
            border-radius: 0.5rem;
            border: 1px solid #e2e8f0;
            font-size: 1rem;
            box-sizing: border-box;
            color: #1a202c;
            background-color: #f7fafc;
        }
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #0a2351;
            box-shadow: 0 0 0 3px rgba(10, 35, 81, 0.1);
        }
        .button-group {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            grid-column: span 2;
        }
        input[type="submit"], input[type="button"] {
            background: #0a2351;
            color: #fff;
            font-weight: 600;
            border: none;
            border-radius: 0.5rem;
            padding: 0.75rem;
            cursor: pointer;
            flex: 1;
        }
        input[type="submit"]:hover, input[type="button"]:hover {
            background: #1a3a6b;
        }
        .message {
            text-align: center;
            margin-bottom: 1rem;
            font-size: 0.875rem;
            padding: 0.75rem;
            border-radius: 0.5rem;
            grid-column: span 2;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 1rem;
            color: #0a2351;
            text-decoration: none;
            font-size: 0.875rem;
            grid-column: span 2;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            .button-group, .message, .back-link {
                grid-column: span 1;
            }
        }
    </style>
    <script>
        function clearForm() {
            const form = document.getElementById('course_form');
            form.reset();
            // Explicitly clear all input fields to ensure no values persist
            document.getElementById('course_code').value = '';
            document.getElementById('course_title').value = '';
            document.getElementById('description').value = '';
            document.getElementById('lecturer_id').value = '';
            document.getElementById('programme').value = '';
            document.getElementById('major').value = '';
            document.getElementById('start_date').value = '';
            document.getElementById('end_date').value = '';
            document.getElementById('credit_hours').value = '';
            document.getElementById('max_enrollments').value = '';
            document.getElementById('department').value = '';
            document.getElementById('level').value = '';
        }

        // Clear message when clicking anywhere in the form
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('course_form');
            const messageDiv = document.querySelector('.message');
            if (form && messageDiv) {
                form.addEventListener('click', function() {
                    messageDiv.style.display = 'none';
                });
            }
        });
    </script>
</head>
<body>
    <div class="container">
        <h2>Manage Courses</h2>
        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        <form method="POST" action="" id="course_form">
            <div class="form-grid">
                <div>
                    <label for="course_code">Course Code</label>
                    <input type="text" name="course_code" id="course_code" placeholder="INF101" value="<?php echo htmlspecialchars($course_code ?? ''); ?>">
                </div>
                <div>
                    <label for="course_title">Course Title</label>
                    <input type="text" name="course_title" id="course_title" placeholder="Introduction to Programming" value="<?php echo htmlspecialchars($course_title ?? ''); ?>">
                </div>
                <div>
                    <label for="description">Description</label>
                    <textarea name="description" id="description" placeholder="Course description"><?php echo htmlspecialchars($description ?? ''); ?></textarea>
                </div>
                <div>
                    <label for="lecturer_id">Lecturer ID</label>
                    <input type="number" name="lecturer_id" id="lecturer_id" placeholder="123" value="<?php echo htmlspecialchars($lecturer_id ?? ''); ?>">
                </div>
                <div>
                    <label for="programme">Programme</label>
                    <input type="text" name="programme" id="programme" placeholder="BSc Information Technology" value="<?php echo htmlspecialchars($programme ?? ''); ?>">
                </div>
                <div>
                    <label for="major">Major</label>
                    <input type="text" name="major" id="major" placeholder="Information Technology" value="<?php echo htmlspecialchars($major ?? ''); ?>">
                </div>
                <div>
                    <label for="start_date">Start Date</label>
                    <input type="date" name="start_date" id="start_date" value="<?php echo htmlspecialchars($start_date ?? ''); ?>">
                </div>
                <div>
                    <label for="end_date">End Date</label>
                    <input type="date" name="end_date" id="end_date" value="<?php echo htmlspecialchars($end_date ?? ''); ?>">
                </div>
                <div>
                    <label for="credit_hours">Credit Hours</label>
                    <input type="number" name="credit_hours" id="credit_hours" placeholder="3" value="<?php echo htmlspecialchars($credit_hours ?? ''); ?>">
                </div>
                <div>
                    <label for="max_enrollments">Max Enrollments</label>
                    <input type="number" name="max_enrollments" id="max_enrollments" placeholder="50" value="<?php echo htmlspecialchars($max_enrollments ?? ''); ?>">
                </div>
                <div>
                    <label for="department">Department</label>
                    <input type="text" name="department" id="department" placeholder="Computer Science and IT" value="<?php echo htmlspecialchars($department ?? ''); ?>">
                </div>
                <div>
                    <label for="level">Level</label>
                    <select name="level" id="level">
                        <option value="" <?php echo isset($level) && $level === '' ? 'selected' : ''; ?>>Select Level</option>
                        <option value="100" <?php echo isset($level) && $level === '100' ? 'selected' : ''; ?>>100</option>
                        <option value="200" <?php echo isset($level) && $level === '200' ? 'selected' : ''; ?>>200</option>
                        <option value="300" <?php echo isset($level) && $level === '300' ? 'selected' : ''; ?>>300</option>
                        <option value="400" <?php echo isset($level) && $level === '400' ? 'selected' : ''; ?>>400</option>
                    </select>
                </div>
                <div class="button-group">
                    <input type="submit" name="action" value="add">
                    <input type="submit" name="action" value="update">
                    <input type="submit" name="action" value="delete">
                    <input type="submit" name="action" value="search">
                    <input type="button" value="Clear Form" onclick="clearForm();">
                </div>
            </div>
        </form>
        <a href="admin_dashboard.php" class="back-link">Back to Dashboard</a>
    </div>
</body>
</html>

