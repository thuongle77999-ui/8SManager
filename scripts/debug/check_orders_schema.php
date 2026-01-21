<?php
require 'backend_api/db_config.php';

$sql = "DESCRIBE orders";
$result = $conn->query($sql);

if ($result) {
    echo "Columns in 'orders' table:\n";
    while ($row = $result->fetch_assoc()) {
        echo $row['Field'] . " (" . $row['Type'] . ") - Null: " . $row['Null'] . "\n";
    }
} else {
    echo "Error describing table: " . $conn->error;
}
?>
