<?php
include('Data/user.php');

?>

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Student Portal - Login</title>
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
        .login-container {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background-image: linear-gradient(to right, #0a2351, #0077c9);
        }
        .card {
            background-color: white;
            padding: 2rem;
            border-radius: 1rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        .card h2 {
            font-size: 2rem;
            font-weight: 700;
            color: #0a2351;
            margin-bottom: 1.5rem;
        }
        .card img {
            width: 100px;
            height: 100px;
            margin-bottom: 1rem;
        }
        input[type="text"], input[type="password"], input[type="email"] {
            border-radius: 0.5rem;
            border: 1px solid #e2e8f0;
            padding: 0.75rem;
            width: 100%;
            margin-bottom: 1rem;
        }
        .bg-ucc-blue {
            background-color: #0a2351;
            color: white;
            font-weight: 600;
            transition: background-color 0.2s ease-in-out;
            padding: 0.75rem;
            border-radius: 0.5rem;
            width: 100%;
            cursor: pointer;
        }
        .bg-ucc-blue:hover {
            background-color: #1a3a6b;
        }
        .forgot-password {
            display: block;
            color: #0077c9;
            text-decoration: none;
            font-size: 0.875rem;
            margin-top: 0.5rem;
            text-align: right;
        }
        .forgot-password:hover {
            text-decoration: underline;
        }
        .message {
            margin-top: 1rem;
            color: #ef4444;
            font-weight: 600;
        }
        .reset-form {
            display: none;
            margin-top: 1rem;
        }
        .reset-form.active {
            display: block;
        }
        @media (max-width: 480px) {
            .card {
                padding: 1rem;
                width: 90%;
            }
            .card h2 {
                font-size: 1.5rem;
            }
            .card img {
                width: 80px;
                height: 80px;
            }
        }
    </style>
</head>
<body class="bg-gray-100 h-full">
    <div id="login-container" class="login-container">
        <div class="card">
            <img src="download.jpeg" alt="UCC Logo" class="mx-auto">
            <h2>Student Login</h2>
            <form id="login-form" method="POST" action="login.php" class="space-y-4">
                <div>
                    <label for="student_id" class="block text-gray-700 font-medium mb-1 sr-only">Student ID</label>
                    <input type="text" id="student_id" name="student_id" placeholder="e.g., PS/ITC/22/0043" value="<?php echo htmlspecialchars($student_id); ?>" required>
                </div>
                <div>
                    <label for="password" class="block text-gray-700 font-medium mb-1 sr-only">Password</label>
                    <input type="password" id="password" name="password" placeholder="e.g., G7m$kP!v9QzL3tW" value="<?php echo htmlspecialchars($password); ?>" required>
                </div>
                <a href="#" id="forgot-password" class="forgot-password">Forgotten Password?</a>
                <button type="submit" name="insert" class="bg-ucc-blue">Login</button>
                <?php if (!empty($message)): ?>
                    <p class="message"><?php echo htmlspecialchars($message); ?></p>
                <?php endif; ?>
            </form>
            <div id="reset-form" class="reset-form">
                <form method="POST" action="login.php" class="space-y-4">
                    <div>
                        <label for="reset_email" class="block text-gray-700 font-medium mb-1 sr-only">Email</label>
                        <input type="email" id="reset_email" name="email" placeholder="e.g., your.email@stu.ucc.edu.gh" required>
                    </div>
                    <button type="submit" name="request_reset" class="bg-ucc-blue">Send Reset Link</button>
                    <a href="#" id="back-to-login" class="forgot-password">Back to Login</a>
                    <?php if (!empty($message)): ?>
                        <p class="message"><?php echo htmlspecialchars($message); ?></p>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const forgotPasswordLink = document.getElementById('forgot-password');
            const backToLoginLink = document.getElementById('back-to-login');
            const loginForm = document.getElementById('login-form');
            const resetForm = document.getElementById('reset-form');

            forgotPasswordLink.addEventListener('click', (e) => {
                e.preventDefault();
                loginForm.style.display = 'none';
                resetForm.classList.add('active');
            });

            backToLoginLink.addEventListener('click', (e) => {
                e.preventDefault();
                resetForm.classList.remove('active');
                loginForm.style.display = 'block';
            });
        });
    </script>
</body>
</html>


