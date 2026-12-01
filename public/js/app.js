document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile navigation toggle
    const toggleBtn = document.getElementById('sz-nav-toggle');
    const navMenu = document.getElementById('sz-main-nav');
    if (toggleBtn && navMenu) {
        toggleBtn.addEventListener('click', () => {
            const opened = navMenu.classList.toggle('is-open');
            toggleBtn.setAttribute('aria-expanded', opened ? 'true' : 'false');
        });
    }

    // 2. Confirmation dialogs (no inline onclick)
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const msg = form.getAttribute('data-confirm') || 'Bạn có chắc chắn muốn thực hiện thao tác này?';
            if (!window.confirm(msg)) {
                event.preventDefault();
            }
        });
    });

    // 3. Client-side validation for auth & password forms
    const regForm = document.getElementById('form-register');
    if (regForm) {
        regForm.addEventListener('submit', (event) => {
            const pass = regForm.querySelector('#mat_khau')?.value || '';
            const confirm = regForm.querySelector('#mat_khau_confirmation')?.value || '';
            const errBox = document.getElementById('client-register-error');
            if (pass !== confirm) {
                event.preventDefault();
                if (errBox) {
                    errBox.textContent = 'Mật khẩu xác nhận không khớp.';
                    errBox.classList.remove('sz-hidden');
                }
            }
        });
    }
});
