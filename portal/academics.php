<?php
include('Data/register.php');

// Check if student has already registered any courses
$has_registered = !empty($registered_courses);
?>

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Student Portal - Course Registration</title>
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
        input[type="text"], input[type="password"], select, input[type="submit"] {
            border-radius: 0.5rem;
            border: 1px solid #e2e8f0;
            padding: 0.75rem;
            width: 100%;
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
        .course-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        .course-table th, .course-table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        .course-table th {
            font-weight: 600;
            background-color: #f7fafc;
        }
        .button-container {
            text-align: left;
            margin-top: 1rem;
        }
        .print-btn {
            margin-top: 1.5rem;
            background: #0a2351;
            color: #fff;
            border: none;
            border-radius: 0.5rem;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            cursor: pointer;
        }
        .print-btn:hover {
            background: #1a3a6b;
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
        .success-msg {
            color: #16a34a;
            font-weight: 600;
            margin-top: 1rem;
        }
        .error-msg {
            color: #ef4444;
            font-weight: 600;
            margin-top: 1rem;
        }
        .total-credits-row {
            text-align: right;
            font-weight: 600;
            margin-top: 1rem;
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
            background: #0a2351;
            color: #fff;
            font-weight: 600;
            padding: 1rem;
            border-bottom: 2px solid #e2e8f0;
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
            .course-table th, .course-table td {
                padding: 0.5rem;
            }
            .nice-table th, .nice-table td {
                padding: 0.5rem;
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
            .course-table th, .course-table td {
                padding: 0.3rem;
                font-size: 0.875rem;
            }
            .nice-table th, .nice-table td {
                padding: 0.3rem;
                font-size: 0.875rem;
            }
            .total-credits-row {
                font-size: 0.875rem;
            }
        }
        @media print {
            .sidebar, .button-container, .print-btn, .header-content {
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
                    <h2 class="text-2xl font-semibold text-gray-800 mb-6">Course Registration</h2>
                    <p class="mb-4"><strong>Student:</strong> <?php echo htmlspecialchars($full_name); ?> <br>
                    <strong>Major:</strong> <?php echo htmlspecialchars($major); ?></p>
                    <?php if (!$has_registered): ?>
                    <form id="course-registration-form" method="POST" action="academics.php" class="space-y-4">
                        <div id="courses-section">
                            <label class="block text-gray-700 font-medium mb-2">Select Courses</label>
                            <?php if (empty($courses)): ?>
                                <p class="text-red-500 font-semibold">No courses available for your major.</p>
                            <?php else: ?>
                                <table id="course-table" class="course-table">
                                    <thead>
                                        <tr>
                                            <th>Select</th>
                                            <th>Course Code</th>
                                            <th>Title</th>
                                            <th>Credit Hours</th>
                                        </tr>
                                    </thead>
                                    <tbody id="course-options">
                                        <?php foreach ($courses as $course): ?>
                                            <tr>
                                                <td class="p-2">
                                                    <input type="checkbox"
                                                           name="courses[]"
                                                           value="<?php echo htmlspecialchars($course['course_code']); ?>"
                                                           data-credits="<?php echo htmlspecialchars($course['credit_hours']); ?>"
                                                           class="rounded text-blue-600 focus:ring-blue-500 course-checkbox">
                                                </td>
                                                <td class="p-2"><?php echo htmlspecialchars($course['course_code']); ?></td>
                                                <td class="p-2"><?php echo htmlspecialchars($course['course_title']); ?></td>
                                                <td class="p-2"><?php echo htmlspecialchars($course['credit_hours']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                <div class="mt-4 font-semibold text-lg text-right total-credits-row">
                                    Total Credit Hours: <span id="total-credits">0</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="button-container">
                            <input type="submit" class="bg-ucc-blue p-3" value="Register Courses">
                        </div>
                    </form>
                    <?php endif; ?>
                    <?php if (!empty($message)): ?>
                        <p class="<?php echo strpos($message, 'successfully') !== false ? 'success-msg' : 'error-msg'; ?> text-center mt-4">
                            <?php echo nl2br(htmlspecialchars($message)); ?>
                        </p>
                    <?php endif; ?>
                    <?php
                    // Calculate total credit hours for registered courses
                    $total_registered_credits = 0;
                    foreach ($registered_courses as $course) {
                        $total_registered_credits += (int)$course['credit_hours'];
                    }
                    ?>
                    <h3 class="text-xl font-semibold text-gray-700 mt-8 mb-4">Registered Courses</h3>
                    <div class="overflow-x-auto">
                        <table class="nice-table" id="registered-courses-table">
                            <thead>
                                <tr>
                                    <th>Course Code</th>
                                    <th>Course Title</th>
                                    <th>Credit Hours</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($registered_courses)): ?>
                                    <tr>
                                        <td colspan="3" style="text-align:center;">No courses registered.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($registered_courses as $course): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($course['course_code']); ?></td>
                                            <td><?php echo htmlspecialchars($course['course_title']); ?></td>
                                            <td><?php echo htmlspecialchars($course['credit_hours']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <div class="total-credits-row">
                            Total Registered Credit Hours: <span><?php echo $total_registered_credits; ?></span>
                        </div>
                        <?php if (!empty($registered_courses)): ?>
                            <button class="print-btn" onclick="window.print()">Print Registered Courses</button>
                        <?php endif; ?>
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

            <?php if (!$has_registered): ?>
            const totalCreditsDisplay = document.getElementById('total-credits');
            const checkboxes = document.querySelectorAll('.course-checkbox');
            function updateTotalCredits() {
                let totalCredits = 0;
                checkboxes.forEach(checkbox => {
                    if (checkbox.checked) {
                        totalCredits += parseInt(checkbox.getAttribute('data-credits'), 10);
                    }
                });
                totalCreditsDisplay.textContent = totalCredits;
            }
            checkboxes.forEach(checkbox => {
                checkbox.addEventListener('change', updateTotalCredits);
            });
            updateTotalCredits();
            <?php endif; ?>
        });
    </script>
</body>
</html>

