<?php
/**
 * SEO Helper - Schema.org & Open Graph Meta Tags
 * Generates structured data and social media meta tags
 */

/**
 * Generate Schema.org JSON-LD for Organization
 */
function generate_organization_schema() {
    $schema = [
        "@context" => "https://schema.org",
        "@type" => "EducationalOrganization",
        "name" => "ICOGroup",
        "alternateName" => "Công ty Cổ phần Quốc tế ICO",
        "url" => "https://icogroup.vn",
        "logo" => "https://www.icogroup.vn/vnt_upload/company/Logo_icogroup4x.png",
        "description" => get_text('site_description', 'Tập đoàn Giáo dục và Đào tạo nghề hàng đầu Việt Nam với hơn 15 năm kinh nghiệm'),
        "foundingDate" => "2008",
        "email" => get_text('header_email', 'info@icogroup.vn'),
        "telephone" => get_text('header_phone', '0822314555'),
        "address" => [
            "@type" => "PostalAddress",
            "streetAddress" => get_text('global_footer_address', 'Số 360, đường Phan Đình Phùng'),
            "addressLocality" => "Thái Nguyên",
            "addressCountry" => "VN"
        ],
        "sameAs" => [
            get_text('global_facebook_url', 'https://facebook.com/icogroup'),
            get_text('global_youtube_url', 'https://youtube.com/@icogroup'),
            get_text('global_zalo_url', 'https://zalo.me/0822314555')
        ]
    ];
    
    return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . '</script>';
}

/**
 * Generate Schema.org JSON-LD for Breadcrumbs
 */
function generate_breadcrumb_schema($items) {
    if (empty($items)) return '';
    
    $listItems = [];
    foreach ($items as $position => $item) {
        $listItems[] = [
            "@type" => "ListItem",
            "position" => $position + 1,
            "name" => $item['name'],
            "item" => isset($item['url']) ? $item['url'] : null
        ];
    }
    
    $schema = [
        "@context" => "https://schema.org",
        "@type" => "BreadcrumbList",
        "itemListElement" => $listItems
    ];
    
    return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . '</script>';
}

/**
 * Generate Schema.org for Article/NewsArticle
 */
function generate_article_schema($article) {
    $schema = [
        "@context" => "https://schema.org",
        "@type" => "NewsArticle",
        "headline" => $article['title'] ?? '',
        "image" => $article['image_url'] ?? '',
        "datePublished" => $article['created_at'] ?? date('c'),
        "dateModified" => $article['updated_at'] ?? $article['created_at'] ?? date('c'),
        "author" => [
            "@type" => "Organization",
            "name" => "ICOGroup"
        ],
        "publisher" => [
            "@type" => "Organization",
            "name" => "ICOGroup",
            "logo" => [
                "@type" => "ImageObject",
                "url" => "https://www.icogroup.vn/vnt_upload/company/Logo_icogroup4x.png"
            ]
        ],
        "description" => strip_tags($article['content'] ?? '')
    ];
    
    if (isset($article['content'])) {
        $schema['articleBody'] = strip_tags($article['content']);
    }
    
    return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . '</script>';
}

/**
 * Generate Schema.org for Course/EducationalProgram
 */
function generate_course_schema($program) {
    $schema = [
        "@context" => "https://schema.org",
        "@type" => "Course",
        "name" => $program['name'] ?? '',
        "description" => $program['description'] ?? '',
        "provider" => [
            "@type" => "Organization",
            "name" => "ICOGroup",
            "sameAs" => "https://icogroup.vn"
        ]
    ];
    
    if (isset($program['duration'])) {
        $schema['timeRequired'] = $program['duration'];
    }
    
    if (isset($program['cost'])) {
        $schema['offers'] = [
            "@type" => "Offer",
            "price" => $program['cost'],
            "priceCurrency" => "VND"
        ];
    }
    
    return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . '</script>';
}

/**
 * Generate Open Graph Meta Tags
 */
function generate_og_tags($data) {
    $defaults = [
        'title' => get_text('site_title', 'ICOGroup - Tập đoàn Giáo dục và Đào tạo nghề hàng đầu Việt Nam'),
        'description' => get_text('site_description', 'Du học Nhật Bản, Đức, Hàn Quốc. Xuất khẩu lao động uy tín. Hơn 15 năm kinh nghiệm.'),
        'image' => 'https://icogroup.vn/vnt_upload/weblink/banner_trang_chu_01.jpg',
        'url' => 'https://' . ($_SERVER['HTTP_HOST'] ?? 'icogroup.vn') . ($_SERVER['REQUEST_URI'] ?? ''),
        'type' => 'website',
        'site_name' => 'ICOGroup'
    ];
    
    $og = array_merge($defaults, $data);
    
    $tags = '';
    $tags .= '<meta property="og:title" content="' . htmlspecialchars($og['title']) . '">' . "\n";
    $tags .= '<meta property="og:description" content="' . htmlspecialchars($og['description']) . '">' . "\n";
    $tags .= '<meta property="og:image" content="' . htmlspecialchars($og['image']) . '">' . "\n";
    $tags .= '<meta property="og:url" content="' . htmlspecialchars($og['url']) . '">' . "\n";
    $tags .= '<meta property="og:type" content="' . htmlspecialchars($og['type']) . '">' . "\n";
    $tags .= '<meta property="og:site_name" content="' . htmlspecialchars($og['site_name']) . '">' . "\n";
    $tags .= '<meta property="og:locale" content="vi_VN">' . "\n";
    
    // Twitter Card
    $tags .= '<meta name="twitter:card" content="summary_large_image">' . "\n";
    $tags .= '<meta name="twitter:title" content="' . htmlspecialchars($og['title']) . '">' . "\n";
    $tags .= '<meta name="twitter:description" content="' . htmlspecialchars($og['description']) . '">' . "\n";
    $tags .= '<meta name="twitter:image" content="' . htmlspecialchars($og['image']) . '">' . "\n";
    
    return $tags;
}

/**
 * Get current page URL
 */
function get_current_url() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    return $protocol . '://' . $host . $uri;
}

/**
 * Get page-specific OG image
 */
function get_page_og_image($page) {
    $images = [
        'nhat' => get_image('nhat_about_img', 'https://cdn-images.vtv.vn/562122370168008704/2023/7/26/untitled-1690344019340844974097.png'),
        'duc' => get_image('duc_about_img', 'https://icogroupvn.wordpress.com/wp-content/uploads/2017/03/du-hoc-duc-ico-cho-tuong-lai-tuoi-sang-01.jpg'),
        'han' => get_image('han_about_img', 'https://icogroup.vn/vnt_upload/news/11_2024/TRUONG_DAI_HOC_PUKYONG.jpg'),
        'default' => 'https://icogroup.vn/vnt_upload/weblink/banner_trang_chu_01.jpg'
    ];
    
    return $images[$page] ?? $images['default'];
}
