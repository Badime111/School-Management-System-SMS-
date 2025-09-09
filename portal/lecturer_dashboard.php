<?php
session_start();
if (!isset($_SESSION['lecturer_id'])) {
    header('Location: lecturer_login.php');
    exit();
}
include('connect.php');

// Fetch lecturer details
$lecturer_id = $_SESSION['lecturer_id'];
$stmt = $conn->prepare("SELECT full_name, lecturer_id, email, title, gender, phone_number, address FROM lecturers WHERE lecturer_id = ?");
$stmt->bind_param("s", $lecturer_id);
$stmt->execute();
$stmt->bind_result($full_name, $lecturer_id_db, $email, $title, $gender, $phone_number, $address);
$stmt->fetch();
$stmt->close();

// Fallback if not found
if (empty($full_name)) {
    $full_name = "Lecturer";
    $lecturer_id_db = "N/A";
    $email = "N/A";
    $title = "N/A";
    $gender = "N/A";
    $phone_number = "N/A";
    $address = "N/A";
}
$avatar_text = strtoupper(substr($full_name, 0, 2));

// Fetch assigned courses
$courses_stmt = $conn->prepare("SELECT course_code, course_title, level FROM courses WHERE lecturer_id = ?");
$courses_stmt->bind_param("s", $lecturer_id);
$courses_stmt->execute();
$courses_result = $courses_stmt->get_result();
$assigned_courses = $courses_result->fetch_all(MYSQLI_ASSOC);
$courses_stmt->close();

// Fetch pending assessments to grade
$assessments_stmt = $conn->prepare("SELECT a.title, a.due_date, c.course_title 
                                   FROM assessments a 
                                   JOIN courses c ON a.course_code = c.course_code 
                                   WHERE c.lecturer_id = ? AND a.due_date >= CURDATE() 
                                   ORDER BY a.due_date ASC LIMIT 2");
$assessments_stmt->bind_param("s", $lecturer_id);
$assessments_stmt->execute();
$assessments_result = $assessments_stmt->get_result();
$pending_assessments = $assessments_result->fetch_all(MYSQLI_ASSOC);
$assessments_stmt->close();

// Fetch recent grades submitted
$grades_stmt = $conn->prepare("SELECT c.course_title, g.letter_grade, g.comments, s.full_name AS student_name 
                              FROM grades g 
                              JOIN enrollments e ON g.enrollment_id = e.enrollment_id 
                              JOIN courses c ON e.course_code = c.course_code 
                              JOIN students s ON e.student_id = s.student_id 
                              WHERE c.lecturer_id = ? 
                              ORDER BY g.graded_at DESC LIMIT 2");
$grades_stmt->bind_param("s", $lecturer_id);
$grades_stmt->execute();
$grades_result = $grades_stmt->get_result();
$recent_grades = $grades_result->fetch_all(MYSQLI_ASSOC);
$grades_stmt->close();

// Fetch student count for assigned courses
$student_count_stmt = $conn->prepare("SELECT COUNT(DISTINCT e.student_id) as student_count 
                                     FROM enrollments e 
                                     JOIN courses c ON e.course_code = c.course_code 
                                     WHERE c.lecturer_id = ? AND e.status = 'enrolled'");
$student_count_stmt->bind_param("s", $lecturer_id);
$student_count_stmt->execute();
$student_count_result = $student_count_stmt->get_result();
$student_count = $student_count_result->fetch_assoc()['student_count'];
$student_count_stmt->close();

// Fetch announcements posted by lecturer
$announcements_stmt = $conn->prepare("SELECT title, content, created_at 
                                     FROM announcements 
                                     WHERE course_code IN (SELECT course_code FROM courses WHERE lecturer_id = ?) 
                                     ORDER BY created_at DESC LIMIT 1");
$announcements_stmt->bind_param("s", $lecturer_id);
$announcements_stmt->execute();
$announcements_result = $announcements_stmt->get_result();
$latest_announcement = $announcements_result->fetch_assoc();
$announcements_stmt->close();

// Fetch unread messages
$messages_stmt = $conn->prepare("SELECT COUNT(*) as unread 
                                FROM messages 
                                WHERE receiver_id = ? AND is_read = FALSE");
$messages_stmt->bind_param("s", $lecturer_id);
$messages_stmt->execute();
$messages_result = $messages_stmt->get_result();
$unread_messages = $messages_result->fetch_assoc()['unread'];
$messages_stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Lecturer Portal - Dashboard</title>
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
        .portal-container {
            height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .portal-main {
            display: flex;
            flex: 1;
            overflow: hidden;
        }
        .sidebar {
            width: 280px;
            background-color: #0a2351;
            color: #e2e8f0;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            border-top-right-radius: 1rem;
            border-bottom-right-radius: 1rem;
            transition: transform 0.3s ease-in-out;
        }
        .sidebar-hidden {
            transform: translateX(-100%);
        }
        .sidebar-item {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: background-color 0.2s ease-in-out;
            margin-bottom: 0.5rem;
            color: #e2e8f0;
            text-decoration: none;
        }
        .sidebar-item:hover,
        .sidebar-item.active {
            background-color: #1a3a6b;
        }
        .sidebar-item-text {
            margin-left: 0.75rem;
            font-weight: 500;
        }
        .portal-content {
            flex-grow: 1;
            padding: 2rem;
            background-color: #f7fafc;
            border-radius: 1rem;
            margin: 1rem;
            overflow-y: auto;
        }
        .card {
            background-color: white;
            padding: 2rem;
            border-radius: 1rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        .bg-ucc-blue {
            background-color: #0a2351;
            color: white;
            font-weight: 600;
            transition: background-color 0.2s ease-in-out;
        }
        .bg-ucc-blue:hover {
            background-color: #1a3a6b;
        }
        .button-container {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-top: 1rem;
        }
        .avatar-box {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #0a2351;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.1rem;
        }
        .dashboard-row {
            margin-bottom: 1rem;
            padding: 2rem;
            background-color: #e2e8f0;
            border-radius: 0.5rem;
            text-align: center;
        }
        .dashboard-row h3 {
            color: #0a2351;
            font-size: 2rem;
            margin-bottom: 1rem;
        }
        .dashboard-row p {
            color: #1e40af;
            font-size: 1.25rem;
        }
        .section {
            margin-bottom: 2rem;
        }
        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1a202c;
            margin-bottom: 1rem;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 0.5rem;
        }
        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid #edf2f7;
        }
        .info-label {
            font-weight: 500;
            color: #4a5568;
        }
        .info-value {
            color: #2d3748;
        }
        .list-item {
            padding: 0.5rem 0;
            color: #2d3748;
        }
        .no-data {
            color: #718096;
            font-style: italic;
        }
        .hamburger {
            display: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #0a2351;
        }
        .close-sidebar {
            display: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #e2e8f0;
            align-self: flex-end;
            margin-bottom: 1rem;
        }
        @media (max-width: 768px) {
            .portal-main {
                flex-direction: column;
            }
            .sidebar {
                position: fixed;
                top: 0;
                left: 0;
                height: 100%;
                width: 80%;
                max-width: 280px;
                z-index: 1000;
                transform: translateX(-100%);
            }
            .sidebar.active {
                transform: translateX(0);
            }
            .close-sidebar {
                display: block;
            }
            .portal-content {
                margin: 0.5rem;
                padding: 1rem;
            }
            .card {
                padding: 1rem;
            }
            .dashboard-row {
                padding: 1rem;
                text-align: left;
            }
            .dashboard-row h3 {
                font-size: 1.25rem;
            }
            .dashboard-row p {
                font-size: 0.875rem;
            }
            .hamburger {
                display: block;
            }
            .header-content {
                display: flex;
                justify-content: space-between;
                align-items: center;
                width: 100%;
            }
            .avatar-box {
                gap: 0.5rem;
            }
            .user-avatar {
                width: 32px;
                height: 32px;
                font-size: 0.875rem;
            }
        }
        @media (max-width: 480px) {
            .portal-content {
                margin: 0.25rem;
                padding: 0.75rem;
            }
            .card {
                padding: 0.75rem;
            }
            .dashboard-row {
                padding: 0.75rem;
            }
            .dashboard-row h3 {
                font-size: 1.125rem;
            }
            .dashboard-row p {
                font-size: 0.75rem;
            }
            .section-title {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body class="bg-gray-100 h-full">
    <div id="portal-container" class="portal-container">
        <header class="bg-white p-4 shadow-md flex items-center justify-between">
            <div class="flex items-center">
                <i class="fas fa-bars hamburger" id="hamburger"></i>
                <img src="download.jpeg" alt="UCC Logo" class="h-10 w-10 ml-2">
                <h1 class="text-xl font-bold ml-4">Lecturer Portal</h1>
            </div>
            <div class="avatar-box">
                <span class="text-gray-600"><?php echo htmlspecialchars($full_name); ?></span>
                <div class="user-avatar"><?php echo $avatar_text; ?></div>
            </div>
        </header>
        <main class="portal-main">
            <nav class="sidebar" id="sidebar">
                <i class="fas fa-times close-sidebar" id="close-sidebar"></i>
                <div class="flex-grow">
                    <div class="text-xs font-semibold uppercase text-gray-400 mb-4">Dashboard</div>
                    <a href="lecturer_dashboard.php" class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'lecturer_dashboard.php' ? 'active' : ''; ?>">
                        <i class="fas fa-home"></i>
                        <span class="sidebar-item-text">Home</span>
                    </a>
                    <div class="text-xs font-semibold uppercase text-gray-400 mb-4 mt-8">Academic Management</div>
                    <a href="lecturer_course.php" class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'courses.php' ? 'active' : ''; ?>">
                        <i class="fas fa-book"></i>
                        <span class="sidebar-item-text">Manage Courses</span>
                    </a>
                    <a href="grading.php" class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'grading.php' ? 'active' : ''; ?>">
                        <i class="fas fa-graduation-cap"></i>
                        <span class="sidebar-item-text">Grade Assessments</span>
                    </a>
                    <a href="students.php" class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'students.php' ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i>
                        <span class="sidebar-item-text">Student List</span>
                    </a>
                    <a href="resources.php" class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'resources.php' ? 'active' : ''; ?>">
                        <i class="fas fa-file-upload"></i>
                        <span class="sidebar-item-text">Upload Resources</span>
                    </a>
                    <a href="announcements.php" class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'announcements.php' ? 'active' : ''; ?>">
                        <i class="fas fa-bullhorn"></i>
                        <span class="sidebar-item-text">Post Announcements</span>
                    </a>
                    <a href="profile.php" class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>">
                        <i class="fas fa-user-circle"></i>
                        <span class="sidebar-item-text">Profile</span>
                    </a>
                </div>
                <a href="lecturer_login.php?logout=true" id="logout-button" class="sidebar-item">
                    <i class="fas fa-sign-out-alt"></i>
                    <span class="sidebar-item-text">Logout</span>
                </a>
            </nav>
            <div class="portal-content">
                <div class="card">
                    <h2 class="text-2xl font-semibold text-gray-800 mb-6">Welcome, <?php echo htmlspecialchars($full_name); ?>!</h2>

                    <div class="dashboard-row">
                        <h3>Lecturer Overview</h3>
                        <p>
                            <strong>Lecturer ID:</strong> <?php echo htmlspecialchars($lecturer_id_db); ?><br>
                            <strong>Title:</strong> <?php echo htmlspecialchars($title ?: 'N/A'); ?><br>
                            <strong>Email:</strong> <?php echo htmlspecialchars($email); ?><br>
                            <strong>Gender:</strong> <?php echo htmlspecialchars($gender ?: 'N/A'); ?><br>
                            <strong>Phone Number:</strong> <?php echo htmlspecialchars($phone_number ?: 'N/A'); ?><br>
                            <strong>Address:</strong> <?php echo htmlspecialchars($address ?: 'N/A'); ?><br>
                            <strong>Total Students:</strong> <?php echo $student_count; ?> enrolled in your courses<br>
                        </p>
                    </div>

                    <div class="dashboard-row">
                        <h3>Course Management</h3>
                        <p>
                            <?php if (!empty($assigned_courses)): ?>
                                <?php foreach ($assigned_courses as $course): ?>
                                    <strong>Assigned Courses:</strong> <?php echo htmlspecialchars($course['course_title']) . ' (' . htmlspecialchars($course['course_code']) . ', Level ' . htmlspecialchars($course['level']) . ')'; ?><br>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <strong>Assigned Courses:</strong> No courses assigned.<br>
                            <?php endif; ?>
                            <?php if (!empty($pending_assessments)): ?>
                                <?php foreach ($pending_assessments as $assessment): ?>
                                    <strong>Pending Assessments:</strong> <?php echo htmlspecialchars($assessment['title']) . ' for ' . htmlspecialchars($assessment['course_title']) . ' (Due ' . date('F d, Y', strtotime($assessment['due_date'])) . ')'; ?><br>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <strong>Pending Assessments:</strong> No assessments pending.<br>
                            <?php endif; ?>
                        </p>
                    </div>

                    <div class="dashboard-row">
                        <h3>Grading Activity</h3>
                        <p>
                            <?php if (!empty($recent_grades)): ?>
                                <?php foreach ($recent_grades as $grade): ?>
                                    <strong>Recent Grades:</strong> <?php echo htmlspecialchars($grade['course_title']) . ' - ' . htmlspecialchars($grade['student_name']) . ': ' . htmlspecialchars($grade['letter_grade']) . ($grade['comments'] ? ' (' . htmlspecialchars($grade['comments']) . ')' : ''); ?><br>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <strong>Recent Grades:</strong> No grades submitted recently.<br>
                            <?php endif; ?>
                        </p>
                    </div>

                    <div class="dashboard-row">
                        <h3>Notifications</h3>
                        <p>
                            <?php if ($latest_announcement): ?>
                                <strong>Latest Announcement:</strong> <?php echo htmlspecialchars($latest_announcement['title']) . ' - ' . htmlspecialchars($latest_announcement['content']) . ' (Posted ' . date('g:i A T, F d, Y', strtotime($latest_announcement['created_at'])) . ')'; ?><br>
                            <?php else: ?>
                                <strong>Latest Announcement:</strong> No recent announcements.<br>
                            <?php endif; ?>
                            <strong>Messages:</strong> <?php echo $unread_messages; ?> unread messages<br>
                        </p>
                    </div>

                    <div class="dashboard-row">
                        <h3>Actions</h3>
                        <p>
                            <a href="courses.php" class="bg-ucc-blue p-3 rounded text-white text-center block w-full mb-2">Manage Courses</a>
                            <a href="grading.php" class="bg-ucc-blue p-3 rounded text-white text-center block w-full mb-2">Grade Assessments</a>
                            <a href="students.php" class="bg-ucc-blue p-3 rounded text-white text-center block w-full mb-2">View Student List</a>
                            <a href="resources.php" class="bg-ucc-blue p-3 rounded text-white text-center block w-full mb-2">Upload Resources</a>
                            <a href="announcements.php" class="bg-ucc-blue p-3 rounded text-white text-center block w-full">Post Announcements</a>
                        </p>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const hamburger = document.getElementById('hamburger');
            const sidebar = document.getElementById('sidebar');
            const closeSidebar = document.getElementById('close-sidebar');
            const logoutButton = document.getElementById('logout-button');

            hamburger.addEventListener('click', () => {
                sidebar.classList.toggle('active');
            });

            closeSidebar.addEventListener('click', () => {
                sidebar.classList.remove('active');
            });

            logoutButton.addEventListener('click', (e) => {
                if (!confirm('Are you sure you want to log out?')) {
                    e.preventDefault();
                }
            });

            // Close sidebar when clicking outside on mobile
            document.addEventListener('click', (e) => {
                if (window.innerWidth <= 768 && !sidebar.contains(e.target) && !hamburger.contains(e.target)) {
                    sidebar.classList.remove('active');
                }
            });
        });
    </script>
</body>
</html>


