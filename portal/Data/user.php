

<?php
session_start();
include('connect.php');

$student_id = "";
$password = "";
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['insert'])) {
    $student_id = $_POST['student_id'];
    $password = $_POST['password'];

    // Use prepared statement to prevent SQL injection
    $stmt = $conn->prepare("SELECT password FROM `students` WHERE `student_id` = ?");
    $stmt->bind_param("s", $student_id);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($hashed_password);
        $stmt->fetch();

        // Use password_verify for hashed passwords
        if (password_verify($password, $hashed_password)) {
            session_regenerate_id(true); // Prevent session fixation
            $_SESSION['student_id'] = $student_id;
            header('Location: dashboard.php');
            exit();
        } else {
            $message = "Invalid Student ID or password.";
        }
    } else {
        $message = "Invalid Student ID or password.";
    }
    $stmt->close();
}

if (isset($_POST['request_reset'])) {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $stmt = $conn->prepare("SELECT student_id FROM students WHERE institutional_email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($student_id);
    if ($stmt->fetch()) {
        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $insert_stmt = $conn->prepare("INSERT INTO password_resets (student_id, token, expires_at) VALUES (?, ?, ?)");
        $insert_stmt->bind_param("sss", $student_id, $token, $expires_at);
        $insert_stmt->execute();
        // Mock email sending (replace with PHPMailer or similar)
        $message = "A password reset link has been sent to your email.";
        // In reality: mail($email, "Password Reset", "Reset link: http://yourdomain/reset_password.php?token=$token");
    } else {
        $message = "Email not found.";
    }
    $stmt->close();
}
?>


