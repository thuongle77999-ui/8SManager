-- ICOGroup Database Migration
-- Version: 002
-- Description: Customers and Orders tables for User module

-- =============================================
-- Customers Table (Quản lý khách hàng)
-- =============================================
CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    age INT DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    email VARCHAR(255) DEFAULT NULL,
    identification VARCHAR(100) DEFAULT NULL COMMENT 'Nhận dạng: xăm, không xăm, sẹo...',
    finance_status VARCHAR(100) DEFAULT NULL COMMENT 'Tốt, Trung bình, Cần hỗ trợ',
    desired_program VARCHAR(255) DEFAULT NULL COMMENT 'Chương trình mong muốn',
    suitable_orders JSON DEFAULT NULL COMMENT 'Danh sách đơn hàng phù hợp',
    notes TEXT DEFAULT NULL,
    assigned_user_id INT DEFAULT NULL COMMENT 'Nhân viên phụ trách',
    google_sheets_row_id INT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_name (name),
    INDEX idx_phone (phone),
    INDEX idx_assigned_user (assigned_user_id),
    INDEX idx_finance_status (finance_status),
    INDEX idx_desired_program (desired_program),
    INDEX idx_created_at (created_at),
    CONSTRAINT fk_customer_user FOREIGN KEY (assigned_user_id) 
        REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- Orders Table (Quản lý đơn hàng)
-- =============================================
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_name VARCHAR(255) NOT NULL,
    description TEXT DEFAULT NULL,
    customer_id INT DEFAULT NULL,
    status ENUM('pending', 'processing', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    requirements TEXT DEFAULT NULL COMMENT 'Yêu cầu đơn hàng',
    program_type VARCHAR(100) DEFAULT NULL COMMENT 'Du học, XKLĐ...',
    country VARCHAR(100) DEFAULT NULL,
    salary_range VARCHAR(100) DEFAULT NULL,
    age_range VARCHAR(50) DEFAULT NULL,
    identification_requirements VARCHAR(255) DEFAULT NULL COMMENT 'Yêu cầu nhận dạng',
    assigned_user_id INT DEFAULT NULL,
    google_sheets_row_id INT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_order_name (order_name),
    INDEX idx_customer (customer_id),
    INDEX idx_status (status),
    INDEX idx_program_type (program_type),
    INDEX idx_country (country),
    INDEX idx_assigned_user (assigned_user_id),
    INDEX idx_created_at (created_at),
    CONSTRAINT fk_order_customer FOREIGN KEY (customer_id) 
        REFERENCES customers(id) ON DELETE SET NULL,
    CONSTRAINT fk_order_user FOREIGN KEY (assigned_user_id) 
        REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- Google Sheets Config Table
-- =============================================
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
