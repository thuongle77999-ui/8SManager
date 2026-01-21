<?php
use App\Core\Response;
use App\Services\Auth;
use App\Services\Permission;
use App\Services\ActivityLogger;

// backend_api/news_api.php - Phiên bản Fix Lỗi Loading

// 1. Cho phép truy cập từ mọi nguồn (CORS)
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');

// 2. Chặn lỗi HTML làm hỏng JSON
ini_set('display_errors', 0);
error_reporting(E_ALL);

// 3. Kết nối Database
require_once 'db_config.php';
require_once __DIR__ . '/bootstrap.php'; // Include autoloader

// Kiểm tra kết nối
if (!isset($conn) || $conn->connect_error) {
    echo json_encode(['status' => false, 'message' => 'Lỗi kết nối DB: ' . ($conn->connect_error ?? 'Không xác định')]);
    exit;
}

// 4. Khởi động Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Lấy thông tin người dùng hiện tại cho ActivityLogger
try {
    $auth = Auth::getInstance();
    $currentUser = $auth->user();
} catch (Exception $e) {
    $currentUser = null;
    error_log("News API Auth Error: " . $e->getMessage());
}

$currentUserId = $currentUser['id'] ?? 0;
$currentUsername = $currentUser['username'] ?? 'Guest';
$currentRole = $currentUser['role'] ?? 'guest';


// --- HÀM GHI LOG (Tạm đóng để test chức năng chính trước) ---
function writeLogToDB($conn, $action, $details) {
    // Tạm thời return để tránh lỗi log làm treo trang
    return; 
    
    /*
    $userId = $_SESSION['user_id'] ?? 0;
    $username = $_SESSION['username'] ?? 'Hệ thống';
    $role = $_SESSION['role'] ?? 'unknown';
    $ip = $_SERVER['REMOTE_ADDR'];
    $sql = "INSERT INTO activity_logs (user_id, username, role, action, details, ip_address, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("isssss", $userId, $username, $role, $action, $details, $ip);
        $stmt->execute();
        $stmt->close();
    }
    */
}

// 5. Xử lý Request
$method = $_SERVER['REQUEST_METHOD'];
$inputData = json_decode(file_get_contents("php://input"), true);

try {
    switch ($method) {
        case 'GET':
            getNews();
            break;
        case 'POST':
            if (isset($inputData['action']) && $inputData['action'] === 'restore') {
                restoreNews($inputData);
            } else {
                createNews($inputData);
            }
            break;
        case 'PUT':
            updateNews($inputData);
            break;
        case 'DELETE':
            deleteNews($inputData);
            break;
        default:
            echo json_encode(['status' => false, 'message' => 'Method not allowed']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['status' => false, 'message' => 'Lỗi Server: ' . $e->getMessage()]);
}

// --- CÁC HÀM CHỨC NĂNG ---

function getNews() {
    global $conn;
    
    $id = isset($_GET['id']) ? intval($_GET['id']) : null;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 100;
    $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
    $featured = isset($_GET['featured']) ? intval($_GET['featured']) : null;
    $category = isset($_GET['category']) ? $_GET['category'] : null;
    
    // Lấy tham số trash (0: tin thường, 1: thùng rác)
    $isTrash = isset($_GET['trash']) && $_GET['trash'] == '1' ? 1 : 0;

    if ($id) {
        $stmt = $conn->prepare("SELECT * FROM news WHERE id = ?");
        $stmt->bind_param("i", $id);
    } else {
        $sql = "SELECT * FROM news WHERE 1=1";
        $types = "";
        $params = [];

        // Trash filter
        if ($isTrash == 1) {
            $sql .= " AND is_delete = 1";
        } else {
            $sql .= " AND (is_delete = 0 OR is_delete IS NULL)";
        }

        // Featured filter
        if ($featured !== null) {
            $sql .= " AND is_featured = ?";
            $types .= "i";
            $params[] = $featured;
        }

        // Category filter (optional but good for future)
        if ($category) {
            $sql .= " AND category = ?";
            $types .= "s";
            $params[] = $category;
        }

        $sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $types .= "ii";
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $conn->prepare($sql);
        if ($types) {
            $stmt->bind_param($types, ...$params);
        }
    }

    if ($stmt->execute()) {
        $result = $stmt->get_result();
        $news = [];
        while ($row = $result->fetch_assoc()) {
            $news[] = $row;
        }
        
        if ($id) {
            echo json_encode(!empty($news) ? $news[0] : null);
        } else {
             // Check if meta data is requested
             if (isset($_GET['return_meta']) && $_GET['return_meta'] == '1') {
                 // Get total count for pagination
                 $countSql = "SELECT COUNT(*) as total FROM news WHERE 1=1";
                 if ($isTrash == 1) $countSql .= " AND is_delete = 1";
                 else $countSql .= " AND (is_delete = 0 OR is_delete IS NULL)";
                 
                 if ($featured !== null) $countSql .= " AND is_featured = $featured";
                 if ($category) $countSql .= " AND category = '$category'";
                 
                 $countResult = $conn->query($countSql);
                 $total = $countResult->fetch_assoc()['total'];
                 
                 echo json_encode(['data' => $news, 'total' => (int)$total]);
             } else {
                 echo json_encode($news);
             }
        }
    } else {
        echo json_encode(['status' => false, 'message' => 'Lỗi truy vấn SQL: ' . $stmt->error]);
    }
    $stmt->close();
}

function createNews($data) {
    global $conn, $currentUserId, $currentUsername, $currentRole;
    
    if (empty($data['title'])) {
        echo json_encode(['status' => false, 'message' => 'Tiêu đề trống']);
        return;
    }

    $title = $data['title'];
    $slug = !empty($data['slug']) ? $data['slug'] : createSlug($title);
    $excerpt = $data['excerpt'] ?? '';
    $content = $data['content'] ?? '';
    $image_url = $data['image_url'] ?? '';
    $category = $data['category'] ?? 'tin-tuc';
    $is_featured = !empty($data['is_featured']) ? 1 : 0;
    $status = 'published';
    $is_delete = 0;

    $sql = "INSERT INTO news (title, slug, excerpt, content, image_url, category, is_featured, status, is_delete, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ssssssisi", $title, $slug, $excerpt, $content, $image_url, $category, $is_featured, $status, $is_delete);
        if ($stmt->execute()) {
            $newId = $stmt->insert_id;
            
            // Log activity
            ActivityLogger::getInstance()->logCreate(
                $currentUserId,
                $currentUsername,
                $currentRole,
                'news',
                $newId,
                "Tạo tin tức: $title"
            );
            
            echo json_encode(['status' => true, 'message' => 'Thêm thành công', 'id' => $newId]);
        } else {
            echo json_encode(['status' => false, 'message' => 'Lỗi SQL: ' . $stmt->error]);
        }
        $stmt->close();
    } else {
        echo json_encode(['status' => false, 'message' => 'Lỗi SQL Prepare']);
    }
}

function updateNews($data) {
    global $conn, $currentUserId, $currentUsername, $currentRole;
    $id = intval($data['id'] ?? 0);
    
    if ($id <= 0) {
        echo json_encode(['status' => false, 'message' => 'Thiếu ID']);
        return;
    }

    $title = $data['title'];
    $slug = createSlug($title);
    $excerpt = $data['excerpt'] ?? '';
    $content = $data['content'] ?? '';
    $image_url = $data['image_url'] ?? '';
    $category = $data['category'] ?? 'tin-tuc';
    $is_featured = !empty($data['is_featured']) ? 1 : 0;

    $sql = "UPDATE news SET title=?, slug=?, excerpt=?, content=?, image_url=?, category=?, is_featured=? WHERE id=?";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ssssssii", $title, $slug, $excerpt, $content, $image_url, $category, $is_featured, $id);
        if ($stmt->execute()) {
            // Log activity
            ActivityLogger::getInstance()->logUpdate(
                $currentUserId,
                $currentUsername,
                $currentRole,
                'news',
                $id,
                "Cập nhật tin tức ID: $id - Tiêu đề: $title"
            );
            echo json_encode(['status' => true, 'message' => 'Cập nhật thành công']);
        } else {
            echo json_encode(['status' => false, 'message' => 'Lỗi SQL: ' . $stmt->error]);
        }
        $stmt->close();
    }
}

function deleteNews($data) {
    global $conn, $currentUserId, $currentUsername, $currentRole;
    $id = intval($data['id'] ?? 0);
    $type = $data['type'] ?? 'soft_delete'; 

    if ($id <= 0) {
        echo json_encode(['status' => false, 'message' => 'ID không hợp lệ']);
        return;
    }

    if ($type === 'force_delete') {
        $sql = "DELETE FROM news WHERE id = ?";
        $msg = "Đã xóa vĩnh viễn";
    } else {
        $sql = "UPDATE news SET is_delete = 1 WHERE id = ?";
        $msg = "Đã vào thùng rác";
    }

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            // Log activity
            ActivityLogger::getInstance()->logDelete(
                $currentUserId,
                $currentUsername,
                $currentRole,
                'news',
                $id,
                "Xóa tin tức ID: $id ($type)"
            );
            echo json_encode(['status' => true, 'message' => $msg]);
        } else {
            echo json_encode(['status' => false, 'message' => 'Lỗi SQL: ' . $stmt->error]);
        }
        $stmt->close();
    }
}

function restoreNews($data) {
    global $conn, $currentUserId, $currentUsername, $currentRole;
    $id = intval($data['id'] ?? 0);
    
    $stmt = $conn->prepare("UPDATE news SET is_delete = 0 WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        // Log activity
        ActivityLogger::getInstance()->logUpdate(
            $currentUserId,
            $currentUsername,
            $currentRole,
            'news',
            $id,
            "Khôi phục tin tức ID: $id"
        );
        echo json_encode(['status' => true, 'message' => 'Khôi phục thành công']);
    } else {
        echo json_encode(['status' => false, 'message' => 'Lỗi SQL: ' . $stmt->error]);
    }
    $stmt->close();
}

function createSlug($str) {
    $str = trim(mb_strtolower($str));
    $str = preg_replace('/(à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ)/', 'a', $str);
    $str = preg_replace('/(è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ)/', 'e', $str);
    $str = preg_replace('/(ì|í|ị|ỉ|ĩ)/', 'i', $str);
    $str = preg_replace('/(ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ)/', 'o', $str);
    $str = preg_replace('/(ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ)/', 'u', $str);
    $str = preg_replace('/(ỳ|ý|ỵ|ỷ|ỹ)/', 'y', $str);
    $str = preg_replace('/(đ)/', 'd', $str);
    $str = preg_replace('/[^a-z0-9-\s]/', '', $str);
    $str = preg_replace('/([\s]+)/', '-', $str);
    return $str;
}
?>