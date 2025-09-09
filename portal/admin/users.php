<?php
ob_start();
session_start();

// Debugging: Log session status
error_log("Users page accessed. Session admin_id: " . (isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : 'Not set'));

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

$conn->close();
ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Manage Users</title>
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
        .bg-ucc-blue {
            background-color: #0a2351;
            color: white;
        }
        .bg-ucc-blue:hover {
            background-color: #1a3a6b;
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
            .grid-cols-2 {
                grid-template-columns: 1fr !important;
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
                    <h1 class="text-lg font-bold ml-3">Manage Users</h1>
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
                    <a href="admin_dashboard.php" class="sidebar-item">
                        <i class="fas fa-home"></i>
                        <span class="sidebar-item-text">Home</span>
                    </a>
                    <div class="text-xs font-semibold uppercase text-gray-400 mb-4 mt-6">Management</div>
                    <a href="users.php" class="sidebar-item active">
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
                <a href="users.php?logout=true" id="logout-button" class="sidebar-item">
                    <i class="fas fa-sign-out-alt"></i>
                    <span class="sidebar-item-text">Logout</span>
                </a>
            </nav>
            <div class="portal-content">
                <div class="card">
                    <h3 class="text-lg font-semibold mb-4">Add New Users</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <a href="add_admin.php" class="bg-ucc-blue p-3 rounded text-center text-sm font-semibold hover:bg-[#1a3a6b] transition">Add Admin</a>
                        <a href="add_student.php" class="bg-ucc-blue p-3 rounded text-center text-sm font-semibold hover:bg-[#1a3a6b] transition">Add Student</a>
                        <a href="add_lecturer.php" class="bg-ucc-blue p-3 rounded text-center text-sm font-semibold hover:bg-[#1a3a6b] transition">Add Lecturer</a>
                        <a href="add_parent.php" class="bg-ucc-blue p-3 rounded text-center text-sm font-semibold hover:bg-[#1a3a6b] transition">Add Parent</a>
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
        });
    </script>
</body>
</html>

