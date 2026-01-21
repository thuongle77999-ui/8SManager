<!DOCTYPE html>
<html>
<head>
    <title>Email Debug</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        table { border-collapse: collapse; width: 100%; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background: #4CAF50; color: white; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .warning { color: orange; font-weight: bold; }
        pre { background: #f4f4f4; padding: 10px; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>🔍 Email Configuration Debug</h1>
    
    <?php
    // Database connection
    $servername = "localhost";
    $username = "root";
    $password = "";
    $dbname = "db_nhanluc";

    $conn = new mysqli($servername, $username, $password, $dbname);
    $conn->set_charset("utf8mb4");

    if ($conn->connect_error) {
        die("<p class='error'>❌ Connection failed: " . $conn->connect_error . "</p>");
    }
    
    echo "<p class='success'>✅ Database connected</p>";
    
    // Check site_texts table
    echo "<h2>1. Check site_texts table (This is where content_helper loads from!)</h2>";
    
    $sql = "SELECT * FROM site_texts WHERE text_key LIKE '%email%'";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        echo "<table>";
        echo "<tr><th>text_key</th><th>text_value</th><th>updated_at</th></tr>";
        while($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['text_key']) . "</td>";
            echo "<td><strong>" . htmlspecialchars($row['text_value']) . "</strong></td>";
            echo "<td>" . htmlspecialchars($row['updated_at'] ?? 'N/A') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='warning'>⚠️ No 'email' records in site_texts</p>";
    }
    
    // Check content_pages table (legacy)
    echo "<h2>2. Check content_pages table (Legacy, fallback only)</h2>";
    
    $sql2 = "SELECT * FROM content_pages WHERE section_key LIKE '%email%'";
    $result2 = $conn->query($sql2);
    
    if ($result2 && $result2->num_rows > 0) {
        echo "<table>";
        echo "<tr><th>section_key</th><th>content_value</th><th>updated_at</th></tr>";
        while($row = $result2->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['section_key']) . "</td>";
            echo "<td><strong>" . htmlspecialchars($row['content_value']) . "</strong></td>";
            echo "<td>" . htmlspecialchars($row['updated_at'] ?? 'N/A') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='warning'>⚠️ No 'email' records in content_pages</p>";
    }
    
    // Test content_helper
    echo "<h2>3. Test get_text() function</h2>";
    include_once 'fonend/includes/content_helper.php';
    
    $email = get_text('header_email', 'DEFAULT_NOT_FOUND');
    $phone = get_text('header_phone', 'DEFAULT_NOT_FOUND');
    
    echo "<table>";
    echo "<tr><th>Function Call</th><th>Result</th></tr>";
    echo "<tr><td>get_text('header_email')</td><td><strong>" . htmlspecialchars($email) . "</strong></td></tr>";
    echo "<tr><td>get_text('header_phone')</td><td><strong>" . htmlspecialchars($phone) . "</strong></td></tr>";
    echo "</table>";
    
    if ($email === 'DEFAULT_NOT_FOUND') {
        echo "<p class='error'>❌ header_email NOT FOUND in database!</p>";
        echo "<p>You need to update <code>site_texts</code> table, not <code>content_pages</code>!</p>";
    } else {
        echo "<p class='success'>✅ header_email found: $email</p>";
    }
    
    // Show all site_texts keys
    echo "<h2>4. All available keys in site_texts</h2>";
    $sql3 = "SELECT text_key, LEFT(text_value, 50) as value_preview FROM site_texts ORDER BY text_key";
    $result3 = $conn->query($sql3);
    
    if ($result3 && $result3->num_rows > 0) {
        echo "<table>";
        echo "<tr><th>text_key</th><th>value (first 50 chars)</th></tr>";
        $count = 0;
        while($row = $result3->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['text_key']) . "</td>";
            echo "<td>" . htmlspecialchars($row['value_preview']) . "...</td>";
            echo "</tr>";
            $count++;
            if ($count > 20) {
                echo "<tr><td colspan='2'><em>... and more (showing first 20)</em></td></tr>";
                break;
            }
        }
        echo "</table>";
    }
    
    $conn->close();
    ?>
    
    <hr>
    <h2>🎯 Solution</h2>
    <p><strong>If header_email is not in site_texts:</strong></p>
    <ol>
        <li>Go to admin CMS dashboard</li>
        <li>Use "Text API" section (not general CMS)</li>
        <li>Add/update "header_email" key there</li>
        <li>OR run a migration to copy from content_pages to site_texts</li>
    </ol>
</body>
</html>
