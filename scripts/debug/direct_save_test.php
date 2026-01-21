<?php
/**
 * DIRECT TEST - Bypass all authentication and CSRF
 * WARNING: DELETE THIS FILE AFTER TESTING!
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Direct Save Test</h1>";

// Direct database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "db_nhanluc";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<p style='color: green;'>✅ Database connected</p>";

// Test data
$test_email = "direct_test@icogroup.vn";
$test_phone = "0111.222.333";

echo "<h2>Test 1: Save to content_pages</h2>";

$sql1 = "INSERT INTO content_pages (section_key, content_value, updated_by, updated_at) 
         VALUES ('header_email', ?, 'direct_test', NOW())
         ON DUPLICATE KEY UPDATE content_value = ?, updated_by = 'direct_test', updated_at = NOW()";

$stmt1 = $conn->prepare($sql1);
$stmt1->bind_param("ss", $test_email, $test_email);

if ($stmt1->execute()) {
    echo "<p style='color: green;'>✅ Saved to content_pages</p>";
} else {
    echo "<p style='color: red;'>❌ Error: " . $stmt1->error . "</p>";
}

echo "<h2>Test 2: Save to site_texts</h2>";

$sql2 = "INSERT INTO site_texts (text_key, text_value, updated_at) 
         VALUES ('header_email', ?, NOW())
         ON DUPLICATE KEY UPDATE text_value = ?, updated_at = NOW()";

$stmt2 = $conn->prepare($sql2);
$stmt2->bind_param("ss", $test_email, $test_email);

if ($stmt2->execute()) {
    echo "<p style='color: green;'>✅ Saved to site_texts</p>";
} else {
    echo "<p style='color: red;'>❌ Error: " . $stmt2->error . "</p>";
}

echo "<h2>Verification</h2>";

// Verify content_pages
$result1 = $conn->query("SELECT content_value FROM content_pages WHERE section_key = 'header_email'");
if ($result1 && $result1->num_rows > 0) {
    $row = $result1->fetch_assoc();
    echo "<p>content_pages.header_email = <strong>" . $row['content_value'] . "</strong></p>";
}

// Verify site_texts
$result2 = $conn->query("SELECT text_value FROM site_texts WHERE text_key = 'header_email'");
if ($result2 && $result2->num_rows > 0) {
    $row = $result2->fetch_assoc();
    echo "<p>site_texts.header_email = <strong>" . $row['text_value'] . "</strong></p>";
} else {
    echo "<p style='color: orange;'>⚠️ site_texts table might not exist or no data</p>";
    
    // Try to create table
    echo "<h3>Creating site_texts table if not exists...</h3>";
    $create_sql = "CREATE TABLE IF NOT EXISTS site_texts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        text_key VARCHAR(255) UNIQUE NOT NULL,
        text_value TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($create_sql)) {
        echo "<p style='color: green;'>✅ Table created/verified</p>";
        echo "<p><a href=''>Refresh page to retry</a></p>";
    } else {
        echo "<p style='color: red;'>❌ Error creating table: " . $conn->error . "</p>";
    }
}

$conn->close();

echo "<hr>";
echo "<h2>Next Steps:</h2>";
echo "<ol>";
echo "<li>If both ✅ green: Database works fine, problem is in JavaScript/CSRF</li>";
echo "<li>If ❌ red: Database issue - check error message</li>";
echo "<li>After fixing, DELETE THIS FILE (security risk!)</li>";
echo "<li>Go to <a href='diagnose_email.php'>diagnose_email.php</a> to verify</li>";
echo "</ol>";
?>
