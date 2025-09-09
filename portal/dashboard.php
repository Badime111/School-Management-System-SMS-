<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header('Location: login.php');
    exit();
}
include('connect.php');

// Fetch student details
$student_id = $_SESSION['student_id'];
$stmt = $conn->prepare("SELECT full_name, student_id, level, major, hall, institutional_email, profile_picture FROM students WHERE student_id = ?");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$stmt->bind_result($full_name, $student_id_db, $level, $major, $hall, $institutional_email, $profile_picture);
$stmt->fetch();
$stmt->close();

// Fallback if not found
if (empty($full_name)) {
    $full_name = "Student";
    $student_id_db = "N/A";
    $level = "N/A";
    $major = "N/A";
    $hall = "N/A";
    $institutional_email = "N/A";
    $profile_picture = null;
}
$avatar_text = strtoupper(substr($full_name, 0, 2));

// Fetch enrolled courses
$enrolled_courses_stmt = $conn->prepare("SELECT c.course_title, u.full_name AS lecturer_name, e.status 
                                        FROM enrollments e 
                                        JOIN courses c ON e.course_code = c.course_code 
                                        JOIN lecturers u ON c.lecturer_id = u.lecturer_id 
                                        WHERE e.student_id = ? AND e.status = 'enrolled'");
$enrolled_courses_stmt->bind_param("s", $student_id);
$enrolled_courses_stmt->execute();
$enrolled_courses_result = $enrolled_courses_stmt->get_result();
$enrolled_courses = $enrolled_courses_result->fetch_all(MYSQLI_ASSOC);
$enrolled_courses_stmt->close();

// Fetch upcoming assessments
$assessments_stmt = $conn->prepare("SELECT a.title, a.due_date 
                                   FROM assessments a 
                                   JOIN courses c ON a.course_code = c.course_code 
                                   JOIN enrollments e ON c.course_code = e.course_code 
                                   WHERE e.student_id = ? AND a.due_date >= CURDATE() 
                                   ORDER BY a.due_date ASC LIMIT 2");
$assessments_stmt->bind_param("s", $student_id);
$assessments_stmt->execute();
$assessments_result = $assessments_stmt->get_result();
$upcoming_assessments = $assessments_result->fetch_all(MYSQLI_ASSOC);
$assessments_stmt->close();

// Fetch latest grades
$grades_stmt = $conn->prepare("SELECT c.course_title, g.letter_grade, g.comments 
                              FROM grades g 
                              JOIN enrollments e ON g.enrollment_id = e.enrollment_id 
                              JOIN courses c ON e.course_code = c.course_code 
                              WHERE e.student_id = ? 
                              ORDER BY g.graded_at DESC LIMIT 2");
$grades_stmt->bind_param("s", $student_id);
$grades_stmt->execute();
$grades_result = $grades_stmt->get_result();
$latest_grades = $grades_result->fetch_all(MYSQLI_ASSOC);
$grades_stmt->close();

// Fetch attendance summary
$attendance_stmt = $conn->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present 
                                  FROM attendance a 
                                  JOIN enrollments e ON a.enrollment_id = e.enrollment_id 
                                  WHERE e.student_id = ? AND a.date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
$attendance_stmt->bind_param("s", $student_id);
$attendance_stmt->execute();
$attendance_result = $attendance_stmt->get_result();
$attendance = $attendance_result->fetch_assoc();
$attendance_stmt->close();
$attendance_percentage = $attendance['total'] > 0 ? round(($attendance['present'] / $attendance['total']) * 100, 1) : 0;

// Fetch announcements
$announcements_stmt = $conn->prepare("SELECT title, content, created_at 
                                     FROM announcements 
                                     WHERE course_code IN (SELECT course_code FROM enrollments WHERE student_id = ?) 
                                     ORDER BY created_at DESC LIMIT 1");
$announcements_stmt->bind_param("s", $student_id);
$announcements_stmt->execute();
$announcements_result = $announcements_stmt->get_result();
$latest_announcement = $announcements_result->fetch_assoc();
$announcements_stmt->close();

// Fetch unread messages
$messages_stmt = $conn->prepare("SELECT COUNT(*) as unread 
                                FROM messages 
                                WHERE receiver_id = ? AND is_read = FALSE");
$messages_stmt->bind_param("s", $student_id);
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
    <title>Student Portal - Dashboard</title>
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
            object-fit: cover;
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
                <h1 class="text-xl font-bold ml-4">Student Portal</h1>
            </div>
            <div class="avatar-box">
                <span class="text-gray-600"><?php echo htmlspecialchars($full_name); ?></span>
                <?php if ($profile_picture !== null): ?>
                    <img src="get_image.php?student_id=<?php echo htmlspecialchars($student_id); ?>" alt="Profile Picture" class="user-avatar">
                <?php else: ?>
                    <div class="user-avatar"><?php echo $avatar_text; ?></div>
                <?php endif; ?>
            </div>
        </header>
        <main class="portal-main">
            <nav class="sidebar" id="sidebar">
                <i class="fas fa-times close-sidebar" id="close-sidebar"></i>
                <div class="flex-grow">
                    <div class="text-xs font-semibold uppercase text-gray-400 mb-4">Dashboard</div>
                    <a href="dashboard.php" class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="fas fa-home"></i>
                        <span class="sidebar-item-text">Home</span>
                    </a>
                    <div class="text-xs font-semibold uppercase text-gray-400 mb-4 mt-8">My Academics</div>
                    <a href="academics.php" class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'academics.php' ? 'active' : ''; ?>">
                        <i class="fas fa-book"></i>
                        <span class="sidebar-item-text">Course registration</span>
                    </a>
                    <a href="grades.php" class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'grades.php' ? 'active' : ''; ?>">
                        <i class="fas fa-graduation-cap"></i>
                        <span class="sidebar-item-text">Statement of results</span>
                    </a>
                    <a href="profile.php" class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>">
                        <i class="fas fa-user-circle"></i>
                        <span class="sidebar-item-text">Profile</span>
                    </a>
                    <a href="payment.php" class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'payment.php' ? 'active' : ''; ?>">
                        <i class="fas fa-money-bill"></i>
                        <span class="sidebar-item-text">Payment</span>
                    </a>
                    <a href="timetable.php" class="sidebar-item <?php echo basename($_SERVER['PHP_SELF']) == 'timetable.php' ? 'active' : ''; ?>">
                        <i class="fas fa-calendar-alt"></i>
                        <span class="sidebar-item-text">Exam Timetable</span>
                    </a>
                </div>
                <a href="login.php?logout=true" id="logout-button" class="sidebar-item">
                    <i class="fas fa-sign-out-alt"></i>
                    <span class="sidebar-item-text">Logout</span>
                </a>
            </nav>
            <div class="portal-content">
                <div class="card">
                    <h2 class="text-2xl font-semibold text-gray-800 mb-6">Welcome, <?php echo htmlspecialchars($full_name); ?>!</h2>

                    <div class="dashboard-row">
                        <h3>Course Overview</h3>
                        <p>
                            <?php if (!empty($enrolled_courses)): ?>
                                <?php foreach ($enrolled_courses as $course): ?>
                                    <strong>Enrolled Courses:</strong> <?php echo htmlspecialchars($course['course_title']) . ' - ' . htmlspecialchars($course['lecturer_name']) . ' (' . htmlspecialchars($course['status']) . ')'; ?><br>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <strong>Enrolled Courses:</strong> No enrolled courses.<br>
                            <?php endif; ?>
                            <strong>Progress Tracker:</strong> Requires completion tracking logic<br>
                            <?php if (!empty($upcoming_assessments)): ?>
                                <?php foreach ($upcoming_assessments as $assessment): ?>
                                    <strong>Upcoming Deadlines:</strong> <?php echo htmlspecialchars($assessment['title']) . ' (Due ' . date('F d, Y', strtotime($assessment['due_date'])) . ')'; ?><br>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <strong>Upcoming Deadlines:</strong> No upcoming deadlines.<br>
                            <?php endif; ?>
                        </p>
                    </div>

                    <div class="dashboard-row">
                        <h3>Academic Performance</h3>
                        <p>
                            <?php if (!empty($latest_grades)): ?>
                                <?php foreach ($latest_grades as $grade): ?>
                                    <strong>Grades Overview:</strong> <?php echo htmlspecialchars($grade['course_title']) . ' - ' . htmlspecialchars($grade['letter_grade']) . ($grade['comments'] ? ' (' . htmlspecialchars($grade['comments']) . ')' : ''); ?><br>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <strong>Grades Overview:</strong> No grades available.<br>
                            <?php endif; ?>
                            <strong>Attendance Record:</strong> <?php echo $attendance_percentage; ?>% attendance this week<br>
                            <strong>Overall GPA:</strong> [Placeholder - Requires GPA calculation logic]<br>
                        </p>
                    </div>

                    <div class="dashboard-row">
                        <h3>Notifications</h3>
                        <p>
                            <?php if ($latest_announcement): ?>
                                <strong>Announcements:</strong> <?php echo htmlspecialchars($latest_announcement['title']) . ' - ' . htmlspecialchars($latest_announcement['content']) . ' (Posted ' . date('g:i A T, F d, Y', strtotime($latest_announcement['created_at'])) . ')'; ?><br>
                            <?php else: ?>
                                <strong>Announcements:</strong> No recent announcements.<br>
                            <?php endif; ?>
                            <strong>Messages:</strong> <?php echo $unread_messages; ?> unread messages<br>
                        </p>
                    </div>

                    <div class="dashboard-row">
                        <h3>Actions</h3>
                        <p>
                            <a href="academics.php" class="bg-ucc-blue p-3 rounded text-white text-center block w-full mb-2">Course Access</a>
                            <a href="submissions.php" class="bg-ucc-blue p-3 rounded text-white text-center block w-full mb-2">Submission Upload</a>
                            <a href="profile.php" class="bg-ucc-blue p-3 rounded text-white text-center block w-full">Profile Edit</a>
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


