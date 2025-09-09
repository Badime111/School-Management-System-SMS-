<?php
session_start();

// Debugging: Log session status
error_log("Settings page accessed. Session admin_id: " . (isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : 'Not set'));

if (!isset($_SESSION['admin_id'])) {
    error_log("No session found, redirecting to admin_login.php");
    header('Location: admin_login.php');
    exit();
}

include('connect.php');

$message = "";

// Fetch current settings
$settings = [];
$stmt = $conn->prepare("SELECT setting_name, setting_value FROM settings");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $settings[$row['setting_name']] = $row['setting_value'];
}
$stmt->close();

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    $academic_year = trim($_POST['academic_year']);
    $max_credits = trim($_POST['max_credits']);

    if (empty($academic_year) || empty($max_credits)) {
        $message = "<span style='color:#ef4444;'>All fields are required.</span>";
        error_log("Update settings failed: Missing required fields");
    } elseif (!is_numeric($max_credits) || $max_credits <= 0) {
        $message = "<span style='color:#ef4444;'>Max credits must be a positive number.</span>";
        error_log("Update settings failed: Invalid max credits - $max_credits");
    } else {
        $stmt = $conn->prepare("INSERT INTO settings (setting_name, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        if (!$stmt) {
            $message = "<span style='color:#ef4444;'>Database error: Unable to prepare query.</span>";
            error_log("SQL prepare error: " . $conn->error);
        } else {
            // Update academic_year
            $stmt->bind_param("sss", $setting_name, $setting_value, $setting_value);
            $setting_name = 'academic_year';
            $setting_value = $academic_year;
            $stmt->execute();

            // Update max_credits
            $setting_name = 'max_credits';
            $setting_value = $max_credits;
            $stmt->execute();

            $message = "<span style='color:#15803d;'>Settings updated successfully!</span>";
            error_log("Settings updated: academic_year=$academic_year, max_credits=$max_credits");
            // Log action
            $log_stmt = $conn->prepare("INSERT INTO settings (setting_id, setting_value) VALUES (?, ?)");
            $action = "Updated settings: academic_year=$academic_year, max_credits=$max_credits";
            $log_stmt->bind_param("ss", $_SESSION['setting_id'], $action);
            $log_stmt->execute();
            $log_stmt->close();

            // Update in-memory settings
            $settings['academic_year'] = $academic_year;
            $settings['max_credits'] = $max_credits;
            $stmt->close();
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f3f4f6;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 1rem;
        }
        .container {
            max-width: 500px;
            margin: 60px auto;
            background: #fff;
            padding: 2rem;
            border-radius: 1rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        h2 {
            text-align: center;
            margin-bottom: 1.5rem;
            color: #0a2351;
            font-size: 2rem;
            font-weight: bold;
        }
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #0a2351;
            font-size: 0.875rem;
        }
        input[type="text"],
        input[type="number"] {
            width: 100%;
            padding: 0.75rem;
            margin-bottom: 1rem;
            border-radius: 0.5rem;
            border: 1px solid #e2e8f0;
            font-size: 1rem;
            box-sizing: border-box;
            color: #1a202c;
            background-color: #f7fafc;
        }
        input:focus {
            outline: none;
            border-color: #0a2351;
            box-shadow: 0 0 0 3px rgba(10, 35, 81, 0.1);
        }
        input[type="submit"] {
            background: #0a2351;
            color: #fff;
            font-weight: 600;
            border: none;
            border-radius: 0.5rem;
            padding: 0.75rem;
            cursor: pointer;
            width: 100%;
        }
        input[type="submit"]:hover {
            background: #1a3a6b;
        }
        .message {
            text-align: center;
            margin-bottom: 1rem;
            font-size: 0.875rem;
            padding: 0.75rem;
            border-radius: 0.5rem;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 1rem;
            color: #0a2351;
            text-decoration: none;
            font-size: 0.875rem;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        @media (max-width: 480px) {
            .container {
                padding: 1.5rem;
                max-width: 90%;
            }
            h2 {
                font-size: 1.5rem;
                margin-bottom: 1rem;
            }
            input[type="text"],
            input[type="number"] {
                padding: 0.625rem;
                font-size: 0.875rem;
            }
            input[type="submit"] {
                padding: 0.625rem;
                font-size: 0.875rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>System Settings</h2>
        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        <form method="POST" action="">
            <label for="academic_year">Academic Year</label>
            <input type="text" name="academic_year" id="academic_year" placeholder="e.g., 2025/2026" value="<?php echo htmlspecialchars($settings['academic_year'] ?? ''); ?>" required>
            <label for="max_credits">Max Credits per Semester</label>
            <input type="number" name="max_credits" id="max_credits" placeholder="e.g., 18" value="<?php echo htmlspecialchars($settings['max_credits'] ?? ''); ?>" required>
            <input type="submit" name="update_settings" value="Update Settings">
        </form>
        <a href="admin_dashboard.php" class="back-link">Back to Dashboard</a>
    </div>
</body>
</html>

