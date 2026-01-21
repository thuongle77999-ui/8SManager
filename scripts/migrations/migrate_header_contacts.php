<?php
/**
 * MIGRATION: Sync header email/phone from content_pages to site_texts
 * Run this ONCE to fix the email display issue
 */

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "db_nhanluc";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h2>🔄 Migrating Header Contact Info to site_texts</h2>";

// Keys to migrate
$keysToMigrate = [
    'header_email',
    'header_phone',
    'header_phone_display'
];

$migrated = 0;
$updated = 0;
$skipped = 0;

foreach ($keysToMigrate as $key) {
    // Get from content_pages
    $sqlGet = "SELECT content_value FROM content_pages WHERE section_key = ?";
    $stmt = $conn->prepare($sqlGet);
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $value = $row['content_value'];
        
        // Check if exists in site_texts
        $sqlCheck = "SELECT text_value FROM site_texts WHERE text_key = ?";
        $stmtCheck = $conn->prepare($sqlCheck);
        $stmtCheck->bind_param("s", $key);
        $stmtCheck->execute();
        $resultCheck = $stmtCheck->get_result();
        
        if ($resultCheck && $resultCheck->num_rows > 0) {
            // Update existing
            $sqlUpdate = "UPDATE site_texts SET text_value = ?, updated_at = NOW() WHERE text_key = ?";
            $stmtUpdate = $conn->prepare($sqlUpdate);
            $stmtUpdate->bind_param("ss", $value, $key);
            $stmtUpdate->execute();
            
            echo "<p>✅ UPDATED: <strong>$key</strong> = <code>$value</code></p>";
            $updated++;
        } else {
            // Insert new
            $sqlInsert = "INSERT INTO site_texts (text_key, text_value, updated_at) VALUES (?, ?, NOW())";
            $stmtInsert = $conn->prepare($sqlInsert);
            $stmtInsert->bind_param("ss", $key, $value);
            $stmtInsert->execute();
            
            echo "<p>✅ CREATED: <strong>$key</strong> = <code>$value</code></p>";
            $migrated++;
        }
    } else {
        echo "<p>⚠️ SKIPPED: <strong>$key</strong> not found in content_pages</p>";
        $skipped++;
    }
}

echo "<hr>";
echo "<h3>📊 Summary</h3>";
echo "<ul>";
echo "<li>Created: $migrated</li>";
echo "<li>Updated: $updated</li>";
echo "<li>Skipped: $skipped</li>";
echo "</ul>";

// Verify
echo "<h3>🔍 Verification - Current values in site_texts:</h3>";
$sqlVerify = "SELECT text_key, text_value FROM site_texts WHERE text_key IN ('header_email', 'header_phone', 'header_phone_display')";
$resultVerify = $conn->query($sqlVerify);

if ($resultVerify && $resultVerify->num_rows > 0) {
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>Key</th><th>Value</th></tr>";
    while ($row = $resultVerify->fetch_assoc()) {
        echo "<tr><td>{$row['text_key']}</td><td><strong>{$row['text_value']}</strong></td></tr>";
    }
    echo "</table>";
} else {
    echo "<p class='error'>❌ ERROR: Still not found in site_texts!</p>";
}

echo "<hr>";
echo "<h3>🎯 Next Steps:</h3>";
echo "<ol>";
echo "<li>Refresh your frontend: <code>Ctrl+Shift+R</code> (hard refresh)</li>";
echo "<li>Check email displays correctly on frontend</li>";
echo "<li>To change email in future, update in ADMIN CMS under 'Texts' section</li>";
echo "</ol>";

$conn->close();
?>
