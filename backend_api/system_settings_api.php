<?php
/**
 * System Settings API
 * Manage system-wide settings (Admin only)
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
$userRole = $currentUser['role'] ?? 'user';

// Only admin can manage settings
if ($userRole !== 'admin') {
    Response::json(['success' => false, 'message' => 'Chỉ Admin mới có quyền'], 403);
}

// Database connection
require_once __DIR__ . '/db_config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    switch ($method) {
        case 'GET':
            if ($action === 'single' && isset($_GET['key'])) {
                getSetting($conn, $_GET['key']);
            } else {
                getAllSettings($conn);
            }
            break;
        case 'POST':
            updateSetting($conn);
            break;
        case 'PUT':
            updateSetting($conn);
            break;
        case 'DELETE':
            deleteSetting($conn);
            break;
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
} catch (Exception $e) {
    error_log("System Settings API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
}

/**
 * Get all settings
 */
function getAllSettings($conn) {
    $sql = "SELECT * FROM system_settings ORDER BY setting_key ASC";
    $result = $conn->query($sql);
    
    $settings = [];
    while ($row = $result->fetch_assoc()) {
        $settings[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'data' => $settings
    ]);
}

/**
 * Get single setting by key
 */
function getSetting($conn, $key) {
    $sql = "SELECT * FROM system_settings WHERE setting_key = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        echo json_encode(['success' => true, 'data' => $row]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Setting not found']);
    }
}

/**
 * Update or create setting
 */
function updateSetting($conn) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (empty($input['setting_key'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Setting key is required']);
        return;
    }
    
    $key = $input['setting_key'];
    $value = $input['setting_value'] ?? null;
    $type = $input['setting_type'] ?? 'text';
    $description = $input['description'] ?? null;
    
    // Check if setting exists
    $checkSql = "SELECT id FROM system_settings WHERE setting_key = ?";
    $stmt = $conn->prepare($checkSql);
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update existing
        $sql = "UPDATE system_settings 
                SET setting_value = ?, setting_type = ?, description = ?
                WHERE setting_key = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ssss', $value, $type, $description, $key);
    } else {
        // Insert new
        $sql = "INSERT INTO system_settings (setting_key, setting_value, setting_type, description) 
                VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ssss', $key, $value, $type, $description);
    }
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Lưu setting thành công'
        ]);
    } else {
        throw new Exception('Failed to save setting: ' . $stmt->error);
    }
}

/**
 * Delete setting
 */
function deleteSetting($conn) {
    $input = json_decode(file_get_contents('php://input'), true);
    $key = $input['setting_key'] ?? $_GET['key'] ?? null;
    
    if (empty($key)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Setting key is required']);
        return;
    }
    
    // Prevent deleting critical settings
    $protected = ['google_sheets_credentials', 'session_timeout'];
    if (in_array($key, $protected)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Cannot delete protected setting']);
        return;
    }
    
    $sql = "DELETE FROM system_settings WHERE setting_key = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $key);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Xóa setting thành công'
        ]);
    } else {
        throw new Exception('Failed to delete setting: ' . $stmt->error);
    }
}
