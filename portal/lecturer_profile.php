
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

// Handle profile update
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $new_full_name = $_POST['full_name'];
    $new_title = $_POST['title'];
    $new_gender = $_POST['gender'];
    $new_phone = $_POST['phone_number'];
    $new_address = $_POST['address'];

    $update_stmt = $conn->prepare("UPDATE lecturers SET full_name = ?, title = ?, gender = ?, phone_number = ?, address = ? WHERE lecturer_id = ?");
    $update_stmt->bind_param("ssssss", $new_full_name, $new_title, $new_gender, $new_phone, $new_address, $lecturer_id);
    $update_stmt->execute();
    $update_stmt->close();

    $message = "Profile updated successfully.";
    // Re-fetch details
    $stmt = $conn->prepare("SELECT full_name, lecturer_id, email, title, gender, phone_number, address FROM lecturers WHERE lecturer_id = ?");
    $stmt->bind_param("s", $lecturer_id);
    $stmt->execute();
    $stmt->bind_result($full_name, $lecturer_id_db, $email, $title, $gender, $phone_number, $address);
    $stmt->fetch();
    $stmt->close();
    $avatar_text = strtoupper(substr($full_name, 0, 2));
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Lecturer Portal - Profile</title>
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
                    <a href="lecturer_announcements.php" class="sidebar-item">
                        <i class="fas fa-bullhorn"></i>
                        <span class="sidebar-item-text">Post Announcements</span>
                    </a>
                    <a href="lecturer_profile.php" class="sidebar-item active">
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
                    <h2 class="text-2xl font-semibold text-gray-800 mb-6">Profile</h2>
                    <form method="POST" class="space-y-4">
                        <label>Full Name:</label>
                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($full_name); ?>" required class="border p-2 rounded w-full">
                        <label>Title:</label>
                        <input type="text" name="title" value="<?php echo htmlspecialchars($title ?? ''); ?>" class="border p-2 rounded w-full">
                        <label>Gender:</label>
                        <select name="gender" class="border p-2 rounded w-full">
                            <option value="M" <?php echo $gender == 'M' ? 'selected' : ''; ?>>Male</option>
                            <option value="F" <?php echo $gender == 'F' ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo $gender == 'Other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                        <label>Phone Number:</label>
                        <input type="text" name="phone_number" value="<?php echo htmlspecialchars($phone_number ?? ''); ?>" class="border p-2 rounded w-full">
                        <label>Address:</label>
                        <input type="text" name="address" value="<?php echo htmlspecialchars($address ?? ''); ?>" class="border p-2 rounded w-full">
                        <button type="submit" name="update" class="bg-ucc-blue p-2 rounded text-white">Update Profile</button>
                    </form>
                    <?php if ($message): ?>
                        <p class="mt-4 text-green-600"><?php echo $message; ?></p>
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


