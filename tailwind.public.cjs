// Rebuild with npm run build:public-css when changing public utility classes.
module.exports = {
    content: [
        './resources/views/{home,daftar-siswa}.blade.php',
        './resources/views/{auth/login,tournaments/show}.blade.php',
        './resources/views/portal/*.blade.php',
        './resources/views/partials/{enrollment-fields,document-feedback}.blade.php',
        './public/assets/site/js/*.js',
        './resources/views/layouts/public.blade.php',
        './resources/views/public/*.blade.php',
        './resources/views/partials/{public-navbar,site-theme-toggle,footer,live-refresh}.blade.php',
        './resources/views/components/admin/icon.blade.php',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', 'sans-serif'],
                display: ['Barlow Condensed', 'sans-serif'],
            },
            colors: {
                dark: {
                    bg: 'rgb(var(--site-bg) / <alpha-value>)',
                    surface: 'rgb(var(--site-surface) / <alpha-value>)',
                    card: 'rgb(var(--site-card) / <alpha-value>)',
                    input: 'rgb(var(--site-input) / <alpha-value>)',
                    border: 'rgb(var(--site-border) / <alpha-value>)',
                },
                gray: {
                    200: 'rgb(var(--site-text-emphasis) / <alpha-value>)',
                    300: 'rgb(var(--site-text-secondary) / <alpha-value>)',
                    400: 'rgb(var(--site-muted) / <alpha-value>)',
                    500: 'rgb(var(--site-muted) / <alpha-value>)',
                },
                gold: {
                    DEFAULT: '#F6B926',
                    hover: '#E0A415',
                },
            },
        },
    },
};
