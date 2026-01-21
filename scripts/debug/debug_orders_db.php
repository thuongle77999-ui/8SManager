<?php
require_once 'backend_api/db_config.php';

echo "<h2>Table Structure: orders</h2>";
$result = $conn->query("DESCRIBE orders");
while ($row = $result->fetch_assoc()) {
    echo $row['Field'] . " - " . $row['Type'] . "<br>";
}

echo "<h2>First 5 Orders</h2>";
$result = $conn->query("SELECT id, order_name, image_url FROM orders ORDER BY id DESC LIMIT 5");
while ($row = $result->fetch_assoc()) {
    echo "ID: " . $row['id'] . " | Name: " . $row['order_name'] . " | Image: [" . $row['image_url'] . "]<br>";
}
?>
