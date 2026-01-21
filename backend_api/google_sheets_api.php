<?php
/**
 * Google Sheets API Integration
 * Sync customers and orders data with Google Sheets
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

// Get database connection
require_once __DIR__ . '/db_config.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        // Config actions
        case 'get_config':
            getConfig($conn);
            break;
        case 'save_config':
            saveConfig($conn);
            break;
        
        // Sidebar URL actions
        case 'get_sidebar_url':
            getSidebarUrl($conn);
            break;
        case 'save_sidebar_url':
            saveSidebarUrl($conn);
            break;
        
        // Customer sync actions
        case 'sync_customers':
            syncCustomers($conn);
            break;
        case 'add_customer':
            addCustomerToSheet($conn);
            break;
        case 'update_customer':
            updateCustomerInSheet($conn);
            break;
        case 'delete_customer':
            deleteCustomerFromSheet($conn);
            break;
        
        // Order sync actions
        case 'sync_orders':
            syncOrders($conn);
            break;
        case 'add_order':
            addOrderToSheet($conn);
            break;
        case 'update_order':
            updateOrderInSheet($conn);
            break;
        case 'delete_order':
            deleteOrderFromSheet($conn);
            break;
        
        // Test connection
        case 'test_connection':
            testConnection($conn);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

/**
 * Get Google Sheets configuration
 */
function getConfig($conn) {
    $sql = "SELECT * FROM google_sheets_config";
    $result = $conn->query($sql);
    
    $config = [
        'customers' => null,
        'orders' => null
    ];
    
    while ($row = $result->fetch_assoc()) {
        $config[$row['sheet_type']] = [
            'spreadsheet_id' => $row['spreadsheet_id'],
            'sheet_name' => $row['sheet_name'],
            'has_credentials' => !empty($row['credentials_json']),
            'last_sync_at' => $row['last_sync_at']
        ];
    }
    
    echo json_encode(['success' => true, 'data' => $config]);
}

/**
 * Save Google Sheets configuration
 */
function saveConfig($conn) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $sheet_type = $input['sheet_type'] ?? '';
    $spreadsheet_id = $input['spreadsheet_id'] ?? '';
    $sheet_name = $input['sheet_name'] ?? 'Sheet1';
    $credentials_json = $input['credentials_json'] ?? null;
    
    if (!in_array($sheet_type, ['customers', 'orders'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid sheet type']);
        return;
    }
    
    if (empty($spreadsheet_id)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Spreadsheet ID is required']);
        return;
    }
    
    // Upsert config
    $sql = "INSERT INTO google_sheets_config (sheet_type, spreadsheet_id, sheet_name, credentials_json) 
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            spreadsheet_id = VALUES(spreadsheet_id),
            sheet_name = VALUES(sheet_name),
            credentials_json = COALESCE(VALUES(credentials_json), credentials_json)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ssss', $sheet_type, $spreadsheet_id, $sheet_name, $credentials_json);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Đã lưu cấu hình Google Sheets']);
    } else {
        throw new Exception('Failed to save config: ' . $stmt->error);
    }
}

/**
 * Get Google Sheets sidebar URL
 */
function getSidebarUrl($conn) {
    $sql = "SELECT setting_value FROM system_settings WHERE setting_key = 'google_sheets_sidebar_url'";
    $result = $conn->query($sql);
    
    $url = '';
    if ($row = $result->fetch_assoc()) {
        $url = $row['setting_value'] ?? '';
    }
    
    echo json_encode(['success' => true, 'url' => $url]);
}

/**
 * Save Google Sheets sidebar URL
 */
function saveSidebarUrl($conn) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $url = $input['url'] ?? '';
    
    // Validate URL if not empty
    if (!empty($url) && !filter_var($url, FILTER_VALIDATE_URL)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'URL không hợp lệ']);
        return;
    }
    
    // Update or insert the setting
    $sql = "INSERT INTO system_settings (setting_key, setting_value, description) 
            VALUES ('google_sheets_sidebar_url', ?, 'URL for Google Sheets sidebar menu item - visible to all users')
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $url);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true, 
            'message' => empty($url) ? 'Đã xóa URL Google Sheets' : 'Đã lưu URL Google Sheets'
        ]);
    } else {
        throw new Exception('Failed to save sidebar URL: ' . $stmt->error);
    }
}

/**
 * Get Google Sheets service client
 */
function getGoogleSheetsClient($conn, $sheet_type) {
    // Check if Google API library exists
    $googleApiPath = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($googleApiPath)) {
        throw new Exception('Google API client library not installed. Run: composer require google/apiclient');
    }
    
    require_once $googleApiPath;
    
    // Get config from google_sheets_config table
    $sql = "SELECT * FROM google_sheets_config WHERE sheet_type = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $sheet_type);
    $stmt->execute();
    $config = $stmt->get_result()->fetch_assoc();
    
    if (!$config) {
        throw new Exception('Google Sheets chưa được cấu hình cho ' . $sheet_type);
    }
    
    // Try to get credentials from system_settings first (prioritize)
    $credentials = null;
    $settingsSql = "SELECT setting_value FROM system_settings WHERE setting_key = 'google_sheets_credentials'";
    $settingsResult = $conn->query($settingsSql);
    
    if ($settingsResult && $settingsRow = $settingsResult->fetch_assoc()) {
        $credentials = $settingsRow['setting_value'];
    }
    
    // Fall back to google_sheets_config if not in system_settings
    if (empty($credentials)) {
        $credentials = $config['credentials_json'];
    }
    
    if (empty($credentials)) {
        throw new Exception('Chưa có credentials cho Google Sheets. Vui lòng cấu hình trong System Settings.');
    }
    
    // Create Google Client
    $client = new Google_Client();
    $client->setScopes([Google_Service_Sheets::SPREADSHEETS]);
    $client->setAuthConfig(json_decode($credentials, true));
    
    return [
        'service' => new Google_Service_Sheets($client),
        'spreadsheet_id' => $config['spreadsheet_id'],
        'sheet_name' => $config['sheet_name']
    ];
}

/**
 * Sync all customers to Google Sheets
 */
function syncCustomers($conn) {
    try {
        $sheets = getGoogleSheetsClient($conn, 'customers');
    } catch (Exception $e) {
        // If Google API not available, return mock success for testing
        if (strpos($e->getMessage(), 'not installed') !== false) {
            echo json_encode([
                'success' => false, 
                'message' => $e->getMessage(),
                'requires_setup' => true
            ]);
            return;
        }
        throw $e;
    }
    
    // Get all customers
    $sql = "SELECT id, name, age, phone, email, identification, finance_status, desired_program, notes, created_at 
            FROM customers WHERE deleted_at IS NULL ORDER BY id";
    $result = $conn->query($sql);
    
    $values = [
        ['ID', 'Tên', 'Tuổi', 'SĐT', 'Email', 'Nhận dạng', 'Tài chính', 'Chương trình', 'Ghi chú', 'Ngày tạo']
    ];
    
    while ($row = $result->fetch_assoc()) {
        $values[] = [
            (string)$row['id'],
            (string)($row['name'] ?? ''),
            (string)($row['age'] ?? ''),
            (string)($row['phone'] ?? ''),
            (string)($row['email'] ?? ''),
            (string)($row['identification'] ?? ''),
            (string)($row['finance_status'] ?? ''),
            (string)($row['desired_program'] ?? ''),
            (string)($row['notes'] ?? ''),
            (string)($row['created_at'] ?? '')
        ];
    }
    
    // Clear existing data and write new
    $range = $sheets['sheet_name'] . '!A:J';
    $body = new Google_Service_Sheets_ValueRange(['values' => $values]);
    
    $sheets['service']->spreadsheets_values->clear($sheets['spreadsheet_id'], $range, new Google_Service_Sheets_ClearValuesRequest());
    $sheets['service']->spreadsheets_values->update($sheets['spreadsheet_id'], $range, $body, ['valueInputOption' => 'RAW']);
    
    // Update last sync time
    $sql = "UPDATE google_sheets_config SET last_sync_at = CURRENT_TIMESTAMP WHERE sheet_type = 'customers'";
    $conn->query($sql);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Đã đồng bộ ' . (count($values) - 1) . ' khách hàng lên Google Sheets'
    ]);
}

/**
 * Sync all orders to Google Sheets
 */
function syncOrders($conn) {
    try {
        $sheets = getGoogleSheetsClient($conn, 'orders');
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'not installed') !== false) {
            echo json_encode([
                'success' => false, 
                'message' => $e->getMessage(),
                'requires_setup' => true
            ]);
            return;
        }
        throw $e;
    }
    
    // Get all orders with customer info
    $sql = "SELECT o.id, o.order_name, o.description, c.name as customer_name, o.status, 
                   o.program_type, o.country, o.requirements, o.created_at 
            FROM orders o 
            LEFT JOIN customers c ON o.customer_id = c.id 
            WHERE o.deleted_at IS NULL ORDER BY o.id";
    $result = $conn->query($sql);
    
    $values = [
        ['ID', 'Tên đơn hàng', 'Mô tả', 'Khách hàng', 'Trạng thái', 'Chương trình', 'Quốc gia', 'Yêu cầu', 'Ngày tạo']
    ];
    
    while ($row = $result->fetch_assoc()) {
        $values[] = [
            (string)$row['id'],
            (string)($row['order_name'] ?? ''),
            (string)($row['description'] ?? ''),
            (string)($row['customer_name'] ?? ''),
            (string)($row['status'] ?? ''),
            (string)($row['program_type'] ?? ''),
            (string)($row['country'] ?? ''),
            (string)($row['requirements'] ?? ''),
            (string)($row['created_at'] ?? '')
        ];
    }
    
    $range = $sheets['sheet_name'] . '!A:I';
    $body = new Google_Service_Sheets_ValueRange(['values' => $values]);
    
    $sheets['service']->spreadsheets_values->clear($sheets['spreadsheet_id'], $range, new Google_Service_Sheets_ClearValuesRequest());
    $sheets['service']->spreadsheets_values->update($sheets['spreadsheet_id'], $range, $body, ['valueInputOption' => 'RAW']);
    
    $sql = "UPDATE google_sheets_config SET last_sync_at = CURRENT_TIMESTAMP WHERE sheet_type = 'orders'";
    $conn->query($sql);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Đã đồng bộ ' . (count($values) - 1) . ' đơn hàng lên Google Sheets'
    ]);
}

/**
 * Add single customer to sheet
 */
function addCustomerToSheet($conn) {
    $input = json_decode(file_get_contents('php://input'), true);
    $customer_id = $input['customer_id'] ?? null;
    
    if (!$customer_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Customer ID required']);
        return;
    }
    
    // For now, just trigger full sync
    syncCustomers($conn);
}

/**
 * Update customer in sheet
 */
function updateCustomerInSheet($conn) {
    // Trigger full sync for simplicity
    syncCustomers($conn);
}

/**
 * Delete customer from sheet
 */
function deleteCustomerFromSheet($conn) {
    // Trigger full sync for simplicity
    syncCustomers($conn);
}

/**
 * Add single order to sheet
 */
function addOrderToSheet($conn) {
    syncOrders($conn);
}

/**
 * Update order in sheet
 */
function updateOrderInSheet($conn) {
    syncOrders($conn);
}

/**
 * Delete order from sheet
 */
function deleteOrderFromSheet($conn) {
    syncOrders($conn);
}

/**
 * Test Google Sheets connection
 */
function testConnection($conn) {
    $input = json_decode(file_get_contents('php://input'), true);
    $sheet_type = $input['sheet_type'] ?? 'customers';
    
    try {
        $sheets = getGoogleSheetsClient($conn, $sheet_type);
        
        // Try to read first cell
        $response = $sheets['service']->spreadsheets->get($sheets['spreadsheet_id']);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Kết nối thành công với: ' . $response->getProperties()->getTitle()
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Lỗi kết nối: ' . $e->getMessage()
        ]);
    }
}
