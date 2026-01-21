<?php
/**
 * Debug Orders API
 * Kiểm tra tại sao lưu đơn hàng bị lỗi trên server
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/backend_api/bootstrap.php';
require_once __DIR__ . '/backend_api/db_config.php';

echo "<h2>Debug Orders API</h2>";

// 1. Kiểm tra bảng orders tồn tại
echo "<h3>1. Kiểm tra bảng orders</h3>";
$result = $conn->query("SHOW TABLES LIKE 'orders'");
if ($result && $result->num_rows > 0) {
    echo "✅ Bảng orders tồn tại<br>";
} else {
    echo "❌ Bảng orders KHÔNG tồn tại!<br>";
    exit;
}

// 2. Kiểm tra cấu trúc bảng
echo "<h3>2. Cấu trúc bảng orders</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Default</th></tr>";
$result = $conn->query("DESCRIBE orders");
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$row['Field']}</td>";
    echo "<td>{$row['Type']}</td>";
    echo "<td>{$row['Null']}</td>";
    echo "<td>{$row['Default']}</td>";
    echo "</tr>";
}
echo "</table>";

// 3. Test insert
echo "<h3>3. Test INSERT</h3>";
$testName = "TEST_" . time();
$sql = "INSERT INTO orders (order_name, description, status, assigned_user_id) VALUES (?, ?, 'pending', 1)";
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    echo "❌ Lỗi prepare: " . $conn->error . "<br>";
} else {
    $desc = "Test order from debug script";
    $stmt->bind_param('ss', $testName, $desc);
    
    if ($stmt->execute()) {
        $insertId = $conn->insert_id;
        echo "✅ INSERT thành công! ID: $insertId<br>";
        
        // Delete test record
        $conn->query("DELETE FROM orders WHERE id = $insertId");
        echo "✅ Đã xóa bản ghi test<br>";
    } else {
        echo "❌ Lỗi INSERT: " . $stmt->error . "<br>";
    }
}

// 4. Kiểm tra Auth
echo "<h3>4. Kiểm tra Auth Service</h3>";
try {
    $auth = \App\Services\Auth::getInstance();
    if ($auth->check()) {
        $user = $auth->user();
        echo "✅ User đã đăng nhập: {$user['username']} (Role: {$user['role']})<br>";
    } else {
        echo "⚠️ Chưa đăng nhập (Session không tồn tại hoặc hết hạn)<br>";
        echo "Đây có thể là nguyên nhân lỗi nếu bạn gọi API mà session đã hết hạn<br>";
    }
} catch (Exception $e) {
    echo "❌ Lỗi Auth: " . $e->getMessage() . "<br>";
}

// 5. Kiểm tra CSRF token
echo "<h3>5. Kiểm tra CSRF</h3>";
try {
    $csrf = new \App\Core\CSRF();
    $token = $csrf->getToken();
    echo "✅ CSRF Token: " . substr($token, 0, 20) . "...<br>";
} catch (Exception $e) {
    echo "❌ Lỗi CSRF: " . $e->getMessage() . "<br>";
}

// 6. Kiểm tra ActivityLogger
echo "<h3>6. Kiểm tra ActivityLogger</h3>";
try {
    $logger = \App\Services\ActivityLogger::getInstance();
    echo "✅ ActivityLogger khởi tạo thành công<br>";
} catch (Exception $e) {
    echo "❌ Lỗi ActivityLogger: " . $e->getMessage() . "<br>";
}

echo "<h3>Kết luận</h3>";
echo "Nếu tất cả các mục trên đều ✅, lỗi có thể do:<br>";
echo "- Session hết hạn khi gọi API<br>";
echo "- CSRF token không hợp lệ<br>";
echo "- Lỗi JavaScript phía frontend<br>";
echo "<br>Hãy kiểm tra Console (F12) khi lưu đơn hàng để xem chi tiết lỗi.";
?>
