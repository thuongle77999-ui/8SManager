<?php
// Check for database triggers on user table
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "db_nhanluc";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// Check for triggers
echo "=== Database Triggers ===\n\n";
$result = $conn->query("SHOW TRIGGERS WHERE `Table` = 'user'");

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "Trigger: " . $row['Trigger'] . "\n";
        echo "Event: " . $row['Event'] . "\n";
        echo "Timing: " . $row['Timing'] . "\n";
        echo "Statement: " . $row['Statement'] . "\n";
        echo "-----------------------------------\n";
    }
} else {
    echo "No triggers found on 'user' table.\n";
}

echo "\n=== Table Structure ===\n\n";
$result = $conn->query("DESCRIBE user");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "Field: " . $row['Field'] . " | Type: " . $row['Type'] . " | Default: " . ($row['Default'] ?? 'NULL') . "\n";
    }
}

$conn->close();
?>
