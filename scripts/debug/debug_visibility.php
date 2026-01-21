<?php
// Debug visibility check for nhat.php
include_once 'fonend/includes/content_helper.php';

echo "<h2>Debug: Section Visibility for nhat.php</h2>";

// Test the function directly
$is_visible = is_section_visible('nhat', 0);
echo "<p><strong>is_section_visible('nhat', 0) returns:</strong> " . ($is_visible ? 'TRUE (visible)' : 'FALSE (hidden)') . "</p>";

// Check the raw value
$key = 'nhat_section_0_visible';
$value = get_content($key, 'NOT_SET');
echo "<p><strong>Raw database value for '$key':</strong> '" . htmlspecialchars($value) . "'</p>";

// Check all nhat visibility keys
echo "<h3>All nhat section visibility keys:</h3>";
echo "<ul>";
for ($i = 0; $i < 10; $i++) {
    $key = "nhat_section_{$i}_visible";
    $val = get_content($key, 'NOT_SET');
    if ($val !== 'NOT_SET') {
        $visible = is_section_visible('nhat', $i);
        echo "<li><strong>$key:</strong> '$val' → " . ($visible ? 'VISIBLE' : 'HIDDEN') . "</li>";
    }
}
echo "</ul>";

// Show all content cache
global $cms_content_cache;
echo "<h3>All CMS Content (filtered for 'nhat'):</h3>";
echo "<ul>";
foreach ($cms_content_cache as $k => $v) {
    if (strpos($k, 'nhat') === 0) {
        echo "<li><strong>$k:</strong> " . htmlspecialchars(substr($v, 0, 100)) . (strlen($v) > 100 ? '...' : '') . "</li>";
    }
}
echo "</ul>";
?>
