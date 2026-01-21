# 📦 Hướng Dẫn Deploy Web8s Lên Server

## 🔴 QUAN TRỌNG: Các file cần upload lên Server

### 1. Backend API (Cập nhật sau mỗi lần sửa)
```
backend_api/
├── orders_api.php        ← ĐÃ SỬA lỗi image_url
├── content_blocks_api.php
├── news_api.php
├── upload_image.php      ← ĐÃ SỬA đường dẫn upload
├── customers_api.php
└── [tất cả file .php khác]
```

### 2. Frontend (Cập nhật sau mỗi lần sửa)
```
frontend/
├── includes/
│   └── content_helper.php ← ĐÃ SỬA lỗi font rendering
├── style.css              ← ĐÃ SỬA whitespace
├── nhat.php
├── duc.php
├── huong-nghiep.php
└── [tất cả file .php, .css, .js]
```

### 3. Admin Panel
```
admin/
├── dashboard.php
├── js/
├── css/
└── includes/
```

---

## 🚀 Quy Trình Deploy Đầy Đủ

### Bước 1: Export Database Local (Nếu cần)
```bash
# Sử dụng phpMyAdmin hoặc command line
mysqldump -u root -p ico_cms > backup_local.sql
```

### Bước 2: Upload Files Lên Server

**Phương pháp 1: FTP/SFTP**
1. Kết nối FTP đến server
2. Upload toàn bộ thư mục `web8s` (hoặc chỉ các file đã thay đổi)
3. KHÔNG upload thư mục `.git`

**Phương pháp 2: ZIP & Upload**
1. Nén thư mục `web8s` (không bao gồm `.git`)
2. Upload lên server
3. Giải nén trên server

### Bước 3: Cấu Hình Database Trên Server

Mở file `backend_api/db_config.php` trên server và sửa:
```php
$servername = "localhost";        // Hoặc IP database server
$username = "YOUR_DB_USERNAME";   // Username database
$password = "YOUR_DB_PASSWORD";   // Password database  
$dbname = "YOUR_DB_NAME";         // Tên database
```

### Bước 4: Tạo Database Schema (Lần Đầu)

Truy cập: `https://yourdomain.com/install.php`

Hoặc chạy SQL từ file:
```
database/schema.sql
database/seed_data.sql
```

### Bước 5: Cấp Quyền Thư Mục Upload
```bash
chmod 755 backend_api/uploads/images/
chmod 755 storage/uploads/images/
```

---

## ⚠️ Checklist Trước Khi Deploy

- [ ] Đã backup database server (nếu có data quan trọng)
- [ ] Đã cập nhật `db_config.php` với thông tin server
- [ ] Đã upload thư mục `backend_api/uploads/images/`
- [ ] Đã cấp quyền ghi cho thư mục upload
- [ ] Đã test trên localhost trước

---

## 📝 Các File ĐÃ SỬA Hôm Nay (12/01/2026)

| File | Vấn đề | Trạng thái |
|------|--------|------------|
| `backend_api/orders_api.php` | Lỗi column image_url | ✅ Đã sửa |
| `backend_api/upload_image.php` | Đường dẫn upload ảnh | ✅ Đã sửa |
| `frontend/includes/content_helper.php` | Lỗi font rendering | ✅ Đã sửa |
| `frontend/style.css` | Whitespace sections | ✅ Đã sửa |

**→ HÃY UPLOAD CÁC FILE NÀY LÊN SERVER!**

---

## 🔧 Khắc Phục Lỗi Thường Gặp

### Lỗi: "Unknown column 'xxx' in 'field list'"
**Nguyên nhân:** Database trên server thiếu cột
**Giải pháp:** Chạy lại `install.php` hoặc thêm cột thủ công

### Lỗi: Ảnh không hiển thị
**Nguyên nhân:** Thư mục upload không tồn tại hoặc không có quyền ghi
**Giải pháp:** 
```bash
mkdir -p backend_api/uploads/images
chmod 755 backend_api/uploads/images
```

### Lỗi: Font content block bị sai
**Nguyên nhân:** File `content_helper.php` chưa được cập nhật
**Giải pháp:** Upload lại file `frontend/includes/content_helper.php`

---

## 📞 Liên Hệ Hỗ Trợ

Nếu gặp vấn đề, hãy kiểm tra:
1. Error logs của PHP trên server
2. Console của trình duyệt (F12)
3. Network tab để xem API responses
