<?php
/**
 * Quick check: What's the current email in database?
 */

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "db_nhanluc";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h2>Checking header_email in database:</h2>";

$sql = "SELECT * FROM content_pages WHERE section_key = 'header_email'";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        echo "<pre>";
        print_r($row);
        echo "</pre>";
    }
} else {
    echo "<p>❌ No record found for 'header_email'</p>";
    echo "<p>Available keys with 'email':</p>";
    
    $sql2 = "SELECT section_key, content_value FROM content_pages WHERE section_key LIKE '%email%'";
    $result2 = $conn->query($sql2);
    if ($result2 && $result2->num_rows > 0) {
        while($row = $result2->fetch_assoc()) {
            echo "- {$row['section_key']}: {$row['content_value']}<br>";
        }
    } else {
        echo "No keys containing 'email' found.<br>";
    }
}

echo "<hr>";
echo "<h3>Check if content helper loads correctly:</h3>";
include_once 'fonend/includes/content_helper.php';

echo "get_text('header_email'): " . get_text('header_email', 'DEFAULT') . "<br>";
echo "get_text('header_phone'): " . get_text('header_phone', 'DEFAULT') . "<br>";

$conn->close();
?>
