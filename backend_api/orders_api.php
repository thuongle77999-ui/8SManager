<?php

/**
 * Orders API
 * CRUD operations for order management
 */

// CSRF Protection
require_once __DIR__ . '/csrf_middleware.php';
require_once __DIR__ . '/bootstrap.php';

use App\Core\Response;
use App\Services\Auth;

Response::setCorsHeaders();

$auth = Auth::getInstance();

// Check authentication
if (!$auth->check()) {
    Response::json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
}

$currentUser = $auth->user();
$currentUserId = $currentUser['id'] ?? null;

// Get database connection
require_once __DIR__ . '/db_config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    switch ($method) {
        case 'GET':
            if ($action === 'list_trash') {
                getTrashOrders($conn);
            } elseif (isset($_GET['id'])) {
                // Thêm dòng này để lấy chi tiết 1 đơn hàng khi có ID
                getOrder($conn, $_GET['id']);
            } else {
                getOrders($conn);
            }
            break;
        case 'POST':
            if ($action === 'bulk_soft_delete') {
                bulkSoftDeleteOrders($conn); // Hàm xử lý xóa tạm
            } elseif ($action === 'restore') {
                restoreOrders($conn); // Hàm khôi phục đơn hàng
            } elseif ($action === 'permanent_delete') {
                permanentDeleteOrders($conn); // Hàm xóa vĩnh viễn
            } else {
                createOrder($conn);
            }
            break;
        case 'PUT':
            updateOrder($conn);
            break;
        case 'DELETE':
            deleteOrder($conn);
            break;
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

/**
 * Get all orders with optional filters
 */
function getOrders($conn)
{
    $where = ['o.deleted_at IS NULL'];
    $params = [];
    $types = '';

    // Search filter
    if (!empty($_GET['search'])) {
        $search = '%' . $_GET['search'] . '%';
        $where[] = '(o.order_name LIKE ? OR o.description LIKE ?)';
        $params[] = $search;
        $params[] = $search;
        $types .= 'ss';
    }

    // Status filter
    if (!empty($_GET['status'])) {
        $where[] = 'o.status = ?';
        $params[] = $_GET['status'];
        $types .= 's';
    }

    // Program type filter
    if (!empty($_GET['program_type'])) {
        $where[] = 'o.program_type = ?';
        $params[] = $_GET['program_type'];
        $types .= 's';
    }

    // Country filter
    if (!empty($_GET['country'])) {
        $where[] = 'o.country = ?';
        $params[] = $_GET['country'];
        $types .= 's';
    }

    // Customer filter
    if (!empty($_GET['customer_id'])) {
        $where[] = 'o.customer_id = ?';
        $params[] = (int)$_GET['customer_id'];
        $types .= 'i';
    }

    // Assigned user filter
    if (!empty($_GET['assigned_user_id'])) {
        $where[] = 'o.assigned_user_id = ?';
        $params[] = (int)$_GET['assigned_user_id'];
        $types .= 'i';
    }

    // Pagination
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;

    $whereClause = implode(' AND ', $where);

    // Get total count
    $countSql = "SELECT COUNT(*) as total FROM orders o WHERE $whereClause";
    $stmt = $conn->prepare($countSql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $totalResult = $stmt->get_result()->fetch_assoc();
    $total = $totalResult['total'];

    // Get orders with customer info
    $sql = "SELECT o.*, c.name as customer_name, c.phone as customer_phone, u.username as assigned_username 
            FROM orders o 
            LEFT JOIN customers c ON o.customer_id = c.id 
            LEFT JOIN admin_users u ON o.assigned_user_id = u.id 
            WHERE $whereClause 
            ORDER BY o.created_at DESC 
            LIMIT ? OFFSET ?";

    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';

    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $orders = [];
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }

    echo json_encode([
        'success' => true,
        'data' => $orders,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => ceil($total / $limit)
        ]
    ]);
}

/**
 * Get single order by ID
 */
function getOrder($conn, $id)
{
    $sql = "SELECT o.*, c.name as customer_name, c.phone as customer_phone, u.username as assigned_username 
            FROM orders o 
            LEFT JOIN customers c ON o.customer_id = c.id 
            LEFT JOIN admin_users u ON o.assigned_user_id = u.id 
            WHERE o.id = ? AND o.deleted_at IS NULL";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        echo json_encode(['success' => true, 'data' => $row]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Order not found']);
    }
}

/**
 * Get order statistics
 */
function getOrderStats($conn)
{
    $sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
            FROM orders 
            WHERE deleted_at IS NULL";

    $result = $conn->query($sql);
    $stats = $result->fetch_assoc();

    echo json_encode(['success' => true, 'data' => $stats]);
}

/**
 * Create new order
 */
function createOrder($conn)
{
    global $currentUserId; // Access global variable
    $input = json_decode(file_get_contents('php://input'), true);

    if (empty($input['order_name'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Order name is required']);
        return;
    }

    $sql = "INSERT INTO orders (order_name, description, customer_id, status, requirements, program_type, country, salary_range, age_range, identification_requirements, assigned_user_id, image_url) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,?)";

    $stmt = $conn->prepare($sql);

    // Error handling: Check if prepare() failed
    if ($stmt === false) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        return;
    }

    $order_name = $input['order_name'];
    $description = $input['description'] ?? null;
    $customer_id = $input['customer_id'] ?? null;
    $status = $input['status'] ?? 'pending';
    $requirements = $input['requirements'] ?? null;
    $program_type = $input['program_type'] ?? null;
    $country = $input['country'] ?? null;
    $salary_range = $input['salary_range'] ?? null;
    $age_range = $input['age_range'] ?? null;
    $identification_requirements = $input['identification_requirements'] ?? null;
    $assigned_user_id = $input['assigned_user_id'] ?? $currentUserId;
    $image_url = $input['image_url'] ?? null;


    $stmt->bind_param(
        'ssisssssssis',
        $order_name,
        $description,
        $customer_id,
        $status,
        $requirements,
        $program_type,
        $country,
        $salary_range,
        $age_range,
        $identification_requirements,
        $assigned_user_id,
        $image_url
    );

    if ($stmt->execute()) {
        $insertId = $conn->insert_id;
        echo json_encode([
            'success' => true,
            'message' => 'Thêm đơn hàng thành công',
            'id' => $insertId
        ]);
    } else {
        throw new Exception('Failed to create order: ' . $stmt->error);
    }
}

/**
 * Update order
 */
function updateOrder($conn)
{
    $input = json_decode(file_get_contents('php://input'), true);

    if (empty($input['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID is required']);
        return;
    }

    $fields = [];
    $params = [];
    $types = '';

    $allowedFields = [
        'order_name' => 's',
        'description' => 's',
        'customer_id' => 'i',
        'status' => 's',
        'requirements' => 's',
        'program_type' => 's',
        'country' => 's',
        'salary_range' => 's',
        'age_range' => 's',
        'identification_requirements' => 's',
        'assigned_user_id' => 'i',
        'image_url' => 's'
    ];

    foreach ($allowedFields as $field => $type) {
        if (isset($input[$field])) {
            $fields[] = "$field = ?";
            $params[] = $input[$field];
            $types .= $type;
        }
    }

    if (empty($fields)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No fields to update']);
        return;
    }

    $params[] = (int)$input['id'];
    $types .= 'i';

    $sql = "UPDATE orders SET " . implode(', ', $fields) . " WHERE id = ? AND deleted_at IS NULL";
    $stmt = $conn->prepare($sql);

    // Error handling: Check if prepare() failed
    if ($stmt === false) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        return;
    }

    $stmt->bind_param($types, ...$params);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Cập nhật đơn hàng thành công']);
    } else {
        throw new Exception('Failed to update order: ' . $stmt->error);
    }
}

/**
 * Soft delete order
 */
function deleteOrder($conn)
{
    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? $_GET['id'] ?? null;

    if (empty($id)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID is required']);
        return;
    }

    $sql = "UPDATE orders SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?";
    $stmt = $conn->prepare($sql);

    // Error handling: Check if prepare() failed
    if ($stmt === false) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        return;
    }

    $stmt->bind_param('i', $id);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Xóa đơn hàng thành công']);
    } else {
        throw new Exception('Failed to delete order: ' . $stmt->error);
    }
}
/**
 * Xóa tạm đơn hàng (Đưa vào thùng rác)
 */
function bulkSoftDeleteOrders($conn)
{
    $input = json_decode(file_get_contents('php://input'), true);
    $ids = $input['ids'] ?? [];
    if (empty($ids)) {
        echo json_encode(['success' => false, 'message' => 'Không có ID nào được chọn']);
        return;
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "UPDATE orders SET deleted_at = CURRENT_TIMESTAMP WHERE id IN ($placeholders)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Đã chuyển ' . $stmt->affected_rows . ' đơn hàng vào thùng rác']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Lỗi: ' . $conn->error]);
    }
}
/**
 * Lấy danh sách đơn hàng trong thùng rác
 */
function getTrashOrders($conn)
{
    $sql = "SELECT id, order_name, deleted_at FROM orders WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC";
    $result = $conn->query($sql);
    $trash = [];
    while ($row = $result->fetch_assoc()) {
        $trash[] = $row;
    }
    echo json_encode(['success' => true, 'data' => $trash]);
}

/**
 * Khôi phục đơn hàng từ thùng rác
 */
function restoreOrders($conn)
{
    $input = json_decode(file_get_contents('php://input'), true);
    $ids = $input['ids'] ?? [];
    if (empty($ids)) return;

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "UPDATE orders SET deleted_at = NULL WHERE id IN ($placeholders)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    $stmt->execute();
    echo json_encode(['success' => true, 'message' => 'Đã khôi phục ' . $stmt->affected_rows . ' đơn hàng']);
}

/**
 * Xóa vĩnh viễn đơn hàng
 */
function permanentDeleteOrders($conn)
{
    $input = json_decode(file_get_contents('php://input'), true);
    $ids = $input['ids'] ?? [];
    if (empty($ids)) return;

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "DELETE FROM orders WHERE id IN ($placeholders) AND deleted_at IS NOT NULL";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    $stmt->execute();
    echo json_encode(['success' => true, 'message' => 'Đã xóa vĩnh viễn dữ liệu đơn hàng']);
}
