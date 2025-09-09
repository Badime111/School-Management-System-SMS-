<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header('Location: login.php');
    exit();
}
include('connect.php');

// Fetch student profile data
$student_id = $_SESSION['student_id'];
$stmt = $conn->prepare("SELECT full_name, title, programme, major, gender, date_of_birth, level, hall, institutional_email FROM students WHERE student_id = ?");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$stmt->bind_result($full_name, $title, $programme, $major, $gender, $date_of_birth, $level, $hall, $institutional_email);
$stmt->fetch();
$stmt->close();

// Default values if no data found
$full_name = !empty($full_name) ? $full_name : "DOMINIC NJANGNABE";
$title = !empty($title) ? $title : "MR.";
$programme = !empty($programme) ? $programme : "BACHELOR OF SCIENCE (INFORMATION TECHNOLOGY)";
$major = !empty($major) ? $major : "INFORMATION TECHNOLOGY";
$gender = !empty($gender) ? $gender : "M";
$date_of_birth = !empty($date_of_birth) ? $date_of_birth : "04 April, 2004";
$level = !empty($level) ? $level : "300";
$hall = !empty($hall) ? $hall : "ATLANTIC HALL";
$institutional_email = !empty($institutional_email) ? $institutional_email : "dominic.njangnabe@stu.ucc.edu.gh";
?>

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Student Portal - Profile</title>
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
            padding: 1rem;
            border-radius: 1rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        .profile-header {
            background-color: #0a2351;
            color: white;
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 0.5rem 0.5rem 0 0;
            margin: -1rem -1rem 1rem -1rem;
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
        .nice-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2rem;
            background: #fff;
            border-radius: 0.75rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        .nice-table th {
            background: white;
            color: black;
            font-weight: 600;
            padding: 1rem;
            border-bottom: 2px solid #e2e8f0;
            text-align: left;
            width: 30%;
        }
        .nice-table td {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
            font-size: 1.05rem;
            width: 70%;
        }
        .nice-table tr:last-child td {
            border-bottom: none;
        }
        .nice-table tbody tr:hover {
            background: #f3f4f6;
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
                <div class="user-avatar"><?php echo strtoupper(substr($full_name, 0, 2)); ?></div>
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
                    <div class="profile-header">
                        <h2 class="text-2xl font-semibold">YOUR PERSONAL DETAILS</h2>
                    </div>
                    <table class="nice-table">
                        <tr>
                            <th>TITLE :</th>
                            <td><?php echo htmlspecialchars($title); ?></td>
                        </tr>
                        <tr>
                            <th>NAME :</th>
                            <td><?php echo htmlspecialchars($full_name); ?></td>
                        </tr>
                        <tr>
                            <th>PROGRAMME :</th>
                            <td><?php echo htmlspecialchars($programme); ?></td>
                        </tr>
                        <tr>
                            <th>CURRENT MAJOR (Combination) :</th>
                            <td><?php echo htmlspecialchars($major); ?></td>
                        </tr>
                        <tr>
                            <th>GENDER :</th>
                            <td><?php echo htmlspecialchars($gender); ?></td>
                        </tr>
                        <tr>
                            <th>DATE OF BIRTH :</th>
                            <td><?php echo htmlspecialchars($date_of_birth); ?></td>
                        </tr>
                        <tr>
                            <th>LEVEL :</th>
                            <td><?php echo htmlspecialchars($level); ?></td>
                        </tr>
                        <tr>
                            <th>HALL :</th>
                            <td><?php echo htmlspecialchars($hall); ?></td>
                        </tr>
                        <tr>
                            <th>INSTITUTIONAL EMAIL :</th>
                            <td><?php echo htmlspecialchars($institutional_email); ?></td>
                        </tr>
                    </table>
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

