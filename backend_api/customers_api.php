<?php
/**
 * Customers API
 * CRUD operations for customer management - Merged Version
 */

// 1. Giữ nguyên đoạn đầu của file đầu tiên (Bảo mật & Import)
require_once __DIR__ . '/csrf_middleware.php';
require_once __DIR__ . '/bootstrap.php';

use App\Core\Response;
use App\Services\Auth;
use App\Services\Permission;
use App\Services\ActivityLogger;
use App\Core\InputValidator;

Response::setCorsHeaders();

$auth = Auth::getInstance();

// Kiểm tra đăng nhập
if (!$auth->check()) {
    Response::json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
}

$currentUser = $auth->user();
$currentUserId = $currentUser['id'];

// Kết nối database
require_once __DIR__ . '/db_config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    switch ($method) {
        case 'GET':
            if ($action === 'single' && isset($_GET['id'])) {
                getCustomer($conn, (int)$_GET['id']);
            } elseif ($action === 'list_trash') {
                // Thêm từ file 2
                getTrashCustomers($conn);
            } else {
                getCustomers($conn);
            }
            break;
            
        case 'POST':
            if ($action === 'bulk_soft_delete') {
                // Thêm từ file 2
                bulkSoftDeleteCustomer($conn, $currentUserId, $currentUser);
            } elseif ($action === 'permanent_delete') {
                // Thêm từ file 2
                permanentDeleteCustomer($conn, $currentUserId, $currentUser);
            } elseif ($action === 'restore') {
                // Thêm từ file 2
                restoreCustomer($conn, $currentUserId, $currentUser);
            } else {
                // Giữ logic file 1 (có truyền tham số user)
                createCustomer($conn, $currentUserId, $currentUser);
            }
            break;
            
        case 'PUT':
            updateCustomer($conn, $currentUserId, $currentUser);
            break;
            
        case 'DELETE':
            deleteCustomer($conn, $currentUserId, $currentUser);
            break;

        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
} catch (Exception $e) {
    error_log("Customer API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}


/**
 * Lấy danh sách khách hàng (Có lọc và phân trang)
 */
function getCustomers($conn)
{
    $where = ['c.deleted_at IS NULL'];
    $params = [];
    $types = '';

    if (!empty($_GET['search'])) {
        $search = '%' . trim($_GET['search']) . '%';
        $where[] = '(c.name LIKE ? OR c.phone LIKE ? OR c.email LIKE ? OR c.notes LIKE ?)';
        $params[] = $search; $params[] = $search; $params[] = $search; $params[] = $search;
        $types .= 'ssss';
    }

    if (!empty($_GET['finance_status'])) {
        $where[] = 'c.finance_status = ?';
        $params[] = $_GET['finance_status'];
        $types .=  's';
    }

    if (!empty($_GET['desired_program'])) {
        $where[] = 'c.desired_program LIKE ?';
        $params[] = '%' . $_GET['desired_program'] . '%';
        $types .= 's';
    }

    if (!empty($_GET['assigned_user_id'])) {
        $where[] = 'c.assigned_user_id = ?';
        $params[] = (int)$_GET['assigned_user_id'];
        $types .= 'i';
    }

    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;

    $whereClause = implode(' AND ', $where);

    // Đếm tổng số để phân trang
    $countSql = "SELECT COUNT(*) as total FROM customers c WHERE $whereClause";
    $stmt = $conn->prepare($countSql);
    if (!empty($params)) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $total = $stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();

    // Lấy dữ liệu
    $sql = "SELECT c.*, u.username as assigned_username 
            FROM customers c 
            LEFT JOIN admin_users u ON c.assigned_user_id = u.id 
            WHERE $whereClause 
            ORDER BY c.created_at DESC 
            LIMIT ? OFFSET ?";

    $selectParams = $params;
    $selectParams[] = $limit;
    $selectParams[] = $offset;
    $selectTypes = $types . 'ii';

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($selectTypes, ...$selectParams);
    $stmt->execute();
    $result = $stmt->get_result();

    $customers = [];
    while ($row = $result->fetch_assoc()) {
        if ($row['suitable_orders']) $row['suitable_orders'] = json_decode($row['suitable_orders'], true);
        $customers[] = $row;
    }

    echo json_encode([
        'success' => true,
        'data' => $customers,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => ceil($total / $limit)
        ]
    ]);
}

/**
 * Lấy chi tiết 1 khách hàng
 */
function getCustomer($conn, $id)
{
    $sql = "SELECT c.*, u.username as assigned_username 
            FROM customers c 
            LEFT JOIN admin_users u ON c.assigned_user_id = u.id 
            WHERE c.id = ? AND c.deleted_at IS NULL";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        if ($row['suitable_orders']) $row['suitable_orders'] = json_decode($row['suitable_orders'], true);
        echo json_encode(['success' => true, 'data' => $row]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy khách hàng']);
    }
}

/**
 * Thêm mới khách hàng
 */
function createCustomer($conn)
{
    $input = json_decode(file_get_contents('php://input'), true);
    if (empty($input['name'])) {
        Response::json(['success' => false, 'message' => 'Tên khách hàng là bắt buộc'], 400);
    }

    $sql = "INSERT INTO customers (name, age, phone, email, identification, finance_status, desired_program, suitable_orders, notes, assigned_user_id) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    $suitable_orders = isset($input['suitable_orders']) ? json_encode($input['suitable_orders']) : null;
    $assigned_id = $input['assigned_user_id'] ?? ($_SESSION['admin_id'] ?? null);

    $stmt->bind_param('sisssssssi', 
        $input['name'], $input['age'], $input['phone'], $input['email'], 
        $input['identification'], $input['finance_status'], $input['desired_program'], 
        $suitable_orders, $input['notes'], $assigned_id
    );

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Thêm thành công', 'id' => $conn->insert_id]);
    } else {
        throw new Exception('Lỗi khi lưu: ' . $stmt->error);
    }
}

/**
 * Cập nhật khách hàng
 */
function updateCustomer($conn)
{
    $input = json_decode(file_get_contents('php://input'), true);
    if (empty($input['id'])) Response::json(['success' => false, 'message' => 'ID là bắt buộc'], 400);

    $fields = []; $params = []; $types = '';
    $allowedFields = [
        'name' => 's', 'age' => 'i', 'phone' => 's', 'email' => 's', 
        'identification' => 's', 'finance_status' => 's', 'desired_program' => 's', 
        'notes' => 's', 'assigned_user_id' => 'i'
    ];

    foreach ($allowedFields as $field => $type) {
        if (isset($input[$field])) {
            $fields[] = "$field = ?"; $params[] = $input[$field]; $types .= $type;
        }
    }

    if (isset($input['suitable_orders'])) {
        $fields[] = 'suitable_orders = ?';
        $params[] = json_encode($input['suitable_orders']);
        $types .= 's';
    }

    $params[] = (int)$input['id'];
    $types .= 'i';

    $sql = "UPDATE customers SET " . implode(', ', $fields) . " WHERE id = ? AND deleted_at IS NULL";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Cập nhật thành công']);
    } else {
        throw new Exception('Lỗi cập nhật: ' . $stmt->error);
    }
}

/**
 * Xóa tạm (vào thùng rác)
 */
function deleteCustomer($conn)
{
    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? $_GET['id'] ?? null;

    $sql = "UPDATE customers SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();
    echo json_encode(['success' => true, 'message' => 'Đã chuyển vào thùng rác']);
}

/**
 * Danh sách thùng rác
 */
function getTrashCustomers($conn) {
    $sql = "SELECT id, name, deleted_at FROM customers WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC";
    $result = $conn->query($sql);
    $trash = [];
    while ($row = $result->fetch_assoc()) $trash[] = $row;
    echo json_encode(['success' => true, 'data' => $trash]);
}
/**
 * Xóa tạm hàng loạt
 */
function bulkSoftDeleteCustomer($conn)
{
    $input = json_decode(file_get_contents('php://input'), true);
    $ids = $input['ids'] ?? [];
    if (empty($ids)) return;

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "UPDATE customers SET deleted_at = CURRENT_TIMESTAMP WHERE id IN ($placeholders)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    $stmt->execute();
    echo json_encode(['success' => true, 'message' => 'Đã xóa hàng loạt']);
}

/**
 * Xóa vĩnh viễn
 */
function permanentDeleteCustomer($conn, $currentUserId, $currentUser) {
    $input = json_decode(file_get_contents('php://input'), true);
    $ids = $input['ids'] ?? [];
    if (empty($ids)) return;

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "DELETE FROM customers WHERE id IN ($placeholders) AND deleted_at IS NOT NULL";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    
    if ($stmt->execute()) {
        ActivityLogger::getInstance()->log($currentUserId, $currentUser['username'], 'Xóa vĩnh viễn khách hàng: ' . implode(',', $ids));
        echo json_encode(['success' => true, 'message' => 'Đã xóa vĩnh viễn']);
    }
}
/**
 * Khôi phục từ thùng rác
 */
function restoreCustomer($conn, $currentUserId, $currentUser) {
    $input = json_decode(file_get_contents('php://input'), true);
    $ids = $input['ids'] ?? (isset($input['id']) ? [$input['id']] : []);
    
    if (empty($ids)) return;

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "UPDATE customers SET deleted_at = NULL WHERE id IN ($placeholders)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    
    if ($stmt->execute()) {
        // Ghi log theo style của file 1
        foreach ($ids as $id) {
            ActivityLogger::getInstance()->log($currentUserId, $currentUser['username'], 'Khôi phục khách hàng ID: ' . $id);
        }
        echo json_encode(['success' => true, 'message' => 'Đã khôi phục thành công']);
    }
}