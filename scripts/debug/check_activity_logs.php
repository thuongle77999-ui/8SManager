<?php
require_once 'backend_api/db_config.php';

// Check activity_logs table
echo "=== Activity Logs (Last 15 entries) ===\n";
$sql = "SELECT id, username, role, action, details, created_at FROM activity_logs ORDER BY created_at DESC LIMIT 15";
$result = $conn->query($sql);

if ($result) {
    if ($result->num_rows > 0) {
        printf("%-5s | %-15s | %-10s | %-15s | %-50s | %-20s\n", "ID", "User", "Role", "Action", "Details", "Date");
        echo str_repeat("-", 120) . "\n";
        while ($row = $result->fetch_assoc()) {
            printf("%-5s | %-15s | %-10s | %-15s | %-50s | %-20s\n", 
                $row['id'], 
                substr($row['username'], 0, 15), 
                substr($row['role'], 0, 10), 
                substr($row['action'], 0, 15), 
                substr($row['details'], 0, 50), 
                $row['created_at']
            );
        }
    } else {
        echo "No activity logs found.\n";
    }
} else {
    echo "Error querying activity_logs: " . $conn->error . "\n";
}

echo "\n\n=== Audit Logs (Last 5 entries - Legacy) ===\n";
$sql = "SELECT id, user_id, action, target, details, created_at FROM audit_logs ORDER BY created_at DESC LIMIT 5";
$result = $conn->query($sql);

if ($result) {
    if ($result->num_rows > 0) {
        printf("%-5s | %-10s | %-20s | %-20s | %-20s\n", "ID", "User ID", "Action", "Target", "Date");
        echo str_repeat("-", 100) . "\n";
         while ($row = $result->fetch_assoc()) {
             printf("%-5s | %-10s | %-20s | %-20s | %-20s\n",
                $row['id'],
                $row['user_id'],
                $row['action'],
                $row['target'],
                $row['created_at']
             );
         }
    } else {
        echo "No audit logs found.\n";
    }
}

$conn->close();
