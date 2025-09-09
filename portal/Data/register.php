<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header('Location: login.php');
    exit();
}

include('connect.php');

$message = "";

// Get student data
$student_id = $_SESSION['student_id'];
$stmt = $conn->prepare("SELECT full_name, major FROM students WHERE student_id = ?");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$stmt->bind_result($full_name, $major);
$stmt->fetch();
$stmt->close();

// Handle course registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['courses'])) {
    $selected_courses = $_POST['courses'];
    $success_count = 0;
    $error_messages = [];

    foreach ($selected_courses as $course_code) {
        $stmt = $conn->prepare("INSERT INTO `enrollments` (`student_id`, `course_code`) VALUES (?, ?)");
        $stmt->bind_param("ss", $student_id, $course_code);
        try {
            if ($stmt->execute()) {
                $success_count++;
            }
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                $error_messages[] = "You are already registered for course $course_code.";
            } else {
                $error_messages[] = "Error registering course $course_code: " . $e->getMessage();
            }
        }
        $stmt->close();
    }

    if ($success_count > 0) {
        $message = "$success_count course(s) registered successfully!";
    }
    if (!empty($error_messages)) {
        $message .= !empty($message) ? "<br>" : "";
        $message .= implode("<br>", $error_messages);
    }
}

// Fetch available courses for the student's major
$courses = [];
if ($major) {
    $stmt = $conn->prepare("SELECT `course_code`, `course_title`, `credit_hours` FROM `courses` WHERE `major` = ?");
    $stmt->bind_param("s", $major);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $courses[] = $row;
    }
    $stmt->close();
}

// Fetch registered courses for the student
$student_id_escaped = mysqli_real_escape_string($conn, $student_id);
$registered_query = "
    SELECT c.`course_code`, c.`course_title`, c.`credit_hours`
    FROM `enrollments` e
    JOIN `courses` c ON e.`course_code` = c.`course_code`
    WHERE e.`student_id` = '$student_id_escaped'";
$registered_result = mysqli_query($conn, $registered_query);
$registered_courses = [];
if ($registered_result) {
    while ($row = mysqli_fetch_assoc($registered_result)) {
        $registered_courses[] = $row;
    }
}
?>



