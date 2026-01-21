<?php
/**
 * Public Registration API
 * Handles user registration from public website forms (no authentication required)
 * 
 * This endpoint is specifically for public-facing registration forms on the website.
 * It does NOT require user authentication, unlike insert.php which requires login.
 */

// Headers for JSON API and CORS
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'message' => 'Chỉ chấp nhận phương thức POST'
    ]);
    exit();
}

// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "db_nhanluc";
$table_name = "user";

// Get input data - support both JSON and FormData
$data = null;

// Try to get JSON data first
$json_input = file_get_contents("php://input");
if (!empty($json_input)) {
    $data = json_decode($json_input, true);
}

// If no JSON, try FormData from $_POST
if (empty($data)) {
    $data = $_POST;
}

// Validate that we have data
if (empty($data)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Không có dữ liệu được gửi'
    ]);
    exit();
}

// Extract and validate required fields
$ho_ten = isset($data['ho_ten']) ? trim($data['ho_ten']) : '';
$nam_sinh = isset($data['nam_sinh']) ? trim($data['nam_sinh']) : '';
$dia_chi = isset($data['dia_chi']) ? trim($data['dia_chi']) : '';
$chuong_trinh = isset($data['chuong_trinh']) ? trim($data['chuong_trinh']) : '';
$quoc_gia = isset($data['quoc_gia']) ? trim($data['quoc_gia']) : '';
$sdt = isset($data['sdt']) ? trim($data['sdt']) : '';

// Validation
$errors = [];

if (empty($ho_ten) || strlen($ho_ten) < 2) {
    $errors[] = 'Họ tên phải có ít nhất 2 ký tự';
}

if (empty($nam_sinh) || !preg_match('/^\d{4}$/', $nam_sinh)) {
    $errors[] = 'Năm sinh không hợp lệ';
} else {
    $year = intval($nam_sinh);
    if ($year < 1950 || $year > date('Y')) {
        $errors[] = 'Năm sinh phải từ 1950 đến ' . date('Y');
    }
}

if (empty($dia_chi) || strlen($dia_chi) < 3) {
    $errors[] = 'Địa chỉ không hợp lệ';
}

if (empty($chuong_trinh)) {
    $errors[] = 'Vui lòng chọn chương trình quan tâm';
}

if (empty($sdt) || !preg_match('/^0\d{9,10}$/', $sdt)) {
    $errors[] = 'Số điện thoại phải bắt đầu bằng 0 và có 10-11 chữ số';
}

// If there are validation errors, return them
if (!empty($errors)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => implode('. ', $errors)
    ]);
    exit();
}

// Connect to database
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    error_log("Registration DB Connection failed: " . $conn->connect_error);
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Lỗi kết nối cơ sở dữ liệu. Vui lòng thử lại sau.'
    ]);
    exit();
}

// Set charset to UTF-8
$conn->set_charset("utf8mb4");

// Prepare INSERT statement
$stmt = $conn->prepare("INSERT INTO $table_name (ho_ten, nam_sinh, dia_chi, chuong_trinh, quoc_gia, sdt, ngay_nhan) VALUES (?, ?, ?, ?, ?, ?, NOW())");

if (!$stmt) {
    error_log("Registration prepare failed: " . $conn->error);
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Lỗi hệ thống. Vui lòng thử lại sau.'
    ]);
    $conn->close();
    exit();
}

// Bind parameters and execute
$stmt->bind_param("ssssss", $ho_ten, $nam_sinh, $dia_chi, $chuong_trinh, $quoc_gia, $sdt);

if ($stmt->execute()) {
    $new_id = $conn->insert_id;
    
    // Log successful registration
    error_log("New registration: ID=$new_id, Name=$ho_ten, Program=$chuong_trinh, Country=$quoc_gia");
    
    http_response_code(201);
    echo json_encode([
        'status' => 'success',
        'message' => 'Đăng ký thành công! Chúng tôi sẽ liên hệ với bạn sớm.',
        'id' => $new_id
    ]);
} else {
    error_log("Registration insert failed: " . $stmt->error);
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Không thể lưu thông tin đăng ký. Vui lòng thử lại sau.'
    ]);
}

// Clean up
$stmt->close();
$conn->close();
?>
