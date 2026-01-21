<?php
// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "db_nhanluc";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

$query = "SELECT * FROM user ORDER BY id DESC LIMIT 5";

$result = $conn->query($query);

echo "=== Latest 5 Registrations ===\n\n";

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "ID: " . $row['id'] . "\n";
        echo "Name: " . $row['ho_ten'] . "\n";
        echo "Birth Year: " . $row['nam_sinh'] . "\n";
        echo "Address: " . $row['dia_chi'] . "\n";
        echo "Phone: " . $row['sdt'] . "\n";
        echo "Program: " . $row['chuong_trinh'] . "\n";
        echo "Country: " . $row['quoc_gia'] . "\n";
        echo "Created: " . ($row['created_at'] ?? 'N/A') . "\n";
        echo "-----------------------------------\n";
    }
} else {
    echo "No registrations found.\n";
}

$conn->close();
?>
