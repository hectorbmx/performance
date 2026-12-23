<script>
    (() => {
        const root = document.documentElement;
        const key = 'coach-panel-theme';
        let theme = 'light';

        try {
            if (localStorage.getItem(key) === 'dark') theme = 'dark';
        } catch {
            // Keep the light default when browser storage is unavailable.
        }
        root.dataset.coachTheme = theme;

        document.addEventListener('DOMContentLoaded', () => {
            const button = document.querySelector('[data-coach-theme-toggle]');
            if (!button) return;

            const moon = button.querySelector('[data-coach-theme-moon]');
            const sun = button.querySelector('[data-coach-theme-sun]');
            const apply = (value) => {
                const dark = value === 'dark';
                theme = dark ? 'dark' : 'light';
                root.dataset.coachTheme = theme;
                button.setAttribute('aria-pressed', String(dark));
                button.setAttribute('aria-label', dark ? 'Modo claro' : 'Modo oscuro');
                button.title = dark ? 'Modo claro' : 'Modo oscuro';
                moon.hidden = dark;
                sun.hidden = !dark;
            };

            apply(theme);
            button.hidden = false;
            button.addEventListener('click', () => {
                apply(theme === 'dark' ? 'light' : 'dark');
                try {
                    localStorage.setItem(key, theme);
                } catch {
                    // The current page can still switch themes.
                }
            });
            window.addEventListener('storage', (event) => {
                if (event.key === key || event.key === null) apply(event.newValue);
            });
        });
    })();
</script>
