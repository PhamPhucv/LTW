'use strict';

// Bootstrap client validation
document.querySelectorAll('.needs-validation').forEach((form) => {
    const validateField = (field) => {
        field.setCustomValidity('');
        if (field.type !== 'password' && typeof field.value === 'string' && field.required && !field.value.trim()) {
            field.setCustomValidity('Vui lòng nhập thông tin.');
        }
        if (field.type === 'tel' && field.value && !/^\+?[0-9][0-9 .\-]{7,18}[0-9]$/.test(field.value.trim())) {
            field.setCustomValidity('Số điện thoại không hợp lệ.');
        }
        const feedback = field.parentElement.querySelector('.invalid-feedback');
        if (feedback && !field.validity.valid) {
            feedback.textContent = field.validationMessage;
        }
    };
    form.querySelectorAll('input, select, textarea').forEach((field) => {
        field.addEventListener('input', () => {
            field.classList.remove('is-invalid');
            validateField(field);
        });
        field.addEventListener('change', () => validateField(field));
    });
    form.addEventListener('submit', (event) => {
        form.querySelectorAll('input, select, textarea').forEach(validateField);
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
            form.querySelector(':invalid')?.focus();
        }
        form.classList.add('was-validated');
    });
});

// Tính tổng tiền ước tính khi tạo đơn hàng
const estimate = document.getElementById('orderEstimate');
if (estimate) {
    const product = document.getElementById('id_san_pham');
    const quantity = document.getElementById('so_luong');
    const display = document.getElementById('orderTotal');
    const format = new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND', maximumFractionDigits: 0 });
    const updateTotal = () => {
        const price = Number(product?.selectedOptions[0]?.dataset.price || 0);
        const count = Number(quantity?.value || 0);
        if (!product?.value || !Number.isInteger(count) || count < 1 || count > 100000) {
            display.textContent = '—';
            return;
        }
        const unchanged = estimate.dataset.product === product.value && Number(estimate.dataset.quantity) === count;
        const total = unchanged ? Number(estimate.dataset.total) : price * count;
        display.textContent = format.format(total);
    };
    product?.addEventListener('change', updateTotal);
    quantity?.addEventListener('input', updateTotal);
    updateTotal();
}
