<?php
/**
 * Reseed CMS Data Script
 * Run this to restore missing CMS data (site_images, site_texts)
 * 
 * Usage: http://localhost/web8s/reseed_cms.php?confirm=1
 */

// Prevent running without confirmation
if (!isset($_GET['confirm'])) {
    echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Reseed CMS</title></head><body style='font-family: Arial; max-width: 800px; margin: 50px auto; padding: 20px;'>";
    echo "<h1>🔧 Reseed CMS Data</h1>";
    echo "<p>Script này sẽ thêm lại dữ liệu CMS bị thiếu (images, texts).</p>";
    echo "<p><strong>Lưu ý:</strong> Dữ liệu đã có sẽ KHÔNG bị ghi đè (INSERT IGNORE).</p>";
    echo "<p><a href='?confirm=1' style='padding: 15px 30px; background: #10B981; color: white; text-decoration: none; border-radius: 8px; font-size: 18px;'>✅ Thực hiện Reseed</a></p>";
    echo "</body></html>";
    exit;
}

require_once __DIR__ . '/autoloader.php';

use App\Core\Database;

$isWeb = php_sapi_name() !== 'cli';
$nl = $isWeb ? "<br>" : "\n";

if ($isWeb) echo "<pre style='font-family: monospace; background: #1a1a2e; color: #0f0; padding: 20px; border-radius: 10px;'>";

echo "🔧 Reseeding CMS Data..." . $nl . $nl;

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    echo "✓ Database connected" . $nl;
    
    // ==========================================
    // RESEED SITE_IMAGES
    // ==========================================
    echo $nl . "📷 Reseeding site_images..." . $nl;
    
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
    echo "✓ Site images reseeded" . $nl;
    
    // ==========================================
    // RESEED SITE_TEXTS
    // ==========================================
    echo $nl . "📝 Reseeding site_texts..." . $nl;
    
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
    echo "✓ Site texts reseeded" . $nl;
    
    // ==========================================
    // RESEED NEWS
    // ==========================================
    echo $nl . "📰 Reseeding news..." . $nl;
    
    $pdo->exec("INSERT IGNORE INTO news (title, slug, excerpt, image_url, category, is_featured) VALUES 
        ('ICOGroup tổ chức kỷ niệm 43 năm Ngày Nhà giáo Việt Nam', 'icogroup-ky-niem-43-nam-ngay-nha-giao', 'ICOGroup tổ chức lễ kỷ niệm 43 năm Ngày Nhà giáo Việt Nam.', 'https://icogroup.vn/vnt_upload/news/11_2024/43_NAM_NGAY_NHA_GIAO_VN_1.jpg', 'su-kien', TRUE),
        ('Trường Đại học Pukyong Hàn Quốc làm việc tại ICOGroup', 'truong-pukyong-lam-viec-tai-icogroup', 'Trường Đại học Quốc gia Pukyong đến thăm ICOGroup.', 'https://icogroup.vn/vnt_upload/news/11_2024/TRUONG_DAI_HOC_PUKYONG.jpg', 'tin-tuc', TRUE),
        ('ICOGroup tiếp đón Tập đoàn Kaisei Nhật Bản', 'icogroup-tiep-don-kaisei', 'ICOGroup tiếp đón Tập đoàn Giáo dục Kaisei.', 'https://icogroup.vn/vnt_upload/news/11_2024/KAISEI_1.jpg', 'tin-tuc', FALSE)
    ");
    echo "✓ News reseeded" . $nl;
    
    // ==========================================
    // VERIFY DATA
    // ==========================================
    echo $nl . "🔍 Verifying data..." . $nl;
    
    $countImages = $pdo->query("SELECT COUNT(*) FROM site_images")->fetchColumn();
    $countTexts = $pdo->query("SELECT COUNT(*) FROM site_texts")->fetchColumn();
    $countNews = $pdo->query("SELECT COUNT(*) FROM news")->fetchColumn();
    
    echo "  - site_images: {$countImages} records" . $nl;
    echo "  - site_texts: {$countTexts} records" . $nl;
    echo "  - news: {$countNews} records" . $nl;
    
    // ==========================================
    // DONE
    // ==========================================
    echo $nl . str_repeat("=", 50) . $nl;
    echo "✅ CMS data reseeded successfully!" . $nl;
    echo str_repeat("=", 50) . $nl;
    echo $nl . "🌐 Now refresh your frontend to see the forms!" . $nl;
    echo "⚠️ Delete this file after use: reseed_cms.php" . $nl;
    
} catch (Exception $e) {
    echo $nl . "❌ Error: " . $e->getMessage() . $nl;
    exit(1);
}

if ($isWeb) echo "</pre>";
?>
