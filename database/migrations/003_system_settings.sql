-- System Settings Table
-- Stores custom application settings

CREATE TABLE IF NOT EXISTS `system_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(255) NOT NULL,
  `setting_value` text,
  `setting_type` enum('text','textarea','json','boolean','number') DEFAULT 'text',
  `description` varchar(500),
  `is_encrypted` tinyint(1) DEFAULT 0,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_type`, `description`) VALUES
('google_sheets_credentials', NULL, 'json', 'Google Service Account JSON credentials for Sheets API integration'),
('session_timeout', '30', 'number', 'Session timeout in minutes'),
('enable_registration', '1', 'boolean', 'Enable/disable user registration'),
('site_name', 'ICOGroup', 'text', 'Website name'),
('site_desc', 'Du học & Xuất khẩu lao động uy tín', 'textarea', 'Website description'),
('admin_email', 'info@icogroup.vn', 'text', 'Administrator email address'),
('admin_phone', '0822.314.555', 'text', 'Administrator phone number'),
('max_login_attempts', '5', 'number', 'Maximum login attempts before lockout'),
('maintenance_mode', '0', 'boolean', 'Enable maintenance mode'),
('email_notification_enabled', '1', 'boolean', 'Enable email notifications for new registrations')
ON DUPLICATE KEY UPDATE setting_key=setting_key;
