<?php
session_start();

// Debugging: Log session status
error_log("Logs page accessed. Session admin_id: " . (isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : 'Not set'));

if (!isset($_SESSION['admin_id'])) {
    error_log("No session found, redirecting to admin_login.php");
    header('Location: admin_login.php');
    exit();
}

include('connect.php');

// Log page access
$stmt = $conn->prepare("INSERT INTO logs (log_id, action) VALUES (?, ?)");
$action = "Viewed logs page";
$stmt->bind_param("ss", $_SESSION['log_id'], $action);
$stmt->execute();
$stmt->close();

// Fetch logs
$logs = [];
$stmt = $conn->prepare("SELECT log_id, action, timestamp FROM logs ORDER BY timestamp DESC");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $logs[] = $row;
}
$stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Logs</title>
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
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        th, td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
            font-size: 0.875rem;
        }
        th {
            background: #f7fafc;
            color: #0a2351;
            font-weight: 600;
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
            th, td {
                padding: 0.5rem;
                font-size: 0.75rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Activity Logs</h2>
        <?php if (empty($logs)): ?>
            <p style="text-align: center; color: #0a2351;">No logs found.</p>
        <?php else: ?>
            <table>
                <tr>
                    <th>Admin ID</th>
                    <th>Action</th>
                    <th>Timestamp</th>
                </tr>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($log['log_id']); ?></td>
                        <td><?php echo htmlspecialchars($log['action']); ?></td>
                        <td><?php echo htmlspecialchars($log['timestamp']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
        <a href="admin_dashboard.php" class="back-link">Back to Dashboard</a>
    </div>
</body>
</html>

