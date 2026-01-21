<?php
/**
 * merge_images.php
 * Script gộp ảnh từ các folder backup (web8s_*) vào thư mục chính
 * 
 * Vị trí: web8s/scripts/utils/merge_images.php
 * Chạy: http://localhost/web8s/scripts/utils/merge_images.php
 * 
 * Script nằm trong web8s nhưng quét được folder backup ở htdocs
 */

header('Content-Type: text/plain; charset=utf-8');

// ============ CẤU HÌNH ĐƯỜNG DẪN ============
$script_dir = __DIR__;                          // web8s/scripts/utils
$web8s_root = dirname(dirname($script_dir));    // web8s
$htdocs_dir = dirname($web8s_root);             // htdocs (bên ngoài web8s)
$target_dir = $web8s_root . '/backend_api/uploads/images';

// Các đường dẫn có thể chứa ảnh trong backup
$possible_image_paths = [
    '/backend_api/uploads/images',
    '/storage/uploads/images',
    '/uploads/images',
    '/backend_api/uploads',
];

echo "=== SCRIPT GỘP ẢNH TỪ BACKUP ===\n";
echo "Script location: $script_dir\n";
echo "Web8s root: $web8s_root\n";
echo "Htdocs (quét backup): $htdocs_dir\n";
echo "Thư mục đích: $target_dir\n\n";

// Tạo thư mục đích nếu chưa có
if (!file_exists($target_dir)) {
    mkdir($target_dir, 0755, true);
    echo "Đã tạo thư mục đích.\n";
}

// ============ TÌM CÁC FOLDER BACKUP ============
$all_items = glob($htdocs_dir . '/web8s*');
$backup_dirs = [];

foreach ($all_items as $item) {
    if (is_dir($item)) {
        $basename = basename($item);
        // Chỉ lấy folder web8s_* (bỏ qua web8s chính)
        if ($basename !== 'web8s' && strpos($basename, 'web8s') === 0) {
            $backup_dirs[] = $item;
        }
    }
}

if (empty($backup_dirs)) {
    echo "Không tìm thấy thư mục backup nào (web8s_*) trong: $htdocs_dir\n";
    echo "Các folder cần có dạng: web8s_backup, web8s_old, web8s_20250120, ...\n";
    exit;
}

echo "Tìm thấy " . count($backup_dirs) . " folder backup:\n";
foreach ($backup_dirs as $dir) {
    echo "  - " . basename($dir) . "\n";
}
echo "\n";

// ============ BẮT ĐẦU GỘP ẢNH ============
$total_copied = 0;
$total_skipped = 0;

foreach ($backup_dirs as $dir) {
    $folder_name = basename($dir);
    echo ">> Đang quét folder: $folder_name\n";

    foreach ($possible_image_paths as $sub_path) {
        $source_path = $dir . $sub_path;

        if (is_dir($source_path)) {
            echo "   Tìm thấy thư mục ảnh: $sub_path\n";

            $files = scandir($source_path);
            foreach ($files as $file) {
                if ($file == '.' || $file == '..')
                    continue;

                $src_file = $source_path . '/' . $file;
                $dest_file = $target_dir . '/' . $file;

                // Chỉ copy file ảnh
                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico']))
                    continue;

                if (!file_exists($dest_file)) {
                    if (is_file($src_file) && copy($src_file, $dest_file)) {
                        echo "   [OK] Copy: $file\n";
                        $total_copied++;
                    } else {
                        echo "   [ERR] Lỗi copy: $file\n";
                    }
                } else {
                    $total_skipped++;
                }
            }
        }
    }
    echo "\n";
}

echo "=== HOÀN TẤT ===\n";
echo "Tổng số ảnh đã chép: $total_copied\n";
echo "Tổng số ảnh bỏ qua (đã có): $total_skipped\n";
?>