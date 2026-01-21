<?php
require_once __DIR__ . '/backend_api/db_config.php';

echo "<h2>Checking Footer Keys in Database</h2>\n\n";

$sql = "SELECT * FROM site_texts WHERE text_key LIKE '%privacy%' OR text_key LIKE '%terms%' ORDER BY text_key";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>\n";
    echo "<tr><th>ID</th><th>Key</th><th>Value</th><th>Type</th><th>Section</th><th>Page</th></tr>\n";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['text_key']}</td>";
        echo "<td>{$row['text_value']}</td>";
        echo "<td>{$row['text_type']}</td>";
        echo "<td>{$row['section']}</td>";
        echo "<td>{$row['page']}</td>";
        echo "</tr>\n";
    }
    
    echo "</table>\n";
    echo "\n<p style='color: green;'>✅ Found {$result->num_rows} keys</p>";
} else {
    echo "<p style='color: red;'>❌ No privacy/terms keys found in database!</p>";
}

echo "\n\n<h3>All Global Keys:</h3>";
$sql2 = "SELECT text_key, page, section FROM site_texts WHERE page = 'global' ORDER BY text_key LIMIT 20";
$result2 = $conn->query($sql2);

if ($result2->num_rows > 0) {
    echo "<ul>";
    while ($row = $result2->fetch_assoc()) {
        echo "<li>{$row['text_key']} (page: {$row['page']}, section: {$row['section']})</li>";
    }
    echo "</ul>";
}

$conn->close();
?>
