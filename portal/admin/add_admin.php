<?php
session_start();
include('connect.php');

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $admin_id = trim($_POST['admin_id'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $phone_number = trim($_POST['phone_number'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($action === 'add') {
        if (empty($admin_id) || empty($username) || empty($email) || empty($password) || empty($full_name)) {
            $message = "<span style='color:#ef4444;'>All required fields are mandatory for adding an admin.</span>";
            error_log("Add admin failed: Missing required fields");
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "<span style='color:#ef4444;'>Invalid email format.</span>";
            error_log("Add admin failed: Invalid email format - $email");
        } else {
            $stmt = $conn->prepare("SELECT admin_id FROM admins WHERE admin_id = ? OR username = ? OR email = ?");
            if (!$stmt) {
                $message = "<span style='color:#ef4444;'>Database error: Unable to prepare query.</span>";
                error_log("SQL prepare error: " . $conn->error);
            } else {
                $stmt->bind_param("sss", $admin_id, $username, $email);
                $stmt->execute();
                $stmt->store_result();

                if ($stmt->num_rows > 0) {
                    $message = "<span style='color:#ef4444;'>Admin ID, username, or email already exists.</span>";
                    error_log("Add admin failed: Admin ID ($admin_id), username ($username), or email ($email) already exists");
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    error_log("Password hashed for admin_id: $admin_id");

                    $insert_stmt = $conn->prepare("INSERT INTO admins (admin_id, username, email, password, full_name, phone_number, address) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    if (!$insert_stmt) {
                        $message = "<span style='color:#ef4444;'>Database error: Unable to prepare insert query.</span>";
                        error_log("SQL prepare error for insert: " . $conn->error);
                    } else {
                        $phone_number = !empty($phone_number) ? $phone_number : null;
                        $address = !empty($address) ? $address : null;
                        $insert_stmt->bind_param("sssssss", $admin_id, $username, $email, $hashed_password, $full_name, $phone_number, $address);
                        if ($insert_stmt->execute()) {
                            $message = "<span style='color:#15803d;'>New admin added successfully!</span>";
                            error_log("New admin added successfully: $admin_id");
                            // Clear form fields after successful add
                            $admin_id = $username = $email = $password = $full_name = $phone_number = $address = '';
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
        if (empty($admin_id) || empty($username) || empty($email) || empty($full_name)) {
            $message = "<span style='color:#ef4444;'>All required fields are mandatory for updating an admin.</span>";
            error_log("Update admin failed: Missing required fields");
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "<span style='color:#ef4444;'>Invalid email format.</span>";
            error_log("Update admin failed: Invalid email format - $email");
        } else {
            $update_stmt = $conn->prepare("UPDATE admins SET username = ?, email = ?, full_name = ?, phone_number = ?, address = ?" . (!empty($password) ? ", password = ?" : "") . " WHERE admin_id = ?");
            if (!$update_stmt) {
                $message = "<span style='color:#ef4444;'>Database error: Unable to prepare update query.</span>";
                error_log("SQL prepare error for update: " . $conn->error);
            } else {
                $phone_number = !empty($phone_number) ? $phone_number : null;
                $address = !empty($address) ? $address : null;
                if (!empty($password)) {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $update_stmt->bind_param("sssssss", $username, $email, $full_name, $phone_number, $address, $hashed_password, $admin_id);
                } else {
                    $update_stmt->bind_param("ssssss", $username, $email, $full_name, $phone_number, $address, $admin_id);
                }
                if ($update_stmt->execute()) {
                    $message = "<span style='color:#15803d;'>Admin updated successfully!</span>";
                    error_log("Admin updated successfully: $admin_id");
                } else {
                    $message = "<span style='color:#ef4444;'>Error: " . htmlspecialchars($update_stmt->error) . "</span>";
                    error_log("SQL update error: " . $update_stmt->error);
                }
                $update_stmt->close();
            }
        }
    } elseif ($action === 'delete') {
        if (empty($admin_id)) {
            $message = "<span style='color:#ef4444;'>Admin ID is required for deletion.</span>";
            error_log("Delete admin failed: Missing admin_id");
        } else {
            $delete_stmt = $conn->prepare("DELETE FROM admins WHERE admin_id = ?");
            if (!$delete_stmt) {
                $message = "<span style='color:#ef4444;'>Database error: Unable to prepare delete query.</span>";
                error_log("SQL prepare error for delete: " . $conn->error);
            } else {
                $delete_stmt->bind_param("s", $admin_id);
                if ($delete_stmt->execute()) {
                    $message = "<span style='color:#15803d;'>Admin deleted successfully!</span>";
                    error_log("Admin deleted successfully: $admin_id");
                    // Clear form fields after successful delete
                    $admin_id = $username = $email = $password = $full_name = $phone_number = $address = '';
                } else {
                    $message = "<span style='color:#ef4444;'>Error: " . htmlspecialchars($delete_stmt->error) . "</span>";
                    error_log("SQL delete error: " . $delete_stmt->error);
                }
                $delete_stmt->close();
            }
        }
    } elseif ($action === 'search') {
        if (empty($admin_id)) {
            $message = "<span style='color:#ef4444;'>Admin ID is required for search.</span>";
            error_log("Search admin failed: Missing admin_id");
            // Clear form fields (except admin_id) if no admin_id is provided
            $username = $email = $full_name = $phone_number = $address = '';
        } else {
            $search_stmt = $conn->prepare("SELECT admin_id, username, email, full_name, phone_number, address FROM admins WHERE admin_id = ?");
            if (!$search_stmt) {
                $message = "<span style='color:#ef4444;'>Database error: Unable to prepare search query.</span>";
                error_log("SQL prepare error for search: " . $conn->error);
            } else {
                $search_stmt->bind_param("s", $admin_id);
                $search_stmt->execute();
                $result = $search_stmt->get_result();
                if ($result->num_rows > 0) {
                    $admin = $result->fetch_assoc();
                    $admin_id = $admin['admin_id'];
                    $username = $admin['username'];
                    $email = $admin['email'];
                    $full_name = $admin['full_name'];
                    $phone_number = $admin['phone_number'];
                    $address = $admin['address'];
                    $message = "<span style='color:#15803d;'>Admin found!</span>";
                    error_log("Admin found: $admin_id");
                } else {
                    $message = "<span style='color:#ef4444;'>No admin found with ID: $admin_id</span>";
                    error_log("Search admin failed: No admin found with ID $admin_id");
                    // Clear form fields (except admin_id) if no admin is found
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
    <title>Manage Admins</title>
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
            const form = document.getElementById('admin_form');
            form.reset();
            // Explicitly clear all input fields to ensure no values persist
            document.getElementById('admin_id').value = '';
            document.getElementById('username').value = '';
            document.getElementById('email').value = '';
            document.getElementById('password').value = '';
            document.getElementById('full_name').value = '';
            document.getElementById('phone_number').value = '';
            document.getElementById('address').value = '';
        }

        // Clear message when clicking anywhere in the form
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('admin_form');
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
        <h2>Manage Admins</h2>
        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        <form method="POST" action="" id="admin_form">
            <label for="admin_id">Admin ID</label>
            <input type="text" name="admin_id" id="admin_id" placeholder="AD/UCC/001" value="<?php echo htmlspecialchars($admin_id ?? ''); ?>">
            <label for="username">Username</label>
            <input type="text" name="username" id="username" placeholder="DominicTheSpiderMan" value="<?php echo htmlspecialchars($username ?? ''); ?>">
            <label for="email">Email</label>
            <input type="email" name="email" id="email" placeholder="dominic@ucc.edu.gh" value="<?php echo htmlspecialchars($email ?? ''); ?>">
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


