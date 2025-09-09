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
    $student_id = trim($_POST['student_id'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $programme = trim($_POST['programme'] ?? '');
    $major = trim($_POST['major'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $date_of_birth = trim($_POST['date_of_birth'] ?? '');
    $level = trim($_POST['level'] ?? '');
    $hall = trim($_POST['hall'] ?? '');
    $institutional_email = filter_var(trim($_POST['institutional_email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $profile_picture = null;
    $profile_picture_type = null;

    // Handle file upload for add and update actions
    if (in_array($action, ['add', 'update']) && isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['profile_picture']['tmp_name'];
        $file_type = mime_content_type($file_tmp);
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];

        if (!in_array($file_type, $allowed_types)) {
            $message = "<span style='color:#ef4444;'>Invalid image format. Only JPEG, PNG, or GIF allowed.</span>";
            error_log("File upload failed: Invalid image format - $file_type");
        } elseif ($_FILES['profile_picture']['size'] > 5 * 1024 * 1024) { // 5MB limit
            $message = "<span style='color:#ef4444;'>Image size exceeds 5MB limit.</span>";
            error_log("File upload failed: Image size exceeds 5MB");
        } else {
            $profile_picture = file_get_contents($file_tmp);
            if ($profile_picture === false) {
                $message = "<span style='color:#ef4444;'>Failed to read image data.</span>";
                error_log("File upload failed: Failed to read image data");
            } else {
                $profile_picture = mysqli_real_escape_string($conn, $profile_picture);
                $profile_picture_type = $file_type;
            }
        }
    }

    if ($action === 'add') {
        if (empty($student_id) || empty($full_name) || empty($title) || empty($programme) || empty($major) || empty($gender) || empty($date_of_birth) || empty($level) || empty($hall) || empty($institutional_email) || empty($password)) {
            $message = "<span style='color:#ef4444;'>All required fields are mandatory for adding a student.</span>";
            error_log("Add student failed: Missing required fields");
        } elseif (!filter_var($institutional_email, FILTER_VALIDATE_EMAIL)) {
            $message = "<span style='color:#ef4444;'>Invalid email format.</span>";
            error_log("Add student failed: Invalid email format - $institutional_email");
        } else {
            $stmt = $conn->prepare("SELECT student_id FROM students WHERE student_id = ? OR institutional_email = ?");
            if (!$stmt) {
                $message = "<span style='color:#ef4444;'>Database error: Unable to prepare query.</span>";
                error_log("SQL prepare error: " . $conn->error);
            } else {
                $stmt->bind_param("ss", $student_id, $institutional_email);
                $stmt->execute();
                $stmt->store_result();

                if ($stmt->num_rows > 0) {
                    $message = "<span style='color:#ef4444;'>Student ID or email already exists.</span>";
                    error_log("Add student failed: Student ID ($student_id) or email ($institutional_email) already exists");
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    error_log("Password hashed for student_id: $student_id");

                    $insert_stmt = $conn->prepare("INSERT INTO students (student_id, full_name, title, programme, major, gender, date_of_birth, level, hall, institutional_email, password, profile_picture, profile_picture_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    if (!$insert_stmt) {
                        $message = "<span style='color:#ef4444;'>Database error: Unable to prepare insert query.</span>";
                        error_log("SQL prepare error for insert: " . $conn->error);
                    } else {
                        $insert_stmt->bind_param("sssssssssssss", $student_id, $full_name, $title, $programme, $major, $gender, $date_of_birth, $level, $hall, $institutional_email, $hashed_password, $profile_picture, $profile_picture_type);
                        if ($insert_stmt->execute()) {
                            $message = "<span style='color:#15803d;'>New student added successfully!</span>";
                            error_log("New student added successfully: $student_id");
                            // Clear form fields after successful add
                            $student_id = $full_name = $title = $programme = $major = $gender = $date_of_birth = $level = $hall = $institutional_email = $password = '';
                        } else {
                            $message = "<span style='color:#ef4444;'>Error: " . htmlspecialchars($insert_stmt->error) . "</span>";
                            error_log("SQL insert error: " . $insert_stmt->error);
                        }
                        $insert_stmt->close();
                    }
                }
                $stmt->close();
            }
        }
    } elseif ($action === 'update') {
        if (empty($student_id) || empty($full_name) || empty($title) || empty($programme) || empty($major) || empty($gender) || empty($date_of_birth) || empty($level) || empty($hall) || empty($institutional_email)) {
            $message = "<span style='color:#ef4444;'>All required fields are mandatory for updating a student.</span>";
            error_log("Update student failed: Missing required fields");
        } elseif (!filter_var($institutional_email, FILTER_VALIDATE_EMAIL)) {
            $message = "<span style='color:#ef4444;'>Invalid email format.</span>";
            error_log("Update student failed: Invalid email format - $institutional_email");
        } else {
            $sql = "UPDATE students SET full_name = ?, title = ?, programme = ?, major = ?, gender = ?, date_of_birth = ?, level = ?, hall = ?, institutional_email = ?";
            $params = [$full_name, $title, $programme, $major, $gender, $date_of_birth, $level, $hall, $institutional_email];
            $types = "sssssssss";

            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $sql .= ", password = ?";
                $params[] = $hashed_password;
                $types .= "s";
            }
            if ($profile_picture !== null) {
                $sql .= ", profile_picture = ?, profile_picture_type = ?";
                $params[] = $profile_picture;
                $params[] = $profile_picture_type;
                $types .= "ss";
            }
            $sql .= " WHERE student_id = ?";
            $params[] = $student_id;
            $types .= "s";

            $update_stmt = $conn->prepare($sql);
            if (!$update_stmt) {
                $message = "<span style='color:#ef4444;'>Database error: Unable to prepare update query.</span>";
                error_log("SQL prepare error for update: " . $conn->error);
            } else {
                $update_stmt->bind_param($types, ...$params);
                if ($update_stmt->execute()) {
                    $message = "<span style='color:#15803d;'>Student updated successfully!</span>";
                    error_log("Student updated successfully: $student_id");
                } else {
                    $message = "<span style='color:#ef4444;'>Error: " . htmlspecialchars($update_stmt->error) . "</span>";
                    error_log("SQL update error: " . $update_stmt->error);
                }
                $update_stmt->close();
            }
        }
    } elseif ($action === 'delete') {
        if (empty($student_id)) {
            $message = "<span style='color:#ef4444;'>Student ID is required for deletion.</span>";
            error_log("Delete student failed: Missing student_id");
        } else {
            $delete_stmt = $conn->prepare("DELETE FROM students WHERE student_id = ?");
            if (!$delete_stmt) {
                $message = "<span style='color:#ef4444;'>Database error: Unable to prepare delete query.</span>";
                error_log("SQL prepare error for delete: " . $conn->error);
            } else {
                $delete_stmt->bind_param("s", $student_id);
                if ($delete_stmt->execute()) {
                    $message = "<span style='color:#15803d;'>Student deleted successfully!</span>";
                    error_log("Student deleted successfully: $student_id");
                    // Clear form fields after successful delete
                    $student_id = $full_name = $title = $programme = $major = $gender = $date_of_birth = $level = $hall = $institutional_email = $password = '';
                } else {
                    $message = "<span style='color:#ef4444;'>Error: " . htmlspecialchars($delete_stmt->error) . "</span>";
                    error_log("SQL delete error: " . $delete_stmt->error);
                }
                $delete_stmt->close();
            }
        }
    } elseif ($action === 'search') {
        if (empty($student_id)) {
            $message = "<span style='color:#ef4444;'>Student ID is required for search.</span>";
            error_log("Search student failed: Missing student_id");
            // Clear form fields (except student_id) if no student_id is provided
            $full_name = $title = $programme = $major = $gender = $date_of_birth = $level = $hall = $institutional_email = $password = '';
        } else {
            $search_stmt = $conn->prepare("SELECT student_id, full_name, title, programme, major, gender, date_of_birth, level, hall, institutional_email FROM students WHERE student_id = ?");
            if (!$search_stmt) {
                $message = "<span style='color:#ef4444;'>Database error: Unable to prepare search query.</span>";
                error_log("SQL prepare error for search: " . $conn->error);
            } else {
                $search_stmt->bind_param("s", $student_id);
                $search_stmt->execute();
                $result = $search_stmt->get_result();
                if ($result->num_rows > 0) {
                    $student = $result->fetch_assoc();
                    $student_id = $student['student_id'];
                    $full_name = $student['full_name'];
                    $title = $student['title'];
                    $programme = $student['programme'];
                    $major = $student['major'];
                    $gender = $student['gender'];
                    $date_of_birth = $student['date_of_birth'];
                    $level = $student['level'];
                    $hall = $student['hall'];
                    $institutional_email = $student['institutional_email'];
                    $message = "<span style='color:#15803d;'>Student found!</span>";
                    error_log("Student found: $student_id");
                } else {
                    $message = "<span style='color:#ef4444;'>No student found with ID: $student_id</span>";
                    error_log("Search student failed: No student found with ID $student_id");
                    // Clear form fields (except student_id) if no student is found
                    $full_name = $title = $programme = $major = $gender = $date_of_birth = $level = $hall = $institutional_email = $password = '';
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
    <title>Manage Students</title>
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
        input[type="password"],
        input[type="email"],
        input[type="date"],
        input[type="file"],
        select {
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
        input:focus, select:focus {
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
            const form = document.getElementById('student_form');
            form.reset();
            // Explicitly clear all input fields to ensure no values persist
            document.getElementById('student_id').value = '';
            document.getElementById('full_name').value = '';
            document.getElementById('title').value = '';
            document.getElementById('programme').value = '';
            document.getElementById('major').value = '';
            document.getElementById('gender').value = '';
            document.getElementById('date_of_birth').value = '';
            document.getElementById('level').value = '';
            document.getElementById('hall').value = '';
            document.getElementById('institutional_email').value = '';
            document.getElementById('password').value = '';
            document.getElementById('profile_picture').value = '';
        }

        // Clear message when clicking anywhere in the form
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('student_form');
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
        <h2>Manage Students</h2>
        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        <form method="POST" action="" id="student_form" enctype="multipart/form-data">
            <div class="form-grid">
                <div>
                    <label for="student_id">Student ID</label>
                    <input type="text" name="student_id" id="student_id" placeholder="PS/ITC/22/0043" value="<?php echo htmlspecialchars($student_id ?? ''); ?>">
                </div>
                <div>
                    <label for="full_name">Full Name</label>
                    <input type="text" name="full_name" id="full_name" placeholder="Dominic Njangnabe" value="<?php echo htmlspecialchars($full_name ?? ''); ?>">
                </div>
                <div>
                    <label for="title">Title</label>
                    <input type="text" name="title" id="title" placeholder="Mr., Ms." value="<?php echo htmlspecialchars($title ?? ''); ?>">
                </div>
                <div>
                    <label for="programme">Programme</label>
                    <input type="text" name="programme" id="programme" placeholder="BSc Computer Science" value="<?php echo htmlspecialchars($programme ?? ''); ?>">
                </div>
                <div>
                    <label for="major">Major</label>
                    <input type="text" name="major" id="major" placeholder="Computer Science" value="<?php echo htmlspecialchars($major ?? ''); ?>">
                </div>
                <div>
                    <label for="gender">Gender</label>
                    <select name="gender" id="gender">
                        <option value="" <?php echo isset($gender) && $gender === '' ? 'selected' : ''; ?>>Select Gender</option>
                        <option value="M" <?php echo isset($gender) && $gender === 'M' ? 'selected' : ''; ?>>Male</option>
                        <option value="F" <?php echo isset($gender) && $gender === 'F' ? 'selected' : ''; ?>>Female</option>
                    </select>
                </div>
                <div>
                    <label for="date_of_birth">Date of Birth</label>
                    <input type="date" name="date_of_birth" id="date_of_birth" value="<?php echo htmlspecialchars($date_of_birth ?? ''); ?>">
                </div>
                <div>
                    <label for="level">Level</label>
                    <input type="text" name="level" id="level" placeholder="100" value="<?php echo htmlspecialchars($level ?? ''); ?>">
                </div>
                <div>
                    <label for="hall">Hall</label>
                    <input type="text" name="hall" id="hall" placeholder="Atlantic Hall" value="<?php echo htmlspecialchars($hall ?? ''); ?>">
                </div>
                <div>
                    <label for="institutional_email">Institutional Email</label>
                    <input type="email" name="institutional_email" id="institutional_email" placeholder="dominic@stu.ucc.edu.gh" value="<?php echo htmlspecialchars($institutional_email ?? ''); ?>">
                </div>
                <div>
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" placeholder="Enter secure password">
                </div>
                <div>
                    <label for="profile_picture">Profile Picture</label>
                    <input type="file" name="profile_picture" id="profile_picture" accept="image/jpeg,image/png,image/gif">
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
        <a href="users.php" class="back-link">Back to Manage Users</a>
    </div>
</body>
</html>


