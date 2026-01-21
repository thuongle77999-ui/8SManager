-- Add online status tracking columns to admin_users table

ALTER TABLE `admin_users`
ADD COLUMN `is_online` TINYINT(1) DEFAULT 0 COMMENT 'Online status: 1 = online, 0 = offline',
ADD COLUMN `last_seen` DATETIME NULL COMMENT 'Last seen timestamp';

-- Update existing users to be offline
UPDATE `admin_users` SET `is_online` = 0;

-- Add index for better query performance
CREATE INDEX idx_is_online ON `admin_users`(`is_online`);
CREATE INDEX idx_last_seen ON `admin_users`(`last_seen`);
