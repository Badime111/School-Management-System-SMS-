<?php
session_start();
include('connect.php');

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $user_id = trim($_POST['user_id'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $phone_number = trim($_POST['phone_number'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $role = 'parent';

    if ($action === 'add') {
        if (empty($user_id) || empty($username) || empty($email) || empty($password) || empty($full_name)) {
            $message = "<span style='color:#ef4444;'>All required fields are mandatory for adding a parent.</span>";
            error_log("Add parent failed: Missing required fields");
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "<span style='color:#ef4444;'>Invalid email format.</span>";
            error_log("Add parent failed: Invalid email format - $email");
        } else {
            $stmt = $conn->prepare("SELECT user_id FROM users WHERE user_id = ? OR username = ? OR email = ?");
            if (!$stmt) {
                $message = "<span style='color:#ef4444;'>Database error: Unable to prepare query.</span>";
                error_log("SQL prepare error: " . $conn->error);
            } else {
                $stmt->bind_param("sss", $user_id, $username, $email);
                $stmt->execute();
                $stmt->store_result();

                if ($stmt->num_rows > 0) {
                    $message = "<span style='color:#ef4444;'>Parent ID, username, or email already exists.</span>";
                    error_log("Add parent failed: Parent ID ($user_id), username ($username), or email ($email) already exists");
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    error_log("Password hashed for user_id: $user_id");

                    $insert_stmt = $conn->prepare("INSERT INTO users (user_id, username, email, password, full_name, role, phone_number, address) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    if (!$insert_stmt) {
                        $message = "<span style='color:#ef4444;'>Database error: Unable to prepare insert query.</span>";
                        error_log("SQL prepare error for insert: " . $conn->error);
                    } else {
                        $phone_number = !empty($phone_number) ? $phone_number : null;
                        $address = !empty($address) ? $address : null;
                        $insert_stmt->bind_param("ssssssss", $user_id, $username, $email, $hashed_password, $full_name, $role, $phone_number, $address);
                        if ($insert_stmt->execute()) {
                            $message = "<span style='color:#15803d;'>New parent added successfully!</span>";
                            error_log("New parent added successfully: $user_id");
                            // Clear form fields after successful add
                            $user_id = $username = $email = $password = $full_name = $phone_number = $address = '';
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
        if (empty($user_id) || empty($username) || empty($email) || empty($full_name)) {
            $message = "<span style='color:#ef4444;'>All required fields are mandatory for updating a parent.</span>";
            error_log("Update parent failed: Missing required fields");
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "<span style='color:#ef4444;'>Invalid email format.</span>";
            error_log("Update parent failed: Invalid email format - $email");
        } else {
            $update_stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, full_name = ?, phone_number = ?, address = ?" . (!empty($password) ? ", password = ?" : "") . " WHERE user_id = ?");
            if (!$update_stmt) {
                $message = "<span style='color:#ef4444;'>Database error: Unable to prepare update query.</span>";
                error_log("SQL prepare error for update: " . $conn->error);
            } else {
                $phone_number = !empty($phone_number) ? $phone_number : null;
                $address = !empty($address) ? $address : null;
                if (!empty($password)) {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $update_stmt->bind_param("sssssss", $username, $email, $full_name, $phone_number, $address, $hashed_password, $user_id);
                } else {
                    $update_stmt->bind_param("ssssss", $username, $email, $full_name, $phone_number, $address, $user_id);
                }
                if ($update_stmt->execute()) {
                    $message = "<span style='color:#15803d;'>Parent updated successfully!</span>";
                    error_log("Parent updated successfully: $user_id");
                } else {
                    $message = "<span style='color:#ef4444;'>Error: " . htmlspecialchars($update_stmt->error) . "</span>";
                    error_log("SQL update error: " . $update_stmt->error);
                }
                $update_stmt->close();
            }
        }
    } elseif ($action === 'delete') {
        if (empty($user_id)) {
            $message = "<span style='color:#ef4444;'>Parent ID is required for deletion.</span>";
            error_log("Delete parent failed: Missing user_id");
        } else {
            $delete_stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
            if (!$delete_stmt) {
                $message = "<span style='color:#ef4444;'>Database error: Unable to prepare delete query.</span>";
                error_log("SQL prepare error for delete: " . $conn->error);
            } else {
                $delete_stmt->bind_param("s", $user_id);
                if ($delete_stmt->execute()) {
                    $message = "<span style='color:#15803d;'>Parent deleted successfully!</span>";
                    error_log("Parent deleted successfully: $user_id");
                    // Clear form fields after successful delete
                    $user_id = $username = $email = $password = $full_name = $phone_number = $address = '';
                } else {
                    $message = "<span style='color:#ef4444;'>Error: " . htmlspecialchars($delete_stmt->error) . "</span>";
                    error_log("SQL delete error: " . $delete_stmt->error);
                }
                $delete_stmt->close();
            }
        }
    } elseif ($action === 'search') {
        if (empty($user_id)) {
            $message = "<span style='color:#ef4444;'>Parent ID is required for search.</span>";
            error_log("Search parent failed: Missing user_id");
            // Clear form fields (except user_id) if no user_id is provided
            $username = $email = $full_name = $phone_number = $address = '';
        } else {
            $search_stmt = $conn->prepare("SELECT parent_id, username, email, full_name, phone_number, address FROM parents WHERE parent_id = ?");
            if (!$search_stmt) {
                $message = "<span style='color:#ef4444;'>Database error: Unable to prepare search query.</span>";
                error_log("SQL prepare error for search: " . $conn->error);
            } else {
                $search_stmt->bind_param("s", $user_id);
                $search_stmt->execute();
                $result = $search_stmt->get_result();
                if ($result->num_rows > 0) {
                    $parent = $result->fetch_assoc();
                    $user_id = $parent['parent_id'];
                    $username = $parent['username'];
                    $email = $parent['email'];
                    $full_name = $parent['full_name'];
                    $phone_number = $parent['phone_number'];
                    $address = $parent['address'];
                    $message = "<span style='color:#15803d;'>Parent found!</span>";
                    error_log("Parent found: $user_id");
                } else {
                    $message = "<span style='color:#ef4444;'>No parent found with ID: $user_id</span>";
                    error_log("Search parent failed: No parent found with ID $user_id");
                    // Clear form fields (except user_id) if no parent is found
                    $username = $email = $full_name = $phone_number = $address = '';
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
    <title>Manage Parents</title>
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
            max-width: 500px; 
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
        label { 
            display: block; 
            margin-bottom: 0.5rem; 
            font-weight: 600; 
            color: #0a2351;
            font-size: 0.875rem;
        }
        input[type="text"], 
        input[type="password"], 
        input[type="email"] {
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
        input:focus {
            outline: none;
            border-color: #0a2351;
            box-shadow: 0 0 0 3px rgba(10, 35, 81, 0.1);
        }
        .button-group {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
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
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 1rem;
            color: #0a2351;
            text-decoration: none;
            font-size: 0.875rem;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        @media (max-width: 480px) {
            .container {
                padding: 1.5rem;
                max-width: 90%;
            }
            h2 {
                font-size: 1.5rem;
                margin-bottom: 1rem;
            }
            input[type="text"], 
            input[type="password"], 
            input[type="email"] {
                padding: 0.625rem;
                font-size: 0.875rem;
            }
            input[type="submit"], input[type="button"] {
                padding: 0.625rem;
                font-size: 0.875rem;
            }
            .button-group {
                flex-direction: column;
            }
        }
    </style>
    <script>
        function clearForm() {
            const form = document.getElementById('parent_form');
            form.reset();
            // Explicitly clear all input fields to ensure no values persist
            document.getElementById('user_id').value = '';
            document.getElementById('username').value = '';
            document.getElementById('email').value = '';
            document.getElementById('password').value = '';
            document.getElementById('full_name').value = '';
            document.getElementById('phone_number').value = '';
            document.getElementById('address').value = '';
        }

        // Clear message when clicking anywhere in the form
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('parent_form');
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
        <h2>Manage Parents</h2>
        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        <form method="POST" action="" id="parent_form">
            <label for="user_id">Parent ID</label>
            <input type="text" name="user_id" id="user_id" placeholder="PA/UCC/001" value="<?php echo htmlspecialchars($user_id ?? ''); ?>">
            <label for="username">Username</label>
            <input type="text" name="username" id="username" placeholder="DominicTheSpiderMan" value="<?php echo htmlspecialchars($username ?? ''); ?>">
            <label for="email">Email</label>
            <input type="email" name="email" id="email" placeholder="dominic@parent.ucc.edu.gh" value="<?php echo htmlspecialchars($email ?? ''); ?>">
            <label for="password">Password</label>
            <input type="password" name="password" id="password" placeholder="Enter password">
            <label for="full_name">Full Name</label>
            <input type="text" name="full_name" id="full_name" placeholder="Dominic Njangnabe" value="<?php echo htmlspecialchars($full_name ?? ''); ?>">
            <label for="phone_number">Phone Number (Optional)</label>
            <input type="text" name="phone_number" id="phone_number" placeholder="023456789" value="<?php echo htmlspecialchars($phone_number ?? ''); ?>">
            <label for="address">Address (Optional)</label>
            <input type="text" name="address" id="address" placeholder="123 Main St, Accra" value="<?php echo htmlspecialchars($address ?? ''); ?>">
            <div class="button-group">
                <input type="submit" name="action" value="add">
                <input type="submit" name="action" value="update">
                <input type="submit" name="action" value="delete">
                <input type="submit" name="action" value="search">
                <input type="button" value="Clear Form" onclick="clearForm();">
            </div>
        </form>
        <a href="users.php" class="back-link">Back to Manage Users</a>
    </div>
</body>
</html>

