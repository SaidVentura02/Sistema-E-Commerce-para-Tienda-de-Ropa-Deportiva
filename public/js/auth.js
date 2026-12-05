document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-toggle-password]').forEach(toggleBtn => {
        const targetId = toggleBtn.dataset.togglePassword;
        const passInput = document.getElementById(targetId);
        if (!passInput) return;

        toggleBtn.addEventListener('click', () => {
            const esPassword = passInput.type === 'password';
            passInput.type = esPassword ? 'text' : 'password';
            toggleBtn.textContent = esPassword ? 'Ocultar' : 'Mostrar';
        });
    });
});