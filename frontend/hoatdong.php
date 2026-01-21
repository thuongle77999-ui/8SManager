<?php
include_once 'includes/content_helper.php';
$pageTitle = "Hoạt động";
$pageDescription = "Tin tức và hoạt động nổi bật của ICOGroup - Cập nhật các sự kiện, hội thảo, chương trình hướng nghiệp.";
include 'includes/header.php';
?>

<!-- PAGE BANNER -->
<?php
$header_bg = get_image('hoatdong_header_bg', '');
$header_style = $header_bg ? "background: url('$header_bg') no-repeat center center/cover;" : "";
?>
<section class="page-banner" style="<?php echo $header_style; ?>">
    <h1>Tin Tức & Hoạt Động</h1>
    <p>Cập nhật những thông tin mới nhất từ ICOGroup</p>
    <div class="breadcrumb">
        <a href="index.php">Trang chủ</a>
        <span>/</span>
        <span>Hoạt động</span>
    </div>
</section>

<!-- NEWS GRID -->
<section class="section news-section">
    <div class="container">
        <style>
            .news-item {
                display: block; /* Default display */
            }
            .news-item.hidden-news {
                display: none;
            }
            .news-grid {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 30px;
            }
            @media (max-width: 992px) {
                .news-grid {
                    grid-template-columns: repeat(2, 1fr);
                }
            }
            @media (max-width: 576px) {
                .news-grid {
                    grid-template-columns: 1fr;
                }
            }
        </style>
        <div class="news-grid" id="newsGrid">

            <?php
            // Pagination Configuration
            $limit = 6; // 6 items per page as requested
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            if ($page < 1) $page = 1;
            $offset = ($page - 1) * $limit;

            // Fetch news with pagination
            $apiUrl = "http://localhost/web8s/backend_api/news_api.php?limit=$limit&offset=$offset&return_meta=1";
            
            $newsData = @file_get_contents($apiUrl);
            $newsItems = [];
            $totalItems = 0;
            
            if ($newsData) {
                $response = json_decode($newsData, true);
                if (isset($response['data']) && is_array($response['data'])) {
                    $newsItems = $response['data'];
                    $totalItems = $response['total'];
                }
            }

            if (count($newsItems) > 0) {
                foreach ($newsItems as $news) {
                    $image = !empty($news['image_url']) ? $news['image_url'] : 'https://via.placeholder.com/400x250?text=No+Image';
                    $title = htmlspecialchars($news['title']);
                    $date = date('d/m/Y', strtotime($news['created_at']));
                    $newsId = $news['id'];
                    ?>
                    <div class="news-card news-item" onclick="window.location='tin-tuc.php?id=<?php echo $newsId; ?>'" style="cursor:pointer">
                        <div class="news-image">
                            <img src="<?php echo $image; ?>" alt="<?php echo $title; ?>">
                        </div>
                        <div class="news-content">
                            <div class="news-date">📅 <?php echo $date; ?></div>
                            <h3><?php echo $title; ?></h3>
                        </div>
                    </div>
                    <?php
                }
            } else {
                echo '<p style="text-align:center; color:#888; grid-column: 1/-1;">Chưa có tin tức nào.</p>';
            }
            ?>
        </div>
        
        <!-- Pagination Controls -->
        <?php 
        $totalPages = ceil($totalItems / $limit);
        if ($totalPages > 1): 
        ?>
        <div class="pagination" style="display: flex; justify-content: center; gap: 8px; margin-top: 40px;">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?>" class="page-link" style="padding: 8px 16px; border: 1px solid #ddd; border-radius: 4px; text-decoration: none; color: #333;">&laquo; Trước</a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?php echo $i; ?>" class="page-link <?php echo ($i === $page) ? 'active' : ''; ?>" 
                   style="padding: 8px 16px; border: 1px solid #ddd; border-radius: 4px; text-decoration: none; color: <?php echo ($i === $page) ? 'white' : '#333'; ?>; background-color: <?php echo ($i === $page) ? '#007bff' : 'transparent'; ?>; border-color: <?php echo ($i === $page) ? '#007bff' : '#ddd'; ?>;">
                   <?php echo $i; ?>
                </a>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page + 1; ?>" class="page-link" style="padding: 8px 16px; border: 1px solid #ddd; border-radius: 4px; text-decoration: none; color: #333;">Sau &raquo;</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
