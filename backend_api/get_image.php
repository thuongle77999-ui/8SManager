<?php
// get_image.php
require_once __DIR__ . '/db_config.php'; // For config if needed

$name = $_GET['name'] ?? '';

// Sanitize
$name = basename($name);

if (!$name) {
    http_response_code(400);
    exit;
}

$targetDir = __DIR__ . '/../storage/uploads/images/';
$path = $targetDir . $name;

if (file_exists($path)) {
    // Detect mime type
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $mime = 'image/jpeg';
    if ($ext == 'png') $mime = 'image/png';
    if ($ext == 'gif') $mime = 'image/gif';
    if ($ext == 'webp') $mime = 'image/webp';
    
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
} else {
    http_response_code(404);
    echo "File not found";
}
?>
