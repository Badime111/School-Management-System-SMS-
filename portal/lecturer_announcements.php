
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

// Fallback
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

// Handle announcement post
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post'])) {
    $course_code = $_POST['course_code'];
    $title = $_POST['title'];
    $content = $_POST['content'];
    $created_by = $lecturer_id;

    $stmt = $conn->prepare("INSERT INTO announcements (course_code, title, content, created_by) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $course_code, $title, $content, $created_by);
    $stmt->execute();
    $stmt->close();

    $message = "Announcement posted successfully.";
}

// Fetch recent announcements
$announcements_stmt = $conn->prepare("SELECT title, content, created_at 
                                     FROM announcements 
                                     WHERE course_code IN (SELECT course_code FROM courses WHERE lecturer_id = ?) 
                                     ORDER BY created_at DESC LIMIT 5");
$announcements_stmt->bind_param("s", $lecturer_id);
$announcements_stmt->execute();
$announcements_result = $announcements_stmt->get_result();
$recent_announcements = $announcements_result->fetch_all(MYSQLI_ASSOC);
$announcements_stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Lecturer Portal - Post Announcements</title>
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
        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1a202c;
            margin-bottom: 1rem;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 0.5rem;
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
            .hamburger {
                display: block;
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
                    <a href="lecturer_dashboard.php" class="sidebar-item">
                        <i class="fas fa-home"></i>
                        <span class="sidebar-item-text">Home</span>
                    </a>
                    <div class="text-xs font-semibold uppercase text-gray-400 mb-4 mt-8">Academic Management</div>
                    <a href="lecturer_courses.php" class="sidebar-item">
                        <i class="fas fa-book"></i>
                        <span class="sidebar-item-text">Manage Courses</span>
                    </a>
                    <a href="lecturer_grading.php" class="sidebar-item">
                        <i class="fas fa-graduation-cap"></i>
                        <span class="sidebar-item-text">Grade Assessments</span>
                    </a>
                    <a href="lecturer_students.php" class="sidebar-item">
                        <i class="fas fa-users"></i>
                        <span class="sidebar-item-text">Student List</span>
                    </a>
                    <a href="lecturer_resources.php" class="sidebar-item">
                        <i class="fas fa-file-upload"></i>
                        <span class="sidebar-item-text">Upload Resources</span>
                    </a>
                    <a href="lecturer_announcements.php" class="sidebar-item active">
                        <i class="fas fa-bullhorn"></i>
                        <span class="sidebar-item-text">Post Announcements</span>
                    </a>
                    <a href="lecturer_profile.php" class="sidebar-item">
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
                    <h2 class="text-2xl font-semibold text-gray-800 mb-6">Post Announcements</h2>
                    <form method="POST" class="space-y-4">
                        <select name="course_code" required class="border p-2 rounded w-full">
                            <?php foreach ($assigned_courses as $course): ?>
                                <option value="<?php echo htmlspecialchars($course['course_code']); ?>"><?php echo htmlspecialchars($course['course_title']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="title" placeholder="Announcement Title" required class="border p-2 rounded w-full">
                        <textarea name="content" placeholder="Content" required class="border p-2 rounded w-full h-32"></textarea>
                        <button type="submit" name="post" class="bg-ucc-blue p-2 rounded text-white">Post Announcement</button>
                    </form>
                    <?php if ($message): ?>
                        <p class="mt-4 text-green-600"><?php echo $message; ?></p>
                    <?php endif; ?>
                    <div class="section-title mt-8">Recent Announcements</div>
                    <?php if (!empty($recent_announcements)): ?>
                        <ul class="space-y-4">
                            <?php foreach ($recent_announcements as $ann): ?>
                                <li class="p-4 bg-gray-100 rounded-lg">
                                    <strong>Title:</strong> <?php echo htmlspecialchars($ann['title']); ?><br>
                                    <strong>Content:</strong> <?php echo htmlspecialchars($ann['content']); ?><br>
                                    <strong>Posted:</strong> <?php echo date('F d, Y H:i', strtotime($ann['created_at'])); ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-gray-600">No recent announcements.</p>
                    <?php endif; ?>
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




