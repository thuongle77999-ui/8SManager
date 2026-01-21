<?php
$pageTitle = "ICOCareer - Hướng nghiệp quốc tế";
$pageDescription = "Hoạt động hướng nghiệp của ICOGroup nhằm tư vấn, định hướng cho học viên tham gia các chương trình du học, lao động quốc tế và trong nước.";
include 'includes/header.php';
include_once 'includes/content_helper.php';
?>

<!-- Hero Section - Section 0 -->
<?php if (is_section_visible('icocareer', 0)): ?>
<section class="ecosystem-hero" style="background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);">
    <div class="ecosystem-hero-content">
        <a href="index.php" class="back-link" style="color: #1E293B;">← Quay lại ICOGroup</a>
        <div class="ecosystem-logo">
            <img src="https://icogroup.vn/vnt_template/ico_vn/images/eco-ic4.png" alt="ICOCareer">
        </div>
        <h1 style="color: #1E293B;">ICOCareer</h1>
        <p class="hero-slogan" style="color: #1E293B;">Định hướng tương lai - Kết nối thành công</p>
        <p class="hero-desc" style="color: #374151;">Hoạt động hướng nghiệp không thể thiếu trong hành trình học tập và phát triển của học viên tại ICOGroup.</p>
    </div>
</section>
<?php endif; ?>

<!-- Target Audience Section - Section 1 -->
<?php if (is_section_visible('icocareer', 1)): ?>
<section class="section ecosystem-features">
    <div class="container">
        <div class="section-header">
            <h2>Đối tượng hướng nghiệp</h2>
            <p>Hỗ trợ mọi đối tượng tìm kiếm cơ hội phát triển</p>
        </div>
        
        <div class="audience-grid">
            <div class="audience-card">
                <div class="audience-icon">🎓</div>
                <h3>Học sinh THPT</h3>
                <p>Định hướng nghề nghiệp, lựa chọn ngành học phù hợp với năng lực và sở thích.</p>
            </div>
            
            <div class="audience-card">
                <div class="audience-icon">👨‍🎓</div>
                <h3>Sinh viên</h3>
                <p>Tư vấn du học, thực tập và cơ hội việc làm quốc tế.</p>
            </div>
            
            <div class="audience-card">
                <div class="audience-icon">👷</div>
                <h3>Người lao động</h3>
                <p>Cơ hội xuất khẩu lao động với thu nhập hấp dẫn.</p>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Programs Section - Section 2 -->
<?php if (is_section_visible('icocareer', 2)): ?>
<section class="section programs-section" style="background: var(--bg-white);">
    <div class="container">
        <div class="section-header">
            <h2>Chương trình hướng nghiệp</h2>
        </div>
        
        <div class="programs-grid">
            <div class="program-card-lg">
                <div class="program-icon">✈️</div>
                <h3>Du học</h3>
                <p>Tư vấn và hỗ trợ du học các nước: Nhật Bản, Đức, Hàn Quốc, Đài Loan...</p>
                <ul>
                    <li>Du học nghề</li>
                    <li>Du học đại học</li>
                    <li>Du học thạc sĩ</li>
                </ul>
                <a href="nhat.php" class="program-link">Tìm hiểu thêm →</a>
            </div>
            
            <div class="program-card-lg">
                <div class="program-icon">🌍</div>
                <h3>Lao động quốc tế</h3>
                <p>Xuất khẩu lao động sang các nước phát triển với mức thu nhập cao.</p>
                <ul>
                    <li>Thực tập sinh kỹ năng</li>
                    <li>Kỹ sư</li>
                    <li>Điều dưỡng viên</li>
                </ul>
                <a href="xkldjp.php" class="program-link">Tìm hiểu thêm →</a>
            </div>
            
            <div class="program-card-lg">
                <div class="program-icon">🏢</div>
                <h3>Lao động trong nước</h3>
                <p>Kết nối với các doanh nghiệp hàng đầu trong nước.</p>
                <ul>
                    <li>Việc làm doanh nghiệp FDI</li>
                    <li>Thực tập sinh</li>
                    <li>Việc làm part-time</li>
                </ul>
                <a href="lienhe.php" class="program-link">Liên hệ tư vấn →</a>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Pillars Section - Section 3 -->
<?php if (is_section_visible('icocareer', 3)): ?>
<section class="section pillars-section">
    <div class="container">
        <div class="section-header">
            <h2>Trụ cột hướng nghiệp</h2>
        </div>
        
        <div class="pillars-grid">
            <div class="pillar-card">
                <span class="pillar-number">01</span>
                <h3>Tư vấn tuyển sinh</h3>
                <p>Hỗ trợ học viên lựa chọn chương trình học phù hợp.</p>
            </div>
            
            <div class="pillar-card">
                <span class="pillar-number">02</span>
                <h3>Tư vấn nghề nghiệp</h3>
                <p>Định hướng nghề nghiệp dựa trên năng lực và xu hướng thị trường.</p>
            </div>
            
            <div class="pillar-card">
                <span class="pillar-number">03</span>
                <h3>Thực tập & trải nghiệm</h3>
                <p>Kết nối cơ hội thực tập tại các doanh nghiệp uy tín.</p>
            </div>
            
            <div class="pillar-card">
                <span class="pillar-number">04</span>
                <h3>Đào tạo kỹ năng</h3>
                <p>Trang bị kỹ năng mềm và kỹ năng nghề nghiệp cần thiết.</p>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Network Section - Section 4 -->
<?php if (is_section_visible('icocareer', 4)): ?>
<section class="section network-section" style="background: linear-gradient(135deg, #1E3A5F 0%, #0F172A 100%); color: white;">
    <div class="container">
        <div class="section-header" style="color: white;">
            <h2>Mạng lưới đối tác rộng khắp</h2>
        </div>
        
        <div class="network-grid">
            <div class="network-item">
                <span class="network-number">1,000+</span>
                <span class="network-label">Trường THPT, CĐ, ĐH trong nước</span>
            </div>
            <div class="network-item">
                <span class="network-number">300+</span>
                <span class="network-label">Trường & doanh nghiệp quốc tế</span>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- CTA Section - Section 5 -->
<?php if (is_section_visible('icocareer', 5)): ?>
<section class="section cta-section">
    <div class="container">
        <div class="cta-content">
            <h2>Bắt đầu hành trình của bạn</h2>
            <p>Đăng ký nhận tư vấn hướng nghiệp miễn phí</p>
            <a href="index.php#dangky" class="cta-btn">Đăng ký ngay</a>
        </div>
    </div>
</section>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
