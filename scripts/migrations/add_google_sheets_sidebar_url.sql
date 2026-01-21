-- Migration: Add Google Sheets Sidebar URL to system_settings
-- Description: Add setting for Google Sheets sidebar URL to enable cross-device/user persistence
-- Date: 2026-01-07

-- Insert default Google Sheets sidebar URL setting if it doesn't exist
INSERT INTO system_settings (setting_key, setting_value, description)
SELECT 'google_sheets_sidebar_url', '', 'URL for Google Sheets sidebar menu item - visible to all users'
WHERE NOT EXISTS (
    SELECT 1 FROM system_settings WHERE setting_key = 'google_sheets_sidebar_url'
);
