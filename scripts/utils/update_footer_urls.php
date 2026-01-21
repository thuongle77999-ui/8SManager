<?php
require_once __DIR__ . '/backend_api/db_config.php';

echo "<h2>Updating Footer URLs</h2>\n\n";

$updates = [
    ['key' => 'global_privacy_url', 'value' => 'chinh-sach-bao-mat.php'],
    ['key' => 'global_terms_url', 'value' => 'dieu-khoan-su-dung.php']
];

foreach ($updates as $update) {
    $stmt = $conn->prepare("UPDATE site_texts SET text_value = ? WHERE text_key = ?");
    $stmt->bind_param("ss", $update['value'], $update['key']);
    
    if ($stmt->execute()) {
        echo "✓ Updated {$update['key']} = {$update['value']}<br>\n";
    } else {
        echo "✗ Error updating {$update['key']}: " . $stmt->error . "<br>\n";
    }
    
    $stmt->close();
}

echo "\n<h3 style='color: green;'>✅ Done!</h3>";
echo "<p>Footer links now point to:</p>";
echo "<ul>";
echo "<li><a href='fonend/chinh-sach-bao-mat.php' target='_blank'>Chính sách bảo mật</a></li>";
echo "<li><a href='fonend/dieu-khoan-su-dung.php' target='_blank'>Điều khoản sử dụng</a></li>";
echo "</ul>";

$conn->close();
?>
