<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Email Migration - AUTO RUN</title>
    <style>
        body { 
            font-family: 'Segoe UI', sans-serif; 
            max-width: 800px; 
            margin: 50px auto; 
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        h1 { color: #333; margin-top: 0; }
        .success { 
            background: #d4edda; 
            color: #155724; 
            padding: 15px; 
            border-radius: 8px; 
            margin: 15px 0;
            border-left: 4px solid #28a745;
        }
        .error { 
            background: #f8d7da; 
            color: #721c24; 
            padding: 15px; 
            border-radius: 8px; 
            margin: 15px 0;
            border-left: 4px solid #dc3545;
        }
        .info { 
            background: #d1ecf1; 
            color: #0c5460; 
            padding: 15px; 
            border-radius: 8px; 
            margin: 15px 0;
            border-left: 4px solid #17a2b8;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 20px 0;
        }
        th, td { 
            padding: 12px; 
            text-align: left; 
            border-bottom: 1px solid #ddd;
        }
        th { 
            background: #667eea; 
            color: white;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            margin: 10px 5px;
            transition: all 0.3s;
        }
        .btn:hover {
            background: #5568d3;
            transform: translateY(-2px);
        }
        code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔄 Email Migration - AUTO EXECUTE</h1>
        
        <?php
        // Database connection
        $servername = "localhost";
        $username = "root";
        $password = "";
        $dbname = "db_nhanluc";

        $conn = new mysqli($servername, $username, $password, $dbname);
        $conn->set_charset("utf8mb4");

        if ($conn->connect_error) {
            echo "<div class='error'>❌ Connection failed: " . $conn->connect_error . "</div>";
            die();
        }

        echo "<div class='success'>✅ Database connected successfully</div>";

        // Keys to migrate
        $keys = ['header_email', 'header_phone', 'header_phone_display'];
        $migrated = 0;
        $updated = 0;
        $errors = [];

        foreach ($keys as $key) {
            // Get value from content_pages
            $stmt = $conn->prepare("SELECT content_value FROM content_pages WHERE section_key = ?");
            $stmt->bind_param("s", $key);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $value = $row['content_value'];
                
                // Check if exists in site_texts
                $stmtCheck = $conn->prepare("SELECT id FROM site_texts WHERE text_key = ?");
                $stmtCheck->bind_param("s", $key);
                $stmtCheck->execute();
                $resultCheck = $stmtCheck->get_result();
                
                if ($resultCheck && $resultCheck->num_rows > 0) {
                    // Update
                    $stmtUpdate = $conn->prepare("UPDATE site_texts SET text_value = ?, updated_at = NOW() WHERE text_key = ?");
                    $stmtUpdate->bind_param("ss", $value, $key);
                    
                    if ($stmtUpdate->execute()) {
                        echo "<div class='success'>✅ UPDATED: <code>$key</code> = <strong>$value</strong></div>";
                        $updated++;
                    } else {
                        $errors[] = "Failed to update $key: " . $conn->error;
                    }
                } else {
                    // Insert
                    $stmtInsert = $conn->prepare("INSERT INTO site_texts (text_key, text_value, updated_at) VALUES (?, ?, NOW())");
                    $stmtInsert->bind_param("ss", $key, $value);
                    
                    if ($stmtInsert->execute()) {
                        echo "<div class='success'>✅ CREATED: <code>$key</code> = <strong>$value</strong></div>";
                        $migrated++;
                    } else {
                        $errors[] = "Failed to insert $key: " . $conn->error;
                    }
                }
            } else {
                echo "<div class='info'>⚠️ Key <code>$key</code> not found in content_pages</div>";
            }
        }

        // Show errors if any
        if (!empty($errors)) {
            echo "<div class='error'>";
            echo "<h3>❌ Errors:</h3><ul>";
            foreach ($errors as $error) {
                echo "<li>$error</li>";
            }
            echo "</ul></div>";
        }

        // Summary
        echo "<div class='info'>";
        echo "<h3>📊 Summary</h3>";
        echo "<ul>";
        echo "<li>Created: <strong>$migrated</strong></li>";
        echo "<li>Updated: <strong>$updated</strong></li>";
        echo "<li>Errors: <strong>" . count($errors) . "</strong></li>";
        echo "</ul>";
        echo "</div>";

        // Verification
        echo "<h2>🔍 Verification - Current Values in site_texts:</h2>";
        $sqlVerify = "SELECT text_key, text_value, updated_at FROM site_texts WHERE text_key IN ('header_email', 'header_phone', 'header_phone_display') ORDER BY text_key";
        $resultVerify = $conn->query($sqlVerify);

        if ($resultVerify && $resultVerify->num_rows > 0) {
            echo "<table>";
            echo "<tr><th>Key</th><th>Value</th><th>Updated At</th></tr>";
            while ($row = $resultVerify->fetch_assoc()) {
                echo "<tr>";
                echo "<td><code>{$row['text_key']}</code></td>";
                echo "<td><strong>{$row['text_value']}</strong></td>";
                echo "<td>{$row['updated_at']}</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            echo "<div class='success'>";
            echo "<h3>✅ Migration Complete!</h3>";
            echo "<p>Email has been synced to the correct table.</p>";
            echo "</div>";
        } else {
            echo "<div class='error'>❌ No data found in site_texts! Migration may have failed.</div>";
        }

        $conn->close();
        ?>

        <hr>
        
        <h2>🎯 Next Steps:</h2>
        <ol>
            <li><strong>Clear Browser Cache:</strong> Press <code>Ctrl + Shift + R</code></li>
            <li><strong>Check Frontend:</strong> <a href="../fonend/index.php" class="btn">Go to Frontend →</a></li>
            <li><strong>Verify Email:</strong> Look at top-bar, email should now display correctly</li>
        </ol>

        <div class="info">
            <h4>💡 How to change email in future:</h4>
            <p>Update directly in <code>site_texts</code> table:</p>
            <pre style="background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto;">
UPDATE site_texts 
SET text_value = 'newemail@example.com', updated_at = NOW() 
WHERE text_key = 'header_email';</pre>
        </div>

        <div style="margin-top: 30px; text-align: center;">
            <a href="../fonend/index.php" class="btn">✅ View Frontend</a>
            <a href="migrate_header_contacts.sql" class="btn" download>📥 Download SQL</a>
        </div>
    </div>
</body>
</html>
