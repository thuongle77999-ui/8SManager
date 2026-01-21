<?php
$pageTitle = "ICOSchool - Trường THPT Chất lượng cao";
$pageDescription = "Trường THPT chất lượng cao, hoạt động theo mô hình chuyên ngữ; trang bị cho học sinh nền tảng kiến thức vững chắc cùng khả năng ngoại ngữ vượt trội.";
include 'includes/header.php';
include_once 'includes/content_helper.php';
?>

<!-- Hero Section - Section 0 -->
<?php if (is_section_visible('icoschool', 0)): ?>
<section class="ecosystem-hero" style="background: linear-gradient(135deg, #10B981 0%, #059669 100%);">
    <div class="ecosystem-hero-content">
        <a href="index.php" class="back-link">← Quay lại ICOGroup</a>
        <div class="ecosystem-logo">
            <img src="https://icogroup.vn/vnt_template/ico_vn/images/eco-ic2.png" alt="ICOSchool">
        </div>
        <h1>ICOSchool</h1>
        <p class="hero-slogan">Go Global! - Hãy bước ra thế giới</p>
        <p class="hero-desc">Trường THPT chất lượng cao, hoạt động theo mô hình chuyên ngữ; trang bị cho học sinh nền tảng kiến thức vững chắc cùng khả năng ngoại ngữ vượt trội.</p>
    </div>
</section>
<?php endif; ?>

<!-- Orientation Section - Section 1 -->
<?php if (is_section_visible('icoschool', 1)): ?>
<section class="section ecosystem-features">
    <div class="container">
        <div class="section-header">
            <h2>Định hướng ICOSchool</h2>
            <p>Xây dựng công dân toàn cầu với nền tảng vững chắc</p>
        </div>
        
        <div class="features-grid orientation-grid">
            <div class="feature-card orientation-card">
                <div class="feature-icon">📖</div>
                <h3>Chuyên sâu</h3>
                <p>Chương trình giáo dục chuyên sâu, đạt chuẩn quốc tế với phương pháp giảng dạy tiên tiến.</p>
            </div>
            
            <div class="feature-card orientation-card">
                <div class="feature-icon">⭐</div>
                <h3>Khác biệt</h3>
                <p>Định hướng chuyên ngữ với 5 ngoại ngữ: Anh, Nhật, Hàn, Đức, Trung Quốc.</p>
            </div>
            
            <div class="feature-card orientation-card">
                <div class="feature-icon">🌏</div>
                <h3>Hội nhập</h3>
                <p>Tạo cơ hội học tập và làm việc quốc tế cho học sinh ngay từ bậc THPT.</p>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Difference Section - Section 2 -->
<?php if (is_section_visible('icoschool', 2)): ?>
<section class="section difference-section" style="background: var(--bg-white);">
    <div class="container">
        <div class="section-header">
            <h2>Tạo nên sự khác biệt</h2>
        </div>
        
        <div class="difference-grid">
            <div class="difference-card">
                <div class="diff-icon">🗣️</div>
                <h3>Định hướng chuyên ngữ</h3>
                <p>ICOSchool là trường phổ thông liên cấp hoạt động theo định hướng trường chuyên ngữ. Học sinh có thể lựa chọn học một trong năm ngoại ngữ: Tiếng Anh, Tiếng Nhật, Tiếng Hàn, Tiếng Đức, và Tiếng Trung Quốc.</p>
            </div>
            
            <div class="difference-card">
                <div class="diff-icon">🎭</div>
                <h3>Hoạt động ngoại khóa đa dạng</h3>
                <p>Cuộc thi tranh biện, câu lạc bộ ngoại ngữ, sự kiện thể thao, giao lưu văn hóa - môi trường lý tưởng để phát triển toàn diện.</p>
            </div>
            
            <div class="difference-card">
                <div class="diff-icon">✈️</div>
                <h3>Cơ hội học tập quốc tế</h3>
                <p>Gia tăng cơ hội học tập trong nước và nước ngoài với hệ thống đối tác giáo dục rộng khắp.</p>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Student Profile Section - Section 3 -->
<?php if (is_section_visible('icoschool', 3)): ?>
<section class="section student-section">
    <div class="container">
        <div class="student-content">
            <div class="student-info">
                <h2>Học sinh tại ICOSchool</h2>
                <p class="highlight-text">Công dân toàn cầu ưu tú, thấm nhuần văn hóa Việt</p>
                <ul class="student-traits">
                    <li>✓ Biết ít nhất 1 ngoại ngữ</li>
                    <li>✓ Hiểu văn hóa các quốc gia</li>
                    <li>✓ Phát triển toàn diện tri thức</li>
                    <li>✓ Kỹ năng và nhân cách tốt</li>
                </ul>
            </div>
            <div class="student-image">
                <img src="https://icogroup.vn/vnt_upload/company/slide_1.jpg" alt="Học sinh ICOSchool">
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Scholarship Section - Section 4 -->
<?php if (is_section_visible('icoschool', 4)): ?>
<section class="section scholarship-section" style="background: linear-gradient(135deg, #F59E0B 0%, #FBBF24 100%); color: #1E293B;">
    <div class="container">
        <div class="scholarship-content">
            <div class="scholarship-icon">🎓</div>
            <h2>Chương trình Học bổng</h2>
            <p>Những chương trình học bổng của ICOSchool không chỉ là phần thưởng xứng đáng cho những thành tích xuất sắc, mà còn là nguồn động viên thiết thực, tiếp thêm động lực để các em vững bước trên hành trình chinh phục tri thức.</p>
            <a href="index.php#dangky" class="scholarship-btn">Tìm hiểu học bổng</a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- CTA Section - Section 5 -->
<?php if (is_section_visible('icoschool', 5)): ?>
<section class="section cta-section">
    <div class="container">
        <div class="cta-content">
            <h2>Đăng ký tham quan ICOSchool</h2>
            <p>Khám phá môi trường học tập hiện đại và chuyên nghiệp</p>
            <a href="index.php#dangky" class="cta-btn">Đăng ký ngay</a>
        </div>
    </div>
</section>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
