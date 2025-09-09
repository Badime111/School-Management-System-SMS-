<?php
ob_start();
session_start();
include('connect.php');

// Initialize variables
$lecturer_id = "";
$password = "";
$message = "";

// Handle logout
if (isset($_GET['logout']) && $_GET['logout'] === 'true') {
    // Unset all session variables
    $_SESSION = [];
    
    // Destroy the session
    session_destroy();
    
    // Regenerate session ID to prevent session fixation
    // session_regenerate_id(true);
    
    error_log("Logout successful for lecturer_id: " . (isset($_SESSION['lecturer_id']) ? $_SESSION['lecturer_id'] : 'unknown'));
    
    // Set logout message
    $message = "You have been logged out successfully.";
} elseif (!isset($_SESSION['lecturer_id'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['insert'])) {
        $lecturer_id = trim($_POST['lecturer_id']);
        $password = $_POST['password'];

        if (empty($lecturer_id) || empty($password)) {
            $message = "Lecturer ID and password are required.";
            error_log("Login attempt failed: Empty lecturer_id or password");
        } else {
            $stmt = $conn->prepare("SELECT lecturer_id, password, is_active FROM lecturers WHERE lecturer_id = ?");
            if (!$stmt) {
                $message = "Database error: Unable to prepare query.";
                error_log("SQL prepare error: " . $conn->error);
            } else {
                $stmt->bind_param("s", $lecturer_id);
                $stmt->execute();
                $stmt->store_result();

                if ($stmt->num_rows > 0) {
                    $stmt->bind_result($db_lecturer_id, $hashed_password, $is_active);
                    $stmt->fetch();

                    if (!$is_active) {
                        $message = "Account is deactivated.";
                        error_log("Login failed: Account deactivated for lecturer_id: $lecturer_id");
                    } elseif (password_verify($password, $hashed_password)) {
                        // Update last_login timestamp
                        $update_stmt = $conn->prepare("UPDATE lecturers SET last_login = CURRENT_TIMESTAMP WHERE lecturer_id = ?");
                        if ($update_stmt) {
                            $update_stmt->bind_param("s", $lecturer_id);
                            $update_stmt->execute();
                            $update_stmt->close();
                            error_log("Updated last_login for lecturer_id: $lecturer_id");
                        } else {
                            error_log("Failed to update last_login: " . $conn->error);
                        }

                        session_regenerate_id(true);
                        $_SESSION['lecturer_id'] = $lecturer_id;
                        error_log("Login successful for lecturer_id: $lecturer_id");
                        header('Location: lecturer_dashboard.php');
                        exit();
                    } else {
                        $message = "Invalid Lecturer ID or password.";
                        error_log("Password verification failed for lecturer_id: $lecturer_id");
                    }
                } else {
                    $message = "Invalid Lecturer ID or password.";
                    error_log("No lecturer found for lecturer_id: $lecturer_id");
                }
                $stmt->close();
            }
        }
    }
} else {
    error_log("Session exists for lecturer_id: " . $_SESSION['lecturer_id']);
    header('Location: lecturer_dashboard.php');
    exit();
}

if (isset($_POST['request_reset'])) {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $stmt = $conn->prepare("SELECT lecturer_id FROM lecturers WHERE institutional_email = ?");
    if ($stmt) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->bind_result($lecturer_id);
        if ($stmt->fetch()) {
            $token = bin2hex(random_bytes(32));
            $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
            $insert_stmt = $conn->prepare("INSERT INTO password_resets (lecturer_id, token, expires_at) VALUES (?, ?, ?)");
            if ($insert_stmt) {
                $insert_stmt->bind_param("sss", $lecturer_id, $token, $expires_at);
                $insert_stmt->execute();
                $insert_stmt->close();
                $message = "A password reset link has been sent to your email.";
                error_log("Password reset requested for email: $email");
            } else {
                $message = "Error preparing password reset.";
                error_log("SQL prepare error for password reset: " . $conn->error);
            }
        } else {
            $message = "Email not found.";
            error_log("No lecturer found for email: $email");
        }
        $stmt->close();
    } else {
        $message = "Database error: Unable to prepare query.";
        error_log("SQL prepare error for email check: " . $conn->error);
    }
}

$conn->close();
ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Lecturer Portal - Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <style>
        body, html {
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 0;
            height: 100%;
            overflow: hidden;
        }
        .login-container {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background-image: linear-gradient(to right, #0a2351, #0077c9);
        }
        .card {
            background-color: white;
            padding: 2rem;
            border-radius: 1rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        .card h2 {
            font-size: 2rem;
            font-weight: 700;
            color: #0a2351;
            margin-bottom: 1.5rem;
        }
        .card img {
            width: 100px;
            height: 100px;
            margin-bottom: 1rem;
        }
        input[type="text"], input[type="password"], input[type="email"] {
            border-radius: 0.5rem;
            border: 1px solid #e2e8f0;
            padding: 0.75rem;
            width: 100%;
            margin-bottom: 1rem;
        }
        .bg-ucc-blue {
            background-color: #0a2351;
            color: white;
            font-weight: 600;
            transition: background-color 0.2s ease-in-out;
            padding: 0.75rem;
            border-radius: 0.5rem;
            width: 100%;
            cursor: pointer;
        }
        .bg-ucc-blue:hover {
            background-color: #1a3a6b;
        }
        .forgot-password {
            display: block;
            color: #0077c9;
            text-decoration: none;
            font-size: 0.875rem;
            margin-top: 0.5rem;
            text-align: right;
        }
        .forgot-password:hover {
            text-decoration: underline;
        }
        .message {
            margin-top: 1rem;
            color: #ef4444;
            font-weight: 600;
        }
        .reset-form {
            display: none;
            margin-top: 1rem;
        }
        .reset-form.active {
            display: block;
        }
        @media (max-width: 480px) {
            .card {
                padding: 1rem;
                width: 90%;
            }
            .card h2 {
                font-size: 1.5rem;
            }
            .card img {
                width: 80px;
                height: 80px;
            }
        }
    </style>
</head>
<body class="bg-gray-100 h-full">
    <div id="login-container" class="login-container">
        <div class="card">
            <img src="download.jpeg" alt="UCC Logo" class="mx-auto">
            <h2>Lecturer Login</h2>
            <form id="login-form" method="POST" action="lecturer_login.php" class="space-y-4">
                <div>
                    <label for="lecturer_id" class="block text-gray-700 font-medium mb-1 sr-only">Lecturer ID</label>
                    <input type="text" id="lecturer_id" name="lecturer_id" placeholder="e.g., LEC/001" value="<?php echo htmlspecialchars($lecturer_id); ?>" required>
                </div>
                <div>
                    <label for="password" class="block text-gray-700 font-medium mb-1 sr-only">Password</label>
                    <input type="password" id="password" name="password" placeholder="e.g., A1b$C2d#E3f" required>
                </div>
                <a href="#" id="forgot-password" class="forgot-password">Forgotten Password?</a>
                <button type="submit" name="insert" class="bg-ucc-blue">Login</button>
                <?php if (!empty($message)): ?>
                    <p class="message"><?php echo htmlspecialchars($message); ?></p>
                <?php endif; ?>
            </form>
            <div id="reset-form" class="reset-form">
                <form method="POST" action="lecturer_login.php" class="space-y-4">
                    <div>
                        <label for="reset_email" class="block text-gray-700 font-medium mb-1 sr-only">Email</label>
                        <input type="email" id="reset_email" name="email" placeholder="e.g., lecturer@ucc.edu.gh" required>
                    </div>
                    <button type="submit" name="request_reset" class="bg-ucc-blue">Send Reset Link</button>
                    <a href="#" id="back-to-login" class="forgot-password">Back to Login</a>
                    <?php if (!empty($message)): ?>
                        <p class="message"><?php echo htmlspecialchars($message); ?></p>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const forgotPasswordLink = document.getElementById('forgot-password');
            const backToLoginLink = document.getElementById('back-to-login');
            const loginForm = document.getElementById('login-form');
            const resetForm = document.getElementById('reset-form');

            if (forgotPasswordLink && backToLoginLink && loginForm && resetForm) {
                forgotPasswordLink.addEventListener('click', (e) => {
                    e.preventDefault();
                    loginForm.style.display = 'none';
                    resetForm.classList.add('active');
                });

                backToLoginLink.addEventListener('click', (e) => {
                    e.preventDefault();
                    resetForm.classList.remove('active');
                    loginForm.style.display = 'block';
                });
            } else {
                console.error('One or more form elements not found');
            }
        });
    </script>
</body>
</html>

