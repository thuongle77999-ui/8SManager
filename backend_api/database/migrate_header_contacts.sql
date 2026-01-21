-- DIRECT SQL MIGRATION: Sync header contacts to site_texts
-- Run this in phpMyAdmin or MySQL console

-- Step 1: Insert or Update header_email
INSERT INTO site_texts (text_key, text_value, updated_at)
SELECT 'header_email', content_value, NOW()
FROM content_pages
WHERE section_key = 'header_email'
ON DUPLICATE KEY UPDATE 
    text_value = VALUES(text_value),
    updated_at = NOW();

-- Step 2: Insert or Update header_phone
INSERT INTO site_texts (text_key, text_value, updated_at)
SELECT 'header_phone', content_value, NOW()
FROM content_pages
WHERE section_key = 'header_phone'
ON DUPLICATE KEY UPDATE 
    text_value = VALUES(text_value),
    updated_at = NOW();

-- Step 3: Insert or Update header_phone_display
INSERT INTO site_texts (text_key, text_value, updated_at)
SELECT 'header_phone_display', content_value, NOW()
FROM content_pages
WHERE section_key = 'header_phone_display'
ON DUPLICATE KEY UPDATE 
    text_value = VALUES(text_value),
    updated_at = NOW();

-- Verify the migration
SELECT 'VERIFICATION RESULTS:' as message;
SELECT text_key, text_value, updated_at 
FROM site_texts 
WHERE text_key IN ('header_email', 'header_phone', 'header_phone_display');
