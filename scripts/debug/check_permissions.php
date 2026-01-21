<?php
/**
 * Permission Diagnostic & Fix Script
 * Kiểm tra và sửa lỗi permissions cho Manager và User
 * 
 * Usage: http://localhost/web8s/check_permissions.php
 */

require_once __DIR__ . '/autoloader.php';

use App\Core\Database;
use App\Services\Permission;

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>";
echo "<html lang='vi'>";
echo "<head>";
echo "<meta charset='UTF-8'>";
echo "<title>🔍 Kiểm Tra Permissions</title>";
echo "<style>
    body { font-family: Arial, sans-serif; max-width: 1200px; margin: 20px auto; padding: 20px; background: #f5f5f5; }
    .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    h1 { color: #2563EB; border-bottom: 3px solid #2563EB; padding-bottom: 10px; }
    h2 { color: #059669; margin-top: 30px; }
    table { width: 100%; border-collapse: collapse; margin: 20px 0; }
    th, td { padding: 12px; text-align: left; border: 1px solid #ddd; }
    th { background: #2563EB; color: white; }
    tr:nth-child(even) { background: #f9f9f9; }
    .success { color: #059669; font-weight: bold; }
    .error { color: #EF4444; font-weight: bold; }
    .warning { color: #F59E0B; font-weight: bold; }
    .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
    .badge-success { background: #D1FAE5; color: #059669; }
    .badge-error { background: #FEE2E2; color: #EF4444; }
    .badge-warning { background: #FEF3C7; color: #F59E0B; }
    .btn { padding: 10px 20px; background: #2563EB; color: white; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; }
    .btn:hover { background: #1E40AF; }
    .section { margin: 20px 0; padding: 20px; background: #F8FAFC; border-radius: 8px; border-left: 4px solid #2563EB; }
</style>";
echo "</head>";
echo "<body>";
echo "<div class='container'>";

echo "<h1>🔍 Kiểm Tra & Sửa Lỗi Permissions</h1>";

try {
    $db = Database::getInstance();
    $permission = Permission::getInstance();
    
    // Check if tables exist
    echo "<div class='section'>";
    echo "<h2>1️⃣ Kiểm tra cấu trúc database</h2>";
    
    $permissionsTableExists = false;
    $rolePermissionsTableExists = false;
    
    try {
        $db->fetchAll("SELECT 1 FROM permissions LIMIT 1");
        $permissionsTableExists = true;
        echo "<p class='success'>✅ Bảng 'permissions' tồn tại</p>";
    } catch (Exception $e) {
        echo "<p class='error'>❌ Bảng 'permissions' KHÔNG tồn tại</p>";
    }
    
    try {
        $db->fetchAll("SELECT 1 FROM role_permissions LIMIT 1");
        $rolePermissionsTableExists = true;
        echo "<p class='success'>✅ Bảng 'role_permissions' tồn tại</p>";
    } catch (Exception $e) {
        echo "<p class='error'>❌ Bảng 'role_permissions' KHÔNG tồn tại</p>";
    }
    
    if (!$permissionsTableExists || !$rolePermissionsTableExists) {
        echo "<p class='warning'>⚠️ Vui lòng chạy file <a href='seed_permissions.php' target='_blank'>seed_permissions.php</a> để tạo bảng và seed dữ liệu</p>";
        echo "</div></div></body></html>";
        exit;
    }
    echo "</div>";
    
    // Check total permissions
    echo "<div class='section'>";
    echo "<h2>2️⃣ Thống kê Permissions</h2>";
    
    $totalPerms = $db->fetchColumn("SELECT COUNT(*) FROM permissions");
    $adminPerms = "TẤT CẢ (Admin có full quyền)";
    $managerPerms = $db->fetchColumn("SELECT COUNT(*) FROM role_permissions WHERE role = 'manager'");
    $userPerms = $db->fetchColumn("SELECT COUNT(*) FROM role_permissions WHERE role = 'user'");
    
    echo "<table>";
    echo "<tr><th>Role</th><th>Số lượng permissions</th><th>Trạng thái</th></tr>";
    echo "<tr><td><strong>Admin</strong></td><td>$adminPerms</td><td><span class='badge badge-success'>OK</span></td></tr>";
    echo "<tr><td><strong>Manager</strong></td><td>$managerPerms</td><td>";
    if ($managerPerms >= 15) {
        echo "<span class='badge badge-success'>OK</span>";
    } elseif ($managerPerms > 0) {
        echo "<span class='badge badge-warning'>THIẾU</span>";
    } else {
        echo "<span class='badge badge-error'>TRỐNG</span>";
    }
    echo "</td></tr>";
    echo "<tr><td><strong>User</strong></td><td>$userPerms</td><td>";
    if ($userPerms >= 5) {
        echo "<span class='badge badge-success'>OK</span>";
    } elseif ($userPerms > 0) {
        echo "<span class='badge badge-warning'>THIẾU</span>";
    } else {
        echo "<span class='badge badge-error'>TRỐNG</span>";
    }
    echo "</td></tr>";
    echo "</table>";
    echo "<p><strong>Tổng số permissions trong hệ thống:</strong> $totalPerms</p>";
    echo "</div>";
    
    // Check specific permissions
    echo "<div class='section'>";
    echo "<h2>3️⃣ Chi tiết Permissions theo Role</h2>";
    
    $roles = ['manager', 'user'];
    foreach ($roles as $role) {
        echo "<h3>" . ucfirst($role) . " Permissions:</h3>";
        $perms = $permission->getRolePermissions($role);
        
        if (empty($perms)) {
            echo "<p class='error'>❌ Chưa có permissions nào!</p>";
        } else {
            echo "<ul>";
            foreach ($perms as $perm) {
                echo "<li>✓ $perm</li>";
            }
            echo "</ul>";
        }
    }
    echo "</div>";
    
    // Check helper methods
    echo "<div class='section'>";
    echo "<h2>4️⃣ Kiểm tra các phương thức kiểm tra quyền</h2>";
    
    $checks = [
        'Manager' => [
            'canManageUsers' => $permission->canManageUsers('manager'),
            'canManageCMS' => $permission->canManageCMS('manager'),
            'canManageContentBlocks' => $permission->canManageContentBlocks('manager'),
            'canViewAllReports' => $permission->canViewAllReports('manager'),
            'canViewAllLogs' => $permission->canViewAllLogs('manager'),
            'canAccessSettings' => $permission->canAccessSettings('manager'),
        ],
        'User' => [
            'canManageUsers' => $permission->canManageUsers('user'),
            'canManageCMS' => $permission->canManageCMS('user'),
            'canManageContentBlocks' => $permission->canManageContentBlocks('user'),
            'canViewAllReports' => $permission->canViewAllReports('user'),
            'canViewAllLogs' => $permission->canViewAllLogs('user'),
            'canAccessSettings' => $permission->canAccessSettings('user'),
        ]
    ];
    
    echo "<table>";
    echo "<tr><th>Permission Method</th><th>Manager</th><th>User</th></tr>";
    
    $methods = array_keys($checks['Manager']);
    foreach ($methods as $method) {
        $managerHas = $checks['Manager'][$method];
        $userHas = $checks['User'][$method];
        
        echo "<tr>";
        echo "<td><code>$method()</code></td>";
        echo "<td>" . ($managerHas ? "<span class='badge badge-success'>✓ CÓ</span>" : "<span class='badge badge-error'>✗ KHÔNG</span>") . "</td>";
        echo "<td>" . ($userHas ? "<span class='badge badge-success'>✓ CÓ</span>" : "<span class='badge badge-error'>✗ KHÔNG</span>") . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "</div>";
    
    // Recommendations
    echo "<div class='section'>";
    echo "<h2>5️⃣ Khuyến nghị</h2>";
    
    if ($managerPerms == 0 || $userPerms == 0) {
        echo "<p class='error'>❌ <strong>VẤN ĐỀ NGHIÊM TRỌNG:</strong> Một hoặc nhiều role chưa có permissions!</p>";
        echo "<p>👉 <strong>Giải pháp:</strong></p>";
        echo "<ol>";
        echo "<li>Chạy file <a href='seed_permissions.php' class='btn' target='_blank'>seed_permissions.php</a> để seed lại toàn bộ permissions</li>";
        echo "<li>Hoặc vào <a href='admin/dashboard.php#settings' target='_blank'>Admin Dashboard > Settings > Phân quyền</a> để cấp quyền thủ công</li>";
        echo "</ol>";
    } elseif ($managerPerms < 15 || $userPerms < 5) {
        echo "<p class='warning'>⚠️ <strong>CẢNH BÁO:</strong> Một số role có ít permissions hơn dự kiến</p>";
        echo "<p>👉 Nên chạy lại <a href='seed_permissions.php' class='btn' target='_blank'>seed_permissions.php</a> để đảm bảo đầy đủ permissions</p>";
    } else {
        echo "<p class='success'>✅ Permissions đã được cấu hình tốt!</p>";
        echo "<p>Nếu vẫn gặp vấn đề:</p>";
        echo "<ul>";
        echo "<li>Thử đăng xuất và đăng nhập lại</li>";
        echo "<li>Xóa cache trình duyệt (Ctrl+Shift+Delete)</li>";
        echo "<li>Kiểm tra xem user có được gán đúng role không trong <a href='admin/dashboard.php#users' target='_blank'>User Management</a></li>";
        echo "</ul>";
    }
    echo "</div>";
    
    echo "<div style='margin-top: 30px; padding: 20px; background: #EFF6FF; border-radius: 8px;'>";
    echo "<h3>📚 Tài liệu tham khảo</h3>";
    echo "<ul>";
    echo "<li><a href='seed_permissions.php' target='_blank'>🔄 Seed Permissions</a> - Khởi tạo lại toàn bộ permissions</li>";
    echo "<li><a href='admin/dashboard.php#settings' target='_blank'>⚙️ Phân quyền trong Admin</a> - Quản lý permissions qua giao diện</li>";
    echo "<li><a href='admin/dashboard.php#users' target='_blank'>👥 Quản lý Users</a> - Kiểm tra và sửa role của users</li>";
    echo "</ul>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Lỗi: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

echo "</div>";
echo "</body>";
echo "</html>";
?>
