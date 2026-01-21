-- Script to add User Panel permissions
-- Run this in your database to add the new permissions

-- 1. Add new permissions
INSERT INTO permissions (permission_key, permission_name, description, category) VALUES
('user_panel.customers', 'Xem Khách hàng', 'Truy cập menu Khách hàng trong User Panel', 'user_panel'),
('user_panel.orders', 'Xem Đơn hàng', 'Truy cập menu Đơn hàng trong User Panel', 'user_panel'),
('user_panel.google_sheets', 'Xem Google Sheets', 'Truy cập menu Google Sheets trong User Panel', 'user_panel'),
('user_panel.open_sheet', 'Mở Google Sheet', 'Mở Google Sheet trong tab mới', 'user_panel')
ON DUPLICATE KEY UPDATE permission_name = VALUES(permission_name);

-- 2. Grant all 4 to Admin (automatic via existing trigger)
INSERT INTO role_permissions (role, permission_key)
SELECT 'admin', permission_key FROM permissions WHERE category = 'user_panel'
ON DUPLICATE KEY UPDATE role = role;

-- 3. Grant all 4 to Manager by default
INSERT INTO role_permissions (role, permission_key) VALUES
('manager', 'user_panel.customers'),
('manager', 'user_panel.orders'),
('manager', 'user_panel.google_sheets'),
('manager', 'user_panel.open_sheet')
ON DUPLICATE KEY UPDATE role = role;

-- 4. Grant customers and orders to User by default
INSERT INTO role_permissions (role, permission_key) VALUES
('user', 'user_panel.customers'),
('user', 'user_panel.orders')
ON DUPLICATE KEY UPDATE role = role;

-- Done! Now Admin can toggle these permissions in Settings > Permission Matrix
