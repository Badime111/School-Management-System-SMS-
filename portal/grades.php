<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header('Location: login.php');
    exit();
}
include('connect.php');

// Fetch student full name
$student_id = $_SESSION['student_id'];
$stmt = $conn->prepare("SELECT full_name FROM students WHERE student_id = ?");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$stmt->bind_result($full_name);
$stmt->fetch();
$stmt->close();

if (empty($full_name)) {
    $full_name = "Student";
}
$avatar_text = strtoupper(substr($full_name, 0, 2));

// Grade points mapping
$grade_points = [
    'A' => 4.0,
    'A-' => 3.7,
    'B+' => 3.3,
    'B' => 2.7,
    'B-' => 2.3,
    'C+' => 2.0,
    'C' => 1.7,
    'C-' => 1.3,
    'D+' => 1.0,
    'D' => 0.7,
    'F' => 0.0
];

// Semester 1 grades and credits
$sem1_courses = [
    ['course_code' => 'INF101', 'course_title' => 'Intro to Computing', 'grade' => 'A', 'credit_hours' => 3],
    ['course_code' => 'INF200', 'course_title' => 'Data Structures', 'grade' => 'B+', 'credit_hours' => 3],
    ['course_code' => 'INF205', 'course_title' => 'Discrete Mathematics', 'grade' => 'A-', 'credit_hours' => 3]
];

// Semester 2 grades and credits
$sem2_courses = [
    ['course_code' => 'INF201', 'course_title' => 'Unix Programming', 'grade' => 'A', 'credit_hours' => 3],
    ['course_code' => 'INF101', 'course_title' => 'Web Development', 'grade' => 'B', 'credit_hours' => 3],
    ['course_code' => 'INF301', 'course_title' => 'Networking', 'grade' => 'A-', 'credit_hours' => 3]
];

// Calculate GPA for Semester 1
$sem1_total_points = 0;
$sem1_total_credits = 0;
foreach ($sem1_courses as $course) {
    $sem1_total_points += $grade_points[$course['grade']] * $course['credit_hours'];
    $sem1_total_credits += $course['credit_hours'];
}
$sem1_gpa = $sem1_total_credits > 0 ? number_format($sem1_total_points / $sem1_total_credits, 2) : 0.0;

// Calculate GPA for Semester 2
$sem2_total_points = 0;
$sem2_total_credits = 0;
foreach ($sem2_courses as $course) {
    $sem2_total_points += $grade_points[$course['grade']] * $course['credit_hours'];
    $sem2_total_credits += $course['credit_hours'];
}
$sem2_gpa = $sem2_total_credits > 0 ? number_format($sem2_total_points / $sem2_total_credits, 2) : 0.0;

// Calculate CGPA
$total_points = $sem1_total_points + $sem2_total_points;
$total_credits = $sem1_total_credits + $sem2_total_credits;
$cgpa = $total_credits > 0 ? number_format($total_points / $total_credits, 2) : 0.0;
?>

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Student Portal - Grades</title>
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
        input[type="text"], input[type="password"], select, button {
            border-radius: 0.5rem;
            border: 1px solid #e2e8f0;
            padding: 0.75rem;
            width: 100%;
        }
        button.bg-ucc-blue {
            background-color: #0a2351;
            color: white;
            font-weight: 600;
            transition: background-color 0.2s ease-in-out;
        }
        button.bg-ucc-blue:hover {
            background-color: #1a3a6b;
        }
        .nice-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
            background: #fff;
            border-radius: 0.75rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        .nice-table th {
            background: #0a2351;
            color: #fff;
            font-weight: 600;
            padding: 1rem;
            border-bottom: 2px solid #e2e8f0;
            text-transform: uppercase;
            font-size: 0.75rem;
        }
        .nice-table td {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
            font-size: 1.05rem;
        }
        .nice-table tr:last-child td {
            border-bottom: none;
        }
        .nice-table tbody tr:hover {
            background: #f3f4f6;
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
            .nice-table th, .nice-table td {
                padding: 0.5rem;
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
            .nice-table th, .nice-table td {
                padding: 0.3rem;
                font-size: 0.75rem;
            }
            .card h2 {
                font-size: 1.25rem;
            }
            .card h3 {
                font-size: 1.125rem;
            }
        }
        @media print {
            .sidebar, .header-content {
                display: none !important;
            }
            .portal-content {
                margin: 0;
                padding: 0;
            }
            .nice-table {
                box-shadow: none;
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
                <div class="user-avatar"><?php echo $avatar_text; ?></div>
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
                <div id="grades" class="tab-content active">
                    <div class="card">
                        <h2 class="text-2xl font-semibold text-gray-800 mb-6">My Grades</h2>
                        <h3 class="text-xl font-semibold text-gray-700 mb-4">First Semester</h3>
                        <div class="overflow-x-auto mb-8">
                            <table class="nice-table">
                                <thead>
                                    <tr>
                                        <th>Course Code</th>
                                        <th>Course Title</th>
                                        <th>Credit Hours</th>
                                        <th>Grade</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($sem1_courses as $course): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($course['course_code']); ?></td>
                                            <td><?php echo htmlspecialchars($course['course_title']); ?></td>
                                            <td><?php echo htmlspecialchars($course['credit_hours']); ?></td>
                                            <td><?php echo htmlspecialchars($course['grade']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <div class="text-right mt-4 font-semibold text-lg">
                                GPA: <?php echo $sem1_gpa; ?>
                            </div>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-700 mb-4">Second Semester</h3>
                        <div class="overflow-x-auto">
                            <table class="nice-table">
                                <thead>
                                    <tr>
                                        <th>Course Code</th>
                                        <th>Course Title</th>
                                        <th>Credit Hours</th>
                                        <th>Grade</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($sem2_courses as $course): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($course['course_code']); ?></td>
                                            <td><?php echo htmlspecialchars($course['course_title']); ?></td>
                                            <td><?php echo htmlspecialchars($course['credit_hours']); ?></td>
                                            <td><?php echo htmlspecialchars($course['grade']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <div class="text-right mt-4 font-semibold text-lg">
                                GPA: <?php echo $sem2_gpa; ?>
                            </div>
                        </div>
                        <div class="text-right mt-4 font-semibold text-xl">
                            CGPA: <?php echo $cgpa; ?>
                        </div>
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


