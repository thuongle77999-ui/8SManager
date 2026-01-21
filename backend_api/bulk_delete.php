<?php

$project_root = dirname(__DIR__);

// 1. Load Config
$bootstrap = $project_root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'app.php';
if (file_exists($bootstrap)) {
    require_once $bootstrap;
}

// 2. Auth Check (Bảo mật)
$auth_path = $project_root . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth_check.php';
if (file_exists($auth_path)) {
    require_once $auth_path;
}

use App\Core\Database;

header('Content-Type: application/json');

try {
    // 3. Lấy dữ liệu Input
    $input = json_decode(file_get_contents('php://input'), true);

    $ids = $input['ids'] ?? [];
    $deleteAll = $input['deleteAll'] ?? false;
    $type = $input['type'] ?? 'registrations';
    $action = $input['action'] ?? 'soft_delete'; // Nhận action: 'soft_delete' hoặc 'force_delete'

    // 4. Kết nối Database
    if (!class_exists('App\Core\Database')) {
        $db_path = $project_root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Core' . DIRECTORY_SEPARATOR . 'Database.php';
        if (file_exists($db_path)) {
            require_once $db_path;
        } else {
            throw new Exception("Không tìm thấy tệp Database.php");
        }
    }

    $db = Database::getInstance();

    // 5. Xác định tên bảng
    $table = '';
    switch ($type) {
        case 'news':
            $table = 'news';
            break;
        case 'content_blocks':
            $table = 'content_blocks';
            break;
        case 'activity_logs':
            $table = 'activity_logs';
            break;
        case 'users':
            $table = 'users';
            break;
        case 'registrations':
            $table = 'user';
            break;
        default:
            $table = 'customers'; // Mặc định là bảng đăng ký/khách hàng
            break;
    }

    // 6. Thực hiện Logic Xóa
    $message = '';

    // CASE A: Xóa tất cả (Thường dùng cho Logs)
    if ($deleteAll === true) {
        // Chỉ cho phép xóa sạch Logs hoặc các bảng không quan trọng
        if ($type === 'activity_logs') {
            if ($_SESSION['user_role'] !== 'admin') {
                echo json_encode(['status' => false, 'message' => 'Chỉ Admin mới có quyền xóa lịch sử hệ thống!']);
                exit;
            }
            $sql = "DELETE FROM $table";
            $db->execute($sql);
            $message = "Đã xóa sạch dữ liệu bảng $table.";
        } else {
            throw new Exception("Chức năng xóa tất cả không áp dụng cho mục này vì lý do an toàn.");
        }
    }
    // CASE B: Xóa theo danh sách ID
    elseif (!empty($ids) && is_array($ids)) {
        // Sanitize IDs (Chuyển hết về số nguyên để chống SQL Injection)
        $clean_ids = array_map('intval', $ids);
        $id_list = implode(',', $clean_ids);

        if (empty($id_list)) {
            throw new Exception("Danh sách ID không hợp lệ.");
        }

        // --- LOGIC CHO BẢNG ĐĂNG KÝ (user) ---
        // Đoạn logic cần có trong bulk_delete.php dành cho bảng user
        if ($table === 'user') {
            if ($action === 'force_delete') {
                $sql = "DELETE FROM user WHERE id IN ($id_list)";
                $message = "Đã xóa vĩnh viễn " . count($ids) . " mục.";
            } elseif ($action === 'restore') {
                $sql = "UPDATE user SET is_deleted = 0 WHERE id IN ($id_list)";
                $message = "Đã khôi phục " . count($ids) . " mục thành công.";
            } else {
                $sql = "UPDATE user SET is_deleted = 1 WHERE id IN ($id_list)";
                $message = "Đã chuyển " . count($ids) . " mục vào thùng rác.";
            }
            $db->execute($sql);
        }

        // --- LOGIC RIÊNG CHO TIN TỨC (NEWS) ---
        if ($table === 'news') {
            if ($action === 'force_delete') {
                // Xóa VĨNH VIỄN
                $sql = "DELETE FROM news WHERE id IN ($id_list)";
                $message = "Đã xóa vĩnh viễn " . count($ids) . " tin tức.";
            } else {
                // Xóa MỀM (Chuyển vào thùng rác)
                $sql = "UPDATE news SET is_delete = 1 WHERE id IN ($id_list)";
                $message = "Đã chuyển " . count($ids) . " tin tức vào thùng rác.";
            }
        }
        // --- LOGIC RIÊNG CHO CONTENT BLOCKS (MỚI THÊM) ---
        elseif ($table === 'content_blocks') {
            if ($action === 'force_delete') {
                // Xóa VĨNH VIỄN
                $sql = "DELETE FROM content_blocks WHERE id IN ($id_list)";
                $message = "Đã xóa vĩnh viễn " . count($ids) . " block.";
            } else {
                // Xóa MỀM (Chuyển vào thùng rác - set is_delete = 1)
                // Lưu ý: Tên cột trong DB phải là 'is_delete' (không phải 'is_deleted')
                $sql = "UPDATE content_blocks SET is_delete = 1 WHERE id IN ($id_list)";
                $message = "Đã chuyển " . count($ids) . " block vào thùng rác.";
            }
        }
        // --- LOGIC CHO CÁC BẢNG KHÁC (Xóa vĩnh viễn mặc định) ---
        else {
            $sql = "DELETE FROM $table WHERE id IN ($id_list)";
            $message = "Đã xóa thành công " . count($ids) . " mục.";
        }

        // Thực thi câu lệnh
        $db->execute($sql);
    } else {
        echo json_encode(['status' => false, 'message' => 'Chưa chọn mục nào để xử lý.']);
        exit;
    }

    // 7. Trả về kết quả
    echo json_encode(['status' => true, 'message' => $message], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    echo json_encode(['status' => false, 'message' => 'Lỗi: ' . $e->getMessage()]);
}
