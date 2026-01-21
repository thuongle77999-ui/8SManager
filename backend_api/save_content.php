<?php
// save_content.php
require_once __DIR__ . '/../autoloader.php';
include 'db_config.php'; 

use App\Services\Auth;
use App\Services\ActivityLogger;

// Start session first (required for Auth)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check authentication
$auth = Auth::getInstance();
if (!$auth->check()) {
    http_response_code(401);
    echo json_encode(array("message" => "Unauthorized", "status" => false));
    exit();
}

$currentUser = $auth->user();

header('Content-Type: application/json');

// CORS: Whitelist specific origins
$allowed_origins = ['http://localhost', 'http://localhost/web8s', 'http://127.0.0.1'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowed_origins)) {
    header("Access-Control-Allow-Origin: $origin");
} else {
    header('Access-Control-Allow-Origin: http://localhost');
}
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$data = json_decode(file_get_contents("php://input"), true);
$section_key = $data['section_key'] ?? null;
$content_value = $data['content_value'] ?? ''; // Cho phép nội dung rỗng
$username = $currentUser['username'] ?? 'unknown';

if (empty($section_key)) {
    http_response_code(400); 
    echo json_encode(array("message" => "Thiếu key nội dung để cập nhật.", "status" => false));
    closeConnection($conn);
    exit();
}

// UPSERT to content_pages (legacy table, for backward compatibility)
$sql_legacy = "INSERT INTO $content_table (section_key, content_value, updated_by, updated_at) 
        VALUES (?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE content_value = ?, updated_by = ?, updated_at = NOW()";

$stmt_legacy = $conn->prepare($sql_legacy);
$stmt_legacy->bind_param("sssss", $section_key, $content_value, $username, $content_value, $username);

// UPSERT to site_texts (PRIMARY table that frontend loads from)
$sql_texts = "INSERT INTO site_texts (text_key, text_value, updated_at) 
        VALUES (?, ?, NOW())
        ON DUPLICATE KEY UPDATE text_value = ?, updated_at = NOW()";

$stmt_texts = $conn->prepare($sql_texts);
$stmt_texts->bind_param("sss", $section_key, $content_value, $content_value);

// Execute BOTH queries
$success_legacy = $stmt_legacy->execute();
$success_texts = $stmt_texts->execute();

if ($success_legacy || $success_texts) {
    // Log activity
    ActivityLogger::getInstance()->logUpdate(
        $currentUser['id'],
        $currentUser['username'],
        $currentUser['role'],
        'cms_content',
        null,
        "Cập nhật CMS: {$section_key}"
    );
    
    http_response_code(200);
    echo json_encode(array(
        "message" => "Cập nhật nội dung Key '$section_key' thành công (cả 2 bảng).", 
        "status" => true,
        "updated_by" => $username,
        "updated_at" => date('Y-m-d H:i:s'),
        "saved_to" => [
            "content_pages" => $success_legacy,
            "site_texts" => $success_texts
        ]
    ));
} else {
    http_response_code(500);
    echo json_encode(array(
        "message" => "Lỗi khi lưu: " . $stmt_legacy->error . " | " . $stmt_texts->error, 
        "status" => false
    ));
}

// Close both statements
$stmt_legacy->close();
$stmt_texts->close();
?>