'use strict';

const filters = document.getElementById('filterForm');
const results = document.getElementById('listResults');
const message = document.getElementById('listMessage');
const ajaxHeaders = { 'X-Requested-With': 'XMLHttpRequest' };

// TÌM KIẾM. Gửi GET bằng fetch thay vì để trình duyệt tải lại cả trang.
filters.addEventListener('submit', (event) => {
    event.preventDefault();
    const url = new URL(filters.action);
    url.search = new URLSearchParams(new FormData(filters));
    loadTable(url);
});

// Phân trang cũng dùng GET. Gắn sự kiện lên vùng bao vì các link sẽ được thay mới.
results.addEventListener('click', (event) => {
    const link = event.target.closest('.pagination a');
    if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
    event.preventDefault();
    loadTable(link.href);
});

let currentRequest;
async function loadTable(url) {
    document.getElementById('flashMessage')?.remove();
    message.className = '';
    message.textContent = '';
    currentRequest?.abort(); // Chỉ hiển thị kết quả của lần tìm gần nhất.
    currentRequest = new AbortController();
    results.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(url, { headers: ajaxHeaders, signal: currentRequest.signal });
        if (response.redirected) {
            location.assign(response.url);
            return;
        }
        if (!response.ok) throw new Error();
        results.innerHTML = await response.text(); // HTML của bảng và phân trang do PHP trả về.
        history.replaceState(null, '', url);
    } catch (error) {
        if (error.name === 'AbortError') return;
        location.assign(url); // Nếu AJAX lỗi, mở trang bằng GET thông thường.
    }
    results.removeAttribute('aria-busy');
}

// Modal xác nhận xóa
const deleteForm = document.getElementById('deleteForm');
const deleteModal = document.getElementById('deleteModal');
deleteModal?.addEventListener('show.bs.modal', (event) => {
    const trigger = event.relatedTarget;
    if (!trigger?.dataset.deleteUrl) return;
    document.getElementById('deleteLabel').textContent = trigger.dataset.deleteLabel;
    deleteForm.action = trigger.dataset.deleteUrl;
});

// XÓA. POST gửi mã CSRF trong form, còn id nằm trên URL do nút Xóa cung cấp.
deleteForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    const button = deleteForm.querySelector('button[type="submit"]');
    button.disabled = true;
    try {
        const response = await fetch(deleteForm.action, {
            method: 'POST',
            headers: ajaxHeaders,
            body: new FormData(deleteForm),
        });
        if (response.redirected) {
            location.assign(response.url);
            return;
        }
        const result = await response.json(); // PHP trả success và message.
        document.getElementById('flashMessage')?.remove();
        if (result.success) await loadTable(location.href);
        message.className = result.success ? 'alert alert-success' : 'alert alert-warning';
        message.textContent = result.message;
        message.scrollIntoView({ block: 'nearest' });
    } catch {
        message.className = 'alert alert-danger';
        message.textContent = 'Chưa xác nhận được kết quả xóa. Hãy tải lại danh sách để kiểm tra.';
    } finally {
        button.disabled = false;
        bootstrap.Modal.getInstance(deleteModal).hide();
    }
});
