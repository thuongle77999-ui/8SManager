<?php

/**
 * User Panel Dashboard
 * For Sales Consultants (Nhân viên tư vấn kinh doanh)
 */

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/../backend_api/db_config.php';

// Load Google Sheets sidebar URL from database
$googleSheetsSidebarUrl = '';
try {
    $sql = "SELECT setting_value FROM system_settings WHERE setting_key = 'google_sheets_sidebar_url'";
    $result = $conn->query($sql);
    if ($result && $row = $result->fetch_assoc()) {
        $googleSheetsSidebarUrl = $row['setting_value'] ?? '';
    }
} catch (Exception $e) {
    error_log('Error loading Google Sheets sidebar URL: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Panel - ICOGroup</title>
    <meta name="csrf-token" content="<?php echo htmlspecialchars($csrfToken); ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="../logo.ico">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="../admin/css/session_modal.css">
    <style>
        #trashModal table th,
        #trashModal table td {
            text-align: left;
            padding: 12px;
            border-bottom: 1px solid #edf2f7;
        }

        #trashModal .trash-checkbox {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
    </style>
</head>

<body>
    <!-- Mobile Header -->
    <div class="mobile-header">
        <button class="mobile-menu-btn" onclick="toggleMobileSidebar()">
            <span class="material-icons-outlined">menu</span>
        </button>
        <h2>User Panel</h2>
        <div style="width: 40px;"></div>
    </div>

    <!-- Sidebar Overlay (for mobile) -->
    <div class="sidebar-overlay" onclick="toggleMobileSidebar()"></div>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="../frontend/index.php" title="Về trang chủ">
                <img src="../logo.ico" alt="Logo">
            </a>
            <h2>User Panel</h2>
            <p>Quản lý khách hàng</p>
        </div>
        <nav class="sidebar-menu">
            <a href="#" class="active" data-section="customers">
                <span class="material-icons-outlined">people</span>
                <span>Khách hàng</span>
            </a>
            <a href="#" data-section="orders">
                <span class="material-icons-outlined">assignment</span>
                <span>Đơn hàng</span>
            </a>
            <?php if ($isAdmin): ?>
                <a href="#" data-section="sync">
                    <span class="material-icons-outlined">cloud_sync</span>
                    <span>Google Sheets</span>
                </a>
            <?php endif; ?>
            <a href="<?php echo htmlspecialchars($googleSheetsSidebarUrl ?: '#'); ?>" id="openSheetLink"
                style="display: <?php echo !empty($googleSheetsSidebarUrl) ? '' : 'none'; ?>;" target="_blank">
                <span class="material-icons-outlined">open_in_new</span>
                <span>Mở Google Sheet</span>
            </a>
            <div class="sidebar-divider"></div>
            <a href="../admin/dashboard.php">
                <span class="material-icons-outlined">admin_panel_settings</span>
                <span>Admin Panel</span>
            </a>
            <a href="../frontend/index.php">
                <span class="material-icons-outlined">home</span>
                <span>Về trang chủ</span>
            </a>
            <a href="../admin/logout.php">
                <span class="material-icons-outlined">logout</span>
                <span>Đăng xuất</span>
            </a>
        </nav>
        <div class="user-info">
            <div class="user-avatar"><?php echo strtoupper(substr($username, 0, 1)); ?></div>
            <div class="user-details">
                <p><?php echo htmlspecialchars($username); ?></p>
                <span><?php echo ucfirst($userRole); ?></span>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Customers Section -->
        <section id="customers" class="section-panel active">
            <div class="header">
                <h1>👥 Quản lý Khách hàng</h1>
                <div class="header-actions">
                    <div class="view-toggle">
                        <button class="view-btn active" data-view="grid" title="Dạng lưới">
                            <span class="material-icons-outlined">grid_view</span>
                        </button>
                        <button class="view-btn" data-view="card" title="Dạng thẻ">
                            <span class="material-icons-outlined">view_module</span>
                        </button>
                    </div>
                    <button class="btn btn-primary" onclick="openCustomerModal()">
                        <span class="material-icons-outlined">add</span>
                        Thêm khách hàng
                    </button>
                    <button id="btnSelectMode" class="btn btn-outline" onclick="toggleSelectMode()">
                        <span class="material-icons-outlined">edit_note</span> Sửa
                    </button>

                    <div id="bulkActions" style="display: none;">
                        <button class="btn btn-danger" onclick="bulkDelete()">
                            <span class="material-icons-outlined">delete</span> Xóa đã chọn
                        </button>
                        <button class="btn btn-outline" onclick="exitSelectMode()">Hủy</button>
                    </div>

                    <button class="btn btn-secondary" onclick="openTrashModal()">
                        <span class="material-icons-outlined">delete_outline</span>
                    </button>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters-bar">
                <div class="search-box">
                    <span class="material-icons-outlined">search</span>
                    <input type="text" id="customerSearch" placeholder="Tìm kiếm khách hàng..."
                        onkeyup="debounceSearch()">
                </div>
                <select id="filterIdentification" class="filter-select" onchange="loadCustomers()">
                    <option value="">Tất cả nhận dạng</option>
                    <option value="Không xăm">Không xăm</option>
                    <option value="Xăm nhỏ">Xăm nhỏ</option>
                    <option value="Xăm lớn">Xăm lớn</option>
                    <option value="Sẹo">Sẹo</option>
                </select>
                <select id="filterFinance" class="filter-select" onchange="loadCustomers()">
                    <option value="">Tất cả tài chính</option>
                    <option value="Tốt">Tốt</option>
                    <option value="Trung bình">Trung bình</option>
                    <option value="Cần hỗ trợ">Cần hỗ trợ</option>
                </select>
                <select id="filterProgram" class="filter-select" onchange="loadCustomers()">
                    <option value="">Tất cả chương trình</option>
                    <option value="Du học Nhật">Du học Nhật</option>
                    <option value="Du học Hàn">Du học Hàn</option>
                    <option value="Du học Đức">Du học Đức</option>
                    <option value="XKLĐ Nhật">XKLĐ Nhật</option>
                    <option value="XKLĐ Hàn">XKLĐ Hàn</option>
                    <option value="XKLĐ Đài Loan">XKLĐ Đài Loan</option>
                </select>
            </div>

            <!-- Grid View -->
            <div id="customersGrid" class="data-view grid-view">
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th class="col-checkbox" style="display: none;"><input type="checkbox" id="selectAll">
                                </th>
                                <th>ID</th>
                                <th>Tên</th>
                                <th>Tuổi</th>
                                <th>SĐT</th>
                                <th>Nhận dạng</th>
                                <th>Tài chính</th>
                                <th>Chương trình</th>
                                <th>Đơn phù hợp</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody id="customersTableBody">
                            <tr>
                                <td colspan="9" class="loading">
                                    <div class="spinner"></div>Đang tải...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Card View -->
            <div id="customersCards" class="data-view card-view" style="display: none;">
                <div class="cards-grid" id="customersCardsContainer">
                    <!-- Cards will be loaded here -->
                </div>
            </div>

            <div class="pagination" id="customersPagination"></div>
        </section>

        <!-- Orders Section -->
        <section id="orders" class="section-panel">
            <div class="header">
                <h1>📋 Quản lý Đơn hàng</h1>
                <div class="header-actions">
                    <div class="view-toggle">
                        <button class="view-btn active" data-view="grid" data-target="orders" title="Dạng lưới">
                            <span class="material-icons-outlined">grid_view</span>
                        </button>
                        <button class="view-btn" data-view="card" data-target="orders" title="Dạng thẻ">
                            <span class="material-icons-outlined">view_module</span>
                        </button>
                    </div>
                    <?php if ($isAdmin || $isManager): ?>
                        <button class="btn btn-primary" onclick="openOrderModal()">
                            <span class="material-icons-outlined">add</span>
                            Thêm đơn hàng
                        </button>
                    <?php endif; ?>
                    <button id="btnSelectModeOrders" class="btn btn-outline" onclick="toggleSelectModeOrders()">
                        <span class="material-icons-outlined">edit_note</span> Sửa
                    </button>
                    <div id="bulkActionsOrders" style="display: none;">
                        <button class="btn btn-danger" onclick="bulkDeleteOrders()">
                            <span class="material-icons-outlined">delete</span> Xóa đã chọn
                        </button>
                        <button class="btn btn-outline" onclick="exitSelectModeOrders()">Hủy</button>
                    </div>
                    <button class="btn btn-secondary" onclick="openTrashModalOrders()">
                        <span class="material-icons-outlined">delete_outline</span>
                    </button>
                </div>
            </div>

            <!-- Order Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue">
                        <span class="material-icons-outlined">pending_actions</span>
                    </div>
                    <div class="stat-info">
                        <h3 id="statPending">0</h3>
                        <p>Chờ xử lý</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange">
                        <span class="material-icons-outlined">sync</span>
                    </div>
                    <div class="stat-info">
                        <h3 id="statProcessing">0</h3>
                        <p>Đang xử lý</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green">
                        <span class="material-icons-outlined">check_circle</span>
                    </div>
                    <div class="stat-info">
                        <h3 id="statCompleted">0</h3>
                        <p>Hoàn thành</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon purple">
                        <span class="material-icons-outlined">list_alt</span>
                    </div>
                    <div class="stat-info">
                        <h3 id="statTotal">0</h3>
                        <p>Tổng đơn</p>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filters-bar">
                <div class="search-box">
                    <span class="material-icons-outlined">search</span>
                    <input type="text" id="orderSearch" placeholder="Tìm kiếm đơn hàng..."
                        onkeyup="debounceOrderSearch()">
                </div>
                <select id="filterStatus" class="filter-select" onchange="loadOrders()">
                    <option value="">Tất cả trạng thái</option>
                    <option value="pending">Chờ xử lý</option>
                    <option value="processing">Đang xử lý</option>
                    <option value="completed">Hoàn thành</option>
                    <option value="cancelled">Đã hủy</option>
                </select>
                <select id="filterOrderProgram" class="filter-select" onchange="loadOrders()">
                    <option value="">Tất cả chương trình</option>
                    <option value="Du học">Du học</option>
                    <option value="XKLĐ">Xuất khẩu lao động</option>
                </select>
            </div>

            <!-- Grid View -->
            <div id="ordersGrid" class="data-view grid-view">
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th class="col-checkbox-orders" style="display: none;"><input type="checkbox"
                                        id="selectAllOrders"></th>
                                <th>Tên đơn hàng</th>
                                <th>Khách hàng</th>
                                <th>Chương trình</th>
                                <th>Quốc gia</th>
                                <th>Trạng thái</th>
                                <th>Ngày tạo</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody id="ordersTableBody">
                            <tr>
                                <td colspan="7" class="loading">
                                    <div class="spinner"></div>Đang tải...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Card View -->
            <div id="ordersCards" class="data-view card-view" style="display: none;">
                <div class="cards-grid" id="ordersCardsContainer">
                    <!-- Cards will be loaded here -->
                </div>
            </div>

            <div class="pagination" id="ordersPagination"></div>
        </section>

        <!-- Google Sheets Sync Section -->
        <section id="sync" class="section-panel">
            <div class="header">
                <h1>☁️ Google Sheets Sync</h1>
            </div>

            <div class="sync-grid">
                <!-- Sidebar Link Configuration -->
                <div class="sync-card" style="grid-column: 1 / -1;">
                    <div class="sync-header">
                        <span class="material-icons-outlined">link</span>
                        <h3>Cấu hình Link Sidebar</h3>
                    </div>
                    <div class="sync-body">
                        <p style="color: #6b7280; margin-bottom: 16px;">
                            Đường dẫn Google Sheet sẽ được sử dụng cho menu item "Google Sheets" ở sidebar bên trái. Để
                            trống nếu muốn giữ chức năng sync mặc định.
                        </p>
                        <div class="form-group">
                            <label>URL Google Sheet</label>
                            <input type="url" id="sidebarGoogleSheetUrl"
                                placeholder="https://docs.google.com/spreadsheets/d/.../edit">
                            <small style="color: #9ca3af; display: block; margin-top: 8px;">
                                💡 Sao chép toàn bộ URL từ thanh địa chỉ trình duyệt khi mở Google Sheet
                            </small>
                        </div>
                    </div>
                    <div class="sync-actions">
                        <button class="btn btn-primary" onclick="saveSidebarUrl()">
                            <span class="material-icons-outlined">save</span> Lưu URL
                        </button>
                    </div>
                </div>
                <!-- Customers Sheet -->
                <div class="sync-card">
                    <div class="sync-header">
                        <span class="material-icons-outlined">people</span>
                        <h3>Sheet Khách hàng</h3>
                    </div>
                    <div class="sync-body">
                        <div class="form-group">
                            <label>Spreadsheet ID</label>
                            <input type="text" id="customersSpreadsheetId" placeholder="ID của Google Spreadsheet">
                        </div>
                        <div class="form-group">
                            <label>Tên Sheet</label>
                            <input type="text" id="customersSheetName" value="Khách hàng" placeholder="Tên sheet">
                        </div>
                        <div class="sync-status" id="customersLastSync">
                            Chưa đồng bộ
                        </div>
                    </div>
                    <div class="sync-actions">
                        <button class="btn btn-outline" onclick="saveSheetConfig('customers')">
                            <span class="material-icons-outlined">save</span> Lưu
                        </button>
                        <button class="btn btn-primary" onclick="syncSheet('customers')">
                            <span class="material-icons-outlined">sync</span> Đồng bộ
                        </button>
                    </div>
                </div>

                <!-- Orders Sheet -->
                <div class="sync-card">
                    <div class="sync-header">
                        <span class="material-icons-outlined">assignment</span>
                        <h3>Sheet Đơn hàng</h3>
                    </div>
                    <div class="sync-body">
                        <div class="form-group">
                            <label>Spreadsheet ID</label>
                            <input type="text" id="ordersSpreadsheetId" placeholder="ID của Google Spreadsheet">
                        </div>
                        <div class="form-group">
                            <label>Tên Sheet</label>
                            <input type="text" id="ordersSheetName" value="Đơn hàng" placeholder="Tên sheet">
                        </div>
                        <div class="sync-status" id="ordersLastSync">
                            Chưa đồng bộ
                        </div>
                    </div>
                    <div class="sync-actions">
                        <button class="btn btn-outline" onclick="saveSheetConfig('orders')">
                            <span class="material-icons-outlined">save</span> Lưu
                        </button>
                        <button class="btn btn-primary" onclick="syncSheet('orders')">
                            <span class="material-icons-outlined">sync</span> Đồng bộ
                        </button>
                    </div>
                </div>

                <!-- Setup Guide -->
                <div class="sync-card setup-guide">
                    <div class="sync-header">
                        <span class="material-icons-outlined">help_outline</span>
                        <h3>Hướng dẫn cài đặt</h3>
                    </div>
                    <div class="sync-body">
                        <ol>
                            <li>Truy cập <a href="https://console.cloud.google.com/" target="_blank">Google Cloud
                                    Console</a></li>
                            <li>Tạo Project mới hoặc chọn Project có sẵn</li>
                            <li>Enable <strong>Google Sheets API</strong></li>
                            <li>Tạo <strong>Service Account</strong> và download JSON key</li>
                            <li>Chia sẻ Google Sheet với email của Service Account</li>
                            <li>Upload JSON key trong Admin Settings</li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Customer Modal -->
    <div id="customerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="customerModalTitle">Thêm khách hàng</h2>
                <button class="modal-close" onclick="closeModal('customerModal')">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="customerId">
                <div class="form-row">
                    <div class="form-group">
                        <label>Họ tên <span class="required">*</span></label>
                        <input type="text" id="customerName" required>
                    </div>
                    <div class="form-group">
                        <label>Tuổi</label>
                        <input type="number" id="customerAge" min="1" max="100">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Số điện thoại</label>
                        <input type="tel" id="customerPhone">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" id="customerEmail">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Nhận dạng</label>
                        <select id="customerIdentification">
                            <option value="">-- Chọn --</option>
                            <option value="Không xăm">Không xăm</option>
                            <option value="Xăm nhỏ">Xăm nhỏ</option>
                            <option value="Xăm lớn">Xăm lớn</option>
                            <option value="Sẹo">Sẹo</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tình trạng tài chính</label>
                        <select id="customerFinance">
                            <option value="">-- Chọn --</option>
                            <option value="Tốt">Tốt</option>
                            <option value="Trung bình">Trung bình</option>
                            <option value="Cần hỗ trợ">Cần hỗ trợ</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Chương trình mong muốn</label>
                    <select id="customerProgram">
                        <option value="">-- Chọn --</option>
                        <option value="Du học Nhật">Du học Nhật</option>
                        <option value="Du học Hàn">Du học Hàn</option>
                        <option value="Du học Đức">Du học Đức</option>
                        <option value="XKLĐ Nhật">XKLĐ Nhật</option>
                        <option value="XKLĐ Hàn">XKLĐ Hàn</option>
                        <option value="XKLĐ Đài Loan">XKLĐ Đài Loan</option>
                        <option value="XKLĐ Châu Âu">XKLĐ Châu Âu</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Ghi chú</label>
                    <textarea id="customerNotes" rows="3" placeholder="Thông tin thêm về khách hàng..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal('customerModal')">Hủy</button>
                <button class="btn btn-primary" onclick="saveCustomer()">
                    <span class="material-icons-outlined">save</span> Lưu
                </button>
            </div>
        </div>
    </div>

    <!-- Order Modal -->
    <div id="orderModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="orderModalTitle">Thêm đơn hàng</h2>
                <button class="modal-close" onclick="closeModal('orderModal')">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="orderId">
                <div class="form-group">
                    <label>Tên đơn hàng <span class="required">*</span></label>
                    <input type="text" id="orderName" required>
                </div>
                <div class="form-group">
                    <label>Mô tả</label>
                    <textarea id="orderDescription" rows="2"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Chương trình</label>
                        <select id="orderProgramType">
                            <option value="">-- Chọn --</option>
                            <option value="Du học">Du học</option>
                            <option value="XKLĐ">Xuất khẩu lao động</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Quốc gia</label>
                        <select id="orderCountry">
                            <option value="">-- Chọn --</option>
                            <option value="Nhật Bản">Nhật Bản</option>
                            <option value="Hàn Quốc">Hàn Quốc</option>
                            <option value="Đài Loan">Đài Loan</option>
                            <option value="Đức">Đức</option>
                            <option value="Châu Âu">Châu Âu</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Độ tuổi yêu cầu</label>
                        <input type="text" id="orderAgeRange" placeholder="VD: 18-30">
                    </div>
                    <div class="form-group">
                        <label>Mức lương</label>
                        <input type="text" id="orderSalaryRange" placeholder="VD: 30-50 triệu">
                    </div>
                </div>
                <div class="form-group">
                    <label>Yêu cầu nhận dạng</label>
                    <input type="text" id="orderIdentReq" placeholder="VD: Không xăm, không sẹo">
                </div>
                <div class="form-group">
                    <label>Yêu cầu khác</label>
                    <textarea id="orderRequirements" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label>Ảnh mô tả</label>
                    <input type="text" id="orderImageUrl" placeholder="Dán link ảnh tại đây..."
                        oninput="previewOrderUrlImage(this.value)">

                    <div style="margin: 10px 0;">Hoặc tải tệp lên:</div>
                    <input type="file" id="orderImageFile" accept="image/*" onchange="handleOrderImageSelect(this)">

                    <div id="orderImagePreviewContainer" style="margin-top: 10px; display: none;">
                        <img id="orderImagePreview" src=""
                            style="max-width: 100%; max-height: 200px; border-radius: 4px; border: 1px solid #ddd;">
                        <button type="button" class="btn btn-outline" onclick="removeOrderImage()"
                            style="margin-top: 5px; font-size: 12px; padding: 2px 8px;">Xóa ảnh</button>
                    </div>
                </div>
                <div class="form-group">
                    <label>Trạng thái</label>
                    <select id="orderStatus">
                        <option value="pending">Chờ xử lý</option>
                        <option value="processing">Đang xử lý</option>
                        <option value="completed">Hoàn thành</option>
                        <option value="cancelled">Đã hủy</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal('orderModal')">Hủy</button>
                <button class="btn btn-primary" onclick="saveOrder()">
                    <span class="material-icons-outlined">save</span> Lưu
                </button>
            </div>
        </div>
    </div>
    <div id="trashModal" class="modal">
        <div class="modal-content" style="width: 80%; max-width: 1000px;">
            <div class="modal-header">
                <h2>🗑️ Thùng rác (Khách hàng đã xóa)</h2>
                <button class="modal-close" onclick="closeModal('trashModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 40px;">
                                    <input type="checkbox" id="selectAllTrash">
                                </th>
                                <th style="width: 60px;">ID</th>
                                <th>Tên khách hàng</th>
                                <th>Ngày xóa</th>
                            </tr>
                        </thead>
                        <tbody id="trashTableBody">
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary" onclick="restoreCustomer()">Khôi phục mục đã chọn</button>
                <button class="btn btn-danger" onclick="permanentlyDelete()">Xóa vĩnh viễn</button>
            </div>
        </div>
    </div>
    <div id="trashModalOrders" class="modal">
        <div class="modal-content" style="width: 80%; max-width: 1000px;">
            <div class="modal-header">
                <h2>🗑️ Thùng rác (Đơn hàng đã xóa)</h2>
                <button class="modal-close" onclick="closeModal('trashModalOrders')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 40px;"><input type="checkbox" id="selectAllTrashOrders"></th>
                                <th style="width: 60px;">ID</th>
                                <th>Tên đơn hàng</th>
                                <th>Ngày xóa</th>
                            </tr>
                        </thead>
                        <tbody id="trashTableBodyOrders">
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary" onclick="restoreSelectedOrders()">Khôi phục mục đã chọn</button>
                <button class="btn btn-danger" onclick="permanentlyDeleteOrders()">Xóa vĩnh viễn</button>
            </div>
        </div>
    </div>
    <!-- Toast Notification -->
    <div id="toast" class="toast"></div>

    <script src="js/main.js?v=<?php echo time(); ?>"></script>
    <script src="../admin/js/session_monitor.js"></script>
</body>

</html>