# Thiết Kế Cơ Sở Dữ Liệu - Web8s

## Sơ Đồ ERD (Entity Relationship Diagram)

```mermaid
erDiagram
    Users ||--o{ News : "tạo"
    Users ||--o{ CMS_Content : "cập nhật"
    Users ||--o{ Sessions : "có"
    Users ||--o{ Registrations : "đăng ký"
    Users }o--o{ Permissions : "qua Role_Permissions"
    Permissions ||--o{ Role_Permissions : "có"
    
    Users {
        int id PK
        varchar username UK
        varchar email UK
        varchar password_hash
        varchar full_name
        enum role "ADMIN, MANAGER, USER"
        enum status "active, inactive"
        timestamp created_at
        timestamp updated_at
        timestamp last_activity
    }
    
    Permissions {
        int id PK
        varchar name UK
        text description
        timestamp created_at
    }
    
    Role_Permissions {
        int id PK
        enum role "ADMIN, MANAGER, USER"
        int permission_id FK
        timestamp created_at
    }
    
    Registrations {
        int id PK
        int user_id FK "nullable"
        varchar full_name
        varchar email
        varchar phone
        varchar program_type
        varchar country
        text message
        enum status "pending, approved, rejected"
        timestamp created_at
        timestamp updated_at
    }
    
    Contacts {
        int id PK
        varchar name
        varchar email
        varchar phone
        varchar subject
        text message
        enum status "new, read, replied"
        timestamp created_at
        timestamp updated_at
    }
    
    News {
        int id PK
        varchar title
        varchar slug UK
        text content
        text excerpt
        varchar featured_image
        int author_id FK
        varchar category
        enum status "draft, published"
        timestamp published_at
        timestamp created_at
        timestamp updated_at
        int views
    }
    
    CMS_Content {
        int id PK
        varchar page_name
        varchar content_key
        text content_value "JSON/TEXT"
        enum content_type "text, html, image, json"
        int updated_by FK
        timestamp updated_at
    }
    
    Sessions {
        int id PK
        int user_id FK
        varchar session_token UK
        varchar ip_address
        text user_agent
        timestamp last_activity
        timestamp expires_at
        timestamp created_at
    }
    
    Settings {
        int id PK
        varchar setting_key UK
        text setting_value
        varchar setting_type
        text description
        timestamp updated_at
    }
```

## Mô Tả Chi Tiết Các Bảng

### 1. **Users** - Quản lý người dùng
Lưu trữ thông tin người dùng hệ thống với 3 cấp quyền:
- **ADMIN**: Toàn quyền quản trị
- **MANAGER**: Quản lý CMS và đăng ký
- **USER**: Người dùng thông thường

**Indexes:**
- Primary Key: `id`
- Unique: `username`, `email`
- Index: `role`, `status`, `last_activity`

---

### 2. **Permissions** - Quyền hạn
Định nghĩa các quyền trong hệ thống (ví dụ: manage_users, manage_cms, view_registrations)

**Indexes:**
- Primary Key: `id`
- Unique: `name`

---

### 3. **Role_Permissions** - Phân quyền theo vai trò
Ánh xạ quyền hạn cho từng vai trò

**Indexes:**
- Primary Key: `id`
- Foreign Key: `permission_id` → `Permissions(id)`
- Unique: `(role, permission_id)`

---

### 4. **Registrations** - Đăng ký chương trình
Lưu trữ thông tin đăng ký của người dùng cho các chương trình du học/xuất khẩu lao động

**Indexes:**
- Primary Key: `id`
- Foreign Key: `user_id` → `Users(id)`
- Index: `status`, `created_at`, `country`, `program_type`

---

### 5. **Contacts** - Liên hệ
Lưu trữ tin nhắn liên hệ từ khách hàng

**Indexes:**
- Primary Key: `id`
- Index: `status`, `created_at`

---

### 6. **News** - Tin tức
Quản lý bài viết tin tức

**Indexes:**
- Primary Key: `id`
- Unique: `slug`
- Foreign Key: `author_id` → `Users(id)`
- Index: `status`, `category`, `published_at`, `created_at`

---

### 7. **CMS_Content** - Nội dung CMS
Lưu trữ nội dung có thể chỉnh sửa qua CMS (banner, text, images)

**Indexes:**
- Primary Key: `id`
- Foreign Key: `updated_by` → `Users(id)`
- Unique: `(page_name, content_key)`
- Index: `page_name`, `content_type`

---

### 8. **Sessions** - Phiên đăng nhập
Quản lý phiên đăng nhập của người dùng

**Indexes:**
- Primary Key: `id`
- Unique: `session_token`
- Foreign Key: `user_id` → `Users(id)`
- Index: `expires_at`, `last_activity`

---

### 9. **Settings** - Cấu hình hệ thống
Lưu trữ các thiết lập hệ thống (session timeout, email config, etc.)

**Indexes:**
- Primary Key: `id`
- Unique: `setting_key`

---

## SQL Schema Creation Script

```sql
-- Users Table
CREATE TABLE Users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('ADMIN', 'MANAGER', 'USER') DEFAULT 'USER',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_activity TIMESTAMP NULL,
    INDEX idx_role (role),
    INDEX idx_status (status),
    INDEX idx_last_activity (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Permissions Table
CREATE TABLE Permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Role_Permissions Table
CREATE TABLE Role_Permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role ENUM('ADMIN', 'MANAGER', 'USER') NOT NULL,
    permission_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (permission_id) REFERENCES Permissions(id) ON DELETE CASCADE,
    UNIQUE KEY unique_role_permission (role, permission_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Registrations Table
CREATE TABLE Registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    program_type VARCHAR(50) NOT NULL,
    country VARCHAR(50) NOT NULL,
    message TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_created_at (created_at),
    INDEX idx_country (country),
    INDEX idx_program_type (program_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contacts Table
CREATE TABLE Contacts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'read', 'replied') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- News Table
CREATE TABLE News (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    content LONGTEXT NOT NULL,
    excerpt TEXT,
    featured_image VARCHAR(255),
    author_id INT NOT NULL,
    category VARCHAR(50),
    status ENUM('draft', 'published') DEFAULT 'draft',
    published_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    views INT DEFAULT 0,
    FOREIGN KEY (author_id) REFERENCES Users(id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_category (category),
    INDEX idx_published_at (published_at),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CMS_Content Table
CREATE TABLE CMS_Content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    page_name VARCHAR(100) NOT NULL,
    content_key VARCHAR(100) NOT NULL,
    content_value LONGTEXT,
    content_type ENUM('text', 'html', 'image', 'json') DEFAULT 'text',
    updated_by INT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES Users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_page_content (page_name, content_key),
    INDEX idx_page_name (page_name),
    INDEX idx_content_type (content_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sessions Table
CREATE TABLE Sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_token VARCHAR(255) UNIQUE NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(id) ON DELETE CASCADE,
    INDEX idx_expires_at (expires_at),
    INDEX idx_last_activity (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Settings Table
CREATE TABLE Settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type VARCHAR(50),
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## Dữ Liệu Mẫu (Seed Data)

### Permissions - Quyền mặc định
```sql
INSERT INTO Permissions (name, description) VALUES
('manage_users', 'Quản lý người dùng (tạo, sửa, xóa)'),
('manage_cms', 'Quản lý nội dung CMS'),
('manage_registrations', 'Quản lý đăng ký'),
('manage_contacts', 'Quản lý liên hệ'),
('manage_news', 'Quản lý tin tức'),
('view_dashboard', 'Xem dashboard'),
('manage_settings', 'Quản lý cài đặt hệ thống');
```

### Role_Permissions - Phân quyền theo vai trò
```sql
-- ADMIN có tất cả quyền
INSERT INTO Role_Permissions (role, permission_id)
SELECT 'ADMIN', id FROM Permissions;

-- MANAGER có quyền giới hạn
INSERT INTO Role_Permissions (role, permission_id)
SELECT 'MANAGER', id FROM Permissions 
WHERE name IN ('manage_cms', 'manage_registrations', 'manage_contacts', 'manage_news', 'view_dashboard');

-- USER chỉ có quyền xem
INSERT INTO Role_Permissions (role, permission_id)
SELECT 'USER', id FROM Permissions 
WHERE name IN ('view_dashboard');
```

### Settings - Cấu hình mặc định
```sql
INSERT INTO Settings (setting_key, setting_value, setting_type, description) VALUES
('session_timeout', '1800', 'integer', 'Thời gian timeout session (giây)'),
('session_warning_time', '300', 'integer', 'Thời gian cảnh báo trước khi timeout (giây)'),
('site_name', 'Web8s - Du học & XKLĐ', 'string', 'Tên website'),
('admin_email', 'admin@web8s.com', 'email', 'Email quản trị'),
('items_per_page', '10', 'integer', 'Số items mỗi trang'),
('maintenance_mode', 'false', 'boolean', 'Chế độ bảo trì');
```
