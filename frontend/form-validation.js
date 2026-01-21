/**
 * Form Validation UI Enhancement
 * Real-time validation for registration form
 */

document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('userRegistrationForm');

    if (!form) return;

    // Form inputs
    const inputs = {
        ho_ten: document.getElementById('ho_ten'),
        nam_sinh: document.getElementById('nam_sinh'),
        dia_chi: document.getElementById('dia_chi'),
        sdt: document.getElementById('sdt')
    };

    // Add error message containers
    Object.keys(inputs).forEach(key => {
        const input = inputs[key];
        if (input && !input.nextElementSibling?.classList.contains('error-message')) {
            const errorMsg = document.createElement('span');
            errorMsg.className = 'error-message';
            input.parentNode.appendChild(errorMsg);
        }
    });

    // Validation rules
    const validators = {
        ho_ten: {
            validate: (value) => {
                if (!value || value.trim().length < 2) {
                    return 'Vui lòng nhập họ tên hợp lệ (ít nhất 2 ký tự)';
                }
                if (!/^[a-zA-ZÀ-ỹ\s]+$/.test(value)) {
                    return 'Họ tên chỉ được chứa chữ cái và khoảng trắng';
                }
                return '';
            }
        },
        nam_sinh: {
            validate: (value) => {
                const year = parseInt(value);
                const currentYear = new Date().getFullYear();
                if (!value || !/^\d{4}$/.test(value)) {
                    return 'Vui lòng nhập năm sinh (4 chữ số)';
                }
                if (year < 1950 || year > currentYear) {
                    return `Năm sinh phải từ 1950 đến ${currentYear}`;
                }
                return '';
            }
        },
        dia_chi: {
            validate: (value) => {
                if (!value || value.trim().length < 3) {
                    return 'Vui lòng nhập địa chỉ hợp lệ';
                }
                return '';
            }
        },
        sdt: {
            validate: (value) => {
                if (!value || !/^0\d{9,10}$/.test(value)) {
                    return 'Số điện thoại phải bắt đầu bằng 0 và có 10-11 chữ số';
                }
                return '';
            }
        }
    };

    // Validate single field
    function validateField(fieldName) {
        const input = inputs[fieldName];
        if (!input) return true;

        const value = input.value.trim();
        const validator = validators[fieldName];
        let errorMessage = '';

        if (validator) {
            errorMessage = validator.validate(value);
        }

        const errorSpan = input.parentNode.querySelector('.error-message');
        const formGroup = input.closest('.form-group');

        if (errorMessage) {
            input.classList.add('error');
            input.classList.remove('success');
            if (errorSpan) errorSpan.textContent = errorMessage;
            if (formGroup) formGroup.classList.add('has-error');
            return false;
        } else if (value) {
            input.classList.remove('error');
            input.classList.add('success');
            if (errorSpan) errorSpan.textContent = '';
            if (formGroup) formGroup.classList.remove('has-error');
            return true;
        } else {
            input.classList.remove('error', 'success');
            if (errorSpan) errorSpan.textContent = '';
            if (formGroup) formGroup.classList.remove('has-error');
            return true; // Empty optional fields are OK
        }
    }

    // Real-time validation on blur
    Object.keys(inputs).forEach(key => {
        const input = inputs[key];
        if (input) {
            input.addEventListener('blur', () => validateField(key));
            input.addEventListener('input', () => {
                // Clear error on input
                if (input.classList.contains('error')) {
                    validateField(key);
                }
            });
        }
    });

    // Form submission with validation
    const originalSubmitHandler = form.onsubmit;

    form.onsubmit = function (e) {
        e.preventDefault();

        // Validate all fields
        let isValid = true;
        Object.keys(inputs).forEach(key => {
            if (!validateField(key)) {
                isValid = false;
            }
        });

        // Check required select fields
        const chuongTrinh = document.getElementById('chuong_trinh');
        const quocGia = document.getElementById('quoc_gia');

        if (!chuongTrinh || !chuongTrinh.value) {
            isValid = false;
        }

        if (!isValid) {
            const messageEl = document.getElementById('message');
            if (messageEl) {
                messageEl.textContent = 'Vui lòng kiểm tra lại các trường đã nhập';
                messageEl.className = 'error';
                messageEl.style.display = 'block';
            }
            return false;
        }

        // Show loading state
        const submitBtn = form.querySelector('.form-submit');
        if (submitBtn) {
            submitBtn.classList.add('loading');
            submitBtn.disabled = true;
        }

        // Continue with original handler if exists
        if (typeof originalSubmitHandler === 'function') {
            return originalSubmitHandler.call(form, e);
        }

        // Default form submission
        const formData = new FormData(form);

        fetch('/web8s/backend_api/register_user.php', {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                const messageEl = document.getElementById('message');
                if (submitBtn) {
                    submitBtn.classList.remove('loading');
                    submitBtn.disabled = false;
                }

                if (data.status === 'success') {
                    if (messageEl) {
                        messageEl.textContent = data.message || 'Đăng ký thành công! Chúng tôi sẽ liên hệ với bạn sớm.';
                        messageEl.className = 'success';
                        messageEl.style.display = 'block';
                    }
                    form.reset();
                    // Clear validation states
                    Object.keys(inputs).forEach(key => {
                        const input = inputs[key];
                        if (input) {
                            input.classList.remove('error', 'success');
                            const formGroup = input.closest('.form-group');
                            if (formGroup) formGroup.classList.remove('has-error');
                        }
                    });
                } else {
                    if (messageEl) {
                        messageEl.textContent = data.message || 'Có lỗi xảy ra, vui lòng thử lại.';
                        messageEl.className = 'error';
                        messageEl.style.display = 'block';
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                const messageEl = document.getElementById('message');
                if (submitBtn) {
                    submitBtn.classList.remove('loading');
                    submitBtn.disabled = false;
                }
                if (messageEl) {
                    messageEl.textContent = 'Có lỗi kết nối, vui lòng thử lại sau.';
                    messageEl.className = 'error';
                    messageEl.style.display = 'block';
                }
            });

        return false;
    };
});
