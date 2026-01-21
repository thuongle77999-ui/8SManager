<?php
include_once 'includes/content_helper.php';
$pageTitle = get_text('terms_title', 'Điều Khoản Sử Dụng');
$pageDescription = get_text('terms_description', 'Điều khoản và điều kiện sử dụng dịch vụ của ICOGroup');
include 'includes/header.php';
?>

<!-- PAGE BANNER -->
<?php
$header_bg = get_image('terms_header_bg', 'https://icogroup.vn/vnt_upload/weblink/banner_trang_chu_01.jpg');
$header_style = $header_bg ? "background: url('$header_bg') no-repeat center center/cover;" : "background: linear-gradient(135deg, #1E293B, #334155);";
?>
<section class="page-banner" style="<?php echo $header_style; ?>">
    <h1><?php echo get_text('terms_banner_title', '📋 Điều Khoản Sử Dụng'); ?></h1>
    <p><?php echo get_text('terms_banner_subtitle', 'Vui lòng đọc kỹ các điều khoản trước khi sử dụng dịch vụ'); ?></p>
    <div class="breadcrumb">
        <a href="index.php">Trang chủ</a>
        <span>/</span>
        <span>Điều khoản sử dụng</span>
    </div>
</section>

<!-- CONTENT SECTION -->
<section class="section" style="background: #f9fafb;">
    <div class="container">
        <article style="max-width: 900px; margin: 0 auto; background: white; padding: 50px; border-radius: 15px; box-shadow: 0 5px 30px rgba(0,0,0,0.1);">
            
            <!-- Acceptance -->
            <div style="margin-bottom: 40px;">
                <h2 style="color: var(--primary-blue); margin-bottom: 20px;">
                    <?php echo get_text('terms_acceptance_title', '1. Chấp Nhận Điều Khoản'); ?>
                </h2>
                <div style="line-height: 1.8; color: #333;">
                    <?php echo get_html_text('terms_acceptance_content', 
                        'Bằng việc truy cập và sử dụng website này, bạn đồng ý tuân thủ các điều khoản và điều kiện sử dụng được nêu dưới đây. Nếu bạn không đồng ý với bất kỳ phần nào của điều khoản này, vui lòng không sử dụng dịch vụ của chúng tôi.'); 
                    ?>
                </div>
            </div>

            <!-- Services -->
            <div style="margin-bottom: 40px;">
                <h2 style="color: var(--primary-blue); margin-bottom: 20px;">
                    <?php echo get_text('terms_services_title', '2. Dịch Vụ Cung Cấp'); ?>
                </h2>
                <div style="line-height: 1.8; color: #333;">
                    <?php echo get_html_text('terms_services_content', 
                        '<p>ICOGroup cung cấp các dịch vụ sau:</p>
                        <ul>
                            <li>Tư vấn du học Nhật Bản, Hàn Quốc, Đức, Đài Loan</li>
                            <li>Xuất khẩu lao động quốc tế</li>
                            <li>Đào tạo ngoại ngữ và nghề</li>
                            <li>Hướng nghiệp và tư vấn việc làm</li>
                        </ul>
                        <p>Chúng tôi cam kết cung cấp thông tin chính xác và hỗ trợ tận tâm cho khách hàng.</p>'); 
                    ?>
                </div>
            </div>

            <!-- User Responsibilities -->
            <div style="margin-bottom: 40px;">
                <h2 style="color: var(--primary-blue); margin-bottom: 20px;">
                    <?php echo get_text('terms_responsibilities_title', '3. Trách Nhiệm Người Dùng'); ?>
                </h2>
                <div style="line-height: 1.8; color: #333;">
                    <?php echo get_html_text('terms_responsibilities_content', 
                        '<p>Khi sử dụng dịch vụ của chúng tôi, bạn cam kết:</p>
                        <ul>
                            <li>Cung cấp thông tin chính xác và trung thực</li>
                            <li>Không sử dụng dịch vụ cho mục đích bất hợp pháp</li>
                            <li>Tôn trọng quyền sở hữu trí tuệ của ICOGroup</li>
                            <li>Không sao chép, phân phối nội dung mà không có sự cho phép</li>
                        </ul>'); 
                    ?>
                </div>
            </div>

            <!-- Limitation -->
            <div style="margin-bottom: 40px;">
                <h2 style="color: var(--primary-blue); margin-bottom: 20px;">
                    <?php echo get_text('terms_limitation_title', '4. Giới Hạn Trách Nhiệm'); ?>
                </h2>
                <div style="line-height: 1.8; color: #333;">
                    <?php echo get_html_text('terms_limitation_content', 
                        'ICOGroup không chịu trách nhiệm cho các thiệt hại gián tiếp phát sinh từ việc sử dụng hoặc không thể sử dụng dịch vụ của chúng tôi. Chúng tôi nỗ lực cung cấp thông tin chính xác nhưng không đảm bảo tính đầy đủ hoặc cập nhật của mọi thông tin trên website.'); 
                    ?>
                </div>
            </div>

            <!-- Changes -->
            <div style="margin-bottom: 40px;">
                <h2 style="color: var(--primary-blue); margin-bottom: 20px;">
                    <?php echo get_text('terms_changes_title', '5. Thay Đổi Điều Khoản'); ?>
                </h2>
                <div style="line-height: 1.8; color: #333;">
                    <?php echo get_html_text('terms_changes_content', 
                        'ICOGroup có quyền thay đổi các điều khoản này bất cứ lúc nào. Mọi thay đổi sẽ có hiệu lực ngay khi được đăng tải trên website. Việc bạn tiếp tục sử dụng dịch vụ sau khi có thay đổi đồng nghĩa với việc bạn chấp nhận các điều khoản mới.'); 
                    ?>
                </div>
            </div>

            <!-- Contact -->
            <div style="margin-top: 40px; padding: 25px; background: #fff3e6; border-left: 4px solid var(--accent-orange); border-radius: 8px;">
                <h3 style="color: var(--accent-orange); margin-bottom: 15px;">
                    <?php echo get_text('terms_contact_title', '📞 Thông Tin Liên Hệ'); ?>
                </h3>
                <p style="color: #555; line-height: 1.8;">
                    <?php echo get_html_text('terms_contact_content', 
                        'Mọi thắc mắc về điều khoản sử dụng, vui lòng liên hệ:<br>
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
