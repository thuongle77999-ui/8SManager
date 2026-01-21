<?php
/**
 * Add Privacy Policy and Terms of Use keys to CMS
 * Run this once to add the required keys to site_texts table
 */

require_once __DIR__ . '/backend_api/db_config.php';

$keys = [
    [
        'text_key' => 'global_privacy_text',
        'text_value' => 'Chính sách bảo mật',
        'text_type' => 'paragraph',
        'section' => 'footer',
        'page' => 'global'
    ],
    [
        'text_key' => 'global_privacy_url',
        'text_value' => '#',
        'text_type' => 'paragraph',
        'section' => 'footer',
        'page' => 'global'
    ],
    [
        'text_key' => 'global_terms_text',
        'text_value' => 'Điều khoản sử dụng',
        'text_type' => 'paragraph',
        'section' => 'footer',
        'page' => 'global'
    ],
    [
        'text_key' => 'global_terms_url',
        'text_value' => '#',
        'text_type' => 'paragraph',
        'section' => 'footer',
        'page' => 'global'
    ]
];

echo "Adding Privacy Policy and Terms keys to CMS...\n\n";

foreach ($keys as $key) {
    $stmt = $conn->prepare("INSERT INTO site_texts (text_key, text_value, text_type, section, page) 
                            VALUES (?, ?, ?, ?, ?) 
                            ON DUPLICATE KEY UPDATE text_value = VALUES(text_value)");
    
    $stmt->bind_param("sssss", 
        $key['text_key'], 
        $key['text_value'], 
        $key['text_type'], 
        $key['section'], 
        $key['page']
    );
    
    if ($stmt->execute()) {
        echo "✓ Added/Updated: {$key['text_key']}\n";
    } else {
        echo "✗ Error: {$key['text_key']} - " . $stmt->error . "\n";
    }
    
    $stmt->close();
}

echo "\n✅ Done! Now you can edit these in Admin → Quản lý nội dung → Chỉnh sửa trực quan\n";
echo "Keys added:\n";
echo "- global_privacy_text (text)\n";
echo "- global_privacy_url (URL)\n";
echo "- global_terms_text (text)\n";
echo "- global_terms_url (URL)\n";

$conn->close();
?>
