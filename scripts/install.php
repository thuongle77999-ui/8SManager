<?php
/**
 * Installation Script - Full Database Setup
 * Run this once to set up the database and create default admin user
 * 
 * Usage: php install.php
 * Or access via browser: http://localhost/web8s/install.php
 * 
 * IMPORTANT: Delete this file after installation!
 */

// Prevent running in production
if (php_sapi_name() !== 'cli' && !isset($_GET['confirm'])) {
    echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>ICOGroup Installation</title></head><body style='font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px;'>";
    echo "<h1>🚀 ICOGroup Installation</h1>";
    echo "<p>Script này sẽ tạo toàn bộ database và dữ liệu mẫu:</p>";
    echo "<ul>";
    echo "<li><strong>admin_users</strong> - Quản lý tài khoản admin/manager/user</li>";
    echo "<li><strong>remember_tokens</strong> - Chức năng Remember Me</li>";
    echo "<li><strong>permissions & role_permissions</strong> - Phân quyền hệ thống</li>";
    echo "<li><strong>activity_logs & audit_logs</strong> - Logs hoạt động</li>";
    echo "<li><strong>system_settings</strong> - Cấu hình hệ thống</li>";
    echo "<li><strong>news & statistics</strong> - Tin tức và thống kê</li>";
    echo "<li><strong>site_images & site_texts</strong> - CMS nội dung</li>";
    echo "<li><strong>content_blocks & content_pages</strong> - Content blocks và legacy CMS</li>";
    echo "<li><strong>customers & orders</strong> - Quản lý khách hàng/đơn hàng</li>";
    echo "<li><strong>google_sheets_config</strong> - Cấu hình Google Sheets</li>";
    echo "<li><strong>user & contacts</strong> - Đăng ký tư vấn và liên hệ</li>";
    echo "</ul>";
    echo "<p><strong>🔐 Tài khoản Admin mặc định:</strong><br>Username: <code>admin</code><br>Password: <code>cris123</code></p>";
    echo "<p><a href='?confirm=1' style='padding: 15px 30px; background: #10B981; color: white; text-decoration: none; border-radius: 8px; font-size: 18px;'>✅ Bắt đầu cài đặt</a></p>";
    echo "<p style='color: red;'><strong>⚠️ Cảnh báo:</strong> Xóa file này sau khi cài đặt xong!</p>";
    echo "</body></html>";
    exit;
}

require_once __DIR__ . '/autoloader.php';

use App\Config\Config;
use App\Core\Database;
use App\Repositories\AdminUserRepository;

$isWeb = php_sapi_name() !== 'cli';
$nl = $isWeb ? "<br>" : "\n";

if ($isWeb) echo "<pre style='font-family: monospace; background: #1a1a2e; color: #0f0; padding: 20px; border-radius: 10px;'>";

echo "🚀 Starting ICOGroup Full Installation..." . $nl . $nl;

try {
    $config = Config::getInstance();
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    echo "✓ Database connection successful" . $nl;
    
    // ==========================================
    // 1. ADMIN USERS
    // ==========================================
    echo $nl . "📦 Creating admin_users table..." . $nl;
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS admin_users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            email VARCHAR(255) DEFAULT NULL,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('admin', 'manager', 'user') NOT NULL DEFAULT 'user',
            department VARCHAR(100) DEFAULT NULL,
            manager_id INT DEFAULT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            is_online TINYINT(1) DEFAULT 0,
            last_seen DATETIME NULL,
            last_login TIMESTAMP NULL DEFAULT NULL,
            login_attempts INT NOT NULL DEFAULT 0,
            locked_until TIMESTAMP NULL DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            profile_updated_at TIMESTAMP NULL DEFAULT NULL,
            session_token VARCHAR(64) DEFAULT NULL,
            INDEX idx_username (username),
            INDEX idx_email (email),
            INDEX idx_role (role),
            INDEX idx_is_active (is_active),
            INDEX idx_manager_id (manager_id),
            INDEX idx_session_token (session_token),
            INDEX idx_is_online (is_online),
            INDEX idx_last_seen (last_seen)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ admin_users table created" . $nl;
    
    // Add columns if they don't exist (for existing databases)
    try {
        $result = $pdo->query("SHOW COLUMNS FROM admin_users LIKE 'is_online'");
        if ($result->rowCount() === 0) {
            $pdo->exec("ALTER TABLE admin_users ADD COLUMN is_online TINYINT(1) DEFAULT 0");
            $pdo->exec("ALTER TABLE admin_users ADD COLUMN last_seen DATETIME NULL");
            echo "✓ Added is_online and last_seen columns" . $nl;
        }
    } catch (Exception $e) {}
    
    try {
        $result = $pdo->query("SHOW COLUMNS FROM admin_users LIKE 'session_token'");
        if ($result->rowCount() === 0) {
            $pdo->exec("ALTER TABLE admin_users ADD COLUMN session_token VARCHAR(64) NULL");
            @$pdo->exec("CREATE INDEX idx_session_token ON admin_users(session_token)");
            echo "✓ Added session_token column" . $nl;
        }
    } catch (Exception $e) {}
    
    // ==========================================
    // 2. REMEMBER TOKENS
    // ==========================================
    echo $nl . "📦 Creating remember_tokens table..." . $nl;
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS remember_tokens (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token_hash VARCHAR(255) NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            INDEX idx_token_hash (token_hash),
            INDEX idx_expires_at (expires_at),
            CONSTRAINT fk_remember_user FOREIGN KEY (user_id) 
                REFERENCES admin_users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ remember_tokens table created" . $nl;
    
    // ==========================================
    // 3. PERMISSIONS
    // ==========================================
    echo $nl . "📦 Creating permissions tables..." . $nl;
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS permissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            permission_key VARCHAR(100) UNIQUE NOT NULL,
            permission_name VARCHAR(255) NOT NULL,
            description TEXT,
            category VARCHAR(50) DEFAULT 'general',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS role_permissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            role ENUM('admin', 'manager', 'user') NOT NULL,
            permission_key VARCHAR(100) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_role_permission (role, permission_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ permissions tables created" . $nl;
    
    // Seed permissions
    $permissions = [
        ['users.view_all', 'Xem tất cả users', 'users'],
        ['users.view_team', 'Xem users trong team', 'users'],
        ['users.create_admin', 'Tạo tài khoản Admin', 'users'],
        ['users.create_manager', 'Tạo tài khoản Manager', 'users'],
        ['users.create_user', 'Tạo tài khoản User', 'users'],
        ['users.edit_all', 'Sửa tất cả users', 'users'],
        ['users.edit_team', 'Sửa users trong team', 'users'],
        ['users.delete', 'Xóa tài khoản', 'users'],
        ['users.assign_manager', 'Gán Manager', 'users'],
        ['settings.view', 'Xem cấu hình', 'settings'],
        ['settings.modify', 'Thay đổi cấu hình', 'settings'],
        ['reports.view_all', 'Xem tất cả báo cáo', 'reports'],
        ['reports.view_team', 'Xem báo cáo team', 'reports'],
        ['reports.view_personal', 'Xem báo cáo cá nhân', 'reports'],
        ['reports.export', 'Xuất báo cáo', 'reports'],
        ['logs.view_all', 'Xem tất cả logs', 'logs'],
        ['logs.view_team', 'Xem logs team', 'logs'],
        ['content.manage_all', 'Quản lý tất cả nội dung', 'content'],
        ['content.manage_assigned', 'Quản lý nội dung được gán', 'content'],
        ['content.view', 'Xem nội dung', 'content'],
        ['news.create', 'Tạo tin tức', 'news'],
        ['news.edit_all', 'Sửa tất cả tin tức', 'news'],
        ['news.edit_own', 'Sửa tin tức của mình', 'news'],
        ['news.delete', 'Xóa tin tức', 'news'],
        ['news.publish', 'Đăng tin tức', 'news'],
        ['registrations.view_all', 'Xem tất cả đăng ký', 'registrations'],
        ['registrations.view_assigned', 'Xem đăng ký được gán', 'registrations'],
        ['registrations.edit', 'Sửa đăng ký', 'registrations'],
        ['registrations.delete', 'Xóa đăng ký', 'registrations'],
        ['registrations.export', 'Xuất đăng ký', 'registrations'],
        ['cms.manage', 'Quản lý CMS', 'cms'],
        ['cms.images', 'Quản lý hình ảnh', 'cms'],
        ['cms.texts', 'Quản lý văn bản', 'cms'],
        ['content_blocks.view', 'Xem Content Blocks', 'content_blocks'],
        ['content_blocks.manage', 'Quản lý Content Blocks', 'content_blocks'],
        ['profile.edit_own', 'Sửa thông tin cá nhân', 'profile'],
        ['profile.change_password', 'Đổi mật khẩu', 'profile'],
        ['database.backup', 'Backup database', 'database'],
        ['database.restore', 'Restore database', 'database'],
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO permissions (permission_key, permission_name, category) VALUES (?, ?, ?)");
    foreach ($permissions as $perm) {
        $stmt->execute($perm);
    }
    echo "✓ Seeded permissions data" . $nl;
    
    // Seed role permissions - Admin gets all
    $pdo->exec("INSERT IGNORE INTO role_permissions (role, permission_key) SELECT 'admin', permission_key FROM permissions");
    
    // Manager permissions
    $managerPerms = ['users.view_team', 'users.create_user', 'users.edit_team', 'reports.view_team', 'reports.view_personal', 'reports.export', 'logs.view_team', 'content.manage_assigned', 'content.view', 'news.create', 'news.edit_own', 'news.publish', 'registrations.view_assigned', 'registrations.edit', 'registrations.export', 'cms.manage', 'cms.images', 'cms.texts', 'content_blocks.view', 'content_blocks.manage', 'profile.edit_own', 'profile.change_password'];
    $stmt = $pdo->prepare("INSERT IGNORE INTO role_permissions (role, permission_key) VALUES ('manager', ?)");
    foreach ($managerPerms as $perm) { $stmt->execute([$perm]); }
    
    // User permissions
    $userPerms = ['reports.view_personal', 'content.view', 'news.edit_own', 'registrations.view_assigned', 'profile.edit_own', 'profile.change_password'];
    $stmt = $pdo->prepare("INSERT IGNORE INTO role_permissions (role, permission_key) VALUES ('user', ?)");
    foreach ($userPerms as $perm) { $stmt->execute([$perm]); }
    echo "✓ Seeded role permissions" . $nl;
    
    // ==========================================
    // 4. ACTIVITY & AUDIT LOGS
    // ==========================================
    echo $nl . "📦 Creating logs tables..." . $nl;
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS activity_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            username VARCHAR(100),
            role VARCHAR(20),
            action VARCHAR(100) NOT NULL,
            target_type VARCHAR(50),
            target_id INT,
            details TEXT,
            ip_address VARCHAR(45),
            user_agent VARCHAR(500),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            INDEX idx_action (action),
            INDEX idx_created_at (created_at),
            INDEX idx_target (target_type, target_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS audit_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT DEFAULT NULL,
            action VARCHAR(50) NOT NULL,
            entity_type VARCHAR(50) DEFAULT NULL,
            entity_id INT DEFAULT NULL,
            old_values JSON DEFAULT NULL,
            new_values JSON DEFAULT NULL,
            ip_address VARCHAR(45) DEFAULT NULL,
            user_agent TEXT DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            INDEX idx_action (action),
            INDEX idx_entity (entity_type, entity_id),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ activity_logs and audit_logs tables created" . $nl;
    
    // ==========================================
    // 5. SYSTEM SETTINGS
    // ==========================================
    echo $nl . "📦 Creating system_settings table..." . $nl;
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS system_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(255) NOT NULL UNIQUE,
            setting_value TEXT,
            setting_type ENUM('text','textarea','json','boolean','number') DEFAULT 'text',
            description VARCHAR(500),
            is_encrypted TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Seed settings
    $settings = [
        ['google_sheets_credentials', NULL, 'json', 'Google Service Account JSON credentials'],
        ['google_sheets_sidebar_url', '', 'text', 'URL for Google Sheets sidebar'],
        ['session_timeout', '30', 'number', 'Session timeout in minutes'],
        ['enable_registration', '1', 'boolean', 'Enable user registration'],
        ['site_name', 'ICOGroup', 'text', 'Website name'],
        ['site_desc', 'Du học & Xuất khẩu lao động uy tín', 'textarea', 'Website description'],
        ['admin_email', 'info@icogroup.vn', 'text', 'Admin email'],
        ['admin_phone', '0822.314.555', 'text', 'Admin phone'],
        ['max_login_attempts', '5', 'number', 'Max login attempts'],
        ['maintenance_mode', '0', 'boolean', 'Maintenance mode'],
        ['email_notification_enabled', '1', 'boolean', 'Email notifications'],
    ];
    $stmt = $pdo->prepare("INSERT IGNORE INTO system_settings (setting_key, setting_value, setting_type, description) VALUES (?, ?, ?, ?)");
    foreach ($settings as $s) { $stmt->execute($s); }
    echo "✓ system_settings table created and seeded" . $nl;
    
    // ==========================================
    // 6. NEWS & STATISTICS
    // ==========================================
    echo $nl . "📦 Creating news and statistics tables..." . $nl;
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS news (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            slug VARCHAR(255) UNIQUE,
            excerpt TEXT,
            content LONGTEXT,
            image_url VARCHAR(500),
            category ENUM('tin-tuc', 'su-kien', 'thong-bao') DEFAULT 'tin-tuc',
            is_featured BOOLEAN DEFAULT FALSE,
            is_delete TINYINT(1) DEFAULT 0 COMMENT 'Soft delete: 0 = active, 1 = deleted',
            status ENUM('draft', 'published') DEFAULT 'published',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_created_at (created_at),
            INDEX idx_category (category),
            INDEX idx_status (status),
            INDEX idx_is_delete (is_delete)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS statistics (
            id INT AUTO_INCREMENT PRIMARY KEY,
            stat_key VARCHAR(100) UNIQUE NOT NULL,
            stat_value INT DEFAULT 0,
            stat_label VARCHAR(255),
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Seed statistics
    $pdo->exec("INSERT IGNORE INTO statistics (stat_key, stat_value, stat_label) VALUES 
        ('du_hoc_sinh', 17000, 'Du học sinh'),
        ('lao_dong', 38000, 'Lao động quốc tế'),
        ('doi_tac', 600, 'Đối tác doanh nghiệp'),
        ('truong_lien_ket', 300, 'Trường liên kết')
    ");
    
    // Seed sample news
    $pdo->exec("INSERT IGNORE INTO news (title, slug, excerpt, image_url, category, is_featured) VALUES 
        ('ICOGroup tổ chức kỷ niệm 43 năm Ngày Nhà giáo Việt Nam', 'icogroup-ky-niem-43-nam-ngay-nha-giao', 'ICOGroup tổ chức lễ kỷ niệm 43 năm Ngày Nhà giáo Việt Nam.', 'https://icogroup.vn/vnt_upload/news/11_2024/43_NAM_NGAY_NHA_GIAO_VN_1.jpg', 'su-kien', TRUE),
        ('Trường Đại học Pukyong Hàn Quốc làm việc tại ICOGroup', 'truong-pukyong-lam-viec-tai-icogroup', 'Trường Đại học Quốc gia Pukyong đến thăm ICOGroup.', 'https://icogroup.vn/vnt_upload/news/11_2024/TRUONG_DAI_HOC_PUKYONG.jpg', 'tin-tuc', TRUE),
        ('ICOGroup tiếp đón Tập đoàn Kaisei Nhật Bản', 'icogroup-tiep-don-kaisei', 'ICOGroup tiếp đón Tập đoàn Giáo dục Kaisei.', 'https://icogroup.vn/vnt_upload/news/11_2024/KAISEI_1.jpg', 'tin-tuc', FALSE)
    ");
    echo "✓ news and statistics tables created" . $nl;
    
    // ==========================================
    // 7. CMS TABLES
    // ==========================================
    echo $nl . "📦 Creating CMS tables..." . $nl;
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS site_images (
            id INT AUTO_INCREMENT PRIMARY KEY,
            image_key VARCHAR(100) UNIQUE NOT NULL,
            image_url VARCHAR(500) NOT NULL,
            alt_text VARCHAR(255) DEFAULT '',
            section VARCHAR(50) DEFAULT 'general',
            page VARCHAR(50) DEFAULT 'global',
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS site_texts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            text_key VARCHAR(100) UNIQUE NOT NULL,
            text_value TEXT,
            text_type ENUM('title', 'subtitle', 'paragraph', 'button', 'label', 'list') DEFAULT 'paragraph',
            section VARCHAR(50) DEFAULT 'general',
            page VARCHAR(50) DEFAULT 'global',
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Seed CMS Images - Complete data
    $pdo->exec("INSERT IGNORE INTO site_images (image_key, image_url, alt_text, section, page) VALUES 
        ('logo', 'https://www.icogroup.vn/vnt_upload/company/Logo_icogroup4x.png', 'ICOGroup Logo', 'header', 'global'),
        ('logo_mobile', 'https://www.icogroup.vn/vnt_upload/company/Logo_icogroup4x.png', 'ICOGroup Logo', 'header', 'global'),
        ('index_hero_slide_1_img', 'https://icogroup.vn/vnt_upload/weblink/banner_trang_chu_01.jpg', 'ICOGroup - Nơi tạo dựng tương lai', 'hero', 'index'),
        ('index_hero_slide_2_img', 'https://icogroup.vn/vnt_upload/weblink/banner_chu_04.jpg', 'Du học quốc tế', 'hero', 'index'),
        ('index_hero_slide_3_img', 'https://www.icogroup.vn/vnt_upload/news/02_2025/ICOGROUP_TUYEN_DUNG_23.jpg', 'Xuất khẩu lao động', 'hero', 'index'),
        ('index_about_bg', 'https://icogroup.vn/vnt_upload/weblink/banner_trang_chu_01.jpg', 'About Background', 'about', 'index'),
        ('index_eco_1_img', 'https://icogroup.vn/vnt_upload/service/Linkedin_3.jpg', 'Trung tâm Ngoại ngữ ICO', 'ecosystem', 'index'),
        ('index_eco_1_logo', 'https://icogroup.vn/vnt_upload/service/Logo_TTNN_ICO_24x_100.jpg', 'Logo TTNN', 'ecosystem', 'index'),
        ('index_eco_2_img', 'https://icogroup.vn/vnt_upload/service/khai_giang_icoschool.jpg', 'ICOSchool', 'ecosystem', 'index'),
        ('index_eco_2_logo', 'https://icogroup.vn/vnt_upload/service/mmicon2.jpg', 'Logo ICOSchool', 'ecosystem', 'index'),
        ('index_eco_3_img', 'https://icogroup.vn/vnt_upload/service/mmimg3.jpg', 'ICOCollege', 'ecosystem', 'index'),
        ('index_eco_3_logo', 'https://icogroup.vn/vnt_upload/service/mmicon3.jpg', 'Logo ICOCollege', 'ecosystem', 'index'),
        ('index_eco_4_img', 'https://icogroup.vn/vnt_upload/service/mmimg4.jpg', 'ICOCareer', 'ecosystem', 'index'),
        ('index_program_1_img', 'https://cdn-images.vtv.vn/562122370168008704/2023/7/26/untitled-1690344019340844974097.png', 'Du học Nhật Bản', 'programs', 'index'),
        ('index_program_2_img', 'https://icogroup.vn/vnt_upload/weblink/banner_chu_04.jpg', 'Du học Đức', 'programs', 'index'),
        ('index_program_3_img', 'https://icogroup.vn/vnt_upload/weblink/banner_chu_04.jpg', 'XKLĐ Nhật Bản', 'programs', 'index'),
        ('form_bg', 'https://www.icogroup.vn/vnt_upload/news/02_2025/ICOGROUP_TUYEN_DUNG_23.jpg', 'Form Background', 'form', 'index'),
        ('xkldjp_intro_img', 'https://icogroup.vn/vnt_upload/weblink/banner_chu_04.jpg', 'XKLĐ Nhật Bản', 'intro', 'xkldjp')
    ");
    
    // Seed CMS Texts - Complete data
    $pdo->exec("INSERT IGNORE INTO site_texts (text_key, text_value, text_type, section, page) VALUES 
        ('topbar_phone', '0822.314.555', 'label', 'header', 'global'),
        ('topbar_email', 'info@icogroup.vn', 'label', 'header', 'global'),
        ('facebook_url', 'https://facebook.com/icogroup', 'label', 'social', 'global'),
        ('youtube_url', 'https://youtube.com/icogroup', 'label', 'social', 'global'),
        ('zalo_url', 'https://zalo.me/icogroup', 'label', 'social', 'global'),
        ('footer_address', 'Số 360, đường Phan Đình Phùng, tỉnh Thái Nguyên', 'paragraph', 'footer', 'global'),
        ('footer_phone', '0822.314.555', 'label', 'footer', 'global'),
        ('footer_email', 'info@icogroup.vn', 'label', 'footer', 'global'),
        ('index_hero_slide_1_title', 'ICOGroup - Nơi Tạo Dựng Tương Lai', 'title', 'hero', 'index'),
        ('index_hero_slide_1_subtitle', 'Tập đoàn Giáo dục và Đào tạo nghề hàng đầu Việt Nam với hơn 15 năm kinh nghiệm', 'subtitle', 'hero', 'index'),
        ('index_hero_slide_2_title', 'Chương Trình Du Học Quốc Tế', 'title', 'hero', 'index'),
        ('index_hero_slide_2_subtitle', 'Nhật Bản • Đức • Hàn Quốc • Đài Loan', 'subtitle', 'hero', 'index'),
        ('index_hero_slide_3_title', 'Xuất Khẩu Lao Động Uy Tín', 'title', 'hero', 'index'),
        ('index_hero_slide_3_subtitle', 'Cơ hội việc làm với thu nhập cao tại nước ngoài', 'subtitle', 'hero', 'index'),
        ('index_about_title', 'Về ICOGroup', 'title', 'about', 'index'),
        ('index_about_subtitle', 'Tổ chức Giáo dục và Nhân lực Quốc tế ICO - Hơn 15 năm xây dựng và phát triển', 'subtitle', 'about', 'index'),
        ('index_about_history_title', 'Lịch Sử Hình Thành & Phát Triển', 'title', 'about', 'index'),
        ('index_about_history_desc', 'Với tầm nhìn dài hạn và quan điểm phát triển bền vững, ICOGroup đã trở thành một trong những thương hiệu uy tín về du học và xuất khẩu lao động tại Việt Nam.', 'paragraph', 'about', 'index'),
        ('index_mission', 'Nâng cao chất lượng nguồn nhân lực Việt Nam', 'paragraph', 'about', 'index'),
        ('index_vision', 'Tập đoàn phát triển nhân lực lớn nhất Việt Nam', 'paragraph', 'about', 'index'),
        ('index_core_values', 'Trí tuệ, Trung thực, Tận tâm', 'paragraph', 'about', 'index'),
        ('index_experience_badge', '🏆 Thành lập 2008 - 15+ năm kinh nghiệm', 'label', 'about', 'index'),
        ('stat_duhoc', '17000', 'label', 'stats', 'index'),
        ('stat_duhoc_label', 'Du học sinh', 'label', 'stats', 'index'),
        ('stat_laodong', '38000', 'label', 'stats', 'index'),
        ('stat_laodong_label', 'Lao động quốc tế', 'label', 'stats', 'index'),
        ('stat_doitac', '600', 'label', 'stats', 'index'),
        ('stat_doitac_label', 'Đối tác doanh nghiệp', 'label', 'stats', 'index'),
        ('stat_truong', '300', 'label', 'stats', 'index'),
        ('stat_truong_label', 'Trường liên kết', 'label', 'stats', 'index'),
        ('form_title', '🎯 ĐĂNG KÝ TƯ VẤN MIỄN PHÍ', 'title', 'form', 'index'),
        ('xkldjp_intro_title', 'Chương Trình Thực Tập Sinh Kỹ Năng', 'title', 'intro', 'xkldjp'),
        ('xkldjp_intro_desc', 'Nhật Bản là điểm đến hàng đầu của lao động Việt Nam với môi trường làm việc chuyên nghiệp, thu nhập cao và nhiều cơ hội phát triển.', 'paragraph', 'intro', 'xkldjp'),
        ('xkldjp_benefit_1', '💰 Thu nhập 30-40 triệu/tháng', 'label', 'intro', 'xkldjp'),
        ('xkldjp_benefit_2', '🏠 Hỗ trợ chỗ ở miễn phí', 'label', 'intro', 'xkldjp'),
        ('xkldjp_benefit_3', '✈️ Bay 0 đồng', 'label', 'intro', 'xkldjp'),
        ('xkldjp_benefit_4', '📋 Hợp đồng 3 năm', 'label', 'intro', 'xkldjp'),
        ('xkldjp_benefit_5', '🛡️ Bảo hiểm đầy đủ', 'label', 'intro', 'xkldjp')
    ");
    echo "✓ site_images and site_texts tables created" . $nl;
    
    // ==========================================
    // 8. CONTENT BLOCKS
    // ==========================================
    echo $nl . "📦 Creating content_blocks table..." . $nl;
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS content_blocks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            page_key VARCHAR(100) NOT NULL,
            block_order INT DEFAULT 0,
            block_type ENUM('section', 'card', 'info', 'banner') DEFAULT 'section',
            title TEXT DEFAULT NULL,
            image_url TEXT DEFAULT NULL,
            content LONGTEXT DEFAULT NULL,
            updated_by VARCHAR(100) DEFAULT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            is_active TINYINT(1) DEFAULT 1,
            INDEX idx_page_key (page_key),
            INDEX idx_block_order (block_order),
            INDEX idx_is_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ content_blocks table created" . $nl;
    
    // ==========================================
    // 9. CUSTOMERS & ORDERS
    // ==========================================
    echo $nl . "📦 Creating customers and orders tables..." . $nl;
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS customers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            age INT DEFAULT NULL,
            phone VARCHAR(20) DEFAULT NULL,
            email VARCHAR(255) DEFAULT NULL,
            identification VARCHAR(100) DEFAULT NULL,
            finance_status VARCHAR(100) DEFAULT NULL,
            desired_program VARCHAR(255) DEFAULT NULL,
            suitable_orders JSON DEFAULT NULL,
            notes TEXT DEFAULT NULL,
            assigned_user_id INT DEFAULT NULL,
            google_sheets_row_id INT DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at TIMESTAMP NULL DEFAULT NULL,
            INDEX idx_name (name),
            INDEX idx_phone (phone),
            INDEX idx_assigned_user (assigned_user_id),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_name VARCHAR(255) NOT NULL,
            description TEXT DEFAULT NULL,
            customer_id INT DEFAULT NULL,
            status ENUM('pending', 'processing', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
            requirements TEXT DEFAULT NULL,
            program_type VARCHAR(100) DEFAULT NULL,
            country VARCHAR(100) DEFAULT NULL,
            salary_range VARCHAR(100) DEFAULT NULL,
            age_range VARCHAR(50) DEFAULT NULL,
            identification_requirements VARCHAR(255) DEFAULT NULL,
            assigned_user_id INT DEFAULT NULL,
            google_sheets_row_id INT DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at TIMESTAMP NULL DEFAULT NULL,
            INDEX idx_order_name (order_name),
            INDEX idx_customer (customer_id),
            INDEX idx_status (status),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS google_sheets_config (
            id INT AUTO_INCREMENT PRIMARY KEY,
            sheet_type ENUM('customers', 'orders') NOT NULL,
            spreadsheet_id VARCHAR(255) NOT NULL,
            sheet_name VARCHAR(100) DEFAULT 'Sheet1',
            credentials_json TEXT DEFAULT NULL,
            last_sync_at TIMESTAMP NULL DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE INDEX idx_sheet_type (sheet_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ customers, orders, and google_sheets_config tables created" . $nl;
    
    // ==========================================
    // 10. USER (Registration form)
    // ==========================================
    echo $nl . "📦 Creating user table (registrations)..." . $nl;
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ho_ten VARCHAR(255) NOT NULL,
            sdt VARCHAR(20) NOT NULL,
            email VARCHAR(255) DEFAULT NULL,
            chuong_trinh VARCHAR(100) DEFAULT NULL,
            quoc_gia VARCHAR(100) DEFAULT NULL,
            ghi_chu TEXT DEFAULT NULL,
            ngay_nhan TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at TIMESTAMP NULL DEFAULT NULL,
            INDEX idx_ngay_nhan (ngay_nhan),
            INDEX idx_chuong_trinh (chuong_trinh),
            INDEX idx_quoc_gia (quoc_gia)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ user table created" . $nl;
    
    // ==========================================
    // 11. CONTENT PAGES (Legacy CMS storage)
    // ==========================================
    echo $nl . "📦 Creating content_pages table..." . $nl;
    
    // Check if table exists first
    $tableExists = $pdo->query("SHOW TABLES LIKE 'content_pages'")->rowCount() > 0;
    
    if (!$tableExists) {
        // Create new table with all columns
        $pdo->exec("
            CREATE TABLE content_pages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                section_key VARCHAR(100) UNIQUE NOT NULL,
                content_value TEXT,
                content_type VARCHAR(50) DEFAULT 'text',
                page VARCHAR(50) DEFAULT 'global',
                updated_by VARCHAR(100) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_section_key (section_key),
                INDEX idx_page (page)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    } else {
        // Table exists - add missing columns first (before any INSERT)
        try {
            $result = $pdo->query("SHOW COLUMNS FROM content_pages LIKE 'content_type'");
            if ($result->rowCount() === 0) {
                $pdo->exec("ALTER TABLE content_pages ADD COLUMN content_type VARCHAR(50) DEFAULT 'text' AFTER content_value");
                echo "  + Added content_type column" . $nl;
            }
        } catch (Exception $e) {}
        
        try {
            $result = $pdo->query("SHOW COLUMNS FROM content_pages LIKE 'page'");
            if ($result->rowCount() === 0) {
                $pdo->exec("ALTER TABLE content_pages ADD COLUMN page VARCHAR(50) DEFAULT 'global' AFTER content_type");
                echo "  + Added page column" . $nl;
            }
        } catch (Exception $e) {}
        
        try {
            $result = $pdo->query("SHOW COLUMNS FROM content_pages LIKE 'updated_by'");
            if ($result->rowCount() === 0) {
                $pdo->exec("ALTER TABLE content_pages ADD COLUMN updated_by VARCHAR(100) DEFAULT NULL AFTER page");
                echo "  + Added updated_by column" . $nl;
            }
        } catch (Exception $e) {}
    }
    
    // Seed content_pages - use simpler INSERT that works with both old and new table structures
    $pdo->exec("INSERT IGNORE INTO content_pages (section_key, content_value) VALUES 
        ('security_session_timeout', '30'),
        ('security_absolute_timeout', '480'),
        ('header_email', 'info@icogroup.vn'),
        ('header_phone', '0822314555'),
        ('header_phone_display', '0822.314.555')
    ");
    echo "✓ content_pages table created" . $nl;
    
    // ==========================================
    // 12. CONTACTS (Form submissions)
    // ==========================================
    echo $nl . "📦 Creating contacts table..." . $nl;
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS contacts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            email VARCHAR(255) DEFAULT NULL,
            phone VARCHAR(20) DEFAULT NULL,
            subject VARCHAR(255) DEFAULT NULL,
            message TEXT DEFAULT NULL,
            source VARCHAR(100) DEFAULT 'website',
            status ENUM('new', 'read', 'replied', 'closed') DEFAULT 'new',
            assigned_to INT DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at TIMESTAMP NULL DEFAULT NULL,
            INDEX idx_email (email),
            INDEX idx_phone (phone),
            INDEX idx_status (status),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ contacts table created" . $nl;
    
    // ==========================================
    // 13. CREATE DEFAULT ADMIN USER
    // ==========================================
    echo $nl . "👤 Creating default admin user..." . $nl;
    
    $userRepo = new AdminUserRepository();
    $existingAdmin = $userRepo->findByUsername('admin');
    
    if ($existingAdmin) {
        $userRepo->updatePassword($existingAdmin['id'], 'cris123');
        echo "✓ Updated admin password" . $nl;
    } else {
        $userId = $userRepo->createUser('admin', 'cris123', 'admin@icogroup.vn', 'admin');
        echo "✓ Created admin user (ID: {$userId})" . $nl;
    }
    
    // ==========================================
    // 12. CREATE STORAGE DIRECTORIES
    // ==========================================
    echo $nl . "📁 Creating storage directories..." . $nl;
    
    $dirs = [
        __DIR__ . '/storage',
        __DIR__ . '/storage/logs',
        __DIR__ . '/storage/cache',
        __DIR__ . '/storage/uploads',
        __DIR__ . '/uploads',
    ];
    
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
            echo "✓ Created: " . basename($dir) . $nl;
        }
    }
    
    // Create .htaccess for storage protection
    $htaccess = __DIR__ . '/storage/.htaccess';
    if (!file_exists($htaccess)) {
        file_put_contents($htaccess, "Deny from all\n");
        echo "✓ Created storage/.htaccess" . $nl;
    }
    
    // ==========================================
    // DONE
    // ==========================================
    echo $nl . str_repeat("=", 50) . $nl;
    echo "✅ Installation completed successfully!" . $nl;
    echo str_repeat("=", 50) . $nl;
    echo $nl . "🔐 Default Admin Credentials:" . $nl;
    echo "   Username: admin" . $nl;
    echo "   Password: cris123" . $nl;
    echo $nl . "🌐 Access URLs:" . $nl;
    echo "   Frontend: " . $config->getAppUrl() . "/frontend/" . $nl;
    echo "   Admin:    " . $config->getAppUrl() . "/admin/" . $nl;
    echo $nl . "⚠️  IMPORTANT: Delete this install.php file now!" . $nl;
    
} catch (Exception $e) {
    echo $nl . "❌ Installation failed!" . $nl;
    echo "Error: " . $e->getMessage() . $nl;
    
    if (isset($config) && $config->isDebug()) {
        echo $nl . "Stack trace:" . $nl . $e->getTraceAsString() . $nl;
    }
    
    exit(1);
}

if ($isWeb) echo "</pre>";
