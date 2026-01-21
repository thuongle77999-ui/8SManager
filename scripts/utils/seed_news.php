<?php
/**
 * seed_news.php
 * Script tạo bảng news và thêm dữ liệu mẫu
 * 
 * Vị trí: web8s/scripts/utils/seed_news.php
 * Chạy: http://localhost/web8s/scripts/utils/seed_news.php
 */

header('Content-Type: text/plain; charset=utf-8');

// ============ CẤU HÌNH ĐƯỜNG DẪN ============
$script_dir = __DIR__;                          // web8s/scripts/utils
$web8s_root = dirname(dirname($script_dir));    // web8s
$db_config = $web8s_root . '/backend_api/db_config.php';

echo "=== SEED NEWS DATA ===\n";
echo "Script location: $script_dir\n";
echo "Web8s root: $web8s_root\n";
echo "DB config: $db_config\n\n";

if (!file_exists($db_config)) {
    echo "LỖI: Không tìm thấy file db_config.php\n";
    exit;
}

require_once $db_config;

if (!isset($conn) || $conn->connect_error) {
    echo "LỖI: Không thể kết nối database\n";
    exit;
}

echo "Đã kết nối database thành công\n\n";

// ============ TẠO BẢNG NEWS ============
echo "Bước 1: Tạo bảng news...\n";

$create_news = "CREATE TABLE IF NOT EXISTS news (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE,
    excerpt TEXT,
    content LONGTEXT,
    image_url VARCHAR(500),
    category VARCHAR(50) DEFAULT 'tin-tuc',
    is_featured BOOLEAN DEFAULT FALSE,
    is_delete TINYINT(1) DEFAULT 0,
    view_count INT DEFAULT 0,
    status ENUM('draft', 'published') DEFAULT 'published',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if ($conn->query($create_news)) {
    echo "[OK] Bảng 'news' đã sẵn sàng\n";
} else {
    echo "[ERR] Lỗi tạo bảng: " . $conn->error . "\n";
}

// Tạo indexes
@$conn->query("CREATE INDEX idx_news_category ON news(category)");
@$conn->query("CREATE INDEX idx_news_status ON news(status)");
@$conn->query("CREATE INDEX idx_news_created_at ON news(created_at)");

// ============ THÊM DỮ LIỆU MẪU ============
echo "\nBước 2: Thêm tin tức mẫu...\n\n";

$sample_news = [
    [
        'title' => 'ICOGroup tổ chức kỷ niệm 43 năm Ngày Nhà giáo Việt Nam',
        'slug' => 'icogroup-ky-niem-43-nam-ngay-nha-giao',
        'excerpt' => 'ICOGroup tổ chức lễ kỷ niệm 43 năm Ngày Nhà giáo Việt Nam.',
        'content' => '<p>Ngày 20/11, ICOGroup đã long trọng tổ chức lễ kỷ niệm 43 năm Ngày Nhà giáo Việt Nam.</p>',
        'image_url' => 'https://icogroup.vn/vnt_upload/news/11_2024/43_NAM_NGAY_NHA_GIAO_VN_1.jpg',
        'category' => 'su-kien',
        'is_featured' => 1
    ],
    [
        'title' => 'Trường Đại học Pukyong Hàn Quốc làm việc tại ICOGroup',
        'slug' => 'truong-pukyong-lam-viec-tai-icogroup',
        'excerpt' => 'Trường Đại học Quốc gia Pukyong đến thăm và làm việc.',
        'content' => '<p>Đoàn đại biểu từ Trường Đại học Quốc gia Pukyong đã có chuyến thăm.</p>',
        'image_url' => 'https://icogroup.vn/vnt_upload/news/11_2024/TRUONG_DAI_HOC_PUKYONG.jpg',
        'category' => 'tin-tuc',
        'is_featured' => 1
    ],
    [
        'title' => 'ICOGroup tiếp đón Tập đoàn Kaisei Nhật Bản',
        'slug' => 'icogroup-tiep-don-kaisei',
        'excerpt' => 'ICOGroup vinh dự tiếp đón Tập đoàn Giáo dục Kaisei.',
        'content' => '<p>Lãnh đạo ICOGroup đã có buổi tiếp đón với Tập đoàn Kaisei.</p>',
        'image_url' => 'https://icogroup.vn/vnt_upload/news/11_2024/KAISEI_1.jpg',
        'category' => 'tin-tuc',
        'is_featured' => 0
    ],
    [
        'title' => 'Hội thảo Du học Đức 2024',
        'slug' => 'hoi-thao-du-hoc-duc-2024',
        'excerpt' => 'Hội thảo chia sẻ cơ hội du học Đức.',
        'content' => '<p>Hội thảo Du học Đức 2024 - Cơ hội việc làm và định cư.</p>',
        'image_url' => 'https://icogroup.vn/vnt_upload/news/09_2024/du_hoc_duc.jpg',
        'category' => 'su-kien',
        'is_featured' => 1
    ],
    [
        'title' => 'Thông báo tuyển sinh Du học Nhật Bản kỳ tháng 4/2025',
        'slug' => 'tuyen-sinh-du-hoc-nhat-ky-4-2025',
        'excerpt' => 'Tuyển sinh chương trình Du học Nhật Bản.',
        'content' => '<p>ICOGroup mở đợt tuyển sinh Du học Nhật Bản kỳ 4/2025.</p>',
        'image_url' => 'https://icogroup.vn/vnt_upload/news/10_2024/tuyen_sinh_nhat.jpg',
        'category' => 'thong-bao',
        'is_featured' => 0
    ],
    [
        'title' => 'ICOGroup ký kết hợp tác với 5 trường Đại học Hàn Quốc',
        'slug' => 'icogroup-ky-ket-hop-tac-5-truong-han-quoc',
        'excerpt' => 'Ký kết hợp tác với 5 trường Đại học Hàn Quốc.',
        'content' => '<p>ICOGroup đã ký kết biên bản hợp tác với 5 trường Đại học danh tiếng.</p>',
        'image_url' => 'https://icogroup.vn/vnt_upload/news/08_2024/ky_ket_han_quoc.jpg',
        'category' => 'tin-tuc',
        'is_featured' => 1
    ]
];

$added = 0;
$skipped = 0;

foreach ($sample_news as $news) {
    $check = $conn->prepare("SELECT id FROM news WHERE slug = ?");
    $check->bind_param("s", $news['slug']);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        echo "[SKIP] {$news['title']} (đã tồn tại)\n";
        $skipped++;
        $check->close();
        continue;
    }
    $check->close();

    $stmt = $conn->prepare("INSERT INTO news (title, slug, excerpt, content, image_url, category, is_featured, status, is_delete) VALUES (?, ?, ?, ?, ?, ?, ?, 'published', 0)");
    $stmt->bind_param(
        "ssssssi",
        $news['title'],
        $news['slug'],
        $news['excerpt'],
        $news['content'],
        $news['image_url'],
        $news['category'],
        $news['is_featured']
    );

    if ($stmt->execute()) {
        echo "[OK] {$news['title']}\n";
        $added++;
    } else {
        echo "[ERR] {$news['title']} - " . $stmt->error . "\n";
    }
    $stmt->close();
}

// Đếm tổng
$count = $conn->query("SELECT COUNT(*) as total FROM news WHERE status = 'published' AND (is_delete = 0 OR is_delete IS NULL)")->fetch_assoc()['total'];

echo "\n=== HOÀN TẤT ===\n";
echo "Đã thêm: $added tin\n";
echo "Bỏ qua: $skipped tin\n";
echo "Tổng tin tức trong DB: $count tin\n";

if (function_exists('closeConnection')) {
    closeConnection($conn);
}
?>