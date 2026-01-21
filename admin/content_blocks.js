/**
 * Content Blocks Admin - JavaScript
 * Rich Text Editor và Content Blocks Management (Final Fix)
 */

// ==================== GLOBAL VARIABLES ====================
let allBlocks = [];
let currentPageKey = "";
let customFonts = [];
let editingBlockId = null;
let isBlocksBulkEditMode = false;
let isBlocksTrashMode = false; // Đã thêm biến này

// Page definitions
const PAGE_OPTIONS = [
  { key: "duc", name: "Du học Đức", icon: "🇩🇪" },
  { key: "nhat", name: "Du học Nhật Bản", icon: "🇯🇵" },
  { key: "han", name: "Du học Hàn Quốc", icon: "🇰🇷" },
  { key: "xkldjp", name: "XKLĐ Nhật Bản", icon: "🇯🇵" },
  { key: "xkldhan", name: "XKLĐ Hàn Quốc", icon: "🇰🇷" },
  { key: "xklddailoan", name: "XKLĐ Đài Loan", icon: "🇹🇼" },
  { key: "xkldchauau", name: "XKLĐ Châu Âu", icon: "🇪🇺" },
  { key: "huongnghiep", name: "Hướng nghiệp", icon: "🎯" },
  { key: "about", name: "Về ICOGroup", icon: "🏢" },
  { key: "contact", name: "Liên hệ", icon: "📞" },
  { key: "hoatdong", name: "Hoạt động", icon: "📸" },
  { key: "index", name: "Trang chủ", icon: "🏠" },
];

// ==================== INITIALIZATION ====================
document.addEventListener("DOMContentLoaded", function () {
  // Load fonts on page load
  loadFonts();
});

// ==================== RICH TEXT EDITOR FUNCTIONS ====================
let lastFocusedEditor = null;

document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll(".rich-editor").forEach((editor) => {
    editor.addEventListener("focus", () => {
      lastFocusedEditor = editor;
    });
  });
});

function formatBlockText(command, value = null) {
  let editor = document.activeElement;
  if (!editor || !editor.classList.contains("rich-editor")) {
    editor = lastFocusedEditor;
  }
  if (!editor) editor = document.querySelector(".rich-editor");

  if (editor) {
    editor.focus();
    try {
      document.execCommand(command, false, value);
    } catch (e) {
      console.error(e);
    }
    updateToolbarButtonStates();
    editor.focus();
  }
}

function updateToolbarButtonStates() {
  const commands = {
    bold: "format_bold",
    italic: "format_italic",
    underline: "format_underlined",
    strikeThrough: "format_strikethrough",
  };
  Object.entries(commands).forEach(([command, iconName]) => {
    const buttons = document.querySelectorAll(
      `button[onclick*="formatBlockText('${command}')"]`
    );
    const isActive = document.queryCommandState(command);
    buttons.forEach((button) => {
      isActive
        ? button.classList.add("active")
        : button.classList.remove("active");
    });
  });
}

function applyBlockTextColor(color) {
  document.execCommand("foreColor", false, color);
}
function applyBlockFont(fontFamily) {
  if (fontFamily) document.execCommand("fontName", false, fontFamily);
}
function applyBlockFontSize(size) {
  if (size) document.execCommand("fontSize", false, size);
}

function insertLink() {
  const url = prompt("Nhập URL:", "https://");
  if (url) document.execCommand("createLink", false, url);
}

function insertBlockLink() {
  const url = prompt("Nhập URL:", "https://");
  if (url) document.execCommand("createLink", false, url);
}

// ==================== FONTS MANAGEMENT ====================
async function loadFonts() {
  try {
    const response = await fetch(`${API_BASE}/fonts_api.php`);
    const result = await response.json();
    if (result.status) {
      customFonts = result.custom_fonts || [];
      window.lastFontData = result;

      if (result.google_fonts) {
        result.google_fonts.forEach((font) => {
          if (font.url) {
            const link = document.createElement("link");
            link.rel = "stylesheet";
            link.href = font.url;
            document.head.appendChild(link);
          }
        });
      }
      customFonts.forEach((font) => {
        if (font.url) {
          const style = document.createElement("style");
          // Simple check
          style.textContent = `@font-face { font-family: '${font.name}'; src: url('${font.url}'); }`;
          document.head.appendChild(style);
        }
      });
      populateFontSelects(result);
    }
  } catch (error) {
    console.error("Error loading fonts:", error);
  }
}

function populateSingleFontSelect(select, fontData) {
  select.innerHTML = '<option value="">-- Chọn font --</option>';

  // System Fonts
  if (fontData.system_fonts && fontData.system_fonts.length > 0) {
    const g = document.createElement("optgroup");
    g.label = "📖 System Fonts";
    fontData.system_fonts.forEach((f) => {
      const o = document.createElement("option");
      o.value = f.family;
      o.textContent = f.name;
      o.style.fontFamily = f.family;
      g.appendChild(o);
    });
    select.appendChild(g);
  }

  // Google Fonts
  if (fontData.google_fonts && fontData.google_fonts.length > 0) {
    const g = document.createElement("optgroup");
    g.label = "🌐 Google Fonts";
    fontData.google_fonts.forEach((f) => {
      const o = document.createElement("option");
      o.value = f.family;
      o.textContent = f.name;
      o.style.fontFamily = f.family;
      g.appendChild(o);
    });
    select.appendChild(g);
  }

  // Custom Fonts (from storage/fonts)
  if (fontData.custom_fonts && fontData.custom_fonts.length > 0) {
    const g = document.createElement("optgroup");
    g.label = "🎨 Custom Fonts (" + fontData.custom_fonts.length + ")";
    fontData.custom_fonts.forEach((f) => {
      const o = document.createElement("option");
      o.value = `"${f.name}", sans-serif`; // Use quoted font name
      o.textContent = f.name;
      o.style.fontFamily = `"${f.name}"`;
      g.appendChild(o);
    });
    select.appendChild(g);
  }
}

function populateFontSelects(fontData) {
  document
    .querySelectorAll(".font-select")
    .forEach((select) => populateSingleFontSelect(select, fontData));
}

// ==================== CONTENT BLOCKS MANAGEMENT (FIXED) ====================

/**
 * Load content blocks for a page
 */
async function loadContentBlocks(pageKey = "") {

  if (pageKey && pageKey !== "all") {
    currentPageKey = pageKey;
  }

  // Nếu đang ở trash thì có thể load all, ngược lại phải có page
  const effectivePageKey = isBlocksTrashMode ? "" : currentPageKey;
  const container = document.getElementById("blocksContainer");
  const btnToggleEdit = document.getElementById("btnToggleBlocksEdit"); 
  const btnBulkDelete = document.getElementById("btnBulkDeleteBlocks");
  const btnAddBlock = document.getElementById("btnAddBlockBtn");

  if (!container) return;

  if (!isBlocksTrashMode && (!pageKey || pageKey === "")) {
    currentPageKey = ""; // Reset biến trang hiện tại
    if (btnToggleEdit) btnToggleEdit.style.display = "none";
    if (btnBulkDelete) btnBulkDelete.style.display = "none";
    container.innerHTML = `
            <div class="blocks-empty">
                <span class="material-icons-outlined icon">widgets</span>
                <h3>Chọn một trang để bắt đầu</h3>
                <p>Sử dụng dropdown ở trên để chọn trang và quản lý content blocks</p>
            </div>`;
    return;
  }
  // Nếu có chọn trang, hiện lại nút Sửa
  if (btnToggleEdit && !isBlocksTrashMode) {
      btnToggleEdit.style.display = "inline-flex";
  }
  if (pageKey && pageKey !== "all") {
    currentPageKey = pageKey;
  }
  // 3. HIỆN NÚT SỬA: Khi đã chọn một trang cụ thể và không ở trong Thùng rác
  if (btnToggleEdit && !isBlocksTrashMode) {
      btnToggleEdit.style.display = "inline-flex";
  }

  // Nếu không phải trash và chưa chọn trang -> báo lỗi
  if (!isBlocksTrashMode && !effectivePageKey) {
    container.innerHTML = `
            <div class="blocks-empty">
                <span class="material-icons-outlined icon">widgets</span>
                <h3>Chưa chọn trang</h3>
                <p>Vui lòng chọn một trang từ menu thả xuống để quản lý.</p>
            </div>`;
    return;
  }

  container.innerHTML =
    '<div class="loading"><div class="spinner"></div><p>Đang tải...</p></div>';

  try {
    let url = `${API_BASE}/content_blocks_api.php`;
    const params = new URLSearchParams();

    if (effectivePageKey) params.append("page", effectivePageKey);
    if (isBlocksTrashMode) params.append("trash", "1");

    const response = await fetch(`${url}?${params.toString()}`);
    const result = await response.json();

    if (result.status) {
      allBlocks = result.data || [];
      renderBlocks();
    } else {
      container.innerHTML =
        '<div class="empty-state"><span class="material-icons-outlined">error</span><h3>Lỗi tải dữ liệu</h3></div>';
    }
  } catch (error) {
    console.error("Error loading blocks:", error);
    container.innerHTML =
      '<div class="empty-state"><span class="material-icons-outlined">error</span><h3>Lỗi kết nối</h3></div>';
  }
}

function toggleBlocksTrashMode() {
  isBlocksTrashMode = !isBlocksTrashMode;

  const btn = document.getElementById("btnBlocksTrash");
  const btnAdd = document.getElementById("btnAddBlockBtn");
  const title = document.querySelector("#contentBlocks .header h1");
  const pageSelect = document.getElementById("blockPageSelect");

  if (isBlocksTrashMode) {
    if (btn) {
      btn.classList.remove("btn-outline");
      btn.classList.add("btn-warning");
      btn.innerHTML =
        '<span class="material-icons-outlined">arrow_back</span> Quay lại';
    }
    if (title) title.textContent = "🗑️ Thùng rác Content Blocks";
    if (btnAdd) btnAdd.style.display = "none";
  } else {
    if (btn) {
      btn.classList.remove("btn-warning");
      btn.classList.add("btn-outline");
      btn.innerHTML =
        '<span class="material-icons-outlined">auto_delete</span> Thùng rác';
    }
    if (title) title.textContent = "📦 Content Blocks";
    if (btnAdd) btnAdd.style.display = "inline-flex";
  }

  if (typeof isBlocksBulkEditMode !== "undefined" && isBlocksBulkEditMode) {
    toggleBlocksBulkEditMode();
  }


  // Load lại dữ liệu
  loadContentBlocks(isBlocksTrashMode ? "all" : currentPageKey);
}

function toggleBlocksBulkEditMode() {
  isBlocksBulkEditMode = !isBlocksBulkEditMode;
  const btnToggle = document.getElementById("btnToggleBlocksEdit");
  const btnBulkDelete = document.getElementById("btnBulkDeleteBlocks");
  const deleteText = document.getElementById("blocksDeleteBtnText");

  if (isBlocksBulkEditMode) {
    btnToggle.innerHTML =
      '<span class="material-icons-outlined">close</span> Hủy';
    btnToggle.style.backgroundColor = "#6c757d";
    btnToggle.style.color = "#ffffff";
    if (btnBulkDelete) btnBulkDelete.style.display = "inline-flex";
    if (deleteText)
      deleteText.textContent = isBlocksTrashMode
        ? "Xóa vĩnh viễn"
        : "Xóa đã chọn";
  } else {
    btnToggle.innerHTML =
      '<span class="material-icons-outlined">edit_note</span> Sửa';
    btnToggle.style.backgroundColor = "";
    if (btnBulkDelete) btnBulkDelete.style.display = "none";
    // Reset check
    const selectAll = document.getElementById("selectAllBlocksMaster");
    if (selectAll) selectAll.checked = false;
    document
      .querySelectorAll(".block-row-checkbox")
      .forEach((cb) => (cb.checked = false));
  }
  renderBlocks();
}

function renderBlocks() {
  const container = document.getElementById("blocksContainer");
  if (!container) return;

  if (allBlocks.length === 0) {
    container.innerHTML = `
            <div class="blocks-empty">
                <span class="material-icons-outlined icon">${isBlocksTrashMode ? "delete_outline" : "widgets"
      }</span>
                <h3>${isBlocksTrashMode
        ? "Thùng rác trống"
        : "Chưa có content block nào"
      }</h3>
                <p>${!isBlocksTrashMode && currentPageKey
        ? 'Bấm nút "Thêm Block" để tạo nội dung mới'
        : ""
      }</p>
            </div>`;
    return;
  }

  let bulkActionsHtml = `
        <div class="block-checkbox-wrapper" style="${isBlocksBulkEditMode ? "display: block;" : "display: none;"
    } margin-bottom: 15px;">
            <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; font-weight: 600;">
                <input type="checkbox" id="selectAllBlocksMaster" onchange="toggleSelectAllBlocks(this)" style="width: 18px; height: 18px;">
                Chọn tất cả blocks
            </label>
        </div>`;

  const blocksHtml = allBlocks
    .map((block) => {
      let actionButtons = "";
      if (isBlocksTrashMode) {
        actionButtons = `
                <button class="action-btn" onclick="restoreBlock(${block.id})" title="Khôi phục" style="color: var(--success);"><span class="material-icons-outlined">restore_from_trash</span></button>
                <button class="action-btn delete" onclick="deleteBlock(${block.id})" title="Xóa vĩnh viễn"><span class="material-icons-outlined">delete_forever</span></button>`;
      } else {
        actionButtons = `
                <button class="action-btn edit" onclick="openEditBlockModal(${block.id})" title="Sửa"><span class="material-icons-outlined">edit</span></button>
                <button class="action-btn delete" onclick="deleteBlock(${block.id})" title="Xóa"><span class="material-icons-outlined">delete</span></button>`;
      }

      return `
        <div class="block-card ${isBlocksBulkEditMode ? "bulk-mode" : ""
        }" data-id="${block.id}">
            <div class="block-card-header">
                <div class="block-checkbox-wrapper" style="${isBlocksBulkEditMode ? "display: block;" : "display: none;"
        } margin-right: 10px;">
                    <input type="checkbox" class="block-row-checkbox" value="${block.id
        }" 
                        onchange="this.closest('.block-card').classList.toggle('selected', this.checked); updateBlocksDeleteText();">
                </div>
                <div class="block-info">
                    <span class="block-order-badge">${block.block_order}</span>
                    <h4 title="${stripHtml(block.title || "")}">${block.title
          ? stripHtml(block.title).substring(0, 40) + "..."
          : "Không có tiêu đề"
        }</h4>
                </div>
                <div class="action-btns">${actionButtons}</div>
            </div>
        </div>`;
    })
    .join("");

  container.innerHTML =
    bulkActionsHtml + `<div class="blocks-grid">${blocksHtml}</div>`;
}

function updateBlocksDeleteText() {
  const count = document.querySelectorAll(".block-row-checkbox:checked").length;
  const btnText = document.getElementById("blocksDeleteBtnText");
  if (btnText) {
    btnText.textContent =
      count > 0
        ? isBlocksTrashMode
          ? `Xóa vĩnh viễn (${count})`
          : `Xóa đã chọn (${count})`
        : isBlocksTrashMode
          ? "Xóa vĩnh viễn"
          : "Xóa đã chọn";
  }
}

function toggleSelectAllBlocks(master) {
  document.querySelectorAll(".block-row-checkbox").forEach((cb) => {
    cb.checked = master.checked;
    cb.closest(".block-card").classList.toggle("selected", master.checked);
  });
  updateBlocksDeleteText();
}

function stripHtml(html) {
  const tmp = document.createElement("div");
  tmp.innerHTML = html;
  return tmp.textContent || tmp.innerText || "";
}

function formatDate(dateStr) {
  if (!dateStr) return "";
  const date = new Date(dateStr);
  return (
    date.toLocaleDateString("vi-VN") +
    " " +
    date.toLocaleTimeString("vi-VN", { hour: "2-digit", minute: "2-digit" })
  );
}

// ==================== ACTIONS ====================

async function handleBulkDeleteBlocks() {
  const checkedBoxes = document.querySelectorAll(".block-row-checkbox:checked");
  const ids = Array.from(checkedBoxes).map((cb) => cb.value);

  if (ids.length === 0) return alert("Vui lòng chọn ít nhất một block!");

  const actionType = isBlocksTrashMode ? "force_delete" : "soft_delete";
  const message = isBlocksTrashMode
    ? `CẢNH BÁO: XÓA VĨNH VIỄN ${ids.length} block? Không thể khôi phục!`
    : `Chuyển ${ids.length} block vào thùng rác?`;

  if (!confirm(message)) return;

  try {
    const response = await fetch(`${API_BASE}/bulk_delete.php`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-CSRF-Token": CSRF_TOKEN,
      },
      body: JSON.stringify({
        ids: ids,
        type: "content_blocks",
        action: actionType,
      }),
    });
    const result = await response.json();
    if (result.status) {
      showToast(result.message, "success");
      toggleBlocksBulkEditMode();
      loadContentBlocks(isBlocksTrashMode ? "all" : currentPageKey);
    } else {
      showToast(result.message, "error");
    }
  } catch (error) {
    console.error(error);
    showToast("Lỗi kết nối", "error");
  }
}

async function restoreBlock(id) {
  if (!confirm("Khôi phục block này?")) return;
  try {
    const response = await fetch(`${API_BASE}/content_blocks_api.php`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-CSRF-Token": CSRF_TOKEN,
      },
      body: JSON.stringify({ action: "restore", id: id }),
    });
    const result = await response.json();
    if (result.status) {
      showToast("Đã khôi phục!", "success");
      loadContentBlocks("all");
    } else {
      showToast(result.message, "error");
    }
  } catch (error) {
    console.error(error);
    showToast("Lỗi kết nối", "error");
  }
}

async function deleteBlock(id) {
  const actionType = isBlocksTrashMode ? "force_delete" : "soft_delete";
  const message = isBlocksTrashMode
    ? "XÓA VĨNH VIỄN block này?"
    : "Chuyển block vào thùng rác?";
  if (!confirm(message)) return;

  try {
    const response = await fetch(`${API_BASE}/bulk_delete.php`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-CSRF-Token": CSRF_TOKEN,
      },
      body: JSON.stringify({
        ids: [id],
        type: "content_blocks",
        action: actionType,
      }),
    });
    const result = await response.json();
    if (result.status) {
      showToast(
        isBlocksTrashMode ? "Đã xóa vĩnh viễn!" : "Đã chuyển vào thùng rác!",
        "success"
      );
      loadContentBlocks(isBlocksTrashMode ? "all" : currentPageKey);
    } else {
      showToast(result.message, "error");
    }
  } catch (error) {
    console.error(error);
    showToast("Lỗi kết nối", "error");
  }
}

// ==================== MODAL FUNCTIONS (FIXED ADD NEW) ====================

function openAddBlockModal() {
  // FIX: Check currentPageKey
  if (!currentPageKey) {
    showToast("Vui lòng chọn một trang từ danh sách trước khi thêm!", "error");
    return;
  }

  editingBlockId = null;
  document.getElementById("blockModalTitle").textContent =
    "Thêm Content Block mới";
  document.getElementById("blockId").value = "";

  // Reset form fields
  document.getElementById("blockType").value = "section";
  document.getElementById("blockOrder").value = allBlocks.length + 1; // Auto order
  document.getElementById("blockTitleEditor").innerHTML = ""; // ContentEditable reset
  document.getElementById("blockImageUrl").value = "";
  document.getElementById("blockContentEditor").innerHTML = ""; // ContentEditable reset

  // Reset Image Preview
  const previewBox = document.getElementById("blockImagePreview");
  if (previewBox) {
    previewBox.innerHTML =
      '<span class="placeholder"><span class="material-icons-outlined">image</span>Preview</span>';
  }

  // Hide tracking info
  const trackingInfo = document.getElementById("blockTrackingInfo");
  if (trackingInfo) trackingInfo.style.display = "none";

  document.getElementById("blockModal").style.display = "block";
}

function openEditBlockModal(id) {
  const block = allBlocks.find((b) => b.id == id);
  if (!block) return;

  editingBlockId = id;
  document.getElementById("blockModalTitle").textContent =
    "Chỉnh sửa Content Block";
  document.getElementById("blockId").value = block.id;
  document.getElementById("blockType").value = block.block_type || "section";
  document.getElementById("blockOrder").value = block.block_order;
  document.getElementById("blockTitleEditor").innerHTML = block.title || "";
  document.getElementById("blockImageUrl").value = block.image_url || "";
  document.getElementById("blockContentEditor").innerHTML = block.content || "";

  const previewBox = document.getElementById("blockImagePreview");
  if (block.image_url) {
    previewBox.innerHTML = `<img src="${block.image_url}" alt="">`;
  } else {
    previewBox.innerHTML =
      '<span class="placeholder"><span class="material-icons-outlined">image</span>Preview</span>';
  }

  const trackingInfo = document.getElementById("blockTrackingInfo");
  if (trackingInfo) {
    if (block.updated_by || block.updated_at) {
      trackingInfo.style.display = "flex";
      document.getElementById("blockUpdatedBy").textContent =
        block.updated_by || "N/A";
      document.getElementById("blockUpdatedAt").textContent = formatDate(
        block.updated_at
      );
    } else {
      trackingInfo.style.display = "none";
    }
  }

  document.getElementById("blockModal").style.display = "block";
}

async function saveBlock() {
  const id = document.getElementById("blockId").value;
  const pageKey = currentPageKey; // FIX: Sử dụng biến toàn cục
  const blockType = document.getElementById("blockType").value;
  const blockOrder = parseInt(document.getElementById("blockOrder").value) || 0;
  const title = document.getElementById("blockTitleEditor").innerHTML;
  const imageUrl = document.getElementById("blockImageUrl").value;
  const content = document.getElementById("blockContentEditor").innerHTML;

  if (!pageKey) {
    showToast("Vui lòng chọn trang trước", "error");
    return;
  }

  const data = {
    page_key: pageKey,
    block_type: blockType,
    block_order: blockOrder,
    title: title,
    image_url: imageUrl,
    content: content,
  };

  if (id) {
    data.id = parseInt(id);
  }

  try {
    const response = await fetch(`${API_BASE}/content_blocks_api.php`, {
      method: id ? "PUT" : "POST",
      headers: {
        "Content-Type": "application/json",
        "X-CSRF-Token": CSRF_TOKEN,
      },
      body: JSON.stringify(data),
    });

    const result = await response.json();

    if (result.status) {
      // Đóng modal thủ công
      document.getElementById("blockModal").style.display = "none";

      showToast(
        id ? "Cập nhật thành công!" : "Tạo block thành công!",
        "success"
      );
      loadContentBlocks(pageKey);
    } else {
      showToast(result.message || "Lỗi lưu block", "error");
    }
  } catch (error) {
    console.error("Error saving block:", error);
    showToast("Lỗi kết nối", "error");
  }
}

// ==================== IMAGE UPLOAD & PREVIEW ====================

function previewBlockImageUrl() {
  const url = document.getElementById("blockImageUrl").value;
  const previewBox = document.getElementById("blockImagePreview");
  if (url) {
    previewBox.innerHTML = `<img src="${url}" alt="">`;
  } else {
    previewBox.innerHTML =
      '<span class="placeholder"><span class="material-icons-outlined">image</span>Preview</span>';
  }
}

async function uploadBlockImage(input) {
  if (!input.files || !input.files[0]) return;
  const formData = new FormData();
  formData.append("image", input.files[0]);

  try {
    showToast("Đang tải lên...", "success");
    const response = await fetch(`${API_BASE}/upload_image.php`, {
      method: "POST",
      headers: { "X-CSRF-Token": CSRF_TOKEN },
      body: formData,
    });
    const result = await response.json();

    if (result.success && result.url) {
      document.getElementById("blockImageUrl").value = result.url;
      previewBlockImageUrl();
      showToast("Upload thành công!", "success");
    } else {
      showToast(result.message || "Lỗi upload", "error");
    }
  } catch (error) {
    console.error("Error uploading:", error);
    showToast("Lỗi kết nối", "error");
  }
  input.value = "";
}
