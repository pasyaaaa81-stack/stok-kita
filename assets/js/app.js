document.querySelectorAll('[data-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.toggle);
        if (!input) return;
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        btn.textContent = isPassword ? 'Tutup' : 'Lihat';
        btn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
    });
});

const registerForm = document.getElementById('registerForm');
if (registerForm) {
    registerForm.addEventListener('submit', (e) => {
        const p = document.getElementById('password');
        const c = document.getElementById('confirmPassword');
        if (p && c && p.value !== c.value) {
            e.preventDefault();
            alert('Konfirmasi password tidak sama.');
            c.focus();
        }
    });
}

const sidebar = document.getElementById('sidebar');
const menuToggle = document.getElementById('menuToggle');
const sidebarBackdrop = document.getElementById('sidebarBackdrop');

function closeSidebar() {
    sidebar?.classList.remove('show');
    sidebarBackdrop?.classList.remove('show');
}

if (menuToggle && sidebar) {
    menuToggle.addEventListener('click', () => {
        const isOpen = sidebar.classList.toggle('show');
        sidebarBackdrop?.classList.toggle('show', isOpen);
    });
}

if (sidebarBackdrop) {
    sidebarBackdrop.addEventListener('click', closeSidebar);
}
