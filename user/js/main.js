/**
 * User Panel - Main JavaScript
 */

const API_BASE = '../backend_api';
let currentCustomerPage = 1;
let currentOrderPage = 1;
let searchTimeout = null;

// Get CSRF token from meta tag
function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

// Helper for fetch with CSRF token and credentials
async function apiFetch(url, options = {}) {
    const defaultOptions = {
        credentials: 'same-origin', // Include cookies for session
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': getCsrfToken()
        }
    };

    // Merge headers
    if (options.headers) {
        defaultOptions.headers = { ...defaultOptions.headers, ...options.headers };
    }

    const response = await fetch(url, { ...defaultOptions, ...options });

    // Handle CSRF token errors - suggest page reload
    if (response.status === 403) {
        const data = await response.clone().json();
        if (data.message && data.message.includes('CSRF')) {
            showToast('Phiên làm việc hết hạn. Vui lòng tải lại trang.', 'error');
            setTimeout(() => window.location.reload(), 2000);
            throw new Error('CSRF token expired');
        }
    }

    return response;
}

// Initialize on load
document.addEventListener('DOMContentLoaded', () => {
    initNavigation();
    initViewToggle();
    loadCustomers();
    loadOrders();
    loadOrderStats();
    loadSheetConfig();
});

// ==================== Mobile Sidebar Toggle ====================

function toggleMobileSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.querySelector('.sidebar-overlay');

    if (sidebar) {
        sidebar.classList.toggle('active');
    }
    if (overlay) {
        overlay.classList.toggle('active');
    }
}

// Close sidebar when clicking a menu item on mobile
function closeMobileSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.querySelector('.sidebar-overlay');

    if (window.innerWidth <= 768) {
        if (sidebar) sidebar.classList.remove('active');
        if (overlay) overlay.classList.remove('active');
    }
}

// ==================== Navigation ====================

function initNavigation() {
    document.querySelectorAll('.sidebar-menu a[data-section]').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const section = link.dataset.section;

            // Save active section
            localStorage.setItem('activeSection', section);

            // Update active link
            document.querySelectorAll('.sidebar-menu a').forEach(l => l.classList.remove('active'));
            link.classList.add('active');

            // Show section
            document.querySelectorAll('.section-panel').forEach(s => s.classList.remove('active'));
            document.getElementById(section)?.classList.add('active');

            // Close mobile sidebar after navigation
            closeMobileSidebar();
        });
    });

    // Restore active section
    const savedSection = localStorage.getItem('activeSection');
    if (savedSection) {
        const link = document.querySelector(`.sidebar-menu a[data-section="${savedSection}"]`);
        if (link) {
            // Trigger click to activate
            // We need to use setTimeout to ensure other initializations are done if necessary,
            // but standard event loop is fine.
            // However, we don't want to preventDefault if we trigger it programmatically? 
            // click() works fine.
            link.click();
        }
    }
}

// ==================== View Toggle ====================

function initViewToggle() {
    document.querySelectorAll('.view-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const view = btn.dataset.view;
            const target = btn.dataset.target || 'customers';

            // Update buttons
            btn.closest('.view-toggle').querySelectorAll('.view-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            // Toggle views
            if (target === 'orders') {
                document.getElementById('ordersGrid').style.display = view === 'grid' ? 'block' : 'none';
                document.getElementById('ordersCards').style.display = view === 'card' ? 'block' : 'none';
            } else {
                document.getElementById('customersGrid').style.display = view === 'grid' ? 'block' : 'none';
                document.getElementById('customersCards').style.display = view === 'card' ? 'block' : 'none';
            }
        });
    });
}

// ==================== Customers ====================

async function loadCustomers(page = 1) {
    currentCustomerPage = page;
    const search = document.getElementById('customerSearch')?.value || '';
    const identification = document.getElementById('filterIdentification')?.value || '';
    const finance = document.getElementById('filterFinance')?.value || '';
    const program = document.getElementById('filterProgram')?.value || '';

    const params = new URLSearchParams({
        action: 'list',
        page,
        limit: 20,
        search,
        identification,
        finance_status: finance,
        desired_program: program
    });

    try {
        const response = await fetch(`${API_BASE}/customers_api.php?${params}`, { credentials: 'same-origin' });
        const result = await response.json();

        if (result.success) {
            renderCustomersTable(result.data);
            renderCustomersCards(result.data);
            renderPagination('customersPagination', result.pagination, loadCustomers);
        } else {
            showToast(result.message, 'error');
        }
    } catch (error) {
        console.error('Error loading customers:', error);
        showToast('Không thể tải danh sách khách hàng', 'error');
    }
}

function renderCustomersTable(customers) {
    const tbody = document.getElementById('customersTableBody');
    const isSelectMode = document.getElementById('bulkActions').style.display === 'flex';

    if (!customers.length) {
        tbody.innerHTML = `<tr><td colspan="10" class="loading">Chưa có khách hàng nào</td></tr>`;
        return;
    }

    tbody.innerHTML = customers.map(c => `
        <tr>
            <td class="col-checkbox" style="display: ${isSelectMode ? 'table-cell' : 'none'};">
                <input type="checkbox" class="customer-checkbox" value="${c.id}">
            </td>
            <td>${c.id}</td>
            <td><strong>${escapeHtml(c.name)}</strong></td>
            <td>${c.age || '-'}</td>
            <td>${escapeHtml(c.phone || '-')}</td>
            <td>${getBadge(c.identification, 'identification')}</td>
            <td>${getBadge(c.finance_status, 'finance')}</td>
            <td>${escapeHtml(c.desired_program || '-')}</td>
            <td>${formatSuitableOrders(c.suitable_orders)}</td>
            <td>
                <div class="action-btns">
                    <button class="action-btn edit" onclick="editCustomer(${c.id})" title="Sửa">
                        <span class="material-icons-outlined">edit</span>
                    </button>
                    <button class="action-btn delete" onclick="deleteCustomer(${c.id})" title="Xóa">
                        <span class="material-icons-outlined">delete</span>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
}
async function openTrashModal() {
    const trashModal = document.getElementById('trashModal');
    trashModal.style.display = 'block';

    // Reset trạng thái checkbox chọn tất cả
    const selectAllTrash = document.getElementById('selectAllTrash');
    if (selectAllTrash) {
        selectAllTrash.checked = false;
        selectAllTrash.onchange = function () {
            const checkboxes = document.querySelectorAll('.trash-checkbox');
            checkboxes.forEach(cb => cb.checked = this.checked);
        };
    }

    const tbody = document.getElementById('trashTableBody');
    tbody.innerHTML = '<tr><td colspan="4" class="loading">Đang tải...</td></tr>';

    try {
        const response = await fetch(`${API_BASE}/customers_api.php?action=list_trash`);
        const result = await response.json();

        if (result.success && result.data.length > 0) {
            tbody.innerHTML = result.data.map(c => `
                <tr>
                    <td><input type="checkbox" class="trash-checkbox" value="${c.id}"></td>
                    <td>${c.id}</td>
                    <td><strong>${escapeHtml(c.name)}</strong></td>
                    <td>${c.deleted_at ? formatDate(c.deleted_at) : '-'}</td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align: center; padding: 20px;">Thùng rác trống</td></tr>';
        }
    } catch (error) {
        showToast('Lỗi khi tải thùng rác', 'error');
    }
}
function toggleSelectAllTrash(source) {
    const checkboxes = document.querySelectorAll('.trash-checkbox');
    checkboxes.forEach(cb => {
        cb.checked = source.checked;
    });
}
async function permanentlyDelete() {
    const checkboxes = document.querySelectorAll('.trash-checkbox:checked');
    const ids = Array.from(checkboxes).map(cb => cb.value);

    if (ids.length === 0) {
        showToast('Vui lòng chọn ít nhất một mục để xóa', 'error');
        return;
    }

    if (!confirm(`CẢNH BÁO: Bạn có chắc chắn muốn xóa vĩnh viễn ${ids.length} khách hàng này? Hành động này không thể hoàn tác.`)) {
        return;
    }

    try {
        const response = await apiFetch(`${API_BASE}/customers_api.php?action=permanent_delete`, {
            method: 'POST',
            body: JSON.stringify({ ids: ids })
        });

        const result = await response.json();
        if (result.success) {
            showToast(result.message, 'success');
            openTrashModal(); // Load lại thùng rác
            loadCustomers(currentCustomerPage); // Cập nhật lại bảng chính nếu cần
        } else {
            showToast(result.message, 'error');
        }
    } catch (error) {
        showToast('Lỗi kết nối server', 'error');
    }
}
async function bulkDelete() {
    const selectedIds = Array.from(document.querySelectorAll('.customer-checkbox:checked'))
        .map(cb => cb.value);

    if (selectedIds.length === 0) {
        showToast('Vui lòng chọn ít nhất một khách hàng', 'error');
        return;
    }

    if (!confirm(`Bạn có chắc muốn đưa ${selectedIds.length} khách hàng vào thùng rác?`)) return;

    try {
        // Gửi yêu cầu xóa tạm (is_deleted = 1) lên API
        const response = await apiFetch(`${API_BASE}/customers_api.php?action=bulk_soft_delete`, {
            method: 'POST',
            body: JSON.stringify({ ids: selectedIds })
        });

        const result = await response.json();
        if (result.success) {
            showToast(result.message, 'success');
            exitSelectMode(); // Quay lại chế độ bình thường
            loadCustomers(currentCustomerPage);
        }
    } catch (error) {
        showToast('Lỗi khi xóa hàng loạt', 'error');
    }
}

async function restoreSelected() {
    const selectedIds = Array.from(document.querySelectorAll('.trash-checkbox:checked'))
        .map(cb => cb.value);

    if (selectedIds.length === 0) return showToast('Vui lòng chọn mục cần khôi phục', 'error');

    const response = await apiFetch(`${API_BASE}/customers_api.php?action=restore`, {
        method: 'POST',
        body: JSON.stringify({ ids: selectedIds })
    });

    const result = await response.json();
    if (result.success) {
        showToast(result.message, 'success');
        openTrashModal(); // Tải lại thùng rác
        loadCustomers(currentCustomerPage); // Tải lại bảng chính
    }
}
// Hàm khôi phục cho từng dòng dữ liệu
async function restoreCustomer(id = null) {
    let ids = [];

    if (id) {
        // Trường hợp nhấn nút "Khôi phục" ở từng dòng
        ids = [id];
    } else {
        // Trường hợp nhấn nút "Khôi phục các mục đã chọn"
        const checkboxes = document.querySelectorAll('.trash-checkbox:checked');
        ids = Array.from(checkboxes).map(cb => cb.value);
    }

    if (ids.length === 0) {
        showToast('Vui lòng chọn ít nhất một khách hàng', 'error');
        return;
    }

    if (!confirm(`Bạn có chắc muốn khôi phục ${ids.length} khách hàng này?`)) return;

    try {
        const response = await apiFetch(`${API_BASE}/customers_api.php?action=restore`, {
            method: 'POST',
            body: JSON.stringify({ ids: ids })
        });

        const result = await response.json();
        if (result.success) {
            showToast(result.message, 'success');
            await openTrashModal(); // Tải lại danh sách trong thùng rác
            loadCustomers(currentCustomerPage); // Tải lại danh sách chính
        } else {
            showToast(result.message, 'error');
        }
    } catch (error) {
        showToast('Lỗi khi khôi phục khách hàng', 'error');
    }
}
function renderCustomersCards(customers) {
    const container = document.getElementById('customersCardsContainer');
    if (!customers.length) {
        container.innerHTML = `<p class="loading">Chưa có khách hàng nào</p>`;
        return;
    }

    container.innerHTML = customers.map(c => `
        <div class="customer-card">
            <div class="card-header">
                <div class="card-avatar">${(c.name || '?').charAt(0).toUpperCase()}</div>
                <div class="card-title">
                    <h3>${escapeHtml(c.name)}</h3>
                    <span>${c.age ? c.age + ' tuổi' : ''} ${c.phone ? '• ' + c.phone : ''}</span>
                </div>
            </div>
            <div class="card-body">
                <div class="card-row">
                    <label>Nhận dạng:</label>
                    ${getBadge(c.identification, 'identification')}
                </div>
                <div class="card-row">
                    <label>Tài chính:</label>
                    ${getBadge(c.finance_status, 'finance')}
                </div>
                <div class="card-row">
                    <label>Chương trình:</label>
                    <span>${escapeHtml(c.desired_program || '-')}</span>
                </div>
            </div>
            <div class="card-actions">
                <button class="btn btn-outline" onclick="editCustomer(${c.id})">
                    <span class="material-icons-outlined">edit</span> Sửa
                </button>
                <button class="btn btn-danger" onclick="deleteCustomer(${c.id})">
                    <span class="material-icons-outlined">delete</span> Xóa
                </button>
            </div>
        </div>
    `).join('');
}

function openCustomerModal(customer = null) {
    document.getElementById('customerModalTitle').textContent = customer ? 'Sửa khách hàng' : 'Thêm khách hàng';
    document.getElementById('customerId').value = customer?.id || '';
    document.getElementById('customerName').value = customer?.name || '';
    document.getElementById('customerAge').value = customer?.age || '';
    document.getElementById('customerPhone').value = customer?.phone || '';
    document.getElementById('customerEmail').value = customer?.email || '';
    document.getElementById('customerIdentification').value = customer?.identification || '';
    document.getElementById('customerFinance').value = customer?.finance_status || '';
    document.getElementById('customerProgram').value = customer?.desired_program || '';
    document.getElementById('customerNotes').value = customer?.notes || '';

    document.getElementById('customerModal').style.display = 'block';
}

async function editCustomer(id) {
    try {
        const response = await fetch(`${API_BASE}/customers_api.php?action=single&id=${id}`);
        const result = await response.json();
        if (result.success) {
            openCustomerModal(result.data);
        }
    } catch (error) {
        showToast('Không thể tải thông tin khách hàng', 'error');
    }
}

function validateCustomerData(data) {
    if (!data.name || data.name.trim().length === 0) {
        showToast("Vui lòng nhập họ tên khách hàng", "error");
        return false;
    }

    if (data.phone) {
        const phoneRegex = /^(0|84)(3|5|7|8|9)([0-9]{8})$/;
        if (!phoneRegex.test(data.phone.replace(/\s/g, ""))) {
            showToast("Số điện thoại không hợp lệ", "error");
            return false;
        }
    }

    if (data.email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(data.email)) {
            showToast("Email không đúng định dạng", "error");
            return false;
        }
    }

    if (data.age) {
        const age = parseInt(data.age);
        if (isNaN(age) || age < 0 || age > 90) {
            showToast("Độ tuổi không hợp lệ (từ 0 - 90 tuổi)", "error");
            return false;
        }
    }

    return true;
}

async function saveCustomer() {
    const id = document.getElementById('customerId').value;
    const data = {
        name: document.getElementById('customerName').value,
        age: document.getElementById('customerAge').value || null,
        phone: document.getElementById('customerPhone').value,
        email: document.getElementById('customerEmail').value,
        identification: document.getElementById('customerIdentification').value,
        finance_status: document.getElementById('customerFinance').value,
        desired_program: document.getElementById('customerProgram').value,
        notes: document.getElementById('customerNotes').value
    };

    // Validation
    if (!validateCustomerData(data)) {
        return; // Dừng lại nếu dữ liệu không hợp lệ
    }

    try {
        const method = id ? 'PUT' : 'POST';
        if (id) data.id = id;

        console.log(`[Customer Save] ${method} request for customer:`, data);

        const response = await apiFetch(`${API_BASE}/customers_api.php`, {
            method,
            body: JSON.stringify(data)
        });

        console.log('[Customer Save] Response status:', response.status);

        // Handle different response statuses
        if (!response.ok) {
            const errorText = await response.text();
            console.error('[Customer Save] Error response:', errorText);

            try {
                const errorJson = JSON.parse(errorText);
                showToast(errorJson.message || 'Lỗi khi lưu khách hàng', 'error');
            } catch (e) {
                showToast('Lỗi server: ' + response.status, 'error');
            }
            return;
        }

        const result = await response.json();
        console.log('[Customer Save] Result:', result);

        if (result.success) {
            showToast(result.message, 'success');
            closeModal('customerModal');
            loadCustomers(currentCustomerPage);
        } else {
            showToast(result.message || 'Không thể lưu khách hàng', 'error');
        }
    } catch (error) {
        console.error('[Customer Save] Exception:', error);
        showToast('Lỗi khi lưu khách hàng: ' + error.message, 'error');
    }
}

async function deleteCustomer(id) {
    if (!confirm('Bạn có chắc muốn xóa khách hàng này?')) return;

    try {
        const response = await apiFetch(`${API_BASE}/customers_api.php?id=${id}`, {
            method: 'DELETE'
        });
        const result = await response.json();
        if (result.success) {
            showToast(result.message, 'success');
            loadCustomers(currentCustomerPage);
        } else {
            showToast(result.message, 'error');
        }
    } catch (error) {
        showToast('Lỗi khi xóa khách hàng', 'error');
    }
}

function debounceSearch() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => loadCustomers(), 300);
}

// ==================== Orders ====================

async function loadOrders(page = 1) {
    currentOrderPage = page;
    const search = document.getElementById('orderSearch')?.value || '';
    const status = document.getElementById('filterStatus')?.value || '';
    const program = document.getElementById('filterOrderProgram')?.value || '';

    const params = new URLSearchParams({
        page,
        limit: 20,
        search,
        status,
        program_type: program
    });

    try {
        const response = await fetch(`${API_BASE}/orders_api.php?${params}`, { credentials: 'same-origin' });
        const result = await response.json();

        if (result.success) {
            renderOrdersTable(result.data);
            renderOrdersCards(result.data);
            renderPagination('ordersPagination', result.pagination, loadOrders);
        }
    } catch (error) {
        console.error('Error loading orders:', error);
    }
}

async function loadOrderStats() {
    try {
        const response = await fetch(`${API_BASE}/orders_api.php?action=stats`);
        const result = await response.json();
        if (result.success) {
            document.getElementById('statPending').textContent = result.data.pending || 0;
            document.getElementById('statProcessing').textContent = result.data.processing || 0;
            document.getElementById('statCompleted').textContent = result.data.completed || 0;
            document.getElementById('statTotal').textContent = result.data.total || 0;
        }
    } catch (error) {
        console.error('Error loading stats:', error);
    }
}

function renderOrdersTable(orders) {
    const tbody = document.getElementById('ordersTableBody');
    if (!orders.length) {
        tbody.innerHTML = `<tr><td colspan="7" class="loading">Chưa có đơn hàng nào</td></tr>`;
        return;
    }

    tbody.innerHTML = orders.map(o => `
        <tr>
            <td>
                <div style="display:flex; align-items:center; gap:12px;">
                    ${o.image_url ?
            `<img src="${o.image_url}" alt="Img" style="width:50px; height:50px; object-fit:cover; border-radius:6px; cursor:pointer; border: 1px solid #eee;" onclick="window.open('${o.image_url}', '_blank')">`
            : '<div style="width:50px; height:50px; background:#f3f4f6; border-radius:6px; display:flex; align-items:center; justify-content:center; color:#9ca3af;"><span class="material-icons-outlined" style="font-size:20px">image_not_supported</span></div>'
        }
                    <div>
                        <strong style="display:block; margin-bottom: 2px;">${escapeHtml(o.order_name)}</strong>
                        <small style="color:#6b7280;">#${o.id}</small>
                    </div>
                </div>
            </td>
            <td>${escapeHtml(o.customer_name || '-')}</td>
            <td>${escapeHtml(o.program_type || '-')}</td>
            <td>${escapeHtml(o.country || '-')}</td>
            <td>${getStatusBadge(o.status)}</td>
            <td>${formatDate(o.created_at)}</td>
            <td>
                <div class="action-btns">
                    <button class="action-btn edit" onclick="editOrder(${o.id})" title="Sửa">
                        <span class="material-icons-outlined">edit</span>
                    </button>
                    <button class="action-btn delete" onclick="deleteOrder(${o.id})" title="Xóa">
                        <span class="material-icons-outlined">delete</span>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
}

function renderOrdersCards(orders) {
    const container = document.getElementById('ordersCardsContainer');
    if (!orders.length) {
        container.innerHTML = `<p class="loading">Chưa có đơn hàng nào</p>`;
        return;
    }

    container.innerHTML = orders.map(o => `
        <div class="order-card">
            <div class="card-header">
                <div class="card-avatar" style="background: linear-gradient(135deg, #F59E0B, #FBBF24);">
                    <span class="material-icons-outlined">assignment</span>
                </div>
                <div class="card-title">
                    <h3>${escapeHtml(o.order_name)}</h3>
                    <span>${o.program_type || ''} ${o.country ? '• ' + o.country : ''}</span>
                </div>
            </div>
            <div class="card-body">
                ${o.image_url ? `
                <div class="card-image-box" style="margin-bottom: 12px; height: 160px; overflow: hidden; border-radius: 8px; position: relative; border: 1px solid #eee;">
                    <img src="${o.image_url}" style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.3s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'" onclick="window.open('${o.image_url}', '_blank')">
                </div>
                ` : ''}
                <div class="card-row">
                    <label>Khách hàng:</label>
                    <span>${escapeHtml(o.customer_name || '-')}</span>
                </div>
                <div class="card-row">
                    <label>Trạng thái:</label>
                    ${getStatusBadge(o.status)}
                </div>
                <div class="card-row">
                    <label>Ngày tạo:</label>
                    <span>${formatDate(o.created_at)}</span>
                </div>
            </div>
            <div class="card-actions">
                <button class="btn btn-outline" onclick="editOrder(${o.id})">
                    <span class="material-icons-outlined">edit</span> Sửa
                </button>
                <button class="btn btn-danger" onclick="deleteOrder(${o.id})">
                    <span class="material-icons-outlined">delete</span> Xóa
                </button>
            </div>
        </div>
    `).join('');
}

function openOrderModal(order = null) {
    document.getElementById('orderModalTitle').textContent = order ? 'Sửa đơn hàng' : 'Thêm đơn hàng';
    document.getElementById('orderId').value = order?.id || '';
    document.getElementById('orderName').value = order?.order_name || '';
    document.getElementById('orderDescription').value = order?.description || '';
    document.getElementById('orderProgramType').value = order?.program_type || '';
    document.getElementById('orderCountry').value = order?.country || '';
    document.getElementById('orderAgeRange').value = order?.age_range || '';
    document.getElementById('orderSalaryRange').value = order?.salary_range || '';
    document.getElementById('orderIdentReq').value = order?.identification_requirements || '';
    document.getElementById('orderRequirements').value = order?.requirements || '';
    document.getElementById('orderStatus').value = order?.status || 'pending';

    // Handle image preview
    const previewImg = document.getElementById('orderImagePreview');
    const previewContainer = document.getElementById('orderImagePreviewContainer');
    if (order?.image_url) {
        // Tương tự, cần thêm ../ nếu là đường dẫn nội bộ
        const displayUrl = order.image_url.startsWith('http') ? order.image_url : '../' + order.image_url;
        document.getElementById('orderImagePreview').src = displayUrl;
        document.getElementById('orderImagePreviewContainer').style.display = 'block';
    } else {
        document.getElementById('orderImagePreview').src = '';
        document.getElementById('orderImagePreviewContainer').style.display = 'none';
    }
    document.getElementById('orderImageUrl').value = order?.image_url || '';
    document.getElementById('orderImageFile').value = ''; // Reset file input

    if (order?.image_url) {
        document.getElementById('orderImagePreview').src = order.image_url;
        document.getElementById('orderImagePreviewContainer').style.display = 'block';
    } else {
        document.getElementById('orderImagePreview').src = '';
        document.getElementById('orderImagePreviewContainer').style.display = 'none';
    }

    document.getElementById('orderModal').style.display = 'block';
}

function handleOrderImageSelect(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function (e) {
            document.getElementById('orderImagePreview').src = e.target.result;
            document.getElementById('orderImagePreviewContainer').style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function removeOrderImage() {
    document.getElementById('orderImageFile').value = '';
    document.getElementById('orderImageUrl').value = '';
    document.getElementById('orderImagePreview').src = '';
    document.getElementById('orderImagePreviewContainer').style.display = 'none';
}

async function editOrder(id) {
    try {
        const response = await fetch(`${API_BASE}/orders_api.php?action=single&id=${id}`);
        const result = await response.json();
        if (result.success) {
            openOrderModal(result.data);
        }
    } catch (error) {
        showToast('Không thể tải thông tin đơn hàng', 'error');
    }
}

// Hàm preview ảnh khi dán URL
function previewOrderUrlImage(url) {
    const preview = document.getElementById('orderImagePreview');
    const container = document.getElementById('orderImagePreviewContainer');

    if (url && url.trim() !== "") {
        // Kiểm tra nếu là link web hoặc mã base64 thì dùng trực tiếp
        // Nếu là text path đơn thuần thì mới thêm ../
        const isExternal = url.startsWith('http') || url.startsWith('data:image');
        const finalSrc = isExternal ? url : '../' + url;

        preview.src = finalSrc;
        container.style.display = 'block';

        preview.onerror = function () {
            this.onerror = null;
            this.src = '../public/assets/images/no-image.png'; // Đảm bảo file này tồn tại
        };
    } else {
        if (!document.getElementById('orderImageFile').files.length) {
            container.style.display = 'none';
        }
    }
}

async function saveOrder() {
    const id = document.getElementById('orderId').value;
    const fileInput = document.getElementById('orderImageFile');
    let imageUrl = document.getElementById('orderImageUrl').value.trim();

    // 1. Nếu có chọn file, thực hiện upload lên server trước
    if (fileInput.files.length > 0) {
        try {
            const formData = new FormData();
            formData.append('image', fileInput.files[0]);
            formData.append('csrf_token', getCsrfToken());

            const uploadRes = await fetch(`${API_BASE}/upload_image.php`, {
                method: 'POST',
                body: formData
            });
            const uploadResult = await uploadRes.json();

            if (uploadResult.status || uploadResult.success) {
                imageUrl = uploadResult.url;
            }
        } catch (e) {
            console.error('Lỗi upload:', e);
        }
    }

    const data = {
        order_name: document.getElementById('orderName').value,
        description: document.getElementById('orderDescription').value,
        program_type: document.getElementById('orderProgramType').value,
        country: document.getElementById('orderCountry').value,
        age_range: document.getElementById('orderAgeRange').value,
        salary_range: document.getElementById('orderSalaryRange').value,
        identification_requirements: document.getElementById('orderIdentReq').value,
        requirements: document.getElementById('orderRequirements').value,
        status: document.getElementById('orderStatus').value,
        image_url: imageUrl
    };

    if (!data.order_name) {
        showToast('Vui lòng nhập tên đơn hàng', 'error');
        return;
    }

    try {
        const method = id ? 'PUT' : 'POST';
        if (id) data.id = id;

        const response = await apiFetch(`${API_BASE}/orders_api.php`, {
            method: id ? 'PUT' : 'POST',
            body: JSON.stringify(data)
        });

        const result = await response.json();
        if (result.success) {
            showToast(result.message, 'success');
            closeModal('orderModal');
            loadOrders(currentOrderPage);
            loadOrderStats();
        } else {
            showToast(result.message, 'error');
        }
    } catch (error) {
        showToast('Lỗi khi lưu đơn hàng', 'error');
    }
}

async function deleteOrder(id) {
    if (!confirm('Bạn có chắc muốn xóa đơn hàng này?')) return;

    try {
        const response = await apiFetch(`${API_BASE}/orders_api.php?id=${id}`, {
            method: 'DELETE'
        });
        const result = await response.json();
        if (result.success) {
            showToast(result.message, 'success');
            loadOrders(currentOrderPage);
            loadOrderStats();
        } else {
            showToast(result.message, 'error');
        }
    } catch (error) {
        showToast('Lỗi khi xóa đơn hàng', 'error');
    }
}

function debounceOrderSearch() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => loadOrders(), 300);
}

// Hàm bật chế độ chọn nhiều ở bảng chính
function toggleSelectMode() {
    document.getElementById('btnSelectMode').style.display = 'none';
    document.getElementById('bulkActions').style.display = 'flex';

    // Hiện cột checkbox
    document.querySelectorAll('.col-checkbox').forEach(el => el.style.display = 'table-cell');

    // Logic Chọn tất cả cho bảng chính
    const selectAllMain = document.getElementById('selectAll');
    if (selectAllMain) {
        selectAllMain.onchange = function () {
            const checkboxes = document.querySelectorAll('.customer-checkbox');
            checkboxes.forEach(cb => cb.checked = this.checked);
        };
    }
}

function exitSelectMode() {
    document.getElementById('btnSelectMode').style.display = 'inline-flex';
    document.getElementById('bulkActions').style.display = 'none';

    // 1. Ẩn cột checkbox
    document.querySelectorAll('.col-checkbox').forEach(el => el.style.display = 'none');

    // 2. Bỏ tích checkbox "Chọn tất cả"
    const selectAllMain = document.getElementById('selectAll');
    if (selectAllMain) selectAllMain.checked = false;

    // 3. Bỏ tích tất cả các checkbox dòng khách hàng
    document.querySelectorAll('.customer-checkbox').forEach(cb => {
        cb.checked = false;
        // Nếu bạn có dùng class 'selected' để tô màu dòng thì xóa ở đây
        const row = cb.closest('tr');
        if (row) row.classList.remove('selected');
    });
}
let isAllOrdersSelectedEverywhere = false;

// Bật chế độ chọn nhiều cho đơn hàng
function toggleSelectModeOrders() {
    document.getElementById('btnSelectModeOrders').style.display = 'none';
    document.getElementById('bulkActionsOrders').style.display = 'flex';
    document.querySelectorAll('.col-checkbox-orders').forEach(el => el.style.display = 'table-cell');

    const selectAll = document.getElementById('selectAllOrders');
    if (selectAll) {
        selectAll.onchange = function () {
            document.querySelectorAll('.order-checkbox').forEach(cb => cb.checked = this.checked);
        };
    }
}

function exitSelectModeOrders() {
    document.getElementById('btnSelectModeOrders').style.display = 'inline-flex';
    document.getElementById('bulkActionsOrders').style.display = 'none';

    // 1. Ẩn cột checkbox đơn hàng
    document.querySelectorAll('.col-checkbox-orders').forEach(el => el.style.display = 'none');

    // 2. Bỏ tích checkbox "Chọn tất cả" đơn hàng
    const selectAllOrders = document.getElementById('selectAllOrders');
    if (selectAllOrders) selectAllOrders.checked = false;

    // 3. Bỏ tích tất cả các checkbox dòng đơn hàng
    document.querySelectorAll('.order-checkbox').forEach(cb => {
        cb.checked = false;
        const row = cb.closest('tr');
        if (row) row.classList.remove('selected');
    });
}
function renderOrdersTable(orders) {
    const tbody = document.getElementById('ordersTableBody');
    const isSelectMode = document.getElementById('bulkActionsOrders').style.display === 'flex';

    if (!orders.length) {
        tbody.innerHTML = `<tr><td colspan="8" class="loading">Chưa có đơn hàng nào</td></tr>`;
        return;
    }

    tbody.innerHTML = orders.map(o => {
        // Xử lý đường dẫn ảnh
        let imgSrc = o.image_url;
        let imageHtml = '';
        if (imgSrc && imgSrc.startsWith('/')) {
            imgSrc = window.location.origin + imgSrc;
        }

        // Tạo HTML cho phần hiển thị ảnh/icon

        if (imgSrc && imgSrc.trim() !== "") {
            // 1. Chuẩn hóa path: Nếu trong DB lưu "uploads/images/abc.png" 
            // thì ta cần "../uploads/images/abc.png" để lùi ra khỏi folder "user"
            let cleanPath = imgSrc.startsWith('/') ? imgSrc.substring(1) : imgSrc;
            let finalSrc;
            // Nếu là link web (http) hoặc mã ảnh (data:image), dùng trực tiếp
            if (imgSrc.startsWith('http') || imgSrc.startsWith('data:image')) {
                finalSrc = imgSrc;
            } else {
                // Nếu là đường dẫn file nội bộ (uploads/...), lùi 1 cấp ra khỏi folder 'user'
                let cleanPath = imgSrc.startsWith('/') ? imgSrc.substring(1) : imgSrc;
                finalSrc = '../' + cleanPath;
            }

            imageHtml = `<img src="${finalSrc}" style="width:50px; height:50px; object-fit:cover;" 
                 onerror="this.onerror=null; this.src='../public/assets/images/no-image.png';">`;
        }

        return `
            <tr>
                <td class="col-checkbox-orders" style="display: ${isSelectMode ? 'table-cell' : 'none'};">
                    <input type="checkbox" class="order-checkbox" value="${o.id}">
                </td>
                <td>
                    <div style="display:flex; align-items:center; gap:12px;">
                        ${imageHtml}
                        <div>
                            <strong style="display:block; margin-bottom: 2px;">${escapeHtml(o.order_name)}</strong>
                            <small style="color:#6b7280;">#${o.id}</small>
                        </div>
                    </div>
                </td>
            <td>${escapeHtml(o.customer_name || '-')}</td>
            <td>${escapeHtml(o.program_type || '-')}</td>
            <td>${escapeHtml(o.country || '-')}</td>
            <td>${getStatusBadge(o.status)}</td>
            <td>${formatDate(o.created_at)}</td>
            <td>
                <div class="action-btns">
                    <button class="action-btn edit" onclick="editOrder(${o.id})" title="Sửa">
                        <span class="material-icons-outlined">edit</span>
                    </button>
                    <button class="action-btn delete" onclick="deleteOrder(${o.id})" title="Xóa">
                        <span class="material-icons-outlined">delete</span>
                    </button>
                </div>
            </td>
        </tr>
    `;
    }).join('');
}
// Hàm Thùng rác Đơn hàng
// Mở modal thùng rác đơn hàng và load dữ liệu
async function openTrashModalOrders() {
    const modal = document.getElementById('trashModalOrders'); // Phải khớp với ID bạn vừa thêm ở bước 1
    if (!modal) {
        showToast('Không tìm thấy Modal thùng rác đơn hàng', 'error');
        return;
    }
    modal.style.display = 'block';

    // Reset checkbox chọn tất cả
    const selectAllTrash = document.getElementById('selectAllTrashOrders');
    if (selectAllTrash) {
        selectAllTrash.checked = false;
        selectAllTrash.onchange = function () {
            const checkboxes = document.querySelectorAll('.trash-order-checkbox');
            checkboxes.forEach(cb => cb.checked = this.checked);
        };
    }

    const tbody = document.getElementById('trashTableBodyOrders');
    tbody.innerHTML = '<tr><td colspan="4" class="loading">Đang tải...</td></tr>';

    try {
        const response = await fetch(`${API_BASE}/orders_api.php?action=list_trash`);
        const result = await response.json();

        if (result.success && result.data.length > 0) {
            tbody.innerHTML = result.data.map(o => `
                <tr>
                    <td><input type="checkbox" class="trash-order-checkbox" value="${o.id}"></td>
                    <td>${o.id}</td>
                    <td>${escapeHtml(o.order_name)}</td>
                    <td>${formatDate(o.deleted_at)}</td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:20px;">Thùng rác đơn hàng trống</td></tr>';
        }
    } catch (error) {
        showToast('Lỗi tải dữ liệu thùng rác đơn hàng', 'error');
    }
}

// Khôi phục đơn hàng đã chọn
async function restoreSelectedOrders() {
    const selectedIds = Array.from(document.querySelectorAll('.trash-order-checkbox:checked')).map(cb => cb.value);
    if (selectedIds.length === 0) return showToast('Vui lòng chọn đơn hàng', 'error');

    const response = await apiFetch(`${API_BASE}/orders_api.php?action=restore`, {
        method: 'POST',
        body: JSON.stringify({ ids: selectedIds })
    });

    const result = await response.json();
    if (result.success) {
        showToast(result.message, 'success');
        openTrashModalOrders();
        loadOrders(currentOrderPage);
        loadOrderStats();
    }
}
async function bulkDeleteOrders() {
    const selectedIds = Array.from(document.querySelectorAll('.order-checkbox:checked'))
        .map(cb => cb.value);

    if (selectedIds.length === 0) {
        showToast('Vui lòng chọn ít nhất một đơn hàng', 'error');
        return;
    }

    if (!confirm(`Đưa ${selectedIds.length} đơn hàng vào thùng rác?`)) return;

    try {
        const response = await apiFetch(`${API_BASE}/orders_api.php?action=bulk_soft_delete`, {
            method: 'POST',
            body: JSON.stringify({ ids: selectedIds })
        });

        const result = await response.json();
        if (result.success) {
            showToast(result.message, 'success');
            exitSelectModeOrders();
            loadOrders(currentOrderPage);
            loadOrderStats();
        }
    } catch (error) {
        showToast('Lỗi khi xóa đơn hàng', 'error');
    }
}

// ==================== Google Sheets ====================

async function loadSheetConfig() {
    try {
        const response = await fetch(`${API_BASE}/google_sheets_api.php?action=get_config`, { credentials: 'same-origin' });
        const result = await response.json();
        if (result.success && result.data) {
            if (result.data.customers) {
                document.getElementById('customersSpreadsheetId').value = result.data.customers.spreadsheet_id || '';
                document.getElementById('customersSheetName').value = result.data.customers.sheet_name || 'Khách hàng';
                if (result.data.customers.last_sync_at) {
                    document.getElementById('customersLastSync').textContent = 'Đồng bộ lần cuối: ' + formatDate(result.data.customers.last_sync_at);
                }
            }
            if (result.data.orders) {
                document.getElementById('ordersSpreadsheetId').value = result.data.orders.spreadsheet_id || '';
                document.getElementById('ordersSheetName').value = result.data.orders.sheet_name || 'Đơn hàng';
                if (result.data.orders.last_sync_at) {
                    document.getElementById('ordersLastSync').textContent = 'Đồng bộ lần cuối: ' + formatDate(result.data.orders.last_sync_at);
                }
            }
        }
    } catch (error) {
        console.error('Error loading sheet config:', error);
    }

    // Load sidebar URL configuration
    loadSidebarUrl();
}

// Load and apply sidebar Google Sheets URL from database
async function loadSidebarUrl() {
    try {
        const response = await fetch(`${API_BASE}/google_sheets_api.php?action=get_sidebar_url`, {
            credentials: 'same-origin'
        });
        const result = await response.json();

        if (result.success) {
            const savedUrl = result.url || '';
            const urlInput = document.getElementById('sidebarGoogleSheetUrl');
            const openSheetLink = document.getElementById('openSheetLink');

            // Set input value
            if (urlInput) {
                urlInput.value = savedUrl;
            }

            // Show/hide and configure the "Mở Google Sheet" link
            if (openSheetLink) {
                if (savedUrl && savedUrl.trim()) {
                    // Show the link and set URL
                    openSheetLink.href = savedUrl;
                    openSheetLink.style.display = '';
                } else {
                    // Hide the link
                    openSheetLink.style.display = 'none';
                }
            }
        }
    } catch (error) {
        console.error('Error loading sidebar URL:', error);
    }
}

// Save sidebar URL configuration to database
async function saveSidebarUrl() {
    const url = document.getElementById('sidebarGoogleSheetUrl').value.trim();

    if (url && !url.startsWith('http')) {
        showToast('URL phải bắt đầu bằng http:// hoặc https://', 'error');
        return;
    }

    try {
        const response = await apiFetch(`${API_BASE}/google_sheets_api.php?action=save_sidebar_url`, {
            method: 'POST',
            body: JSON.stringify({ url: url })
        });

        const result = await response.json();

        if (result.success) {
            showToast(result.message, 'success');
            // Update menu link immediately
            loadSidebarUrl();
        } else {
            showToast(result.message || 'Lỗi khi lưu URL', 'error');
        }
    } catch (error) {
        console.error('Error saving sidebar URL:', error);
        showToast('Lỗi khi lưu URL: ' + error.message, 'error');
    }
}

async function saveSheetConfig(type) {
    const spreadsheetId = document.getElementById(`${type}SpreadsheetId`).value;
    const sheetName = document.getElementById(`${type}SheetName`).value;

    if (!spreadsheetId) {
        showToast('Vui lòng nhập Spreadsheet ID', 'error');
        return;
    }

    try {
        const response = await apiFetch(`${API_BASE}/google_sheets_api.php?action=save_config`, {
            method: 'POST',
            body: JSON.stringify({
                sheet_type: type,
                spreadsheet_id: spreadsheetId,
                sheet_name: sheetName
            })
        });

        const result = await response.json();
        showToast(result.message, result.success ? 'success' : 'error');
    } catch (error) {
        showToast('Lỗi khi lưu cấu hình', 'error');
    }
}

async function syncSheet(type) {
    const action = type === 'customers' ? 'sync_customers' : 'sync_orders';

    showToast('Đang đồng bộ...', 'info');

    try {
        const response = await apiFetch(`${API_BASE}/google_sheets_api.php?action=${action}`, {
            method: 'POST'
        });

        const result = await response.json();
        showToast(result.message, result.success ? 'success' : 'error');

        if (result.success) {
            loadSheetConfig();
        }
    } catch (error) {
        showToast('Lỗi khi đồng bộ', 'error');
    }
}

// ==================== Utilities ====================

function closeModal(id) {
    document.getElementById(id).style.display = 'none';
}

// Close modal on outside click
window.addEventListener('click', function (event) {
    // 1. Chỉ thực hiện nếu click trúng vào vùng nền đen của modal
    // (Giả sử class 'modal' là lớp phủ nền ngoài cùng)
    if (event.target.classList.contains('modal')) {

        // 2. Hiện thông báo xác nhận
        const isConfirmed = confirm("Dữ liệu đang nhập sẽ bị mất. Bạn có chắc chắn muốn đóng?");

        if (isConfirmed) {
            // Nếu ấn OK: Đóng modal
            event.target.style.display = 'none';
        } else {
            // Nếu ấn Cancel: Dừng mọi hành động xử lý tiếp theo
            event.preventDefault(); // Ngăn hành động mặc định
            event.stopPropagation(); // Ngăn sự kiện "nổi bọt" lên các phần tử cha khác
            return false;
        }
    }
}, true);

function showToast(message, type = 'info') {
    const toast = document.getElementById('toast');
    toast.textContent = message;
    toast.className = 'toast ' + type + ' show';

    setTimeout(() => {
        toast.classList.remove('show');
    }, 3000);
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function formatDate(dateStr) {
    if (!dateStr) return '-';
    const date = new Date(dateStr);
    return date.toLocaleDateString('vi-VN', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function getBadge(value, type) {
    if (!value) return '<span class="badge">-</span>';

    let badgeClass = 'badge-info';
    if (type === 'identification') {
        if (value.includes('Không')) badgeClass = 'badge-success';
        else if (value.includes('lớn')) badgeClass = 'badge-danger';
        else badgeClass = 'badge-warning';
    } else if (type === 'finance') {
        if (value === 'Tốt') badgeClass = 'badge-success';
        else if (value === 'Trung bình') badgeClass = 'badge-warning';
        else badgeClass = 'badge-danger';
    }

    return `<span class="badge ${badgeClass}">${escapeHtml(value)}</span>`;
}

function getStatusBadge(status) {
    const statusMap = {
        'pending': { label: 'Chờ xử lý', class: 'badge-warning' },
        'processing': { label: 'Đang xử lý', class: 'badge-info' },
        'completed': { label: 'Hoàn thành', class: 'badge-success' },
        'cancelled': { label: 'Đã hủy', class: 'badge-danger' }
    };
    const s = statusMap[status] || { label: status, class: 'badge-info' };
    return `<span class="badge ${s.class}">${s.label}</span>`;
}

function formatSuitableOrders(orders) {
    if (!orders || !orders.length) return '-';
    return orders.slice(0, 2).map(o => escapeHtml(o)).join(', ') + (orders.length > 2 ? '...' : '');
}

function renderPagination(containerId, pagination, loadFn) {
    const container = document.getElementById(containerId);
    if (!pagination || pagination.total_pages <= 1) {
        container.innerHTML = '';
        return;
    }

    let html = '';
    const { page, total_pages } = pagination;

    html += `<button ${page === 1 ? 'disabled' : ''} onclick="${loadFn.name}(${page - 1})">«</button>`;

    for (let i = 1; i <= total_pages; i++) {
        if (i === 1 || i === total_pages || (i >= page - 2 && i <= page + 2)) {
            html += `<button class="${i === page ? 'active' : ''}" onclick="${loadFn.name}(${i})">${i}</button>`;
        } else if (i === page - 3 || i === page + 3) {
            html += `<button disabled>...</button>`;
        }
    }

    html += `<button ${page === total_pages ? 'disabled' : ''} onclick="${loadFn.name}(${page + 1})">»</button>`;

    container.innerHTML = html;
}
