(() => {
    const key = 'timore-color-theme';
    const legacyKeys = ['timore-site-theme', 'timore-theme'];
    const root = document.documentElement;
    const system = window.matchMedia('(prefers-color-scheme: light)');
    let choice = null;

    function readTheme() {
        try {
            const saved = [key, ...legacyKeys].map(name => localStorage.getItem(name))
                .find(value => value === 'dark' || value === 'light');
            choice = saved ?? null;
        } catch {}
    }

    function applyTheme() {
        const theme = choice ?? (system.matches ? 'light' : 'dark');
        root.dataset.theme = theme;
        document.querySelectorAll('[data-theme-toggle]').forEach(button => {
            button.setAttribute('aria-pressed', String(theme === 'dark'));
            button.title = theme === 'dark' ? 'Ganti ke mode terang' : 'Ganti ke mode gelap';
            button.hidden = false;
        });
    }

    readTheme();
    applyTheme();
    document.addEventListener('DOMContentLoaded', () => {
        applyTheme();
        document.querySelectorAll('[data-theme-toggle]').forEach(button => {
            button.addEventListener('click', () => {
                choice = root.dataset.theme === 'dark' ? 'light' : 'dark';
                try { localStorage.setItem(key, choice); } catch {}
                applyTheme();
            });
        });
    });
    system.addEventListener('change', applyTheme);
    window.addEventListener('storage', event => {
        if (event.key !== key && event.key !== null && !legacyKeys.includes(event.key)) return;
        readTheme();
        applyTheme();
    });
    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        readTheme();
        applyTheme();
    });
})();
