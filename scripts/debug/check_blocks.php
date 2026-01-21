<?php
require __DIR__ . '/backend_api/config.php';
$r = $conn->query('SELECT id, page_key, title, is_active FROM content_blocks ORDER BY page_key, block_order');
if ($r) {
    while($row = $r->fetch_assoc()) { 
        echo json_encode($row) . "\n"; 
    }
} else {
    echo "Error: " . $conn->error;
}
?>
