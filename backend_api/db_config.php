<?php
// Database Configuration
// Load environment variables
require_once __DIR__ . '/env_loader.php';

$servername = EnvLoader::get('DB_HOST', 'localhost');
$username = EnvLoader::get('DB_USER', 'root');       
$password = EnvLoader::get('DB_PASS', '');           
$dbname = EnvLoader::get('DB_NAME', 'db_nhanluc');   

// ⭐ Biến tên bảng nội dung cần được định nghĩa ở đây ⭐
$content_table = "content_pages"; 
// Biến tên bảng người dùng (nếu có)
$user_table = "user"; 

// Khởi tạo kết nối
$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    // Nếu lỗi kết nối, KHÔNG gán $conn
    // Nếu kết nối thành công, $conn sẽ là đối tượng mysqli.
    error_log("Database connection failed: " . $conn->connect_error);
    http_response_code(500); 
    die(json_encode(array("message" => "Lỗi kết nối Database.", "status" => false)));
}

// Hàm giải phóng kết nối (Không bắt buộc phải đóng ở đây nếu bạn muốn dùng tiếp)
function closeConnection($conn, $stmt = null) {
    if ($stmt) {
        $stmt->close();
    }
    if ($conn) {
        $conn->close();
    }
}
?>