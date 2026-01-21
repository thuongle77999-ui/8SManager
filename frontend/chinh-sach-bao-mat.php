<?php
include_once 'includes/content_helper.php';
$pageTitle = get_text('privacy_title', 'Chính Sách Bảo Mật');
$pageDescription = get_text('privacy_description', 'Chính sách bảo mật thông tin của ICOGroup');
include 'includes/header.php';
?>

<!-- PAGE BANNER -->
<?php
$header_bg = get_image('privacy_header_bg', 'https://icogroup.vn/vnt_upload/weblink/banner_trang_chu_01.jpg');
$header_style = $header_bg ? "background: url('$header_bg') no-repeat center center/cover;" : "background: linear-gradient(135deg, #1E293B, #334155);";
?>
<section class="page-banner" style="<?php echo $header_style; ?>">
    <h1><?php echo get_text('privacy_banner_title', '📄 Chính Sách Bảo Mật'); ?></h1>
    <p><?php echo get_text('privacy_banner_subtitle', 'Chúng tôi cam kết bảo vệ thông tin cá nhân của bạn'); ?></p>
    <div class="breadcrumb">
        <a href="index.php">Trang chủ</a>
        <span>/</span>
        <span>Chính sách bảo mật</span>
    </div>
</section>

<!-- CONTENT SECTION -->
<section class="section" style="background: #f9fafb;">
    <div class="container">
        <article style="max-width: 900px; margin: 0 auto; background: white; padding: 50px; border-radius: 15px; box-shadow: 0 5px 30px rgba(0,0,0,0.1);">
            
            <!-- Introduction -->
            <div style="margin-bottom: 40px;">
                <h2 style="color: var(--primary-blue); margin-bottom: 20px;">
                    <?php echo get_text('privacy_intro_title', '1. Giới Thiệu'); ?>
                </h2>
                <div style="line-height: 1.8; color: #333;">
                    <?php echo get_html_text('privacy_intro_content', 
                        'Chính sách bảo mật này mô tả cách ICOGroup thu thập, sử dụng và bảo vệ thông tin cá nhân của bạn khi bạn sử dụng dịch vụ của chúng tôi.'); 
                    ?>
                </div>
            </div>

            <!-- Data Collection -->
            <div style="margin-bottom: 40px;">
                <h2 style="color: var(--primary-blue); margin-bottom: 20px;">
                    <?php echo get_text('privacy_collection_title', '2. Thu Thập Thông Tin'); ?>
                </h2>
                <div style="line-height: 1.8; color: #333;">
                    <?php echo get_html_text('privacy_collection_content', 
                        '<p>Chúng tôi thu thập các thông tin sau:</p>
                        <ul>
                            <li>Thông tin cá nhân: Họ tên, năm sinh, địa chỉ, số điện thoại, email</li>
                            <li>Thông tin chương trình quan tâm: Du học, xuất khẩu lao động, đào tạo</li>
                            <li>Thông tin kỹ thuật: IP address, trình duyệt, thiết bị truy cập</li>
                        </ul>'); 
                    ?>
                </div>
            </div>

            <!-- Data Usage -->
            <div style="margin-bottom: 40px;">
                <h2 style="color: var(--primary-blue); margin-bottom: 20px;">
                    <?php echo get_text('privacy_usage_title', '3. Sử Dụng Thông Tin'); ?>
                </h2>
                <div style="line-height: 1.8; color: #333;">
                    <?php echo get_html_text('privacy_usage_content', 
                        '<p>Thông tin của bạn được sử dụng để:</p>
                        <ul>
                            <li>Tư vấn các chương trình phù hợp</li>
                            <li>Liên hệ hỗ trợ và giải đáp thắc mắc</li>
                            <li>Gửi thông tin về các chương trình mới</li>
                            <li>Cải thiện chất lượng dịch vụ</li>
                        </ul>'); 
                    ?>
                </div>
            </div>

            <!-- Data Protection -->
            <div style="margin-bottom: 40px;">
                <h2 style="color: var(--primary-blue); margin-bottom: 20px;">
                    <?php echo get_text('privacy_protection_title', '4. Bảo Vệ Thông Tin'); ?>
                </h2>
                <div style="line-height: 1.8; color: #333;">
                    <?php echo get_html_text('privacy_protection_content', 
                        'ICOGroup cam kết bảo vệ thông tin của bạn bằng các biện pháp bảo mật tiên tiến. Chúng tôi không chia sẻ thông tin cá nhân của bạn với bên thứ ba mà không có sự đồng ý của bạn.'); 
                    ?>
                </div>
            </div>

            <!-- Contact -->
            <div style="margin-top: 40px; padding: 25px; background: #f0f7ff; border-left: 4px solid var(--primary-blue); border-radius: 8px;">
                <h3 style="color: var(--primary-blue); margin-bottom: 15px;">
                    <?php echo get_text('privacy_contact_title', '📞 Liên Hệ'); ?>
                </h3>
                <p style="color: #555; line-height: 1.8;">
                    <?php echo get_html_text('privacy_contact_content', 
                        'Nếu bạn có bất kỳ câu hỏi nào về chính sách bảo mật này, vui lòng liên hệ với chúng tôi qua:<br>
                        📧 Email: info@icogroup.vn<br>
                        📞 Hotline: 0822.314.555<br>
                        📍 Địa chỉ: Số 360, Phan Đình Phùng, Thái Nguyên'); 
                    ?>
                </p>
            </div>

            <!-- Back Button -->
            <div style="margin-top: 40px; text-align: center;">
                <a href="index.php" class="hero-btn">← Quay lại trang chủ</a>
            </div>

        </article>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
