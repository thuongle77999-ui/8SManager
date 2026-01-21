<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>🔍 EMAIL DEBUG - COMPLETE DIAGNOSTIC</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 { color: #333; margin-bottom: 10px; }
        h2 { 
            color: #667eea; 
            margin: 30px 0 15px; 
            padding-bottom: 10px;
            border-bottom: 2px solid #e0e0e0;
        }
        .success { 
            background: #d4edda; 
            color: #155724; 
            padding: 15px; 
            border-radius: 8px; 
            margin: 10px 0;
            border-left: 5px solid #28a745;
        }
        .error { 
            background: #f8d7da; 
            color: #721c24; 
            padding: 15px; 
            border-radius: 8px; 
            margin: 10px 0;
            border-left: 5px solid #dc3545;
        }
        .warning { 
            background: #fff3cd; 
            color: #856404; 
            padding: 15px; 
            border-radius: 8px; 
            margin: 10px 0;
            border-left: 5px solid #ffc107;
        }
        .info { 
            background: #d1ecf1; 
            color: #0c5460; 
            padding: 15px; 
            border-radius: 8px; 
            margin: 10px 0;
            border-left: 5px solid #17a2b8;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 15px 0;
            background: white;
        }
        th, td { 
            padding: 12px; 
            text-align: left; 
            border: 1px solid #ddd;
        }
        th { 
            background: #667eea; 
            color: white;
            font-weight: 600;
        }
        tr:nth-child(even) { background: #f8f9fa; }
        code { 
            background: #f4f4f4; 
            padding: 3px 8px; 
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            color: #e83e8c;
        }
        pre {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            overflow-x: auto;
            border-left: 4px solid #667eea;
        }
        .step {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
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
            font-weight: 600;
        }
        .btn:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
        .highlight {
            background: yellow;
            padding: 2px 4px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 EMAIL DEBUG - COMPLETE DIAGNOSTIC</h1>
        <p style="color: #666; margin-bottom: 20px;">Checking all possible issues...</p>

        <?php
        error_reporting(E_ALL);
        ini_set('display_errors', 1);

        // Database connection
        $servername = "localhost";
        $username = "root";
        $password = "";
        $dbname = "db_nhanluc";

        $conn = new mysqli($servername, $username, $password, $dbname);
        $conn->set_charset("utf8mb4");

        if ($conn->connect_error) {
            echo "<div class='error'>❌ Database Connection FAILED: " . $conn->connect_error . "</div>";
            die();
        }

        echo "<div class='success'>✅ Database connected</div>";

        // ======================
        // CHECK 1: content_pages table
        // ======================
        echo "<h2>1️⃣ Check content_pages Table</h2>";
        $sql1 = "SELECT section_key, content_value, updated_at FROM content_pages WHERE section_key LIKE '%email%' OR section_key LIKE '%phone%'";
        $result1 = $conn->query($sql1);

        if ($result1 && $result1->num_rows > 0) {
            echo "<table>";
            echo "<tr><th>section_key</th><th>content_value</th><th>updated_at</th></tr>";
            while ($row = $result1->fetch_assoc()) {
                echo "<tr>";
                echo "<td><code>{$row['section_key']}</code></td>";
                echo "<td><strong>{$row['content_value']}</strong></td>";
                echo "<td>{$row['updated_at']}</td>";
                echo "</tr>";
            }
            echo "</table>";
            echo "<div class='info'>ℹ️ Found in content_pages (legacy table)</div>";
        } else {
            echo "<div class='warning'>⚠️ No email/phone found in content_pages</div>";
        }

        // ======================
        // CHECK 2: site_texts table
        // ======================
        echo "<h2>2️⃣ Check site_texts Table (ACTUAL SOURCE)</h2>";
        $sql2 = "SELECT text_key, text_value, updated_at FROM site_texts WHERE text_key LIKE '%email%' OR text_key LIKE '%phone%'";
        $result2 = $conn->query($sql2);

        if ($result2 && $result2->num_rows > 0) {
            echo "<table>";
            echo "<tr><th>text_key</th><th>text_value</th><th>updated_at</th></tr>";
            while ($row = $result2->fetch_assoc()) {
                echo "<tr>";
                echo "<td><code>{$row['text_key']}</code></td>";
                echo "<td><strong class='highlight'>{$row['text_value']}</strong></td>";
                echo "<td>{$row['updated_at']}</td>";
                echo "</tr>";
            }
            echo "</table>";
            echo "<div class='success'>✅ Found in site_texts (THIS IS WHERE FRONTEND LOADS FROM!)</div>";
        } else {
            echo "<div class='error'>❌ NO DATA IN site_texts! This is the problem!</div>";
            echo "<div class='warning'>";
            echo "<h4>🔧 SOLUTION: Run migration NOW</h4>";
            echo "<a href='run_email_migration.php' class='btn'>▶️ RUN MIGRATION SCRIPT</a>";
            echo "</div>";
        }

        // ======================
        // CHECK 3: Test get_text() function
        // ======================
        echo "<h2>3️⃣ Test get_text() Function</h2>";
        include_once 'fonend/includes/content_helper.php';
        
        $email = get_text('header_email', 'DEFAULT_VALUE');
        $phone = get_text('header_phone', 'DEFAULT_VALUE');
        $phone_display = get_text('header_phone_display', 'DEFAULT_VALUE');

        echo "<table>";
        echo "<tr><th>Function Call</th><th>Returned Value</th><th>Status</th></tr>";
        
        $email_status = ($email !== 'DEFAULT_VALUE') ? '✅ Found' : '❌ Not Found';
        $phone_status = ($phone !== 'DEFAULT_VALUE') ? '✅ Found' : '❌ Not Found';
        $phone_display_status = ($phone_display !== 'DEFAULT_VALUE') ? '✅ Found' : '❌ Not Found';
        
        echo "<tr><td><code>get_text('header_email')</code></td><td><strong class='highlight'>$email</strong></td><td>$email_status</td></tr>";
        echo "<tr><td><code>get_text('header_phone')</code></td><td><strong>$phone</strong></td><td>$phone_status</td></tr>";
        echo "<tr><td><code>get_text('header_phone_display')</code></td><td><strong>$phone_display</strong></td><td>$phone_display_status</td></tr>";
        echo "</table>";

        if ($email === 'DEFAULT_VALUE') {
            echo "<div class='error'>";
            echo "<h4>❌ PROBLEM FOUND!</h4>";
            echo "<p><code>get_text()</code> returns DEFAULT_VALUE, which means:</p>";
            echo "<ul style='margin: 10px 0 10px 20px;'>";
            echo "<li>Key <code>header_email</code> does NOT exist in <code>site_texts</code> table</li>";
            echo "<li>You need to run migration to sync from content_pages → site_texts</li>";
            echo "</ul>";
            echo "</div>";
        } else {
            echo "<div class='success'>✅ get_text() works! Returns: <strong>$email</strong></div>";
        }

        // ======================
        // CHECK 4: What does header.php actually show?
        // ======================
        echo "<h2>4️⃣ What Frontend Actually Displays</h2>";
        echo "<div class='info'>";
        echo "<p><strong>Code in header.php line 91-93:</strong></p>";
        echo "<pre>&lt;a href=\"mailto:&lt;?php echo get_text('header_email', 'info@icogroup.vn'); ?&gt;\"&gt;\n";
        echo "  &lt;span class=\"material-symbols-outlined\"&gt;mail&lt;/span&gt;\n";
        echo "  &lt;span&gt;&lt;?php echo get_text('header_email', 'info@icogroup.vn'); ?&gt;&lt;/span&gt;\n";
        echo "&lt;/a&gt;</pre>";
        echo "<p><strong>This will output:</strong></p>";
        echo "<div style='background: #2d3748; color: white; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
        echo "📧 <strong style='color: #fcd34d;'>$email</strong>";
        echo "</div>";
        echo "</div>";

        // ======================
        // CHECK 5: Browser cache check
        // ======================
        echo "<h2>5️⃣ Browser Cache Check</h2>";
        echo "<div class='warning'>";
        echo "<h4>⚠️ Have you done hard refresh?</h4>";
        echo "<p>Even if database is correct, browser cache might show old value!</p>";
        echo "<ol style='margin: 10px 0 10px 20px;'>";
        echo "<li>Go to frontend: <a href='fonend/index.php'>http://localhost/web8s/fonend/index.php</a></li>";
        echo "<li>Press <code>Ctrl + Shift + R</code> (Windows) or <code>Cmd + Shift + R</code> (Mac)</li>";
        echo "<li>Or press <code>F12</code> → Network tab → Check 'Disable cache'</li>";
        echo "</ol>";
        echo "</div>";

        // ======================
        // FINAL DIAGNOSIS
        // ======================
        echo "<h2>🎯 FINAL DIAGNOSIS</h2>";
        
        if ($email === 'DEFAULT_VALUE') {
            echo "<div class='error'>";
            echo "<h3>❌ ROOT CAUSE: Data NOT in site_texts table</h3>";
            echo "<p><strong>Why this happens:</strong></p>";
            echo "<ul style='margin: 10px 0 10px 20px;'>";
            echo "<li>Admin CMS updates <code>content_pages</code> table</li>";
            echo "<li>But frontend loads from <code>site_texts</code> table</li>";
            echo "<li>These are TWO DIFFERENT tables!</li>";
            echo "</ul>";
            echo "<h3>✅ SOLUTION:</h3>";
            echo "<ol style='margin: 10px 0 10px 20px; font-size: 16px;'>";
            echo "<li><strong>Run migration script:</strong> <a href='run_email_migration.php' class='btn'>▶️ CLICK HERE TO RUN</a></li>";
            echo "<li><strong>Hard refresh frontend:</strong> Ctrl + Shift + R</li>";
            echo "<li><strong>Email will appear!</strong></li>";
            echo "</ol>";
            echo "</div>";
        } else {
            echo "<div class='success'>";
            echo "<h3>✅ Data is CORRECT in database</h3>";
            echo "<p>Email value: <strong class='highlight'>$email</strong></p>";
            echo "<p><strong>If frontend still shows old value, it's browser cache!</strong></p>";
            echo "<h3>✅ SOLUTION:</h3>";
            echo "<ol style='margin: 10px 0 10px 20px; font-size: 16px;'>";
            echo "<li>Go to <a href='fonend/index.php' target='_blank'>Frontend</a></li>";
            echo "<li>Press <code>Ctrl + Shift + R</code> (hard refresh)</li>";
            echo "<li>Email should now show: <strong>$email</strong></li>";
            echo "</ol>";
            echo "</div>";
        }

        // ======================
        // ACTION BUTTONS
        // ======================
        echo "<div style='text-align: center; margin: 30px 0; padding: 20px; background: #f8f9fa; border-radius: 8px;'>";
        echo "<h3 style='margin-bottom: 20px;'>🚀 Quick Actions</h3>";
        echo "<a href='run_email_migration.php' class='btn'>🔄 Run Migration</a>";
        echo "<a href='fonend/index.php' class='btn' target='_blank'>🌐 View Frontend</a>";
        echo "<a href='admin/dashboard.php' class='btn' target='_blank'>⚙️ Admin Panel</a>";
        echo "</div>";

        $conn->close();
        ?>

    </div>
</body>
</html>
