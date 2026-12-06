/**
 * Kura Kura Laundry - Interactive Frontend Script (Tahap 10)
 * Mengatur:
 * 1. Toggle Sidebar Responsif (Mobile & Tablet).
 * 2. Toggle Lihat / Sembunyikan Password (mendukung banyak field password di halaman Login & Manajemen Pengguna).
 * 3. Interaksi Hidup Halaman Login (Reaksi putaran mesin cuci saat mengetik, indikator status interaktif, & pengisian cepat akun uji).
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Toggle Sidebar Responsif (Mobile & Tablet)
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const closeBtn = document.getElementById('sidebarCloseBtn');

    function toggleSidebar() {
        if (!sidebar || !backdrop) return;
        sidebar.classList.toggle('show');
        backdrop.classList.toggle('show');
    }

    if (toggleBtn) toggleBtn.addEventListener('click', toggleSidebar);
    if (closeBtn) closeBtn.addEventListener('click', toggleSidebar);
    if (backdrop) backdrop.addEventListener('click', toggleSidebar);

    // 2. Toggle Lihat / Sembunyikan Password (Utama & Multi-Input)
    const togglePasswordBtn = document.getElementById('togglePasswordBtn');
    const passwordInput = document.getElementById('passwordInput');
    const togglePasswordIcon = document.getElementById('togglePasswordIcon');

    if (togglePasswordBtn && passwordInput && togglePasswordIcon) {
        togglePasswordBtn.addEventListener('click', function () {
            const isPassword = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
            togglePasswordIcon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    }

    // Dukungan tombol toggle password generik dengan atribut [data-toggle-password="#targetId"]
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetSelector = this.getAttribute('data-toggle-password');
            const targetInput = document.querySelector(targetSelector);
            const icon = this.querySelector('i');
            if (!targetInput) return;

            const isPwd = targetInput.getAttribute('type') === 'password';
            targetInput.setAttribute('type', isPwd ? 'text' : 'password');
            if (icon) {
                icon.className = isPwd ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        });
    });

    // 3. Interaksi Hidup pada Halaman Login (Reactive Washer Drum & Interactive Status)
    const loginCard = document.getElementById('interactiveLoginCard');
    const emailInput = document.getElementById('emailInput');
    const washerStatusText = document.getElementById('washerStatusText');
    const loginForm = document.getElementById('loginFormElement');
    const loginSubmitBtn = document.getElementById('loginSubmitBtn');
    let typingTimer = null;

    function triggerWasherReaction(message) {
        if (!loginCard) return;
        loginCard.classList.add('is-typing');
        if (washerStatusText && message) {
            washerStatusText.textContent = message;
        }
        clearTimeout(typingTimer);
        typingTimer = setTimeout(function () {
            loginCard.classList.remove('is-typing');
            if (washerStatusText) {
                washerStatusText.textContent = 'Sistem Siap • Menunggu Otorisasi';
            }
        }, 1200);
    }

    if (emailInput) {
        emailInput.addEventListener('input', function () {
            triggerWasherReaction('Memeriksa identitas email pengguna...');
        });
        emailInput.addEventListener('focus', function () {
            triggerWasherReaction('Silakan masukkan email kerja Anda...');
        });
    }

    if (passwordInput) {
        passwordInput.addEventListener('input', function () {
            triggerWasherReaction('Mengamankan kredensial kata sandi...');
        });
        passwordInput.addEventListener('focus', function () {
            triggerWasherReaction('Masukkan kata sandi akun internal...');
        });
    }

    // 4. Tombol Isi Cepat Kredensial Uji Coba (Owner / Admin)
    const quickFillButtons = document.querySelectorAll('[data-fill-email]');
    quickFillButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            quickFillButtons.forEach(b => b.classList.remove('selected-role'));
            this.classList.add('selected-role');

            const roleName = this.getAttribute('data-role-name') || 'Pengguna';
            if (emailInput && passwordInput) {
                emailInput.value = this.getAttribute('data-fill-email');
                passwordInput.value = this.getAttribute('data-fill-password');
                triggerWasherReaction('Akun ' + roleName + ' dipilih • Siap masuk');
            }
        });
    });

    // Efek tombol submit saat form login dikirim
    if (loginForm && loginSubmitBtn) {
        loginForm.addEventListener('submit', function () {
            if (loginCard) loginCard.classList.add('is-typing');
            if (washerStatusText) washerStatusText.textContent = 'Memverifikasi sesi & hak akses...';
            loginSubmitBtn.disabled = true;
            loginSubmitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Memverifikasi Akses...';
        });
    }
});
