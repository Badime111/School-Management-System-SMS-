<?php
ob_start();
session_start();

// Debugging: Log session status
error_log("Dashboard accessed. Session admin_id: " . (isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : 'Not set'));

if (!isset($_SESSION['admin_id'])) {
    error_log("No session found, redirecting to admin_login.php");
    header('Location: admin_login.php');
    exit();
}

include('connect.php');

// Handle logout
if (isset($_GET['logout']) && $_GET['logout'] === 'true') {
    session_unset();
    session_destroy();
    error_log("Logout successful for admin_id: " . $_SESSION['admin_id']);
    header('Location: admin_login.php');
    exit();
}

// Fetch total users
$total_students_stmt = $conn->prepare("SELECT COUNT(*) AS count FROM students WHERE is_active = 1");
$total_students_stmt->execute();
$total_students = $total_students_stmt->get_result()->fetch_assoc()['count'] ?? 0;
$total_students_stmt->close();

$total_lecturers_stmt = $conn->prepare("SELECT COUNT(*) AS count FROM lecturers WHERE is_active = 1");
$total_lecturers_stmt->execute();
$total_teachers = $total_lecturers_stmt->get_result()->fetch_assoc()['count'] ?? 0;
$total_lecturers_stmt->close();

$total_admins_stmt = $conn->prepare("SELECT COUNT(*) AS count FROM admins WHERE is_active = 1");
$total_admins_stmt->execute();
$total_admins = $total_admins_stmt->get_result()->fetch_assoc()['count'] ?? 0;
$total_admins_stmt->close();

$total_parents_stmt = $conn->prepare("SELECT COUNT(*) AS count FROM parents WHERE is_active = 1");
$total_parents_stmt->execute();
$total_parents = $total_parents_stmt->get_result()->fetch_assoc()['count'] ?? 0;
$total_parents_stmt->close();

// Fetch active users today
$today = date('Y-m-d');
$active_users_stmt = $conn->prepare("
    SELECT COUNT(DISTINCT user_id) AS count
    FROM (
        SELECT student_id AS user_id, last_login FROM students WHERE DATE(last_login) = ?
        UNION
        SELECT lecturer_id AS user_id, last_login FROM lecturers WHERE DATE(last_login) = ?
        UNION
        SELECT admin_id AS user_id, last_login FROM admins WHERE DATE(last_login) = ?
        UNION
        SELECT parent_id AS user_id, last_login FROM parents WHERE DATE(last_login) = ?
    ) AS users
");
$active_users_stmt->bind_param("ssss", $today, $today, $today, $today);
$active_users_stmt->execute();
$active_users_today = $active_users_stmt->get_result()->fetch_assoc()['count'] ?? 0;
$active_users_stmt->close();

// System uptime (placeholder)
$system_uptime = '99.8%';
$current_time = date('h:i A T, F j, Y');

// Fetch user list
$users_stmt = $conn->prepare("
    SELECT 'Student' AS role, student_id AS id, full_name, institutional_email AS email, last_login, is_active
    FROM students
    UNION
    SELECT 'Teacher' AS role, lecturer_id AS id, full_name, email, last_login, is_active
    FROM lecturers
    UNION
    SELECT 'Admin' AS role, admin_id AS id, full_name, email, last_login, is_active
    FROM admins
    UNION
    SELECT 'Parent' AS role, parent_id AS id, full_name, email, last_login, is_active
    FROM parents
    ORDER BY last_login DESC
    LIMIT 5
");
$users_stmt->execute();
$users_result = $users_stmt->get_result();
$users = $users_result->fetch_all(MYSQLI_ASSOC);
$users_stmt->close();

// Fetch recent registrations
$recent_registrations_stmt = $conn->prepare("
    SELECT full_name, created_at
    FROM students
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    ORDER BY created_at DESC
    LIMIT 5
");
$recent_registrations_stmt->execute();
$recent_registrations_result = $recent_registrations_stmt->get_result();
$recent_registrations = [];
while ($row = $recent_registrations_result->fetch_assoc()) {
    $recent_registrations[] = $row['full_name'] . ' registered at ' . date('h:i A T, F j, Y', strtotime($row['created_at']));
}
$recent_registrations = empty($recent_registrations) ? ['No recent registrations'] : $recent_registrations;
$recent_registrations_stmt->close();

// Fetch pending actions
$pending_actions_stmt = $conn->prepare("
    SELECT COUNT(*) AS count
    FROM (
        SELECT student_id AS user_id FROM students WHERE is_active = 0
        UNION
        SELECT lecturer_id AS user_id FROM lecturers WHERE is_active = 0
        UNION
        SELECT admin_id AS user_id FROM admins WHERE is_active = 0
        UNION
        SELECT parent_id AS user_id FROM parents WHERE is_active = 0
    ) AS users
");
$pending_actions_stmt->execute();
$pending_actions = $pending_actions_stmt->get_result()->fetch_assoc()['count'] ?? 0;
$pending_actions_stmt->close();

// Fetch total courses
$total_courses_stmt = $conn->prepare("SELECT COUNT(*) AS count FROM courses");
$total_courses_stmt->execute();
$total_courses = $total_courses_stmt->get_result()->fetch_assoc()['count'] ?? 0;
$total_courses_stmt->close();

// Fetch course completion rate
$completion_rate_stmt = $conn->prepare("
    SELECT (SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) / COUNT(*)) * 100 AS rate
    FROM enrollments
");
$completion_rate_stmt->execute();
$completion_rate_result = $completion_rate_stmt->get_result()->fetch_assoc();
$completion_rate = $completion_rate_result['rate'] ? number_format($completion_rate_result['rate'], 1) . '%' : '0%';
$completion_rate_stmt->close();

// Fetch enrollment trends
$enrollment_trends_labels = [];
$enrollment_trends_data = [];
$days = 30;
for ($i = $days - 1; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $enrollment_trends_labels[] = "Day " . ($days - $i);
    $stmt = $conn->prepare("SELECT COUNT(*) AS count FROM enrollments WHERE DATE(enrollment_date) = ?");
    $stmt->bind_param("s", $date);
    $stmt->execute();
    $enrollment_trends_data[] = $stmt->get_result()->fetch_assoc()['count'] ?? 0;
    $stmt->close();
}
$enrollment_trends_labels = json_encode($enrollment_trends_labels);
$enrollment_trends_data = json_encode($enrollment_trends_data);

// Fetch average grades
$average_grades_stmt = $conn->prepare("SELECT AVG(grade) AS avg_grade FROM grades");
$average_grades_stmt->execute();
$average_grades_result = $average_grades_stmt->get_result()->fetch_assoc();
$average_grades = $average_grades_result['avg_grade'] ? number_format($average_grades_result['avg_grade'], 1) . '%' : '0%';
$average_grades_stmt->close();

// Fetch attendance summary
$attendance_summary_stmt = $conn->prepare("
    SELECT (SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) / COUNT(*)) * 100 AS rate
    FROM attendance
    WHERE date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
");
$attendance_summary_stmt->execute();
$attendance_summary_result = $attendance_summary_stmt->get_result()->fetch_assoc();
$attendance_summary = $attendance_summary_result['rate'] ? number_format($attendance_summary_result['rate'], 1) . '% attendance this week' : '0% attendance this week';
$attendance_summary_stmt->close();

// Fetch assessment activity
$assessment_activity_stmt = $conn->prepare("SELECT COUNT(*) AS count FROM submissions WHERE DATE(submission_date) = ?");
$assessment_activity_stmt->bind_param("s", $today);
$assessment_activity_stmt->execute();
$assessment_activity = $assessment_activity_stmt->get_result()->fetch_assoc()['count'] ?? 0;
$assessment_activity_stmt->close();

// Fetch system alerts
$system_alerts_stmt = $conn->prepare("SELECT details FROM logs WHERE details LIKE '%Deleted%' OR details LIKE '%failed%' ORDER BY timestamp DESC LIMIT 5");
$system_alerts_stmt->execute();
$system_alerts_result = $system_alerts_stmt->get_result();
$system_alerts = $system_alerts_result->fetch_all(MYSQLI_ASSOC);
$system_alerts = array_column($system_alerts, 'details');
if (empty($system_alerts)) {
    $system_alerts = ['No recent system alerts'];
}
$system_alerts_stmt->close();

// Fetch user reports
$user_reports_stmt = $conn->prepare("SELECT COUNT(*) AS count FROM students WHERE last_login < DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
$user_reports_stmt->execute();
$user_reports = $user_reports_stmt->get_result()->fetch_assoc()['count'] ?? 0;
$user_reports_stmt->close();

// Fetch settings
$settings_stmt = $conn->prepare("SELECT setting_name, setting_value FROM settings WHERE setting_name IN ('academic_year', 'max_credits')");
$settings_stmt->execute();
$settings_result = $settings_stmt->get_result();
$settings = [];
while ($row = $settings_result->fetch_assoc()) {
    $settings[$row['setting_name']] = $row['setting_value'];
}
$site_name = $settings['academic_year'] ?? 'School Learning Management System';
$backup_interval = 'daily';
$theme = 'default';
$settings_stmt->close();

$conn->close();
ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <style>
        body, html {
            font-family: 'Inter', Arial, Helvetica, sans-serif;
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
            z-index: 1000;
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
            font-size: 0.95rem;
        }
        .portal-content {
            flex-grow: 1;
            padding: 1.5rem;
            background-color: #f7fafc;
            border-radius: 1rem;
            margin: 1rem;
            overflow-y: auto;
        }
        .card {
            background-color: white;
            padding: 1.25rem;
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 1rem;
        }
        .chart-container {
            max-width: 800px;
            margin: 0 auto;
        }
        #enrollmentChart {
            max-height: 150px;
        }
        .bg-ucc-blue {
            background-color: #0a2351;
            color: white;
        }
        .bg-ucc-blue:hover {
            background-color: #1a3a6b;
        }
        .nice-table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 0.75rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        .nice-table th {
            background: #0a2351;
            color: #fff;
            padding: 0.75rem;
            font-size: 0.9rem;
        }
        .nice-table td {
            padding: 0.75rem;
            border-bottom: 1px solid #e2e8f0;
            font-size: 0.85rem;
        }
        .hamburger {
            display: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #0a2351;
        }
        .close-sidebar {
            display: none;
            font-size: 1.25rem;
            cursor: pointer;
            color: #e2e8f0;
            align-self: flex-end;
            margin-bottom: 1rem;
        }
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
        }
        .avatar-box {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .user-avatar {
            width: 36px;
            height: 36px;
            font-size: 1rem;
            background-color: #0a2351;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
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
                max-width: 260px;
                transform: translateX(-100%);
            }
            .sidebar.active {
                transform: translateX(0);
            }
            .close-sidebar {
                display: block;
            }
            .hamburger {
                display: block;
            }
            .portal-content {
                margin: 0.5rem;
                padding: 1rem;
            }
            .card {
                padding: 1rem;
                margin-bottom: 0.75rem;
            }
            .chart-container {
                max-width: 100%;
            }
            #enrollmentChart {
                max-height: 120px;
            }
            .nice-table {
                display: block;
                overflow-x: auto;
                white-space: nowrap;
            }
            .nice-table th, .nice-table td {
                font-size: 0.8rem;
                padding: 0.5rem;
            }
            .header-content {
                padding: 0.5rem;
            }
            .header-content h1 {
                font-size: 1.25rem;
            }
            .avatar-box {
                gap: 0.5rem;
            }
            .user-avatar {
                width: 32px;
                height: 32px;
                font-size: 0.875rem;
            }
            .grid-cols-1, .grid-cols-2, .grid-cols-3 {
                grid-template-columns: 1fr !important;
            }
            .card h3 {
                font-size: 1rem;
            }
            .sidebar-item-text {
                font-size: 0.9rem;
            }
        }
        @media (max-width: 480px) {
            .card {
                padding: 0.75rem;
            }
            .portal-content {
                padding: 0.75rem;
                margin: 0.25rem;
            }
            .header-content h1 {
                font-size: 1.1rem;
            }
            .hamburger {
                font-size: 1.25rem;
            }
            .close-sidebar {
                font-size: 1.1rem;
            }
            .nice-table th, .nice-table td {
                font-size: 0.75rem;
                padding: 0.4rem;
            }
            .chart-container {
                max-width: 100%;
            }
            #enrollmentChart {
                max-height: 100px;
            }
        }
        @media (min-width: 769px) {
            .chart-container {
                max-width: 600px;
            }
            #enrollmentChart {
                max-height: 150px;
            }
        }
    </style>
</head>
<body class="bg-gray-100 h-full">
    <div id="portal-container" class="portal-container">
        <header class="bg-white p-3 shadow-md flex items-center justify-between">
            <div class="header-content">
                <div class="flex items-center">
                    <i class="fas fa-bars hamburger" id="hamburger"></i>
                    <img src="download.jpeg" alt="UCC Logo" class="h-8 w-8 ml-2">
                    <h1 class="text-lg font-bold ml-3">Admin Dashboard</h1>
                </div>
                <div class="avatar-box">
                    <span class="text-gray-600 text-sm"><?php echo htmlspecialchars($_SESSION['admin_id']); ?></span>
                    <div class="user-avatar">AD</div>
                </div>
            </div>
        </header>
        <main class="portal-main">
            <nav class="sidebar" id="sidebar">
                <i class="fas fa-times close-sidebar" id="close-sidebar"></i>
                <div class="flex-grow">
                    <div class="text-xs font-semibold uppercase text-gray-400 mb-4">Dashboard</div>
                    <a href="admin_dashboard.php" class="sidebar-item active">
                        <i class="fas fa-home"></i>
                        <span class="sidebar-item-text">Home</span>
                    </a>
                    <div class="text-xs font-semibold uppercase text-gray-400 mb-4 mt-6">Management</div>
                    <a href="users.php" class="sidebar-item">
                        <i class="fas fa-users"></i>
                        <span class="sidebar-item-text">Users</span>
                    </a>
                    <a href="courses.php" class="sidebar-item">
                        <i class="fas fa-book"></i>
                        <span class="sidebar-item-text">Courses</span>
                    </a>
                    <a href="settings.php" class="sidebar-item">
                        <i class="fas fa-cog"></i>
                        <span class="sidebar-item-text">Settings</span>
                    </a>
                    <a href="logs.php" class="sidebar-item">
                        <i class="fas fa-file-alt"></i>
                        <span class="sidebar-item-text">Logs</span>
                    </a>
                </div>
                <a href="admin_dashboard.php?logout=true" id="logout-button" class="sidebar-item">
                    <i class="fas fa-sign-out-alt"></i>
                    <span class="sidebar-item-text">Logout</span>
                </a>
            </nav>
            <div class="portal-content">
                <!-- System Overview -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-4">
                    <div class="card">
                        <h3 class="text-lg font-semibold mb-2">Total Users</h3>
                        <p class="text-sm"><?php echo $total_students; ?> Students, <?php echo $total_teachers; ?> Lecturers, <?php echo $total_admins; ?> Admins, <?php echo $total_parents; ?> Parents</p>
                    </div>
                    <div class="card">
                        <h3 class="text-lg font-semibold mb-2">Active Users Today</h3>
                        <p class="text-sm"><?php echo $active_users_today; ?> active users as of <?php echo $current_time; ?></p>
                    </div>
                    <div class="card">
                        <h3 class="text-lg font-semibold mb-2">System Uptime</h3>
                        <p class="text-sm"><?php echo $system_uptime; ?> uptime this week</p>
                    </div>
                </div>

                <!-- User Management -->
                <div class="card mb-4">
                    <h3 class="text-lg font-semibold mb-2">User List</h3>
                    <div class="overflow-x-auto">
                        <table class="nice-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Role</th>
                                    <th>Full Name</th>
                                    <th>Email</th>
                                    <th>Last Login</th>
                                    <th>Active</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['id']); ?></td>
                                        <td><?php echo htmlspecialchars($user['role']); ?></td>
                                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><?php echo $user['last_login'] ? date('Y-m-d h:i A', strtotime($user['last_login'])) : 'Never'; ?></td>
                                        <td><?php echo $user['is_active'] ? 'Yes' : 'No'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div class="card">
                        <h3 class="text-lg font-semibold mb-2">Recent Registrations</h3>
                        <ul class="text-sm">
                            <?php foreach ($recent_registrations as $reg): ?>
                                <li><?php echo htmlspecialchars($reg); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="card">
                        <h3 class="text-lg font-semibold mb-2">Pending Actions</h3>
                        <p class="text-sm"><?php echo $pending_actions; ?> pending user approvals</p>
                    </div>
                </div>

                <!-- Course and Enrollment Statistics -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-4">
                    <div class="card">
                        <h3 class="text-lg font-semibold mb-2">Total Courses</h3>
                        <p class="text-sm"><?php echo $total_courses; ?> courses</p>
                    </div>
                    <div class="card">
                        <h3 class="text-lg font-semibold mb-2">Course Completion Rate</h3>
                        <p class="text-sm"><?php echo $completion_rate; ?></p>
                    </div>
                </div>
                <div class="card mb-4">
                    <h3 class="text-lg font-semibold mb-2">Enrollment Trends (Last 30 Days)</h3>
                    <div class="chart-container">
                        <canvas id="enrollmentChart"></canvas>
                    </div>
                </div>

                <!-- Performance Metrics -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    <div class="card">
                        <h3 class="text-lg font-semibold mb-2">Average Grades</h3>
                        <p class="text-sm"><?php echo $average_grades; ?></p>
                    </div>
                    <div class="card">
                        <h3 class="text-lg font-semibold mb-2">Attendance Summary</h3>
                        <p class="text-sm"><?php echo $attendance_summary; ?></p>
                    </div>
                    <div class="card">
                        <h3 class="text-lg font-semibold mb-2">Assessment Activity</h3>
                        <p class="text-sm"><?php echo $assessment_activity; ?> submissions today</p>
                    </div>
                </div>

                <!-- Notifications and Alerts -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div class="card">
                        <h3 class="text-lg font-semibold mb-2">System Alerts</h3>
                        <ul class="text-sm">
                            <?php foreach ($system_alerts as $alert): ?>
                                <li><?php echo htmlspecialchars($alert); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="card">
                        <h3 class="text-lg font-semibold mb-2">User Reports</h3>
                        <p class="text-sm"><?php echo $user_reports; ?> students inactive for 30 days</p>
                    </div>
                </div>

                <!-- Controls -->
                <div class="card mb-4">
                    <h3 class="text-lg font-semibold mb-2">Settings Panel</h3>
                    <form class="space-y-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Site Name</label>
                            <input type="text" value="<?php echo htmlspecialchars($site_name); ?>" class="mt-1 w-full p-2 border border-gray-300 rounded">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Backup Interval</label>
                            <select class="mt-1 w-full p-2 border border-gray-300 rounded">
                                <option <?php echo $backup_interval == 'daily' ? 'selected' : ''; ?>>daily</option>
                                <option <?php echo $backup_interval == 'weekly' ? 'selected' : ''; ?>>weekly</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Theme</label>
                            <select class="mt-1 w-full p-2 border border-gray-300 rounded">
                                <option <?php echo $theme == 'default' ? 'selected' : ''; ?>>default</option>
                                <option>dark</option>
                            </select>
                        </div>
                        <button type="submit" class="bg-ucc-blue p-2 rounded w-full text-sm">Save Settings</button>
                    </form>
                </div>
                <div class="card">
                    <h3 class="text-lg font-semibold mb-2">Actions</h3>
                    <div class="flex flex-wrap gap-2">
                        <button class="bg-ucc-blue p-2 rounded text-sm flex-1">Add User</button>
                        <button class="bg-ucc-blue p-2 rounded text-sm flex-1">Export Data (CSV)</button>
                        <button class="bg-ucc-blue p-2 rounded text-sm flex-1">Export Data (PDF)</button>
                        <button class="bg-ucc-blue p-2 rounded text-sm flex-1">Reset Passwords</button>
                        <button class="bg-ucc-blue p-2 rounded text-sm flex-1 mt-2">Export Logs</button>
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

            document.addEventListener('click', (e) => {
                if (window.innerWidth <= 768 && !sidebar.contains(e.target) && !hamburger.contains(e.target)) {
                    sidebar.classList.remove('active');
                }
            });

            // Enrollment Trends Chart
            const ctx = document.getElementById('enrollmentChart').getContext('2d');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: <?php echo $enrollment_trends_labels; ?>,
                    datasets: [{
                        label: 'Enrollments',
                        data: <?php echo $enrollment_trends_data; ?>,
                        backgroundColor: '#0a2351',
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { font: { size: window.innerWidth <= 768 ? 8 : 10 } }
                        },
                        x: {
                            ticks: { font: { size: window.innerWidth <= 768 ? 6 : 8 } }
                        }
                    },
                    plugins: {
                        legend: {
                            labels: { font: { size: window.innerWidth <= 768 ? 8 : 10 } }
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>


