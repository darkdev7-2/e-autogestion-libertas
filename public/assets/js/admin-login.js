(() => {
    const password = document.getElementById('password');
    const passwordToggle = document.getElementById('admin-password-toggle');
    const themeToggle = document.getElementById('admin-theme-toggle');
    const themeKey = 'autosur.admin-login.theme';

    function applyTheme(dark) {
        document.body.dataset.theme = dark ? 'dark' : 'light';
        themeToggle.setAttribute('aria-pressed', String(dark));
    }

    try {
        applyTheme(localStorage.getItem(themeKey) === 'dark');
    } catch {
        applyTheme(false);
    }

    if (password && passwordToggle) {
        passwordToggle.hidden = false;
        passwordToggle.addEventListener('click', () => {
            const show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            passwordToggle.setAttribute('aria-pressed', String(show));
        });
    }

    themeToggle.hidden = false;
    themeToggle.addEventListener('click', () => {
        const dark = themeToggle.getAttribute('aria-pressed') !== 'true';
        applyTheme(dark);
        try {
            localStorage.setItem(themeKey, dark ? 'dark' : 'light');
        } catch {
            // The current page can still switch themes when storage is unavailable.
        }
    });
})();
