<?php
// get_content.php
// Production: Disable error display, log errors instead
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

include 'db_config.php'; 

header('Content-Type: application/json');

// CORS: Whitelist specific origins instead of allowing all
$allowed_origins = [
    'http://localhost',
    'http://localhost/web8s',
    'http://127.0.0.1',
];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowed_origins)) {
    header("Access-Control-Allow-Origin: $origin");
} else {
    // Default to same-origin for security
    header('Access-Control-Allow-Origin: http://localhost');
}
header('Access-Control-Allow-Methods: GET');


// MERGE data from BOTH tables
// Priority: site_texts > content_pages (site_texts is the source of truth)

$data = [];

// 1. Load from content_pages (legacy)
$sql_legacy = "SELECT section_key as key_name, content_value, updated_by, updated_at FROM $content_table";
$result_legacy = $conn->query($sql_legacy);

if ($result_legacy && $result_legacy->num_rows > 0) {
    while($row = $result_legacy->fetch_assoc()) {
        $data[$row['key_name']] = $row['content_value'];
    }
}

// 2. Load from site_texts (PRIMARY - will override any conflicts)
$sql_texts = "SELECT text_key as key_name, text_value FROM site_texts";
$result_texts = $conn->query($sql_texts);

if ($result_texts && $result_texts->num_rows > 0) {
    while($row = $result_texts->fetch_assoc()) {
        // Override with site_texts data (this is the current value)
        $data[$row['key_name']] = $row['text_value'];
    }
}

closeConnection($conn);
http_response_code(200);

// Return wrapped format for admin panel compatibility
// Admin expects: {status: true, data: {...}}
echo json_encode(['status' => true, 'data' => $data]);
?>
