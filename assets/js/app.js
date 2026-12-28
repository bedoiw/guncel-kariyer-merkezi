document.addEventListener('DOMContentLoaded', () => {
    // Giriş sayfasında hızlı test hesabı doldurma butonları
    const quickButtons = document.querySelectorAll('[data-fill-email]');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');

    quickButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!emailInput || !passwordInput) return;

            emailInput.value = btn.getAttribute('data-fill-email') || '';
            passwordInput.value = btn.getAttribute('data-fill-password') || '';

            [emailInput, passwordInput].forEach((input) => {
                input.classList.remove('input-flash');
                // reflow to restart highlight cleanly
                void input.offsetWidth;
                input.classList.add('input-flash');
                window.setTimeout(() => input.classList.remove('input-flash'), 900);
            });

            emailInput.focus();
        });
    });

    // Açılır/kapanır paneller (Hızlı Profil Düzenle, Yeni İlan Ekle vb.)
    const toggleButtons = document.querySelectorAll('[data-toggle-target]');
    toggleButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-toggle-target');
            if (!targetId) return;
            const panel = document.getElementById(targetId);
            if (!panel) return;

            const willShow = panel.hasAttribute('hidden');
            if (willShow) {
                panel.removeAttribute('hidden');
                const firstInput = panel.querySelector('input, select, textarea');
                if (firstInput) firstInput.focus();
            } else {
                panel.setAttribute('hidden', '');
            }
            btn.setAttribute('aria-expanded', willShow ? 'true' : 'false');
        });
    });

    // Silme / kritik işlemler için onay diyalogu
    const confirmForms = document.querySelectorAll('form[data-confirm]');
    confirmForms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.getAttribute('data-confirm') || 'Bu işlemi gerçekleştirmek istediğinize emin misiniz?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
});
